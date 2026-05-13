# Hear and See - Deployment & Operations

This is the runbook for the **CakePHP backend** at
`hearandsee.oogabooga.cloud` (Cloudflare Tunnel → home VM at
`/var/www/fantasticsix/`). The **WordPress shell** at
`staging.hearandsee.com.au` is documented separately in the WP repo
under `hearandsee-wp/`.

## Topology at a glance

```
Browser
  │
  ├── https://staging.hearandsee.com.au   →  WordPress (front-end shell)
  │     uses: hearandsee-theme + Elementor + hs-deploy plugin
  │
  └── https://hearandsee.oogabooga.cloud  →  CakePHP (API + admin UI)
        terminates at Cloudflare edge, tunnelled to the VM
        VM has no inbound ports open to the public internet
```

Communication between the two: WP-side JS issues `fetch(..., { credentials: 'include' })`
against `hearandsee.oogabooga.cloud`. Session cookie lives only on
the API origin and is `Secure; HttpOnly; SameSite=None`. CORS allow-list
is `staging.hearandsee.com.au` + `hearandsee.com.au` (see
`src/Middleware/CorsMiddleware.php`).

## Required secrets

These live in **`config/app_local.php` and `config/.env`** - both
gitignored. A fresh deploy needs you to recreate them by hand
(the file alongside this one, `app_local.example.php`, is a template).

| Where | Key | Description |
|---|---|---|
| `config/app_local.php` | `Datasources.default.host/username/password/database` | MariaDB connection |
| `config/app_local.php` | `Recaptcha.siteKey` / `Recaptcha.secretKey` | Google reCAPTCHA v2 keys (staging is allowlisted; prod must be added to the same Google admin entry) |
| `config/app_local.php` | `EmailTransport.default.username/password` | emailit.com SMTP credentials (same as FluentSMTP on the WP side) |
| `config/app_local.php` | `Security.salt` | Cake session encryption key |
| `config/.env` | `TMDB_BEARER_TOKEN`, `TMDB_API_KEY` | TMDB API credentials for poster backfill (run `bin/cake backfill_tmdb_posters` manually after scrape) |

The dotenv loader in `config/bootstrap.php` is **commented out** by
default. For CLI commands that need TMDB tokens (`bin/cake
backfill_tmdb_posters`) source the env file first:

```bash
set -a; source config/.env; set +a; bin/cake backfill_tmdb_posters
```

## Fresh-deploy steps

```bash
# 1. Clone + composer
git clone https://git.infotech.monash.edu/UGIE/ugie-2025/team202/team202-app_fit3048.git fantasticsix
cd fantasticsix
composer install

# 2. Secrets (copy + edit)
cp config/app_local.example.php config/app_local.php
$EDITOR config/app_local.php   # fill in DB / SMTP / reCAPTCHA
# Optional, for TMDB:
echo 'export TMDB_BEARER_TOKEN="..."'  >> config/.env
echo 'export TMDB_API_KEY="..."'       >> config/.env
chmod 600 config/.env

# 3. DB
mysql -uroot -e "CREATE DATABASE fantasticsix CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"
mysql -uroot fantasticsix < config/schema/fit3048_cpanel_addon.sql
bin/cake migrations migrate

# 4. Seed cinemas + scrape sessions
bin/cake seed_event_cinemas
bin/cake seed_hoyts_cinemas
bin/cake seed_movingstory_cinemas
bin/cake seed_palace_cinemas
bin/cake seed_village_cinemas

bin/cake scrape_event_sessions
bin/cake scrape_hoyts_sessions
bin/cake scrape_movingstory_sessions
bin/cake scrape_palace_sessions
bin/cake scrape_village_sessions

# 5. Optional: TMDB poster backfill (needs the env vars from step 2)
set -a; source config/.env; set +a
bin/cake backfill_tmdb_posters

# 6. Optional: demo accounts
bin/cake seed_test_users

# 7. Apache vhost (DocumentRoot = .../fantasticsix/webroot)
# 8. Cloudflare Tunnel pointing at localhost:80, public hostname = hearandsee.oogabooga.cloud
```

## CORS / allow-listed origins

`src/Middleware/CorsMiddleware.php` is the **only** place the WP host
is named. Update there when adding a new WP origin (e.g. when the
real prod site moves off `staging.`).

## Cutover plan: moving the API to `app.hearandsee.com.au`

Once the client gives us a `*.hearandsee.com.au` subdomain we can
collapse to first-party cookies (less browser pain, better cookie
inheritance). One-pass changes:

| File | Line | Change |
|---|---|---|
| `hearandsee-wp/hearandsee-theme/functions.php` | `HS_API_BASE` define | `https://hearandsee.oogabooga.cloud` → `https://app.hearandsee.com.au` |
| Cake `src/Middleware/CorsMiddleware.php` | `ALLOWED_ORIGINS` | drop / replace |
| Cake `config/app.php` Session.ini | `session.cookie_samesite` | `'None'` → `'Lax'` (first-party once both sides share the parent domain) |
| Cake `config/app.php` Session.ini | `session.cookie_secure` | leave as `true` |
| Cloudflare Tunnel | public hostname | add the new hostname as a new ingress rule pointing at the same `localhost:80` |
| Google reCAPTCHA admin | Domains list | add `hearandsee.com.au` and any new subdomains |
| emailit dashboard / DNS | SPF / DKIM | confirm the new sending domain is authenticated |

After deploy:
1. `bin/cake migrations status` - sanity-check
2. Sign in via `/login/` → land on `/admin-dashboard/` (admin demo account)
3. User manager → create one user, issue reset link, confirm email arrives

## Operational tasks

### Scrape pipeline
No cron yet. Run manually or set up a cron entry for the five
`bin/cake scrape_*` commands daily / weekly. The scrapers are
idempotent (match on natural keys), so re-running is safe.

### DB backup
Not automated yet. Suggested cron:
```cron
0 3 * * * mysqldump -u fsix -p$DB_PASS fantasticsix | gzip > /var/backups/fantasticsix-$(date +\%F).sql.gz
```

### Logs
- Apache: `/var/log/apache2/hearandsee-error.log`
- Cake: `/var/www/fantasticsix/logs/*.log`
- LiteSpeed (WP host): inside cPanel
- Cloudflare Tunnel: `journalctl -u cloudflared -e`

### SSH access (Tailscale-only)
- `team@100.121.74.28` - original admin
- `junjue@100.121.74.28` - dev
- `james@100.121.74.28` - dev
All have NOPASSWD sudo (see `/etc/sudoers.d/`).

### Rotating the WP deploy key
The `HS_DEPLOY_KEY` constant in `hs-deploy.php` (WP plugin) authorises
theme file pushes. Edit the constant + re-upload the plugin zip
through wp-admin. Update `.env` on the WP repo machine too.

## Pending / known issues

These are tracked in `~/.claude/projects/-home-ivan-hearandsee-wp/memory/`:

- `movies_data_debt.md` - duplicate movie rows per chain, inconsistent
  rating/genre casing. UI dedupes at query time; storage layer is dirty.
- `cinemas_geo_debt.md` - `cinema_sources` has no lat/lng, so the
  "Near me" button shows but doesn't actually rank by distance.

## Customer alert emails (cron)

Two scheduled commands send out the digests:

```cron
# Weekly digest: every Monday at 9am
0 9 * * 1 cd /var/www/fantasticsix && bin/cake send_weekly_digest_emails >> logs/alerts.log 2>&1
# New-release alerts: daily at 8am
0 8 * * * cd /var/www/fantasticsix && bin/cake send_new_session_alert_emails >> logs/alerts.log 2>&1
```

Both honour `user_preferences.alert_weekly_digest` and `alert_new_releases`
respectively. dry-run support: append `--dry-run` to either command to
see who would be emailed without sending. `--force` re-sends even if a
fingerprint is already logged in `user_email_logs` (use to recover from
a failed SMTP run).

On cPanel: add both via Cron Jobs in the control panel using the same
command lines, adjusted to your install path.

## Scrapers (cron)

Five chain-specific scrapers populate movie_sessions. Run them every 3 days
staggered so they don't compete for the same DB locks:

```cron
# Scrapers - every 3 days at 3am, 10-min staggered
0 3 */3 * * cd /var/www/fantasticsix && bin/cake scrape_event_sessions >> logs/scrape.log 2>&1
10 3 */3 * * cd /var/www/fantasticsix && bin/cake scrape_hoyts_sessions >> logs/scrape.log 2>&1
20 3 */3 * * cd /var/www/fantasticsix && bin/cake scrape_palace_sessions >> logs/scrape.log 2>&1
30 3 */3 * * cd /var/www/fantasticsix && bin/cake scrape_village_sessions >> logs/scrape.log 2>&1
40 3 */3 * * cd /var/www/fantasticsix && bin/cake scrape_movingstory_sessions >> logs/scrape.log 2>&1
```

Scrapers don't delete; they upsert. If admin / B2B has imported a
source-of-truth xlsx that deleted some scraped sessions, the next
scrape run will re-add them. This is acceptable for the unit
deliverable - moving to every-3-days reduces how often manual fixes
get overwritten.
