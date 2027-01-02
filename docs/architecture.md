# Arsitektur LelangSisa

## Aplikasi
```mermaid
flowchart LR
    U[Browser / klien API] --> N[Nginx]
    N --> A[Laravel PHP-FPM]
    A --> D[(PostgreSQL)]
    A --> R[(Redis)]
    S[Scheduler] --> D
```

## Pipeline GitHub Actions
```mermaid
flowchart LR
    P[Push / PR] --> CI[CI: test dan build]
    P --> SEC[Security Scan: GitLeaks, Trivy, Checkov]
    P --> DAST[DAST: OWASP ZAP]
    P --> OPA[Compliance: OPA dan Conftest]
```

## Deploy dan pemantauan
```mermaid
flowchart LR
    J[Jenkins] --> Q[SonarQube]
    J --> G[Registry lokal]
    J --> X[Ansible]
    X --> ST[Staging :8081]
    X --> PR[Production :8080]
    PR --> M[Prometheus] --> AM[Alertmanager] --> DC[Discord]
    M --> GF[Grafana]
    PR --> FB[Filebeat] --> LS[Logstash] --> ES[(Elasticsearch)] --> KB[Kibana]
```

Alur Jenkins sampai production adalah rancangan yang belum dijalankan penuh.

Keputusan desain ada di folder [adr](adr/).

Webhook GitHub memicu Jenkins otomatis.
