# Eski hesabın ayrıntılı proje hafıza notları (derlenmiş, İngilizce)

> docs/devir.md'nin eki. Bunlar eski Claude hesabındaki proje hafızasının konu dosyalarının, tekrarlar ayıklanmış derlemesidir
> (`/channel_private/*.md`). Ana özet `docs/devir.md` içindeki MEMORY.md bölümündedir.
> Notlar çalışma notlarıdır: doğruluğunu kodla ve CLAUDE.md ile karşılaştır. Yeni hesapta bunları
> hafızaya konu başına bir dosya olarak da kaydedebilirsin (isteğe bağlı).
> Not: eski notlarda depo adı `rustemc/All4Nature` geçer; depo `rustemc/all4nature` ile aynıdır.

---

## admin-i18n — Admin panel 5-language translation (PR #4)

2026-11-29: Admin panel translated to tr/bg/ro/ka (545 keys, Claude translation), PR #4 (branch claude/project-thread-ivgo5u). MERGED into main 2026-11-29 15:00 UTC (5d08410) after owner approval and his Laragon test (no errors). Status-help text for applications was simplified (no 'not notified' sentence) since applicant mails come next.

Decisions: default English; language button in admin top bar (also login); stored only in session `admin_lang` (separate from public `lang`), param `?alang=xx`, no DB/account change, login system untouched. Files: site/app/lang/admin.php (en) + admin_tr|bg|ro|ka.php; at()/at_en() in lib/admin.php. Staff "new application" mail stays English; reset mail follows chosen language. CLAUDE.md "English only" rule replaced.

Tested in cloud (MariaDB + php -S): 0 missing keys, all pages x5 langs x admin/editor, CSRF, access, no overflow 1280/820/375. Not tested: real phones, screen reader, SMTP, MySQL 8. Bulgarian uppercase Montserrat heading glyphs look italic-like (locl forms) — same as public site.

Next: owner tests in Laragon (C:\laragon\www\all4nature-git, a4n-pr3.test/admin); partners review admin strings (docs/ceviri-kontrol.md, `translation_sheet.php ka admin`). Then (B) applicant status emails, Stage 5/6.

## all4nature-design — visual design direction

- 2026-11-28: user rejected the Black Sea map hero + radial glow + dark-green inner page heads ("bland/old-fashioned"), and a plain-white typographic option ("Sade beyaz"). Chose the brochure-based direction ("C").
- v2 (brochure raster crop + white curved peak) rejected 2026-11-29: image too low-res, the curve looked dated. Do not use raster brochure crops or curved "peak" shapes.
- v3 (current, PR #1 from branch claude/project-thread-qhrgdu): hero = rounded dark-green frame with own layered VECTOR landscape (app/templates/hero_scene.php, 6 layers with data-depth parallax via main.js), title left-aligned lime + white subtitle, lime CTA. Four themes in mist boxes with icon in dark circle, bold labels (user found thin labels hard to read). Five centers on vertical "trail" filling lime on scroll (works even with reduced-motion). Inner pages: rounded strip of img/scene.svg. Logo = original JPG with white bg on white header.
- User liked the trail and the general layout. Windows "Animation effects" off = prefers-reduced-motion → parallax off; explain if user sees no motion.
- Visitor counter in footer was planned for Stage 5 (done in 5c).
- User wants "worked-on" subtle modern touches (scroll motion), slight rounding but not the generic rounded "cloud" look; asked Claude to self-check iteratively and not drag on.
- Unused now: black_sea_map.php, black-sea-map.svg, logo PNG, landscape.jpg (PC only), map_point() — left in place, deletion offered.

Why: user feedback during redesign thread. How to apply: keep future pages consistent with this brochure look; don't reintroduce the map hero or glow.
- Pitfall 2026-11-29: device_commit_files right after cp into /mnt/project-files sent a STALE copy (network mount lag). Always md5-check the staged file, then md5-check the PC file after commit. The file store also adds C2PA metadata to images/SVGs (md5 differs, content same).

## all4nature-project-facts — source files, language decision, workflow rules

- Local folder on user's PC: C:\Users\ruste\OneDrive\Masaüstü\All4Nature Website (CLAUDE.md, docs/, kaynaklar/). (User says he does not use OneDrive sync; the path just happens to be there.)
- kaynaklar/: BSB00963_V2.0.pdf (Interreg NEXT BSB application form, 84 p., English), 4.jpg.jpeg (poster), BLACK SEA AND LOGO.jpeg (logo block), Visual_Identity_Manual_NEXT_BSB_REV_1.pdf (programme visibility rules). These are NOT in the repo; they stay on the user's PC.
- Project: All4Nature, BSB00963, April 2026 - April 2028 (24 months). LP: 1st DKMP (Turkish regional directorate). 6 partners TR, BG, GE, MD, RO.
- Decision 2026-11-28: site primary language is ENGLISH; later in-site translations to Turkish, Bulgarian, Romanian, Georgian. Robust, bug-free language switching required. docs/icerik-tr.md holds English text.
- Site form = reservation system that outlives the project (10 yrs): public calendar; admins enter dated events per center, open/close applications, closed days; visitors apply to events or request a plain center visit. Roles: site super admin (LP) + one editor role per center. Editors enter content in English + own language. UI reference screenshots (another project's calendar + application form) in docs/referans/ — pattern, not copy. Decisions logged in docs/kararlar.md. News easy to add from admin panel (unlimited, optional image/link). FAQ later. No social media yet.
- Visibility rules: programme logo must always accompany All4Nature logo; project logo never above programme logo.
- 2026-11-28: all docs filled; sitemap draft in docs/site-haritasi.md. Open items in docs/eksikler.md.
- 2026-11-28: PC docs once showed older versions (cause unknown; user does NOT use OneDrive sync). A coding session also writes in the same PC folder. Rule: write only files the user asked to change, re-stage/re-read each file right before writing, never force overwrite; never touch kaynaklar/.
- 2026-11-29: partner logos received (one SVG, 6 logos); cut into site/public/assets/img/partners/*.png, shown in footer strip and on Partners cards. Note: /mnt/project-files re-encodes PNGs (same pixels, different md5) — copy the staged version back into the repo so PC and repo match.
- 2026-11-28: user confirmed programme participant consent text (kvkk.md) must appear in the web application forms; an official English version exists.
- 2026-11-28: GitHub repo rustemc/all4nature (private) created by user for code backup/history. Never commit config.php/secrets or kaynaklar/.
- 2026-11-28: user wants design plugins (design, frontend-design, superdesign) used when available.
- 2026-11-28 Stage 1 done & pushed (commit 143c26a): code in site/ (public/ + app/), repo mirrors PC folder root (CLAUDE.md, docs/, site/, README.md). Local PHP 8.3.37 (MySQL version pending; record in docs/sunucu.md).
- 2026-11-28 23:45 (Warsaw): user rejected redesign v2 (map, transparent logo). RULE: logo must keep its original white background, never alter it.

How to apply: only facts from sources; official texts verbatim; never modify kaynaklar/; no secrets in sunucu.md; don't copy partner contact persons' emails/phones without explicit OK; questions go to docs/eksikler.md.

## stage-2-3-overnight — Stage 2+3 (PR #2, merged)

Built 2026-11-28/29 overnight: admin login/roles/users, calendar, events, closed days, visit slots + per-date capacity overrides, centre info, news, Resources. Two review rounds (security/scope, browser QA, code quality). MERGED 2026-11-29 07:47 UTC.
After approval: owner ran database/updates/2026-11-29-stage3.sql, added 'app_key' (>=32 chars) to config.php, env=development locally, opened /admin -> setup. 2026-11-29: added users.full_name (any alphabet, panel-only; username stays ASCII on purpose; update SQL 2026-11-29-users-full-name.sql). Admin panel restyled to site design language (white bg, forest sidebar, icons in app/lib/icons.php, buttons not links, short help texts). Admin resets editor passwords via Users. About page redesigned; centre addresses/maps from BSB00963 'Location of the physical investment' (update SQL 2026-11-29-center-addresses.sql); Sulina street address unknown. Overnight capacity is real (Yildiz 26, Malko Tarnovo 12, dormitories). Editors can edit their own centre info (owner asked; offered to restrict). Owner decided Claude translates the UI into tr/bg/ro/ka (official legal texts: use programme translations if they exist, else mark as Claude translation; suggest partner native review).

## stage-4-booking — Stage 4 (PR #3, merged 2026-11-29 14:36 UTC, db09fd9)

Contents: event apply + visit forms, PHPMailer e-mails (log mode in dev), Applications panel (filters, CSV, bulk delete), forgot-password, /privacy, partner logos, full tr/bg/ro/ka UI translations by Claude (308 keys). Review process for partner native speakers: docs/ceviri-kontrol.md; Excel sheet via `php app/tools/translation_sheet.php ka`. Official texts (funding statement, disclaimer, bg/ro/ka consent text) are marked "Claude çevirisi".

Header decision: the Interreg logo never shrinks; if the menu doesn't fit beside it, the menu drops to a 2nd row (CSS only). So 1200–1399px all languages, ≥1400px tr/bg/ro/ka show a 2-row header.

Owner runs code in a SEPARATE git clone C:\laragon\www\all4nature-git (junction C:\laragon\www\a4n-pr3 -> ...\all4nature-git\site, http://a4n-pr3.test, config.php copied, base_url changed, same DB all4nature, backup C:\laragon\yedek\all4nature-oncesi.sql). Old C:\laragon\www\all4nature is a junction to the non-git "All4Nature Website\site" folder; untouched; ask before retiring it.
Also added in this PR: centre names tr/bg/ro/ka (DB file 2026-11-29-center-names.sql, INSERT IGNORE), 24h time_select() in admin, calendar closed label = centre short name (lang key center.short.<slug>), visiting hours bulk add (days presets x up to 6 time ranges), "Delete all" for visiting hours (keeps slots with upcoming bookings; editor limited to own centre).
Owner finds test steps confusing: keep steps tiny, one command per message, never several commands on one line.
Owner's Laragon test passed (visit/apply, mail.log, logged-out redirect, reset, ka/tr, visiting hours bulk add, Delete all, tr centre names).

## stage-5a-security — PR #9 merged (7261a9e)

Also removed "do not write children's names" from book.f_notes_help (5 langs); COOP header only on HTTPS. No DB update.
- Headers in site/app/lib/security.php (CSP self-only, GA hosts only if analytics_id set; HSTS only production+HTTPS). Dark-mode head script moved to public/assets/js/theme.js (CSP forbids inline JS). Any new external resource must be added to CSP.
- auth.php: SESSION_MAX_SECONDS 8h after login (login_at in session).
- uploads/.htaccess whitelist ^[a-f0-9]{32}\.(pdf|jpg|png)$; public/.htaccess denies .sql/.log/.bak/.ini/.env/.md/.zip/dotfiles.
- Tested in cloud with real Apache+mod_php 8.3+MariaDB. Not tested: Laragon Windows Apache, cPanel PHP-FPM, real HTTPS, real GA, Safari/Firefox.
- Production env sets Secure cookie → site must have SSL before env=production, else sessions/CSRF fail.

## stage-5b-purge — PR #10 merged (78384c7)

Rule (user decision 2026-11-29, for EU audit proof): 150 days after booking date (visit_date / event END date / created_at if event deleted; config `purge_keep_days`, max 150 → monthly cron ≤ 6 months): status processed (Confirmed) → ARCHIVED (phone '', email/notes/admin_note NULL, city '', archived_at set; name, centre, date, participants, country kept); others deleted. Archive kept until config `archive_until` (default 2033-12-31; exact period to ask JTS), then deleted. Staff must mark attendees Confirmed. Privacy page text updated (5 langs).
- Files: site/app/lib/purge.php, site/app/tools/purge.php (default dry run, `--run` deletes), site/app/admin/data_retention.php (admin only, route admin/data-retention).
- DB updates: 2026-11-29-booking-stats.sql and 2026-11-29-booking-archive.sql (both run on user's PC).
- New table booking_stats (anonymous counts per center+month+type+country). Last run stored in settings.last_purge_at; dashboard yellow box if >180 days or never.
- purge_log: every auto run (even 0) + manual deletes; rows >3 years purged; expired password_resets purged.
- Tested in cloud (PHP 8.3 + MariaDB 10.11): dry/real run, date rules, stats accumulate, rollback on error, CSRF 400, editor 403. Not tested: Laragon Windows, cPanel cron, MySQL 8.
- Launch todo: monthly cron `php .../app/tools/purge.php --run`; hosting DB backups must also expire within 6 months.

## stage-5c-visitors-ga — PR #11 merged (e6a0d32)

Footer label "Site visitors" (5 langs) with prominent card design (.footer-visitors in style.css).
- Counter: site/app/lib/visitors.php, called from templates/footer.php. Daily random salt in settings 'visitor_salt' ("Y-m-d:hex"); HMAC(IP|UA) stored in visitor_hashes (day, hash), old days deleted on rotation + by tools/purge.php --run. visitor_stats(day, visitors, page_views) permanent. Bots/POST/404/prefetch not counted. Dashboard box (all users) today/30 days/total.
- DB update 2026-11-29-visitor-counter.sql (ALTERs visitor_stats + creates visitor_hashes); dashboard yellow box checks visitor_hashes.
- GA: security.php analytics_id() accepts only ^G-[A-Z0-9]{4,20}$. main.js: consent mode ad_* denied, google signals off, cookie_expires 6 months; reject deletes _ga* cookies (all parent domains). Cookie settings button focuses banner.
- Privacy cookies_text rewritten in 5 langs (Claude translations).
- Not tested: Laragon, real GA account, Safari/Firefox. Launch todo: set GA data retention to 2 months when GA account created.

## stage-6-launch-guide — PR #12 merged (de2cf7b)

- docs/yayina-alma.md (Turkish, 16 sections): SSL before first admin (production cookie Secure), package via `git archive --format=zip -o C:\laragon\yedek\a4n-site.zip HEAD:site` (no config.php/logs/uploads), Layout A (docroot = all4nature/public, recommended) or B (public/* into public_html, app/ + database/ in home). Fresh install = schema.sql + seed.sql only. Single cron: monthly purge.php --run (dry run first). Backups ≤6 months (KVKK). PHP 8.3 recommended (8.2 security EOL end 2026). Mail: hosting mailbox noreply@domain + SPF/DKIM/DMARC; ministry SMTP needs IT. Rollback: git archive old commit + phpMyAdmin restore.
- Code fix: PUBLIC_DIR constant (public/index.php defines; bootstrap fallback; used by asset() and upload_path()).
- Tested in cloud (PHP 8.3, MariaDB, php -S, both layouts). Not tested: real cPanel/SSL/SMTP/cron, Apache upload in layout B.
- Dashboard yellow box still shows Laragon `mysql -u root` command; guide says use phpMyAdmin Import on server.

## status-emails — PR #6 merged (cb0420f)

Staff setting a booking to Confirmed (processed) or Cancelled emails the applicant in bookings.lang (fallback en), single page + bulk. Sent only when status really changes (UPDATE ... WHERE status <> ?). Mail failure -> yellow warning, status still saved. Admin note never in email. Helper with_language() in lib/lang.php; booking_change_status() in lib/booking_admin.php; booking_send_status_mail() in lib/mail.php; confirmation.php template takes heading/intro/next. Staff "new application" notice (Stage 4) unchanged. No DB update.
Not tested: real SMTP, real mail clients.

## dark-mode (PR #5) and dark-mode-contrast-fix (PR #7)

- `<html data-bs-theme>` set by script in theme.js before paint: localStorage `a4n_theme` else OS prefers-color-scheme. Moon/sun toggle in nav (main.js). No cookie, no server. CSS: bottom "KARANLIK TEMA" block in style.css; vars --a4n-surface/--a4n-heading/--a4n-link. Logos stay on white boxes. Admin untouched. Lang key `theme.toggle` (Claude translation). Keep new public CSS using the vars, not hard-coded #fff.
- PR #7: invisible calendar icon cause = meta color-scheme "light dark" + OS dark + site toggled light → fix `:root{color-scheme:light}`. Footer partner short names were light grey in dark mode; now dark. Only style.css.
- Cloud test tip: MariaDB via `mariadbd --datadir=/tmp/mdb --socket=/tmp/mdb/s --pid-file=...`, root set to native_password; `php -S` with public/index.php + config.php from example works; apt-get update then install mariadb-server.

## live-form-checks — PR #8 merged (3786663)

booking.js live checks (data-live attrs in booking_fields.php/visit.php, messages via booking_live_messages() in lib/booking.php -> form data-live-messages JSON, reuse book.err_* keys). Server validation unchanged. Phone rule 6+ digits (same as server); optional later: stricter TR phone length. Tested on /visit (tr, light+dark). Not tested: event apply page in browser, bg/ro/ka, real phones, screen reader.

## skill-drafts

2026-11-30: 6 SKILL.md drafts (English, project-agnostic) written and user SAVED all six in the old account. Copies are now in docs/skills/<name>/SKILL.md for re-upload. contrast-scan not yet tested against the real All4Nature site (needs PHP+DB rig); good first use in the final security/QA job.

## tunnel-test

Checked 2026-11-29: site works behind a tunnel with NO code change. Command (Laragon Terminal): `cloudflared tunnel --url http://127.0.0.1:80 --http-host-header a4n-pr3.test`. Install: `winget install --id Cloudflare.cloudflared`. Caveat: all testers share REMOTE_ADDR 127.0.0.1 -> shared login lockout / form rate limit. Mail stays in log mode. Testers get temporary editor accounts, delete after. DB `all4nature` is shared with local data: back up first. Not tested live.
