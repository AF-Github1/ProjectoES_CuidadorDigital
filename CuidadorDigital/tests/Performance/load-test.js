import http from 'k6/http';
import { check, sleep } from 'k6';

const BASE_URL = __ENV.BASE_URL || 'https://cuidadordigital.store';
const TEST_EMAILS = (__ENV.TEST_EMAILS || [
    'admin@cuidadordigital.store',
    'caregiverBasic@cuidadordigital.store',
    'caregiverFull@cuidadordigital.store',
    'caregiverEdit@cuidadordigital.store',
].join(',')).split(',').map((e) => e.trim()).filter(Boolean);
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
    const sessions = [];

    for (const email of TEST_EMAILS) {
        const loginRes = http.post(
            `${BASE_URL}/api/v1/auth/login`,
            JSON.stringify({
                email,
                password: TEST_PASSWORD,
                device_name: 'k6-load-test',
            }),
            { headers: { 'Content-Type': 'application/json', Accept: 'application/json' } }
        );

        if (loginRes.status === 200) {
            const body = loginRes.json();
            if (body.token && body.nuclei && body.nuclei.length > 0) {
                sessions.push({
                    token: body.token,
                    nucleusId: body.nuclei[0].id,
                });
            }
        }
    }

    return { sessions };
}

export default function (data) {
    // Scenario 1: Public health probe
    const healthRes = http.get(`${BASE_URL}/api/health`, {
        headers: { Accept: 'application/json' },
    });
    check(healthRes, {
        'health returns 200': (r) => r.status === 200,
        'health status is ok': (r) => r.json('status') === 'ok',
    });

    // Scenario 2: Authenticated read workflow distributed across user sessions to respect per-user throttle:60,1
    if (data.sessions && data.sessions.length > 0) {
        const session = data.sessions[(__VU - 1) % data.sessions.length];
        const authHeaders = {
            Authorization: `Bearer ${session.token}`,
            Accept: 'application/json',
        };

        const endpoints = [
            `${BASE_URL}/api/v1/nuclei`,
            `${BASE_URL}/api/v1/nuclei/${session.nucleusId}/dashboard`,
            `${BASE_URL}/api/v1/nuclei/${session.nucleusId}/meds`,
            `${BASE_URL}/api/v1/nuclei/${session.nucleusId}/live-state?light=1`,
        ];

        const targetUrl = endpoints[__ITER % endpoints.length];
        const res = http.get(targetUrl, { headers: authHeaders });
        check(res, { 'authenticated api returns 200': (r) => r.status === 200 });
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

    sleep(8);
}
