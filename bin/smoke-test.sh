#!/usr/bin/env bash
# End-to-end check against the running stack (make up): CSRF, registration, login of the 2017 demo user
# with transparent rehash, and the welcome page. Run with `make smoke`.
set -euo pipefail

BASE_URL="http://localhost:$(sed -n 's/^HTTP_PORT=//p' .env)"
JAR="$(mktemp)"
trap 'rm -f "$JAR"' EXIT

sql() { docker compose exec -T db sh -c 'mariadb -N -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' <<<"$1"; }
csrf() { curl -fsS -b "$JAR" -c "$JAR" "$BASE_URL$1" | sed -n 's/.*name="csrf_token" value="\([0-9a-f]*\)".*/\1/p'; }
post() { curl -sS -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" -H "X-CSRF-Token: $1" --data "$2" "$BASE_URL/ajax.php"; }
expect() { [ "$2" = "$3" ] || { echo "FAIL: $1 (expected $3, got $2)"; exit 1; }; echo "ok: $1"; }
page_shows() { curl -fsS -b "$JAR" "$BASE_URL/" | grep -qF "$1" || { echo "FAIL: page does not show '$1'"; exit 1; }; echo "ok: page shows '$1'"; }

token="$(csrf /)"
expect 'POST without CSRF token is rejected' "$(post '' 'act=login&username=demo&password=demo-password')" 403

user="smoke$RANDOM$RANDOM"
expect 'registration' "$(post "$(csrf /register.php)" "act=register&username=$user&password1=smoke-password&password2=smoke-password")" 201
page_shows "Welcome, $user!"
expect 'logout' "$(post "$(csrf /)" 'act=logout')" 200

expect 'demo user starts with a 2017 MD5 hash' "$(sql "SELECT salt IS NOT NULL FROM users WHERE username = 'demo'")" 1
expect 'wrong password' "$(post "$(csrf /)" 'act=login&username=demo&password=wrong-password')" 401
expect 'demo login' "$(post "$(csrf /)" 'act=login&username=demo&password=demo-password')" 200
expect 'demo hash is now Argon2id' "$(sql "SELECT LEFT(password, 10) FROM users WHERE username = 'demo'")" '$argon2id$'
expect 'legacy salt is cleared' "$(sql "SELECT salt IS NULL FROM users WHERE username = 'demo'")" 1
page_shows 'Welcome, demo!'

echo 'Smoke test passed.'
