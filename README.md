# LelangSisa

Marketplace lelang makanan sisa layak jual (Laravel, PostgreSQL, Redis, Nginx) dengan pipeline DevSecOps.

## Arsitektur
```mermaid
flowchart LR
  Dev -->|push / PR| GitHub -->|webhook| Jenkins
  Jenkins --> Test[Pest] --> Sonar[SonarQube] --> Reg[(Registry)]
  Reg -->|Ansible| Staging[Staging :8081] -->|approval| Prod[Production :8080]
  Prod --> Prometheus --> Grafana
  Prometheus --> Alertmanager --> Discord
  Prod -->|log| Filebeat --> Logstash --> Elasticsearch --> Kibana
```

## Menjalankan lokal (Windows 11 + Docker Desktop)
1. Salin `.env.example` ke `.env`, isi `SONAR_DB_PASSWORD` dan `GRAFANA_ADMIN_PASSWORD`.
2. Buat `monitoring/alertmanager/discord_url.txt` berisi URL webhook Discord (tidak ikut git).
3. Jalankan berurutan:
```
docker compose up -d --build
docker compose -p lelangsisa-ci -f docker-compose.ci.yml up -d --build
docker compose -p lelangsisa-mon -f docker-compose.monitoring.yml up -d
docker compose -p lelangsisa-elk -f docker-compose.elk.yml up -d
python elk/kibana/setup.py
```

| Layanan | Alamat |
|---|---|
| Production / Staging | localhost:8080 / 8081 |
| Jenkins / SonarQube | localhost:8088 / 9000 |
| Prometheus / Alertmanager / Grafana | localhost:9090 / 9093 / 3000 |
| Kibana | localhost:5601 |

## Menyiapkan pipeline
1. Vault: `docker compose -p lelangsisa-ci -f docker-compose.ci.yml exec -w /workspace jenkins sh scripts/buat-vault.sh`, lalu commit `ansible/group_vars/all_vault.yml` (sudah terenkripsi). `ansible/vault_pass.txt` jangan di-commit.
2. SonarQube: buat token. Buat Quality Gate (new blocker/critical issues = 0, coverage >= 70%, duplikasi < 15%) dan jadikan default.
3. Jenkins: instal plugin yang disarankan. Tambah credentials: `sonarqube-token` (Secret text), `ansible-vault-password` (Secret file), `discord-webhook-url` (Secret text).
4. Jenkins: buat **Multibranch Pipeline** ke repo GitHub ini (wajib multibranch, karena pipeline memakai nama branch).
5. Webhook GitHub: `<url-tunnel>/github-webhook/`, event Push dan Pull request.

## Trigger pipeline
Push ke `develop`: test, scan, deploy staging. Merge ke `main`: lanjut approval dan deploy production.
Demo rollback: *Build with Parameters*, centang `SIMULASI_GAGAL` (perlu minimal satu deploy production yang sudah sukses).

## Demo kegagalan (container down)
`docker stop lelangsisa-mon-node-exporter-1`, tunggu sekitar 2 menit, lihat alert ServiceDown di Prometheus dan Discord, lalu `docker start lelangsisa-mon-node-exporter-1`.

![Pipeline](https://github.com/Raazqaa/nutech-kelompok4/actions/workflows/pipeline.yml/badge.svg)
