# Cuidador Digital — Performance Testing (k6)

Repeatable load test suite targeting `t3.micro` + `db.t3.micro` capacity budgets (25 virtual users over 2 minutes).

## Prerequisites

Install [Grafana k6](https://k6.io/docs/get-started/installation/):

- **Windows (winget):** `winget install k6 --source winget`
- **macOS (Homebrew):** `brew install k6`

## Running Against Production (`https://cuidadordigital.store`)

```powershell
$env:BASE_URL="https://cuidadordigital.store"
$env:TEST_EMAIL="admin@cuidadordigital.store"
$env:TEST_PASSWORD="password"
$env:DEVICE_TOKEN="<NUCLEUS_DEVICE_API_TOKEN>"
$env:PATIENT_ID="1"

k6 run --summary-export=tests/Performance/summary.json tests/Performance/load-test.js
```

## Target Thresholds

| Metric | Threshold |
|---|---|
| `http_req_failed` | `< 1%` (`rate<0.01`) |
| `http_req_duration` (`p95`) | `< 500ms` |

Exported metrics in `summary.json` can be cited directly in the Phase 3 Quality Assurance report.
