# ADR 0003: Ansible Vault dan GitLeaks

Status: Diterima

## Konteks
Repository publik, jadi password, kunci aplikasi, dan webhook tidak boleh masuk git.

## Keputusan
Rahasia deploy dienkripsi dengan Ansible Vault. File `.env` diabaikan git. GitLeaks memeriksa setiap commit (hook) dan seluruh history (pipeline).

## Alasan
Ansible sudah dipakai untuk deploy, jadi tidak perlu server rahasia tambahan.

## Konsekuensi
- Password Vault harus disimpan di luar repository.
- Hook perlu diaktifkan sekali per clone: `git config core.hooksPath .githooks`.
