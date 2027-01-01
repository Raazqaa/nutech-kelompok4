FROM prom/prometheus:v2.55.1
COPY prometheus.yml alert.rules.yml /etc/prometheus/
USER nobody
HEALTHCHECK --interval=30s --timeout=5s --retries=3 \
    CMD wget -qO- http://127.0.0.1:9090/-/healthy || exit 1
