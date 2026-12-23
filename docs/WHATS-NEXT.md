# What's next

Where the work stands. Read this first, and keep it true: it is what the next chat starts from. The whole plan is in [ROADMAP.md](ROADMAP.md).

## State

- **Branch:** all work so far is on `claude/confident-mccarthy-12eqju`, which GitHub made the default branch because the repository was empty. There is no `main` yet.
- **Built:** the base. The site's home page in English, Dutch and Papiamento, the practice's login with a second factor, services as the first full slice, the texts of the site, a page for each specialty, the opening hours, and booking from a service to moving or cancelling the appointment. Both sides get an email about it. What exists exactly: [ARCHITECTURE.md](ARCHITECTURE.md).
- **Live:** nothing. There is no real data anywhere. Booking is built but stays closed on the live site until the gate of M2 is passed ([ROADMAP.md](ROADMAP.md#m2-booking)).

## Waiting on the owner

1. **The next question:** booking without an account (O2 in [QUESTIONS.md](QUESTIONS.md)). The other owner's questions follow, one at a time.
2. **Correct the Papiamento.** An AI wrote it and nobody who speaks it has read it yet, so it can't go live like this. Every line is in `lang/pap.json`, English on the left; the days and months are in `AppServiceProvider`.
3. **Read [REQUIREMENTS.md](REQUIREMENTS.md) once.** It is all we know of the wish. The voice note itself was never available here, only notes made from it, so you are the one who can see what is missing.
4. **Create `main`** from the work branch and make it the default.
5. **Rename the repository** to `metafysio`: the practice is called MetaFysio, and the repository misses its F. GitHub keeps the old address working. Then `composer.json` and [README.md](../README.md) get the new name.
6. **The practitioner's questions** that decide what goes live first: P4 (web address and name), P5 (services and prices), P7 (what may be promised), P16 (logo).

## Up next

None of these depends on the answers above. In this order:

1. `calendar` ([ROADMAP.md](ROADMAP.md)): write the card with [the brief skill](../.claude/skills/brief/SKILL.md), then build it. With this one, booking works for the practice too. Until then Today always says that there are no appointments.

## Recently done

The newest ten; older ones are in the git history.

- 2026-12-23: **Emails.** The booker and the practice get one about a booking, a move and a cancellation, with a file for the calendar. Today shows whom to call when one doesn't arrive.
- 2026-12-23: **Papiamento**, in the spelling of Aruba, on the site and in booking. A draft until the owner has read it.
- 2026-12-22: **Moving and cancelling.** Whoever booked does it through the link of the appointment, until 24 hours before the visit.
- 2026-12-22: **Error pages.** An old link or a mistake of ours shows a page in the visitor's language, with Book and the phone number. Staff keep what they typed when saving fails.
- 2026-12-22: **Booking.** A visitor chooses a service, a day and a time and fills in one form, without an account and without a script. Two people never get the same time. Focus and errors are now easy to see on every page.
- 2026-12-22: **Appointments and free times.** PostgreSQL itself refuses two that overlap; what is free follows from the opening hours, time off and appointments. On the way: an error no longer quotes the row that the database refused, which would have put a person in the log.
- 2026-12-22: **A key of its own for health data.** `RECORDS_KEY` in `.env`; an `.env` made before today needs one (`php artisan key:generate --show`).
- 2026-12-22: **Opening hours and time off.** One screen for the week and the days that nobody can book. The site shows the same hours.
- 2026-12-22: **Specialties.** A page for each thing the practice treats, with the price of a first visit and Book in the first view on a phone. Made for ads to link to; the practice writes them and copies the address.
- 2026-12-22: **The home page.** The mockup made real: steps, way of working, services and prices, contact, and Call and Book at the bottom of a phone. Book opens WhatsApp until there is booking.
