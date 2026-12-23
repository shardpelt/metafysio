# Code style

The rules for code, so that one person can keep the whole app in their head. Read them before a change; a review holds the change against them.

Behind each rule stands what guards it: **(test)** for a test, **(lint)** for Pint, PHPStan, the type check or the front end's lint, and **(review)** when nothing but a careful reader does. When a rule is broken again and again, write a test for it. Making the sentence longer doesn't help.

## 1. Where code goes

| What | Goes in | Never holds |
|---|---|---|
| An address | `routes/<surface>.php` | logic, except a redirect |
| Checking input | `app/Http/Requests/<Surface>/` | saving |
| Answering a request | `app/Http/Controllers/<Surface>/`: check, call, answer | a rule of the practice |
| Saving one model from checked input | the controller | |
| Anything more: two models, a transaction, an email, an audit line, a rule of the practice | an action: `app/Actions/<Area>/<VerbNoun>.php`, one public method `handle()` | the request, the session, a view |
| A table's casts, relations, and queries used twice (scopes) | `app/Models/<Area>/` | anything about the web |
| A fixed list of values | an enum: `app/Enums/<Area>/` | labels in a language |
| A list that the practice changes | a table with an edit screen | |
| A small tool without an area | `app/Support/` | |
| A public page | `resources/views/site/`, parts in `resources/views/components/site/` | a script |
| A page for staff | `resources/js/pages/practice/`, shared parts in `resources/js/components/` | a rule that the server doesn't check too |

What a surface and an area are, and which may use which, is in [ARCHITECTURE.md](ARCHITECTURE.md#surfaces). (test: `tests/Guards/ArchTest.php`)

## 2. The example to copy

**Services** go through every layer, and a new list that the practice edits looks the same:

- `database/migrations/2026_12_22_000000_create_services_table.php`
- `app/Models/Scheduling/Service.php`, `database/factories/Scheduling/ServiceFactory.php`, a few rows in `database/seeders/DatabaseSeeder.php`
- `app/Http/Requests/Practice/ServiceRequest.php`, `app/Http/Controllers/Practice/ServiceController.php`, a line in `routes/practice.php`
- `resources/js/pages/practice/services/Index.vue` and `Edit.vue`, the type in `resources/js/types/scheduling.ts`, a link in `resources/js/components/AppSidebar.vue`
- `resources/views/site/home.blade.php`, where visitors see it
- `tests/Feature/Practice/ServiceTest.php`, `tests/Feature/Site/HomeTest.php`

## 3. Size and shape

- The smallest change that does the whole job. No option, layer, table or column for later. (review)
- Look for what exists before writing: a component in `resources/js/components/ui/`, a scope, a helper of Laravel. A second copy of something is a bug. (review)
- A file has at most 400 lines. (test) When it would grow past that, split it along its sections in a commit of its own that changes nothing else.
- A new package, in PHP or JavaScript, is the owner's decision. (review)
- A shortcut with a known limit says so where it is taken: `shortcut: <the limit>, <when to do more>`. (review)

## 4. PHP

- Laravel's own way first, as its documentation of the installed version shows it. (review)
- A controller has only `index`, `show`, `create`, `store`, `edit`, `update`, `destroy` or `__invoke`. Something else is a new controller. (test)
- A controller uses `$request->validated()`, never `all()` or `input()`. (review)
- `env()` only in `config/`. (lint)
- A model names its columns in `@property` lines and its fillable ones in `#[Fillable]`. (lint for unknown ones)
- A rule that must never be broken is in the database too: a foreign key, a `unique`, a `check`, the no-overlap constraint. (review)
- Migrations: change them freely until the first real data is in; after that, only add new ones. (review)
- Time comes from `now()`, never from the database or `date()`. Store UTC, show Aruba: `App\Support\PracticeClock` turns one into the other and knows what day it is there. (review)
- Money is a decimal string; calculate in SQL or with `bcmath`, never as a float. (review)
- A list that is shown has one order, in the `listed` scope. (review)

## 5. Vue and TypeScript

- `<script setup lang="ts">`, props typed, no `any`. (lint)
- Addresses come from Wayfinder (`@/routes/…`), never typed out. (review)
- A form is Inertia's `<Form>`; its errors show under the field with `InputError`. (review)
- A link from the practice side to the public site is a plain `<a>`. Inertia can't open a page made by Blade. (review)
- What can be tapped is at least 44 pixels high. Most of this is used on a tablet, standing up. On a touch screen `resources/css/app.css` does that for fields and buttons; any other link needs `min-h-11`. (review)
- Colours come from the theme's names (`bg-card`, `text-muted-foreground`), not from values. (review)
- Nothing about a patient in `localStorage`, `sessionStorage` or a cookie. (review)

## 6. Public pages

The rules for what is on them are in [design/site.md](design/site.md#rules-for-every-public-page). In the code:

- No script, and nothing from another host. The one exception is data for search engines (`application/ld+json`), which no browser runs. (test)
- Every text in `__('…')`, with English as the key, or from the database. (test for a missing translation)
- What the practice wrote is printed with `{{ }}`. `{!! !!}` only for text that is escaped on the spot. (review)

## 7. People's data

The why is in [privacy-and-law.md](privacy-and-law.md). In the code:

- Personal data goes to a page field by field, not as a whole model. (review)
- Nothing personal in a log, an exception's message, an address, a queued job (give it the model, so only the id is stored) or an email's subject. (review; a test for the values of a failed query)
- Health answers and clinical text have an `encrypted` cast. (review)
- A model that says something about a person hides those fields and uses `App\Concerns\Audited`; never `update()` or `delete()` on a query of it. (test for the first two)
- A new address outside `/practice`, `/settings` and the site is added by hand to the list of open ones. (test)
- Tests, seeders and screenshots use made-up people. (review)

## 8. Tests

- Every page and every rule has a test in `tests/Feature/<Surface>/`. Its name is a sentence that says what is true: `test('a service without a price shows none', …)`. (review)
- A bug: first a test that fails because of it, then the fix. (review)
- Test what someone sees or what is stored, not how it was made. No mocks of our own classes. (review)
- A rule for the whole project becomes a guard in `tests/Guards/`. When you write one, break the rule once on purpose to see it fail. (review)
- Never change or remove a test only to make it pass. (review)

## 9. Words and comments

- The words of [CONTEXT.md](../CONTEXT.md), in code and on screen. A new one goes in there first. (review)
- Comments say why, not what. A class that isn't obvious starts with one or two sentences on what it is for. (review)
- Messages to people say what happened and what to do, in plain words. (review)

## 10. Docs with the change

Each fact has one home ([README.md](README.md)). In the same commit:

| The change | Also update |
|---|---|
| Something is built that was designed | [ARCHITECTURE.md](ARCHITECTURE.md): from designed to built. Its card is deleted |
| A row of the plan is done | Delete it from [ROADMAP.md](ROADMAP.md), add a line to "Recently done" in [WHATS-NEXT.md](WHATS-NEXT.md) |
| Steps that someone will repeat | [recipes.md](recipes.md) |
| A question is answered | [QUESTIONS.md](QUESTIONS.md) says where the answer goes |
| Something about people's data | [privacy-and-law.md](privacy-and-law.md) |
| A new document | A row in [README.md](README.md) (test) |

## 11. Before you say it's done

1. Does it do what was asked, in the words it was asked?
2. `composer ci:check` passes. Read the last lines, not only the exit code.
3. A page was looked at in a browser: as a phone if it is public, as a tablet if it is for staff.
4. No list was forgotten: route, sidebar, translations, seeder, types.
5. The docs of section 10 are updated.
6. The report says what was not checked.
