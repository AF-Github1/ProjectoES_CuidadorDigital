# Cuidador Digital — Architecture Evolution & Phase 3 Technical Report Reference

This document summarizes how the **Cuidador Digital** platform evolved from Phase 2 conceptual architecture into the production Phase 3 Laravel 12 implementation hosted on AWS (`eu-north-1`, `https://cuidadordigital.store`).

---

## 1. Use Case Traceability Matrix (UC1–UC11)

| UC | Capability | Web / Artisan Entry Point | REST API Entry Point | Domain Service / Events |
|---|---|---|---|---|
| **UC1** | Unified Account Registration & Login | `GET/POST /registo`, `GET/POST /login`, `/definicoes/perfil` | `POST /api/v1/auth/register`, `POST /api/v1/auth/login`, `/api/v1/auth/me` | `AccountRegistrationService`, `LoginController` |
| **UC2** | Medication Dose Confirmation | `POST /tomas/{doseLog}/confirmar` (Home hero card + offline replay) | `POST /api/v1/nuclei/{n}/schedules/{s}/consumption` | `ConsumptionService::confirmDose()`, `DoseConfirmedEvent` |
| **UC3** | Low-Stock & Out-of-Stock Alerts | Stock alert pills on `/inicio`, `/inventario`, `/notificacoes` | `GET /api/v1/nuclei/{n}/notifications` | `LowStockDetectedEvent`, `OutOfStockDetectedEvent`, `HandleLowStockAlert` |
| **UC4** | Medication Inventory Management | `GET/POST /inventario`, `PATCH/DELETE /inventario/{med}` (stock & full edit modals) | `GET/POST/PATCH/DELETE /api/v1/nuclei/{n}/meds` | `MedicationService`, `CheckMedicationExpiryCommand` |
| **UC5** | Medication Schedule / Regimen Management | `GET /regimes/novo`, `POST/PATCH/DELETE /regimes` (multi-med, edit modal, pause/activate) | `GET/POST/PATCH/DELETE /api/v1/nuclei/{n}/schedules` | `ScheduleService` (`materializeForDate`, stale-dose pruning) |
| **UC6** | Automatic Nucleus Creation on Patient Signup | Triggered automatically during `POST /registo` (`role=patient`) | Triggered during `POST /api/v1/auth/register` | `AccountRegistrationService` (`Nucleus` + `NucleusConfig` + Super Admin) |
| **UC7** | Temporary Invites (Link & Short Code) + Governance | `GET /definicoes/convidar`, `POST /nucleos/{n}/convites`, `/convites/{token}`, `POST /convites/codigo`, `/definicoes/membros` | `POST /api/v1/nuclei/{n}/invites`, `POST /api/v1/nuclei/invites/{t}/accept`, `GET/PATCH/DELETE /members`, `POST /super-admin/transfer` | `InviteService`, `NucleusMemberService`, `NucleusPolicy` |
| **UC8** | External Alert Channels & Fallback | `GET/POST/DELETE /definicoes/canais`, `POST /definicoes/canais/{c}/testar` | `GET/POST/DELETE /api/v1/nuclei/{n}/channels` | `ChannelService` (SSRF validation), `SendExternalChannelAlertJob`, `AlertNotificationMail` |
| **UC9** | Monitored Biometrics, Locations & IoT Ingestion | `GET/POST/PATCH/DELETE /metricas`, `GET /localizacoes`, `php artisan device:simulate` | `GET/POST/PATCH/DELETE /api/v1/nuclei/{n}/metrics`, `GET /metrics/records`, `POST /api/process/patients/{p}/metrics\|locations` | `BiometricService`, `LocationService`, `IrregularMetricDetectedEvent`, `AuthenticateDeviceOrSanctum` |
| **UC10** | Dashboard Analytics, Charts & Report Exports | `GET /dashboard`, `GET /dashboard/exportar-csv`, `GET /dashboard/relatorio` | `GET /api/v1/nuclei/{n}/dashboard`, `GET /api/v1/nuclei/{n}/reports/export` | `DashboardService` (versioned cache), `ReportExportService` (UTF-8 BOM CSV + visual report) |
| **UC11** | Scheduled Dose Escalation, Heartbeat & Live Alerts | `doses:dispatch-due`, `devices:check-heartbeat`, `medications:check-expiry`, `GET /nucleos/{n}/estado-vivo` | `GET /api/v1/nuclei/{n}/live-state`, `GET /today-snapshot` | `AlertPipelineService`, `HandleDoseLifecycleAlerts`, `HandleDeviceOfflineAlert`, `NucleusAlertBroadcastEvent` |

---

## 2. Data Model Evolution (Phase 2 ERD → Phase 3 RDS MySQL 8.0 / SQLite)

Phase 3 consolidated the Phase 2 ERD into **15 domain tables** plus **6 Laravel framework tables** (`password_reset_tokens`, `sessions`, `cache`, `jobs`/`job_batches`/`failed_jobs`, `personal_access_tokens`), compatible with both **SQLite `:memory:`** (CI/local testing) and **Amazon RDS MySQL 8.0** (production):

- **Unified Identity (`users`):** Merged separate `Utente`/`Cuidador` auth tables into a single `users` table with `role` (`patient` | `caregiver`), optional `birth_date` and `conditions`, powering unified `web` sessions and `sanctum` tokens.
- **Explicit Nucleus Scoping (`nucleus_id`):** Added direct `nucleus_id` foreign keys with `cascadeOnDelete` across `medications`, `schedules`, `dose_logs`, `metric_configs`, `metric_records`, `location_records`, `channels`, `invite_links`, and `notifications` so multi-nucleus isolation and cascade deletion are enforced at the database layer.
- **Separation of Regimens vs. Occurrences (`schedules` + `medication_schedules` + `dose_logs`):** Separated recurring regimen rules (`times_to_take`, `week_days`, `start_date`, `end_date`) from materialized daily occurrences (`dose_logs` with unique `[schedule_id, medication_id, scheduled_for]` and UC11 `reminder_count`/`last_reminded_at` state).
- **Portable Enum Storage:** All enums use `VARCHAR` columns validated by PHP 8.2 backed enums (`app/Enums/*`) instead of MySQL-specific `ENUM` DDL, avoiding SQLite/MySQL migration divergence.

---

## 3. REST API & OpenAPI 3.0.3 Evolution

- **3-Layer Contract Alignment (`ES_CONTRATOS.yaml` → Phase 3):**
  - **Experience API (`/api/v1/*`):** Full Sanctum Bearer endpoints for mobile/web clients (`auth`, `nuclei`, `config`, `dashboard`, `reports/export`, `invites`, `members`, `super-admin/transfer`, `channels`, `metrics`, `metrics/records`, `notifications`, `meds`, `schedules`, `consumption`, `locations`, `today-snapshot`, `live-state`).
  - **Process API (`/api/process/*`):** Orchestrated workflows and IoT telemetry ingestion (`POST /api/process/patients/{patient}/metrics` and `/locations`) authenticated via per-nucleus `X-Device-Token` or Sanctum Bearer (`device.or.sanctum` middleware).
  - **System API Encapsulation:** Phase 2's raw `/system/*` CRUD endpoints were intentionally kept internal inside `app/Services/*` rather than publicly exposed over HTTP, reducing attack surface while preserving modular service boundaries.
- **Specification:** Complete OpenAPI 3.0.3 document maintained in `docs/openapi.yaml` alongside working `curl` examples in `docs/API.md`.

---

## 4. PWA & Local Offline Cache Architecture

- **Web App Manifest & Service Worker (`public/manifest.webmanifest`, `public/sw.js`):**
  - Cache-First strategy strictly for fingerprinted `/build/*` Vite assets and static icons (`/manifest.webmanifest`, `/images/*`).
  - **Privacy & CSRF Hardening:** Authenticated HTML navigations are intentionally *never* cached in Cache Storage (preventing medical PII leakage on shared devices and stale CSRF tokens); offline navigations receive a branded Portuguese fallback page, and logout purges both `localStorage` (`cd_offline_*`, `cd_local_alerted_v1`) and Cache Storage.
- **Daily Schedule Snapshot & Offline Confirmation Queue (`resources/js/offline-cache.js`):**
  - Home screen fetches `GET /nucleos/{nucleus}/snapshot-hoje` and stores today's medication schedule in `localStorage` (`cd_offline_snapshot_v1_n{id}`).
  - When offline (or when live polling loses connectivity), a 30-second client ticker raises local reminder banners and browser `Notification` alerts for due doses.
  - Clicking `✓ Confirmar toma` offline queues the confirmation with client `confirmed_at` timestamp in `cd_offline_queue_v1`, updates the UI badge to `Pendente de sincronização`, and replays via JSON `POST /tomas/{doseLog}/confirmar` once connectivity returns (preserving items safely if session/CSRF expired with `401`/`419`).

---

## 5. Real-Time Notifications & Alert Pipeline Architecture

- **Event-Driven Queued Pipeline (`AlertPipelineService` + `ShouldQueue` Listeners):**
  - Domain actions emit typed Laravel events (`DoseDueEvent`, `DoseReminderEvent`, `DoseMissedEvent`, `DoseConfirmedEvent`, `LowStockDetectedEvent`, `OutOfStockDetectedEvent`, `IrregularMetricDetectedEvent`, `MedicationExpiryAlertEvent`, `DeviceOfflineEvent`).
  - Queue connections enforce `'after_commit' => true` so SQS/database workers never read uncommitted rows, and all queued jobs/listeners set `$deleteWhenMissingModels = true`.
  - External delivery runs via `SendExternalChannelAlertJob` (3 retries, exponential backoff `30s/120s/300s`, SSRF URL guard, HMAC-SHA256 webhook signature `X-Cuidador-Signature`, SES email via `AlertNotificationMail`) with non-recursive in-app `ChannelFailure` fallback on terminal failure.
- **Dual-Mode Live UI (`resources/js/live-notifications.js`):**
  - **Mode A (WebSockets):** Supports private channel `nucleus.{id}` (`NucleusAlertBroadcastEvent`) when Pusher/Echo is configured.
  - **Mode B (Visibility-Aware HTTP Polling):** Polls `GET /nucleos/{nucleus}/estado-vivo` every 12 seconds when the tab is visible (lightweight `?light=1` on non-Home pages; full state on `/inicio`), updating `[data-unread-badge]`, rendering live slide-in toasts + browser `Notification` alerts, and patching Home screen dose rows, patient status (`Oxigénio`, `Localização`, `Dispositivo`), and hero state in real time.

---

## 6. Observability, Security, Testing & AWS Infrastructure Summary

- **AWS Infrastructure (`terraform/` + `.platform/`):**
  - Provisioned via idempotent Terraform with per-account S3 remote state (`terraform/deploy.ps1`): Elastic Beanstalk (AL2023 PHP 8.3, ALB with ACM TLS + Route 53 alias, CloudWatch log streaming), private encrypted RDS MySQL 8.0, Amazon SQS + DLQ, Amazon SES, CloudWatch Alarms & Dashboard.
  - Post-deploy & config hooks (`01_laravel.sh`, `02_worker_and_cron.sh`, `confighooks/postdeploy/01_config_cache.sh`) serialize `migrate --force` via MySQL `GET_LOCK`, configure PHP-FPM `catch_workers_output = yes` for `cloudwatch_json` structured JSON logs (`X-Request-Id`), and manage `systemd` queue worker + 1-minute scheduler timer.
- **Security Hardening:**
  - `TrustProxies('*')`, `RedirectToHttpsWhenConfigured` (301 HTTP→HTTPS when `APP_URL=https://...`), `SecurityHeaders` (`nosniff`, `SAMEORIGIN`, `Referrer-Policy`, `Permissions-Policy`, HSTS).
  - Strict 4-tier `NucleusPolicy` + cross-nucleus IDOR isolation (`EnsureNucleusMember` + route-scoped checks) + Super-Admin-only `Full` promotion/invite enforcement + SSRF blocking on webhooks + CSV formula-injection neutralization.
- **Quality Gates:**
  - Automated PHPUnit suite (Unit, Feature, API, E2E, Regression), Laravel Pint (`--test`), Vite production build (`npm run build`), GitHub Actions CI (SQLite + MySQL 8.0), and k6 load test (`tests/Performance/load-test.js`).

---

## 7. Live Demo Runbook (5–7 Minutes)

> **Seeded Demo Accounts** (password: `password`, Nucleus: `Núcleo de Teste`):
> - **Utente / Super Admin:** `admin@cuidadordigital.store` (`Teresa Vieira`)
> - **Cuidador (Full):** `caregiverFull@cuidadordigital.store` (`João Pereira`)
> - **Cuidador (Edit):** `caregiverEdit@cuidadordigital.store` (`Ana Silva`)
> - **Cuidador (Basic):** `caregiverBasic@cuidadordigital.store` (`Maria Costa`)

1. **Minute 0–1 — Public Landing & Patient View:**
   - Open `/` → log in as `admin@cuidadordigital.store` (`password`).
   - Show `/inicio` (hero dose card, `Doses de hoje`, low-stock alert for `Brufen 400 mg`). Click `✓ Confirmar toma` to demonstrate UC2 + live stock deduction.
2. **Minute 1–2 — Inventory & Regimes (UC4 + UC5):**
   - Open `/inventario` → show color-coded stock cards, `Atualizar stock` / `Editar` modals, and switch to `Regimes` tab (edit / pause / create regimen).
3. **Minute 2–3 — Dashboard, Charts & Exports (UC10):**
   - Open `/dashboard` → show adherence KPIs, `Tomas por dia` bar chart, `Oxigénio` and `Frequência Cardíaca` threshold line charts (`min_limit` & `max_limit`), switch `Recentes`/`Alertas` notifications, and open `Exportar → Relatório visual / PDF` (`/dashboard/relatorio`) + CSV download.
4. **Minute 3–4 — IoT Biometrics & Real-Time Alerts (UC9 + SD2 + UC11):**
   - Open `/inicio` as `caregiverFull@cuidadordigital.store` (showing `Estado de Teresa` + `Ligar`/`Mensagem` CTAs).
   - Run `php artisan device:simulate 1 --metric=Oxigénio --value=91 --location="Centro de Saúde"` (or POST to `/api/process/patients/1/metrics` with `X-Device-Token`).
   - Within 12 seconds, observe the live critical toast, unread badge update, and updated `Estado de Teresa` (`91% — alerta`, `Centro de Saúde`) on `/inicio`.
5. **Minute 4–5 — Invites, 4-Tier RBAC & Caregiver Onboarding (UC1 + UC7):**
   - On `/definicoes/convidar`, generate a `CD-XXXX-XXXX` invite code/link.
   - Open an incognito window → register a new `Cuidador` account → show 0-nucleus onboarding → accept the invite code → land directly in `Núcleo de Teste`.
   - Show `/definicoes/membros` (role dropdown, `Super admin 🔒`, confirmation modals for transfer/removal) and `/definicoes/canais` (email/webhook alert channel test).
6. **Minute 5–6 — Health Check, API & Cloud Observability:**
   - Open `/api/health` (`{"status":"ok"}`) and highlight `docs/openapi.yaml`, `php artisan test`, and AWS CloudWatch / Terraform deployment.
