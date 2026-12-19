# Dhyaan CRM — case study

The CRM I built and ran for **Dhyaan Enterprises** ([crm.dhyaanenterprises.in](https://crm.dhyaanenterprises.in), staff login only), a real estate brokerage in Vashi, Navi Mumbai. Since 8 Dec 2026 it has been the company's main system, used every day by the pre-sales callers, sales team and managers.

> The real code is a private company repository. This repo shows **what it does and how it's built**: screenshots from the test database (fake names, phone numbers blurred) and a few code samples I'm allowed to show. There is no client data, configuration or secrets here.

**Stack:** Laravel 13 · PHP 8.3 · PostgreSQL 18 · Blade · nginx · DigitalOcean (Ubuntu 24.04) · WhatsApp Cloud API · Resend (email) · PHPUnit · Playwright

**My role:** Full-Stack Developer (Oct – Dec 2026). I planned each feature with the business owner, built it, tested it, wrote its deploy and rollback scripts, and ran the production deploys.

---

## Screens

| Manager dashboard | Pre-sales dialler |
|---|---|
| ![Manager dashboard](screenshots/manager-dashboard.png) | ![Dialler](screenshots/presales-dialler.png) |

## What it does

**Calling data → leads.** Managers upload a calling list (Excel or CSV). The CRM cleans it, removes duplicates, drops Do-Not-Call and blacklisted numbers, and puts the rest into a pool.

**Pre-sales dialler.** Each caller gets a sheet of 20 "cards". A card reveals its number only when the caller reaches it: there's no copy button, no export and no download. Every call needs an outcome plus a written remark:
- *Interested / Share details on WhatsApp* → becomes a lead in the inbox, with its source batch recorded
- *Ringing / Switched off / Busy* → goes back to the pool and is retried after 2 hours, then parked as unreachable after 3 tries
- *Not interested* → reshuffled to a different caller, and blacklisted after 3 refusals
- *Do not call* → blocked permanently for everyone

Calls happen only inside a calling window (a setting, 7 AM–11 PM by default).

**Leads & site visits.** A lead inbox with ownership: other staff see masked numbers (`+91 98200 •••21`). Project interest, budgets, reassignment, site-visit booking and handover to sales.

**Projects & inventory.** Developers, projects, towers, properties and payment plans, plus a review flow for project write-ups before they're published.

**WhatsApp.** Business numbers on the WhatsApp Cloud API: approved message templates, a shared inbox, media, scheduled reminders and a webhook for delivery status.

**Admin tracking.** Activity tracking per person (time active, leads opened, calls logged, handovers, visits booked, deletions), live alerts for unusual actions, and a **daily summary email at 8:30 PM IST** ([code sample](code-samples/DailyActivitySummary.php)).

## How it's built

- **Privacy by design.** Every phone number is stored twice: *encrypted* (so it can be read back) and as an *HMAC hash* (so it can be searched and de-duplicated without decrypting anything). Numbers are masked for anyone who doesn't own the lead. Phones, emails and tokens are never written to logs. See [`HasPhone.php`](code-samples/HasPhone.php).
- **Permissions are data, not code.** Five roles (admin, manager, pre-sales, sales, developer-caller). Permissions are database rows, so changing who sees what needs no code change.
- **Tested.** 539 automated tests across 47 feature test files run against a real PostgreSQL database in Docker. They cover access rules (for example, a pre-sales user opening someone else's lead gets a 403), dialler outcomes, WhatsApp, office hours and a secret-scan test. Every screen is screenshotted with Playwright at phone (360 px) and desktop (1440 px) width.
- **Safe deploys.** Each change ships with its own deploy script *and* rollback script (100+ so far): a read-only dry run, then a backup, maintenance mode, code, migrations, a proof check and a printed undo command. Database writes run inside a single transaction.
- **Backups & recovery.** Encrypted nightly backups and a written disaster-recovery plan.

## How it was built

I work with an AI coding assistant (Claude Code). I write the plan and the rules, and nothing gets built until it's approved. Then the code is written, I review it, the full test suite and screenshots are run, and I deploy it myself with the scripts above.

---

**Harshad Pawar** · Full-Stack Developer · Navi Mumbai · [LinkedIn](https://www.linkedin.com/in/harshad-pawar-101958300/) · [GitHub](https://github.com/HarshadPawar950)
