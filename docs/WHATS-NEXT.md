# What's next

Where the work stands. Read this first, and keep it true: it is what the next chat starts from. The whole plan is in [ROADMAP.md](ROADMAP.md).

## State

- **Branches:** `main` has everything, landed at the owner's request on 23 December 2026. New work starts from `main`, on a branch of its own, and the owner merges it. Only `claude/review-booking-2` is not in it yet: the reviews of the audit and of booking, with the fixes that came out of them. It holds all of `claude/review-booking`, `claude/review-audit` and `claude/review-audit-2`, so until it is merged, new work starts from there. GitHub still opens the old work branch first, until point 6 below is done.
- **Built:** the base. The site's home page in English, Dutch and Papiamento, the practice's login with a second factor, services as the first full slice, the texts of the site, a page for each specialty, the calendar of each practitioner with their hours, and booking from a service to moving or cancelling the appointment. Both sides get an email about it. Staff link who came to a patient, with a list and a page per patient. Whoever books can get a questionnaire for before the visit. The dossier has begun: episodes per patient, a copy of it all for the patient, and erasing it. No notes yet. What exists exactly: [ARCHITECTURE.md](ARCHITECTURE.md).
- **Demo:** ready to put on a server ([recipes.md](recipes.md#put-the-demo-online)); not online yet.
- **Live:** nothing. There is no real data anywhere. Booking is built but stays closed on the live site until the gate of M2 is passed ([ROADMAP.md](ROADMAP.md#m2-booking)).

## Waiting on the owner

1. **How A32 and A36 go on.** Two fixes of booking aren't right yet: an error page when several people want one time at the same moment, and a second tap on Cancel. The cases and the advice: [code-audit.md](code-audit.md#open).
2. **The next question:** who becomes a patient, and when (O3 in [QUESTIONS.md](QUESTIONS.md)). The other owner's questions follow, one at a time.
3. **Correct the Papiamento.** An AI wrote it and nobody who speaks it has read it yet, so it can't go live like this. Every line is in `lang/pap.json`, English on the left; the days and months are in `AppServiceProvider`.
4. **Rent the server of the demo** and run the command: [recipes.md](recipes.md#put-the-demo-online).
5. **Read [REQUIREMENTS.md](REQUIREMENTS.md) once.** It is all we know of the wish. The voice note itself was never available here, only notes made from it, so you are the one who can see what is missing.
6. **Make `main` the default branch** on GitHub, under Settings, General.
7. **The practitioner's questions** that decide what goes live first: P4 (web address and name), P5 (services and prices), P7 (what may be promised), P16 (logo).

## Up next

In this order. Write a card with [the brief skill](../.claude/skills/brief/SKILL.md), then build it.

1. **Fix A32 and A36,** when the owner has said how (point 1 above): the two rows under "Open" in [code-audit.md](code-audit.md#open). Start from `claude/review-booking-2`. First a test that fails because of it: for A32 one where PostgreSQL stops someone three times, or two real connections. A36 only shows in a browser. Correct "Two people, one time" in [design/booking.md](design/booking.md#two-people-one-time) with it, and move the rows to "To review".
2. **Review those two,** in a chat that didn't make them, the way step 4 on that page says. For A32 with three and with eight people at once, booking and moving, because two people hardly ever show it. It has to be done before the gate of M2 ([ROADMAP.md](ROADMAP.md#m2-booking)).

After this, everything in the roadmap waits for an answer or for the practitioner, except `saved-details`, which needs a decision first.

## Recently done

The newest ten; older ones are in the git history.

- 2026-12-24: **The fixes of booking, reviewed** by a chat that didn't make them. Of 13, 11 are done. A32 and A36 aren't right yet: [code-audit.md](code-audit.md#open).
- 2026-12-23: **What the review of booking found, fixed.** No visit under 18 without a guardian after moving it, two people at the very same moment, five emails an hour for one inbox, staff who change what the booker just moved, a limit on the login page: [code-audit.md](code-audit.md#done).
- 2026-12-23: **Everything around booking, reviewed** by a chat that didn't build it: twelve findings, two of them "must".
- 2026-12-23: **The second round of the audit, reviewed** by another chat. Three of the five are done. The other two, A5 and A31, were fixed again after it: [code-audit.md](code-audit.md#done).
- 2026-12-23: **The fixes of the audit, reviewed** by a chat that didn't make them. Of 29, 26 are done. Three weren't right yet and two were new; those five were fixed after it.
- 2026-12-23: **An audit of all the code,** in slices. 29 findings, all fixed, most with a test: [code-audit.md](code-audit.md). About 300 rules were broken on purpose to see whether a test notices.
- 2026-12-23: **Every way in, tried.** Every address by every role, by nobody, without the second factor and on a locked tablet; and what an attacker would try on the login, the lock, the links and the forms. Settings, logins and erasing a dossier now ask for the password again after five minutes.
- 2026-12-23: **Your visits.** Whoever booked before asks for a link by email and sees all their visits: move, cancel, book again. No password.
- 2026-12-23: **Erasing a dossier,** at the patient's request, by the main practitioner. It stays erased after a backup is restored; that was tried with a real dump.
- 2026-12-23: **A copy for the patient.** The whole dossier of one patient as one file that opens on any phone and prints.
