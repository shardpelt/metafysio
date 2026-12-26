# What's next

Where the work stands. Read this first, and keep it true: it is what the next chat starts from. The whole plan is in [ROADMAP.md](ROADMAP.md).

## State

- **Branches:** `main` has everything, landed at the owner's request on 26 December 2026, but for `claude/review-erasing-8`, which holds `claude/review-erasing-6` and `claude/review-erasing-7` too: the reviews of A54 to A57, and the fixes of A54, A56 and A57. Don't merge it before A54 is decided: its recipe can lose a visit of someone who stays. New work starts from `main`, on a branch of its own, and the owner merges it.
- **Built:** the base. The site's home page in English, Dutch and Papiamento, the practice's login with a second factor, services as the first full slice, the texts of the site, a page for each specialty, the calendar of each practitioner with their hours, and booking from a service to moving or cancelling the appointment. Both sides get an email about it. Staff link who came to a patient, with a list and a page per patient. Whoever books can get a questionnaire for before the visit. The dossier has begun: episodes per patient, with a body to tap on for the complaint, a copy of it all for the patient, and erasing it. No notes yet. What exists exactly: [ARCHITECTURE.md](ARCHITECTURE.md).
- **Demo:** ready to put on a server ([recipes.md](recipes.md#put-the-demo-online)); not online yet.
- **Live:** nothing. There is no real data anywhere. Booking is built but stays closed on the live site until the gate of M2 is passed ([ROADMAP.md](ROADMAP.md#m2-booking)).

## Waiting on the owner

1. **Fix A54, or leave it?** Erasing by hand after a restore can erase a visit of someone who stays, when they were in the patients twice. The advice is to fix it, with one sentence in the recipe: [code-audit.md](code-audit.md#open).
2. **The next question:** who becomes a patient, and when (O3 in [QUESTIONS.md](QUESTIONS.md)). The other owner's questions follow, one at a time.
3. **Correct the Papiamento.** An AI wrote it and nobody who speaks it has read it yet, so it can't go live like this. Every line is in `lang/pap.json`, English on the left; the days and months are in `AppServiceProvider`.
4. **Rent the server of the demo** and run the command: [recipes.md](recipes.md#put-the-demo-online).
5. **Read [REQUIREMENTS.md](REQUIREMENTS.md) once.** It is all we know of the wish. The voice note itself was never available here, only notes made from it, so you are the one who can see what is missing.
6. **The practitioner's questions** that decide what goes live first: P4 (web address and name), P5 (services and prices), P7 (what may be promised), P16 (logo).

## Up next

In this order. Write a card with [the brief skill](../.claude/skills/brief/SKILL.md), then build it.

1. **A54, when the owner says yes** to fixing it: the row under "Open" in [code-audit.md](code-audit.md#open) says what goes wrong and what would fix it. Start from `claude/review-erasing-8`, or from `main` when that is merged. It is one sentence in the recipe to restore a backup. A small job. If the owner leaves it, write that in its row, and take the sentence about an empty patient who was removed out of the recipe: without it that patient stays behind, but nobody who stays loses anything.

After this, everything in the roadmap waits for an answer or for the practitioner, except `saved-details`, which needs a decision first.

## Recently done

The newest ten; older ones are in the git history.

- 2026-12-26: **A54 and A57, reviewed** by a chat that didn't make them. A57 is done: whoever removes or erases a patient just too late reads that it isn't there any more. Erasing by hand now finds the two that it missed, but it can also erase a visit of someone who stays and was in the patients twice, so A54 is open again. Nothing is fixed yet.
- 2026-12-26: **A54 and A57, fixed,** with the owner's yes: the recipe to erase by hand also finds a visit without a patient that was booked for a partner, and an empty patient who was removed; and whoever removes or erases a patient just too late reads that it isn't there any more. What became of them is in the line above.
- 2026-12-26: **A54 and A56, reviewed** by a chat that didn't make them. A56 is done: a second record stays gone after a restore. Erasing by hand can still miss a visit without a patient that someone booked for their partner, and an empty patient who was removed, so A54 was open again. A57 came out of the fix of A56: two people who remove the same patient at the same moment. Both were fixed after it.
- 2026-12-26: **A54 and A56, fixed,** with the owner's yes: an empty patient that was removed stays gone after a restore, and the recipe to erase by hand also finds a visit for a partner, a patient under an older name and a second record. What became of them is in the line above.
- 2026-12-26: **A54 and A55, reviewed** by a chat that didn't make them. A55 is done. The query finds what it was made for, but a visit that someone booked for their partner and a patient who had another name when the backup was made can still stay behind, so A54 was open again. A56 came out of it, and that one also went wrong with the list of erasures. Both were fixed after it.
- 2026-12-26: **A54 and A55, fixed,** with the owner's yes: after a restore, the query to erase by hand also finds a visit that a parent booked for a child, and the recipe says to look at Messages again. What became of them is in the line above.
- 2026-12-25: **A54, reviewed** by a chat that didn't make it. The query finds what it was made for, but not a visit that a parent booked under their own name and that was linked to that parent by mistake, so it was open again. A55 came out of it. Both were fixed after it.
- 2026-12-25: **A54, fixed again,** with the owner's yes: erasing by hand after a restore starts with a query that finds every visit that is not with its own patient. What became of it is in the line above.
- 2026-12-25: **A49, A53 and A54, reviewed** by a chat that didn't make them. A49 and A53 are done. The steps of A54 could leave a visit of an erased person behind. What became of it is in the line above.
- 2026-12-25: **A49, A53 and A54, fixed,** with the owner's yes: no new patient is made for a visit that was just erased, a restored database takes the whole list of erasures, and the recipe says how to erase by hand after a restore. A52 stays as it is. What became of them is in the line above.
