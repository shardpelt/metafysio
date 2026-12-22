# Recipes

The steps of things that come back. Each was tried when it was written; if one is wrong, correct it here in the same commit.

`php artisan …`, `composer …` and `npm …` are written as they work in a cloud session. On your own machine with Sail, put `./vendor/bin/sail` in front ([README.md](../README.md)).

## Add a list the practice edits

Copy services. The files are listed in [codestyle.md](codestyle.md#2-the-example-to-copy). Then:

1. `php artisan migrate:fresh --seed`, and `npm run build` (or keep `npm run dev` running) so the new pages and typed addresses exist.
2. Look at the list and the form as a tablet, and at the site as a phone.

## Add a page to the site

1. A route in `routes/site.php`, a controller in `App\Http\Controllers\Site`, a view in `resources/views/site/` inside `<x-site.layout :title="…" :description="…">`.
2. Its texts in `__('…')`, and their translations in `lang/nl.json`. `tests/Guards/TranslationsTest.php` names the ones you forgot.
3. A test in `tests/Feature/Site/`. The rules for its content are in [design/site.md](design/site.md#rules-for-every-public-page).

## Add a text the practice can edit

1. A line in `config/texts.php`, in its group: name, label, maximum length, our English text (or `''` for what only the practice knows; then the page leaves it out while it is empty). `'multiline' => true` for more than one line, `'format'` for a phone number or an email address. A new group gets its own screen by itself.
2. On the page: `{{ $texts['group.name'] }}`.
3. Its translation in `lang/nl.json`, unless our text is empty.

## Add a language

1. A line in `config/practice.php`, for example `'pap' => 'Papiamento'`. The code is the one browsers use: `pap` for Papiamento, `es` for Spanish.
2. Copy `lang/nl.json` to `lang/pap.json` and translate the right-hand side. Someone who speaks it reads all of it on the page, not in the file.
3. The practice adds its own texts (services and so on) in the edit screens. Until then those show in the main language.

Good to know: few phones are set to Papiamento, so visitors don't land there by themselves. An ad links to `/pap/…` directly. Carbon knows the days and months in Papiamento, but in the spelling of Curaçao (`djaluna`, `desèmber`); Aruba writes `dialuna` and `december`, so give it ours in `AppServiceProvider`: `Carbon\Translator::get('pap')->setTranslations(['weekdays' => […], 'months' => […]])`, Sunday first. Amounts are written as `AWG 1120.50`.

## Add an email

1. `php artisan make:mail <Name> --markdown=mail.<name>`. Let the class implement `ShouldQueue`, and give it models, not texts: then only their ids are stored in the queue.
2. Send it from an action: `Mail::to($address)->locale($locale)->send(new <Name>($model))`.
3. What it may say is in [design/booking.md](design/booking.md#emails) and [privacy-and-law.md](privacy-and-law.md#what-patient-data-needs). A test checks what it doesn't say.
4. In development nothing is really sent. Every email is at http://localhost:8025, once a worker runs: `php artisan queue:work`.

## Add something that runs on a schedule

In `bootstrap/app.php`, before `->withExceptions(…)`:

```php
->withSchedule(function (Schedule $schedule): void {
    $schedule->command('queue:prune-failed --hours=720')->daily();
})
```

with `use Illuminate\Console\Scheduling\Schedule;` on top. `php artisan schedule:list` shows it. Times are in UTC unless you add `->timezone(config('practice.timezone'))`.

## Make a staff login

Nobody can sign up, so a login is made by hand, also on the live server:

1. `php artisan tinker --execute="App\Models\User::create(['name' => 'Their name', 'email' => 'their@address', 'password' => Str::password(40)]);"`
2. They open `/login`, choose "Forgot your password?", and pick a password through the email.
3. After logging in they are taken to Settings to turn on the second factor. Until they do, the practice stays closed to them.

## Log in during development

`practice@example.com` with `password`. For the six digits:

```bash
php artisan tinker --execute="echo app(PragmaRX\Google2FA\Google2FA::class)->getCurrentOtp(Database\Factories\UserFactory::TWO_FACTOR_SECRET);"
```

## Look at a page without a screen

A cloud session has a browser without a window, and Playwright to drive it. Start the app with `nohup php artisan serve >/dev/null 2>&1 &`. Save this outside the repository as `look.cjs`, and run it from the root of the repository with the pages to look at: `node /tmp/look.cjs /en /practice /practice/services`.

```js
const { chromium } = require('playwright');
const { execSync } = require('child_process');

const code = 'echo app(PragmaRX\\Google2FA\\Google2FA::class)->getCurrentOtp(Database\\Factories\\UserFactory::TWO_FACTOR_SECRET);';

(async () => {
    const browser = await chromium.launch();
    const page = await browser.newPage({ baseURL: 'http://localhost:8000', viewport: { width: 1180, height: 820 } });
    page.on('console', (message) => message.type() === 'error' && console.log('console:', message.text()));
    page.on('pageerror', (error) => console.log('error:', error.message));

    await page.goto('/login');
    await page.locator('input[name=email]').fill('practice@example.com');
    await page.locator('input[name=password]').fill('password');
    await page.getByRole('button', { name: 'Log in', exact: true }).click();
    await page.waitForURL('**/two-factor-challenge');
    await page.keyboard.type(execSync(`php artisan tinker --execute='${code}'`).toString().trim());
    await page.getByRole('button', { name: 'Continue' }).click();
    await page.waitForURL('**/practice');

    for (const path of process.argv.slice(2)) {
        // A tablet on its side for the practice, a phone for everyone else.
        await page.setViewportSize(path.startsWith('/practice') ? { width: 1180, height: 820 } : { width: 390, height: 844 });
        await page.goto(path, { waitUntil: 'networkidle' });
        const file = `/tmp/look${path.replaceAll('/', '-')}.png`;
        await page.screenshot({ path: file, fullPage: true });
        console.log(file);
    }

    await browser.close();
})();
```

Then open the pictures. A code works once: wait for the next one (30 seconds) before a second run.

## Add a component from shadcn-vue

`npx shadcn-vue@latest add <name>` puts it in `resources/js/components/ui/`. Then read the diff before going on:

- The last time it also added a package called `cn` to `package.json`, changed the version of the icons, and imported `cn` from that package. Take those changes back, and import `cn` from `@/lib/utils`.
- These files are taken over as they are. The linter and the size test skip them.

## Update the packages

`composer update` and `npm update`, then `composer ci:check`, then walk through the app ("Look at a page without a screen"). In a commit of its own. A new major version of Laravel, Inertia or Tailwind is a task by itself: read its upgrade guide first.
