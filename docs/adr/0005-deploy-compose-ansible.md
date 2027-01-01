# ADR 0005: Deploy dengan Docker Compose lewat Ansible

Status: Diterima (Kubernetes belum dikerjakan)

## Konteks
Staging dan production berjalan di satu laptop.

## Keputusan
Ansible menjalankan Docker Compose dengan nama project terpisah: staging di port 8081, production di 8080.

## Alasan
Ringan untuk satu mesin, dan sesuai soal UAS yang meminta Ansible serta Compose.

## Konsekuensi
- Tidak ada penskalaan otomatis atau banyak node.
- Slide capstone meminta manifest Kubernetes; itu pekerjaan lanjutan.
