#!/usr/bin/env bash
# Staging deploy over SSH (CDC 16). Built assets and vendor/ come from CI: no Node.js needed on the host.
# Required env: SSH_HOST, SSH_USER, SSH_KEY (private key), SSH_PATH (app folder, outside the web root).
set -euo pipefail

: "${SSH_HOST:?}" "${SSH_USER:?}" "${SSH_KEY:?}" "${SSH_PATH:?}"

key_file=$(mktemp)
trap 'rm -f "$key_file"' EXIT
printf '%s\n' "$SSH_KEY" > "$key_file"
chmod 600 "$key_file"
ssh_opts=(-i "$key_file" -o StrictHostKeyChecking=accept-new)

release="$(date +%Y%m%d%H%M%S)"

rsync -az --delete -e "ssh ${ssh_opts[*]}" \
  --exclude '.git' --exclude 'node_modules' --exclude 'tests' --exclude '.env' \
  --exclude 'storage/app' --exclude 'storage/logs' --exclude 'storage/framework/sessions' \
  ./ "$SSH_USER@$SSH_HOST:$SSH_PATH/releases/$release/"

ssh "${ssh_opts[@]}" "$SSH_USER@$SSH_HOST" bash -s -- "$SSH_PATH" "$release" <<'REMOTE'
set -euo pipefail
base="$1"; release="$2"; dir="$base/releases/$release"
mkdir -p "$base/shared/storage"
rm -rf "$dir/storage" && ln -s "$base/shared/storage" "$dir/storage"
ln -sfn "$base/shared/.env" "$dir/.env"
cd "$dir"
php artisan migrate --force
php artisan optimize
ln -sfn "$dir" "$base/current"
# keep the last 3 releases
ls -1dt "$base"/releases/* | tail -n +4 | xargs -r rm -rf
REMOTE
