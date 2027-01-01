# ADR 0002: GitHub Actions dan Jenkins

Status: Diterima

## Konteks
Soal UAS meminta Jenkins, sedangkan slide capstone meminta GitHub Actions.

## Keputusan
GitHub Actions menjalankan tes dan pemeriksaan keamanan. `Jenkinsfile` disiapkan untuk build, SonarQube, dan deploy.

## Alasan
Memenuhi dua petunjuk selama acuan penilaian belum dipastikan.

## Konsekuensi
- Ada dua konfigurasi pipeline yang harus dirawat.
- Pipeline Jenkins belum dijalankan dari awal sampai akhir.
