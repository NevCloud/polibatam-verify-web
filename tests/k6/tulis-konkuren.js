// PN N-3 (NFR-14 tulis, NFR-27): N peserta memilih peminatan pada DETIK YANG SAMA.
// Membuktikan penghitung nomor pendaftaran (lockForUpdate + UNIQUE) tidak menghasilkan nomor ganda / 500.
// Siapkan akun dulu: lihat tests/k6/README.md. Jalankan:
//   k6 run -e BASE_URL=... -e PP_ID=<peminatan_periode_id> -e JUMLAH=50 tests/k6/tulis-konkuren.js
import http from 'k6/http';
import { check } from 'k6';
import exec from 'k6/execution';
import { Counter } from 'k6/metrics';

const BASE = __ENV.BASE_URL || 'http://127.0.0.1:8000';
const JUMLAH = Number(__ENV.JUMLAH || 50);
const PP_ID = __ENV.PP_ID;
const PASSWORD = __ENV.PASSWORD || 'UjiBeban!2026';
const nomorTerbit = new Counter('nomor_terbit');

export const options = {
  scenarios: {
    serentak: { executor: 'per-vu-iterations', vus: JUMLAH, iterations: 1, maxDuration: '5m' },
  },
  thresholds: {
    'http_req_duration{jenis:tulis}': ['p(95)<3000'], // NFR-14 tulis
    'checks{langkah:pilih}': ['rate==1'],
    nomor_terbit: [`count==${JUMLAH}`],
  },
};

const csrf = (html) => (html.match(/name="_token"\s+value="([^"]+)"/) || [])[1];

export default function () {
  if (!PP_ID) throw new Error('PP_ID wajib diisi');
  const email = `k6-${String(exec.vu.idInTest).padStart(3, '0')}@polibatam-verify.test`;

  const halaman = http.get(`${BASE}/login`);
  const masuk = http.post(`${BASE}/login`, { _token: csrf(halaman.body), email, password: PASSWORD }, { redirects: 0 });
  check(masuk, { 'login 302': (r) => r.status === 302 }, { langkah: 'login' });

  const baru = http.get(`${BASE}/pendaftaran/baru`);
  const token = csrf(baru.body);

  // Semua VU menunggu sampai detik bulat berikutnya agar permintaan tulis benar-benar bersamaan.
  const tunggu = 1000 - (Date.now() % 1000);
  const mulai = Date.now() + tunggu;
  while (Date.now() < mulai) { /* spin */ }

  const r = http.post(`${BASE}/pendaftaran`, { _token: token, peminatan_periode_id: PP_ID },
    { redirects: 0, tags: { jenis: 'tulis' } });
  const ok = check(r, { 'pilih peminatan 302 ke formulir': (x) => x.status === 302 && /\/pendaftaran\/PV-\d{4}-\d{6}$/.test(x.headers.Location || '') },
    { langkah: 'pilih' });
  if (ok) nomorTerbit.add(1);
}
