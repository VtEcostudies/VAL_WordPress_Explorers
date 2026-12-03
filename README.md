# VAL_WordPress_Explorers

The WordPress side of the VAL data explorers: the page templates, the per-site setting and the theme hooks
that the Vermont Atlas of Life (VAL) and Martha's Vineyard Atlas of Life (MVAL) WordPress sites run. Only what
is deployed to WordPress lives here. The explorers themselves (JavaScript, CSS, data) are served from
vtatlasoflife.org by [VAL_Data_Explorers](https://github.com/VtEcostudies/VAL_Data_Explorers),
[VAL_Species_Page](https://github.com/VtEcostudies/VAL_Species_Page) and
[VAL_Web_Utilities](https://github.com/VtEcostudies/VAL_Web_Utilities); the templates load them from there.

## Layout

Each site's files go in the theme's `VAL_Data_Explorers/` folder under the same file names, but the two sites
run different content for some of them. So:

| Folder    | Holds                                                     |
|-----------|-----------------------------------------------------------|
| `shared/` | files both sites run                                      |
| `val/`    | VAL's own versions                                        |
| `mval/`   | MVAL's own versions (custom; managed separately from VAL) |

**A site's deployment is `shared/` plus its own folder, with the site's file winning when both have one.**
No file is stored twice.

| Site | Theme folder | Deployed from |
|------|--------------|---------------|
| val.vtecostudies.org | `wp-content/themes/val/VAL_Data_Explorers/` | `shared/` + `val/` |
| mval.biodiversityworksmv.org | `wp-content/themes/mval/VAL_Data_Explorers/` | `shared/` + `mval/` - **on hold until MVAL provides support funds** |

## What each live page runs (checked 2026-12-03)

| Page | VAL | MVAL |
|------|-----|------|
| home | `val/page-home.php` | the MVAL theme's own `page-templates/home.php` (not ours) |
| gbif-explorer | `val/page-data-explorer.php` | `mval/page-data-explorer.php` |
| gbif-species-explorer | `val/page-species-explorer.php` | `mval/page-species-explorer.php` |
| gbif-literature / gbif-literature-explorer | `val/page-lit-explorer.php` | `mval/page-lit-explorer.php` |
| species-profile | `shared/page-species-profile.php` | `mval/page-species-profile.php` |
| project pages (7) | `val/page-project-parent-dashboard.php` with `val/data-explorer-dashboard-hero.php` | - |

Templates are found two ways. Pages whose Template is set in the editor (eg. the project pages, set to
`VAL_Data_Explorers/page-project-parent-dashboard.php`) use that file. Pages found by slug (`page-{slug}.php`)
are sent to `VAL_Data_Explorers/` by `change_template_path` in `shared/val-data-explorers-functions.php`.

Each site's `js/localSiteConfig.js` sets its atlas (`siteName` `val` or `mval`) for the explorers.

`mval/page-species-profile.php` is the older profile MVAL runs now. To give MVAL the current profile, delete it,
so `shared/page-species-profile.php` deploys there instead. MVAL's current profile does not load
`localSiteConfig.js`, so its links need `?siteName=mval`; the shared one does not.

The repo versions differ from what is live in one way: the Freshworks help widget script tag was removed
(2026-12-02) and has not been deployed yet.

## Theme hooks: `val-data-explorers-functions.php`

The template filter and `get_val_server_name()` used to be a block in each theme's `functions.php`. They now
deploy as `VAL_Data_Explorers/val-data-explorers-functions.php`, loaded by one line at the end of the theme's
`functions.php`:

```php
require_once get_template_directory() . '/VAL_Data_Explorers/val-data-explorers-functions.php';
```

Then delete the old block ("BEGIN/END Changes for GBIF and VAL Data Explorers") from `functions.php`. The file
skips anything the theme already defines, so adding the line before deleting the block is safe. The line must
come after the block while both exist.

## Deploying

GitHub Actions deploys with WP Engine's official action (`.github/workflows/deploy-wpengine.yml`): it assembles
`shared/` plus the site's folder, lints the PHP, rsyncs it into the theme's `VAL_Data_Explorers/` folder and clears
WP Engine's cache. It never deletes files on the server.

| Target | WP Engine environment | When |
|--------|-----------------------|------|
| `val-dev` | `vcevaldev` (loads the explorers from staging.vtatlasoflife.org) | every push to `main` that changes `shared/` or `val/`, or by hand |
| `val-live` | `val` | by hand only: Actions > Deploy to WP Engine > Run workflow > `val-live` |
| MVAL | `mvaldev`, `mval` | not set up: on hold until MVAL provides support funds |

The action logs in through WP Engine's SSH Gateway with the repo secret `WPE_SSHG_KEY_PRIVATE`, an ED25519 key
without a passphrase. Its public half is in the WP Engine User Portal (profile icon > SSH Keys), on Jason Loomis's
user, so it works on every environment that user can reach. The same key gives a shell for checking a deploy:
`ssh -i ~/.ssh/wpengine_val_deploy_ed25519 -o IdentitiesOnly=yes vcevaldev@vcevaldev.ssh.wpengine.net`
(files are under `/sites/vcevaldev/`; WP-CLI works, git does not).

By hand, without the action: copy `shared/` and then the site's folder into the theme's `VAL_Data_Explorers/`
folder, keeping the subfolders (`js/`).
