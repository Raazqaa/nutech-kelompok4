# checkov:skip=CKV_DOCKER_3:Master nginx butuh root untuk port 80, worker berjalan sebagai user nginx
FROM nginx:stable-alpine
RUN apk upgrade --no-cache
COPY nginx.conf /etc/nginx/nginx.conf
COPY default.conf.template /etc/nginx/conf.d/default.conf
HEALTHCHECK --interval=30s --timeout=5s --retries=3 \
    CMD wget -qO- http://127.0.0.1/nginx-health | grep -q ok || exit 1
