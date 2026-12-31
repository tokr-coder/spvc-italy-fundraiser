#!/usr/bin/env bash
# Publish site/ to a cPanel account over SSH.
# GitHub Actions supplies the environment. The private key is never printed.

set -euo pipefail

validate_deploy_path() {
  local path="$1"
  if [[ "$path" != /* ]]; then
    echo "DEPLOY_PATH must be an absolute path, for example /home/USERNAME/public_html" >&2
    return 1
  fi
  if [[ "$path" == *".."* || "$path" == *[[:space:]]* ]]; then
    echo "DEPLOY_PATH must not contain spaces or .." >&2
    return 1
  fi
  local trimmed="${path%/}"
  local depth
  depth=$(awk -F/ '{print NF-1}' <<< "$trimmed")
  if (( depth < 3 )); then
    echo "DEPLOY_PATH is too broad ($path). Use the site folder, for example /home/USERNAME/public_html" >&2
    return 1
  fi
}

validate_ssh_endpoint() {
  local host="$1"
  local user="$2"
  local port="$3"
  if [[ ! "$host" =~ ^[A-Za-z0-9._-]+$ ]]; then
    echo "SSH_HOST must be the server name or IP only, with no https:// and no path." >&2
    return 1
  fi
  if [[ ! "$user" =~ ^[A-Za-z0-9._-]+$ ]]; then
    echo "SSH_USER must be the cPanel username." >&2
    return 1
  fi
  if [[ ! "$port" =~ ^[0-9]+$ ]] || (( port < 1 || port > 65535 )); then
    echo "SSH_PORT must be a port number. Use 22 unless cPanel shows a different SSH port." >&2
    return 1
  fi
}

known_hosts_looks_valid() {
  local file="$1"
  grep -Eq 'ssh-ed25519|ssh-rsa|ecdsa-sha2-|ssh-dss' "$file"
}

prepare_credentials() {
  umask 077
  if [[ -n "${CRED_DIR:-}" ]]; then
    mkdir -p "$CRED_DIR"
    KEY_FILE="${CRED_DIR}/key"
    KNOWN_FILE="${CRED_DIR}/known_hosts"
  else
    KEY_FILE=$(mktemp)
    KNOWN_FILE=$(mktemp)
  fi
  printf '%s\n' "$SSH_PRIVATE_KEY" | tr -d '\r' > "$KEY_FILE"
  printf '%s\n' "$SSH_KNOWN_HOSTS" | tr -d '\r' > "$KNOWN_FILE"

  if ! grep -q 'BEGIN .*PRIVATE KEY' "$KEY_FILE"; then
    echo "SSH_PRIVATE_KEY must be the full private key, including the BEGIN and END lines." >&2
    return 1
  fi
  if ! ssh-keygen -y -P "" -f "$KEY_FILE" >/dev/null; then
    echo "SSH_PRIVATE_KEY could not be read. Use a key with no passphrase, and paste the whole file into the GitHub secret." >&2
    return 1
  fi
  if ! known_hosts_looks_valid "$KNOWN_FILE"; then
    local port="${SSH_PORT:-22}"
    echo "SSH_KNOWN_HOSTS does not look like ssh-keyscan output." >&2
    echo "On your computer run: ssh-keyscan -p ${port} ${SSH_HOST}" >&2
    return 1
  fi
}

require_config() {
  local missing=()
  [[ -n "${SSH_HOST:-}" ]] || missing+=("variable SSH_HOST")
  [[ -n "${SSH_USER:-}" ]] || missing+=("variable SSH_USER")
  [[ -n "${DEPLOY_PATH:-}" ]] || missing+=("variable DEPLOY_PATH")
  [[ -n "${SSH_PRIVATE_KEY:-}" ]] || missing+=("secret SSH_PRIVATE_KEY")
  [[ -n "${SSH_KNOWN_HOSTS:-}" ]] || missing+=("secret SSH_KNOWN_HOSTS")
  if (( ${#missing[@]} > 0 )); then
    echo "Deploy settings are missing. Add them in GitHub: Settings → Secrets and variables → Actions." >&2
    printf ' - %s\n' "${missing[@]}" >&2
    return 1
  fi
  local port="${SSH_PORT:-22}"
  validate_ssh_endpoint "$SSH_HOST" "$SSH_USER" "$port"
  validate_deploy_path "$DEPLOY_PATH"
}

main() {
  require_config

  if [[ ! -d site ]] || [[ -z "$(find site -type f -print -quit)" ]]; then
    echo "Nothing to publish. Add the website files under site/." >&2
    exit 1
  fi

  local port="${SSH_PORT:-22}"
  local dest="${DEPLOY_PATH%/}"
  KEY_FILE=""
  KNOWN_FILE=""
  ERR_FILE=""
  cleanup() { rm -f "${KEY_FILE:-}" "${KNOWN_FILE:-}" "${ERR_FILE:-}"; }
  trap cleanup EXIT
  prepare_credentials

  local -a ssh_opts=(
    -i "$KEY_FILE"
    -p "$port"
    -o IdentitiesOnly=yes
    -o StrictHostKeyChecking=yes
    -o "UserKnownHostsFile=${KNOWN_FILE}"
    -o ConnectTimeout=20
    -o ServerAliveInterval=10
    -o BatchMode=yes
  )

  echo "Publishing site/ to ${SSH_USER}@${SSH_HOST}:${dest}/ on port ${port}"
  ERR_FILE=$(mktemp)
  set +e
  ssh "${ssh_opts[@]}" "${SSH_USER}@${SSH_HOST}" "command -v rsync >/dev/null" 2>"$ERR_FILE"
  local ssh_status=$?
  set -e
  if (( ssh_status != 0 )); then
    cat "$ERR_FILE" >&2
    if [[ -s "$ERR_FILE" ]]; then
      echo "SSH login failed. Confirm the public key is authorized in cPanel, and that SSH_HOST, SSH_USER, SSH_PORT, and SSH_KNOWN_HOSTS all describe that same server." >&2
    else
      echo "Signed in, but rsync is not available on this host." >&2
    fi
    exit 1
  fi

  local rsh="ssh -i ${KEY_FILE} -p ${port} -o IdentitiesOnly=yes -o StrictHostKeyChecking=yes -o UserKnownHostsFile=${KNOWN_FILE} -o ConnectTimeout=20 -o ServerAliveInterval=10 -o BatchMode=yes"
  rsync_site "$rsh" "${SSH_USER}@${SSH_HOST}:${dest}/"
  echo "Publish finished."
}

rsync_site() {
  local rsh="$1"
  local dest="$2"
  local -a ssh_arg=()
  if [[ -n "$rsh" ]]; then
    ssh_arg=(-e "$rsh")
  fi
  rsync -a --delete --itemize-changes --chmod=D755,F644 \
    --exclude=.well-known/ \
    --exclude=cgi-bin/ \
    --exclude=.user.ini \
    --exclude=php.ini \
    --exclude=error_log \
    --exclude=.env \
    --exclude='.env.*' \
    --exclude=config.php \
    --exclude=storage/installed.lock \
    --exclude=storage/originals/ \
    --exclude=storage/processed/ \
    --exclude=storage/logs/ \
    --exclude=storage/cache/ \
    --exclude=media/tiles/ \
    --exclude=media/sponsors/ \
    "${ssh_arg[@]}" \
    site/ "$dest"
}

if [[ "${BASH_SOURCE[0]}" == "$0" ]]; then
  main "$@"
fi
