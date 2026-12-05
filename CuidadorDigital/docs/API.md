# Cuidador Digital — REST API Quick-Start

Base URL: `https://cuidadordigital.store/api` (local: `http://127.0.0.1:8000/api`).

Full OpenAPI 3.0.3 schema: [`docs/openapi.yaml`](./openapi.yaml).

## 1. Health Check

```bash
curl -s https://cuidadordigital.store/api/health
```

## 2. Register & Login (Sanctum Bearer Token)

```bash
curl -s -X POST https://cuidadordigital.store/api/v1/auth/register \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "role": "patient",
    "name": "Teresa Vieira",
    "email": "teresa.nova@cuidadordigital.store",
    "phone": "+351 961 000 999",
    "password": "password",
    "password_confirmation": "password"
  }'

curl -s -X POST https://cuidadordigital.store/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "email": "admin@cuidadordigital.store",
    "password": "password",
    "device_name": "cli"
  }'
```

## 3. List Nuclei & Create Medication / Schedule

```bash
curl -s https://cuidadordigital.store/api/v1/nuclei \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"

curl -s -X POST https://cuidadordigital.store/api/v1/nuclei/1/meds \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "Ben-u-ron 1000 mg",
    "dosage_quantity": 1,
    "unit_type": "comprimidos",
    "total_quantity": 24,
    "min_quantity": 5
  }'

curl -s -X POST https://cuidadordigital.store/api/v1/nuclei/1/schedules \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "label": "Manhã",
    "medication_ids": [1],
    "times_to_take": ["08:30"],
    "week_days": [0, 1, 2, 3, 4, 5, 6],
    "start_date": "2026-12-06"
  }'
```

## 4. Confirm Dose Consumption (SD1)

```bash
curl -s -X POST https://cuidadordigital.store/api/v1/nuclei/1/schedules/1/consumption \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{}'
```

## 5. Ingest Biometric Telemetry & Location (`X-Device-Token`, SD2)

```bash
curl -s -X POST https://cuidadordigital.store/api/process/patients/1/metrics \
  -H "X-Device-Token: $DEVICE_TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"metric_type": "Oxigénio", "value": 97}'

curl -s -X POST https://cuidadordigital.store/api/process/patients/1/locations \
  -H "X-Device-Token: $DEVICE_TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"latitude": 37.7412, "longitude": -25.6756, "location_name": "Em casa"}'
```

## 6. Dashboard Analytics & CSV Export

```bash
curl -s "https://cuidadordigital.store/api/v1/nuclei/1/dashboard?from=2026-12-01&to=2026-12-07" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"

curl -s -L "https://cuidadordigital.store/api/v1/nuclei/1/reports/export?format=csv" \
  -H "Authorization: Bearer $TOKEN" \
  -o relatorio.csv
```
