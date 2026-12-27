# Architecture

How the app is built. **Built** parts are in the code today. **Designed** parts are the plan that the next features follow; they are marked, and move over when they are built. Why the big choices were made is in [adr/](adr/README.md); how code is written is in [codestyle.md](codestyle.md).

## At a glance

One Laravel 13 app on PHP 8.5, with PostgreSQL 18 and Redis. Visitors get plain pages from Blade. Staff get an Inertia 3 app in Vue 3.5 and TypeScript, styled with Tailwind 4 and shadcn-vue components. No separate API, no second service.

```mermaid
flowchart LR
    visitor([Visitor, booker]) --> site["Site and Booking<br/>/{locale}/…<br/>Blade, no script"]
    staff([Staff]) --> practice["Practice<br/>/practice/…<br/>Inertia and Vue"]
    site --> public["Content · Scheduling"]
    practice --> public
    practice --> private["Patients · Intake · Dossier<br/>Records · Insurance"]
    public --> db[(PostgreSQL)]
    private --> db
    public -.->|queue in Redis| mail[Emails]
```

What is built is in the table below. Services, the list that the practice edits and the site shows, go through every layer: they are the example that new features copy ([codestyle.md](codestyle.md#2-the-example-to-copy)).

## Surfaces

A surface is a part of the app for one kind of person. Who is looking decides what a page may reach, so routes, controllers and pages are split by surface first.

| Surface | For | Address | Made with | Controllers | State |
|---|---|---|---|---|---|
| **Site** | everyone | `/{locale}/…` | Blade, `resources/views/site/` | `App\Http\Controllers\Site` | Built: home, specialties, and what search engines and shared links need |
| **Booking** | everyone | `/{locale}/book/…`, `/{locale}/appointments/…`, `/{locale}/contact`, `/{locale}/visits` | Blade, `resources/views/site/booking/` | `App\Http\Controllers\Booking` | Built: services, times, form, confirmation, move and cancel ([design/booking.md](design/booking.md)), the contact form ([design/site.md](design/site.md#pages)), and someone's own visits after a link by email ([design/booking.md](design/booking.md#your-visits)). Closed on the live site |
| **Practice** | staff | `/practice/…` | Inertia, `resources/js/pages/practice/` | `App\Http\Controllers\Practice` | Built: today, calendar, appointments, patients with their episodes, messages, opening hours and time off, services, questionnaires, complaints, specialties, texts, campaigns, staff, audit log |
| **Settings** | staff | `/settings/…` | Inertia, `resources/js/pages/settings/` | `App\Http\Controllers\Settings` | Built: own profile, password, second factor, passkeys |

Each surface has one route file, required from `routes/web.php`, which also gives the group its middleware and its name prefix (`site.`, `booking.`, `practice.`).

- **Site and Booking are two surfaces** although they look like one. The site keeps nothing about anyone: it has no session, leaves no cookie, and only answers `GET` (tests hold this). Booking takes personal data, and every form for visitors belongs to it. It opens later than the site, so without `BOOKING_OPEN` its pages don't exist (`App\Http\Middleware\BookingIsOpen`).
- **`/`** sends a visitor to the site in their own language. Every page of the site exists once per language, under `/{locale}`.

## Areas

An area is a subject. Models, enums and actions are grouped by area, because one subject shows up on several surfaces: a service is read by the site, by booking and by the practice.

| Area | Holds | State |
|---|---|---|
| **Content** | the practice's own texts, specialties | Built |
| **Scheduling** | services, opening hours, extra hours, time off, appointments, booking questions | Built: services, their questions, opening hours, extra hours, time off, free times, appointments made by visitors and by staff, the emails about them, the practice's calendar |
| **Contact** | messages from the contact form | Built |
| **Patients** | patients, with a guardian's name and phone | Built ([design/patients.md](design/patients.md)) |
| **Intake** | questionnaires, intakes, flags | Built ([design/questionnaires.md](design/questionnaires.md)), except the flags, which wait on P9 and L4 |
| **Dossier** | complaints, episodes, notes, revisions | Built: complaints, the body chart and episodes ([design/dossier.md](design/dossier.md)). Notes are designed, M4 |
| **Records** | audit log, export, erasure | Built |
| **Insurance** | AZV: approvals and claims | Not designed, M6 |

An area is a folder name: `App\Models\<Area>`, `App\Enums\<Area>`, `App\Actions\<Area>`, and the same in `database/factories`. The folder appears with its first class; there are no empty ones.

## Who may know about what

These lines are held by `tests/Guards/ArchTest.php`, also for areas that don't exist yet.

- The **Site** never uses Patients, Intake, Dossier or Records.
- **Booking** never uses Patients, Dossier or Records. It can store an answer, not look someone up ([adr/0004](adr/0004-a-booking-is-not-a-patient.md)).
- **Mail and notifications** never use Intake or Dossier.
- **Models and actions** never use anything of the web layer (`App\Http`), so a command or a queued job can use them too.

`tests/Guards/RoutesTest.php` adds that every address outside the site and booking needs a login, except a fixed list, that everything under `/practice` needs the second factor, and that every page there names a gate.

## One request, through the layers

Changing a service, as built:

1. `routes/practice.php` names the route. The group in `routes/web.php` asks for a login and `RequireSecondFactor`.
2. `App\Http\Requests\Practice\ServiceRequest` checks the input. A controller only sees `validated()`.
3. `App\Http\Controllers\Practice\ServiceController` saves the one model and answers with a redirect and a toast.
4. `App\Models\Scheduling\Service` knows its casts and its scopes (`published`, `listed`).
5. The page `resources/js/pages/practice/services/Edit.vue` posts with Inertia's `<Form>` and the typed route functions that Wayfinder generates.
6. `App\Http\Controllers\Site\HomeController` reads the same model for `resources/views/site/home.blade.php`.

When a request of a page for staff fails, `resources/js/lib/failureToast.ts` says so in a toast and the page stays, with what was typed in it. An address that is opened as a whole gets the error page of the site ([design/site.md](design/site.md#pages)).

When a step does more than save one model (two models, a transaction, an email, an audit line, a rule of the practice), it moves out of the controller into an **action**: `App\Actions\<Area>\<VerbNoun>` with one public method `handle()`. For example `App\Actions\Scheduling\SaveOpeningHours`.

## Texts and languages

- `config/practice.php` lists the site's languages. The first is the main one: every text must have it, and it is shown where a translation is missing.
- **Texts of the code** (labels, buttons) are English in `__('…')` and translated in `lang/<code>.json`. A test finds a text without a translation, and a translation without a text.
- **Texts of the practice** (a service's name) are `App\Support\TranslatedText`: one `jsonb` column with a text per language. Printed, it is the visitor's language. As an array it is all of them, which `TranslatedInput.vue` edits.
- **Loose texts of the site** (the headline, the address) have our own version in `config/texts.php`, and the practice's in the table `texts`. `App\Http\Middleware\ShareTexts` gives them to every public page as `$texts['group.name']`, and the opening hours as `$openingHours` ([design/site.md](design/site.md#texts-the-practice-edits)).
- `App\Http\Middleware\SetLocale` sets the language from the address. Numbers and links follow by themselves, in an email too.
- `App\Http\Middleware\KeepCampaign` adds the campaign code of an ad (`?c=…`) to our own links on a page, so it reaches the booking form without a cookie. A link in a page needs nothing for it.
- The practice side is in English until the practitioner says otherwise (question P17 in [QUESTIONS.md](QUESTIONS.md)).

## Time, money, ids

- **Time** is stored in UTC (`timestamptz`) and shown in the timezone of `config/practice.php`: Aruba, four hours behind UTC, without summer time. "Today" is today on Aruba. `App\Support\PracticeClock` turns one into the other. Opening hours are clock times on Aruba, so they are stored as clock times.
- **Money** is `decimal(8,2)` in Aruban florin (AWG), handled as text in PHP, never as a float.
- **Ids** in addresses are UUIDs, so an id says nothing about how many there are and can't be guessed. Staff logins keep the framework's number.

## Security, as built

- **Staff only.** Nobody can sign up. The main practitioner makes the logins on the page Staff; the very first one is made by hand ([recipes.md](recipes.md#make-a-staff-login)).
- **Roles** (`App\Enums\StaffRole`) open gates, and every route of the practice names one. The gates are in `AppServiceProvider`; the menu asks for the same ones as `auth.can`. `tests/Feature/AccessTest.php` holds who may use which address, and knocks on every one of them as every role and as nobody; a new address fails it until it is on the list. A login always has a role. Nobody changes their own role or switches themselves off, so there is always someone left who can.

  | Role | Today, calendar, appointments, patients, messages, hours | Services, specialties, texts, campaigns | Staff, audit log |
  |---|---|---|---|
  | Main practitioner (`lead`) | yes | yes | yes |
  | Practitioner | yes | | |
  | Owner of the app (`owner`) | | yes | |

  Everyone who treats sees each other's calendar and appointments. Hours and time off are your own; the main practitioner also changes those of the others (the gate `schedule`).

- **The password again** (`RequirePassword`), at most five minutes old, before anything that decides who gets in or that can't be undone: your own profile, password, second factor and passkeys, the logins of others, and erasing a dossier. A tablet that is unlocked and put down gives none of these away.
- **Nothing keeps someone logged in for longer.** There is no "remember me" cookie, because it would skip the second factor and the lock. A new password ends what is open on every other device.
- **Nobody can find out who has a login.** A wrong password, "Forgot your password?" and the page to choose a new one say the same for every address, and take the same time: half a second at least (`timebox_duration` in `config/auth.php`), which is longer than comparing a password takes, and the email goes through the queue. With a few requests at once on a busy server the time can still tell; the owner accepted that ([code-audit.md](code-audit.md#looked-at-and-not-a-bug)). The two pages for a forgotten password take five requests a minute each from one internet line (`GuardForgottenPassword`). The login page takes five a minute for one address, and twenty from one line. A code of the second factor can be guessed at most twenty times an hour.
- **One name.** The live site answers only to the host of `APP_URL`. With another one, the link in the email to choose a password would lead to that host.
- **A tablet left alone locks.** After ten minutes without a touch (`lock_minutes` in `config/practice.php`) the page is covered by `LockScreen.vue` until the password or passkey is given; what was typed is still there. `App\Http\Middleware\LockWhenLeftAlone` does the same on the server, on every route behind a login (test), and counts from the last request: while someone only types, the page says once a minute that they are there. Inertia encrypts what it keeps in the browser's history, and the key goes when the tablet locks and at the login page, so the back button shows nothing of before; `no-store` keeps the browser from saving pages itself. This needs HTTPS, or `localhost`.
- **Errors** go to the owner by email (`App\Support\ErrorNotice`, to `ERRORS_TO`): which kind, where in the code and on which page, never the message or the address, because those can hold something about a person. One an hour for each place. The rest is in the log on the server.
- **Audit log** (`audit_lines`): who, when and what, never the data itself. Lines are only added, and the main practitioner reads them on the page Log.
  - *Who changed something:* the trait `App\Concerns\Audited` writes a line for every change of a login or of a model that says something about a person, with the names of the fields. A new or removed passkey counts too. A test finds a model without it. An `update()` or `delete()` on a query skips the trait, so it isn't allowed on such a model.
  - *Who looked:* the middleware `LogLook` writes down the address of every page with people's data on it, and a test finds a page without it. So an address holds ids and dates, never a name: a search for a person is not a `GET` with the name in it.
  - Lines are kept for five years, our own choice until a lawyer says otherwise (question L8). Nothing is that old before 2032, so removing them isn't built.
- **Someone who leaves is switched off,** never removed, because their work points to them. The login isn't found any more, so what they had open stops at the next request, and a new password doesn't help.
- **Two factors.** A password plus a code from an authenticator app, or a passkey (Face ID on the tablet), which is two factors by itself. A login without the code set up gets no further than Settings, also when it has a passkey, because its password would still work alone.
- **Defaults are those of the live site,** so forgetting a setting is safe: booking closed, sessions encrypted and in Redis, no server-side rendering process, no public address for stored files.
- **The form for everyone** answers nothing about anyone else, also not in its headers, and has limits against robots ([design/booking.md](design/booking.md#cases-to-get-right)).
- **The browser helps.** `App\Http\Middleware\SecurityHeaders` tells it on every answer what our pages never do: run a script, load from another host, sit in someone else's frame, ask for the camera or the place. Only the layout for staff makes a nonce, and with it its own scripts may run. While Vite's development server runs, this policy is off.
- **Health data has a key of its own,** `RECORDS_KEY` ([adr/0006](adr/0006-notes-keep-every-version.md)). Every `encrypted` cast of a model uses it, so nobody can pick the wrong one, and `APP_KEY` can be replaced (with `APP_PREVIOUS_KEYS`) without touching a record. Without it the app works, but nothing encrypted can be saved. The second factor of staff stays with `APP_KEY`.
- **No values in errors.** The values of a failed query are masked in its message, and what PostgreSQL quotes itself, up to the whole row that it refused, is taken off in `App\Support\PostgresConnection` (a test holds both).
- **Nothing is lost silently in development:** strict models turn a dropped field or a query per row into an error.
- **Search engines stay out** until the app runs in production.

## Data model

Built tables: `users` (staff, with their role), `passkeys`, `password_reset_tokens`, `services` (with the questions of their booking form, as one list), `practitioner_service` (who does what), `specialties` (its `slug` never changes, because ads point to it), `texts` (only what the practice changed, by key), `opening_hours` (per practitioner; weekday 1 is Monday; saved as a whole week), `extra_hours` (per practitioner, for one date), `time_off` (without a practitioner it is for everyone), `appointments` (below), `patients` (made by staff only), `questionnaires` (the questions as one list), `intakes` (one for an appointment at most; encrypted, each answer with its question as it was read), `complaints` (the practice's list, by region; hidden, not removed), `episodes` (of one patient; diagnosis and referral are encrypted; visits are counted, not stored), `erasures` (only the ids of what was erased, or of an empty patient or an episode that was removed, when and by whom), `messages` (from the contact form; the text is encrypted, and staff removes one when it is answered), and the framework's `failed_jobs` and `job_batches`. Sessions, cache and queue are in Redis.

**Appointments** are the first table that says something about a person. Length and price are copied from the service at booking. PostgreSQL itself refuses two of one practitioner that overlap, unless one is cancelled ([design/booking.md](design/booking.md#two-people-one-time)). The model hides who it is about: a page gets those fields one by one, or not at all. Its patient is empty until staff link one ([design/patients.md](design/patients.md)), and PostgreSQL refuses an episode of anyone else.

Designed tables, with what is special about each. Common to all: a UUID, `timestamptz`, no soft deletes.

| Table | Comes in | Holds | Rules |
|---|---|---|---|
| `notes`, `note_revisions` | M4 | A note per visit; its text (encrypted), author and time per revision | Revisions are only added ([adr/0006](adr/0006-notes-keep-every-version.md)) |

- **Regions** of the body are a fixed list in code (an enum), because each one is a shape in the drawing. **Complaints** are data, because the practitioner changes them.
- **A practitioner is a row of `users`** whose role treats patients and who isn't switched off: the scope `User::treating()`. Whoever leaves stops being offered, and keeps their appointments until staff give them to someone else.

## Patient data, designed

The rules this answers are in [privacy-and-law.md](privacy-and-law.md); the order is in [ROADMAP.md](ROADMAP.md).

- **Encryption.** Answers, diagnoses and notes use Laravel's `encrypted` casts, and so the key of "Security, as built".
- **Reception,** if there ever is one (P13), is a role that opens the calendar and contact details, not the dossier. The dossier then gets a gate of its own.
- **Tablet.** A note is saved to the server while typing. Nothing about a patient is kept in the browser's storage. What can be tapped is at least 44 pixels high.
- **Late notes.** A note has the time of the visit next to the time of writing.
- **Queued jobs carry ids,** not texts, because the queue is stored and failed jobs are kept.

## Production, designed

Nothing is live yet. What it needs, whatever host is chosen (question O6 in [QUESTIONS.md](QUESTIONS.md)):

- One server in the EU, running the app, a queue worker, the scheduler, PostgreSQL and Redis from Docker images, with an encrypted disk. Only the web server is reachable from outside.
- What handles HTTPS in front of the app is a trusted proxy for the app. Otherwise it thinks everything is plain HTTP, and its links, cookies and HTTPS header are wrong. The app also has to see the visitor's own address, because the limits against robots count by it. Over IPv6 Docker's own proxy hides that address, and then all visitors share one limit. The files it serves itself get `nosniff` there. It compresses pages: the one with all free times is 460 KB of text and 9 KB compressed.
- Redis keeps its data on disk, because the queue and the sessions are in it.
- Encrypted backups every day, at a second company, gone within 60 days. A restore is tried before going live and then regularly, also as if the old database is gone.
- The list of erasures goes there too, right after each line that comes in it, also that of an empty patient or an episode that was removed. A backup doesn't know who was erased after it, and nobody can redo that from memory. It is made with the command in [recipes.md](recipes.md#restore-a-backup), each time as a new file, so that an empty list never takes the place of a full one.
- `php artisan down` closes the app for the queue worker and the scheduler too (`APP_MAINTENANCE_DRIVER=cache`), although each has a container of its own. Otherwise they send emails from a restored backup before everyone who was erased is out of it.
- Keys (`APP_KEY`, `RECORDS_KEY`, the backup key) in two places outside the server.
- A mail service with servers in the EU and a processing agreement, such as Postmark, Mailgun or Resend (check where each keeps its data). No tracking of opens or clicks. SPF, DKIM and DMARC set up for the domain.
- `ERRORS_TO` filled in, and access logs without what comes after the `?`. PostgreSQL keeps a log of its own, which quotes refused rows: `log_error_verbosity = terse`. PHP leaves the arguments of functions out of an error's trace: the image sets that.
- A check from outside on `/up`, and an alarm when a backup or the queue stops.
- Deploying is one command, or happens by itself after the checks pass on `main`.

## Tests and checks

- `tests/Feature`: what each page does, by surface. Against a real PostgreSQL, because constraints and `jsonb` matter here.
- `tests/Guards`: rules of the project as tests: who may know about what, open addresses, translations, file size, scripts on public pages, and that these documents are complete and their links work.
- `composer ci:check` runs everything: formatting and lint of the front end, types, Pint, PHPStan (level 7), all tests. GitHub runs it on every push.
- There are no tests in a browser yet. What only shows in a browser is looked at by hand ([recipes.md](recipes.md#look-at-a-page-without-a-screen)).

## Development environment

- **The demo:** `Dockerfile`, `compose.demo.yaml` and `tools/demo.*` ([recipes.md](recipes.md#put-the-demo-online)). The environment is called `demo`: only there the scheduler empties the database every night and fills it with the examples. The image has no development packages and is meant for the live site too; what that needs besides it is above.
- **On your own machine:** Laravel Sail, from `compose.yaml` ([README.md](../README.md)).
- **In a cloud session, and in CI:** `tools/cloud-setup.sh` installs PHP, starts PostgreSQL, Redis and Mailpit, and fills the database.
- `database/seeders/DatabaseSeeder.php` makes a login for each role and three services. It refuses to run in production.
