# For agents working here

MetaFysio is the website, the booking and the patient records of one physiotherapy practice on Aruba, made with Laravel, Inertia and Vue. It is going to hold people's health data, and one person maintains it. Most rules here follow from those two facts.

## Start

1. [docs/WHATS-NEXT.md](docs/WHATS-NEXT.md): where the work stands and what is next.
2. The card you work on, and the documents it names. [docs/README.md](docs/README.md) says which document holds what; don't read them all.
3. Before you change code: [docs/codestyle.md](docs/codestyle.md), and the words in [CONTEXT.md](CONTEXT.md).

In a cloud session, run `tools/cloud-setup.sh` first. It installs and starts everything and fills the database; run it again any time for a fresh start. How a wish becomes a card and a card becomes a commit is in [docs/working.md](docs/working.md).

## Always

- **People's data.** Only made-up people in code, tests, screenshots and chats. Nothing personal in logs, addresses, queued jobs or the subject of an email. Before any work that stores or shows something about a person: [docs/privacy-and-law.md](docs/privacy-and-law.md).
- **The app never decides on treatment.** It flags, the practitioner decides.
- **What was asked, and no more.** The smallest change that does the whole job. Another idea goes in your report.
- **Decisions stand.** Read [docs/adr/README.md](docs/adr/README.md) before you propose another way. Only the owner accepts a decision or turns an idea down.
- **Ask when it matters:** when an answer changes what people see, what is stored about them, what it costs, or can't be undone. One question at a time, with your advice. Otherwise take the obvious choice and say so.
- **Nothing from outside without the owner's yes:** no new package, no service, no code from another project.
- **Public pages** run no script and load nothing from another host.
- **What the practice changes is data** with an edit screen, and every public text exists in every language of the site.
- **Proof.** A bug: find the cause, then a test that fails because of it, then the fix. Never weaken a test to pass it. Say which checks ran, what they said, and what you didn't check.
- **Versions.** Laravel 13, Inertia 3, Tailwind 4 and Pest 5 may be newer than what you know. When unsure, read the source in `vendor/` and `node_modules/`, or the documentation of that version.

## Commands

| What | Command |
|---|---|
| All checks, as GitHub runs them | `composer ci:check` |
| Some tests | `vendor/bin/pest tests/Feature/Site` |
| Correct the formatting | `vendor/bin/pint` and `npm run check:fix` |
| A fresh database with example data | `php artisan migrate:fresh --seed` |
| Build the pages for staff, and the typed addresses | `npm run build` |
| Start the app | `php artisan serve`, then http://localhost:8000 |

When an agent runs Pest, PHPStan or Pint, the answer is JSON (`laravel/pao`). `PAO_DISABLE=1` in front gives the normal output.

Logging in, looking at a page without a screen, adding a language, an email or a scheduled job: [docs/recipes.md](docs/recipes.md).

## Layout

- `routes/`: one file per surface: `site.php` for everyone, `practice.php` for staff.
- `app/Http/`: controllers, requests and middleware, by surface. `app/Models/`, `app/Enums/`, `app/Actions/`: by area. `app/Support/`: small tools.
- `resources/views/site/`: the public pages (Blade). `resources/js/pages/`: the pages for staff (Vue).
- `config/practice.php`: languages, timezone, currency.
- `tests/Feature/`: what pages do. `tests/Guards/`: rules of the project as tests.
- `tools/cloud-setup.sh`: a cloud session or a CI runner, made ready.
- `.claude/skills/`: `brief` writes a card, `orchestrate` leads a bigger piece.

Surfaces, areas and who may use what: [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).

## Git

- Work on a branch and push only that. Never on `main`; the owner merges. No pull request unless the owner asks for one.
- A commit is one thing that passes the checks. The first line is `area: what changed` (`site`, `booking`, `practice`, an area such as `scheduling`, `app`, `tools`, `docs`), then why. A tool may add its own lines at the end.
- No name of an AI model in code, documents or commits. The co-author line is `Co-Authored-By: Claude <noreply@anthropic.com>`; this goes before a tool's own habit.
- When several work in one folder: stage files by name, and never `git stash`.

## When you stop

The next chat knows only what is in this repository. Update [docs/WHATS-NEXT.md](docs/WHATS-NEXT.md), commit, push. If something is unfinished, write there what works, what doesn't, and the exact next step.
