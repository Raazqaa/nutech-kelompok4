# LelangSisa

![Pipeline](https://github.com/Raazqaa/nutech-kelompok4/actions/workflows/pipeline.yml/badge.svg)

Marketplace lelang makanan sisa yang masih layak jual (Laravel 13, PostgreSQL 16, Redis 7, Nginx) dengan pipeline DevSecOps. Proyek UAS DevOpsSec (KBTI210102), Kelompok-4.

## Arsitektur
```mermaid
flowchart TB
  Dev -->|push / PR| GitHub
  GitHub --> Actions[GitHub Actions]
  GitHub -->|webhook| Jenkins
  Jenkins --> Test[Build + Pest] --> Sonar[SonarQube] --> Reg[(Registry)]
  Reg -->|Ansible| Staging[Staging :8081] -->|approval| Prod[Production :8080]
  Prod --> Prometheus --> Grafana
  Prometheus --> Alertmanager --> Discord
  Prod -->|log| Filebeat --> Logstash --> Elasticsearch --> Kibana
```

## Fitur
- Lelang makanan surplus dengan penawaran yang dikunci secara atomik
- REST API dengan autentikasi JWT ([dokumentasi](docs/api.md))
- `/health` (cek database dan Redis) dan `/metrics` (format Prometheus)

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

## CI/CD
### GitHub Actions
| Workflow | Isi |
|---|---|
| `ci.yml` | test dan build image |
| `security-scan.yml` | Gitleaks, Trivy, Checkov, SonarQube |
| `compliance.yml` | Policy as Code (OPA/Conftest) |
| `k8s.yml` | deploy ke cluster kind dan health check |
| `dast.yml` | OWASP ZAP baseline (di Pull Request dan branch `feature/**`) |
| `pipeline.yml` | push ke `develop`/`main`: jalankan cek di atas (kecuali DAST), publish image ke GHCR, deploy staging, deploy production dengan approval dan rollback |

### Jenkins
1. Vault: `docker compose -p lelangsisa-ci -f docker-compose.ci.yml exec -w /workspace jenkins sh scripts/buat-vault.sh`, lalu commit `ansible/group_vars/all_vault.yml` (sudah terenkripsi). `ansible/vault_pass.txt` jangan di-commit.
2. SonarQube: buat token dan Quality Gate (blocker/critical = 0, coverage >= 70%, duplikasi < 15%), jadikan default.
3. Jenkins: tambah credentials `sonarqube-token` (Secret text), `ansible-vault-password` (Secret file), `discord-webhook-url` (Secret text).
4. Buat **Multibranch Pipeline** ke repository ini.
5. Webhook GitHub: `<url-tunnel>/github-webhook/`.

Push ke `develop`: test, scan, deploy staging. Merge ke `main`: approval lalu deploy production.

## Kubernetes
Manifest ada di `k8s/`, panduan di [docs/kubernetes.md](docs/kubernetes.md).

## Demo
- **Rollback:** *Build with Parameters*, centang `SIMULASI_GAGAL` (perlu minimal satu deploy production yang sukses).
- **Alert:** `docker stop lelangsisa-mon-node-exporter-1`, tunggu sekitar 2 menit, cek alert `ServiceDown` di Discord, lalu `docker start lelangsisa-mon-node-exporter-1`.

## Dokumen lain
[Arsitektur](docs/architecture.md) · [Keputusan desain](docs/adr) · [Kontribusi](CONTRIBUTING.md) · [Keamanan](SECURITY.md)
