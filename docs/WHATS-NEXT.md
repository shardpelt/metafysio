# What's next

Where the work stands. Read this first, and keep it true: it is what the next chat starts from. The whole plan is in [ROADMAP.md](ROADMAP.md).

## State

- **Branches:** `main` has everything, landed at the owner's request on 26 December 2026, but for `claude/review-erasing-9`, which holds `claude/review-erasing-6` to `claude/review-erasing-8` too: the reviews of A54 to A57, and the fixes of A54, A56 and A57. The last fix of A54 still waits for a short review. New work starts from `main`, on a branch of its own, and the owner merges it; only A54 starts from `claude/review-erasing-9` until that is merged.
- **Built:** the base. The site's home page in English, Dutch and Papiamento, the practice's login with a second factor, services as the first full slice, the texts of the site, a page for each specialty, the calendar of each practitioner with their hours, and booking from a service to moving or cancelling the appointment. Both sides get an email about it. Staff link who came to a patient, with a list and a page per patient. Whoever books can get a questionnaire for before the visit. The dossier has begun: episodes per patient, with a body to tap on for the complaint, a copy of it all for the patient, and erasing it. No notes yet. What exists exactly: [ARCHITECTURE.md](ARCHITECTURE.md).
- **Demo:** ready to put on a server ([recipes.md](recipes.md#put-the-demo-online)); not online yet.
- **Live:** nothing. There is no real data anywhere. Booking is built but stays closed on the live site until the gate of M2 is passed ([ROADMAP.md](ROADMAP.md#m2-booking)).

## Waiting on the owner

1. **The next question:** who becomes a patient, and when (O3 in [QUESTIONS.md](QUESTIONS.md)). The other owner's questions follow, one at a time.
2. **Two steps in the recipe to restore a backup** (A58 and A59 in [code-audit.md](code-audit.md#open)): look at Staff before the app opens again, because whoever left can log in again, and remove the old database afterwards. Yes or no; not before there are backups.
3. **Correct the Papiamento.** An AI wrote it and nobody who speaks it has read it yet, so it can't go live like this. Every line is in `lang/pap.json`, English on the left; the days and months are in `AppServiceProvider`.
4. **Rent the server of the demo** and run the command: [recipes.md](recipes.md#put-the-demo-online).
5. **Read [REQUIREMENTS.md](REQUIREMENTS.md) once.** It is all we know of the wish. The voice note itself was never available here, only notes made from it, so you are the one who can see what is missing.
6. **The practitioner's questions** that decide what goes live first: P4 (web address and name), P5 (services and prices), P7 (what may be promised), P16 (logo).

## Up next

In this order. Write a card with [the brief skill](../.claude/skills/brief/SKILL.md), then build it.

1. **Review A54,** the short way that is written above its row in [code-audit.md](code-audit.md#to-review), in a chat that didn't make it. The fix is in 8fc61e2. Check only that an episode that was removed stays gone after a restore, and that nothing of anyone else goes with it. Then A54 is done: don't look for new histories. Start from `claude/review-erasing-9`, or from `main` when that is merged. It doesn't hold up anything else. A small job.

After this, everything in the roadmap waits for an answer or for the practitioner, except `saved-details`, which needs a decision first.

## Recently done

The newest ten; older ones are in the git history.

- 2026-12-27: **A54, the last gap fixed,** with the owner's yes: an episode that was removed stays gone after a restore. That a restore undoes corrections is an accepted limit now, and the recipe says so.
- 2026-12-27: **A54, reviewed** by a chat that didn't make it. Patients and visits go right now. But an episode that was opened in the wrong person's dossier, and removed from it after the backup, is back after a restore, with the diagnosis of who was erased. A58 and A59 came out of it. What became of A54 is in the line above.
- 2026-12-26: **A54, fixed as a whole,** at the owner's request: erasing by hand is out of the recipe to restore a backup. Patients and visits go again by the list of erasures only, also when the old database is gone, and `erasures:apply` says which visits staff link again. For that the list has to leave the server; that is part of `backups` now.
- 2026-12-26: **A54 and A57, reviewed** by a chat that didn't make them. A57 is done: whoever removes or erases a patient just too late reads that it isn't there any more. Erasing by hand now finds the two that it missed, but it can also erase a visit of someone who stays and was in the patients twice, so A54 was open again. What became of it is in the line above.
- 2026-12-26: **A54 and A57, fixed,** with the owner's yes: the recipe to erase by hand also finds a visit without a patient that was booked for a partner, and an empty patient who was removed; and whoever removes or erases a patient just too late reads that it isn't there any more. What became of them is in the line above.
- 2026-12-26: **A54 and A56, reviewed** by a chat that didn't make them. A56 is done: a second record stays gone after a restore. Erasing by hand can still miss a visit without a patient that someone booked for their partner, and an empty patient who was removed, so A54 was open again. A57 came out of the fix of A56: two people who remove the same patient at the same moment. Both were fixed after it.
- 2026-12-26: **A54 and A56, fixed,** with the owner's yes: an empty patient that was removed stays gone after a restore, and the recipe to erase by hand also finds a visit for a partner, a patient under an older name and a second record. What became of them is in the line above.
- 2026-12-26: **A54 and A55, reviewed** by a chat that didn't make them. A55 is done. The query finds what it was made for, but a visit that someone booked for their partner and a patient who had another name when the backup was made can still stay behind, so A54 was open again. A56 came out of it, and that one also went wrong with the list of erasures. Both were fixed after it.
- 2026-12-26: **A54 and A55, fixed,** with the owner's yes: after a restore, the query to erase by hand also finds a visit that a parent booked for a child, and the recipe says to look at Messages again. What became of them is in the line above.
- 2026-12-25: **A54, reviewed** by a chat that didn't make it. The query finds what it was made for, but not a visit that a parent booked under their own name and that was linked to that parent by mistake, so it was open again. A55 came out of it. Both were fixed after it.
