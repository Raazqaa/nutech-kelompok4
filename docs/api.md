# REST API LelangSisa

Base URL lokal: `http://localhost:8080/api`. Kirim header `Accept: application/json`.
Endpoint yang butuh login memakai header `Authorization: Bearer <token>`.

| Method | Endpoint | Akses | Body |
|---|---|---|---|
| POST | `/register` | semua | name, email, role (`seller`/`buyer`), password, password_confirmation |
| POST | `/login` | semua | email, password |
| GET | `/auctions` | semua | - |
| GET | `/auctions/{id}` | semua | - |
| GET | `/me` | login | - |
| POST | `/auctions` | penjual | title, description, category, quantity, starting_price, min_increment, expires_at, ends_at |
| PUT | `/auctions/{id}` | penjual pemilik | sama seperti POST |
| DELETE | `/auctions/{id}` | penjual pemilik | - |
| POST | `/auctions/{id}/bids` | pembeli | amount |

## Keamanan
- Token JWT HS256, berlaku 1 jam (`JWT_TTL`). Kunci dari `JWT_SECRET`, atau diturunkan dari `APP_KEY`.
- Role dibaca dari database pada setiap request, bukan dari isi token.
- Login dan register dibatasi 5 kali per menit per email. API dibatasi 60 request per menit per IP.
- Keterbatasan: token tidak bisa dibatalkan sebelum kedaluwarsa (tidak ada daftar blokir).
