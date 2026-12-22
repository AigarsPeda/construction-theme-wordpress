# Construction — WordPress theme

Custom **Gutenberg / block theme** for a construction company site.

- Works like a normal WordPress theme (Appearance → Themes → Activate)
- Uses the built-in block editor (Gutenberg) — **no Elementor**
- Polylang-ready: Latvian (default), English, Russian
- Source of truth for GitHub: this repo folder

**Day-to-day admin answers** (logo, contact, languages, rebuilds): see **[ADMIN_GUIDE.md](ADMIN_GUIDE.md)**.  
**Move Local → live server** (full site: content, media, plugins, settings): see **[DEPLOY.md](DEPLOY.md)**.

## Repo layout

```
construction/
├── README.md
├── ADMIN_GUIDE.md             ← how-to for WP Admin questions
├── DEPLOY.md                  ← Local → production (full site migrate)
├── DEVELOPMENT_PLAN.md
└── theme/
    └── construction/          ← install this folder as the WP theme
        ├── style.css
        ├── screenshot.png     ← Themes admin preview
        ├── theme.json
        ├── functions.php
        ├── templates/
        ├── parts/
        ├── patterns/
        └── assets/
```

## Install in Local (development)

### Option A — symlink (recommended while developing)

```bash
ln -s "/Users/aigarspeda/Desktop/construction/theme/construction" \
  "/Users/aigarspeda/Local Sites/construction/app/public/wp-content/themes/construction"
```

Then in WP Admin: **Appearance → Themes → Activate “Construction”**.

### Option B — copy

Copy `theme/construction` into:

`Local Sites/construction/app/public/wp-content/themes/construction`

## Install on production

Current production site: **[https://oaksbuild.lv](https://oaksbuild.lv)**. The `www` address redirects to the same site. DNS is managed at NIC; the web server is the DigitalOcean droplet at `201.79.12.67`. Microsoft 365 email records are separate from the website records.

For a **full copy** of the current Local site (pages, images, Polylang, plugin settings, Construction options), follow **[DEPLOY.md](DEPLOY.md)**.

Theme-only install (empty WP, then rebuild content by hand):

1. Push this repo to GitHub.
2. On the server, place `theme/construction` into `wp-content/themes/construction`  
   (via Git deploy, SFTP, or zip upload).
3. In WP Admin: **Appearance → Themes → Activate “Construction”**.
4. Install/activate **Polylang**, set languages: **LV (default)**, EN, RU.
5. Prefer migrating from Local ([DEPLOY.md](DEPLOY.md)) instead of rebuilding everything manually.

### Zip upload (no Git on server)

```bash
cd theme
zip -r construction.zip construction
```

Then: **Appearance → Themes → Add New → Upload Theme → construction.zip**.

## Deployment scripts

The repository includes three scripts for the current Local and DigitalOcean setup:

```bash
# Preview theme and MU-plugin changes without uploading anything.
./scripts/sync-code-to-droplet.sh --dry-run

# Upload the theme (remote theme becomes an exact copy) and the repo's MU plugins.
./scripts/sync-code-to-droplet.sh

# Replace Local's database with the droplet database.
./scripts/pull-db-from-droplet.sh

# Replace the droplet database with Local's database.
./scripts/push-db-to-droplet.sh
```

Safety rules built into the database scripts:

- **No silent loss of work.** Before anything changes, each script compares posts on both sites and stops if the copy would delete or replace something that exists only on the receiving side, or was edited there later (for example a project added on production). It prints the list. Pull or deploy that work first; pass `--allow-overwrite` only when the listed items may be lost.
- **Each environment keeps its own mail and Google settings.** Both sites use FluentSMTP. Production uses Gmail. Local sends to Mailpit via SMTP at `127.0.0.1:10011` without authentication or encryption. Open [Mailpit](http://127.0.0.1:10010/) while Local is running to inspect test messages. If Local assigns new ports, check the site's Mailpit ports and update FluentSMTP accordingly. The pull script excludes mail credentials, mail logs and Site Kit settings on the droplet before downloading the SQL. Both scripts preserve the destination's active mail plugin and its settings (`scripts/lib/environment-settings.php`). Never configure Local to send through the production Gmail account.
- **Backups.** Pulls keep the latest three compressed local backups in `Desktop/construction-backups`; pushes keep the latest three production backups in `/var/backups/construction`. Theme syncs save a private archive of the live theme and MU plugins there first.
- **Media.** Pulls copy the droplet's uploads into Local without deleting Local-only files. Pushes copy only the uploads production lacks (never deletes or replaces files); skip with `--skip-uploads`.

The database scripts ask for an explicit confirmation; pass `--yes` only for a deliberate non-interactive run. Both perform serialized-safe URL replacement.

`sync-code-to-droplet.sh` installs every `mu-plugins/*.php` from the repo into the droplet's `wp-content/mu-plugins/` (other MU plugins there are left alone). `construction-sitemap.php` keeps translated homepage sitemap URLs aligned with their canonical permalinks. After it changes, clear Rank Math's sitemap cache: delete `wp-content/uploads/rank-math/rank_math_*.xml` (Rank Math rebuilds it on the next request; `wp rankmath sitemap generate` fails when run as root).

The scripts use the current SSH key, server address, Local paths, and WordPress paths as defaults. Override settings through the environment when needed. Run any script with `--help` to see the available variables.

Project-save regression checks run through Local's WP-CLI environment:

```bash
wp --path="/Users/aigarspeda/Local Sites/construction/app/public" eval-file /Users/aigarspeda/Desktop/construction/scripts/tests/project-rest.php
```

Use Local's site shell so PHP and the database socket are configured. This check refuses to run outside `construction.local`, creates temporary projects, checks REST saves and rendered cards, and removes the fixtures afterwards.

Homepage carousel regression checks run with `node scripts/tests/home-carousel.cjs`. They cover repeat placement, swipe momentum, mouse dragging, click handling, hover and keyboard pauses, and reduced motion. With Local running, `python3 scripts/tests/home-carousel-browser.py` checks both ends of the carousel at four screen sizes while blocking image requests. It uses Python Playwright with Chromium and WebKit. Check physical mobile swipes separately in Safari and Chrome.

Run `python3 scripts/tests/project-gallery-browser.py` with the same Playwright setup to check the project modal on both the homepage and the projects page. It tests mouse dragging, changing direction, looping, buttons and keyboard navigation in both browsers. Chromium also checks touch swipes, cancellation and vertical scrolling.

The construction documentation service uses native WordPress blocks. Its OAKS Build icon collection uses the WordPress 7.2 SVG stroke support. Run `wp eval-file scripts/setup-local-documents.php` in the project directory with Local’s WP-CLI configuration to create any missing LV, EN and RU pages. The script runs only on `construction.local` and preserves page edits. Run `wp eval-file scripts/tests/documents-page.php` to check the translations, menu order, cover image, service grids, icons and request buttons.

With the Local site running, `wp eval-file scripts/tests/documents-seo.php` checks the rendered metadata for all three translations against the public page content and sitemap. The service catalog and localized image descriptions use PHP DOM to read the rendered blocks before WordPress outputs the page head.

Cost-estimating (Tāmēšana) page checks run with `wp --path="/Users/aigarspeda/Local Sites/construction/app/public" eval-file scripts/tests/estimate-page.php`. They verify the three linked pages, their markup, contact links, Rank Math fields, menu items and Media Library images. The check is read-only and runs only on Local. Seed the pages with `/wp-admin/?construction_rebuild_estimate_pages=1`; on a server without the images it downloads them from Unsplash through WordPress.

Request form checks run with `wp --path="/Users/aigarspeda/Local Sites/construction/app/public" eval-file scripts/tests/request-form.php`. They cover localized validation, required/hidden field settings, honeypot and timing guards, email contents and headers, confirmation language and the hourly limit. Every email is captured at `pre_wp_mail`, so nothing is sent.

Projects page title checks run with `wp --path="/Users/aigarspeda/Local Sites/construction/app/public" eval-file scripts/tests/projects-page.php`. They verify the public heading follows the admin page title in all languages and omits the old introduction. The check runs only on Local and removes its temporary page afterwards.

## After activate

1. **Appearance → Construction** — upload logo; set phone, email, addresses.
2. **Settings → Reading** — set a static front page (or keep `front-page.html` template; it renders homepage patterns automatically).
3. **Appearance → Editor** (Site Editor) — edit header/footer if needed.
4. **Appearance → Menus** / Navigation block — Projekti, Foto, Par mums.
5. **Languages (Polylang)** — LV / EN / RU + language switcher.

More how-tos: **[ADMIN_GUIDE.md](ADMIN_GUIDE.md)**.

Local statistics consent controls, Site Kit integration and multilingual policy pages are described in **[docs/analytics-consent.md](docs/analytics-consent.md)**.

## What “Gutenberg” means here

You do **not** install a theme named Gutenberg.  
Gutenberg is WordPress’s block editor. This theme is built *for* it (templates + patterns).

## Placeholders

| | |
|---|---|
| Brand | Construction |
| Phone | +371 2000 0000 |
| Email | info@construction.lv |
| Telegram | @construction |

Override phone/email/address/logo in **Appearance → Construction** (see [ADMIN_GUIDE.md](ADMIN_GUIDE.md)).
