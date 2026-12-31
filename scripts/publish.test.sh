#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."
# shellcheck source=scripts/publish.sh
source scripts/publish.sh

fail() {
  echo "FAIL: $*" >&2
  exit 1
}

expect_fail() {
  local desc="$1"
  shift
  if "$@" >/dev/null 2>&1; then
    fail "$desc was accepted"
  fi
}

expect_fail "relative path" validate_deploy_path "public_html"
expect_fail "account home" validate_deploy_path "/home/user"
expect_fail "parent directory" validate_deploy_path "/home/user/../public_html"
expect_fail "filesystem root" validate_deploy_path "/"
expect_fail "spaced path" validate_deploy_path "/home/user/My Site"
validate_deploy_path "/home/user/public_html" || fail "public_html rejected"
validate_deploy_path "/home/user/public_html/" || fail "trailing slash rejected"
validate_deploy_path "/home2/user/italy.example.com" || fail "addon docroot rejected"

expect_fail "url host" validate_ssh_endpoint "https://example.com" "user" "22"
expect_fail "user with a space" validate_ssh_endpoint "example.com" "user name" "22"
expect_fail "word port" validate_ssh_endpoint "example.com" "user" "ssh"
expect_fail "port zero" validate_ssh_endpoint "example.com" "user" "0"
validate_ssh_endpoint "server.example.com" "spvc_user" "2222" || fail "hostname rejected"
validate_ssh_endpoint "192.0.2.10" "user" "22" || fail "ipv4 rejected"

output=$(
  SSH_HOST='' \
  SSH_USER=me \
  DEPLOY_PATH=/home/me/public_html \
  SSH_PRIVATE_KEY=supersecretvalue \
  SSH_KNOWN_HOSTS=present \
  require_config 2>&1 || true
)
[[ "$output" == *"variable SSH_HOST"* ]] || fail "missing host was not named"
[[ "$output" != *"supersecretvalue"* ]] || fail "private key leaked into the error"

tmp=$(mktemp)
trap 'rm -f "$tmp"' EXIT
printf 'example.com ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIFakeKeyForTestsOnly\n' > "$tmp"
known_hosts_looks_valid "$tmp" || fail "ed25519 known_hosts rejected"
printf 'not a host key\n' > "$tmp"
if known_hosts_looks_valid "$tmp"; then
  fail "plain text was accepted as known_hosts"
fi

keydir=$(mktemp -d)
chmod 700 "$keydir"
ssh-keygen -t ed25519 -f "$keydir/id" -N "" -q
private_key=$(cat "$keydir/id")
crlf_key=$(printf '%s\n' "$private_key" | sed 's/$/\r/')
marker=$(printf '%s\n' "$private_key" | sed -n '2p')
hosts_line='example.com ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIFakeKeyForTestsOnly'
cred_dir=$(mktemp -d)
cred_output=$(
  CRED_DIR="$cred_dir" \
  SSH_HOST=example.com \
  SSH_PORT=22 \
  SSH_PRIVATE_KEY="$crlf_key" \
  SSH_KNOWN_HOSTS="$hosts_line" \
  prepare_credentials 2>&1
) || fail "a real key with Windows line endings was rejected"
[[ "$cred_output" != *"$marker"* ]] || fail "key material leaked while preparing credentials"
ssh-keygen -y -P "" -f "$cred_dir/key" >/dev/null || fail "prepared key did not load"
grep -q $'\r' "$cred_dir/key" && fail "carriage returns were left in the key"
rm -rf "$cred_dir"

ssh-keygen -t ed25519 -f "$keydir/locked" -N "test-passphrase" -q
locked_key=$(cat "$keydir/locked")
locked_dir=$(mktemp -d)
locked_output=$(
  CRED_DIR="$locked_dir" \
  SSH_HOST=example.com \
  SSH_PRIVATE_KEY="$locked_key" \
  SSH_KNOWN_HOSTS="$hosts_line" \
  prepare_credentials 2>&1 || true
)
[[ "$locked_output" == *"passphrase"* ]] || fail "passphrase key was accepted"
[[ "$locked_output" != *"test-passphrase"* ]] || fail "passphrase leaked"
rm -rf "$locked_dir" "$keydir"

webroot=$(mktemp -d)
mkdir -p "$webroot/cgi-bin" "$webroot/.well-known"
printf 'keep\n' > "$webroot/cgi-bin/keep"
printf 'cert\n' > "$webroot/.well-known/acme"
printf 'old\n' > "$webroot/old-page.html"
printf 'php\n' > "$webroot/php.ini"
rsync_site "" "$webroot/"
grep -q "bootstrap.php" "$webroot/index.php" || fail "site index was not published"
[[ ! -f "$webroot/old-page.html" ]] || fail "removed page was left on the server"
printf 'secret\n' > "$webroot/config.php"
mkdir -p "$webroot/storage/originals" "$webroot/media/tiles" "$webroot/media/sponsors"
printf 'keep-original\n' > "$webroot/storage/originals/keep.jpg"
printf 'keep-tile\n' > "$webroot/media/tiles/tile-1.jpg"
printf 'keep-logo\n' > "$webroot/media/sponsors/sponsor-1.png"
rsync_site "" "$webroot/"
[[ "$(cat "$webroot/config.php")" == "secret" ]] || fail "config.php was overwritten"
[[ "$(cat "$webroot/storage/originals/keep.jpg")" == "keep-original" ]] || fail "original uploads were deleted"
[[ "$(cat "$webroot/media/tiles/tile-1.jpg")" == "keep-tile" ]] || fail "published tiles were deleted"
[[ "$(cat "$webroot/media/sponsors/sponsor-1.png")" == "keep-logo" ]] || fail "sponsor logos were deleted"
[[ "$(cat "$webroot/cgi-bin/keep")" == "keep" ]] || fail "cgi-bin was overwritten"
[[ "$(cat "$webroot/.well-known/acme")" == "cert" ]] || fail ".well-known was overwritten"
[[ "$(cat "$webroot/php.ini")" == "php" ]] || fail "php.ini was overwritten"
rm -rf "$webroot"

echo "publish checks passed"
