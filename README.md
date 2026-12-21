# QuoteDesk

QuoteDesk prepares price quotes for small service businesses. A quote has a
client, a list of lines and optional discounts. The app calculates the total,
the VAT for each rate and the amount to pay, exact to the cent.

> In progress. Quotes, lines, discounts and totals work. PDF files, links that
> expire and the visual design come next.

## How amounts are calculated

Money is never a floating point number. Prices are stored as whole cents,
quantities as thousandths and VAT rates as hundredths of a percent.

| Line | Quantity | Unit price | VAT | Amount |
| --- | ---: | ---: | ---: | ---: |
| Wall paint | 2.5 l | 19.99 | 21% | 49.98 |
| Labour | 40 h | 55.00 | 21% | 2,200.00 |
| Plants | 1 pcs | 50.00 | 9% | 50.00 |

| | EUR |
| --- | ---: |
| Total without VAT | 2,299.98 |
| VAT 21% on 2,249.98 | 472.50 |
| VAT 9% on 50.00 | 4.50 |
| **Total with VAT** | **2,776.98** |

- **Lines** are rounded to a cent, half a cent up: 2.5 × 19.99 = 49.975
  becomes 49.98.
- **VAT** is calculated once for each rate, on the sum of its lines.
- **Totals** are not stored. They are calculated from the lines, so the two
  cannot disagree.

### Discounts

A line can have a discount, and so can the whole quote. Type `10%` for a
percentage or `25.00` for an amount.

| | EUR |
| --- | ---: |
| Line at 21% VAT, 200.00 less 10% | 180.00 |
| Line at 9% VAT, 25.00 less 5.00 | 20.00 |
| Sum of lines | 200.00 |
| Quote discount 10% | −20.00 |
| Total without VAT | 180.00 |
| VAT 21% on 162.00 | 34.02 |
| VAT 9% on 18.00 | 1.62 |
| **Total with VAT** | **215.64** |

- **Order.** Line discounts come first, then the quote discount on what is
  left, then VAT.
- **Shared between VAT rates.** The quote discount is split in proportion to
  the amount at each rate. Leftover cents go to the shares that lost the most
  by rounding, so the parts always add up to the discount.
- **Never below zero.** A discount larger than its line or quote is refused.
  If lines are removed later, the discount stops at zero and the page says so.

### Assumptions

Discounts are agreed without VAT and lower the amount that VAT is charged on.


The rest depends on the business and its accountant, so these are settings:

| Variable | Default | Meaning |
| --- | --- | --- |
| `QUOTEDESK_CURRENCY` | `EUR` | Three-letter code printed next to amounts. Only currencies with two decimals work |
| `QUOTEDESK_VAT_RATES` | `21,9,0` | Percentages offered for a line. The first is the default |
| `QUOTEDESK_VAT_ROUNDING` | `per_rate` | `per_rate` rounds VAT once for each rate, `per_line` rounds it on every line |

The rounding choice matters. Three lines of 0.03 at 21% carry 0.02 of VAT per
rate and 0.03 per line.

Each quote keeps the currency and rounding it was created with. Changing a
setting never changes the total of an existing quote.

## Input rules

- Numbers use a point: `1250.50`. A comma is refused, because `1,250` means
  two different numbers in Europe.
- Quantity: 0.001 to 999,999.999. Unit price: 0 to 999,999.99, without VAT.
- PostgreSQL checks the same limits, so a write that bypasses the form cannot
  store an invalid amount.

## Tech stack

- PHP 8.5, Laravel 13, Blade
- PostgreSQL 17
- FrankenPHP in a non-root Docker image
- Kubernetes manifests for a local [kind](https://kind.sigs.k8s.io/) cluster:
  two web replicas with a read-only file system, PostgreSQL with a volume, and
  a migration job that runs before each rollout
- No JavaScript

## Run with Docker

```bash
docker compose up --build
```

Open http://localhost:8082/. PHP is not needed on your computer.

## Run on Kubernetes

Requires Docker, kind and kubectl.

```bash
./k8s/local-up.sh
kubectl --context kind-portfolio -n quotedesk port-forward service/quotedesk 8082:80
```

Open http://localhost:8082/. Stop the Docker version first, because both use
this port. The script creates a local cluster named `portfolio` if needed,
builds the image, starts PostgreSQL, runs migrations and deploys the app.
Secrets are generated on first deploy and never stored in the repository.

To remove the app and its data:

```bash
kubectl --context kind-portfolio delete namespace quotedesk
```

## Tests

```bash
docker compose run --build --rm test
```

The tests run against their own PostgreSQL, which keeps its data in memory.
They cover rounding, discounts, totals, the largest amounts, form and database limits,
settings and all pages.

## Project layout

```text
app/Money/FixedPoint.php   Decimals as integers: read, write, multiply, round
app/Money/Allocation.php   Splits an amount without losing a cent
app/Quotes/                Lines, discounts, VAT, totals and settings
app/Models/                Quote and QuoteItem
app/Http/                  Controllers and form validation
app/Rules/                 Checks for decimals, discounts and single-line text
config/quotedesk.php       Business settings
resources/views/           Pages
k8s/                       Kubernetes manifests and local-up.sh
```

## Known limits

- **No sign-in.** Anyone who can open the app can see and change every quote.
  Use synthetic data only.
- **Quotes cannot be deleted** from the interface.
- **No protection from simultaneous edits.** The last save wins.
