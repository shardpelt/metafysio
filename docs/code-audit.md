# Audit of the code

What was found when all the code was read, and what became of it. A review looks at one change. An audit reads everything, a slice at a time, as if someone else wrote it. This is not the audit log of the app, which says who opened a record.

## How it goes

1. **Read** a slice completely. In this order: is it correct, is it safe, does it hold with many people at once, is what is risky tested, is it fast, and could it be less. To know whether it is tested, break a rule on purpose in a copy of the project with a database of its own, and see whether a test notices.
2. **Write down** each finding under "Open", before fixing anything. It needs a case: this happens, and then this goes wrong. Without a case it is taste, and that is no finding. A comment that starts with `shortcut:` and names its limit is a decision, no finding either.
3. **Fix** it: first a test that fails because of it, then the smallest change. The row moves to "To review".
4. **Review,** in a chat that didn't fix it. Write down what must be true before looking at the fix. Check that the test fails on the code from before the commit in the row. Try to get around the fix. Then the row moves to "Done", or back to "Open" with what is still wrong. After two rounds the owner decides.

Groups: **must** is wrong, unsafe or loses something. **Should** will go wrong one day, or is risky without a test. **Nice** is less code or a little faster.

## Slices

| | Slice | Holds | Last read |
|---|---|---|---|
| 1 | The front door | logging in, roles, middleware, settings, configuration, the demo, GitHub's checks | 23 December 2026 |
| 2 | Site and booking | what visitors see and send, their links, the emails, free times | 23 December 2026 |
| 3 | The practice | what staff read and change, patients, the dossier, the tables | 23 December 2026 |
| 4 | The pages for staff | `resources/js` | 23 December 2026 |
| 5 | Tests, guards and documents | `tests`, `docs`, `tools` | 23 December 2026 |

## Open

Nothing.

## To review

The second round for A5, A13 and A25. If one of those still isn't right, the owner decides.

| Id | Group | What happened | Fix, and the test that holds it | Commit |
|---|---|---|---|---|
| A5 | should | "Forgot your password?" gave one answer since b879d6e, but there were other ways to find out who has a login. **In words:** `/reset-password` with any token had another message for an address without one. **In time:** comparing a password takes about 250 milliseconds, and Laravel only hides the first 200, so a wrong login and `/reset-password` took 260 for an address with a login and 203 for another. "Forgot your password?" sent the email while the visitor waited, with the same result | One message (`FortifyServiceProvider`); every such answer takes half a second (`timebox_duration` in `config/auth.php`), measured on all three; the email goes through the queue, encrypted (`App\Mail\PasswordLink`). `PasswordResetTest` | d6089aa |
| A13 | should | Since 03d972b one half of an IPv6 address counted as a line, but providers give a line 256 of those (a /56) or 65,536 (a /48). Someone at home with a /56 could still send 7,680 forms an hour, and try 1,280 passwords a minute for one login | The first 48 bits count (`App\Support\InternetLine`). The price: where a provider gives less than a /48, some lines share the 30 forms an hour, as over IPv4; `MessageTest`, `TakeoverTest` | 11e77b3 |
| A25 | nice | The home page wasn't 94 KB since 7b74128: the font is 48 KB and not 40. Together 99 to 101 KB, and 8 more for the icon in the browser's tab, where our own rule says at most 100 | The same logo saved smaller, and the icon without its size of 48 pixels: 97 to 99 KB with everything. The test weighs the icon too; `HomeTest` | 6160bd1 |
| A30 | should | Of three fixes, a part could be taken out and all tests still passed: that removing a passkey shows in the log (A7), that the live site refuses a name in front of its own (A3), and where one IPv6 line ends and the next begins (A13) | A line in the test of each; `AuditTest`, `TakeoverTest`, `MessageTest` | d073d23, 11e77b3 |
| A31 | nice | An id that can't be one, in the address of a login or a passkey, gave an error page and an email to the owner: `/practice/staff/x/edit`, or a number of twenty digits. Only for someone who was logged in | "Not found", like everywhere else (`AppServiceProvider`); `ErrorNoticeTest` | b6f5dad |

## Done

Reviewed on 23 December 2026, by a chat that made none of these fixes. The test of each row was run on the code from before its commit, and failed there. For A8, A22 and A23, which only added tests, rules were broken on purpose instead: of A23 a sample of 22, and a test noticed every one. What only shows in a browser was tried in one.

| Id | Group | What happened | Fix, and the test that holds it | Commit |
|---|---|---|---|---|
| A1 | must | "Remember me" was offered nowhere, but adding `remember=on` to the login form still gave a cookie for 400 days. Whoever had the cookie got in without the second factor, and past the lock of a tablet | No such cookie and no column for it (`User`); `TakeoverTest` | b879d6e |
| A2 | must | A new password left everything open on other devices, also what a thief had open | Laravel's `authenticateSessions` (`bootstrap/app.php`); `TakeoverTest` | b879d6e |
| A3 | must | A request with another host name got pages and emails with links to that host. Asking for a new password for someone else sent them a real email whose link gave the attacker the token | The live site only answers to its own name (`trustHosts`); `TakeoverTest` | b879d6e |
| A4 | must | A password counted for three hours, and for the profile, the logins of staff and erasing a dossier none was asked. With an unlocked tablet someone could change the email address and get the new password there, or erase a dossier | Asked again after five minutes, for all of these (`routes/settings.php`, `routes/practice.php`); `TakeoverTest` | b879d6e |
| A6 | should | Someone who knew the password could try five codes a minute without end: an even chance of being in within about a month | Twenty an hour as well (`FortifyServiceProvider`); `TakeoverTest` | b879d6e |
| A7 | should | A new login, another role, a new password or passkey left nothing in the log | `User` is `Audited`, and passkeys count (`AppServiceProvider`); `AuditTest` | b879d6e |
| A8 | should | Who may use which address was tested here and there, not for all | `tests/Feature/AccessTest.php`: every address, every role, nobody, no second factor, locked | b879d6e |
| A9 | nice | A list where the login form expects a text gave an error page, and an email to the owner | Read as empty (`FortifyServiceProvider`); `TakeoverTest` | b879d6e |
| A10 | must | A locked tablet showed the page underneath again for some seconds, as often as someone liked: switch off the wifi and tap "Not you? Log out" | The cover goes off when the login page is there, not with the tap (`LockScreen.vue`). No test: it only shows in a browser. Tried by hand, with and without a connection | 492a0bb |
| A11 | should | In the log, someone who downloaded a whole dossier "opened patients", like someone who saw the list. A tap on that line opened the dossier itself, in a frame over the log | The line says "patients, export" and leads to the patient (`audit/Index.vue`). No test, as with A10 | 492a0bb |
| A12 | should | On a developer's machine everyone on the same wifi could reach the database, Redis (without a password) and the emails | Only from the machine itself (`compose.yaml`); `ComposeTest` | b6e2d25 |
| A14 | should | A year typed as "27" was saved as the year 27, without a word: extra hours that nobody can book, or time off that blocks everything up to its end | A year back and two ahead at most (`ExtraHoursRequest`, `TimeOffRequest`); `MonthTest`, `TimeOffTest` | b5d0bf8 |
| A15 | should | The image for the server wrote the start of what someone typed in the log when something broke, and told every visitor its exact version of PHP | Two settings of PHP (`Dockerfile`). No test; read back from the image | b6e2d25 |
| A16 | should | A test that plays the live site left its host name behind for the tests after it. All in one process, as on GitHub, one of those then failed | Every test starts without one (`tests/TestCase.php`); `ChangeAppointmentTest`, when it runs after `BookingTest` | be05ae7 |
| A17 | nice | Bytes that are no text gave an error page and an email to the owner on nearly every form (half a character), or were cut off without a word (a zero byte) | Refused before anything reads them (`RefuseBrokenText`); `ErrorNoticeTest` | 006ddc2 |
| A18 | nice | A list where the visitor's form expects a text broke the page that shows the form again | Shown as empty (`field.blade.php`, `details.blade.php`); `BookingTest` | 006ddc2 |
| A19 | nice | More forms that ended in an error page when someone tampered with them: a year of birth of twenty digits, a patient's id that is none, a list as current password, the calendar of the year 0 | Refused like any other mistake (`BookingRequest`, `AppointmentRequest`, `PasswordValidationRules`, `CalendarController`); a line in the test of each | 006ddc2 |
| A20 | nice | Every page for staff carried the whole row of the login, also when it was made and when its second factor was set up. Nothing used that | Id, name and email (`HandleInertiaRequests`); `StaffTest` | 5af07c5 |
| A21 | nice | Lines in the documents that were no longer true: the demo has no audit log, a new text needs only a Dutch translation, what is built today | Corrected (`recipes.md`, `ARCHITECTURE.md`, `privacy-and-law.md`) | 8a61b92 |
| A22 | should | The test of choosing a new password by email chose the same password again, so it passed when nothing was saved | Another password, which has to work afterwards; `PasswordResetTest` | 5615806 |
| A23 | should | 301 rules and lines were broken on purpose, one at a time, in a copy of the code. Of 31 that matter no test noticed it: that the live site refuses a weak password, that someone who left gets no emails, that a restored backup keeps no appointments of someone who was erased, that the next page of the log is still about the same patient. All were right, but the next change could have broken them and nobody would have known | A test for each, or a line in one, that fails when the rule is broken (`tests/Feature`) | 5615806, b8cb666, 7b74128, 9ebe5b2 |
| A24 | nice | When someone's role became "owner of the app" while patients were booked with them, nobody was told, as they are when a login is switched off | Told for every reason to stop treating (`StaffController::leftBehind()`); `StaffTest` | b8cb666 |
| A26 | nice | Tries with a passkey were still counted per address and not per line, unlike the others (A13) | The same way (`FortifyServiceProvider`); `TakeoverTest` | 9ebe5b2 |
| A27 | nice | After removing a question from a list with a mistake in it, the message stood at the wrong question | It goes until the next time it is saved (`QuestionsInput.vue`). No test; tried in a browser | 7694365 |
| A28 | nice | The calendar had a copy of its own of what `lib/clock.ts` does | It uses that one (`Calendar.vue`) | 7694365 |
| A29 | nice | Two more lines in the documents that were no longer true: erasing a dossier comes later, and the limits count an address | Corrected (`design/patients.md`, `design/booking.md`) | with this row |

## Looked at, and not a bug

So the next audit doesn't start over on these.

- A search for a patient leaves no line in the log: a decision ([design/patients.md](design/patients.md)). Opening one does.
- A list as `email` on `/reset-password`, or as the code that sets up the second factor, still gives an error page, inside Laravel Fortify. It shows nothing.
- The limits count after the work is done, so requests at the same moment can pass one by a few. It is there against robots that send hundreds.
- Two people who choose "It doesn't matter" at the same moment can get the same practitioner. PostgreSQL refuses the second appointment, and that person chooses a time again.
- The link to "Your visits" works more than once within its half hour: a decision ([design/booking.md](design/booking.md#your-visits)).
- Fourteen lines can go without a test noticing it (A23). They make a query smaller, repeat what another line holds, or are about how the practice side looks.
- `remember=on` with the login form still gives a cookie (A1). It opens nothing: there is nothing on our side to compare it with.
- Twenty codes an hour (A6) is still an even chance after about sixteen months, for someone who has the password all that time.
- An export whose address got something behind it by hand (`/export?x=1`) still opens from the log (A11). No link of ours makes such an address, and only the main practitioner reads the log, who may open that dossier anyway.
