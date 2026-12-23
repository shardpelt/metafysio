# What's next

Where the work stands. Read this first, and keep it true: it is what the next chat starts from. The whole plan is in [ROADMAP.md](ROADMAP.md).

## State

- **Branches:** work happens on `claude/confident-mccarthy-12eqju`; the owner merges it into `main`. GitHub still opens the work branch first.
- **Built:** the base. The site's home page in English, Dutch and Papiamento, the practice's login with a second factor, services as the first full slice, the texts of the site, a page for each specialty, the opening hours, the practice's calendar, and booking from a service to moving or cancelling the appointment. Both sides get an email about it. What exists exactly: [ARCHITECTURE.md](ARCHITECTURE.md).
- **Demo:** ready to put on a server ([recipes.md](recipes.md#put-the-demo-online)); not online yet.
- **Live:** nothing. There is no real data anywhere. Booking is built but stays closed on the live site until the gate of M2 is passed ([ROADMAP.md](ROADMAP.md#m2-booking)).

## Waiting on the owner

1. **The next question:** who becomes a patient, and when (O3 in [QUESTIONS.md](QUESTIONS.md)). The other owner's questions follow, one at a time.
2. **Correct the Papiamento.** An AI wrote it and nobody who speaks it has read it yet, so it can't go live like this. Every line is in `lang/pap.json`, English on the left; the days and months are in `AppServiceProvider`.
3. **Rent the server of the demo** and run the command: [recipes.md](recipes.md#put-the-demo-online).
4. **Read [REQUIREMENTS.md](REQUIREMENTS.md) once.** It is all we know of the wish. The voice note itself was never available here, only notes made from it, so you are the one who can see what is missing.
5. **Make `main` the default branch** on GitHub, under Settings, General.
6. **The practitioner's questions** that decide what goes live first: P4 (web address and name), P5 (services and prices), P7 (what may be promised), P16 (logo).

## Up next

None of these depends on the answers above. In this order; the last two are in the gate of M2 in [ROADMAP.md](ROADMAP.md#m2-booking). Write a card with [the brief skill](../.claude/skills/brief/SKILL.md), then build it.

1. A review of everything around booking by a chat that didn't build it.
2. `lock`: a tablet left alone locks itself.
3. `audit-log`: who looked at or changed what.

## Recently done

The newest ten; older ones are in the git history.

- 2026-12-23: **The logo** of the practice, as it is now, on the site, the practice side and the icons.
- 2026-12-23: **More than one practitioner.** Each has their own hours, time off, calendar and services. A booker can choose one, or leave it at "Doesn't matter".
- 2026-12-23: **Roles and staff.** The main practitioner adds people, says what they may open, and switches off who leaves. Only he and the owner change the site; the owner sees nothing about patients.
- 2026-12-23: **A demo to show around.** One command puts it on a small server, with made-up people and a password in front; every night it starts afresh.
- 2026-12-23: **Messages.** A contact form, kept on the practice side; the email says only that there is one. Closed as long as booking is.
- 2026-12-23: **Campaigns.** The link in an ad can carry a code, and the practice sees how many appointments each code brought. No cookie, nobody followed.
- 2026-12-23: **Reminders.** An email the day before the visit, while there is still time to move or cancel it.
- 2026-12-23: **Time off** shows which appointments are in the way, to move or cancel them.
- 2026-12-23: **Appointments by phone.** Staff make one at any time, and the next visit of someone with everything filled in.
- 2026-12-23: **The calendar.** A day and a week for the practice, a list of who comes today, and an appointment's page to move it, cancel it or say whether someone came.
- 2026-12-23: **Emails.** The booker and the practice get one about a booking, a move and a cancellation, with a file for the calendar. Today shows whom to call when one doesn't arrive.
