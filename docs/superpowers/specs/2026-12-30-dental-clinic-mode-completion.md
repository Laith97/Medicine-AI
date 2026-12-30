# Dental Clinic Mode Completion — Design Spec

**Date:** 2026-12-30
**Baseline:** `cd17f81a` (P0 parity + MedCura branding); review baseline `6e62f06a`
**Plan:** `docs/superpowers/plans/2026-12-30-dental-clinic-mode-completion.md`

## Purpose

Close the remaining gaps that prevent Dental Clinic Mode (`/dental`) from being safely operated by a real dental clinic and its front-desk staff — without merging it into the legacy medical dashboard.

## Current state (verified)

- Dental workspace has core sections (Today, Patients, Appointments, Dental Chart, Finance & Labs) plus P0 parity: schedule/availability + auto-approve, notifications + preferences, profile/password, clinical notes, prescriptions & diagnoses, SMS/WhatsApp reminders.
- Shared tables with legacy app: `users`, `appointments`, `availability_slots`, `doctor_notes`, `prescriptions`, `diagnoses`, `notifications`, `notification_preferences`, `sms_send_logs`.
- Baseline CI suite passes (`tests/Unit/NoDb`, `tests/Feature/Phase*.php`, `tests/Feature/Dental`, `DentalSpecialtySelectionTest`, `DentalP0ParityTest`, `ComprehensiveRouteSweepTest`).

## Gaps addressed by this spec

1. **Legacy route leak** — dental doctors/admins can open legacy `/doctor/*`, `/hospital-admin/*`, `/ai/*`, `/sub-users`, `/notifications`, `/settings`, `/appointments` pages directly. Only `/dashboard` and `/hospital-admin/dashboard` redirect.
2. **No receptionist accounts** — a clinic cannot give front-desk staff scoped access; sharing the dentist login exposes clinical data. Dental mode has no staff management and no role enforcement on `/dental` routes.
3. **No practice analytics** — the Today page only shows yesterday/today figures; no period revenue, outstanding balances, top procedures, no-show rate, new patients, or open lab orders.
4. **Prescription safety gap** — dental prescriptions are saved directly without `DrugInteractionService` (allergy, interaction, contraindication checks) that the legacy `PrescriptionController` performs.
5. **Clinical notes are text-only** — no voice dictation, even though an OpenAI transcription client exists and is used by the dental voice-to-chart feature.
6. **Production hardening** — production runs with `APP_DEBUG=true`.

## Goals

- **G1 — Isolation:** dental clinic users can only reach an explicit allowlist of dental/auth/public routes; everything else (legacy workspaces, legacy APIs, medical AI, video rooms, etc.) is denied by default. HTML requests redirect to the dental workspace; JSON/XHR/API requests get `403 {success:false}`. Non-dental users are unaffected. Deactivated accounts are blocked globally on web, Livewire, profile/password, and API surfaces.
- **G2 — Staff roles:** clinic owners can create/edit/deactivate/remove receptionist accounts inside `/dental/staff`. Receptionists can work front desk (today, patients, appointments, finance, schedule view, messages, notifications, profile) and are denied clinical records (chart, media, notes, prescriptions, diagnoses), settings, schedule edits, analytics and staff management. Permission checks are enforced on both route groups and Livewire component actions. Deactivated or orphaned sub-users are blocked cleanly; staff with authored clinical records or payment history are deactivated (never deleted) and have sessions/tokens revoked.
- **G3 — Analytics:** owners get `/dental/analytics` with selectable 7/30/90-day ranges showing collected revenue, outstanding balance, completed treatments, appointment counts + no-show rate, new patients, top 5 procedures by billed value, and open lab orders — strictly scoped to the clinic and using shared ledger definitions.
- **G4 — AI safety & dictation:** dental prescription creation runs `DrugInteractionService` inside a per-patient row-locking transaction; blocking errors or validation-service failures require explicit `force_prescription` override and are persisted with validation metadata and status; failures fail closed. Dentists can dictate clinical notes via audio upload/recording through `OpenAIClient::transcribeAudio` with clear `422`/`503` JSON errors; auto-language fallback passes `null` (detect) instead of forcing Arabic.

## Non-goals (explicitly out of scope)

- Merging dental and legacy UIs, or sharing Blade layouts.
- Legacy AI suite for dentists: `/ai/ambient-listening`, Medical Copilot, ICD/CPT documentation, prescription AI suggestions, patient summary. (Dental voice-to-chart already exists and is not changed except extracting its transcription helper.)
- Marketing/optional P1–P2 features: reviews/testimonials, waitlist, insurance claims, kiosk, HEP, blog, landing-page builder, patient portal, campaign messaging.
- New feature tables or schema beyond the single review-hardening migration (`patient_data.user_id` nullable + `ON DELETE SET NULL`, `prescriptions.drug_interaction_status`), and no new Composer/npm dependencies.
- Fixing pre-existing production platform health issues (`fact_financial_transactions` table, Redis, shared hosting artifacts).

## Phase requirements

### Phase 1 — Legacy workspace guard & active-account blocking
- Middleware `RedirectDentalUsersFromLegacy` is a default-deny allowlist (`ALLOWED_ROUTE_PATTERNS` + `ALLOWED_PATHS`) applied to both the `web` and `api` groups in `bootstrap/app.php`.
- Triggers only for authenticated users where `User::isDentalClinicUser()` is true (bearer-token API requests resolve the Sanctum user before deciding).
- Allowed: `dental.*`, auth/verification/password/profile/logout/register, `livewire.*`/`default.livewire.update`, `storage.*`, Sanctum CSRF + broadcasting auth, `api.auth.check-redirect`; public dental lab/booking/locale and path fallbacks for unnamed auth infrastructure.
- Denied HTML redirects: `notifications.*` → `dental.notifications.index`; `settings`/`settings.update` → `dental.profile.edit`; default → `dental.today`. JSON/XHR/API: `403` with `{success:false, message, redirect}`.
- `EnsureAccountIsActive` applied to `web` and `api` groups blocks deactivated accounts everywhere (workspace, `/profile`, `/password`, Livewire update, API).
- `EnsureUserRole` rejects inactive sub-users and prevents dental sub-users from inheriting legacy medical parent roles.

### Phase 2 — Staff roles, permissions, management
- `DentalStaffRole` enum: `owner`, `receptionist`.
- `DentalPermissions::can(User, string $feature): bool` and `::features(): array`.
  - Main users (not sub-users): all features.
  - Sub-users with `sub_user_role = receptionist`: `notifications`, `profile` + receptionist-allowed features `dashboard`, `patients`, `appointments`, `finance`, `schedule`, `messages`.
  - Any other sub-user: only `notifications`, `profile`.
- Middleware `EnsureDentalPermission` (alias `dental.permission`) returns `403` HTML/JSON when denied.
- Route protection applied to route groups: `dashboard`, `patients`, `appointments`, `finance`, `schedule`, `messages`, `notifications`, `profile`; clinical (`chart*`, `notes*`, `prescriptions*`, `diagnoses*`, `patients/{patient}/media*`, `api/*`), `schedule.manage` (availability writes + appointment settings), `settings` (procedure/clinic settings), `analytics`, `staff`.
- Livewire components enforce active status and feature permissions via `InteractsWithDentalClinic::context(...)` on every action (today overview, appointment board, finance/labs).
- `EnsureDentalMode` blocks inactive sub-users and logs them out; deactivation purges sessions and API tokens and rotates `remember_token`.
- Receptionist patient `PUT` ignores clinical fields server-side (allergies, histories, notes); owners/clinical users can still update them.
- Layout nav hides restricted items; patient profile hides clinical sections; schedule page becomes read-only for receptionists.
- `/dental/staff` CRUD (list/create/update/toggle/remove, owner only). Removal deactivates (never deletes) when the receptionist has payment/collection history OR authored clinical data (`patient_data.user_id`, `doctor_notes`, `diagnoses`, `prescriptions`); otherwise deletes.
- Staff accounts are `users` rows with `role=doctor`, `is_sub_user=true`, `sub_user_role=receptionist`, `parent_user_id` always pointing at a clinic doctor (never a `hospital_admin`), `hospital_id=clinic id`, `is_active=true`, `email_verified_at=now()`.

### Phase 3 — Practice analytics
- `DentalAnalyticsService::summary(Hospital $clinic, CarbonInterface $from, CarbonInterface $to): array` with `from` inclusive and `to` exclusive.
- Metrics:
  - `revenue`: sum of `DentalInstallmentPayment` amounts dated by `paid_at`, plus any positive unattributed legacy remainder (`max(0, paid_amount - recorded payments sum)`) dated by the installment `paid_at`. Collecting a later payment materializes the legacy remainder into an opening payment row dated at the original `paid_at`, so historical revenue is preserved.
  - `outstanding`: shared clamped ledger `DentalInstallment::outstandingTotal()` (`sum(max(0, total_amount - paid_amount))`) used by analytics, finance, and patient remaining balance.
  - `treatments_completed`: completed tooth records dated by `completed_at`.
  - `appointment_counts`: all six statuses including `no_show`, zero-filled.
  - `no_show_rate`: `no_show / (checked_in + completed + no_show)` as percent, 0 when denominator is 0 (pending, confirmed, cancelled are excluded).
  - `new_patients`, `top_procedures` (top 5 by billed value net of treatment-plan discount, dated by `completed_at`, `name`, `count`, `revenue`), `lab_orders_open` (`status != ready`).
- Dental appointment status enum supports `no_show` with valid transitions; Today overview and appointment board expose no-show marking.
- `/dental/analytics?range=7|30|90` (default 30), owner only.
- Today overview yesterday treatments use a half-open `completed_at` day range and yesterday revenue delegates to `DentalAnalyticsService`.

### Phase 4 — AI safety & dictation
- `DentalPrescriptionController@store` runs validation + creation inside `DB::transaction` with the patient row locked (`lockForUpdate`).
- `DrugInteractionService::validatePrescription` preloads active medications with `drug_1`/`drug_2` bidirectional lookup keys (previously failed open due to bad preload SQL) and checks contraindications against `diagnosis_text`.
- Stores `drug_interaction_warnings`, `drug_interaction_errors`, `drug_interaction_severity`, `drug_interaction_validated_at`, `drug_interaction_status` (`validated` / `failed`), `force_override`.
- Blocking errors (allergy, interaction, contraindication) without `force_prescription=1` → redirect back with input, `medication_name` error (`dental.prescriptions.interaction_blocked`), flash `drug_interaction_result`; no row saved.
- Service exception → `report()` and fail closed: validation result marked unsafe/high, `drug_interaction_status=failed`, `drug_interaction_validated_at=null`, blocked with `medication_name` error (`dental.prescriptions.validation_unavailable`) unless explicitly overridden. When override is requested while blocked, the saved row records `force_override=true`; `force_override` stays `false` when validation passed.
- New `DentalTranscriptionService::transcribe(UploadedFile, string $language = 'auto'): string` and `available(): bool`; `DentalVoiceChartService` delegates to it (its private `transcribeAudioFile` is removed). Auto language resolves to `null` and is passed as `null` to both Whisper and the GPT-4o diarization fallback (no forced Arabic).
- `POST /dental/notes/transcribe` (clinical permission): validates `audio` file mimes `mp3,wav,m4a,webm,ogg,mpga,mpeg` max 25600 KB; `available() === false` → `503` JSON `{success:false,message: dental.voice.unavailable}`; empty transcript → `422` JSON; success → `200` `{success:true,transcript}`; non-audio upload rejected with `422` validation error.
- Notes view adds audio input + dictation button that fetches the endpoint and appends the transcript into the note textarea.

## Cross-cutting requirements

- Every new UI string exists in both `lang/en/dental.php` and `lang/ar/dental.php`; layouts stay RTL-safe (logical `ms-`/`me-`/`start`/`end` utilities).
- Tenant scoping via `DentalClinicContext` and `forClinic()` scopes on every query; no cross-clinic reads or writes.
- Tests live in `tests/Feature/Dental/` (already included in CI) and follow Pest + `RefreshDatabase`.
- One migration: `database/migrations/2026_12_30_000003_dental_review_hardening.php` makes `patient_data.user_id` nullable with `ON DELETE SET NULL` and adds `prescriptions.drug_interaction_status`; no new packages and no changes to legacy medical controllers/views except `bootstrap/app.php` middleware registration.
- Each phase is independently shippable and reviewable; deployment at the end uses the existing backup → `git pull --ff-only` → `migrate --force` → `npm run build` → `optimize` → live checks procedure.

## Acceptance criteria

- All CI-equivalent tests pass (187 tests, 2,787 assertions verified after the review fixes), plus new tests covering: default-deny legacy guard (HTML/JSON/API/unlisted/non-dental), receptionist route + Livewire permission matrix and staff CRUD/lifecycle/revocation/isolation, deactivated-account blocking, analytics revenue/outstanding/top-procedures/no-show/ledger definitions, prescription blocking/override/fail-closed/row-lock/contraindication preload, dictation success/503/422/oversize/403/auto-language.
- `npm run build` passes; all changed PHP files lint clean.
- Production: `APP_DEBUG=false`, new migration applied, new routes respond (302 for guests, 200 for seeded owner smoke check), other hosted domains return 200.
