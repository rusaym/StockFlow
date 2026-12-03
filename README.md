# StockFlow

Multi-location inventory for a business with a warehouse and several shops: receive stock from suppliers, move it between locations, record sales and stock counts, and always know what the stock is worth at moving-average cost (AVCO), today or on any past date.

![Dashboard](docs/screenshots/01-dashboard.png)

| Items across locations | Item ledger | Stock valuation |
|---|---|---|
| ![Items](docs/screenshots/02-items.png) | ![Ledger](docs/screenshots/03-item-ledger.png) | ![Valuation](docs/screenshots/05-valuation.png) |

| Movement log | Stock can't go negative | Phone |
|---|---|---|
| ![Movement log](docs/screenshots/04-movements.png) | ![Blocked issue](docs/screenshots/07-blocked-issue.png) | ![Phone](docs/screenshots/08-mobile-dashboard.png) |

## Features

- **Receive, issue, transfer, count.** Four forms cover how stock moves. Transfers post both sides together or not at all.
- **Moving-average cost per location.** Each receipt blends its price into the average; sales and transfers out leave at the current average; a transfer carries the source's cost to the destination.
- **Never negative.** Taking out more than is on hand is refused with a clear message and nothing is written.
- **Stock counts.** Enter what is on the shelf; the difference is posted as an adjustment at the current average cost.
- **Full ledger.** Every movement keeps who did it, the reference (supplier invoice, sales receipt) and the balance and average cost after it.
- **Reports.** Dashboard with value by location and items to reorder; movement log with filters; valuation as of any date. Both reports export to CSV.
- **Roles.** Admins manage the item catalog; staff record movements.

## How it's built

| Concern | Approach |
|---|---|
| Ledger | `App\Services\StockLedger` posts every movement in a transaction with the balance row locked, so concurrent posts can't double-spend stock. |
| Money and quantities | Decimal arithmetic with PHP's `BcMath\Number`, never floats: `(3 × 0.10 + 3 × 0.20 + 1 × 0.70) / 7` is stored as `0.2286`, not `0.22857142857142856`. Columns are `DECIMAL(14,3)` for quantities and `DECIMAL(14,4)` for costs. |
| History | `stock_movements` is append-only and stores the balance after each row, so `App\Services\StockValuation` reads the value at any past moment without replaying history. |
| Validation | Form Requests for input shape; business rules (stock on hand, same-location transfers) enforced in the ledger and shown on the form. |
| Access | Session login with rate limiting; a `manage-items` gate for admin-only routes. |
| UI | Blade components and Tailwind CSS 4, server-rendered, responsive. |

## Run it

Requires PHP 8.4+ (with the `bcmath` extension), Composer and Node.js.

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed      # six weeks of demo activity for a small café chain
npm install && npm run build
php artisan serve
```

Open http://localhost:8000 and sign in with `admin@stockflow.test` or `staff@stockflow.test`, password `password`. The demo accounts are shown on the login page while `APP_DEMO=true`.

The seeder replays six weeks of purchases at drifting prices, twice-weekly replenishment of two cafés, daily sales, one stock count with shrinkage, and two items left below their reorder level. It runs through the same `StockLedger` as the app, so every balance and average in the demo was produced by the real code.

## Tests

```sh
php artisan test
```

25 tests, PHPUnit:

- **Ledger:** moving average on receipts, exact decimals, issues at the current average, no negative stock, transfers at the source cost, all-or-nothing transfers, stock counts, rejected input, valuation at a past date.
- **Pages:** login and logout, rate limiting, guest redirects, dashboard figures, per-location stock, the ledger, admin-only catalog, filters, CSV exports.
- **Forms:** every form end to end, including validation errors and the "not enough stock" path recording nothing.

Code style: Laravel Pint.

## Stack

Laravel 13 · PHP 8.6 · SQLite (works with MySQL/PostgreSQL) · Blade · Tailwind CSS 4 · Vite · PHPUnit
