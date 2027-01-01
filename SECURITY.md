# Keamanan

## Melaporkan celah
Jangan tulis detail celah di issue publik. Laporkan secara privat lewat tab **Security** repository atau langsung ke pengelola.

## Pemeriksaan otomatis
| Alat | Memeriksa |
|---|---|
| GitLeaks | rahasia di commit dan history |
| Trivy | celah HIGH/CRITICAL di image (yang sudah ada perbaikannya) |
| Checkov | konfigurasi Dockerfile, Ansible, GitHub Actions |
| OWASP ZAP | scan baseline aplikasi yang berjalan |
| OPA / Conftest | aturan Dockerfile dan Compose |

## Pengecualian yang disengaja
- Proses induk Nginx dan PHP-FPM berjalan sebagai root (Checkov di-skip dengan alasan).
- Health check internal memakai HTTP.
- ZAP "Big Redirect" pada login dan register: halaman redirect bawaan Laravel.
- Belum ada HTTPS karena hanya berjalan lokal.
