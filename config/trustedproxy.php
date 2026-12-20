<?php

// Dibaca middleware TrustProxies bawaan. Kosong = tidak ada proxy dipercaya (bawaan).
// Isi 127.0.0.1 saat aplikasi dibuka lewat tunnel (cloudflared/ngrok) agar skema https terbaca.
return [
    'proxies' => env('TRUSTED_PROXIES'),
];
