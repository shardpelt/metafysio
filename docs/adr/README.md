# Decisions

The choices that are hard to undo, would surprise someone who reads the code, and had a real alternative. One file each, a paragraph or two. Smaller choices don't get one: the code, [codestyle.md](../codestyle.md) or [ARCHITECTURE.md](../ARCHITECTURE.md) says them.

**Accepted** means the owner decided it. **Proposed** means we build it this way because something had to be chosen, and the owner hasn't said yes yet; the question is in [QUESTIONS.md](../QUESTIONS.md). Only the owner turns proposed into accepted, or adds a line to "Turned down". Read the ones your work touches before proposing something else.

| | Decision | Status |
|---|---|---|
| [0001](0001-our-own-app-on-laravel.md) | Our own app, on Laravel, Inertia, Vue, PostgreSQL and Redis | Accepted, 2026-12-21 |
| [0002](0002-public-pages-without-javascript.md) | Public pages and the booking form are Blade, without JavaScript | Proposed (that public pages are rendered on the server is accepted) |
| [0003](0003-booking-first.md) | The site is built around booking, and released in steps | Accepted, 2026-12-23 |
| [0004](0004-a-booking-is-not-a-patient.md) | A booking is not a patient | Proposed |
| [0005](0005-no-ad-trackers.md) | No ad trackers; we count ourselves | Proposed |
| [0006](0006-notes-keep-every-version.md) | Notes keep every version, and a patient can still be erased | Proposed |
| [0007](0007-one-practice.md) | One practice | Proposed |

A new one takes the next number: a title that is the decision, then why, what else was considered, and what follows from it. When a decision changes, write a new one and say in the old one which replaces it.

## Turned down

Don't propose these again. Format: `- date: idea. Why. (who)`

- 2026-12-21: Statamic, or another ready-made content system. With the app next to it there would be two systems to run; the practice gets simple edit screens of our own. (owner, [0001](0001-our-own-app-on-laravel.md))

## Lessons

What we learned the hard way, when no test could have warned us. If one could, write the test instead ([codestyle.md](../codestyle.md#8-tests)). Format: `- date: what happened. Lesson: the rule.`

- 2026-12-22: the checks on GitHub had failed twice while a session called them green. It had looked at the newest run, which was GitHub's own update run. Lesson: look at the run named `tests`, for the commit you pushed (`gh api 'repos/<owner>/<name>/actions/workflows/tests.yml/runs?per_page=1'`).
