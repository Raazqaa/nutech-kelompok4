# Panduan Kontribusi

## Branch
- `main`: siap rilis. `develop`: integrasi.
- `feature/*` dibuat dari `develop`, masuk lewat PR ke `develop`.
- `hotfix/*` dibuat dari `main`, di-merge ke `main` dan `develop`.

## Sebelum commit
1. Aktifkan hook sekali: `git config core.hooksPath .githooks` (butuh Docker).
2. Jalankan tes: `cd app` lalu `vendor/bin/pest`.

## Commit dan PR
- Format pesan: `feat:`, `fix:`, `docs:`, `ci:`, `test:`.
- Commit memakai akun sendiri untuk pekerjaan sendiri.
- PR butuh minimal 1 review dan semua check hijau.
