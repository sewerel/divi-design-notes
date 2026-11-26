# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

Divi Design Notes: pin and comment on any part of a Divi page from the front end (admin bar "Design Notes" item). Requires the Divi theme (`et_setup_theme`); it does nothing inside the Visual Builder (`et_fb`). Not WooCommerce-dependent. Repo: `github.com/sewerel/divi-design-notes`; local site `D:/projects/woo`.

## Layout

- `divi-design-notes.php`: header, `DIVI_DESIGN_NOTES_VERSION`, loads `api/api.php` (updater) and starts `Divi_Design_Notes` on `init`.
- `inc/class-divi-design-notes.php`: everything else. Notes are posts of type `divi_design_notes` (statuses active / resolved / trash; replies via `post_parent`; the page ID is stored in `comment_count`; position in meta `divi_design_notes_meta`, mentions in `divi_design_note_mensions`). AJAX: `wp_ajax_divi_design_notes_ajax`, `wp_ajax_get_design_notes`. Who may use notes: user meta `divi_design_notes` (profile checkbox), cached in option `diviDesignNotesUsersCan`. Admin page **Design Notes** (`admin/admin.php`, `admin/js/admin.js`).
- `inc/update.php`: one-time data migration from the old comment-based storage (option `divi_design_notes_update_step`), run when `divi_design_notes_version` changes.
- `assets/js/src/` → `assets/js/main.js`: Parcel bundle (`cd assets/js && npm install && npm run build`). `main.js` is committed and shipped; sources are not.
- `assets/mail/mail.php`: notification email markup (`mail.mjml` is its source).
- `uninstall.php`: removes the options, the role and all notes; add new options there.

## Scripts (root)

- `node bump.js -n "msg" -i "msg" -b "msg"`: patch bump of the header `Version:` and `DIVI_DESIGN_NOTES_VERSION`, and a new dated section at the top of `changelog.txt` (`|` splits bullets, `--append` adds to the top section without bumping).
- `node ready.js`: `D:/plugins/divi-design-notes-v.<version>.zip` (no `api/`, Elegant Themes Marketplace) and `…u.zip` (with the updater), plus `changelog.txt` alongside. Leaves out node_modules, the Node scripts, JS sources, `*.json`, `*.md`.
- `node pull-updater.js`: refreshes `api/powdithemes-updater.php` from `D:/projects/.shared/powdithemes-updater` (product ID `73712`, wired in `api/api.php`).

## Before a release

(WordPress 7.2 pass: 2.1.2.) Run `node pull-updater.js`; keep the header's `Requires at least`, `Requires PHP`, `Tested up to` current. powdithemes.com's Product Version Info reads `Tested up to` and `Requires PHP` from the header into `info.json`, and the version/date from the top `## [x.y.z] – YYYY-MM-DD` line of `changelog.txt` (must match `Version:`). No `Requires Plugins` header. jQuery 4 prep: avoid APIs jQuery 4 removes (`jQuery.isArray`, `parseJSON`, `trim`, `type`, `isFunction`…). No test suite: verify on the local site (front end with Divi active, admin page, a non-admin user with the profile checkbox).
