# Dental Clinic Mode Completion — Design Spec

**Date:** 2026-12-30
**Baseline:** `cd17f81a` (P0 parity + MedCura branding deployed to production)
**Plan:** `docs/superpowers/plans/2026-12-30-dental-clinic-mode-completion.md`

## Purpose

Close the remaining gaps that prevent Dental Clinic Mode (`/dental`) from being safely operated by a real dental clinic and its front-desk staff — without merging it into the legacy medical dashboard.

## Current state (verified)

- Dental workspace has core sections (Today, Patients, Appointments, Dental Chart, Finance & Labs) plus P0 parity: schedule/availability + auto-approve, notifications + preferences, profile/password, clinical notes, prescriptions & diagnoses, SMS/WhatsApp reminders.
- Shared tables with legacy app: `users`, `appointments`, `availability_slots`, `doctor_notes`, `prescriptions`, `diagnoses`, `notifications`, `notification_preferences`, `sms_send_logs`.
- 148 tests pass in CI (`tests/Unit/NoDb`, `tests/Feature/Phase*.php`, `tests/Feature/Dental`, `DentalSpecialtySelectionTest`, `DentalP0ParityTest`, `ComprehensiveRouteSweepTest`).

## Gaps addressed by this spec

1. **Legacy route leak** — dental doctors/admins can open legacy `/doctor/*`, `/hospital-admin/*`, `/ai/*`, `/sub-users`, `/notifications`, `/settings`, `/appointments` pages directly. Only `/dashboard` and `/hospital-admin/dashboard` redirect.
2. **No receptionist accounts** — a clinic cannot give front-desk staff scoped access; sharing the dentist login exposes clinical data. Dental mode has no staff management and no role enforcement on `/dental` routes.
3. **No practice analytics** — the Today page only shows yesterday/today figures; no period revenue, outstanding balances, top procedures, no-show rate, new patients, or open lab orders.
4. **Prescription safety gap** — dental prescriptions are saved directly without `DrugInteractionService` (allergy, interaction, contraindication checks) that the legacy `PrescriptionController` performs.
5. **Clinical notes are text-only** — no voice dictation, even though an OpenAI transcription client exists and is used by the dental voice-to-chart feature.
6. **Production hardening** — production runs with `APP_DEBUG=true`.

## Goals

- **G1 — Isolation:** any authenticated dental clinic user (doctor, hospital admin, or sub-user) hitting a legacy medical route gets redirected to the dental workspace (HTML) or `403` JSON (XHR/JSON). Non-dental users are unaffected. Dental routes, logout, profile/password, locale switch and public dental booking/lab pages remain reachable.
- **G2 — Staff roles:** clinic owners can create/edit/deactivate/remove receptionist accounts inside `/dental/staff`. Receptionists can work front desk (today, patients, appointments, finance, schedule view, messages, notifications, profile) and are denied clinical records (chart, media, notes, prescriptions, diagnoses), settings, schedule edits, analytics and staff management. Deactivated or orphaned sub-users are blocked cleanly.
- **G3 — Analytics:** owners get `/dental/analytics` with selectable 7/30/90-day ranges showing collected revenue, outstanding balance, completed treatments, appointment counts + no-show rate, new patients, top 5 procedures by revenue, and open lab orders — strictly scoped to the clinic.
- **G4 — AI safety & dictation:** dental prescription creation runs `DrugInteractionService`; blocking errors require explicit `force_prescription` override and are persisted with validation metadata; service failures fail open and are reported. Dentists can dictate clinical notes via audio upload/recording through `OpenAIClient::transcribeAudio` with clear `422`/`503` JSON errors.

## Non-goals (explicitly out of scope)

- Merging dental and legacy UIs, or sharing Blade layouts.
- Legacy AI suite for dentists: `/ai/ambient-listening`, Medical Copilot, ICD/CPT documentation, prescription AI suggestions, patient summary. (Dental voice-to-chart already exists and is not changed except extracting its transcription helper.)
- Marketing/optional P1–P2 features: reviews/testimonials, waitlist, insurance claims, kiosk, HEP, blog, landing-page builder, patient portal, campaign messaging.
- Database schema changes and new Composer/npm dependencies.
- Fixing pre-existing production platform health issues (`fact_financial_transactions` table, Redis, shared hosting artifacts).

## Phase requirements

### Phase 1 — Legacy workspace guard
- Middleware `RedirectDentalUsersFromLegacy` appended to the `web` group in `bootstrap/app.php`.
- Triggers only for authenticated users where `User::isDentalClinicUser()` is true.
- Legacy route-name patterns: `dashboard`, `doctor.*`, `hospital-admin.*`, `ai.*`, `sub-users.*`, `diagnosis.*`, `prescriptions.*`, `clinical.*`, `appointments.*`, `reviews.*`, `notifications.*`, `settings`, `settings.update`, `api.doctor.*`.
- HTML redirect: `dental.today`; `notifications.*` → `dental.notifications.index`; `settings`/`settings.update` → `dental.profile.edit`.
- JSON/XHR: `403` with `{success:false, message, redirect}`.

### Phase 2 — Staff roles, permissions, management
- `DentalStaffRole` enum: `owner`, `receptionist`.
- `DentalPermissions::can(User, string $feature): bool` and `::features(): array`.
  - Main users (not sub-users): all features.
  - Sub-users with `sub_user_role = receptionist`: `notifications`, `profile` + receptionist-allowed features `dashboard`, `patients`, `appointments`, `finance`, `schedule`, `messages`.
  - Any other sub-user: only `notifications`, `profile`.
- Middleware `EnsureDentalPermission` (alias `dental.permission`) returns `403` HTML/JSON when denied.
- Route protection: clinical (`chart*`, `notes*`, `prescriptions*`, `diagnoses*`, `patients/{patient}/media*`, `api/*`), `schedule.manage` (availability writes + appointment settings), `settings` (procedure/clinic settings), `analytics`, `staff`.
- `EnsureDentalMode` blocks inactive sub-users and logs them out.
- Layout nav hides restricted items; patient profile hides clinical sections; schedule page becomes read-only for receptionists.
- `/dental/staff` CRUD (list/create/update/toggle/remove, owner only). Removal deactivates if the receptionist collected payments (FK on `dental_installments.collected_by` / `dental_installment_payments.collected_by`), otherwise deletes.
- Staff accounts are `users` rows with `role=doctor`, `is_sub_user=true`, `sub_user_role=receptionist`, `parent_user_id=acting owner`, `hospital_id=clinic id`, `is_active=true`, `email_verified_at=now()` so `resolveDentalClinic()` and login redirects work with no schema change.

### Phase 3 — Practice analytics
- `DentalAnalyticsService::summary(Hospital $clinic, CarbonInterface $from, CarbonInterface $to): array` with `from` inclusive and `to` exclusive.
- Metrics: `revenue` (payment events + legacy paid installments without payments), `outstanding` (non-paid installments `total_amount - paid_amount`), `treatments_completed`, `appointment_counts` (all six statuses, zero-filled), `no_show_rate` (percent, 0 when no appointments), `new_patients`, `top_procedures` (top 5 by revenue: `name`, `count`, `revenue`), `lab_orders_open` (`status != ready`).
- `/dental/analytics?range=7|30|90` (default 30), owner only.

### Phase 4 — AI safety & dictation
- `DentalPrescriptionController@store` validates with `DrugInteractionService::validatePrescription`, stores `drug_interaction_warnings`, `drug_interaction_errors`, `drug_interaction_severity`, `drug_interaction_validated_at`, `force_override`.
- Unsafe without `force_prescription=1` → redirect back with input, `medication_name` error (`dental.prescriptions.interaction_blocked`), flash `drug_interaction_result`; no row saved.
- Service exception → `report()` and fail open (save without block).
- New `DentalTranscriptionService::transcribe(UploadedFile, string $language = 'auto'): string` and `available(): bool`; `DentalVoiceChartService` delegates to it (its private `transcribeAudioFile` is removed).
- `POST /dental/notes/transcribe` (clinical permission): validates `audio` file mimes `mp3,wav,m4a,webm,ogg,mpga,mpeg` max 25600 KB; `available() === false` → `503` JSON `{success:false,message: dental.voice.unavailable}`; empty transcript → `422` JSON; success → `200` `{success:true,transcript}`.
- Notes view adds audio input + dictation button that fetches the endpoint and appends the transcript into the note textarea.

## Cross-cutting requirements

- Every new UI string exists in both `lang/en/dental.php` and `lang/ar/dental.php`; layouts stay RTL-safe (logical `ms-`/`me-`/`start`/`end` utilities).
- Tenant scoping via `DentalClinicContext` and `forClinic()` scopes on every query; no cross-clinic reads or writes.
- Tests live in `tests/Feature/Dental/` (already included in CI) and follow Pest + `RefreshDatabase`.
- No new migrations, packages, or changes to legacy medical controllers/views except `bootstrap/app.php` middleware registration.
- Each phase is independently shippable and reviewable; deployment at the end uses the existing backup → `git pull --ff-only` → `migrate --force` → `npm run build` → `optimize` → live checks procedure.

## Acceptance criteria

- All existing 148 tests still pass, plus new tests covering: legacy guard (HTML/JSON/non-dental/dental allow), receptionist permission matrix and staff CRUD/isolation/inactive block, analytics exact metrics/boundaries/empty clinic, prescription interaction block/override/fail-open, dictation success/503/422/oversize/403.
- `npm run build` passes; all changed PHP files lint clean.
- Production: `APP_DEBUG=false`, new routes respond (302 for guests, 200 for seeded owner smoke check), other hosted domains return 200.
