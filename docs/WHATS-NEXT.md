# What's next

Where the work stands. Read this first, and keep it true: it is what the next chat starts from. The whole plan is in [ROADMAP.md](ROADMAP.md).

## State

- **Branches:** `main` has everything, landed at the owner's request on 24 December 2026. New work starts from `main`, on a branch of its own, and the owner merges it. Only `claude/review-erasing-2` is not in it yet: the reviews of A32, A36 and A44 to A49, the last fix of A44, and the fixes of A45 to A50. It has all of `claude/review-erasing`, `claude/fix-erasing`, `claude/review-booking-3`, `claude/review-booking-4` and `claude/review-booking-5` too, so merging this one is enough. GitHub still opens the old work branch first, until point 6 below is done.
- **Built:** the base. The site's home page in English, Dutch and Papiamento, the practice's login with a second factor, services as the first full slice, the texts of the site, a page for each specialty, the calendar of each practitioner with their hours, and booking from a service to moving or cancelling the appointment. Both sides get an email about it. Staff link who came to a patient, with a list and a page per patient. Whoever books can get a questionnaire for before the visit. The dossier has begun: episodes per patient, with a body to tap on for the complaint, a copy of it all for the patient, and erasing it. No notes yet. What exists exactly: [ARCHITECTURE.md](ARCHITECTURE.md).
- **Demo:** ready to put on a server ([recipes.md](recipes.md#put-the-demo-online)); not online yet.
- **Live:** nothing. There is no real data anywhere. Booking is built but stays closed on the live site until the gate of M2 is passed ([ROADMAP.md](ROADMAP.md#m2-booking)).

## Waiting on the owner

1. **A51: what to do about a visit that was linked again after a backup?** Small, and there are no backups yet. The advice is one line in the steps for a restore: [code-audit.md](code-audit.md#open).
2. **The next question:** who becomes a patient, and when (O3 in [QUESTIONS.md](QUESTIONS.md)). The other owner's questions follow, one at a time.
3. **Correct the Papiamento.** An AI wrote it and nobody who speaks it has read it yet, so it can't go live like this. Every line is in `lang/pap.json`, English on the left; the days and months are in `AppServiceProvider`.
4. **Rent the server of the demo** and run the command: [recipes.md](recipes.md#put-the-demo-online).
5. **Read [REQUIREMENTS.md](REQUIREMENTS.md) once.** It is all we know of the wish. The voice note itself was never available here, only notes made from it, so you are the one who can see what is missing.
6. **Make `main` the default branch** on GitHub, under Settings, General.
7. **The practitioner's questions** that decide what goes live first: P4 (web address and name), P5 (services and prices), P7 (what may be promised), P16 (logo).

## Up next

In this order. Write a card with [the brief skill](../.claude/skills/brief/SKILL.md), then build it.

1. **Review A49 and A50,** the rows under "To review" in [code-audit.md](code-audit.md#to-review), in a chat that didn't make them, the way step 4 on that page says. Start from `claude/review-erasing-2`, or from `main` when that is merged. A49 is one line in `Appointment::save()`, and every change of a visit goes through it. A50 is in `CancelAppointment`, `AppointmentMail` and the page to erase a dossier. A small job.
2. **A51,** the row under "Open" there: ask the owner first.

After this, everything in the roadmap waits for an answer or for the practitioner, except `saved-details`, which needs a decision first.

## Recently done

The newest ten; older ones are in the git history.

- 2026-12-25: **A49 and A50, fixed,** with the owner's yes: whoever links a visit that was erased a moment before reads that it is gone, and a dossier can't be erased before the email about a cancelled visit has left. They wait for a review: [code-audit.md](code-audit.md#to-review).
- 2026-12-25: **A47 and A49, reviewed** by a chat that didn't make them. A47 is done. A49 still goes wrong when the erasing is first by a moment, and it gave A50 and A51. A49 and A50 were fixed after it.
- 2026-12-25: **A47 and A49, fixed,** with the owner's yes: a visit that a colleague books, links or moves while a dossier is erased is no longer lost. What became of them is in the line above.
- 2026-12-25: **A47 and A48, reviewed** by a chat that didn't make them. A48 is done. Of A47 the errors are gone, but a coming visit can be erased with the dossier, and it gave A49. Both were fixed after it.
- 2026-12-25: **A47 and A48, fixed:** erasing a dossier while someone opens an episode or links a visit, and a test that failed by chance. What became of them is in the line above.
- 2026-12-25: **A45, A46 and A47, reviewed** by a chat that didn't make them. A45 and A46 are done. A47 still gives an error in one case, opening an episode at that moment, and a small finding came out of it, A48. Both were fixed after it.
- 2026-12-25: **A45, A46 and A47, fixed:** a test that failed now and then, a test for the lock on the visit, and erasing a dossier while someone moves one of its visits. What became of them is in the line above.
- 2026-12-24: **A44, reviewed** by a chat that didn't make it: done. 768 rounds of real requests with three and eight people, never an error. It gave two small findings, A46 and A47.
- 2026-12-24: **A32, A36 and A44, reviewed** by a chat that didn't make them. A32 and A36 are done. A44 still gave an error in one rare case, with three of the staff at once, which was fixed after it.
- 2026-12-24: **The body chart.** For a new episode, tap a region on the body, type a few letters, tap the complaint. What the practice sees most comes first: [design/dossier.md](design/dossier.md#episodes).
