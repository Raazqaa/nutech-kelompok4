# Kubernetes

Manifest di `k8s/`: PostgreSQL, Redis, dan Pod `web` (PHP-FPM, Nginx, scheduler), dengan NetworkPolicy.
Rahasia (`APP_KEY`, `DB_PASSWORD`) dibuat oleh script deploy dan tidak disimpan di repo.
Workflow `Kubernetes` men-deploy manifest ke cluster kind di GitHub Actions lalu mengecek `/health`.

## Menjalankan di laptop
1. Docker Desktop > Settings > Kubernetes > Enable Kubernetes (pilih kubeadm), lalu Apply.
2. Di PowerShell, dari root repo:

```powershell
kubectl config use-context docker-desktop
docker build -f docker/app/Dockerfile --target production -t lelangsisa-app:k8s .
docker build -t lelangsisa-nginx:k8s docker/nginx
powershell -ExecutionPolicy Bypass -File scripts/k8s-deploy.ps1
kubectl -n lelangsisa port-forward service/web 8082:80
```

3. Buka http://localhost:8082
4. Hapus semuanya (termasuk data): `kubectl delete namespace lelangsisa`
