---
name: eu-funded-project-website
description: Build or review a website for an EU/Interreg-funded project (visibility rules, funding statement, disclaimer, partner logos, 10-year hosting, GDPR roles). Use when the site belongs to a funded multi-partner project.
---

# EU / Interreg project website

Distilled from an Interreg NEXT Black Sea Basin project site (6 partners, 5 languages, 10-year obligation).
Always get the programme's **own** visual identity manual and the application form. They override this checklist.

## 1. Sources to ask for first (don't invent)
- Programme Visual Identity Manual (logo rules, funding statement, disclaimer).
- Approved application form: project aims, partners, investment addresses, duration.
- Official logo block file (programme logo + project logo). Use it **unchanged**: no recolouring, no
  transparent re-export, no cropping. The owner rejected a "cleaned" transparent PNG.
- Partner logos + official partner names + websites. Use institutional contact data only.
Put what's missing into an open-questions file (`docs/eksikler.md`), not into guesses.

## 2. Mandatory visibility checklist (Interreg; verify against the manual)
- [ ] Programme logo (standard, full colour) is visible on every page, desktop **and mobile**, top-left.
      The project logo sits below it or beside it with a thin separator line, **never above** the programme logo.
      The project logo never appears alone.
- [ ] Logo sits on a white/light background. On dark backgrounds (dark mode, dark footer) put it in a **white box**.
      Same for partner logos.
- [ ] The logo never shrinks for long menu translations. Let the menu wrap to a second row instead (CSS only).
- [ ] Short description of the operation: aims, results, **programme financial support**
      (Reg. (EU) 2021/1059 Art. 36 for 2021-27 Interreg).
- [ ] Funding statement visible (footer), verbatim, e.g. "The <Programme full title> is co-financed by the
      European Union through European funds."
- [ ] Programme disclaimer verbatim ("The responsibility for the content of this material is that of the
      author(s)... Reproduction is authorized, provided the source is acknowledged...").
- [ ] Programme full official title spelled exactly as in the manual.
- [ ] Partners page + footer strip: each logo links to the partner site, alt text = official name.
- [ ] Translations of the statement/disclaimer: use the programme's official translation if one exists.
      Otherwise translate, mark it as a machine translation ("Claude translation") in the review sheet, and ask the JTS to confirm.

## 3. Ten-year design rules (the site must outlive the project)
- Pick a plain stack the owner can maintain: no framework/CMS, few dependencies, vendored libraries
  (Bootstrap, fonts, PHPMailer) as files, **no CDN**, no build step. An unpatched CMS plugin is the main 10-year risk.
- Content that changes (events, news, closed days, resources) is entered by staff in the admin panel, never hard-coded.
- **Permanent URLs** for anything printed or QR-coded: short IDs (`/r/12`) via rewrite rules. Never put file names
  or language in a QR URL.
- No embedded third-party maps or fonts. A plain Google Maps **link** avoids cookies and CSP holes. Map links
  point to the investment addresses in the application form.
- English first. Every content entry needs English. Local languages are optional and fall back to English
  (see the multilingual-ui-translation skill).
- Roles: the Lead Partner admin sees everything. Each partner's editor sees only their own centre. **Enforce this in every
  query on the server.** A hidden button is not access control.
- Show institutional emails/phones only. Never publish staff personal contacts or staff names.

## 4. GDPR / data roles (multi-country partnership)
- One site, one database, hosted by the Lead Partner, which is the **controller**. Partners' editors log in and see only their own centre.
- Apply EU GDPR even if the LP is outside the EU when partners are in the EU. Apply national law (e.g. KVKK) too.
- Audit vs minimisation: EU audits can ask years later "who attended". A pattern that worked: 150 days after the event, keep
  only name/organisation, date, centre, participants and country for *confirmed* attendees until the archive date
  (ask the JTS for the exact document-retention end date). Delete everything else. Keep anonymous counts forever.
  The real proof is the signed attendance sheet. The site only records applications.
- Privacy notice = draft. The institution's legal unit must approve it. Record this as an open item.

## 5. Hosting & launch (cPanel shared hosting assumed)
- The LP must keep domain + hosting for at least 10 years. Ask for the contract term, PHP versions, cron, SSL, SMTP mailbox,
  backup retention (≤ 6 months for personal data) and data-centre country **before** buying.
- Order: domain → SSL → upload → config (`env=production`) → first admin (the production cookie is `Secure`, so
  login fails without HTTPS) → SMTP with SPF/DKIM/DMARC → monthly purge cron (dry run first) → GA ID
  (retention 2 months) → post-launch checklist.
- Package without secrets: `git archive --format=zip -o pkg.zip HEAD:site` (config.php, logs and uploads stay out).
- Support both layouts: docroot = `site/public` (preferred), or `public/*` → `public_html` with `app/` one level up
  (use a `PUBLIC_DIR` constant, never a hard-coded `../public`).
- Write a launch guide in the owner's language (`docs/yayina-alma.md` style): sections for hosting questions, DNS, SSL,
  PHP, DB, upload, config, first admin, email, cron, backup, analytics, checklist, updates, rollback, 10-year duties.

## 6. Questions to send the JTS / programme (collect, send once)
- Official translations of the funding statement and disclaimer?
- Document retention end date for audit (the archive deletion date)?
- Is a visitor counter / analytics a reporting requirement? Which metric?
- Logo files: latest version?
