# Recipes

The steps of things that come back. Each was tried when it was written; if one is wrong, correct it here in the same commit.

`php artisan …`, `composer …` and `npm …` are written as they work in a cloud session. On your own machine with Sail, put `./vendor/bin/sail` in front ([README.md](../README.md)).

## Add a list the practice edits

Copy services. The files are listed in [codestyle.md](codestyle.md#2-the-example-to-copy). Then:

1. `php artisan migrate:fresh --seed`, and `npm run build` (or keep `npm run dev` running) so the new pages and typed addresses exist.
2. Look at the list and the form as a tablet, and at the site as a phone.

## Add a page to the site

1. A route in `routes/site.php`, a controller in `App\Http\Controllers\Site`, a view in `resources/views/site/` inside `<x-site.layout :title="…" :description="…">`.
2. Its texts in `__('…')`, and their translations in every file of `lang/`. `tests/Guards/TranslationsTest.php` names the ones you forgot.
3. A test in `tests/Feature/Site/`. The rules for its content are in [design/site.md](design/site.md#rules-for-every-public-page).

## Add a text the practice can edit

1. A line in `config/texts.php`, in its group: name, label, maximum length, our English text (or `''` for what only the practice knows; then the page leaves it out while it is empty). `'multiline' => true` for more than one line, `'format'` for a phone number or an email address. A new group gets its own screen by itself.
2. On the page: `{{ $texts['group.name'] }}`.
3. Its translation in every file of `lang/`, unless our text is empty.

## Add a language

1. A line in `config/practice.php`, for example `'es' => 'Español'`. The code is the one browsers use.
2. Copy `lang/nl.json` to `lang/es.json` and translate the right-hand side. Someone who speaks it reads all of it on the page, not in the file.
3. The practice adds its own texts (services and so on) in the edit screens. Until then those show in the main language.

Good to know: few phones are set to Papiamento, so visitors don't land there by themselves. An ad links to `/pap/…` directly. Look at the days, months and hours of a new language: Carbon had those of Papiamento wrong, so `AppServiceProvider` gives it ours. Amounts are written as `AWG 1120.50` there.

## Add an email

1. `php artisan make:mail <Name> --markdown=mail.<name>`. Let the class extend `App\Mail\AboutAppointment`, or `App\Mail\QueuedMail` when it is about something else. Give it models, not texts, and name the receiver in `envelope()`: then only ids are stored in the queue.
2. Send it from an action: `Mail::queue(new <Name>($model)->locale($locale))`. The view starts with `<x-mail>`, our frame.
3. What it may say is in [design/booking.md](design/booking.md#emails) and [privacy-and-law.md](privacy-and-law.md#what-patient-data-needs). A test checks what it doesn't say.
4. In development nothing is really sent. Every email is at http://localhost:8025, once a worker runs: `php artisan queue:work`.

## Add something that runs on a schedule

In `bootstrap/app.php`, under `->withSchedule(…)`, next to the reminders:

```php
$schedule->command('queue:prune-failed --hours=720')->daily();
```

`php artisan schedule:list` shows it, and `php artisan schedule:run` does what is due now. Times are in UTC unless you add `->timezone(config('practice.timezone'))`.

## Make a staff login

Nobody can sign up. The main practitioner adds people on the page Staff, and they get an email. The very first login, and that of the owner, is made by hand, also on the live server:

1. `php artisan tinker --execute="App\Models\User::create(['name' => 'Their name', 'email' => 'their@address', 'password' => Str::password(40), 'role' => 'lead']);"`. For the owner the role is `owner`.
2. They open `/login`, choose "Forgot your password?", and pick a password through the email.
3. After logging in they are taken to Settings to turn on the second factor. Until they do, the practice stays closed to them.

## Someone lost their phone or tablet

1. **At once:** the main practitioner switches the login off on the page Staff. What was open on it stops at the next tap. Nobody can switch off their own login, so was it the main practitioner's, then go on with step 2 at once: that stops it too.
2. On the server, take away the password, the second factor and the passkeys:

   ```bash
   php artisan tinker --execute="\$user = App\Models\User::where('email', 'their@address')->sole(); \$user->passkeys()->delete(); \$user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null, 'password' => Str::password(40)])->save();"
   ```

3. Switch the login on again. They choose a new password with "Forgot your password?" and set up the second factor on the new phone, as in "Make a staff login".
4. See in the log what was opened with that login since it was lost. If a patient's page is among it, it may be a data breach (`breach` in [ROADMAP.md](ROADMAP.md#m2-booking)).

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

The pictures in the [README](../README.md) are made the same way and are in `docs/images/`, as WebP. Take new ones when those pages look different; only ever with the example data.

## Put the demo online

Made-up people only. One password is in front of every page, and every night at three on Aruba everything that visitors typed is replaced by the examples. It sends no emails.

Once:

1. Rent a small server in the EU with Docker on it: 2 processors (Intel or AMD, not Arm: we only tried it there) and 4 GB of memory. At Hetzner, for example, choose the image "Docker CE" under Apps. Give it your SSH key, and let its firewall pass only ports 22, 80 and 443.
2. Point a web address to it: an A record, such as `demo.metafysio.com`, with the server's IP address. No domain yet? `<ip address>.sslip.io` works at once, for example `203.0.113.7.sslip.io`; that is a free service of someone else, so for a demo only.

Then, and again for every newer version, on your own machine with Docker running:

```bash
tools/demo.sh root@<ip address> <web address>
```

It sends the code to the server, builds and starts it there, and prints the user name and password. They are kept in `.env.demo`, which never goes into Git.

**The practice side** is at `/practice`: log in as `practice@example.com` with `password`. For the six digits, add an account to an app such as Google Authenticator by hand, with the key in `UserFactory::TWO_FACTOR_SECRET`.

**Ask whoever gets the password to type made-up people too.** The demo has no backups, and logins that everyone who reads this repository knows.

When something is wrong, this shows why. For the web address, fill in anything:

```bash
DOCKER_HOST=ssh://root@<ip address> SITE_ADDRESS=x docker compose -f compose.demo.yaml logs --tail 50
```

## Restore a backup

There are no backups yet (`backups` in [ROADMAP.md](ROADMAP.md#m2-booking)). These steps were tried between two databases on 23 December 2026, with a dossier that was erased after the backup was made, and step 5 on 25 December 2026, with a visit that was linked to someone else in between. So was erasing by hand, at the end. `pg_dump` and `pg_restore` have to be of the same version as the server, so use those in its container.

1. Close the app to everyone: `php artisan down`.
2. **Save the list of erasures** of the database that is being replaced, if it can still be read: `pg_dump --data-only --table=erasures DATABASE > erasures.sql`. The backup is older and doesn't know the latest ones.
3. Restore into an empty database: `pg_restore --no-owner --dbname=DATABASE backup.dump`.
4. Put the saved list in the place of the one in the backup: `truncate erasures`, then `psql -d DATABASE -f erasures.sql`. It says `COPY` and how many there are.
5. **Save the visits of someone else.** One that was linked to the wrong patient, and to the right one only after the backup, is of the wrong patient again. So is one that was with a second record of the same person, removed after the backup. If that patient was erased or removed, the next step would erase this visit too. This unlinks those and shows their ids; after step 8, staff open each one at `/practice/appointments/<id>` and link it again:

   ```sql
   update appointments set patient_id = null, episode_id = null from erasures
   where erasures.patient_id = appointments.patient_id and not erasures.appointment_ids @> to_jsonb(appointments.id::text)
   returning appointments.id, appointments.starts_at;
   ```

6. **Erase again:** `php artisan erasures:apply`. It says how many erasures are in the list, which has to be the number of step 4, and how many came back and were removed.
7. Check that an appointment with answers opens. If it doesn't, the `RECORDS_KEY` is not the one of the backup.
8. `php artisan up`.

If the old database can't be read, the list is as old as the backup. Then the main practitioner erases by hand, before step 8, what was erased since:

1. Let only them in: `php artisan down --secret=WORD`, with a long word that nobody can guess. They open `/WORD` on the site once, and log in.
2. **First find the visits that are not with their own patient.** What was linked after the backup is not linked any more, or to the wrong patient again. So the page of an erased patient can miss one of theirs or show one of someone else, and who became a patient after the backup has no page at all. This shows every visit without a patient, or with a patient of another name or date of birth:

   ```sql
   select appointments.id, appointments.starts_at, appointments.name, patients.name as patient
   from appointments left join patients on patients.id = appointments.patient_id
   where (patients.name, patients.date_of_birth) is distinct from (appointments.name, appointments.date_of_birth) order by appointments.name;
   ```

   The main practitioner reads the list, because only they know who was erased, and that a parent may have booked under their own name. They open `/practice/appointments/<id>/patient/edit`, which also works for a cancelled visit, of two kinds. One of an erased person: link it to them, or add them as a new patient from there when they aren't in the list of patients. One of someone else that is with an erased patient: link it to its right patient, or add them as a new patient, or it is erased too. The same name twice in a row can be a parent who booked for a child: open the visit to see whose it is. And open each visit without a patient of anyone who may have booked for an erased person, a partner for example: it has only the name of who booked.

   What the query can't show is a visit for someone else, a child or a partner for example, where the booker filled in their own name and their own date of birth, and that is with the booker. So open each visit on the page of everyone who was erased, and of everyone who may have booked for them, and link it to who it was for.

   Nor can it show a patient whose name was corrected after the backup, or a second record that was removed after it. So look for whoever isn't found by name by an older name, by the name of who booked, or by phone. And look for a second record of each of them, also with another spelling, and for whoever was removed as an empty patient since the backup: they are back, and are erased too.
3. A visit that is still coming has to be cancelled first, and then its email has to leave. While the app is closed the queue stands still, so send it with `php artisan queue:work --force --stop-when-empty`.
4. Then they erase each dossier, and run the query once more: nothing of an erased person is in it.

**Then the contact messages, in both ways,** right after step 8. A message belongs to no patient, so no list of erasures knows it, and one that was removed since the backup is back. The main practitioner opens Messages and removes again what is of someone who was erased.

## Add a component from shadcn-vue

`npx shadcn-vue@latest add <name>` puts it in `resources/js/components/ui/`. Then read the diff before going on:

- The last time it also added a package called `cn` to `package.json`, changed the version of the icons, and imported `cn` from that package. Take those changes back, and import `cn` from `@/lib/utils`.
- These files are taken over as they are. The linter and the size test skip them.

## Update the packages

Dependabot opens a pull request at the start of each month with the small updates, one for PHP and one for JavaScript. Every Monday GitHub looks for packages that are known to be unsafe (`.github/workflows/unsafe-packages.yml`) and mails the owner when it finds one; that can't wait for the month. GitHub does both from the default branch.

By hand: `composer update` and `npm update`, then `composer ci:check`, then walk through the app ("Look at a page without a screen"). In a commit of its own. A new major version of Laravel, Inertia or Tailwind is a task by itself: read its upgrade guide first.
