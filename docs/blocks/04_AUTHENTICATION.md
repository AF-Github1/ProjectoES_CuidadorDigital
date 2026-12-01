# BLOCK 04 — Authentication (multi-guard: client and admin)

> Prepend `00_SHARED_CONTEXT.md`. Depends on: 01–03. Covers: RF01, RNF04, owner directives 5 and 6 (Laravel auth functions, login ↔ logout).

## Goal
Clients can register, log in and log out. Admins can log in and log out (admins are created by a full admin in Block 14). Use only Laravel's built-in auth primitives, with no starter kit. Breeze and Jetstream assume a `users` table, so they're excluded.

## Current state (verified)
- `config/auth.php` has a single `web` guard → `users` provider → `App\Models\User` (deleted in Block 01). Password broker `users`.
- `bootstrap/app.php` `withMiddleware` is empty.
- `routes/web.php` only has `/` → `welcome`.
- No controllers besides the abstract `Controller`. No views besides `welcome.blade.php`.
- After Block 02, `client` and `admin` have a `remember_token` column.

## Required changes

### Modify
1. `config/auth.php`:
   - `defaults.guard` = `env('AUTH_GUARD', 'client')`, `defaults.passwords` = `'clients'`.
   - Guards: `client` (session, provider `clients`) and `admin` (session, provider `admins`). Remove `web`, or alias it to `clients` provider, so nothing references a missing model.
   - Providers: `clients` (eloquent, `App\Models\Client`) and `admins` (eloquent, `App\Models\Admin`).
   - Passwords: keep a `clients` broker entry for config validity (no reset flow is built).
2. `app/Models/Client.php` and `app/Models/Admin.php`: extend `Illuminate\Foundation\Auth\User as Authenticatable`, use `Notifiable`, keep the `hashed` password cast, and add `getAuthIdentifierName` only if the custom PK isn't picked up automatically (it is, via `$primaryKey`).
3. `bootstrap/app.php` → `withMiddleware`:
   - `$middleware->redirectGuestsTo(fn () => route('login'))`
   - `$middleware->redirectUsersTo(fn () => auth('admin')->check() ? route('admin.dashboard') : route('client.dashboard'))`
4. `routes/web.php`: add route groups (placeholders allowed for dashboards that later blocks will flesh out):
   - `guest:client,admin` group: `GET/POST /login` (`login`, `login.store`), `GET/POST /registo` (`register`, `register.store`).
   - `POST /logout` (`logout`), middleware `auth:client,admin` (Laravel's Authenticate middleware accepts comma-separated guards and passes if authenticated on either).
   - `auth:client` group, prefix `/conta`, name `client.`: `GET /` → `client.dashboard` (placeholder view "Painel do cliente").
   - `auth:admin` group, prefix `/admin`, name `admin.`: `GET /` → `admin.dashboard` (placeholder view "Painel de administração").

### Create
- `app/Http/Controllers/Auth/LoginController.php`:
  - `create()` shows `auth.login`.
  - `store(LoginRequest)`: try `Auth::guard('client')->attempt($creds, $remember)`. If that fails, try `Auth::guard('admin')->attempt(...)`. On success: log out of the *other* guard (only one identity per session), call `$request->session()->regenerate()`, discard `session('url.intended')` if it belongs to the *other* role's prefix (e.g. `/admin` for a client, or `/conta`/`/carrinho`/`/checkout` for an admin), and `redirect()->intended(...)` to the right dashboard. On failure: `back()->withErrors(['email' => __('auth.failed')])->onlyInput('email')`.
  - Throttling: use `RateLimiter` with key `email|ip`, 5 attempts. This is the standard Laravel pattern. Keep it short.
- `app/Http/Controllers/Auth/RegisterController.php`: `create()` and `store(RegisterRequest)`. Create a Client (password is hashed by the cast), `Auth::guard('client')->login($client)`, regenerate the session, redirect to `client.dashboard` with flash `"Conta criada com sucesso."`.
- `app/Http/Controllers/Auth/LogoutController.php` (`__invoke`): `Auth::guard('client')->logout(); Auth::guard('admin')->logout(); $request->session()->invalidate(); $request->session()->regenerateToken();` then redirect to `/` with flash `"Sessão terminada."`.
- `app/Http/Requests/Auth/LoginRequest.php` (email, password, remember) and `RegisterRequest.php` (name, email `unique:client,email` **and** `unique:admin,email`, phone, address nullable, password `confirmed` + `Password::defaults()`).
- Views: `resources/views/layouts/app.blade.php` (**temporary minimal layout**: header with brand placeholder; links Entrar/Registar for guests; name + "Terminar sessão" form button for whoever is logged in; flash message area; `@vite`). Also `auth/login.blade.php`, `auth/register.blade.php`, `client/dashboard.blade.php`, `admin/dashboard.blade.php` (placeholders). Block 08 restyles everything. Here, keep the markup simple and semantic, using Tailwind utilities and `@csrf`.
- `routes/web.php` `/`: keep `welcome` for now, or swap it for a simple `home` view that extends the layout (Block 08 builds the real home). If you swap, delete `welcome.blade.php`.

## Decisions already made
- A single login form serves both roles: client first, then admin. Cross-table email uniqueness is enforced at registration (and later at admin creation), so the order doesn't matter in practice.
- No password reset and no email verification (out of scope, rare).
- Only one active identity per session. Logging in as one role logs out the other.

## Acceptance criteria
- A guest can register and lands on the client dashboard, already logged in.
- The client logs out and becomes a guest again. The session is invalidated.
- A seeded admin logs in through the same form and lands on the admin dashboard.
- Guests hitting `/conta` or `/admin` are redirected to `/login`. Authenticated users hitting `/login` are redirected to their dashboard.
- A client can't open `/admin` (redirected to login, because the client isn't authenticated on the admin guard). An admin can't open `/conta`.

## Tests to write (`tests/Feature/Auth/`)
- `RegistrationTest`: page renders. Valid registration creates the client with a hashed password (`Hash::check`) and authenticates on the `client` guard. Duplicate email (in client or admin) fails. Password confirmation mismatch fails.
- `LoginTest`: client logs in (`assertAuthenticatedAs($c, 'client')`). Admin logs in (`assertAuthenticatedAs($a, 'admin')`, `assertGuest('client')`). Wrong password fails and stays a guest. "Remember me" sets `remember_token`. The 6th rapid failed attempt gets a throttle error.
- `LogoutTest`: client logs out and becomes a guest on both guards. Admin logs out likewise. Logout requires POST (GET returns 405).
- `AccessTest`: guest redirected from `client.dashboard` and `admin.dashboard`. Client blocked from `admin.dashboard`. Admin blocked from `client.dashboard`. Authenticated user redirected away from `/login` and `/registo`.
- Full suite green.

## Out of scope
Permission levels (Block 05), real dashboards, styling.
