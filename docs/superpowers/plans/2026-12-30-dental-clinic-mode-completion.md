# Dental Clinic Mode Completion Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Close Dental Clinic Mode's legacy-route leak, add receptionist accounts with scoped permissions, add practice analytics, and wire dental AI safety (drug interactions + note dictation) so a real clinic can operate safely inside `/dental`.

**Architecture:** Four independently shippable phases on top of the existing `/dental` workspace. Phase 1 adds default-deny legacy guards (applied to both `web` and `api`) plus global active-account blocking middleware. Phase 2 adds a `DentalStaffRole` enum + `DentalPermissions` matrix + `dental.permission` route/Livewire middleware, plus owner-only `/dental/staff` CRUD for receptionist sub-users. Phase 3 adds `DentalAnalyticsService` behind `/dental/analytics`. Phase 4 wires `DrugInteractionService` into dental prescriptions and extracts `DentalTranscriptionService` for note dictation. Existing dental tables, models, `DentalClinicContext`, and `forClinic()` scopes are reused; one review-hardening migration adds `patient_data.user_id` nullable/`SET NULL` and `prescriptions.drug_interaction_status`; no new dependencies.

**Tech Stack:** Laravel 12, PHP 8.2, Pest, MySQL 8, Livewire 3, Tailwind 3 (`primary`/`slate` palette), Vite 6, vanilla JS `fetch`, existing `OpenAIClient` (Whisper).

**Spec:** `docs/superpowers/specs/2026-12-30-dental-clinic-mode-completion.md`

## Global Constraints

- PHP 8.2, Laravel 12, MySQL (`medicine` dev, `medicine_test` tests). Tests use Pest + `RefreshDatabase`.
- All new tests live in `tests/Feature/Dental/` — that directory is already in `.github/workflows/tests.yml`.
- All new routes live inside the `auth + dental.mode + dental.locale` group in `routes/dental.php`, prefixed `/dental`, named `dental.*`.
- Every query is tenant-scoped through `DentalClinicContext` / `forClinic()`; no cross-clinic reads or writes.
- Every new UI string exists in both `lang/en/dental.php` and `lang/ar/dental.php`; layouts use RTL-safe logical utilities (`ms-`, `me-`, `ps-`, `pe-`, `start`, `end`).
- No new Composer/npm packages. Exactly one migration is allowed (`database/migrations/2026_12_30_000003_dental_review_hardening.php`: `patient_data.user_id` nullable with `ON DELETE SET NULL`, `prescriptions.drug_interaction_status`). No edits to legacy medical controllers/views (only `bootstrap/app.php` middleware registration, `routes/dental.php`, `routes/web.php` untouched, and the shared `lang/*/dental.php` + `resources/views/layouts/dental.blade.php`).
- Do not commit untracked user files: `CLONE_SPECIFICATION.md`, `public/demos/medical/images/logo-medical-backup-old.png`, `public/downloads/`.
- Safe production deploy procedure: backup `.env`/`bootstrap/cache`/`public/build`/DB dump → `git pull --ff-only origin main` → `php artisan migrate --force` → `npm run build` → `php artisan optimize` → live checks on medcuraai.com and the co-hosted domains; never restart shared services.
- Run tests with `php artisan test <paths>` from the repo root.

## Review Focus

- **R1 — Receptionist opens a legacy bookmark** (`/doctor/appointments`, `/ai/ambient-listening`, `/sub-users`, `/notifications`, `/settings`) or sends an XHR/API request: the guard is a default-deny allowlist, so any unlisted legacy route redirects HTML to the dental workspace (`dental.today`, `dental.notifications.index`, `dental.profile.edit`) and returns `403 {success:false}` for JSON/XHR/API — never renders legacy pages or 500. Pinned in Task 1.
- **R2 — Receptionist of clinic A requests clinic B resources by id** (staff toggle/update/delete, patient page, media): must be `403` and clinic B staff must not appear in `/dental/staff`. Pinned in Tasks 2–3.
- **R3 — Deactivated or orphaned sub-user** (parent doctor missing, `hospital_id` empty, `is_active=false`): must get a clean `403`, not a null-property 500, and must be blocked on profile/password/Livewire/API as well. Pinned in Task 2.
- **R4 — Voice dictation edge inputs**: unsupported/oversized/non-audio uploads → `422`; OpenAI key missing → `503` JSON; provider returns empty → `422` JSON; auto language passes `null` to the GPT-4o fallback (no forced Arabic). Drug interaction service throws → fails closed (blocks with validation_unavailable unless explicitly overridden, recording `drug_interaction_status=failed`). Pinned in Tasks 5–6.
- **R5 — Analytics boundaries and empty clinic**: payment at `$from` included, at `$to` excluded; zero-data clinic returns all zeros with `no_show_rate` 0 (no division by zero); other clinic's payments excluded; revenue preserves legacy paid remainders after later payments; outstanding uses the shared clamped ledger; no-show rate uses `checked_in + completed + no_show`. Pinned in Task 4.

## Post-review hardening addendum (implemented)

A pre-merge review of `cd17f81a..6e62f06a` produced 15 findings (`.review/report.json`); all were fixed before merge. Where earlier task snippets below differ, this addendum and the final spec are authoritative:

- **Default-deny guard (F-07):** `RedirectDentalUsersFromLegacy` now exposes `ALLOWED_ROUTE_PATTERNS` + `ALLOWED_PATHS` (no `LEGACY_PATTERNS`) and is registered on both `web` and `api` in `bootstrap/app.php`; bearer-token API requests resolve the Sanctum user first. Unlisted legacy web and API routes are blocked.
- **Global active account blocking (F-04/F-05):** `EnsureAccountIsActive` is appended to `web` and `api`, blocking deactivated users on workspace, `/profile`, `/password`, Livewire update, and API.
- **Permission and Livewire enforcement (F-04/F-05):** all workspace route groups carry `dental.permission:*`; `InteractsWithDentalClinic::context(...$features)` enforces active status + permissions on every Livewire action.
- **Staff lifecycle and role isolation (F-02/F-08):** staff creation always parents to a clinic doctor (never `hospital_admin`); removal deactivates staff with clinical authorship (`patient_data.user_id`, `doctor_notes`, `diagnoses`, `prescriptions`) or payment history; deactivation purges sessions, API tokens, and rotates `remember_token`; `EnsureUserRole` blocks inactive sub-users and stops dental sub-users inheriting legacy roles; `patient_data.user_id` FK becomes `ON DELETE SET NULL`.
- **Clinical field gating (F-03):** receptionist patient `PUT` ignores clinical fields server-side; owners/clinical users can still update them.
- **Prescription safety (F-01/F-13/F-15):** validation + creation run in `DB::transaction` with patient `lockForUpdate`; `DrugInteractionService` preloads `drug_1`/`drug_2` bidirectionally and checks contraindications against `diagnosis_text`; service exceptions fail closed (status `failed`, `validated_at` null, blocked unless overridden); `force_override` is persisted only when validation actually blocked.
- **Analytics and ledger semantics (F-09..F-12):** revenue sums payment events + positive unattributed legacy remainder; `collectPayment` materializes the legacy remainder into an opening payment row dated at the original `paid_at`; top procedures use `completed_at` and net-of-plan-discount billed value (label `Billed Value` / `قيمة الفوترة`); no-show denominator is `checked_in + completed + no_show`; shared clamped `DentalInstallment::outstandingTotal()` is used by analytics, finance, and patient remaining balance; Today overview yesterday window is half-open `completed_at`.
- **No-show status (F-11):** `DentalAppointmentStatus::NoShow` plus appointment-board select option and Today no-show button.
- **Dictation language (F-14):** auto dictation passes `null` language to the GPT-4o fallback instead of `'ar'`.
- **Verification:** `php -l` clean on all changed files; CI-equivalent suite `187 passed (2,787 assertions)`; `npm run build` succeeds.

---

### Task 1: Legacy workspace guard

**Files:**
- Create: `app/Http/Middleware/RedirectDentalUsersFromLegacy.php`
- Modify: `bootstrap/app.php` (append to `web` middleware group near line 62–65)
- Test: `tests/Feature/Dental/DentalLegacyRouteGuardTest.php`

**Interfaces:**
- Consumes: `User::isDentalClinicUser()` (`app/Models/User.php:1566`), route names `dental.today`, `dental.notifications.index`, `dental.profile.edit`.
- Produces: middleware class `App\Http\Middleware\RedirectDentalUsersFromLegacy` with `ALLOWED_ROUTE_PATTERNS` / `ALLOWED_PATHS` and `public function handle(Request $request, Closure $next): Response`; appended to both `web` and `api` groups in `bootstrap/app.php`. `EnsureAccountIsActive` is also appended to both groups.

- [ ] **Step 1: Write the failing test**

```php
<?php

use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->clinic = Hospital::factory()->dental()->create(['name' => 'Guard Dental']);
    $this->doctorUser = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $this->clinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    Doctor::factory()->create(['user_id' => $this->doctorUser->id, 'is_active' => true]);
    $this->clinicAdmin = User::factory()->create([
        'role' => 'hospital_admin',
        'hospital_id' => $this->clinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
});

it('redirects dental staff from legacy workspaces to the dental workspace', function () {
    $this->actingAs($this->doctorUser);

    $this->get('/doctor/appointments')->assertRedirect(route('dental.today'));
    $this->get('/doctor/availability')->assertRedirect(route('dental.today'));
    $this->get('/ai/ambient-listening')->assertRedirect(route('dental.today'));
    $this->get('/sub-users')->assertRedirect(route('dental.today'));
    $this->get('/appointments')->assertRedirect(route('dental.today'));
    $this->get('/notifications')->assertRedirect(route('dental.notifications.index'));
    $this->get('/settings')->assertRedirect(route('dental.profile.edit'));

    $this->actingAs($this->clinicAdmin);
    $this->get('/hospital-admin/doctors')->assertRedirect(route('dental.today'));
});

it('returns 403 json when dental staff call legacy endpoints via xhr', function () {
    $this->actingAs($this->doctorUser)
        ->getJson('/notifications/dropdown')
        ->assertStatus(403)
        ->assertJson(['success' => false]);
});

it('keeps legacy workspaces available for non-dental doctors', function () {
    $hospital = Hospital::factory()->create(['clinic_type' => 'general']);
    $legacyDoctor = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $hospital->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    Doctor::factory()->create(['user_id' => $legacyDoctor->id, 'is_active' => true]);

    $this->actingAs($legacyDoctor)
        ->get(route('doctor.availability.index'))
        ->assertOk();
});

it('keeps dental workspace, profile and notifications reachable for dental staff', function () {
    $this->actingAs($this->doctorUser);

    $this->get(route('dental.today'))->assertOk();
    $this->get(route('dental.notifications.index'))->assertOk();
    $this->get(route('dental.profile.edit'))->assertOk();
    $this->get(route('dental.patients.index'))->assertOk();
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/Dental/DentalLegacyRouteGuardTest.php`
Expected: FAIL — first test receives 200 instead of a redirect for `/doctor/appointments`.

- [ ] **Step 3: Implement the middleware and register it**

`app/Http/Middleware/RedirectDentalUsersFromLegacy.php`:

```php
<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectDentalUsersFromLegacy
{
    public const ALLOWED_ROUTE_PATTERNS = [
        'dental.*',
        'livewire.*',
        'default.livewire.update',
        'storage.*',
        'login',
        'logout',
        'password.*',
        'password.confirm',
        'password.update',
        'verification.*',
        'profile.*',
        'register',
        'register.doctor',
        'patient.register',
        'patient.register.store',
        'sanctum.csrf-cookie',
        'broadcasting.auth',
        'api.auth.check-redirect',
    ];

    public const ALLOWED_PATHS = [
        'dental', 'dental/*', 'livewire/*', 'storage/*', 'login', 'logout',
        'register', 'register/*', 'forgot-password', 'reset-password',
        'reset-password/*', 'verify-email', 'verify-email/*', 'confirm-password',
        'password', 'profile', 'profile/*', 'sanctum/csrf-cookie',
        'broadcasting/auth', 'api/auth/check-redirect',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // For bearer-token API requests the auth middleware has not run yet.
        if (! $user instanceof User && $request->is('api/*') && $request->bearerToken()) {
            $user = Auth::guard('sanctum')->user();
        }

        if (! $user instanceof User || ! $user->isDentalClinicUser()) {
            return $next($request);
        }

        if ($request->routeIs(...self::ALLOWED_ROUTE_PATTERNS)
            || $request->is(...self::ALLOWED_PATHS)) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->ajax() || $request->is('api/*')) {
            return response()->json([
                'success' => false,
                'message' => 'Dental staff use the Dental Clinic Mode workspace.',
                'redirect' => route('dental.today'),
            ], 403);
        }

        $target = match (true) {
            $request->routeIs('notifications.*') => 'dental.notifications.index',
            $request->routeIs('settings', 'settings.update') => 'dental.profile.edit',
            default => 'dental.today',
        };

        return redirect()->route($target);
    }
}
```

In `bootstrap/app.php` inside `withMiddleware`, next to the existing `appendToGroup` calls:

```php
$middleware->appendToGroup('web', \App\Http\Middleware\EnsureAccountIsActive::class);
$middleware->appendToGroup('api', \App\Http\Middleware\EnsureAccountIsActive::class);
$middleware->appendToGroup('web', \App\Http\Middleware\RedirectDentalUsersFromLegacy::class);
$middleware->appendToGroup('api', \App\Http\Middleware\RedirectDentalUsersFromLegacy::class);
```

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test tests/Feature/Dental/DentalLegacyRouteGuardTest.php`
Expected: PASS (4 tests).

- [ ] **Step 5: Commit**

```bash
git add app/Http/Middleware/RedirectDentalUsersFromLegacy.php bootstrap/app.php tests/Feature/Dental/DentalLegacyRouteGuardTest.php
git commit -m "fix(dental): redirect dental staff away from legacy medical workspaces"
```

---

### Task 2: Staff permission matrix, route gating and view gating

**Files:**
- Create: `app/Enums/Dental/DentalStaffRole.php`
- Create: `app/Support/DentalPermissions.php`
- Create: `app/Http/Middleware/EnsureDentalPermission.php`
- Modify: `bootstrap/app.php` (register alias `dental.permission`)
- Modify: `app/Http/Middleware/EnsureDentalMode.php` (block inactive sub-users)
- Modify: `routes/dental.php` (apply `dental.permission:*` middleware)
- Modify: `resources/views/layouts/dental.blade.php` (filter nav items by permission, flexible mobile nav)
- Modify: `resources/views/dental/patients/show.blade.php` (hide clinical sections when `! can('clinical')`)
- Modify: `resources/views/dental/patients/index.blade.php`, `resources/views/livewire/dental/today-overview.blade.php`, `resources/views/livewire/dental/appointment-board.blade.php` (hide chart links for non-clinical staff)
- Modify: `resources/views/dental/schedule/index.blade.php` (read-only for non-managers)
- Modify: `lang/en/dental.php`, `lang/ar/dental.php` (add `staff.role_*`, `patients.clinical_restricted`)
- Test: `tests/Feature/Dental/DentalStaffPermissionsTest.php`

**Interfaces:**
- Consumes: `EnsureDentalMode` (existing), `User::isSubUser()`, `User::resolveDentalClinic()`.
- Produces:
  - `App\Enums\Dental\DentalStaffRole` enum (`Owner = 'owner'`, `Receptionist = 'receptionist'`, `public static function values(): array`).
  - `App\Support\DentalPermissions::can(User $user, string $feature): bool`, `::features(): array`, `::role(User $user): string`.
  - Middleware alias `dental.permission` accepting one feature parameter (e.g. `dental.permission:clinical`).

- [ ] **Step 1: Write the failing test**

```php
<?php

use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function makeDentalReceptionist(Hospital $clinic, User $owner, array $overrides = []): User
{
    return User::create(array_merge([
        'name' => 'Front Desk',
        'email' => 'frontdesk.'.uniqid().'@medcura.test',
        'phone' => '+15550007777',
        'password' => 'Password123!',
        'role' => 'doctor',
        'parent_user_id' => $owner->id,
        'sub_user_role' => 'receptionist',
        'is_sub_user' => true,
        'hospital_id' => $clinic->id,
        'is_active' => true,
        'email_verified_at' => now(),
    ], $overrides));
}

beforeEach(function () {
    $this->clinic = Hospital::factory()->dental()->create(['name' => 'Perms Dental']);
    $this->owner = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $this->clinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    Doctor::factory()->create(['user_id' => $this->owner->id, 'is_active' => true]);
    $this->patient = User::factory()->create([
        'role' => 'patient',
        'hospital_id' => $this->clinic->id,
        'primary_doctor_id' => $this->owner->id,
    ]);
    $this->receptionist = makeDentalReceptionist($this->clinic, $this->owner);
});

it('lets a receptionist log in and work front-desk dental routes', function () {
    $this->post('/login', [
        'email' => $this->receptionist->email,
        'password' => 'Password123!',
    ])->assertRedirect('/dental/today');

    Auth::guard('web')->logout();
    Auth::shouldUse('web');
    $this->actingAs($this->receptionist);

    $routes = [
        route('dental.today'),
        route('dental.patients.index'),
        route('dental.patients.show', $this->patient),
        route('dental.appointments.index'),
        route('dental.finance.index'),
        route('dental.availability.index'),
        route('dental.messages.index'),
        route('dental.notifications.index'),
        route('dental.profile.edit'),
    ];

    foreach ($routes as $url) {
        $this->get($url)->assertOk();
    }
});

it('denies clinical, settings, schedule-write and staff features to receptionists', function () {
    $this->actingAs($this->receptionist);

    $this->get(route('dental.chart.index'))->assertForbidden();
    $this->get(route('dental.notes.index'))->assertForbidden();
    $this->get(route('dental.prescriptions.index'))->assertForbidden();
    $this->get(route('dental.procedures.index'))->assertForbidden();

    $this->post(route('dental.availability.store'), [
        'day_of_week' => 'monday',
        'start_time' => '09:00',
        'end_time' => '12:00',
        'slot_duration' => 30,
        'max_bookings_per_slot' => 1,
    ])->assertForbidden();

    $this->put(route('dental.appointment-settings.update'), [
        'auto_approve_appointments' => '1',
    ])->assertForbidden();

    $this->get(route('dental.patients.show', $this->patient))
        ->assertOk()
        ->assertDontSee(route('dental.chart.show', $this->patient), false);
});

it('keeps full clinical and settings access for the clinic owner', function () {
    $this->actingAs($this->owner);

    $this->get(route('dental.chart.index'))->assertOk();
    $this->get(route('dental.notes.index'))->assertOk();
    $this->get(route('dental.prescriptions.index'))->assertOk();
    $this->get(route('dental.procedures.index'))->assertOk();

    $this->post(route('dental.availability.store'), [
        'day_of_week' => 'monday',
        'start_time' => '09:00',
        'end_time' => '12:00',
        'slot_duration' => 30,
        'max_bookings_per_slot' => 1,
    ])->assertRedirect()->assertSessionHasNoErrors();
});

it('blocks inactive and orphaned sub-users cleanly', function () {
    $inactive = makeDentalReceptionist($this->clinic, $this->owner, ['is_active' => false]);
    $this->actingAs($inactive)->get(route('dental.today'))->assertForbidden();

    $orphan = User::create([
        'name' => 'Orphan Staff',
        'email' => 'orphan.'.uniqid().'@medcura.test',
        'password' => Hash::make('Password123!'),
        'role' => 'doctor',
        'is_sub_user' => true,
        'sub_user_role' => 'receptionist',
        'hospital_id' => null,
        'parent_user_id' => null,
        'is_active' => true,
    ]);
    $this->actingAs($orphan)->get(route('dental.today'))->assertForbidden();
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/Dental/DentalStaffPermissionsTest.php`
Expected: FAIL — receptionist can currently open `/dental/chart` (assertForbidden receives 200) and inactive user is not blocked.

- [ ] **Step 3: Implement enum, permissions helper, middleware, gating**

`app/Enums/Dental/DentalStaffRole.php`:

```php
<?php

namespace App\Enums\Dental;

enum DentalStaffRole: string
{
    case Owner = 'owner';
    case Receptionist = 'receptionist';

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
```

`app/Support/DentalPermissions.php`:

```php
<?php

namespace App\Support;

use App\Enums\Dental\DentalStaffRole;
use App\Models\User;

class DentalPermissions
{
    public const RECEPTIONIST_ALLOWED = [
        'dashboard', 'patients', 'appointments', 'finance', 'schedule', 'messages',
    ];

    public const OWNER_ONLY = [
        'clinical', 'settings', 'analytics', 'staff', 'schedule.manage',
    ];

    public const ALWAYS_ALLOWED = ['notifications', 'profile'];

    public static function role(User $user): string
    {
        if (! $user->isSubUser()) {
            return DentalStaffRole::Owner->value;
        }

        return (string) ($user->sub_user_role ?: DentalStaffRole::Receptionist->value);
    }

    public static function can(User $user, string $feature): bool
    {
        if (! $user->isSubUser()) {
            return true;
        }

        if (in_array($feature, self::ALWAYS_ALLOWED, true)) {
            return true;
        }

        return $user->sub_user_role === DentalStaffRole::Receptionist->value
            && in_array($feature, self::RECEPTIONIST_ALLOWED, true);
    }

    /** @return array<int, string> */
    public static function features(): array
    {
        return array_values(array_unique(array_merge(
            self::ALWAYS_ALLOWED,
            self::RECEPTIONIST_ALLOWED,
            self::OWNER_ONLY,
        )));
    }
}
```

`app/Http/Middleware/EnsureDentalPermission.php`:

```php
<?php

namespace App\Http\Middleware;

use App\Support\DentalPermissions;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDentalPermission
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $user = $request->user();

        if (! $user || ! DentalPermissions::can($user, $feature)) {
            if ($request->expectsJson() || $request->ajax() || $request->is('dental/api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied for your role.',
                ], 403);
            }

            abort(403, 'Access denied for your role.');
        }

        return $next($request);
    }
}
```

Register in `bootstrap/app.php` alias list: `'dental.permission' => \App\Http\Middleware\EnsureDentalPermission::class,`.

In `app/Http/Middleware/EnsureDentalMode.php`, right after `$user = Auth::user();`:

```php
if ($user->isSubUser() && $user->is_active === false) {
    Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    if ($request->expectsJson() || $request->is('dental/api/*')) {
        return response()->json(['success' => false, 'message' => 'Account deactivated.'], 403);
    }

    abort(403, 'Access denied. Your account has been deactivated.');
}
```

In `routes/dental.php` (inside the `auth + dental.mode + dental.locale` group, leave all route names/paths unchanged):
- Add `->middleware('dental.permission:clinical')` to `dental/chart` and `dental/patients/{patient}/chart`; all `dental/notes*`; `dental/prescriptions*`; `dental/diagnoses*`; `dental/patients/{patient}/media*` (store/show/destroy); the `api` subgroup.
- Add `->middleware('dental.permission:schedule.manage')` to `POST /availability`, `PUT /availability/{slot}`, `POST /availability/{slot}/toggle`, `DELETE /availability/{slot}`, `PUT /appointment-settings`. Keep `GET /availability` open.
- Add `->middleware('dental.permission:settings')` to `GET /settings/procedures`, `POST /settings/procedures`, `PUT /settings/procedures/{procedure}`, `DELETE /settings/procedures/{procedure}`, `PUT /settings/clinic`.

In `resources/views/layouts/dental.blade.php` `@php` block:
- Add `'feature'` keys to the five core `$navItems`: today `dashboard`, patients `patients`, appointments `appointments`, chart `clinical`, finance `finance`. Add `'feature' => 'clinical'` to notes and prescriptions items; `'feature' => 'messages'` to messages; `'feature' => 'schedule'` to schedule; `'feature' => 'notifications'` to notifications; `'feature' => 'profile'` to profile; `'feature' => 'settings'` to settings.
- After building `$navItems`, `$practiceNav` and `$accountNav`, filter each with
  `array_values(array_filter($items, fn (array $item) => \App\Support\DentalPermissions::can(Auth::user(), $item['feature'] ?? 'dashboard')))`.
- Change the mobile bottom nav container from `grid grid-cols-5` to `flex items-stretch justify-around` so it renders correctly with four items for receptionists.

In `resources/views/dental/patients/show.blade.php`:
- Add `@php $canClinical = \App\Support\DentalPermissions::can(auth()->user(), 'clinical'); @endphp` at the top.
- Wrap the chart link (lines 31 and 197), Medical section (line 63), Before/After section (line 107), X-rays section (line 152), and Treatment history section (line 196) in `@if($canClinical) ... @endif`. When hidden, show `<p class="text-xs text-slate-500">{{ __('dental.patients.clinical_restricted') }}</p>`.

Hide chart links for staff without the `clinical` feature:
- `resources/views/dental/patients/index.blade.php:99` — wrap the `route('dental.chart.show', $patient)` link in `@if(\App\Support\DentalPermissions::can(auth()->user(), 'clinical')) ... @endif`.
- `resources/views/livewire/dental/today-overview.blade.php:110` — same wrap around the chart link.
- `resources/views/livewire/dental/appointment-board.blade.php:148` and `:285` — same wrap around both chart links.

In `resources/views/dental/schedule/index.blade.php`:
- Add `@php $canManageSchedule = \App\Support\DentalPermissions::can(auth()->user(), 'schedule.manage'); @endphp`.
- Wrap the Appointment Settings card and Add Slot card in `@if($canManageSchedule)`; in the slot rows wrap the update form, toggle and delete forms in `@if($canManageSchedule)` and otherwise render the slot times as static text.

Translations (`lang/en/dental.php` and `lang/ar/dental.php`):
- `patients.clinical_restricted` → EN `Clinical records are restricted to dentists.` / AR `السجلات السريرية متاحة لأطباء الأسنان فقط.`
- `staff` keys will be added in Task 3; add `staff.role_owner`, `staff.role_receptionist` there.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test tests/Feature/Dental/DentalStaffPermissionsTest.php tests/Feature/DentalP0ParityTest.php`
Expected: PASS (4 + 8 tests). Existing owner-doctor P0 tests must stay green.

- [ ] **Step 5: Commit**

```bash
git add app/Enums/Dental/DentalStaffRole.php app/Support/DentalPermissions.php app/Http/Middleware/EnsureDentalPermission.php app/Http/Middleware/EnsureDentalMode.php bootstrap/app.php routes/dental.php resources/views/layouts/dental.blade.php resources/views/dental/patients/show.blade.php resources/views/dental/patients/index.blade.php resources/views/livewire/dental/today-overview.blade.php resources/views/livewire/dental/appointment-board.blade.php resources/views/dental/schedule/index.blade.php lang/en/dental.php lang/ar/dental.php tests/Feature/Dental/DentalStaffPermissionsTest.php
git commit -m "feat(dental): add staff role permissions and receptionist route gating"
```

---

### Task 3: Receptionist staff management (`/dental/staff`)

**Files:**
- Create: `app/Http/Controllers/Dental/DentalStaffController.php`
- Create: `resources/views/dental/staff/index.blade.php`
- Modify: `routes/dental.php` (staff routes with `dental.permission:staff`)
- Modify: `resources/views/layouts/dental.blade.php` (add Staff nav item with `'feature' => 'staff'`)
- Modify: `lang/en/dental.php`, `lang/ar/dental.php` (`nav.staff`, `staff.*`)
- Test: `tests/Feature/Dental/DentalStaffManagementTest.php`

**Interfaces:**
- Consumes: `DentalPermissions::can()`, `DentalStaffRole::Receptionist`, `DentalClinicContext`, `DentalClinicContext::clinicDoctorUserIds()`, `DentalInstallmentPayment`, `DentalInstallment`, `Password::defaults()`.
- Produces: named routes `dental.staff.index` (GET `/dental/staff`), `dental.staff.store` (POST), `dental.staff.update` (PUT `/dental/staff/{staff}`), `dental.staff.toggle` (PATCH `/dental/staff/{staff}/toggle`), `dental.staff.destroy` (DELETE `/dental/staff/{staff}`), all behind `dental.permission:staff`.

- [ ] **Step 1: Write the failing test**

```php
<?php

use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalInstallmentPayment;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->clinic = Hospital::factory()->dental()->create(['name' => 'Staff Dental']);
    $this->owner = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $this->clinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    Doctor::factory()->create(['user_id' => $this->owner->id, 'is_active' => true]);
    $this->patient = User::factory()->create([
        'role' => 'patient',
        'hospital_id' => $this->clinic->id,
        'primary_doctor_id' => $this->owner->id,
    ]);
});

it('lets an owner create a receptionist who can log in to the dental workspace', function () {
    $this->actingAs($this->owner)->post(route('dental.staff.store'), [
        'name' => 'Lina Frontdesk',
        'email' => 'lina.frontdesk@medcura.test',
        'phone' => '+15550008888',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $staff = User::where('email', 'lina.frontdesk@medcura.test')->firstOrFail();
    expect($staff->role)->toBe('doctor')
        ->and($staff->is_sub_user)->toBeTrue()
        ->and($staff->sub_user_role)->toBe('receptionist')
        ->and((int) $staff->parent_user_id)->toBe($this->owner->id)
        ->and((int) $staff->hospital_id)->toBe($this->clinic->id)
        ->and($staff->is_active)->toBeTrue();

    Auth::guard('web')->logout();
    Auth::shouldUse('web');

    $this->post('/login', [
        'email' => 'lina.frontdesk@medcura.test',
        'password' => 'Password123!',
    ])->assertRedirect('/dental/today');
});

it('lets an owner deactivate, reactivate and update receptionist accounts', function () {
    $this->actingAs($this->owner)->post(route('dental.staff.store'), [
        'name' => 'Omar Desk',
        'email' => 'omar.desk@medcura.test',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $staff = User::where('email', 'omar.desk@medcura.test')->firstOrFail();

    $this->actingAs($this->owner)
        ->patch(route('dental.staff.toggle', $staff))
        ->assertRedirect();
    expect($staff->fresh()->is_active)->toBeFalse();

    $this->actingAs($staff->fresh())
        ->get(route('dental.today'))
        ->assertForbidden();

    $this->actingAs($this->owner)
        ->patch(route('dental.staff.toggle', $staff->fresh()))
        ->assertRedirect();
    $this->actingAs($staff->fresh())
        ->get(route('dental.today'))
        ->assertOk();

    $this->actingAs($this->owner)->put(route('dental.staff.update', $staff), [
        'name' => 'Omar Updated',
        'email' => 'omar.updated@medcura.test',
        'phone' => '+15550009999',
        'password' => 'NewPassword123!',
        'password_confirmation' => 'NewPassword123!',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $staff->refresh();
    expect($staff->name)->toBe('Omar Updated')
        ->and($staff->email)->toBe('omar.updated@medcura.test')
        ->and(Hash::check('NewPassword123!', $staff->password))->toBeTrue();
});

it('removes staff without collection history and deactivates staff who collected payments', function () {
    foreach (['free@medcura.test', 'paid@medcura.test'] as $email) {
        $this->actingAs($this->owner)->post(route('dental.staff.store'), [
            'name' => 'Staff '.$email,
            'email' => $email,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect()->assertSessionHasNoErrors();
    }

    $free = User::where('email', 'free@medcura.test')->firstOrFail();
    $paid = User::where('email', 'paid@medcura.test')->firstOrFail();

    $installment = DentalInstallment::create([
        'hospital_id' => $this->clinic->id,
        'patient_id' => $this->patient->id,
        'total_amount' => 200,
        'due_date' => now()->toDateString(),
    ]);
    DentalInstallmentPayment::create([
        'hospital_id' => $this->clinic->id,
        'dental_installment_id' => $installment->id,
        'patient_id' => $this->patient->id,
        'amount' => 100,
        'payment_method' => 'cash',
        'collected_by' => $paid->id,
        'paid_at' => now(),
    ]);

    $this->actingAs($this->owner)->delete(route('dental.staff.destroy', $free))->assertRedirect();
    $this->assertDatabaseMissing('users', ['id' => $free->id]);

    $this->actingAs($this->owner)->delete(route('dental.staff.destroy', $paid))->assertRedirect();
    $this->assertDatabaseHas('users', ['id' => $paid->id, 'is_active' => 0]);
});

it('denies staff management to receptionists and rejects cross-clinic staff ids', function () {
    $receptionist = User::create([
        'name' => 'Reception A',
        'email' => 'reception.a@medcura.test',
        'password' => Hash::make('Password123!'),
        'role' => 'doctor',
        'parent_user_id' => $this->owner->id,
        'sub_user_role' => 'receptionist',
        'is_sub_user' => true,
        'hospital_id' => $this->clinic->id,
        'is_active' => true,
    ]);

    $otherClinic = Hospital::factory()->dental()->create(['name' => 'Other Staff Dental']);
    $otherOwner = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $otherClinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    $otherStaff = User::create([
        'name' => 'Other Clinic Receptionist',
        'email' => 'other.reception@medcura.test',
        'password' => Hash::make('Password123!'),
        'role' => 'doctor',
        'parent_user_id' => $otherOwner->id,
        'sub_user_role' => 'receptionist',
        'is_sub_user' => true,
        'hospital_id' => $otherClinic->id,
        'is_active' => true,
    ]);

    $this->actingAs($receptionist)->get(route('dental.staff.index'))->assertForbidden();
    $this->actingAs($receptionist)->post(route('dental.staff.store'), [
        'name' => 'Nope',
        'email' => 'nope@medcura.test',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertForbidden();

    $this->actingAs($this->owner)
        ->get(route('dental.staff.index'))
        ->assertOk()
        ->assertSee('Reception A')
        ->assertDontSee('Other Clinic Receptionist');

    $this->actingAs($this->owner)
        ->patch(route('dental.staff.toggle', $otherStaff))
        ->assertForbidden();
    $this->actingAs($this->owner)
        ->delete(route('dental.staff.destroy', $otherStaff))
        ->assertForbidden();
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/Dental/DentalStaffManagementTest.php`
Expected: FAIL — route `dental.staff.store` not defined.

- [ ] **Step 3: Implement controller, routes, view and navigation**

Routes in `routes/dental.php` inside the authenticated dental group:

```php
Route::middleware('dental.permission:staff')->prefix('staff')->name('staff.')->group(function () {
    Route::get('/', [DentalStaffController::class, 'index'])->name('index');
    Route::post('/', [DentalStaffController::class, 'store'])->name('store');
    Route::put('/{staff}', [DentalStaffController::class, 'update'])->name('update');
    Route::patch('/{staff}/toggle', [DentalStaffController::class, 'toggle'])->name('toggle');
    Route::delete('/{staff}', [DentalStaffController::class, 'destroy'])->name('destroy');
});
```

`app/Http/Controllers/Dental/DentalStaffController.php` — signatures and exact rules:

```php
public function index(Request $request, DentalClinicContext $context) // view dental.staff.index
public function store(Request $request, DentalClinicContext $context): RedirectResponse
public function update(Request $request, User $staff, DentalClinicContext $context): RedirectResponse
public function toggle(User $staff, DentalClinicContext $context): RedirectResponse
public function destroy(User $staff, DentalClinicContext $context): RedirectResponse
private function authorizeStaff(User $staff, DentalClinicContext $context): void // abort 404 when ! $staff->isSubUser(); abort 403 unless (int)$staff->hospital_id === $context->clinicId() || in_array((int)$staff->parent_user_id, $context->clinicDoctorUserIds(), true) || (int)$staff->parent_user_id === auth()->id()
private function staffQuery(DentalClinicContext $context): Builder // User::where('is_sub_user', true)->where(fn ($q) => $q->where('hospital_id', $context->clinicId())->orWhereIn('parent_user_id', $context->clinicDoctorUserIds()))
```

- `index`: `$staff = $this->staffQuery($context)->orderBy('name')->get();` return `view('dental.staff.index', compact('staff'))`.
- `store` validation: `name` required string max 255; `email` `required|string|lowercase|email|max:255|unique:users,email`; `phone` nullable string max 30; `password` `required|confirmed` + `Password::defaults()`. Create via `User::create([...])` with `role => 'doctor'`, `parent_user_id => $this->ownerDoctorUserId($context, $request->user())` (always a clinic doctor, never a `hospital_admin`), `sub_user_role => DentalStaffRole::Receptionist->value`, `is_sub_user => true`, `hospital_id => $context->clinicId()`, `is_active => true`, `email_verified_at => now()`, `password => $validated['password']` (User casts `password` as `hashed`). Redirect back with `dental_success` `__('dental.staff.created')`.
- `update`: `authorizeStaff`; validation same but `email` ignores `$staff->id`, `password` nullable+confirmed (update only when filled). Redirect back with `dental_success` `__('dental.staff.updated')`.
- `toggle`: `authorizeStaff`; `$staff->update(['is_active' => ! $staff->is_active]);` redirect back with `dental_success` `__('dental.staff.updated')`.
- `destroy`: `authorizeStaff`; if `DentalInstallmentPayment::where('collected_by', $staff->id)->exists() || DentalInstallment::where('collected_by', $staff->id)->exists()` OR `PatientData::where('user_id', $staff->id)->exists() || DoctorNote::where('doctor_id', $staff->id)->exists() || Diagnosis::where('doctor_id', $staff->id)->exists() || Prescription::where('doctor_id', $staff->id)->exists()` → set `is_active = false`, revoke access, redirect with `dental_success` `__('dental.staff.deactivated_instead')`; else revoke access, `$staff->delete()` and redirect with `dental_success` `__('dental.staff.deleted')`. Deactivation/toggle also revoke access: rotate `remember_token`, delete API tokens, purge `sessions` rows.

View `resources/views/dental/staff/index.blade.php` (`@extends('layouts.dental')`): create form (name, email, phone, password, password_confirmation, submit `{{ __('dental.staff.add') }}`); list each staff with name/email/phone, role badge, active/paused badge, inline edit form (`PUT dental.staff.update`), toggle form (`PATCH dental.staff.toggle`, label activate/deactivate), remove form (`DELETE dental.staff.destroy`, `onsubmit="return confirm('{{ __('dental.staff.delete_confirm') }}')"`). Empty state `{{ __('dental.staff.empty') }}`.

Layout: add `['route' => 'dental.staff.index', 'feature' => 'staff', 'active' => request()->routeIs('dental.staff.*'), 'label' => __('dental.nav.staff'), 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />']` to `$accountNav` (filtered by `feature` already in Task 2).

Translations: `nav.staff` (Staff / الطاقم), `staff.title`, `staff.add`, `staff.name`, `staff.email`, `staff.phone`, `staff.password`, `staff.password_confirm`, `staff.role_owner`, `staff.role_receptionist`, `staff.active`, `staff.inactive`, `staff.activate`, `staff.deactivate`, `staff.empty`, `staff.created`, `staff.updated`, `staff.deleted`, `staff.deactivated_instead`, `staff.delete_confirm` in both languages.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test tests/Feature/Dental/DentalStaffManagementTest.php tests/Feature/Dental/DentalStaffPermissionsTest.php`
Expected: PASS (4 + 4 tests).

- [ ] **Step 5: Commit**

```bash
git add app/Http/Controllers/Dental/DentalStaffController.php resources/views/dental/staff/index.blade.php routes/dental.php resources/views/layouts/dental.blade.php lang/en/dental.php lang/ar/dental.php tests/Feature/Dental/DentalStaffManagementTest.php
git commit -m "feat(dental): add owner-only receptionist staff management to dental workspace"
```

---

### Task 4: Practice analytics

**Files:**
- Create: `app/Services/Dental/DentalAnalyticsService.php`
- Create: `app/Http/Controllers/Dental/DentalAnalyticsController.php`
- Create: `resources/views/dental/analytics/index.blade.php`
- Modify: `routes/dental.php` (analytics route with `dental.permission:analytics`)
- Modify: `resources/views/layouts/dental.blade.php` (Analytics nav item with `'feature' => 'analytics'`)
- Modify: `lang/en/dental.php`, `lang/ar/dental.php` (`nav.analytics`, `analytics.*`)
- Test: `tests/Feature/Dental/DentalAnalyticsTest.php`

**Interfaces:**
- Consumes: `DentalInstallment`, `DentalInstallmentPayment`, `DentalToothRecord`, `DentalProcedure`, `DentalLabOrder`, `Appointment`, `DentalClinicContext::clinicPatientsQuery()`, `DentalClinicContext::clinicDoctorIds()`, models' `forClinic()` scope.
- Produces: `App\Services\Dental\DentalAnalyticsService::summary(Hospital $clinic, CarbonInterface $from, CarbonInterface $to): array` returning keys `revenue` (float), `outstanding` (float), `treatments_completed` (int), `appointment_counts` (array with keys `pending, confirmed, checked_in, completed, cancelled, no_show`), `no_show_rate` (float percent), `new_patients` (int), `top_procedures` (list of `['name' => string, 'count' => int, 'revenue' => float]`, max 5), `lab_orders_open` (int). `$from` inclusive, `$to` exclusive. Route `dental.analytics.index`.

- [ ] **Step 1: Write the failing test**

```php
<?php

use App\Models\Appointment;
use App\Models\Dental\DentalChart;
use App\Models\Dental\DentalInstallment;
use App\Models\Dental\DentalInstallmentPayment;
use App\Models\Dental\DentalLabOrder;
use App\Models\Dental\DentalProcedure;
use App\Models\Dental\DentalToothRecord;
use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\User;
use App\Services\Dental\DentalAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->clinic = Hospital::factory()->dental()->create(['name' => 'Analytics Dental']);
    $this->doctorUser = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $this->clinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    $this->doctor = Doctor::factory()->create(['user_id' => $this->doctorUser->id, 'is_active' => true]);
    $this->patient = User::factory()->create([
        'role' => 'patient',
        'hospital_id' => $this->clinic->id,
        'primary_doctor_id' => $this->doctorUser->id,
    ]);
});

it('computes clinic analytics for the selected period', function () {
    $scaling = DentalProcedure::create([
        'hospital_id' => $this->clinic->id,
        'name_en' => 'Scaling',
        'name_ar' => 'تنظيف',
        'category' => 'general',
        'default_price' => 50,
        'color_code' => '#DE6262',
        'is_active' => true,
    ]);

    // Payment event 150 on a partial installment (remaining 350)
    $partial = DentalInstallment::create([
        'hospital_id' => $this->clinic->id,
        'patient_id' => $this->patient->id,
        'total_amount' => 500,
        'paid_amount' => 150,
        'status' => 'partial',
        'due_date' => now()->toDateString(),
    ]);
    DentalInstallmentPayment::create([
        'hospital_id' => $this->clinic->id,
        'dental_installment_id' => $partial->id,
        'patient_id' => $this->patient->id,
        'amount' => 150,
        'payment_method' => 'cash',
        'paid_at' => now(),
    ]);

    // Legacy paid installment without payment rows counts as revenue 200
    DentalInstallment::create([
        'hospital_id' => $this->clinic->id,
        'patient_id' => $this->patient->id,
        'total_amount' => 200,
        'paid_amount' => 200,
        'status' => 'paid',
        'paid_at' => now(),
        'due_date' => now()->toDateString(),
    ]);

    // Pending installment adds 300 outstanding
    DentalInstallment::create([
        'hospital_id' => $this->clinic->id,
        'patient_id' => $this->patient->id,
        'total_amount' => 300,
        'paid_amount' => 0,
        'status' => 'pending',
        'due_date' => now()->toDateString(),
    ]);

    // Payment outside the 7-day window is excluded (75)
    $old = DentalInstallment::create([
        'hospital_id' => $this->clinic->id,
        'patient_id' => $this->patient->id,
        'total_amount' => 75,
        'paid_amount' => 75,
        'status' => 'paid',
        'due_date' => now()->subDays(40)->toDateString(),
    ]);
    DentalInstallmentPayment::create([
        'hospital_id' => $this->clinic->id,
        'dental_installment_id' => $old->id,
        'patient_id' => $this->patient->id,
        'amount' => 75,
        'payment_method' => 'cash',
        'paid_at' => now()->subDays(40),
    ]);

    // Other clinic payment is excluded (999)
    $otherClinic = Hospital::factory()->dental()->create(['name' => 'Other Analytics Dental']);
    $otherPatient = User::factory()->create(['role' => 'patient', 'hospital_id' => $otherClinic->id]);
    $otherInst = DentalInstallment::create([
        'hospital_id' => $otherClinic->id,
        'patient_id' => $otherPatient->id,
        'total_amount' => 999,
        'paid_amount' => 999,
        'status' => 'paid',
        'due_date' => now()->toDateString(),
    ]);
    DentalInstallmentPayment::create([
        'hospital_id' => $otherClinic->id,
        'dental_installment_id' => $otherInst->id,
        'patient_id' => $otherPatient->id,
        'amount' => 999,
        'payment_method' => 'cash',
        'paid_at' => now(),
    ]);

    // Completed treatments: 2 Scaling records (50 each); planned Filling not counted
    $chart = DentalChart::create(['hospital_id' => $this->clinic->id, 'patient_id' => $this->patient->id]);
    foreach ([16, 17] as $tooth) {
        DentalToothRecord::create([
            'hospital_id' => $this->clinic->id,
            'dental_chart_id' => $chart->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctorUser->id,
            'tooth_number' => $tooth,
            'procedure_id' => $scaling->id,
            'status' => 'completed',
            'price' => 50,
            'completed_at' => now(),
        ]);
    }
    DentalToothRecord::create([
        'hospital_id' => $this->clinic->id,
        'dental_chart_id' => $chart->id,
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctorUser->id,
        'tooth_number' => 18,
        'procedure_id' => $scaling->id,
        'status' => 'planned',
        'price' => 200,
    ]);

    // Today's appointments: 2 completed, 1 confirmed, 1 no_show => eligible 3, no-show rate 33.3
    foreach (['completed', 'completed', 'confirmed', 'no_show'] as $i => $status) {
        Appointment::create([
            'doctor_id' => $this->doctor->id,
            'patient_id' => $this->patient->id,
            'appointment_number' => 'APT-'.Str::upper(Str::random(8)),
            'appointment_date' => now()->setTime(9 + $i, 0),
            'appointment_end' => now()->setTime(9 + $i, 30),
            'status' => $status,
            'appointment_type' => 'in_person',
            'is_verified' => true,
            'reminder_sent' => false,
            'follow_up_required' => false,
            'prescription_given' => false,
        ]);
    }
    // Appointment 10 days ago is outside the 7-day window
    Appointment::create([
        'doctor_id' => $this->doctor->id,
        'patient_id' => $this->patient->id,
        'appointment_number' => 'APT-'.Str::upper(Str::random(8)),
        'appointment_date' => now()->subDays(10),
        'appointment_end' => now()->subDays(10)->addMinutes(30),
        'status' => 'cancelled',
        'appointment_type' => 'in_person',
        'is_verified' => true,
        'reminder_sent' => false,
        'follow_up_required' => false,
        'prescription_given' => false,
    ]);

    // New patient 10 days ago is excluded; today's patient counts as 1
    $oldPatient = User::factory()->create(['role' => 'patient', 'hospital_id' => $this->clinic->id]);
    $oldPatient->forceFill(['created_at' => now()->subDays(10)])->save();

    // Open lab order counts; ready order does not
    DentalLabOrder::create([
        'hospital_id' => $this->clinic->id,
        'patient_id' => $this->patient->id,
        'material' => 'Zirconia',
        'lab_name' => 'Lab A',
        'public_token' => (string) Str::uuid(),
        'status' => 'sent',
    ]);
    DentalLabOrder::create([
        'hospital_id' => $this->clinic->id,
        'patient_id' => $this->patient->id,
        'material' => 'E-max',
        'lab_name' => 'Lab A',
        'public_token' => (string) Str::uuid(),
        'status' => 'ready',
    ]);

    $from = now()->startOfDay()->subDays(6);
    $to = now()->startOfDay()->addDay();

    $summary = app(DentalAnalyticsService::class)->summary($this->clinic, $from, $to);

    expect($summary['revenue'])->toBe(350.0)
        ->and($summary['outstanding'])->toBe(650.0)
        ->and($summary['treatments_completed'])->toBe(2)
        ->and($summary['appointment_counts'])->toBe([
            'pending' => 0, 'confirmed' => 1, 'checked_in' => 0,
            'completed' => 2, 'cancelled' => 0, 'no_show' => 1,
        ])
        ->and($summary['no_show_rate'])->toBe(33.3)
        ->and($summary['new_patients'])->toBe(1)
        ->and($summary['top_procedures'])->toBe([
            ['name' => 'Scaling', 'count' => 2, 'revenue' => 100.0],
        ])
        ->and($summary['lab_orders_open'])->toBe(1);
});

it('returns zeros for an empty clinic and enforces the date boundary', function () {
    $empty = Hospital::factory()->dental()->create(['name' => 'Empty Dental']);
    $summary = app(DentalAnalyticsService::class)->summary(
        $empty,
        now()->startOfDay(),
        now()->startOfDay()->addDay()
    );

    expect($summary['revenue'])->toBe(0.0)
        ->and($summary['outstanding'])->toBe(0.0)
        ->and($summary['treatments_completed'])->toBe(0)
        ->and($summary['no_show_rate'])->toBe(0.0)
        ->and($summary['new_patients'])->toBe(0)
        ->and($summary['top_procedures'])->toBe([])
        ->and($summary['lab_orders_open'])->toBe(0)
        ->and($summary['appointment_counts']['completed'])->toBe(0);
});

it('shows analytics to the owner only', function () {
    $receptionist = User::create([
        'name' => 'Desk Analytics',
        'email' => 'desk.analytics@medcura.test',
        'password' => Hash::make('Password123!'),
        'role' => 'doctor',
        'parent_user_id' => $this->doctorUser->id,
        'sub_user_role' => 'receptionist',
        'is_sub_user' => true,
        'hospital_id' => $this->clinic->id,
        'is_active' => true,
    ]);

    $this->actingAs($this->doctorUser)
        ->get(route('dental.analytics.index', ['range' => 7]))
        ->assertOk()
        ->assertSee(__('dental.analytics.title'));

    $this->actingAs($receptionist)
        ->get(route('dental.analytics.index'))
        ->assertForbidden();
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/Dental/DentalAnalyticsTest.php`
Expected: FAIL — class `App\Services\Dental\DentalAnalyticsService` not found.

- [ ] **Step 3: Implement service, controller, route, view, nav and translations**

`DentalAnalyticsService::summary(Hospital $clinic, CarbonInterface $from, CarbonInterface $to): array` rules:
- `revenue`: sum of `DentalInstallmentPayment::forClinic($clinic)->where('paid_at', '>=', $from)->where('paid_at', '<', $to)->sum('amount')` + positive unattributed legacy remainder per installment with `paid_at` in `[from, to)`: `max(0, paid_amount - recorded_payments_sum)`; cast to float rounded 2.
- `outstanding`: `DentalInstallment::outstandingTotal($clinic)` — shared clamped ledger summing `max(0, total_amount - paid_amount)` over all clinic installments in one query; also used by finance and patient remaining balance.
- `treatments_completed`: `DentalToothRecord::forClinic($clinic)->where('status', 'completed')->where('completed_at', '>=', $from)->where('completed_at', '<', $to)->count()`.
- `appointment_counts`: doctor IDs from `(new DentalClinicContext($clinic))->clinicDoctorIds()`; when empty return all six statuses => 0. Otherwise `Appointment::whereIn('doctor_id', $ids)->where('appointment_date', '>=', $from)->where('appointment_date', '<', $to)->selectRaw('status, count(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status')`; zero-fill keys `pending, confirmed, checked_in, completed, cancelled, no_show` (ints).
- `no_show_rate`: denominator = `checked_in + completed + no_show` (pending/confirmed/cancelled excluded); `$eligible > 0 ? round($counts['no_show'] / $eligible * 100, 1) : 0.0`.
- `new_patients`: `(new DentalClinicContext($clinic))->clinicPatientsQuery()->where('created_at', '>=', $from)->where('created_at', '<', $to)->count()`.
- `top_procedures`: completed `DentalToothRecord` rows dated by `completed_at` in `[from, to)`, left-joined to `dental_treatment_plans` (same clinic) to compute billed value net of plan discount: `case when plans.id is not null and plans.total_amount > 0 then price * (plans.net_amount / plans.total_amount) else price end`; grouped by `procedure_id`, ordered by aggregate revenue desc, limit 5. Resolve names from `DentalProcedure::forClinic($clinic)->whereIn('id', $rows->pluck('procedure_id'))->get()->keyBy('id')` via `localizedName()` (fallback `__('dental.common.treatment_fallback')`); return `['name' => string, 'count' => int, 'revenue' => round((float), 2)]`.
- `lab_orders_open`: `DentalLabOrder::forClinic($clinic)->where('status', '!=', 'ready')->count()`.

Controller `DentalAnalyticsController@index(Request $request, DentalClinicContext $context)`:
- `$range = in_array((int) $request->query('range'), [7, 30, 90], true) ? (int) $request->query('range') : 30;`
- `$to = now()->startOfDay()->addDay(); $from = $to->copy()->subDays($range);`
- `$summary = app(DentalAnalyticsService::class)->summary($context->clinic, $from, $to);`
- return `view('dental.analytics.index', compact('summary', 'range', 'from', 'to'))`.

Route in authenticated dental group: `Route::get('/analytics', [DentalAnalyticsController::class, 'index'])->middleware('dental.permission:analytics')->name('analytics.index');`

View `resources/views/dental/analytics/index.blade.php` (`@extends('layouts.dental')`): range tabs `range=7|30|90` linking `route('dental.analytics.index', ['range' => $r])`; six metric cards (revenue, outstanding, treatments completed, new patients, no-show rate, open lab orders); appointment status breakdown; top procedures table with empty state. Format money with `number_format($value, 2)`.

Layout: add Analytics item to `$practiceNav` after Messages with `'feature' => 'analytics'`, `'route' => 'dental.analytics.index'`, `'active' => request()->routeIs('dental.analytics.*')`, label `__('dental.nav.analytics')`, chart icon path `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />`.

Translations: `nav.analytics` (Analytics / التحليلات), `analytics.title`, `analytics.range_7`, `analytics.range_30`, `analytics.range_90`, `analytics.revenue`, `analytics.outstanding`, `analytics.treatments_completed`, `analytics.new_patients`, `analytics.no_show_rate`, `analytics.lab_orders_open`, `analytics.appointments_title`, `analytics.top_procedures`, `analytics.procedure`, `analytics.count`, `analytics.revenue_column`, `analytics.no_data` in both languages.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test tests/Feature/Dental/DentalAnalyticsTest.php`
Expected: PASS (3 tests).

- [ ] **Step 5: Commit**

```bash
git add app/Services/Dental/DentalAnalyticsService.php app/Http/Controllers/Dental/DentalAnalyticsController.php resources/views/dental/analytics/index.blade.php routes/dental.php resources/views/layouts/dental.blade.php lang/en/dental.php lang/ar/dental.php tests/Feature/Dental/DentalAnalyticsTest.php
git commit -m "feat(dental): add owner practice analytics with revenue, procedures and no-show metrics"
```

---

### Task 5: Drug interaction validation for dental prescriptions

**Files:**
- Modify: `app/Http/Controllers/Dental/DentalPrescriptionController.php` (`store`)
- Modify: `resources/views/dental/prescriptions/index.blade.php` (interaction result block + override checkbox)
- Modify: `lang/en/dental.php`, `lang/ar/dental.php` (`prescriptions.interaction_*`)
- Test: `tests/Feature/Dental/DentalPrescriptionSafetyTest.php`

**Interfaces:**
- Consumes: `App\Services\DrugInteractionService::validatePrescription(Prescription $prescription): array` returning `['is_safe' => bool, 'warnings' => array, 'errors' => array, 'severity' => 'low'|'medium'|'high']`; `Prescription` columns `drug_interaction_warnings`, `drug_interaction_errors`, `drug_interaction_severity`, `drug_interaction_validated_at`, `force_override`.
- Produces: request field `force_prescription` (boolean); flash key `drug_interaction_result`; error key `medication_name`.

- [ ] **Step 1: Write the failing test**

```php
<?php

use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\PatientData;
use App\Models\Prescription;
use App\Models\User;
use App\Services\DrugInteractionService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->clinic = Hospital::factory()->dental()->create(['name' => 'Safety Dental']);
    $this->doctorUser = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $this->clinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    Doctor::factory()->create(['user_id' => $this->doctorUser->id, 'is_active' => true]);
    $this->patient = User::factory()->create([
        'role' => 'patient',
        'hospital_id' => $this->clinic->id,
        'primary_doctor_id' => $this->doctorUser->id,
    ]);
    PatientData::create([
        'name' => $this->patient->name,
        'age' => 32,
        'gender' => 'male',
        'user_id' => $this->doctorUser->id,
        'assigned_patient_id' => $this->patient->id,
        'allergies' => ['Penicillin'],
    ]);
});

function dentalPrescriptionPayload(User $patient, array $overrides = []): array
{
    return array_merge([
        'patient_id' => $patient->id,
        'medication_name' => 'Amoxicillin',
        'dosage' => '500mg',
        'frequency' => 'TID',
        'duration' => '7 days',
        'quantity' => 21,
        'refills' => 0,
        'route' => 'oral',
        'form' => 'capsule',
        'instructions' => 'After food',
        'indication' => 'Dental infection',
    ], $overrides);
}

it('blocks unsafe dental prescriptions until the owner explicitly overrides', function () {
    $this->actingAs($this->doctorUser);

    $this->post(route('dental.prescriptions.store'), dentalPrescriptionPayload($this->patient))
        ->assertSessionHasErrors('medication_name');

    expect(Prescription::count())->toBe(0);
    expect(session('drug_interaction_result.errors'))->not->toBeEmpty();

    $this->post(route('dental.prescriptions.store'), dentalPrescriptionPayload($this->patient, [
        'force_prescription' => '1',
    ]))->assertRedirect()->assertSessionHasNoErrors();

    $prescription = Prescription::firstOrFail();
    expect($prescription->force_override)->toBeTrue()
        ->and($prescription->drug_interaction_errors)->not->toBeEmpty()
        ->and($prescription->drug_interaction_validated_at)->not->toBeNull();
});

it('saves safe dental prescriptions without override', function () {
    $safePatient = User::factory()->create([
        'role' => 'patient',
        'hospital_id' => $this->clinic->id,
        'primary_doctor_id' => $this->doctorUser->id,
    ]);

    $this->actingAs($this->doctorUser)
        ->post(route('dental.prescriptions.store'), dentalPrescriptionPayload($safePatient, [
            'medication_name' => 'Paracetamol',
            'dosage' => '1g',
            'indication' => 'Pain',
        ]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $prescription = Prescription::firstOrFail();
    expect($prescription->force_override)->toBeFalse()
        ->and($prescription->drug_interaction_errors)->toBeEmpty()
        ->and($prescription->drug_interaction_validated_at)->not->toBeNull();
});

it('fails closed when the interaction service throws and records a failed validation when overridden', function () {
    $this->mock(DrugInteractionService::class)
        ->shouldReceive('validatePrescription')
        ->twice()
        ->andThrow(new RuntimeException('interaction service down'));

    $this->actingAs($this->doctorUser);

    $this->post(route('dental.prescriptions.store'), dentalPrescriptionPayload($this->patient, [
        'medication_name' => 'Paracetamol',
        'dosage' => '1g',
    ]))->assertSessionHasErrors('medication_name');

    expect(Prescription::count())->toBe(0);

    $this->post(route('dental.prescriptions.store'), dentalPrescriptionPayload($this->patient, [
        'medication_name' => 'Paracetamol',
        'dosage' => '1g',
        'force_prescription' => '1',
    ]))->assertRedirect()->assertSessionHasNoErrors();

    $prescription = Prescription::firstOrFail();
    expect($prescription->force_override)->toBeTrue()
        ->and($prescription->drug_interaction_validated_at)->toBeNull()
        ->and($prescription->drug_interaction_status)->toBe(Prescription::INTERACTION_STATUS_FAILED);
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/Dental/DentalPrescriptionSafetyTest.php`
Expected: FAIL — first test saves the prescription instead of returning a validation error (`Prescription::count()` is 1, expected 0).

- [ ] **Step 3: Implement validation in `DentalPrescriptionController@store` and UI feedback**

Replace the `Prescription::create([...])` in `DentalPrescriptionController@store` with:
1. Run inside `DB::transaction` after `User::whereKey($validated['patient_id'])->lockForUpdate()->firstOrFail()` so concurrent prescriptions serialize per patient.
2. Build `$prescription = new Prescription([...validated fields..., 'appointment_id' => null, 'doctor_id' => $doctorUserId, 'patient_id' => $validated['patient_id'], 'generic_allowed' => true, 'drug_interaction_severity' => 'low', 'force_override' => false]);`
3. `try { $validation = app(DrugInteractionService::class)->validatePrescription($prescription); } catch (\Throwable $e) { report($e); $validationFailed = true; $validation = ['is_safe' => false, 'warnings' => [], 'errors' => [__('dental.prescriptions.validation_unavailable')], 'severity' => 'high', 'validation_failed' => true]; }` (fail closed).
4. `$prescription->fill(['drug_interaction_warnings' => $validation['warnings'], 'drug_interaction_errors' => $validation['errors'], 'drug_interaction_severity' => $validation['severity'], 'drug_interaction_validated_at' => $validationFailed ? null : now(), 'drug_interaction_status' => $validationFailed ? Prescription::INTERACTION_STATUS_FAILED : Prescription::INTERACTION_STATUS_VALIDATED, 'force_override' => ! $validation['is_safe'] && $forceRequested]);` (`force_override` only when validation actually blocked).
5. If `! $validation['is_safe'] && ! $forceRequested`: return from transaction `['blocked' => true, ...]`, then `back()->withInput()->withErrors(['medication_name' => __($validationFailed ? 'dental.prescriptions.validation_unavailable' : 'dental.prescriptions.interaction_blocked')])->with('drug_interaction_result', $validation);`
6. Otherwise `$prescription->save();` then existing success redirect.

`DrugInteractionService::validatePrescription` must preload active medications using `drug_1`/`drug_2` bidirectional lookup keys (previous `drug_a`/`drug_b` preload SQL failed open) and evaluate contraindications against `diagnosis_text`.

`resources/views/dental/prescriptions/index.blade.php`: above the prescriptions form add:
```blade
@if(session('drug_interaction_result'))
    @php $interaction = session('drug_interaction_result'); @endphp
    <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800 space-y-1">
        @foreach(array_merge($interaction['errors'] ?? [], $interaction['warnings'] ?? []) as $message)
            <p>• {{ $message }}</p>
        @endforeach
    </div>
@endif
```
Inside the prescription form, next to the submit button add:
```blade
<label class="sm:col-span-12 flex items-center gap-2 text-xs font-semibold text-rose-700">
    <input type="checkbox" name="force_prescription" value="1" class="rounded border-rose-300 text-rose-600">
    {{ __('dental.prescriptions.interaction_override') }}
</label>
```
Translations:
- `prescriptions.interaction_blocked` → EN `This prescription was blocked due to drug interactions or allergies. Review the warnings, or tick override to prescribe anyway.` / AR equivalent.
- `prescriptions.interaction_override` → EN `Override interaction warnings and prescribe anyway` / AR equivalent.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test tests/Feature/Dental/DentalPrescriptionSafetyTest.php tests/Feature/DentalP0ParityTest.php`
Expected: PASS (3 + 8 tests).

- [ ] **Step 5: Commit**

```bash
git add app/Http/Controllers/Dental/DentalPrescriptionController.php resources/views/dental/prescriptions/index.blade.php lang/en/dental.php lang/ar/dental.php tests/Feature/Dental/DentalPrescriptionSafetyTest.php
git commit -m "feat(dental): validate dental prescriptions with drug interaction service"
```

---

### Task 6: Voice dictation for clinical notes

**Files:**
- Create: `app/Services/Dental/DentalTranscriptionService.php`
- Modify: `app/Services/Dental/DentalVoiceChartService.php` (delegate transcription, remove private `transcribeAudioFile`, drop `OpenAIClient` dependency)
- Modify: `app/Http/Controllers/Dental/DentalNoteController.php` (`transcribe`)
- Modify: `routes/dental.php` (`POST /notes/transcribe`, clinical permission)
- Modify: `resources/views/dental/notes/index.blade.php` (dictation controls + fetch script)
- Modify: `lang/en/dental.php`, `lang/ar/dental.php` (`notes.dictate*`, `voice.unavailable`, `voice.transcription_failed`)
- Test: `tests/Feature/Dental/DentalNoteDictationTest.php`

**Interfaces:**
- Consumes: `App\Services\OpenAIClient::transcribeAudio(string $audioPath, ?string $language = null): ?string`, `transcribeAndDiarizeWithGPT4o(string $audioPath, ?string $language = 'ar')`, `config('services.openai.key')`.
- Produces: `App\Services\Dental\DentalTranscriptionService` with `public function __construct(protected OpenAIClient $openAIClient)`, `public function available(): bool`, `public function transcribe(UploadedFile $audioFile, string $language = 'auto'): string`; route `dental.notes.transcribe` returning `{success: bool, transcript?: string, message?: string}`.

- [ ] **Step 1: Write the failing test**

```php
<?php

use App\Models\Doctor;
use App\Models\Hospital;
use App\Models\User;
use App\Services\Dental\DentalTranscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->clinic = Hospital::factory()->dental()->create(['name' => 'Dictation Dental']);
    $this->doctorUser = User::factory()->create([
        'role' => 'doctor',
        'hospital_id' => $this->clinic->id,
        'subscription_active' => true,
        'email_verified_at' => now(),
    ]);
    Doctor::factory()->create(['user_id' => $this->doctorUser->id, 'is_active' => true]);
});

it('returns the transcript for an uploaded dictation clip', function () {
    $this->mock(DentalTranscriptionService::class, function ($mock) {
        $mock->shouldReceive('available')->once()->andReturn(true);
        $mock->shouldReceive('transcribe')->once()->andReturn('Patient reports pain on tooth 16.');
    });

    $file = UploadedFile::fake()->create('note.webm', 120, 'audio/webm');

    $this->actingAs($this->doctorUser)
        ->post(route('dental.notes.transcribe'), ['audio' => $file, 'language' => 'en'], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJson([
            'success' => true,
            'transcript' => 'Patient reports pain on tooth 16.',
        ]);
});

it('returns 503 when transcription is not configured', function () {
    $this->mock(DentalTranscriptionService::class, function ($mock) {
        $mock->shouldReceive('available')->once()->andReturn(false);
    });

    $file = UploadedFile::fake()->create('note.webm', 120, 'audio/webm');

    $this->actingAs($this->doctorUser)
        ->post(route('dental.notes.transcribe'), ['audio' => $file], ['Accept' => 'application/json'])
        ->assertStatus(503)
        ->assertJson(['success' => false]);
});

it('returns 422 when the provider returns an empty transcript or the file is invalid', function () {
    $this->mock(DentalTranscriptionService::class, function ($mock) {
        $mock->shouldReceive('available')->once()->andReturn(true);
        $mock->shouldReceive('transcribe')->once()->andReturn('');
    });

    $file = UploadedFile::fake()->create('note.webm', 120, 'audio/webm');

    $this->actingAs($this->doctorUser)
        ->post(route('dental.notes.transcribe'), ['audio' => $file], ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJson(['success' => false]);

    $oversized = UploadedFile::fake()->create('huge.webm', 30000, 'audio/webm');

    $this->actingAs($this->doctorUser)
        ->post(route('dental.notes.transcribe'), ['audio' => $oversized], ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('audio');
});

it('denies note dictation to receptionists', function () {
    $receptionist = User::create([
        'name' => 'Desk Dictation',
        'email' => 'desk.dictation@medcura.test',
        'password' => 'Password123!',
        'role' => 'doctor',
        'parent_user_id' => $this->doctorUser->id,
        'sub_user_role' => 'receptionist',
        'is_sub_user' => true,
        'hospital_id' => $this->clinic->id,
        'is_active' => true,
    ]);

    $file = UploadedFile::fake()->create('note.webm', 120, 'audio/webm');

    $this->actingAs($receptionist)
        ->post(route('dental.notes.transcribe'), ['audio' => $file], ['Accept' => 'application/json'])
        ->assertForbidden();
});
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/Dental/DentalNoteDictationTest.php`
Expected: FAIL — `App\Services\Dental\DentalTranscriptionService` not found / route `dental.notes.transcribe` not defined.

- [ ] **Step 3: Extract transcription service and add endpoint + UI**

`app/Services/Dental/DentalTranscriptionService.php`:
```php
public function __construct(protected OpenAIClient $openAIClient) {}

public function available(): bool
{
    return ! empty(config('services.openai.key')) || ! empty(config('openai.api_key'));
}

public function transcribe(UploadedFile $audioFile, string $language = 'auto'): string
```
`transcribe()` body is the current `DentalVoiceChartService::transcribeAudioFile` logic: create `storage_path('app/dental-voice')` if missing; `$ext = strtolower($audioFile->getClientOriginalExtension() ?: 'webm'); $tempPath = $dir.DIRECTORY_SEPARATOR.Str::uuid().'.'.$ext; $audioFile->move($dir, basename($tempPath));` `$langParam = in_array($language, ['ar', 'en'], true) ? $language : null;` call `transcribeAudio($tempPath, $langParam)`; if empty call `transcribeAndDiarizeWithGPT4o($tempPath, $langParam)` (auto passes `null`, letting the provider detect language instead of forcing Arabic) and join segment `text`; `finally` unlink temp file; return `''` on failure (catch `\Throwable` + `Log::warning`).

`DentalVoiceChartService`: constructor becomes `__construct(DentalTreatmentPlanService $planService, DentalTranscriptionService $transcriptionService, DentalVoiceFallbackParser $fallbackParser)`; `transcribeAndExtract` replaces `$this->transcribeAudioFile($audioFile, $language)` with `$this->transcriptionService->transcribe($audioFile, $language)`; remove private `transcribeAudioFile` and unused `OpenAIClient` import/property.

Add route inside dental group (clinical middleware, defined before `PUT /notes/{note}` for clarity):
```php
Route::post('/notes/transcribe', [DentalNoteController::class, 'transcribe'])
    ->middleware('dental.permission:clinical')
    ->name('notes.transcribe');
```

`DentalNoteController@transcribe(Request $request, DentalClinicContext $context): JsonResponse`:
- Validate `audio` => `['required', 'file', 'max:25600', 'mimes:mp3,wav,m4a,webm,ogg,mpga,mpeg']`, `language` => `['nullable', 'in:auto,ar,en']`.
- `$service = app(DentalTranscriptionService::class);`
- If `! $service->available()` → `response()->json(['success' => false, 'message' => __('dental.voice.unavailable')], 503)`.
- `$text = $service->transcribe($request->file('audio'), $validated['language'] ?? 'auto');`
- If `trim($text) === ''` → `response()->json(['success' => false, 'message' => __('dental.voice.transcription_failed')], 422)`.
- Return `response()->json(['success' => true, 'transcript' => $text])`.

`resources/views/dental/notes/index.blade.php`: in the New Clinical Note form add a dictation row with file input `id="note-audio"` (`accept="audio/*"`), button `type="button" id="note-dictate"` label `{{ __('dental.notes.dictate') }}`, status `<span id="note-dictate-status">`; `@push('scripts')` script builds `FormData` with `audio` + `language=auto`, `fetch('{{ route('dental.notes.transcribe') }}', {method:'POST', headers:{'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept':'application/json'}, body})`, on `res.ok` appends `data.transcript` to `document.querySelector('textarea[name="note_text"]')`, otherwise shows `data.message || '{{ __('dental.notes.dictation_failed') }}'` in the status span; disables button while uploading.

Translations: `notes.dictate` (Dictate / إملاء), `notes.dictating` (Transcribing… / جاري التفريغ النصي…), `notes.dictation_failed` (Dictation failed / فشل التفريغ النصي), `voice.unavailable` (Voice transcription is not configured. / خدمة التفريغ الصوتي غير مهيأة.), `voice.transcription_failed` (Could not transcribe the recording. / تعذّر تفريغ التسجيل الصوتي.) in both languages.

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test tests/Feature/Dental/DentalNoteDictationTest.php tests/Feature/Dental`
Expected: PASS (new 4 tests + all existing dental tests, including voice-to-chart suite).

- [ ] **Step 5: Commit**

```bash
git add app/Services/Dental/DentalTranscriptionService.php app/Services/Dental/DentalVoiceChartService.php app/Http/Controllers/Dental/DentalNoteController.php routes/dental.php resources/views/dental/notes/index.blade.php lang/en/dental.php lang/ar/dental.php tests/Feature/Dental/DentalNoteDictationTest.php
git commit -m "feat(dental): add voice dictation for clinical notes using shared transcription service"
```

---

### Task 7: Full verification, lint and push

**Files:**
- No new files; verifies all changes.

**Interfaces:**
- Consumes: everything from Tasks 1–6.
- Produces: a green test suite and pushed commit.

- [ ] **Step 1: Lint all changed/new PHP files**

Run (PowerShell):
```powershell
$files = git status --porcelain | ForEach-Object { $_.Substring(3).Trim() } | Where-Object { $_ -match '\.php$' }
foreach ($f in $files) { php -l $f }
```
Expected: `No syntax errors detected` for every file.

- [ ] **Step 2: Build frontend assets**

Run: `npm run build`
Expected: `✓ built in ...` with no Tailwind/Vite errors (new classes `bg-primary-50/40`, etc. compile into `public/build/assets/*.css`).

- [ ] **Step 3: Run the full CI test command**

Run:
```powershell
php artisan test tests/Unit/NoDb (Get-ChildItem tests/Feature -Filter 'Phase*.php' | ForEach-Object FullName) tests/Feature/Dental tests/Feature/DentalSpecialtySelectionTest.php tests/Feature/DentalP0ParityTest.php tests/Feature/ComprehensiveRouteSweepTest.php
```
Expected: `Tests: N passed` with 0 failures (after review hardening: 187 passed, 2,787 assertions).

- [ ] **Step 4: Commit any remaining fixes and push**

```bash
git status --short
git push origin main
```
Expected: `origin/main` updated to the new HEAD; untracked user files (`CLONE_SPECIFICATION.md`, `public/demos/medical/images/logo-medical-backup-old.png`, `public/downloads/`) remain untouched and uncommitted.

---

### Task 8: Production deployment and hardening

**Files:**
- No repository files; remote server `/home/u741521150/domains/medcuraai.com`.

**Interfaces:**
- Consumes: pushed `main`, SSH `u741521150@141.136.39.242:65002`, existing backup directory `/home/u741521150/medcura-deploy-backups/`.
- Produces: production running the new HEAD with `APP_DEBUG=false` and verified endpoints.

- [ ] **Step 1: Backup and deploy**

SSH command (Posh-SSH):
```bash
set -eo pipefail
cd /home/u741521150/domains/medcuraai.com
BK=/home/u741521150/medcura-deploy-backups/pre-$(date +%Y%m%d-%H%M%S)
mkdir -p "$BK"
set -a; source .env; set +a
cp -a .env "$BK/.env"
cp -a bootstrap/cache "$BK/bootstrap-cache"
cp -a public/build "$BK/public-build"
mysqldump --single-transaction --quick -h"$DB_HOST" -u"$DB_USERNAME" -p"$DB_PASSWORD" "$DB_DATABASE" 2>/dev/null | gzip > "$BK/database.sql.gz"
echo "BACKUP=$BK"
echo "OLD_HEAD=$(git rev-parse --short HEAD)"
git pull --ff-only origin main
echo "NEW_HEAD=$(git rev-parse --short HEAD)"
php artisan migrate --force --no-ansi
npm run build
php artisan optimize --no-ansi
```
Expected: fast-forward pull, `2026_12_30_000003_dental_review_hardening` migration applied (idempotent on repeat deploys), Vite build succeeds, optimize completes.

- [ ] **Step 2: Disable production debug mode**

```bash
cd /home/u741521150/domains/medcuraai.com
sed -i 's/^APP_DEBUG=true/APP_DEBUG=false/' .env
grep '^APP_DEBUG' .env
php artisan optimize --no-ansi
```
Expected: `APP_DEBUG=false`; `/up` returns 200 and a missing URL returns a generic 404 without `Whoops` or stack trace (`curl -s https://medcuraai.com/definitely-missing | grep -c "Whoops\|Stack trace"` → `0`).

- [ ] **Step 3: Live verification**

```bash
for u in / /login /register /up; do curl -sS -o /dev/null -w "$u=%{http_code}\n" "https://medcuraai.com$u" --max-time 25; done
curl -sS -o /dev/null -w "dental/today(guest)=%{http_code}\n" "https://medcuraai.com/dental/today" --max-time 25
for d in alibabaerp.com fitraschool.ca oakly.app scanitix.com; do curl -sS -o /dev/null -w "$d=%{http_code}\n" "https://$d/" --max-time 15 || true; done
```
Expected: home/login/register/up = 200; `/dental/today` guest = 302; co-hosted domains = 200. Rollback if any check fails: `cp "$BK/.env" .env && php artisan optimize` and `git reset --hard <OLD_HEAD>` (do not restart shared services).
