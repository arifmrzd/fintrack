# Roadmap

What FinTrack needs, in priority order, and what has to happen before it is released publicly.

## Done for personal use (December 2026)

| Feature | Why it was needed |
| --- | --- |
| Starting balance | Without it, Total balance starts at Rp0 and never matches the money you really have. |
| Recurring transactions | Salary, rent, bills and subscriptions are recorded on their due date without typing them every month. No cron job needed. |
| Copy budgets from last month | Budgets are monthly; re-entering every limit each month was the most repetitive task in the app. |
| Sign-up switch (`FINTRACK_REGISTRATION`) | A personal server must not let strangers create accounts. |
| Installable on a phone | Manifest and icons, so FinTrack opens from the home screen like an app. |
| Production hardening | Security headers, HTTPS links behind `https://` URLs, FinTrack error pages, Chart.js loaded only on chart pages (main script 274 KB → 58 KB). |

## Next, in priority order

1. **Accounts / wallets** (Cash, bank, e-wallet), each with its own balance, plus transfers between them. The biggest gap for daily use: today there is one combined balance. Large change: transactions get an account, savings deposits come from an account, and the dashboard shows balances per account.
2. **CSV import.** Bring in history from a spreadsheet or another app, using the same columns as the export, with a preview before saving.
3. **Receipt photos** on a transaction. Needs file storage and size limits.
4. **Indonesian interface** (`lang/id`), switchable per user. Numbers and dates are already Indonesian.
5. **Budget alerts and a monthly summary by email.** Needs working mail (SMTP) and the Laravel scheduler (cron).
6. **Dark mode.**

## Before a public release

- [ ] Choose a license (MIT, AGPL, or keep it proprietary) and add `LICENSE`.
- [ ] Require email verification for new accounts (`MustVerifyEmail` on `User`) and set up SMTP.
- [ ] Two-factor authentication for accounts.
- [ ] Privacy policy and terms of use, since the app stores other people's financial data.
- [ ] Error monitoring (for example Sentry) and uptime checks on `/up`.
- [ ] Continuous integration: run `php artisan test` and `npm test` on every push (GitHub Actions).
- [ ] `SECURITY.md` with how to report a vulnerability.
- [ ] Automated, tested database backups on the production server.
- [ ] Fresh screenshots in the README.
