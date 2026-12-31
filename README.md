# Italy volleyball trip fundraiser

Fundraising website for a youth volleyball team travelling from Grande Prairie, Alberta to Pordenone, Italy. The public site is published at https://spvcitaly.ignitemp.com.

The application is PHP, MySQL, HTML, CSS, and JavaScript. It is built for typical cPanel hosting: no Docker, no Node server, and no always-running process. The live mosaic uses lightweight polling.

## What the site does

- Public pages for the campaign, team, trip, destination, sponsorship, and contact.
- **Journey to Italy:** named sponsorships for getting there, Venice, Verona, and Pordenone, plus published stories and updates.
- **Italian Flag Mosaic:** photo, selfie, and text tiles with separate processing.
- Stripe Checkout for payments. Card details never touch this server.
- After payment, a clean moderation result publishes the tile automatically. Flagged tiles stay hidden until an administrator reviews them.
- OpenRouter moderation and a local text filter flag submissions for human review. Missing keys, API failures, unparsed responses, and missing images also flag.
- Administration for content, journey, mosaic, moderation, payments, and sponsors.
- Full-screen live mosaic at `/mosaic/live`, with the participation URL and QR code on screen.

Placeholder names, photos, and trip notes are used until real content is supplied.

## Local setup

1. Install PHP 8.1+ with GD, PDO MySQL, mbstring, curl, and fileinfo, plus MySQL or MariaDB.
2. Copy `site/config.example.php` to `site/config.php` and fill in the database settings.
3. From `site/`, run `composer install`.
4. Create the database, then install:

```bash
php site/app/bin/install.php admin@example.com 'choose-a-long-password' 'Administrator'
php -S 127.0.0.1:8080 -t site site/router.php
```

For local payment testing, set `app.env` to `local` and `stripe.simulate` to `true`. Leave simulation off on the public site.

Text tiles use one Message field. Supporters can enter line breaks. After changing text layout, use **Re-render text tiles** on the admin mosaic page so existing messages pick up the new rendering.

Removing a tile hides it from the flag. Rows and columns can be changed once no reserved, pending, or approved tiles remain. Use **Reset mosaic** on the admin mosaic page to clear every square, including removed ones, and make the whole flag available again. Payments stay in the payments list.

## cPanel deployment

GitHub Actions still copies `site/` to the subdomain document root. After a publish:

1. In cPanel, create a MySQL database and user.
2. Copy `config.example.php` to `config.php` in the document root and add database, Stripe, and OpenRouter keys.
3. Open `/install` and enter the setup token from `config.php`, or run `php app/bin/install.php` over SSH.
4. Point the Stripe webhook at `https://spvcitaly.ignitemp.com/webhooks/stripe` and use the webhook signing secret in `config.php`.
5. Confirm PHP can write to `storage/` and `media/tiles/`.

Deploys leave `config.php`, original uploads, processed files, and published tiles in place.

Required PHP extensions: `gd`, `pdo_mysql`, `mbstring`, `curl`, `fileinfo`, `json`.

## Payments and moderation

Stripe Checkout collects payment. The webhook verifies the Stripe signature and records each event once. The browser return page is not treated as proof of payment.

A paid tile is reviewed automatically. If moderation does not flag it, the tile is published to the public mosaic and live display. If moderation flags it, the tile stays **Paid – Pending Approval** until an administrator approves or rejects it. The fundraising total includes the payment once it is confirmed. Nothing is published before payment.

If payment fails or is abandoned, the temporary reservation expires and the tile becomes available again. Flagged tiles stay in the admin queue for approve or reject. Reject sends the tile back to the sponsor for revision and keeps it with that transaction until a replacement is published or a refund is recorded. A clean revision publishes automatically. A flagged revision stays in review. After each admin decision the next queued tile opens.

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

### 6. Confirm the site

When the Deploy workflow is green, open https://spvcitaly.ignitemp.com. Until `config.php` and install are complete, the site will ask to be installed.

## If GitHub cannot reach SSH

Some shared hosts block SSH from GitHub's servers. The log then says the connection timed out, even though your own computer can sign in.

Say so and the publish path can switch to cPanel Git: the server pulls this repository and copies `site/` into the web folder. That uses an outbound connection from the host, which those firewalls allow.
