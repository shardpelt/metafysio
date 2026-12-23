# Audit of the code

What was found when all the code was read, and what became of it. A review looks at one change. An audit reads everything, a slice at a time, as if someone else wrote it. This is not the audit log of the app, which says who opened a record.

## How it goes

1. **Read** a slice completely. In this order: is it correct, is it safe, does it hold with many people at once, is what is risky tested, is it fast, and could it be less.
2. **Write down** each finding under "Open", before fixing anything. It needs a case: this happens, and then this goes wrong. Without a case it is taste, and that is no finding. A comment that starts with `shortcut:` and names its limit is a decision, no finding either.
3. **Fix** it: first a test that fails because of it, then the smallest change. The row moves to "To review".
4. **Review,** in a chat that didn't fix it. Write down what must be true before looking at the fix. Check that the test fails on the code from before the commit in the row. Try to get around the fix. Then the row moves to "Done", or back to "Open" with what is still wrong. After two rounds the owner decides.

Groups: **must** is wrong, unsafe or loses something. **Should** will go wrong one day, or is risky without a test. **Nice** is less code or a little faster.

## Slices

| | Slice | Holds | Last read |
|---|---|---|---|
| 1 | The front door | logging in, roles, middleware, settings, configuration, the demo, GitHub's checks | 23 December 2026 |
| 2 | Site and booking | what visitors see and send, their links, the emails, free times | |
| 3 | The practice | what staff read and change, patients, the dossier, the tables | |
| 4 | The pages for staff | `resources/js` | |
| 5 | Tests, guards and documents | `tests`, `docs`, `tools` | |

## Open

| Id | Group | What happens | Where |
|---|---|---|---|

## To review

| Id | Group | What happened | Fix, and the test that holds it | Commit |
|---|---|---|---|---|
| A1 | must | "Remember me" was offered nowhere, but adding `remember=on` to the login form still gave a cookie for 400 days. Whoever had the cookie got in without the second factor, and past the lock of a tablet | No such cookie and no column for it (`User`); `TakeoverTest` | |
| A2 | must | A new password left everything open on other devices, also what a thief had open | Laravel's `authenticateSessions` (`bootstrap/app.php`); `TakeoverTest` | |
| A3 | must | A request with another host name got pages and emails with links to that host. Asking for a new password for someone else sent them a real email whose link gave the attacker the token | The live site only answers to its own name (`trustHosts`); `TakeoverTest` | |
| A4 | must | A password counted for three hours, and for the profile, the logins of staff and erasing a dossier none was asked. With an unlocked tablet someone could change the email address and get the new password there, or erase a dossier | Asked again after five minutes, for all of these (`routes/settings.php`, `routes/practice.php`); `TakeoverTest` | |
| A5 | should | "Forgot your password?" said whether an address has a login | One answer for all (`FortifyServiceProvider`); `TakeoverTest` | |
| A6 | should | Someone who knew the password could try five codes a minute without end: an even chance of being in within about a month | Twenty an hour as well (`FortifyServiceProvider`); `TakeoverTest` | |
| A7 | should | A new login, another role, a new password or passkey left nothing in the log | `User` is `Audited`, and passkeys count (`AppServiceProvider`); `AuditTest` | |
| A8 | should | Who may use which address was tested here and there, not for all | `tests/Feature/AccessTest.php`: every address, every role, nobody, no second factor, locked | |
| A9 | nice | A list where the login form expects a text gave an error page, and an email to the owner | Read as empty (`FortifyServiceProvider`); `TakeoverTest` | |

## Done

Nothing yet.

## Looked at, and not a bug

So the next audit doesn't start over on these.

- A search for a patient leaves no line in the log: a decision ([design/patients.md](design/patients.md)). Opening one does.
- A list as `email` on `/reset-password` still gives an error page, inside Laravel Fortify. It shows nothing.
