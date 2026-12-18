# Italy volleyball trip fundraiser

Website for the Italy volleyball trip fundraiser. Pages live in `site/` and are published to the cPanel account by GitHub Actions over SSH.

A push to `main` copies `site/` into the account web folder. `cgi-bin/`, `.well-known/`, `.user.ini`, `php.ini`, and `error_log` on the server are left in place.

## One-time hosting setup

Do this once. After it works, publishing is a push to `main`.

The private key belongs only in a GitHub secret. Do not commit it, and do not paste it into chat.

### 1. Confirm the account allows SSH

In cPanel, open **SSH Access**. The page shows the SSH port (often `22`, sometimes another number).

If SSH Access is missing, or the page says shell access is disabled, the host has to enable jailed shell for the account before a deploy can sign in.

### 2. Create a deploy key on your computer

In Terminal on macOS or Linux, or PowerShell on Windows:

```bash
ssh-keygen -t ed25519 -C "spvc-italy-fundraiser-deploy" -f "$HOME/.ssh/spvc-italy-deploy" -N ""
```

That writes two files:

- `$HOME/.ssh/spvc-italy-deploy.pub` is the public key. cPanel gets this one.
- `$HOME/.ssh/spvc-italy-deploy` is the private key. GitHub gets this one.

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

Replace the host and port with the values from cPanel:

```bash
ssh-keyscan -p 22 server.example.com
```

Save the full output. You will paste it into GitHub as `SSH_KNOWN_HOSTS`.

Check the login before saving anything in GitHub:

```bash
ssh -i "$HOME/.ssh/spvc-italy-deploy" -p 22 USER@server.example.com
```

A jailed shell prompt is enough. You can disconnect after it appears.

### 5. Add GitHub settings

Open the repository **Settings → Secrets and variables → Actions**.

Variables:

| Name | Example | Notes |
| --- | --- | --- |
| `SSH_HOST` | `server.example.com` | Same host you passed to `ssh-keyscan`. No `https://`. |
| `SSH_USER` | `cpaneluser` | cPanel username from Current User. |
| `SSH_PORT` | `22` | The port shown on SSH Access. |
| `DEPLOY_PATH` | `/home/cpaneluser/public_html` | Folder that should become the website. Must be at least three levels deep so the deploy cannot empty the account home. |

Secrets:

| Name | Value |
| --- | --- |
| `SSH_PRIVATE_KEY` | The entire `spvc-italy-deploy` file, including the `BEGIN` and `END` lines. No passphrase. |
| `SSH_KNOWN_HOSTS` | The full `ssh-keyscan` output. |

Add these before merging the deploy workflow if you can. The merge itself triggers the first publish. If the settings are not there yet, that run fails, and **Actions → Deploy → Re-run jobs** publishes after you add them.

### 6. Confirm the site

When the Deploy workflow is green, open the domain. The page should say the publish check succeeded.

Later site files go in `site/`. HTML, CSS, JavaScript, and PHP in that folder are copied as they are. There is no build step.

## If GitHub cannot reach SSH

Some shared hosts block SSH from GitHub's servers. The log then says the connection timed out, even though your own computer can sign in.

Say so and the publish path can switch to cPanel Git: the server pulls this repository and copies `site/` into the web folder. That uses an outbound connection from the host, which those firewalls allow.
