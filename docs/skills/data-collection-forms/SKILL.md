---
name: data-collection-forms
description: Design and build public data-collection forms (applications, bookings, registrations) - minimal GDPR data, accessible good-looking layout, live checks mirrored by server validation, spam/CSRF/capacity safety, clean storage, Excel-safe CSV export, anonymous stats and retention. Use for any form that collects personal data.
---

# Data-collection forms: minimal, friendly, safe, analysis-ready

Proven on event-application and visit-booking forms (5 languages, partner staff processing in an admin panel).

## 1. Decide the fields first (data minimisation)
Write a table before coding: **field | required? | why needed | who sees it | when deleted**. Drop every field
with no concrete use. Keep the table in the privacy doc.
- Typical minimum: name or organisation, phone (required), email (optional), country, city, participant **count**,
  notes (optional), the choice (event or date/slot).
- Never collect: national ID, birth date, home address, health data, file uploads (a top attack vector), or children's
  personal data. Only adults/institutions fill the form, and children are a **count** only.
- Required checkboxes, **not pre-ticked**: "I am 18+ / applying for an institution", and consent next to the full
  official consent text (scrollable box, `tabindex="0"`, `role="region"`) + privacy-notice link (new tab, announced).
  Store `consent_at` (timestamp). Store the form language (`lang`) for later emails.
- Store system fields too: `created_at`, status, `archived_at`. Never store raw IP. Use HMAC(IP, app secret) for rate limits only,
  and delete it after 1 day.
- **For analysis**, store structured values. Use codes for things you will count (ISO country code, centre id, type enum,
  integer participants), not free text. A free-text country with a datalist was a compromise. Prefer a `<select>`
  of codes + "Other" so the stats group cleanly.

## 2. Layout that looks good and is accessible
- Group with `<fieldset>` + `<legend>`: "About you", "Your group", "Consent". Use two columns from `md` up (phone|email,
  country|city), one column on mobile.
- Every input has a `<label for>`. Mark required fields with `*` (`aria-hidden`), with the rule stated once at the top. Put help text under
  the field, linked by `aria-describedby`.
- Use `autocomplete` (`name`, `tel`, `email`, `country-name`, `address-level2`) and `inputmode` (`tel`, `numeric`), plus
  `maxlength` equal to the server limit.
- Number fields: `min`/`max`/`step`, and a sensible default (1).
- On server error: re-render with values kept, an error summary box at the top (`tabindex="-1"`, focused by JS, so the
  screen reader reads it), per-field messages (`id="<field>-error"`, `aria-invalid="true"`). Don't use JS `alert()`.
- Thank-you page: show the reference number (`A4N-00042`), a short summary held in the session **once** (on reload, show only the generic
  text), and **no personal data in the URL**. Use Post/Redirect/Get, so a reload never resubmits.

## 3. Live field checks (UX only) + server validation (truth)
- Keep one rule set. The server (`read_form()` returns `[$values, $errors]`) is the authority. JS mirrors the same regex and
  limits. Send the messages to JS from the lang files as a JSON data attribute, so there are no duplicate strings:
  `<form data-live-messages="<?= e(json_encode($msgs, JSON_UNESCAPED_UNICODE)) ?>">` with `data-live="phone"` on inputs.
- Check timing: on `input` for text (after the first edit) and `change` for select/date/checkbox. On `blur`, an empty
  required field turns red. An empty optional field stays neutral, not green. A valid filled field turns green (`is-valid`).
- Error text goes into an `aria-live="polite"` box via `textContent` (never innerHTML). Remove the stale server error when the user edits.
- Don't block submit in JS. The server re-checks everything. The form must work with JS off.
- Server normalisation: drop invalid UTF-8, trim, and collapse whitespace/newlines in single-line fields (stops header injection
  into emails). Use `mb_strlen` for limits. Check that each value is a string (arrays from `name[]=` tricks are rejected).
- Proven rules: name 2-190 chars; phone `^[0-9 +().\-]{6,40}$` AND ≥ 6 digits; email optional, `FILTER_VALIDATE_EMAIL`
  ≤ 190; country/city 2-80; participants `^[0-9]{1,4}$`, 1..max; notes ≤ 2000; dates within `[tomorrow, +1 year]`
  and years 2000-2100.

## 4. Safety
- CSRF token on every form. Honeypot field (visually hidden, `tabindex="-1"`, `autocomplete="off"`, `aria-hidden`).
  If it's filled, show the normal thank-you page but save nothing (bots must not learn). Rate limit: 5 submissions/hour per hashed IP.
  Keep one `spam_check_passed()` function so Turnstile/hCaptcha can be added later in one place.
- Capacity race: in a transaction, `SELECT ... FOR UPDATE` the event/slot row, recompute the free seats under the lock,
  then insert. Cancelled bookings don't count. Return `full` / `too_many` (+ seats left) / `closed`.
- Never mail personal data to staff. The staff notice says only "new application at <centre>" + a panel link. The applicant's
  confirmation contains only what they typed + institutional contacts, and never internal staff notes.
- Status emails (Confirmed/Cancelled): send only if `UPDATE ... SET status=? WHERE id=? AND status<>?` changed a row,
  so there are no duplicates on re-save or concurrent saves. A mail failure still saves the status and shows a warning.
- Every admin query is scoped to the user's centres on the server (an editor sees only their own centre, including in CSV and bulk delete).

## 5. Getting the data into analysis
- **CSV export** (opens correctly in Excel everywhere): `;` separator + UTF-8 BOM. The export applies the same filters as the list.
  Prefix any cell starting with `= + - @` (and tab/CR) with `'` (formula injection). Use stable English column headers or
  translated ones (pick one and document it). Include ref, type, what, date, centre, people, status, lang, consent_at,
  created_at. Log who exported and when (not the data). `Cache-Control: no-store`.
  ```php
  fwrite($out, "\xEF\xBB\xBF");
  fputcsv($out, array_map('csv_safe', $row), ';', '"', '');   // explicit escape arg: PHP 8.4 deprecation-safe
  ```
- **Anonymous statistics table** (kept forever, no personal data): before purging, add counts per centre × month ×
  type × country: applications, participants (excluding cancelled), confirmed, cancelled. Each booking is counted once (flag it).
  Reports come from this table, so deleting personal data never destroys the numbers.
- Status vocabulary staff understand: New → Seen (auto on open) → Confirmed / Cancelled. Staff must mark real
  attendees Confirmed, because the archive and stats depend on it.

## 6. Retention / purge
- A CLI script, **dry run by default**, `--run` to delete. It runs from a monthly cron in one transaction + `GET_LOCK`.
  Rule example: 150 days after the event end / visit date, non-confirmed bookings are deleted, and confirmed ones are archived (contact fields
  blanked, name/date/count kept until the audit date). Write a deletion log without personal data, and keep it 3 years. Show a dashboard warning if
  the purge hasn't run for more than 180 days. Manual single delete covers 30-day erasure requests.

## 7. Test checklist (automate in the cloud)
- [ ] Each invalid value → the right message, values kept, focus on the summary. JS off → same result.
- [ ] Honeypot filled → thank-you page, no row. 6th submit in an hour → rate-limited message.
- [ ] Missing/invalid CSRF → 400. A forged centre/slot id → error, not a saved row.
- [ ] Two parallel submits for the last seat → exactly one is saved.
- [ ] CSV opens in Excel (tr/ka text correct). A `=HYPERLINK(...)` name is exported as text. An editor's CSV holds only their own centre.
- [ ] Staff mail has no name/phone/email. Applicant mail is in the applicant's language.
- [ ] Purge dry run changes nothing. `--run` deletes, archives, adds stats and writes the log.
- [ ] Live checks: red/green states in light and dark themes (run the contrast-scan skill on the error state).
