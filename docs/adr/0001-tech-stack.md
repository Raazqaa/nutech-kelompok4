# ADR 0001: Laravel, PostgreSQL, Redis, dan Nginx

Status: Diterima

## Konteks
Butuh aplikasi web dengan login, peran penjual dan pembeli, serta penawaran yang tidak boleh bentrok.

## Keputusan
Laravel 13 (Blade), PostgreSQL 16, Redis 7 (session dan cache), Nginx di depan PHP-FPM.

## Alasan
- Tim punya latar belakang PHP/Laravel.
- PostgreSQL mendukung penguncian baris (`lockForUpdate`) untuk penawaran.
- Container terpisah memudahkan healthcheck dan monitoring per komponen.

## Konsekuensi
- Slide capstone mencontohkan stack lain (React, Node, Django), jadi pilihan ini perlu dijelaskan saat presentasi.
- Lebih banyak container yang harus dijalankan.
