import http from 'k6/http';
import { check, sleep } from 'k6';

const BASE_URL = __ENV.BASE_URL || 'https://cuidadordigital.store';
const TEST_EMAIL = __ENV.TEST_EMAIL || 'admin@cuidadordigital.store';
const TEST_PASSWORD = __ENV.TEST_PASSWORD || 'password';
const DEVICE_TOKEN = __ENV.DEVICE_TOKEN || '';
const PATIENT_ID = __ENV.PATIENT_ID || '1';

export const options = {
    stages: [
        { duration: '30s', target: 10 },
        { duration: '60s', target: 25 },
        { duration: '30s', target: 0 },
    ],
    thresholds: {
        http_req_failed: ['rate<0.01'],
        http_req_duration: ['p(95)<500'],
    },
};

export function setup() {
    const loginRes = http.post(
        `${BASE_URL}/api/v1/auth/login`,
        JSON.stringify({
            email: TEST_EMAIL,
            password: TEST_PASSWORD,
            device_name: 'k6-load-test',
        }),
        { headers: { 'Content-Type': 'application/json', Accept: 'application/json' } }
    );

    if (loginRes.status !== 200) {
        return { token: null, nucleusId: null };
    }

    const body = loginRes.json();
    const token = body.token || null;
    const nucleusId = body.nuclei && body.nuclei.length > 0 ? body.nuclei[0].id : null;

    return { token, nucleusId };
}

export default function (data) {
    // Scenario 1: Health probe
    const healthRes = http.get(`${BASE_URL}/api/health`, {
        headers: { Accept: 'application/json' },
    });
    check(healthRes, {
        'health returns 200': (r) => r.status === 200,
        'health status is ok': (r) => r.json('status') === 'ok',
    });

    // Scenario 2: Authenticated read workflow
    if (data.token && data.nucleusId) {
        const authHeaders = {
            Authorization: `Bearer ${data.token}`,
            Accept: 'application/json',
        };

        const nucleiRes = http.get(`${BASE_URL}/api/v1/nuclei`, { headers: authHeaders });
        check(nucleiRes, { 'nuclei returns 200': (r) => r.status === 200 });

        const dashRes = http.get(`${BASE_URL}/api/v1/nuclei/${data.nucleusId}/dashboard`, { headers: authHeaders });
        check(dashRes, { 'dashboard returns 200': (r) => r.status === 200 });

        const medsRes = http.get(`${BASE_URL}/api/v1/nuclei/${data.nucleusId}/meds`, { headers: authHeaders });
        check(medsRes, { 'meds returns 200': (r) => r.status === 200 });

        const liveRes = http.get(`${BASE_URL}/api/v1/nuclei/${data.nucleusId}/live-state`, { headers: authHeaders });
        check(liveRes, { 'live-state returns 200': (r) => r.status === 200 });
    }

    // Scenario 3: Simulated IoT telemetry ingestion
    if (DEVICE_TOKEN) {
        const metricRes = http.post(
            `${BASE_URL}/api/process/patients/${PATIENT_ID}/metrics`,
            JSON.stringify({ metric_type: 'Oxigénio', value: 97 }),
            {
                headers: {
                    'X-Device-Token': DEVICE_TOKEN,
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
            }
        );
        check(metricRes, { 'telemetry returns 201': (r) => r.status === 201 });
    }

    sleep(1);
}
