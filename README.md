# FinTrack

A personal finance tracker for people who keep their money in rupiah. Record income and expenses, set a monthly budget for each category, save toward goals, and see where the money went, all in one Laravel app.

![Dashboard](docs/screenshots/dashboard.jpg)

## Features

- **Accounts.** Register, log in, log out, reset password, edit profile (Laravel Breeze). Every new account gets the default categories.
- **Dashboard.** Total balance (spendable money, with savings shown apart), income and expenses for the period, total savings, cash flow and savings rate, income vs expenses chart, expense distribution, recent transactions, budget overview and savings progress. Period filter: this month, last month, last 3 months, this year or a custom range.
- **Transactions.** Create, edit and delete income and expenses (deletes are soft). Search by description or category, filter by type, category and date range, 15 per page, and export the filtered list to CSV.
- **Recurring transactions.** Salary, rent, bills and subscriptions repeat weekly, monthly or yearly, with an optional end date. Each occurrence is recorded on its due date the next time you open the app (no cron job needed), can be paused and resumed, and is never recorded twice.
- **Starting balance.** Enter the money you already have once in Profile; it is part of Total balance but never counted as income.
- **Categories.** Your own income and expense categories with an icon and a color. Defaults: Salary, Allowance, Freelance, Business, Investment, Others (income) and Food, Transportation, Education, Shopping, Entertainment, Bills, Healthcare, Others (expense). An income category can't be used for an expense and the other way round. A category that is in use can only be deleted after its transactions are moved to another category of the same type.
- **Budgets.** A monthly limit per expense category. Used, remaining and percentage come from the transactions in that category and month. Status: **Safe** below 70%, **Warning** from 70% to under 100%, **Exceeded** at 100% or more. Last month's budgets can be copied into a new month with one click.
- **Savings goals.** Name, target, optional target date and description. Deposit and withdraw money, see progress, remaining amount and history. A goal is completed when the saved amount reaches the target.
- **Analytics.** Monthly income, expenses, net cash flow and savings rate with month-over-month change, expense distribution, top categories, average monthly spending, category trends, a month-by-month table, plain-language insights and a spending forecast.
- **Install on a phone.** Add FinTrack to the home screen from Chrome or Safari, or build an Android APK with PWABuilder; it opens like an app, with an *Add transaction* shortcut and an offline page when there's no connection.
- **Personal server ready.** Sign-up can be switched off with one setting, and every page sends security headers.

| Transactions | Budgets |
| --- | --- |
| ![Transactions](docs/screenshots/transactions.jpg) | ![Budgets](docs/screenshots/budgets.jpg) |
| **Analytics** | **Savings goals** |
| ![Analytics](docs/screenshots/analytics.jpg) | ![Savings goals](docs/screenshots/savings-goals.jpg) |
| **Recurring** | **Sign in** |
| ![Recurring](docs/screenshots/recurring.jpg) | ![Sign in](docs/screenshots/login.jpg) |

<img src="docs/screenshots/dashboard-mobile.jpg" alt="Dashboard on a phone" width="260">

## How the numbers work

| Figure | Rule |
| --- | --- |
| Net cash flow | Income − Expenses |
| Savings rate | Net cash flow ÷ Income × 100. Shown as **N/A** when there is no income. |
| Total balance | Starting balance + all income − all expenses − money currently held in savings goals |
| Budget used | Sum of expenses in the budget's category during the budget's month |
| Forecast | Weighted moving average of the last three **complete** calendar months: (1×X1 + 2×X2 + 3×X3) ÷ 6, where X3 is the most recent month. Months with no expenses count as 0. Needs records going back at least three months, otherwise the page says there is not enough history. |

- **Savings are transfers, not spending.** Moving money into a goal lowers the spendable balance and raises total savings; it is never counted as income or an expense. A deposit can't be larger than the spendable balance and a withdrawal can't be larger than what the goal holds. Deleting a goal returns its money to the balance.
- **Insights** are written from your own data (for example "Your food expenses increased by 15% compared to last month."). A month still in progress only reports increases, because its totals are still growing.
- **The forecast is a simple statistical estimate**, labelled "Estimated Spending". It is not AI or machine learning, and the page says so.
- **Money and dates.** Amounts are stored as `DECIMAL(15,2)` and formatted only when shown: `Rp1.500.000`, percentages as `27,6%`, dates as `DD/MM/YYYY`. Date fields also take `DD/MM/YYYY` in every browser (typed as `5/12/2026`, `05-12-2026` or `05122026`, or picked from the calendar button) and send `YYYY-MM-DD` to the server. Timezone is `Asia/Jakarta`; dates are stored as plain dates, so they never shift by timezone.

## Tech stack

- PHP 8.3+ and Laravel 13
- MySQL 8 or MariaDB 10.6+ (tests can also run on in-memory SQLite)
- Blade, Tailwind CSS 3, Alpine.js, Chart.js 4, built with Vite
- Laravel Breeze (Blade) for authentication
- [Lucide](https://lucide.dev) icons through `mallardduck/blade-lucide-icons`
- PHPUnit for tests

## Database structure

| Table | Purpose | Notes |
| --- | --- | --- |
| `users` | Accounts | Passwords hashed with bcrypt; `opening_balance` DECIMAL(15,2) is the starting balance |
| `categories` | Income and expense categories | `user_id`, `name`, `type` (income/expense), `icon`, `color`. Unique per user, type and name. |
| `transactions` | Income and expenses | `user_id`, `category_id`, `type`, `amount` DECIMAL(15,2), `transaction_date` DATE, `description`, `payment_method`, timestamps, soft deletes. Indexed on `(user_id, transaction_date)` and `(user_id, type, transaction_date)`. A category with transactions can't be deleted (`restrictOnDelete`). `recurring_transaction_id` links an entry to the rule that created it; unique with `transaction_date`, so a rule never records the same date twice. |
| `recurring_transactions` | Repeating income and expenses | `user_id`, `category_id`, `type`, `amount`, `description`, `payment_method`, `frequency` (weekly/monthly/yearly), `start_date` (sets the day it repeats on), `next_date`, `end_date`, `active` (false = paused) |
| `budgets` | Monthly limit per expense category | `user_id`, `category_id`, `period` (first day of the month), `amount`. Unique on `(user_id, category_id, period)`. |
| `savings_goals` | Goals | `user_id`, `name`, `target_amount`, `target_date`, `description`, `current_amount`, `status` (active/completed) |
| `savings_goal_transactions` | Deposits and withdrawals | `savings_goal_id`, `type` (deposit/withdrawal), `amount`, `transaction_date`, `note` |

Foreign keys cascade, so deleting an account removes all of its data (goal entries go with their goal).

## Code layout

```
app/
  Enums/             TransactionType, PaymentMethod, BudgetStatus, SavingsGoalStatus, SavingsEntryType, Frequency
  Models/            User, Category, Transaction, RecurringTransaction, Budget, SavingsGoal, SavingsGoalTransaction
  Casts/DateOnly     Stores dates as Y-m-d on every database driver
  Http/Controllers/  Thin controllers: validate, call a service, return a view
  Http/Requests/     Validation and ownership checks for every form
  Http/Middleware/   SecurityHeaders, ApplyRecurringTransactions (records due recurring entries on first visit each day)
  Policies/          OwnerPolicy: a record belongs to the logged-in user or the request gets 403
  Services/          FinanceService, BudgetService, SavingsService, CategoryService, RecurringService, ForecastService, InsightService
  helpers.php        rupiah(), percent(), format_date()
resources/views/     Blade pages and components (cards, charts, money input, dialogs)
resources/js/        Alpine money input and Chart.js setup
database/            Migrations, factories, DemoSeeder
tests/               Feature and unit tests
```

## Security

- Every query starts from the logged-in user (`$request->user()->transactions()`), and the owner is never read from the form: `user_id` is not mass assignable.
- Editing or deleting someone else's record returns 403 (`OwnerPolicy`, checked in the form request before validation runs).
- A transaction or budget can only use your own category of the right type.
- CSRF protection on every form, server-side validation on every input, Eloquent query bindings (no user input in raw SQL), Blade escaping for all output.
- Sessions are stored in the database and encrypted. Set `SESSION_SECURE_COOKIE=true` when the site runs on HTTPS.
- Moving money in and out of goals runs in a database transaction with row locks, so two requests at once can't overdraw the balance or the goal.
- CSV export neutralises cells that start with `=`, `+`, `-` or `@` so a spreadsheet won't run them as formulas.
- Every response sends `X-Content-Type-Options`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy` and a Content-Security-Policy that blocks framing, `<base>` hijacking, plugins and forms posting elsewhere (HSTS too over HTTPS). With an `https://` `APP_URL`, all generated links use HTTPS.
- `FINTRACK_REGISTRATION=false` closes sign-up on a personal server.

## Installation

You need PHP 8.3+ with the `pdo_mysql`, `mbstring`, `intl`, `fileinfo` and `openssl` extensions, Composer 2, Node.js 20.19+ (or 22.12+) and MySQL or MariaDB.

### 1. Get the code and dependencies

```bash
git clone <your-repo-url> fintrack
cd fintrack
composer install
npm install
```

### 2. Configure the environment

```bash
cp .env.example .env
php artisan key:generate
```

On Windows PowerShell use `Copy-Item .env.example .env`.

The settings that matter:

| Key | Default | Meaning |
| --- | --- | --- |
| `APP_URL` | `http://localhost:8000` | Address you open in the browser |
| `APP_TIMEZONE` | `Asia/Jakarta` | Timezone for "today" and month boundaries |
| `DB_HOST`, `DB_PORT` | `127.0.0.1`, `3306` | Database server |
| `DB_DATABASE` | `fintrack` | Database name (create it first) |
| `DB_USERNAME`, `DB_PASSWORD` | `root`, empty | Database login. Never commit your real password; `.env` is git-ignored. |
| `SESSION_ENCRYPT` | `true` | Encrypt session data |
| `SESSION_SECURE_COOKIE` | `false` | Set to `true` in production (HTTPS only) |
| `FINTRACK_REGISTRATION` | `true` | `false` hides sign-up; set it once your own account exists on a personal server |

### 3. Create the database

```sql
CREATE DATABASE fintrack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 4. Run migrations and (optionally) the demo data

```bash
php artisan migrate
php artisan db:seed        # optional: demo account with seven months of data
```

The demo seeder creates `demo@fintrack.test` with password `password`, about seven months of transactions, three months of budgets and three savings goals. It is for local demos only. To start over: `php artisan migrate:fresh --seed`.

### 5. Run it locally

In two terminals:

```bash
php artisan serve
```

```bash
npm run dev
```

Open http://localhost:8000. If you don't want the Vite dev server, run `npm run build` once instead.

### Windows with Laragon

1. Put the project in `C:\laragon\www\fintrack` and start Laragon (Apache/Nginx + MySQL).
2. Open the Laragon terminal in the project folder and run steps 1 to 4. Laragon's MySQL uses `root` with an empty password, which matches `.env.example`.
3. Visit `http://fintrack.test` (Laragon's automatic virtual host points to `public/`) and set `APP_URL=http://fintrack.test`, or use `php artisan serve`.

### Windows without Laragon or admin rights

The portable MariaDB zip from mariadb.org works without installing a service: unzip it, run `bin\mariadb-install-db.exe --datadir=data` once, then start the server with `bin\mysqld.exe --defaults-file=data\my.ini` (add `--console` to see its log). Use the same `.env` settings as above.

## Testing

```bash
php artisan test
```

By default the tests use an in-memory SQLite database (see `phpunit.xml`), so they need no setup. To run them against MySQL or MariaDB instead, create an empty `fintrack_test` database and run:

```bash
# bash
DB_CONNECTION=mysql DB_DATABASE=fintrack_test php artisan test
```

```powershell
# PowerShell
$env:DB_CONNECTION="mysql"; $env:DB_DATABASE="fintrack_test"; php artisan test
```

The PHP suite (114 tests) covers registration and login, the sign-up switch, starting balance, account deletion, transaction CRUD and validation, data isolation between users, category ownership and safe deletion, budget calculations, status thresholds and copying, savings deposits, withdrawals and the no-double-counting rule, monthly summaries, savings rate with zero income, the forecast formula and its history requirement, recurring schedules (month-end clamping, catch-up, pause/resume, end dates, no duplicates, edits), security headers, error pages, the app manifest, insights, every page rendering with and without data, and the rupiah/percent/date formatters.

The date field parser has its own small test, run with Node's built-in test runner (no extra packages):

```bash
npm test
```

## Deployment

Step-by-step guides for shared hosting, a VPS, or your own PC with Tailscale, plus backups and updates, are in **[docs/hosting.md](docs/hosting.md)** (in Indonesian). To run it on your own Windows PC behind **Tailscale Funnel** and package it as an **Android APK**, follow **[docs/tailscale-funnel-apk.md](docs/tailscale-funnel-apk.md)**; `scripts/windows/` has the start and backup scripts it uses. In short:

1. Server: PHP 8.3+ with the extensions above, MySQL 8 or MariaDB, a web server whose document root is `public/`, and HTTPS. No cron job or queue worker is needed.
2. Production `.env` on the server only: `APP_ENV=production`, `APP_DEBUG=false`, an `https://` `APP_URL`, `SESSION_SECURE_COOKIE=true`, a dedicated database user, and `FINTRACK_REGISTRATION=false` after your account exists.
3. First deploy:
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build            # or upload public/build from your computer
   php artisan key:generate
   php artisan migrate --force
   php artisan optimize               # caches config, routes, views and icons
   ```
4. Later updates: `bash scripts/deploy.sh`.
5. Never run the demo seeder in production.

The feature plan and the checklist for a public release are in [docs/roadmap.md](docs/roadmap.md).

The latest UI/UX and accessibility review, with what was changed, is in [docs/design-review.md](docs/design-review.md).

## Known limits

- One currency (IDR) per account.
- The interface text is in English; numbers, currency and dates follow Indonesian formatting.
