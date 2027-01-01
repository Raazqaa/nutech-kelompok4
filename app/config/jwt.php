<?php

return [
    // Kalau JWT_SECRET kosong, kunci diturunkan dari APP_KEY (yang sudah rahasia).
    'secret' => env('JWT_SECRET') ?: hash_hmac('sha256', 'lelangsisa-jwt', (string) env('APP_KEY')),
    'ttl' => (int) env('JWT_TTL', 3600),
    'issuer' => 'lelangsisa',
];
