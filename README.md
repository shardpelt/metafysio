# MetaFysio

The website, booking and patient records of one physiotherapy practice on Aruba. Private project; not live yet.

- **Where the work stands:** [docs/WHATS-NEXT.md](docs/WHATS-NEXT.md)
- **All documents, and what each is for:** [docs/README.md](docs/README.md)
- **Working on it with an AI agent:** [AGENTS.md](AGENTS.md) for the agent, [docs/working.md](docs/working.md) for you

Made with Laravel 13, Inertia 3, Vue 3 and Tailwind 4, on PostgreSQL and Redis.

## What it looks like

| The site | A specialty, where an ad lands | Booking |
|---|---|---|
| ![The home page on a phone: Move beyond pain, with a button to book](docs/images/home.webp) | ![The page about back and neck, with the price of a first visit](docs/images/specialty.webp) | ![Choosing a time: the free hours of a day as buttons](docs/images/times.webp) |

The calendar of the practice, on a tablet:

![A week in the calendar, with the names and visits of made-up people](docs/images/calendar.webp)

In the month a practitioner taps a day to block it, or to open extra hours:

![A month in the calendar, with the hours of each day, a course and a public holiday](docs/images/month.webp)

Everyone in the pictures is made up, and so are the prices. A demo you can click through: [docs/recipes.md](docs/recipes.md#put-the-demo-online).

## Start it on your own machine

You need Docker and Git. The first command installs the PHP packages without having PHP; the app then runs in Docker through Laravel Sail.

```bash
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html laravelsail/php84-composer:latest composer install --ignore-platform-reqs
```

```bash
cp .env.example .env && ./vendor/bin/sail up -d
```

```bash
./vendor/bin/sail artisan key:generate && echo "RECORDS_KEY=$(./vendor/bin/sail artisan key:generate --show)" >> .env
```

```bash
./vendor/bin/sail artisan migrate --seed
```

```bash
./vendor/bin/sail npm install && ./vendor/bin/sail npm run build
```

Now open http://localhost for the site and http://localhost/practice for the practice. While you change pages, keep `./vendor/bin/sail npm run dev` running instead of building.

**Log in** as `practice@example.com` with `password`: the main practitioner. `colleague@example.com` is a second practitioner and `owner@example.com` maintains the app, with the same password. The six digits come from:

```bash
./vendor/bin/sail artisan tinker --execute="echo app(PragmaRX\Google2FA\Google2FA::class)->getCurrentOtp(Database\Factories\UserFactory::TWO_FACTOR_SECRET);"
```

**Emails** are not really sent. Read them at http://localhost:8025.

## Start it in a cloud session

```bash
tools/cloud-setup.sh
```

Then `php artisan serve`, and http://localhost:8000. GitHub's checks use the same script.

## Check your work

```bash
composer ci:check
```

Formatting, types and all tests: what GitHub runs on every push. On your own machine: `./vendor/bin/sail composer ci:check`.
