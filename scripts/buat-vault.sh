#!/bin/sh
# Jalankan di dalam container Jenkins:
#   docker compose -f docker-compose.ci.yml exec -w /workspace jenkins sh scripts/buat-vault.sh
set -eu
OUT=ansible/group_vars/all_vault.yml
PASS=ansible/vault_pass.txt
[ -e "$OUT" ] && { echo "$OUT sudah ada, tidak ditimpa."; exit 1; }
rand() { head -c 24 /dev/urandom | base64 | tr -d '/+=\n'; }
key() { printf 'base64:%s' "$(head -c 32 /dev/urandom | base64 | tr -d '\n')"; }
[ -s "$PASS" ] || rand > "$PASS"
TMP=$(mktemp)
cat > "$TMP" <<EOT
vault_db_password_staging: "$(rand)"
vault_db_password_production: "$(rand)"
vault_app_key_staging: "$(key)"
vault_app_key_production: "$(key)"
EOT
ansible-vault encrypt "$TMP" --vault-password-file "$PASS" --output "$OUT"
rm -f "$TMP"
echo "Selesai. Upload $PASS ke Jenkins sebagai credential 'ansible-vault-password'."
