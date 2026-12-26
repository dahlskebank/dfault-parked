# D-FAULT PARKED

A single "coming soon" page shared by Daniel Dahl's parked domains. Every parked domain points at the same folder; `config.php` reads the domain the visitor arrived on and picks that domain's title, background image and gradient, opacities and Open Graph text. Domains that aren't in the list get a generic "Coming Soon" fallback.

Plain PHP on Apache, hand-written CSS, no framework. You edit `src/`; `npm run build` copies it to `_site/`, and only `_site/` is ever served or uploaded.

## Setup

```bash
npm install      # once: installs Eleventy, which does the copying
npm run build    # empty _site/, then copy src/ into it
npm run watch    # copy again on every save
```

To see the page locally, point a Laragon vhost at `_site/`.

## Adding a domain

1. Put the background image in `src/img/` (JPG, ~1200–1600 px wide, quality 90).
2. Add an entry to `$configs` in `src/config.php` (domain without `www.`). List only what differs from `$defaults`, but always set `background_image`, `bg_opacity`, `overlay_opacity` and `gradient` (two hex colours, dark enough for the amber text). The text colour, dfault amber `#ffc107`, comes from `$defaults` and is the same on every domain.
3. Point the domain at the parking host.
4. Run the checks (below).

## Files

| File | What it does |
|------|--------------|
| `src/config.php` | Host cleanup, `$defaults`, the domain list |
| `src/index.php` | The landing page |
| `src/404.php` / `src/403.php` | Error pages (wired up in `.htaccess`) |
| `src/partials/head.php` | Everything from `<!DOCTYPE>` to the page wrapper |
| `src/partials/footer.php` | Footer, scripts, closing tags |
| `src/partials/helpers.php` | `e()`, `asset()`, `site_link()`, `color_or()`, `gradient_or()` |
| `src/style.css` | All styles (no framework) |
| `src/dfault.js` | The random "coming soon" countdown |
| `src/favicon.ico` | The icon every domain shows |
| `src/robots.txt` | Allows all crawlers |
| `src/.htaccess` | Blocked paths, redirects, headers, caching, error pages |
| `src/img/` | Background images |
| `eleventy.config.js` | The copy-only build, and what it leaves out |
| `archive/` | Untouched source images |
| `docs/` | Design spec and plan |
| `tests/` | Checks |

## Checks

PHP and Apache come from Laragon (not on PATH):

```bash
"E:/vlaragon/bin/php/php-8.3.30-Win32-vs16-x64/php.exe" tests/check.php   # every page × 25 hosts
node tests/countdown.test.js                                               # dfault.js
node tests/build.test.js                                                   # what the build copies and leaves out
bash tests/probe.sh                                                        # .htaccess on a throwaway Apache
bash tests/probe.sh --prod kiande.com                                      # live server, read-only (after deploy)
```

## Deploying

The SFTP host, username, folder and key are in `.env`, which git ignores (`.env.example` shows the format). This repo is public, so they must never be written here.

Run `npm run build`, then upload everything in `_site/` with `sftp`, in this order, so the live site is never half old and half new for more than a few seconds:

1. `img/`
2. `partials/`, `style.css`, `dfault.js`, `favicon.ico`, `robots.txt`
3. `config.php`
4. `index.php`, `404.php`, `403.php`
5. `.htaccess`

Afterwards, run `bash tests/probe.sh --prod kiande.com`.

What production looks like (checked 2026-12-26):

- nginx sits in front of Apache and already redirects `http://` to `https://`.
- PHP runs through FPM.
- The host blocks `.git`, `.env` and `.svn` itself.
- The `www.` hostnames have their own IP address. A separate Domeneshop server redirects them to the bare domain, so the www rule in `.htaccess` never runs there. It's a fallback for other hosts.

## License

[WTFPL](LICENSE)
