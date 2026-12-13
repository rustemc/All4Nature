---
name: solo-dev-project-workflow
description: Run a long-lived web project for a non-expert solo owner with Claude threads - narrow scoped jobs, model choice, PR delivery reports, local (Laragon/Windows) test steps, memory notes. Use at the start of any job.
---

# Solo-owner project workflow

Proven on a 10-year PHP/MySQL site built by a beginner owner with Claude threads. The owner tests every
change locally and approves every merge. Goal: the same quality on every job, with less token use.

## 1. Before starting a job

- Read project memory first, then only the files the job touches. Don't scan the whole repo or re-read
  files you already read in this session. If the scope grows, say why in one line.
- Run one job at a time. Before starting, write in 3 lines: **task, scope (what is NOT included),
  finish criterion, proposed model**. Then wait for the owner's OK.
- Give each thread one narrow job. Fixes to that job stay in its thread. A finished thread never gets
  new work. Unrelated asks go to a new thread (say so in one line).
- **Model**: use a routine model (Sonnet) for translation, CSS, small fixes and copy. Ask for a stronger one
  (Opus) only for security, architecture, data deletion, a hard bug that failed twice, or text that will
  be reused for years (skills, legal/status emails). Say why in one sentence. Don't switch a running thread's model.
- Decisions that change architecture or a standing rule: ask first. Then update the rule file
  (CLAUDE.md) in the same PR, because a stale CLAUDE.md is worse than none.
- Log every decision in the decision log (`docs/kararlar.md` style: DATE — DECISION — REASON).
  Write the *why*, because in a year nobody remembers it.

## 2. While working

- Run the small tests for each change as you go. Run the broad tests once at the end of the stage. Re-run only
  the tests that failed, or the ones affected by later code changes. Never re-run a test that passed when nothing changed.
- If the same error survives two attempts, stop. Write what you tried, what you know, and your proposal.
- From long command output, report only a summary plus the relevant error lines. Take screenshots only
  when a visual question can't be answered from the DOM (use a scripted check first, e.g. the contrast-scan skill).
- **Cloud test rig that worked (no Docker)**: `apt-get update && apt-get install -y mariadb-server php-cli php-mysql`.
  Then start `mariadbd --datadir=/tmp/mdb --socket=/tmp/mdb/s --pid-file=/tmp/mdb/pid &` (after
  `mariadb-install-db --datadir=/tmp/mdb`) and set root to `mysql_native_password`. Run
  `php -S 127.0.0.1:8080 -t public public/index.php` with `config.php` copied from `config.example.php`.
  For .htaccess/header behaviour, test with real Apache + mod_php once per stage.
- Write user-facing code comments in the owner's language, and explain each new term in one sentence.
  Put a "why" comment next to every security line.

## 3. PR delivery report (every PR)

Open the PR, don't merge, and **don't auto-subscribe** to PR activity unless asked. The reply has this shape (owner's language):

```
PR ready: <link> (not merged; say "merge et" to merge).
What changed: 2-4 plain sentences, user-visible effect first.
Tested (cloud): <what actually ran, e.g. "11 pages x 4 themes contrast scan, CSRF 400, editor 403">
Not tested: <real phones, Safari/Firefox, real SMTP/HTTPS/cron, MySQL 8 ...>
You should try (Laragon): <numbered steps + expected result for each>
DB update: none | <file> (back up first, see section 4)
```

Rules:
- Never write "passed" for a test that didn't run. Keep "tested", "not tested" and "your test" separate.
- Merge only after an explicit merge word from the owner ("merge et", "merge'le", or a tapped "Merge" option).
  "Continue" or "ok" is **not** a merge approval. If the word is ambiguous, ask one decision card with
  a "Merge PR #N" option. Don't ask again after a clear yes, because this owner gets annoyed by repeated confirmations.
- After the merge: give the local update commands, then resolve the thread.

## 4. Local test steps for the owner (Windows + Laragon, cmder terminal)

The owner runs every command. Format rules learned the hard way:
- **One command per code block, one per line.** Never chain with `&&`. A beginner pastes the whole block.
- Always give the **folder** (`cd /d C:\laragon\www\<project-git>`), the command and **why**.
- Start with `git status` before any command that changes files. If it isn't clean, stop and tell Claude.
- Warn with ⚠ on any step that deletes or overwrites local files or data. Otherwise say "deletes nothing".
- Give the expected output ("Fast-forward", "nothing to commit") so the owner can compare.
- Browser checks: exact URL (`http://<site>.test/visit?lang=tr`) + **Ctrl+F5** (hard refresh, because CSS is cached) +
  what they should see.

Template for testing a PR branch:
```
cd /d C:\laragon\www\<project-git>
```
```
git status
```
```
git fetch origin <branch>
```
```
git checkout <branch>
```
```
git pull origin <branch>
```
When done: `git checkout main`.

**DB updates** (separate, explicit section, never hidden in the steps):
1. Backup first: `mysqldump -u root <db> > C:\laragon\yedek\<db>-before-<change>.sql`
2. Run: `mysql -u root <db> < database\updates\<file>.sql`
3. Expected: no output = success.
Write update files to be idempotent where possible (`IF NOT EXISTS`, `INSERT IGNORE`). Show a yellow box
on the admin dashboard listing update files that haven't been run, so a missed update is visible.

Copying files to the owner's PC with device tools: never delete or move the owner's files. Re-read a file
just before you overwrite it. After copying through a shared network mount, md5-check the staged file and
then the PC file (a stale copy was once sent). Image files may be re-encoded (same pixels, different md5).

## 5. End of every job: memory note

Update project memory (edit old notes, don't pile on):
- what was done (PR #, merge commit), decisions + why, files touched
- test status: tested / not tested / owner's own result
- open problems, and the **next job in the queue**
When the owner says "devam" (continue) and a job is queued, propose that job right away.

## Pitfalls seen
- A production setting that sets the cookie `Secure` breaks login on plain HTTP. Set up SSL first, then the first admin.
- A test link (tunnel) shares one IP for all testers, so login lockout and form rate limits are shared.
- The owner's PC folder once showed older file versions (cause unknown). Never trust a staged copy that is older than a few minutes.
