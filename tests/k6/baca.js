// PN N-3 (NFR-14, NFR-20): beban operasi baca. Halaman publik + API admin (Bearer).
// Jalankan: k6 run -e BASE_URL=https://staging.example -e TOKEN_SILAU=... -e VU=500 tests/k6/baca.js
import http from 'k6/http';
import { check, sleep } from 'k6';

const BASE = __ENV.BASE_URL || 'http://127.0.0.1:8000';
const VU = Number(__ENV.VU || 500);
const TOKEN = __ENV.TOKEN_SILAU || '';

export const options = {
  scenarios: {
    puncak: {
      executor: 'ramping-vus',
      stages: [
        { duration: __ENV.NAIK || '1m', target: VU },
        { duration: __ENV.TAHAN || '3m', target: VU },
        { duration: '30s', target: 0 },
      ],
    },
  },
  thresholds: {
    'http_req_duration{jenis:baca}': ['p(95)<2000'], // NFR-14 baca
    'http_req_failed': ['rate<0.01'],
    checks: ['rate>0.99'],
  },
};

const publik = ['/', '/katalog', '/kebijakan-privasi', '/login'];

export default function () {
  const tag = { tags: { jenis: 'baca' } };
  const r = http.get(BASE + publik[Math.floor(Math.random() * publik.length)], tag);
  check(r, { 'publik 200': (x) => x.status === 200 });

  if (TOKEN) {
    const h = { headers: { Authorization: `Bearer ${TOKEN}`, Accept: 'application/json' }, tags: { jenis: 'baca' } };
    const a = http.get(`${BASE}/api/v1/verifikasi-berkas?per_page=20`, h);
    check(a, { 'antrean 200': (x) => x.status === 200 });
  }
  sleep(1 + Math.random() * 2); // jeda berpikir pengguna
}
