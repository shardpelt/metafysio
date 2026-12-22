# Roadmap

The whole plan, first things first. For today, read [WHATS-NEXT.md](WHATS-NEXT.md). What each part has to be able to do is in [REQUIREMENTS.md](REQUIREMENTS.md).

The order is a proposal until the owner says yes ([adr/0003](adr/0003-booking-first.md), question O1). The first cards of M1 and M2 are good either way.

## How to read it

- **Size:** S is one card. M is one or two. L is cut into cards first.
- **Tier:** who can build it: small, medium or large ([working.md](working.md#which-model)).
- **Ready:**
  - `ready`: there is a card in the design document; build it.
  - `brief`: someone writes a card first ([the brief skill](../.claude/skills/brief/SKILL.md)). The notes say what it has to decide.
  - `waits`: on an answer, by its number in [QUESTIONS.md](QUESTIONS.md).
- Ids don't change. A finished row is deleted, and its line goes to "Recently done" in WHATS-NEXT.
- **A gate** is a list that must be finished before real people's data comes in. It doesn't stop building, only going live.

## M1. The site

The mockup made real, in every language, with a page for each ad. Call and WhatsApp as buttons. It keeps nothing about anyone, so it can go live while booking is being built. Design and cards: [design/site.md](design/site.md).

| Id | What | Size | Tier | Ready | Notes |
|---|---|---|---|---|---|
| `texts` | The practice edits the texts of the site | M | medium | ready | |
| `home` | The whole home page, with the bar at the bottom of a phone | M | medium | ready | After `texts`. The words are stand-ins until P7 |
| `specialties` | A page for each specialty, for ads to link to | M | medium | ready | After `home` |
| `legal-pages` | Privacy, grievance procedure, rules for cancelling | S | medium | waits | L5, P6. Texts through `texts` |
| `sharing` | A picture and texts for when a link is shared; a site map; the data search engines use for a local business | S | medium | brief | Which picture; address and hours come from `texts`. The structured data is a `<script>` of plain data, so the test for scripts gets one exception |
| `error-pages` | Our own page when something isn't there or goes wrong, with a way back and the phone number | S | medium | brief | Ads outlive the pages they point to. In the visitor's language when the address has one. Also what staff see when a request fails, which Inertia now shows in a frame |
| `languages` | Papiamento, Spanish | S | small | waits | P3 |
| `logo` | The final logo, and the practice can replace it itself | S | medium | waits | P16. No SVG upload, because an SVG can carry a script |
| `hosting` | Server, deploying, web address, HTTPS, a check from outside | L | large | waits | O6, P4. What it needs: [ARCHITECTURE.md](ARCHITECTURE.md#production-designed) |

**Gate: before the site is live.** `hosting`, `error-pages`, the privacy page, and every promise on the site confirmed by the practitioner (P7).

## M2. Booking

A real appointment in under a minute, and a calendar for the practice. Design and cards: [design/booking.md](design/booking.md).

| Id | What | Size | Tier | Ready | Notes |
|---|---|---|---|---|---|
| `hours` | Opening hours and time off | M | medium | ready | |
| `records-key` | A key of its own for health data | S | medium | ready | Review by large |
| `appointments` | Appointments that can't overlap | S | medium | ready | After `records-key` |
| `slots` | Work out the free times | S | medium | ready | After `hours`, `appointments` |
| `booking-form` | From a service to an appointment, without an account | M | large | ready | After `slots` |
| `booking-mails` | Confirmation to both, calendar file, a link to move or cancel | M | medium | brief | The deadline (P6); what the signed page shows. Rules: [design/booking.md](design/booking.md#emails) |
| `calendar` | Day and week for the practice; by phone, next visit, move, cancel, attended, missed | L | large | brief | How a week looks on a tablet; draw it ourselves or use a package |
| `booking-questions` | The practice decides what the form asks, per service | M | medium | brief | Kinds of question; how many before the form gets too long (P8) |
| `campaigns` | How many appointments each ad brought | S | medium | brief | Where the code lives between two pages: in the address, not in a cookie |
| `reminders` | An email the day before | S | medium | brief | Worked out by the schedule, sent once |
| `messages` | The contact form, kept in the practice side | S | medium | brief | The email only says that there is a message. It is a form, so its route is one of Booking's |
| `clear-bookings` | Remove bookings that never led to a visit | S | medium | waits | L3 |

**Gate: before the first real booking.** An appointment is health data already ([privacy-and-law.md](privacy-and-law.md#when-is-it-health-data)).

| Id | What | Size | Tier | Ready | Notes |
|---|---|---|---|---|---|
| `audit-log` | Who looked at or changed what | M | large | brief | Design in [ARCHITECTURE.md](ARCHITECTURE.md#patient-data-designed). Decide how long lines are kept |
| `roles` | Practitioner, reception, owner; switch someone off | S | medium | brief | P13 |
| `lock` | A tablet left alone locks itself, and after logging out the back button shows nothing | S | medium | brief | After how many minutes. Inertia keeps the data of pages in the browser's history: turn on its encryption, clear it on logout, and send `no-store` |
| `backups` | Every day, encrypted, at a second company, gone within 60 days; a restore that was tried | M | large | waits | O6 |
| `mail-service` | A mail service in the EU, and the domain's records for it | S | medium | waits | O6, P4 |
| `error-reports` | Errors reach the owner without anyone's data in them | S | medium | brief | Which service, or only an email. PostgreSQL's `DETAIL` line is filtered |
| `updates` | A fixed moment to update packages; warnings about unsafe ones | S | small | brief | Dependabot is on for GitHub's own actions only |
| `agreement` | Processing agreement between the practice and the owner; record of processing | | | waits | L1 |
| `breach` | One page: what to do when data leaked, who calls whom, how fast | S | large | waits | L1 |
| `rehearsal` | The practitioner uses it for a week with made-up people; a security review by someone who didn't build it | S | large | brief | |

## M3. Clients

From loose appointments to patients, and knowing more before the first visit.

| Id | What | Size | Tier | Ready | Notes |
|---|---|---|---|---|---|
| `patients` | List, search, a page per patient with everything in one place | M | large | brief | Which details are needed at all; guardians |
| `link-booking` | Link an appointment to a new or existing patient at the first visit | S | medium | brief | How likely matches are suggested ([adr/0004](adr/0004-a-booking-is-not-a-patient.md)) |
| `questionnaires` | The practitioner makes questionnaires; the link goes with the confirmation | L | large | brief | P9. Follow-up questions; versions; what an unfinished one does |
| `flags` | "This answer gives that flag" | S | medium | waits | P9, L4 |
| `import` | Bring over what the practitioner has now | S | medium | waits | P18 |
| `receipts` | Receipts or invoices | | | waits | P14 |

## M4. The dossier

The tablet in the treatment room.

| Id | What | Size | Tier | Ready | Notes |
|---|---|---|---|---|---|
| `complaints` | The practice's list per region | S | medium | waits | P12 |
| `body-chart` | The outline of a body with regions to tap, and the list that filters | M | large | waits | P12. The drawing itself; usable with a keyboard and a screen reader too |
| `episodes` | One course of treatment for one complaint, with its history | M | large | brief | Left and right; the fields for AZV ([azv.md](azv.md)) |
| `notes` | Notes with revisions, saved while typing | M | large | waits | P10, P11 |
| `next-patient` | Today opens on the next patient | S | medium | brief | |

**Gate: before the first real note.**

| Id | What | Size | Tier | Ready | Notes |
|---|---|---|---|---|---|
| `export` | A patient's full dossier as a file | S | medium | brief | In a form a person can read |
| `erasure` | Remove a dossier, and keep it removed after a restore | M | large | brief | [adr/0006](adr/0006-notes-keep-every-version.md) |
| `restore-again` | Try a restore with erasures in it | S | large | brief | |
| `former-rules` | Check the dossier against the rules of the former employer | S | large | waits | P2, L2 |

## M5. Accounts for patients

Optional for patients, and for us: only if they ask for it.

| Id | What | Size | Tier | Ready | Notes |
|---|---|---|---|---|---|
| `accounts` | Log in through a link in an email | M | large | brief | How an account is tied to a patient without telling a stranger that there is one |
| `my-visits` | Past and coming visits, move one, book the same again | M | medium | brief | |

## M6. AZV

| Id | What | Size | Tier | Ready | Notes |
|---|---|---|---|---|---|
| `azv` | Approvals and claims | L | large | waits | A contract, and Z1 to Z4. What we know: [azv.md](azv.md) |
