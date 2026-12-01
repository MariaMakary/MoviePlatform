#!/usr/bin/env bash
set -u
cd "$(dirname "$0")/.."
failed=0
fail() { echo "::error::$1"; failed=1; }

for file in $(git ls-files secrets); do
  fail "secrets/$(basename "$file") is committed: remove it with git rm --cached and rotate that secret."
done

for file in secrets.example/*; do
  [ -s "$file" ] && fail "$file is not empty: it must only list the name, the value goes in secrets/."
done

for name in $(grep -rhoE "secret\('[a-z0-9_]+'" --include=*.php gateway/config gateway/app services/*/config services/*/app packages/common/src packages/common/config | sed -E "s/secret\('([a-z0-9_]+)'/\1/" | sort -u); do
  [ -e "secrets.example/$name" ] || fail "secret('$name') is read by the code but secrets.example/$name is missing."
done

for file in $(git ls-files '*.env.example' '.env.example'); do
  for found in $(tr -d '\r' < "$file" | grep -nE '^(APP_KEY|[A-Z_]*(PASSWORD|SECRET|TOKEN|API_KEY|PRIVATE_KEY))=' \
      | grep -vE '=(null)?$' | cut -d= -f1); do
    fail "$file line ${found%%:*}: ${found#*:} must be empty, the value goes in secrets/."
  done
done

for file in $(git grep -lE "BEGIN ([A-Z]+ )?PRIVATE KEY" -- ':!*/tests/Fixtures/*'); do
  fail "$file contains a private key."
done

[ "$failed" -eq 0 ] && echo "Secrets check passed."
exit "$failed"
