---
status: accepted (owner, 2026-12-21)
---

# Our own app, on Laravel, Inertia, Vue, PostgreSQL and Redis

It began as "a website for a physio business", and for that a small site with a content system would do. Then the whole wish came: booking, questionnaires, a patient dossier on a tablet, and later the insurer's forms. That is an app, so it is built with what the owner works with every day: Laravel for logins, mail, queues and validation; Inertia and Vue for the tablet, where the body chart needs real interaction; PostgreSQL for patients, appointments and notes that refer to each other and grow for years; Redis for the queue of emails and reminders; Docker for development.

Considered:

- **Statamic**, a content system on Laravel. Good for a site that only shows something. Next to an app it is a second system, so the practice gets simple edit screens of our own.
- **WordPress, Squarespace, Webflow.** What small practices usually take. No place for a dossier of our own design.
- **Buying a practice system**, such as Jane (about $54 to $99 a month in December 2026) or Cliniko. Ready today, but not what the practitioner missed at a former workplace. The Dutch patient-record programs (Intramed, Incura, Fysiomanager) are made for the Netherlands, not for Aruba.
- **React, Next.js, Nuxt, Astro.** Nothing this app needs that Vue doesn't do, and the owner knows Vue.

What follows: we carry the care for security and the law ourselves ([privacy-and-law.md](../privacy-and-law.md)), and one person maintains it. So every feature has to earn its place.
