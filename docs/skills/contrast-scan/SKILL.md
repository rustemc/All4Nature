---
name: contrast-scan
description: Token-cheap WCAG AA contrast check of a whole site in light, dark and OS/theme-toggle combinations with one Playwright script that prints only failures. Use after any CSS, theme, dark-mode or colour change, instead of screenshots.
---

# Scripted contrast scan (no screenshots)

Screenshots cost many tokens and still miss problems. This script walks every visible text node on each page, computes
the real foreground/background colours (blending transparent layers) and prints **only failures**. It also flags
the dark-mode bug that is invisible in the DOM: a native control (date picker, select) that draws a white icon
on a white field.

Validated: it found the real bug from the original project. With `<meta name="color-scheme" content="light dark">`,
OS dark and a site toggled to light, the date icon disappeared. After adding `:root{color-scheme:light}`
+ `[data-bs-theme=dark]{color-scheme:dark}`, it reported 0.

## How to run
1. Start the site locally (e.g. `php -S 127.0.0.1:8080 -t public public/index.php`) with **realistic data**:
   seed at least one event, news item, resource and form error state. Empty pages hide failing components.
2. Save the script below to the scratchpad as `contrast-scan.js`. Playwright is preinstalled in Claude cloud
   containers (`require('playwright')`, don't reinstall it).
3. `node contrast-scan.js http://127.0.0.1:8080 /,/about,/calendar,/visit,/news <themeLocalStorageKey>`
   - The third arg is the localStorage key the site's theme toggle uses (omit it if there's no toggle). Combos run:
     OS light, OS dark, OS light + forced dark, OS dark + forced light. The forced combos are where bugs hide.
   - Add pages with `?lang=ka` etc. once. Longer text can wrap onto a different background.
   - Also run a form page after a failed submit (error colours) and admin pages if they have their own CSS.
4. Read only the output lines:
   - `FAIL 3.12<4.5 [os=dark forced=light] /visit div.footer > span.partner-name fg=... bg=... "APA"`
   - `NATIVE ... input[type=date] color-scheme=light dark (follows OS=dark) on light field` means an invisible picker icon.
     Fix: set `color-scheme` explicitly per theme on `:root`, never rely on the meta tag alone.
   - `CHECK-IMG` is text over a background image/gradient that can't be computed. Take **one** cropped screenshot
     of just that element (`locator.screenshot()`) only if it's new.
   - Exit code 1 if any FAIL/NATIVE.
5. Fix with theme variables (e.g. `--site-heading`, `--site-link`, `--site-surface`), not one-off hex values. Re-run
   **only the failing pages/combos** until clean, then run the full set once at the end of the stage.

Thresholds: 4.5:1 normal text, 3:1 large text (≥24px, or ≥18.66px bold). Hidden/`.visually-hidden` text is skipped.
Not covered: focus-ring visibility, non-text UI borders (3:1), hover states, images of text. Check focus rings by tabbing
once with a screenshot per theme, only when focus styles changed.

## Common dark-mode failures found
- Text on white logo boxes (partner names under logos) inherited the light dark-mode text colour. Force a dark colour inside white boxes.
- Muted/secondary greys tuned for white fail on dark backgrounds. Define both values.
- Native controls: see NATIVE above. Also `accent-color`/checkbox ticks.
- Links in footer/banners with a fixed dark background shouldn't change with the theme.

## Script
```js
// contrast-scan.js — WCAG AA text-contrast scan. Prints ONLY failures.
// Usage: node contrast-scan.js <baseUrl> <path1,path2,...> [themeKey]
//   themeKey = localStorage key the site reads for a manual theme (optional)
// Combos: os-light/os-dark x (no choice | forced light | forced dark if themeKey given)
const { chromium } = require('playwright');
const [base, pathsArg, themeKey] = process.argv.slice(2);
const paths = (pathsArg || '/').split(',');
const combos = [];
for (const os of ['light', 'dark']) {
  combos.push({ os, forced: null });
  if (themeKey) for (const f of ['light', 'dark']) if (f !== os) combos.push({ os, forced: f });
}

function scanPage() {
  const parse = (c) => {
    const m = c.match(/rgba?\(([^)]+)\)/); if (!m) return null;
    const p = m[1].split(/[ ,/]+/).filter(Boolean).map(Number);
    return { r: p[0], g: p[1], b: p[2], a: p.length > 3 ? p[3] : 1 };
  };
  const blend = (top, bot) => ({ r: top.r * top.a + bot.r * (1 - top.a), g: top.g * top.a + bot.g * (1 - top.a), b: top.b * top.a + bot.b * (1 - top.a), a: 1 });
  const lum = (c) => { const f = (v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }; return 0.2126 * f(c.r) + 0.7152 * f(c.g) + 0.0722 * f(c.b); };
  const ratio = (a, b) => { const x = lum(a), y = lum(b); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); };
  // Effective background: blend ancestor backgrounds; give up on images/gradients.
  const bgOf = (el) => {
    const layers = [];
    for (let n = el; n; n = n.parentElement) {
      const s = getComputedStyle(n);
      if (s.backgroundImage !== 'none') return { image: true };
      const c = parse(s.backgroundColor);
      if (c && c.a > 0) { layers.push(c); if (c.a >= 1) break; }
    }
    let bg = { r: 255, g: 255, b: 255, a: 1 };           // canvas default
    if (getComputedStyle(document.documentElement).colorScheme.includes('dark') && !layers.some(l => l.a >= 1)) bg = { r: 18, g: 18, b: 18, a: 1 };
    for (let i = layers.length - 1; i >= 0; i--) bg = blend(layers[i], bg);
    return bg;
  };
  const sel = (el) => { const parts = []; for (let n = el; n && n !== document.body && parts.length < 4; n = n.parentElement) { let s = n.tagName.toLowerCase(); if (n.id) { s += '#' + n.id; parts.unshift(s); break; } if (n.classList.length) s += '.' + [...n.classList].slice(0, 2).join('.'); parts.unshift(s); } return parts.join(' > '); };
  const out = []; const seen = new Set();
  const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
  while (walker.nextNode()) {
    const t = walker.currentNode; if (!t.textContent.trim()) continue;
    const el = t.parentElement; if (!el) continue;
    const s = getComputedStyle(el);
    if (s.visibility === 'hidden' || s.display === 'none' || +s.opacity === 0) continue;
    const r = el.getBoundingClientRect(); if (r.width < 1 || r.height < 1) continue;
    if (el.closest('.visually-hidden,.sr-only,[aria-hidden="true"] .visually-hidden')) continue;
    const fg = parse(s.color); if (!fg) continue;
    const bg = bgOf(el);
    const size = parseFloat(s.fontSize), bold = +s.fontWeight >= 700;
    const large = size >= 24 || (bold && size >= 18.66);
    const need = large ? 3 : 4.5;
    const key = sel(el) + '|' + s.color;
    if (seen.has(key)) continue; seen.add(key);
    if (bg.image) { out.push({ kind: 'CHECK-IMG', sel: sel(el), text: t.textContent.trim().slice(0, 40) }); continue; }
    const fgc = fg.a < 1 ? blend(fg, bg) : fg;
    const cr = ratio(fgc, bg);
    if (cr < need) out.push({ kind: 'FAIL', ratio: cr.toFixed(2), need, sel: sel(el), fg: s.color, bg: `rgb(${bg.r|0}, ${bg.g|0}, ${bg.b|0})`, text: t.textContent.trim().slice(0, 40) });
  }
  // Native controls (date/time pickers, selects, checkboxes) draw icons from color-scheme.
  // Flag a dark scheme on a light field (or the reverse): icon becomes invisible.
  document.querySelectorAll('input,select,textarea').forEach((el) => {
    const s = getComputedStyle(el); const r = el.getBoundingClientRect();
    if (r.width < 1 || s.display === 'none' || el.type === 'hidden') return;
    const bg = bgOf(el); if (bg.image) return;
    const light = lum(bg) > 0.4;
    // Effective scheme: CSS color-scheme, else <meta name=color-scheme>; "light dark" follows the OS.
    let scheme = s.colorScheme && s.colorScheme !== 'normal' ? s.colorScheme : ((document.querySelector('meta[name=color-scheme]') || {}).content || 'light');
    const osDark = matchMedia('(prefers-color-scheme: dark)').matches;
    const both = /light/.test(scheme) && /dark/.test(scheme);
    const effDark = both ? osDark : /dark/.test(scheme);
    if (effDark === light)
      out.push({ kind: 'NATIVE', sel: sel(el) + '[type=' + (el.type || el.tagName.toLowerCase()) + ']', text: 'color-scheme=' + scheme + (both ? ' (follows OS=' + (osDark ? 'dark' : 'light') + ')' : '') + ' on ' + (light ? 'light' : 'dark') + ' field' });
  });
  return out;
}

(async () => {
  const browser = await chromium.launch();
  let fails = 0, imgs = 0;
  for (const c of combos) {
    const ctx = await browser.newContext({ colorScheme: c.os, viewport: { width: 1280, height: 900 } });
    if (c.forced) await ctx.addInitScript(([k, v]) => { try { localStorage.setItem(k, v); } catch (e) {} }, [themeKey, c.forced]);
    const page = await ctx.newPage();
    for (const p of paths) {
      const url = base.replace(/\/$/, '') + p;
      try { await page.goto(url, { waitUntil: 'networkidle', timeout: 20000 }); }
      catch (e) { console.log(`ERROR ${url}: ${e.message.split('\n')[0]}`); continue; }
      await page.addStyleTag({ content: '*{transition:none!important;animation:none!important}' }).catch(() => {});
      const res = await page.evaluate(scanPage);
      for (const r of res) {
        const tag = `[os=${c.os}${c.forced ? ' forced=' + c.forced : ''}] ${p}`;
        if (r.kind === 'FAIL') { fails++; console.log(`FAIL ${r.ratio}<${r.need} ${tag} ${r.sel} fg=${r.fg} bg=${r.bg} "${r.text}"`); }
        else if (r.kind === 'NATIVE') { fails++; console.log(`NATIVE ${tag} ${r.sel} ${r.text}`); }
        else { imgs++; if (imgs <= 15) console.log(`CHECK-IMG ${tag} ${r.sel} "${r.text}"`); }
      }
    }
    await ctx.close();
  }
  await browser.close();
  console.log(`SUMMARY: ${paths.length} pages x ${combos.length} combos, ${fails} failures, ${imgs} texts over images (verify those by one screenshot each)`);
  process.exit(fails ? 1 : 0);
})();
```
