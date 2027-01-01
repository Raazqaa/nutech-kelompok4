#!/usr/bin/env bash
# Scan SonarQube di runner GitHub Actions: server sementara, quality gate dibuat otomatis.
# Dijalankan dari root repo, setelah app/coverage/clover.xml ada.
set -euo pipefail

URL=http://localhost:9000
PASS="Aa1!$(openssl rand -hex 16)"
# Login bawaan server sementara; langsung diganti dengan password acak di bawah.
ADMIN=admin

docker run -d --name sonarqube -p 9000:9000 \
  -e SONAR_ES_BOOTSTRAP_CHECKS_DISABLE=true sonarqube:10.7-community >/dev/null

echo "Menunggu SonarQube siap..."
for i in $(seq 1 60); do
  curl -fsS "$URL/api/system/status" 2>/dev/null | grep -q '"status":"UP"' && break
  if [ "$i" = 60 ]; then docker logs --tail 50 sonarqube; exit 1; fi
  sleep 5
done

api() { curl -fsS -u "$ADMIN:$PASS" -X POST "$URL/api/$1" "${@:2}"; }

curl -fsS -u "$ADMIN:$ADMIN" -X POST "$URL/api/users/change_password" \
  --data-urlencode "login=$ADMIN" --data-urlencode "previousPassword=$ADMIN" --data-urlencode "password=$PASS"

# Ambang sama dengan Jenkins. Berlaku untuk seluruh kode, karena server baru tidak punya riwayat.
api qualitygates/create -d name=lelangsisa >/dev/null
condition() { api qualitygates/create_condition -d gateName=lelangsisa -d "metric=$1" -d "op=$2" -d "error=$3" >/dev/null; }
condition coverage LT 70
condition duplicated_lines_density GT 15
condition blocker_violations GT 0
condition critical_violations GT 0
api qualitygates/set_as_default -d name=lelangsisa

TOKEN=$(api user_tokens/generate -d name=ci -d type=GLOBAL_ANALYSIS_TOKEN | jq -r .token)
echo "::add-mask::$TOKEN"

mkdir -p report
status=0
docker run --rm --network host --user "$(id -u):$(id -g)" \
  -e SONAR_HOST_URL="$URL" -e SONAR_TOKEN="$TOKEN" -e SONAR_USER_HOME=/tmp/.sonar \
  -v "$PWD:$PWD" -w "$PWD/app" \
  sonarsource/sonar-scanner-cli:11 -Dsonar.working.directory="$PWD/app/.scannerwork" -Dsonar.qualitygate.wait=true -Dsonar.qualitygate.timeout=300 2>&1 | tee report/scanner.log || status=$?

# Project key diambil dari laporan scanner. File ini hanya ada kalau analisis berhasil terkirim.
KEY=$(sed -n 's/^projectKey=//p' app/.scannerwork/report-task.txt 2>/dev/null || true)
if [ -z "$KEY" ]; then
  echo "::error::Scanner gagal sebelum mengirim analisis. Lihat report/scanner.log."
  docker logs --tail 100 sonarqube > report/server.log 2>&1 || true
  exit 1
fi
curl -fsS -u "$ADMIN:$PASS" "$URL/api/qualitygates/project_status?projectKey=$KEY" > report/quality-gate.json ||
  echo "::warning::Gagal mengambil hasil quality gate untuk project $KEY"
{
  echo "## SonarQube Quality Gate"
  echo '| Metrik | Nilai | Status |'
  echo '|---|---|---|'
  jq -r '.projectStatus.conditions[] | "| \(.metricKey) | \(.actualValue // "-") | \(.status) |"' report/quality-gate.json || true
} >> "${GITHUB_STEP_SUMMARY:-/dev/stdout}"

exit "$status"