# What's next

Where the work stands. Read this first, and keep it true: it is what the next chat starts from. The whole plan is in [ROADMAP.md](ROADMAP.md).

## State

- **Branches:** `main` has everything, landed at the owner's request on 24 December 2026. New work starts from `main`, on a branch of its own, and the owner merges it. Only `claude/review-erasing-5` is not in it yet: the reviews of A32, A36, A44 to A51, A53 and A54, the last fix of A44, and the fixes of A45 to A51, A53 and A54. A54 and A55 are open. It has all of `claude/review-erasing-4`, `claude/review-erasing-3`, `claude/review-erasing-2`, `claude/review-erasing`, `claude/fix-erasing`, `claude/review-booking-3`, `claude/review-booking-4` and `claude/review-booking-5` too, so merging this one is enough. GitHub still opens the old work branch first, until point 5 below is done.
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

1. **A54 and A55, when the owner has chosen:** the rows under "Open" in [code-audit.md](code-audit.md#open). After a restore, a visit or a message of an erased person can stay behind. The advice is one line more in a query and two sentences in the recipe to restore a backup, and no code. Start from `claude/review-erasing-5`, or from `main` when that is merged. Try it between two databases. A small job. What the owner leaves goes to "Looked at, and not a bug".

After this, everything in the roadmap waits for an answer or for the practitioner, except `saved-details`, which needs a decision first.

## Recently done

The newest ten; older ones are in the git history.

- 2026-12-25: **A54, reviewed** by a chat that didn't make it. The query finds what it was made for, but not a visit that a parent booked under their own name and that was linked to that parent by mistake, so it is open again. A55 came out of it: [code-audit.md](code-audit.md#open).
- 2026-12-25: **A54, fixed again,** with the owner's yes: erasing by hand after a restore starts with a query that finds every visit that is not with its own patient. What became of it is in the line above.
- 2026-12-25: **A49, A53 and A54, reviewed** by a chat that didn't make them. A49 and A53 are done. The steps of A54 could leave a visit of an erased person behind. What became of it is in the line above.
- 2026-12-25: **A49, A53 and A54, fixed,** with the owner's yes: no new patient is made for a visit that was just erased, a restored database takes the whole list of erasures, and the recipe says how to erase by hand after a restore. A52 stays as it is. What became of them is in the line above.
- 2026-12-25: **A49, A50 and A51, reviewed** by a chat that didn't make them. A50 and A51 are done. A49 still goes wrong in one gap, with a new patient, and A52 to A54 came out of it. What became of them is in the line above.
- 2026-12-25: **A49, A50 and A51, fixed,** with the owner's yes: whoever links a visit that was erased a moment before reads that it is gone, a dossier can't be erased before the email about a cancelled visit has left, and the steps for a restore keep a visit that was linked to someone else since the backup. What became of them is in the line above.
- 2026-12-25: **A47 and A49, reviewed** by a chat that didn't make them. A47 is done. A49 still goes wrong when the erasing is first by a moment, and it gave A50 and A51. All three were fixed after it.
- 2026-12-25: **A47 and A49, fixed,** with the owner's yes: a visit that a colleague books, links or moves while a dossier is erased is no longer lost. What became of them is in the line above.
- 2026-12-25: **A47 and A48, reviewed** by a chat that didn't make them. A48 is done. Of A47 the errors are gone, but a coming visit can be erased with the dossier, and it gave A49. Both were fixed after it.
- 2026-12-25: **A47 and A48, fixed:** erasing a dossier while someone opens an episode or links a visit, and a test that failed by chance. What became of them is in the line above.
