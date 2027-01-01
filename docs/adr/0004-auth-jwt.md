# ADR 0004: JWT untuk REST API, session untuk web

Status: Diterima

## Konteks
Web memakai form dan session. API dipakai klien tanpa cookie.

## Keputusan
API memakai JWT HS256 berlaku 1 jam (`firebase/php-jwt`). Web tetap memakai session. Kunci JWT dari `JWT_SECRET` atau diturunkan dari `APP_KEY`.

## Alasan
API tidak perlu menyimpan session, dan web tidak perlu diubah.

## Konsekuensi
- Token tidak bisa dibatalkan sebelum kedaluwarsa karena tidak ada daftar blokir.
- Mengganti `APP_KEY` membatalkan semua token (kalau `JWT_SECRET` kosong).
