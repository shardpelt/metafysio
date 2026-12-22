---
status: proposed (2026-12-22)
---

# Notes keep every version, and a patient can still be erased

Two duties pull against each other. A medical note may never be silently changed, and a patient may have the whole dossier destroyed. So a note is a row that never changes, with revisions that are only ever added: writing, correcting and adding later all make a new revision with its author and time. And erasure is a separate act on a whole patient that really removes the rows, old revisions included, leaving only a line in a list with ids: this one was erased, then, by whom.

Backups would bring an erased patient back. They expire within 60 days, and after restoring one, the list of erasures is applied again before anyone logs in.

Clinical text and health answers are encrypted with a key of their own (`RECORDS_KEY`), apart from Laravel's `APP_KEY`, which is meant to be replaced now and then. Whoever loses that key loses the dossiers, so it is kept in two places outside the server.

Considered:

- **Overwriting notes, with the old text in the audit log.** Then the log holds health data, can't be erased, and is read by the wrong people.
- **Marking rows as deleted.** That hides a dossier and doesn't destroy it.
- **A key per patient, thrown away at erasure.** It would solve the backups neatly. For one practice it is more machinery than a list of ids that is applied again.

What follows: search can't look inside encrypted notes; it finds patients, complaints and dates.
