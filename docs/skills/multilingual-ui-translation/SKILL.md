---
name: multilingual-ui-translation
description: Build, translate and maintain a multilingual site UI (PHP lang files, English fallback, missing-key checks, native-speaker review sheets, Cyrillic/Georgian pitfalls, admin and email language). Use for any i18n, translation or new UI text work.
---

# Multilingual UI: structure, translation, review

Proven on a 5-language site (en, tr, bg, ro, ka) with ~550 public and ~550 admin strings, all translated by Claude
and reviewed by native-speaker partners.

## 1. Structure (plain PHP, no gettext)
- One file per language that returns an array: `lang/en.php` (master), `lang/tr.php`... Admin strings go in a separate set
  (`lang/admin.php` + `admin_tr.php`...), so public and admin can be reviewed and loaded separately.
- Keys are namespaced and stable (`nav.home`, `book.err_phone`, `mail.confirmed_subject`). **Never rename a key**:
  review sheets and partner corrections map by key.
- Lookup with fallback, never blank:
  ```php
  function t(string $key, array $r = []): string {
      $s = lang_strings(current_lang())[$key] ?? lang_strings('en')[$key] ?? $key; // key shows => bug is visible
      foreach ($r as $k => $v) $s = str_replace('{'.$k.'}', (string)$v, $s);
      return $s;                                   // NOT escaped: always echo e(t(...))
  }
  ```
- Language choice: `?lang=xx` → whitelist check against `LANGUAGES` (invalid → `en`) → session. The switcher links
  keep the other query params (`http_build_query($_GET + ['lang'=>$l])`). Language names are written in their own
  language and never translated (`ქართული`, `Български`).
- The admin panel uses its **own** session key (`admin_lang`, `?alang=`), so switching the admin language doesn't change the public site.
  Default is English. Don't store the choice on the account unless asked.
- Emails go out in the **recipient's** language: store `lang` on the record and wrap the sending code in
  `with_language($lang, fn)` (set, run, restore in `finally`). Staff notices whose recipient language is unknown → English.
- Admin-entered content (news, events): English required, other languages optional. Use tabs in the form. An empty tab means
  that language isn't saved, and the page shows English for it. Mark fallback text with `lang="en"` (`lang_attr()`) so screen
  readers pronounce it correctly.
- Dates: month names come from the lang file (`mon.1`...). Admin uses a fixed English format (`5 Dec 2026`). Use 24-hour time
  everywhere: build your own `<select>`, because `<input type=time>` follows the Windows locale and showed AM/PM.
- Names stored in the DB (centres) get a per-language name table + `INSERT IGNORE` seed, so later admin edits aren't overwritten.
  Short names for tight UI (`center.short.<slug>`), with the full name in `title`/screen-reader text.

## 2. Translating (Claude does it)
- Translate from the English master, key by key. Keep `{placeholders}`, HTML-free text, punctuation style
  and length close to the English. Tone: plain, polite, institutional. Use the formal "you" (tr "siz", bg "Вие", ro "dumneavoastră", ka "თქვენ").
- Official/legal texts (funding statement, disclaimer, consent text): use the programme's official translation if one
  exists, verbatim. A web form has no signature, so "by signing" becomes "by submitting" (record that deviation).
  Otherwise translate and **flag it as "Claude translation"** in the review doc.
- After translating, run the missing-key check. It must say 0 for every language:
  ```php
  // tools/missing_translations.php [lang|admin]  (CLI only: if (PHP_SAPI!=='cli') exit;)
  $missing = array_diff_key($english, $strings);   // also check array_diff_key($strings,$english) for stale keys
  ```
- Placeholder check: the set of `{...}` tokens must be equal in each translation and in English. Script it, don't eyeball it.
- New UI text in any later job = add the key to **all** language files in the same commit (public: 5 files, admin: 5 files).

## 3. Native-speaker review (partners)
- Send a CSV, not PHP. Columns: `key; English; Translation; Correction`. Use a semicolon separator plus a UTF-8 BOM, otherwise
  Turkish/European Excel breaks the columns and garbles ş/ğ/Cyrillic/Georgian.
  `php tools/translation_sheet.php ka > review-ka.csv` (`... ka admin` for the panel).
- Review doc (`docs/ceviri-kontrol.md` style): language → file → which partner reviews it. List the high-risk keys (legal
  texts, consent, emails, privacy). Explain known short-name choices. Keep a status table (sent / returned / applied).
- Georgian is the riskiest translation, so a native reviewer is mandatory. Public strings come first, admin strings second.
- Apply corrections by key only. No other file changes.

## 4. Layout and font pitfalls
- Translations run 20-60% longer (Georgian/Bulgarian most). The menu must **wrap** (2 rows) rather than shrink the logo
  or overflow. Test at 1200-1399 px and ≥1400 px, plus 820 and 375 px, in every language.
- Use self-hosted font subsets: latin, latin-ext (tr/ro diacritics: ş ţ ș ț ğ ı İ), cyrillic. Montserrat/Open Sans have **no
  Georgian**, so Georgian falls back to the system font. Accept that, or add a Georgian webfont (Noto Sans Georgian) to the font stack.
- Bulgarian with Montserrat uppercase uses `locl` glyph forms that look italic-like to non-Bulgarians. That's correct, not a bug.
- Turkish casing: CSS `text-transform: uppercase` is correct (i→İ) only when `<html lang="tr">` is set. PHP
  `mb_strtoupper` ignores the locale (i→I, wrong in Turkish), so don't uppercase translated text in PHP. Write it uppercase in the lang file. Keep usernames ASCII (keyboard availability + homoglyph spoofing).
- Use `mb_strlen` for length limits on user text. Passwords: count characters for the minimum, bytes for the bcrypt 72-byte max.
- Set `<html lang>` and `dir` from the current language. Use `lang` attributes on fallback chunks.

## 5. Test checklist
- [ ] Missing keys = 0 (public + admin), placeholder sets equal, no stale keys.
- [ ] Every page × every language: HTTP 200, and no raw key visible (load all keys from en.php, search each page's text for any exact key).
- [ ] Invalid `?lang=xx` falls back to en. The switcher keeps the filters. Admin and public language stay independent.
- [ ] Emails render in the record's language (check the log/mail output for each language).
- [ ] No horizontal overflow at 375/820/1280/1440 px in the longest language.
