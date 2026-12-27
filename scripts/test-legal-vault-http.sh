#!/usr/bin/env bash
set -euo pipefail

WP_PATH="${RUNNER_TEMP}/wp"
WP_CLI="${GITHUB_WORKSPACE}/wp-cli.phar"
BASE_URL="http://127.0.0.1:8080"
wp() { php "$WP_CLI" --path="$WP_PATH" "$@"; }

# Application Password authentication is intentionally enabled only for this
# disposable local runtime; production HTTPS remains required by WordPress.
wp config set WP_ENVIRONMENT_TYPE local --type=constant >/dev/null
wp rewrite structure '/%postname%/' >/dev/null

CLIENT_LOGIN="vault-client-$(openssl rand -hex 4)"
OUTSIDER_LOGIN="vault-outsider-$(openssl rand -hex 4)"
CLIENT_PASSWORD="$(openssl rand -hex 24)"
OUTSIDER_PASSWORD="$(openssl rand -hex 24)"
CLIENT_ID="$(wp user create "$CLIENT_LOGIN" "$CLIENT_LOGIN@example.test" --role=legal_client --user_pass="$CLIENT_PASSWORD" --porcelain)"
OUTSIDER_ID="$(wp user create "$OUTSIDER_LOGIN" "$OUTSIDER_LOGIN@example.test" --role=legal_client --user_pass="$OUTSIDER_PASSWORD" --porcelain)"
CLIENT_APP_PASSWORD="$(wp user application-password create "$CLIENT_ID" "legal-vault-e2e" --porcelain)"
OUTSIDER_APP_PASSWORD="$(wp user application-password create "$OUTSIDER_ID" "legal-vault-e2e-outsider" --porcelain)"
ADMIN_ID="$(wp user get runtime-admin --field=ID)"
CASE_ID="$(wp post create --post_type=sr_legal_case --post_status=private --post_title="Vault HTTP E2E Case" --post_author="$ADMIN_ID" --porcelain)"
wp post meta update "$CASE_ID" _srlc_client_user_id "$CLIENT_ID" >/dev/null

PDF_PATH="${RUNNER_TEMP}/srlc-vault-e2e.pdf"
RESPONSE_PATH="${RUNNER_TEMP}/srlc-vault-upload.json"
DOWNLOAD_PATH="${RUNNER_TEMP}/srlc-vault-downloaded.pdf"
HEADER_PATH="${RUNNER_TEMP}/srlc-vault-download-headers.txt"
SERVER_LOG="${RUNNER_TEMP}/srlc-vault-php-server.log"
cat > "$PDF_PATH" <<'PDF'
%PDF-1.4
1 0 obj
<< /Type /Catalog >>
endobj
trailer
<< /Root 1 0 R >>
%%EOF
PDF

php -S 127.0.0.1:8080 -t "$WP_PATH" "$WP_PATH/index.php" >"$SERVER_LOG" 2>&1 &
SERVER_PID=$!
cleanup() {
  kill "$SERVER_PID" >/dev/null 2>&1 || true
}
trap cleanup EXIT

READY=0
for attempt in $(seq 1 30); do
  if curl -fsS "$BASE_URL/wp-json/" >/dev/null 2>&1; then READY=1; break; fi
  sleep 1
done
if [ "$READY" -ne 1 ]; then
  cat "$SERVER_LOG"
  echo "WordPress PHP server did not become ready." >&2
  exit 1
fi

UPLOAD_STATUS="$(curl -sS -o "$RESPONSE_PATH" -w '%{http_code}' \
  --user "$CLIENT_LOGIN:$CLIENT_APP_PASSWORD" \
  -F "file=@$PDF_PATH;type=application/pdf" \
  "$BASE_URL/wp-json/srlc/v1/cases/$CASE_ID/documents")"
if [ "$UPLOAD_STATUS" != "201" ]; then
  cat "$RESPONSE_PATH"
  cat "$SERVER_LOG"
  echo "Expected private document upload HTTP 201; received $UPLOAD_STATUS." >&2
  exit 1
fi
DOCUMENT_ID="$(jq -er '.id' "$RESPONSE_PATH")"
echo "PASS: assigned client uploads a real multipart PDF through authenticated REST (document $DOCUMENT_ID)"

STORED_NAME="$(wp post meta get "$DOCUMENT_ID" _srlc_storage_name)"
WP_ROOT="$(realpath "$WP_PATH")"
VAULT_DIR="$(wp option get srlc_document_vault_path)"
case "$VAULT_DIR/" in
  "$WP_ROOT/"*) echo "Vault path must be outside the WordPress root." >&2; exit 1 ;;
esac
STORED_PATH="$VAULT_DIR/$STORED_NAME"
cp "$STORED_PATH" "${RUNNER_TEMP}/srlc-vault-original.bin"
printf 'tamper' >> "$STORED_PATH"
TAMPER_STATUS="$(curl -sS -o /dev/null -w '%{http_code}' \
  --user "$CLIENT_LOGIN:$CLIENT_APP_PASSWORD" \
  "$BASE_URL/wp-json/srlc/v1/documents/$DOCUMENT_ID/download")"
cp "${RUNNER_TEMP}/srlc-vault-original.bin" "$STORED_PATH"
if [ "$TAMPER_STATUS" != "500" ]; then
  echo "Expected tampered document to fail closed with HTTP 500; received $TAMPER_STATUS." >&2
  exit 1
fi
echo "PASS: tampered vault object is rejected before download (HTTP 500)"

UNAUTHORIZED_STATUS="$(curl -sS -o /dev/null -w '%{http_code}' \
  --user "$OUTSIDER_LOGIN:$OUTSIDER_APP_PASSWORD" \
  "$BASE_URL/wp-json/srlc/v1/documents/$DOCUMENT_ID/download")"
case "$UNAUTHORIZED_STATUS" in
  401|403) echo "PASS: unrelated client is denied private document download (HTTP $UNAUTHORIZED_STATUS)" ;;
  *) echo "Expected unauthorized download to return 401/403; received $UNAUTHORIZED_STATUS." >&2; exit 1 ;;
esac

DOWNLOAD_STATUS="$(curl -sS -D "$HEADER_PATH" -o "$DOWNLOAD_PATH" -w '%{http_code}' \
  --user "$CLIENT_LOGIN:$CLIENT_APP_PASSWORD" \
  "$BASE_URL/wp-json/srlc/v1/documents/$DOCUMENT_ID/download")"
if [ "$DOWNLOAD_STATUS" != "200" ]; then
  cat "$SERVER_LOG"
  echo "Expected authorized document download HTTP 200; received $DOWNLOAD_STATUS." >&2
  exit 1
fi
cmp "$PDF_PATH" "$DOWNLOAD_PATH"
grep -qi '^X-Content-Type-Options: nosniff' "$HEADER_PATH"
grep -Eqi '^Cache-Control:.*private.*no-store' "$HEADER_PATH"
echo "PASS: authorized download streams the exact original bytes with no-sniff and no-store headers"

test -s "$STORED_PATH"
wp post delete "$DOCUMENT_ID" --force >/dev/null
if [ -e "$STORED_PATH" ]; then
  echo "Private document file remained after record deletion." >&2
  exit 1
fi
echo "PASS: deleting a private document record also removes its vault file"
