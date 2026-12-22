# QuoteDesk

QuoteDesk prepares price quotes for small service businesses. A quote has a
client, a list of lines and optional discounts. The app calculates the total,
the VAT for each rate and the amount to pay, exact to the cent. The client gets
a PDF or a link that expires.

![A quote on a desktop: three lines, totals with a 5% discount and VAT, and a yellow panel with the client link](docs/screenshots/quote.png)

<p>
  <img src="docs/screenshots/quote-phone.png" width="260" alt="The same quote on a phone: each line is a block with the amount at the top right">
  <img src="docs/screenshots/client-phone.png" width="260" alt="The page the client opens from the link: sender, quote number, lines and the total of EUR 2,362.09">
</p>

The list shows every quote with its total and the state of its client link.

![List of six demo quotes with their client, subject, link state and total](docs/screenshots/quotes.png)

The PDF uses the same template as the client page.

![Top of the PDF of the same quote](docs/screenshots/pdf.png)

The data in the screenshots is made up, see [Demo data](#demo-data).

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
| `QUOTEDESK_LINK_DAYS` | `14` | How long a new client link works, 1 to 365 days |
| `QUOTEDESK_TIMEZONE` | `Europe/Amsterdam` | Time zone for the dates on screen and in the PDF |
| `QUOTEDESK_COMPANY_NAME` | `Example Company` | The sender, printed on every quote |
| `QUOTEDESK_COMPANY_DETAILS` | empty | One line under the name: address, VAT number, phone |

The rounding choice matters. Three lines of 0.03 at 21% carry 0.02 of VAT per
rate and 0.03 per line.

Each quote keeps the currency and rounding it was created with. Changing a
setting never changes the total of an existing quote.

## Sending a quote

- **PDF.** An A4 file with page numbers. The table header repeats on every
  page. It is made on the server without a browser and uses the same template
  as the client page, so the figures match.
- **Client link.** A page with the quote and the PDF, for anyone who has the
  link. The address holds 40 random characters, so it cannot be guessed.
- **Expiry.** The link works for 14 days. After that both the page and the PDF
  answer 410 and show nothing about the quote.
- **Control.** A quote has one link. Replacing it or turning it off stops the
  old address at once.

The page sets no cookies. It tells browsers not to store it, search engines
not to list it, and other sites are never sent its address.

## Input rules

- Numbers use a point: `1250.50`. A comma is refused, because `1,250` means
  two different numbers in Europe.
- Quantity: 0.001 to 999,999.999. Unit price: 0 to 999,999.99, without VAT.
- PostgreSQL checks the same limits, so a write that bypasses the form cannot
  store an invalid amount.

## Tech stack

- PHP 8.5, Laravel 13, Blade
- PostgreSQL 17
- Dompdf for PDF files
- FrankenPHP in a non-root Docker image
- Kubernetes manifests for a local [kind](https://kind.sigs.k8s.io/) cluster:
  two web replicas with a read-only file system, PostgreSQL with a volume, and
  a migration job that runs before each rollout
- Plain CSS and no JavaScript. The design is described in
  [docs/DESIGN.md](docs/DESIGN.md)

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

## Demo data

Both ways of running the app add six demo quotes on start, unless they are
already there. Every client is made up. They cover discounts, VAT at 9% and
21%, an open link, an expired link and a quote without lines.

Demo quotes are marked `is_simulated` in the database and carry a **Demo**
label on the internal pages. Clients never see the label. To create them again,
or to add them to another database:

```bash
docker compose exec web php artisan quotedesk:demo --replace
kubectl --context kind-portfolio -n quotedesk exec deploy/quotedesk -- php artisan quotedesk:demo --replace
```

`--replace` removes only demo quotes. Other quotes are never read or changed.

## Tests

```bash
docker compose run --build --rm test
```

The tests run against their own PostgreSQL, which keeps its data in memory.
They cover rounding, discounts, totals, the largest amounts, form and database limits,
settings, all pages, error messages, link expiry, the text inside the PDF
and the demo data.

## Project layout

```text
app/Money/FixedPoint.php   Decimals as integers: read, write, multiply, round
app/Money/Allocation.php   Splits an amount without losing a cent
app/Quotes/                Lines, discounts, VAT, totals and settings
app/Pdf/QuotePdf.php       PDF settings and page numbers
app/Models/                Quote and QuoteItem
app/Console/Commands/      quotedesk:demo
app/Http/                  Controllers and form validation
app/Rules/                 Checks for decimals, discounts and single-line text
config/quotedesk.php       Business settings
routes/shared.php          Client pages, separate from the internal ones
resources/views/           Pages
docs/DESIGN.md             Colours, layout and accessibility
docs/screenshots/          Pictures used in this file
k8s/                       Kubernetes manifests and local-up.sh
```

## Known limits

- **No sign-in.** Anyone who can open the app can see and change every quote.
  Before real use, put everything except `/q/`, `/css/` and the health checks
  behind a sign-in. Otherwise a client could open `/quotes` too. Use synthetic
  data only.
- **A link shows the current quote.** If you change the quote after sending
  the link, the client sees the change.
- **PDF letters.** Latin, Cyrillic and Greek work. Chinese, Japanese and Korean
  do not.
- **Quotes cannot be deleted** from the interface.
- **No protection from simultaneous edits.** The last save wins.
