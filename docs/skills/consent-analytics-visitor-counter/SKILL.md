---
name: consent-analytics-visitor-counter
description: Add GDPR-safe analytics to a site - Google Analytics loaded only after cookie-banner Accept (Reject deletes _ga cookies, strict CSP) plus a cookieless, IP-free own visitor counter. Use for any analytics, visitor count or cookie-banner work.
---

# Consent-gated analytics + cookieless visitor counter

Two separate things. Don't mix them:
1. **Own counter** (always on, needs no consent): counts unique visitors per day without cookies and
   without storing IPs. It feeds the public "Site visitors" number and the admin dashboard.
2. **Google Analytics** (optional): loads **only** after "Accept", with ad features off.

## 1. Cookieless counter (PHP + MySQL pattern)

Tables:
```sql
CREATE TABLE visitor_stats (day DATE PRIMARY KEY, visitors INT UNSIGNED NOT NULL DEFAULT 0,
                            page_views INT UNSIGNED NOT NULL DEFAULT 0);
CREATE TABLE visitor_hashes (day DATE NOT NULL, hash BINARY(32) NOT NULL, PRIMARY KEY (day, hash));
-- settings(name PK, value) holds 'visitor_salt' = "YYYY-MM-DD:<64 hex>"
```
Algorithm:
- Count only a real page view: GET, response code 200, non-empty UA that doesn't match a bot regex
  (`bot|crawl|spider|slurp|fetch|scan|monitor|preview|headless|lighthouse|curl|wget|python|node|axios|okhttp|
  facebookexternalhit|whatsapp|telegram`...). Skip prefetch/prerender (`Sec-Purpose`/`Purpose` header),
  admin pages and JSON endpoints. Call it from the footer, **after** the status code is known.
- Use a daily random salt. On the first hit of a new day, generate `random_bytes(32)` and overwrite the old salt
  (`UPDATE ... WHERE value = <old>` so concurrent requests can't both write). Re-read the winner.
  Then delete earlier `visitor_hashes`. Yesterday's hashes can't be re-identified because their salt is gone.
- `hash = HMAC-SHA256(REMOTE_ADDR | User-Agent, salt)`. Use **REMOTE_ADDR only**: X-Forwarded-For can be spoofed.
- `INSERT IGNORE` into visitor_hashes. If `rowCount()==1`, this is a new visitor today. Then
  `INSERT ... ON DUPLICATE KEY UPDATE visitors = visitors + ?, page_views = page_views + 1`.
- Wrap it in try/catch: if the counter fails, the page must still work. Stay silent on missing table/column
  (SQLSTATE `42S02`/`42S22`, i.e. a DB update not run yet) so the log doesn't explode. Log other errors.
- "Total" = sum of daily uniques (the same person on 3 days counts 3 times). Say this honestly in the admin help text.
- Show the number with a thin no-break space as the thousands separator (`number_format($n,0,'',"\u{202F}")`).
  Accessible markup: label first, then the number.
- The purge cron also deletes old hashes, in case nobody visits for days.
- Privacy notice: say "no cookies, no IP stored, daily changing one-way code, only daily totals kept".

## 2. Google Analytics only after consent

Server side:
- Accept the measurement ID only if it matches `^G-[A-Z0-9]{4,20}$`. Otherwise treat it as empty, so a typo never opens CSP.
- CSP: add the Google hosts **only when the ID is valid**:
  `script-src https://www.googletagmanager.com`; `connect-src https://*.google-analytics.com
  https://*.analytics.google.com https://www.googletagmanager.com`; `img-src https://*.google-analytics.com
  https://www.googletagmanager.com`. No inline scripts: pass the ID via a `data-ga-id` attribute on the banner.

Banner (HTML): `role="region"`, `aria-label`, `tabindex="-1"` (so focus can move to it), `hidden` by default.
**Reject and Accept look equally prominent** (GDPR: refusing must be as easy as accepting). Add a footer
"Cookie settings" button that re-opens it and focuses it.

JS (vanilla, external file):
```js
var NAME = 'site_consent', SIX_MONTHS = 60*60*24*182;
function get(){ var m = document.cookie.match(/(?:^|;\s*)site_consent=(yes|no)/); return m ? m[1] : null; }
function save(v){ document.cookie = NAME+'='+v+'; Max-Age='+SIX_MONTHS+'; Path=/; SameSite=Lax'
                  + (location.protocol==='https:'?'; Secure':''); }
function loadGA(id){ if(!id || window.gaLoaded) return; window.gaLoaded = true;
  window.dataLayer = window.dataLayer || []; window.gtag = function(){ dataLayer.push(arguments); };
  gtag('consent','default',{analytics_storage:'granted', ad_storage:'denied',
       ad_user_data:'denied', ad_personalization:'denied'});
  gtag('js', new Date());
  gtag('config', id, {allow_google_signals:false, allow_ad_personalization_signals:false,
                      cookie_expires: SIX_MONTHS});       // default _ga lifetime is 2 years
  var s = document.createElement('script'); s.async = true;
  s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
  document.head.appendChild(s); }
function deleteGA(){ // _ga, _ga_XXXX, _gid, _gat; GA may write on a parent domain -> try each
  var names = document.cookie.split(';').map(c=>c.split('=')[0].trim()).filter(n=>/^_ga($|_)|^_gid$|^_gat/.test(n));
  var p = location.hostname.split('.'), doms = [''];
  for (var i=0;i<p.length-1;i++) doms.push('; domain=.'+p.slice(i).join('.'));
  names.forEach(n=>doms.forEach(d=>{ document.cookie = n+'=; Max-Age=0; Path=/'+d; })); }
```
Flow: on load, `yes` loads GA. Anything else deletes the GA cookies, and `null` also shows the banner.
On Reject after an earlier Accept, delete the cookies and **reload the page**, because a running gtag keeps writing.

GA account settings at launch: data retention 2 months (the shortest), Google signals off, IP data not stored by
GA4 by default. Write the ID in config only after the account exists.

## 3. Test checklist (Playwright, no screenshots needed)
- [ ] Fresh context: banner visible, no request to googletagmanager, no `_ga` cookie.
- [ ] Reject: banner hidden, consent cookie `no`, still no GA request. Reload: no banner.
- [ ] Accept: gtag request goes out, `_ga` set. Then Reject via "Cookie settings": `_ga*` gone after reload.
- [ ] Invalid ID in config (`UA-123`, `G-<script>`): no GA hosts in the CSP header, nothing loads.
- [ ] Counter: 2 hits with the same UA give visitors=1, page_views=2. A bot UA, a POST, a 404 or a prefetch header adds nothing.
      Next day (fake salt date): old hashes deleted.
- [ ] No console CSP errors on any page with and without consent.
Not testable in the cloud: a real GA property receiving data. Hand that to the owner as a launch-day check (GA Realtime view).
