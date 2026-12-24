# What's next

Where the work stands. Read this first, and keep it true: it is what the next chat starts from. The whole plan is in [ROADMAP.md](ROADMAP.md).

## State

- **Branches:** `main` has everything, landed at the owner's request on 24 December 2026. New work starts from `main`, on a branch of its own, and the owner merges it. Only `claude/festive-hawking-te3j44` is not in it yet: the body chart, and the fix of A44. Until it is merged, new work starts from there. GitHub still opens the old work branch first, until point 5 below is done.
- **Built:** the base. The site's home page in English, Dutch and Papiamento, the practice's login with a second factor, services as the first full slice, the texts of the site, a page for each specialty, the calendar of each practitioner with their hours, and booking from a service to moving or cancelling the appointment. Both sides get an email about it. Staff link who came to a patient, with a list and a page per patient. Whoever books can get a questionnaire for before the visit. The dossier has begun: episodes per patient, with a body to tap on for the complaint, a copy of it all for the patient, and erasing it. No notes yet. What exists exactly: [ARCHITECTURE.md](ARCHITECTURE.md).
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

1. **Review A32, A36 and A44,** the three rows under "To review" in [code-audit.md](code-audit.md#to-review), in a chat that didn't make them, the way step 4 on that page says. Start from `claude/festive-hawking-te3j44`. For A32 and A44 with three and with eight people at once, with real requests too: booking, moving, staff who move a visit to a colleague, and "Attended" while a colleague moves another visit there. A36 only shows in a browser. It has to be done before the gate of M2 ([ROADMAP.md](ROADMAP.md#m2-booking)).

After this, everything in the roadmap waits for an answer or for the practitioner, except `saved-details`, which needs a decision first.

## Recently done

The newest ten; older ones are in the git history.

- 2026-12-24: **The body chart.** For a new episode, tap a region on the body, type a few letters, tap the complaint. What the practice sees most comes first: [design/dossier.md](design/dossier.md#episodes).
- 2026-12-24: **A44, fixed:** every change of an appointment waits in the same row. It waits for a review: [code-audit.md](code-audit.md#to-review).
- 2026-12-24: **A32 and A36, fixed again.** Whoever books or moves at the same moment waits in a row, and the question to cancel closes when the answer is back. Both wait for a review: [code-audit.md](code-audit.md#to-review).
- 2026-12-24: **The fixes of booking, reviewed** by a chat that didn't make them. Of 13, 11 are done. A32 and A36 weren't right yet.
- 2026-12-23: **What the review of booking found, fixed.** No visit under 18 without a guardian after moving it, two people at the very same moment, five emails an hour for one inbox, staff who change what the booker just moved, a limit on the login page: [code-audit.md](code-audit.md#done).
- 2026-12-23: **Everything around booking, reviewed** by a chat that didn't build it: twelve findings, two of them "must".
- 2026-12-23: **The second round of the audit, reviewed** by another chat. Three of the five are done. The other two, A5 and A31, were fixed again after it: [code-audit.md](code-audit.md#done).
- 2026-12-23: **The fixes of the audit, reviewed** by a chat that didn't make them. Of 29, 26 are done. Three weren't right yet and two were new; those five were fixed after it.
- 2026-12-23: **An audit of all the code,** in slices. 29 findings, all fixed, most with a test: [code-audit.md](code-audit.md). About 300 rules were broken on purpose to see whether a test notices.
- 2026-12-23: **Every way in, tried.** Every address by every role, by nobody, without the second factor and on a locked tablet; and what an attacker would try on the login, the lock, the links and the forms. Settings, logins and erasing a dossier now ask for the password again after five minutes.
