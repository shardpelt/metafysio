# What's next

Where the work stands. Read this first, and keep it true: it is what the next chat starts from. The whole plan is in [ROADMAP.md](ROADMAP.md).

## State

- **Branches:** work happens on `claude/confident-mccarthy-12eqju`; the owner merges it into `main`. GitHub still opens the work branch first.
- **Built:** the base. The site's home page in English, Dutch and Papiamento, the practice's login with a second factor, services as the first full slice, the texts of the site, a page for each specialty, the calendar of each practitioner with their hours, and booking from a service to moving or cancelling the appointment. Both sides get an email about it. Staff link who came to a patient, with a list and a page per patient. Whoever books can get a questionnaire for before the visit. The dossier has begun: episodes per patient, no notes yet. What exists exactly: [ARCHITECTURE.md](ARCHITECTURE.md).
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

In this order. Write a card with [the brief skill](../.claude/skills/brief/SKILL.md), then build it.

1. `erasure`, then `restore-again` ([ROADMAP.md](ROADMAP.md#m4-the-dossier)).
2. A review of everything around booking by a chat that didn't build it, before the gate of M2 ([ROADMAP.md](ROADMAP.md#m2-booking)).

## Recently done

The newest ten; older ones are in the git history.

- 2026-12-23: **A copy for the patient.** The whole dossier of one patient as one file that opens on any phone and prints.
- 2026-12-23: **The next patient.** Today opens on who is being treated or comes next, with the episode and a tap to the visit.
- 2026-12-23: **Episodes.** A course of treatment for one complaint, chosen from the practice's own list by region and a few letters. It has its visits, counted against what an insurer approved, and the next visit stays in it.
- 2026-12-23: **Questionnaires.** The practice makes them and chooses one per service. The booker gets it with the confirmation and fills it in once; staff read it with the appointment. Questions can offer answers and follow one up, also on the booking form.
- 2026-12-23: **Patients.** Staff link an appointment to a patient, new or existing, with likely ones suggested. A list with search, and a page per patient with every visit. It follows our advice for O3.
- 2026-12-23: **Sharing and finding.** A shared link shows the logo with the title and text of its page. Search engines get a site map, and the practice's address and hours as data.
- 2026-12-23: **The practice's own questions.** Per service, at most five, on the booking form. The answers are encrypted and stand on the page of the appointment.
- 2026-12-23: **Errors and updates.** The owner gets an email when something breaks, without anyone's data in it. GitHub proposes updates every month, and warns about unsafe packages every week.
- 2026-12-23: **The audit log.** Who opened a page about people and who changed something, for the main practitioner to read; never what was in it.
- 2026-12-23: **The lock.** Ten minutes without a touch, and the practice side asks for the password or passkey. What was typed stays; after logging out the back button shows nothing.
