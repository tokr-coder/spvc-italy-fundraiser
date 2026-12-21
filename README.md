# Italy volleyball trip fundraiser

Website for the Italy volleyball trip fundraiser, published at https://spvcitaly.ignitemp.com. Pages live in `site/` and are published to the cPanel account by GitHub Actions over SSH.

A push to `main` copies `site/` into the account web folder. `cgi-bin/`, `.well-known/`, `.user.ini`, `php.ini`, and `error_log` on the server are left in place.

## One-time hosting setup

Do this once. After it works, publishing is a push to `main`.

The private key belongs only in a GitHub secret. Do not commit it, and do not paste it into chat.

### 1. Confirm the account allows SSH

In cPanel, open **SSH Access**. The page shows the SSH port (often `22`, sometimes another number).

If SSH Access is missing, or the page says shell access is disabled, the host has to enable jailed shell for the account before a deploy can sign in.

### 2. Create a deploy key on your computer

`ssh-keygen` stops with `option requires an argument -- N` when `-N` is present and the empty passphrase after it was dropped by the shell. Leave `-N` off, then press Enter twice when it asks for a passphrase.

PowerShell:

```powershell
New-Item -ItemType Directory -Force -Path "$HOME\.ssh" | Out-Null
ssh-keygen -t ed25519 -C "spvc-italy-fundraiser-deploy" -f "$HOME\.ssh\spvc-italy-deploy"
```

macOS or Linux:

```bash
mkdir -p "$HOME/.ssh"
ssh-keygen -t ed25519 -C "spvc-italy-fundraiser-deploy" -f "$HOME/.ssh/spvc-italy-deploy"
```

When it asks `Enter passphrase`, press Enter. When it asks `Enter same passphrase again`, press Enter again. GitHub needs a key with no passphrase so the publish can run unattended.

That writes two files:

- `spvc-italy-deploy.pub` is the public key. cPanel gets this one.
- `spvc-italy-deploy` is the private key. GitHub gets this one.

### 3. Authorize the public key in cPanel

1. cPanel → **SSH Access** → **Manage SSH Keys** → **Import Key**.
2. Set the name to `github-actions`.
3. Paste the contents of `spvc-italy-deploy.pub` into the public key box.
4. Leave the private key box empty. The private key stays off the server.
5. Return to **Manage SSH Keys**. Under **Public Keys**, open **Manage** for `github-actions`, then click **Authorize**. Login stays closed until that click.

From **General Information** on the cPanel home page, note:

- **Current User**, the cPanel username
- the server name or shared IP address

The SSH host you save in GitHub must be the same name you scan in the next step.

### 4. Record the server host key

This account is on A2 Hosting. SSH there usually uses port `7822`. Use the port printed on **SSH Access** if it shows a different number. The host, the port, and the name you scan must match.

```bash
ssh-keyscan -p 7822 spvcitaly.ignitemp.com
```

Save the full output. You will paste it into GitHub as `SSH_KNOWN_HOSTS`.

Check the login before saving anything in GitHub. On PowerShell the key path uses backslashes:

```bash
ssh -i "$HOME/.ssh/spvc-italy-deploy" -p 7822 USER@spvcitaly.ignitemp.com
```

A jailed shell prompt is enough. You can disconnect after it appears.

### 5. Add GitHub settings

Open the repository **Settings → Secrets and variables → Actions**.

Variables:

| Name | Example | Notes |
| --- | --- | --- |
| `SSH_HOST` | `spvcitaly.ignitemp.com` | Same host you passed to `ssh-keyscan`. |
| `SSH_USER` | `cpaneluser` | cPanel username from Current User. |
| `SSH_PORT` | `7822` | The port shown on SSH Access. A2 Hosting usually uses `7822`. |
| `DEPLOY_PATH` | `/home/cpaneluser/spvcitaly.ignitemp.com` | Document Root for `spvcitaly.ignitemp.com`, copied from cPanel → Domains → Manage. `ignitemp.com` is the WordPress site in `public_html`, so this path has to be the subdomain folder. |

Secrets:

| Name | Value |
| --- | --- |
| `SSH_PRIVATE_KEY` | The entire `spvc-italy-deploy` file, including the `BEGIN` and `END` lines. No passphrase. |
| `SSH_KNOWN_HOSTS` | The full `ssh-keyscan` output. |

Add these before merging the deploy workflow if you can. The merge itself triggers the first publish. If the settings are not there yet, that run fails, and **Actions → Deploy → Re-run jobs** publishes after you add them.

### 6. Confirm the site

When the Deploy workflow is green, open https://spvcitaly.ignitemp.com. The page should say the publish check succeeded. Until that first publish, the subdomain returns 403 because its folder has no index page.

Later site files go in `site/`. HTML, CSS, JavaScript, and PHP in that folder are copied as they are. There is no build step.

## If GitHub cannot reach SSH

Some shared hosts block SSH from GitHub's servers. The log then says the connection timed out, even though your own computer can sign in.

Say so and the publish path can switch to cPanel Git: the server pulls this repository and copies `site/` into the web folder. That uses an outbound connection from the host, which those firewalls allow.
