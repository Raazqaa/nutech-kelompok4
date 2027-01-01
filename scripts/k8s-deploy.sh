#!/usr/bin/env bash
# Deploy ke cluster yang sedang aktif. Image lelangsisa-app:k8s dan lelangsisa-nginx:k8s harus sudah ada.
set -euo pipefail
kubectl apply -f k8s/namespace.yaml
# Rahasia dibuat sekali saja, tidak pernah masuk repo.
if ! kubectl -n lelangsisa get secret lelangsisa-secret >/dev/null 2>&1; then
  kubectl -n lelangsisa create secret generic lelangsisa-secret \
    --from-literal=APP_KEY="base64:$(openssl rand -base64 32)" \
    --from-literal=DB_PASSWORD="$(openssl rand -hex 24)"
fi
kubectl apply -f k8s/
kubectl -n lelangsisa rollout status deployment/db --timeout=180s
kubectl -n lelangsisa rollout status deployment/redis --timeout=120s
kubectl -n lelangsisa rollout status deployment/web --timeout=240s
