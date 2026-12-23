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
| 2 | Site and booking | what visitors see and send, their links, the emails, free times | 23 December 2026, booking twice |
| 3 | The practice | what staff read and change, patients, the dossier, the tables | 23 December 2026 |
| 4 | The pages for staff | `resources/js` | 23 December 2026 |
| 5 | Tests, guards and documents | `tests`, `docs`, `tools` | 23 December 2026 |

### How booking was reviewed

What had to be true was written down first, from [design/booking.md](design/booking.md). Then the code was read, and the app was run with eight places for requests, a queue and a mailbox:

- **On a phone,** 390 and 320 pixels wide, without a script: from the list of services to cancelling, in English, Dutch and Papiamento, with the questions, the guardian and the messages about a mistake. Nothing was too wide.
- **With another person's link:** another id, page, language, date or method with the same signature. All refused.
- **As a robot:** the hidden field, the limits, and what the answers tell. "Your visits" says the same for an address that is known and one that isn't, in the same time.
- **At once:** two and eight people for one time, six who move to one time, and five taps of one person.
- **300 emails** were searched for names, phone numbers, services and dates of birth: none. Nor were any in the log.
- **Staff,** on a tablet: moving, an overlap, cancelling, missed and undo.

Not looked at: a real iPhone or Android phone, a screen reader, a real mail service and what a mail program makes of our emails, the calendar file in a real calendar, and the image of the demo.

## Open

Found on 23 December 2026, when everything around booking was reviewed by a chat that didn't build it. How it was tried is under "How booking was reviewed".

**A33 waits for the owner,** because it changes what people see.

| Id | Group | What happens | Advice |
|---|---|---|---|
| A33 | must | **Someone under 18 comes without a guardian who agreed.** Someone turns 18 on 15 February and books that day, so the form asks no guardian. Then they move it to 12 February through the link. They are 17 at the visit, there is no guardian, and nobody is told. Tried in the running app. The law asks for one ([privacy-and-law.md](privacy-and-law.md)) | Offer no day before the 18th birthday when there is no guardian, and say to call for an earlier one; checked again on the server. Asking for the guardian while moving is more work for a rare case |

## To review

Fixed on 23 December 2026, by the chat that found them. So another chat reviews them, the way step 4 says.

| Id | Group | What happened | Fix, and the test that holds it | Commit |
|---|---|---|---|---|
| A5 | should | Finding out who has a login is closed: 72 kinds of wrong requests to `/reset-password` and `/forgot-password`, each for an address with and without a login, gave the same answer. The limit on those two pages holds too, also with other headers, another spelling of the address and a new session. **But the site can still be filled in the same way, through `/login`.** Its limit counts per email address, so with another made-up address each time there is none, and each request keeps a place busy for the same half second. Measured on 8 places: 24 requests at once, from one line, and a page that takes 0.05 seconds took 1.1. Behind `/forgot-password` the same took 0.3. On the four places of the demo's server about eight a second fill it | One more limit on `/login`: twenty a minute from one internet line, whatever the address (`FortifyServiceProvider`). The owner chose the number; the rest was already right in the third round; `TakeoverTest` | 228c89a |
| A32 | must | **Two people book the same time at the same moment, and one gets an error page.** Usually PostgreSQL refuses the second (`23P01`) and that person chooses again. But when both are stored at once, each waits for the other. PostgreSQL then ends one with another code, `40P01` (deadlock), and `SaveAppointment` only knows the first. It says "something went wrong" instead of "That time is no longer free", the form isn't shown again with what was typed, and the owner gets an email. Seen in the running app in 2 of 70 rounds with two people and in 1 of 25 with eight, where six got the error. Never two appointments at one time. Staff save the same way. Moving was tried 24 rounds with six people, without an error | The transaction is tried up to three times, and the next try finds the time taken (`SaveAppointment`). In the running app again 95 rounds with two and eight people: PostgreSQL stopped one five times, and nobody got an error page; `BookAppointmentTest` | 960254e |
| A34 | should | **Someone's inbox gets 25 emails in an hour, where our rule means five.** Someone books five times with the address of someone else. The link to each appointment is on the screen at once, without the inbox: three moves each, and then cancelling. That is 5, 15 and 5 emails, counted in the running app, and the practice gets as many. The next hour the old appointments can move again, so it grows | A move also counts for the five an hour of its email address (`Booking\AppointmentController::update()`). Cancelling doesn't count and always works, so five bookings with five cancellations still give ten emails; `ChangeAppointmentTest` | 27d3db9 |
| A35 | should | **A correction of the questions before the visit gets lost, and we say that we have it.** Someone sends the answers, goes back in the browser, changes "No" to "Yes" at "Were you ever operated on for it?" and sends again. The page says "Thank you. We have your answers.", but the first ones are kept. The page did say that they can be sent once | Thanks only for what was stored, or for the same answers from the browser that sent them. Otherwise the page says that the first ones stay (`IntakeController::store()`). Anyone else with the link always reads that, also when they guess right, or they could find the answers; `IntakeTest` | 01e997a |
| A36 | should | **Staff change an appointment that isn't where they saw it.** Staff open "Move" for Monday at nine. The booker moves it to two o'clock. Staff only choose a colleague and save: it goes back to nine. The same with Cancel: they cancel what they saw on Monday, and the visit that is now a week later is gone, for good | The page sends which version of the appointment it shows. When that isn't the latest, or is missing, nothing is saved and staff see how it is now (`AsStaffSawIt`). The version is `updated_at`, in whole seconds; `Practice\AppointmentTest` | f2e4027 |
| A37 | nice | **When the booker cancelled in the meantime, staff read that they have to try again.** The page of the appointment is still open, staff tap Cancel, Attended or Move: "Something went wrong. What you typed is still here, so try again in a moment." That never helps | Gone with A36: staff see the page as it is now, with the reason. What is left of 409 has a line of its own in `failureToast.ts`, without a test; the rest was tried in a browser | f2e4027 |
| A38 | nice | **"Next visit" proposes a day that is over.** From the page of a visit of two months ago it fills in a week after that visit. Whoever only looks at the hour makes an appointment in the past: "Appointment made", no email, and the patient has no visit | The first such day that is still to come (`Practice\AppointmentController::create()`); `Practice\AppointmentTest` | f2e4027 |
| A39 | nice | **Whoever loses an appointment to a colleague hears nothing.** Staff move a visit from one practitioner to another. The email goes to the practice and to the new one, not to the first, who still counts on it | The one who had it gets the notice too, with a line that says whose it was (`PracticeNotice`), unless they left; `AppointmentMailTest` | edb0676 |
| A40 | nice | **An old link still opens after the visit.** A visit on the 25th is moved to the 11th. The link of the first email works until the 25th, so on the 12th the page still says "Your appointment is booked". The design says that a link stops when the visit starts. It says nothing about who came | Every address of an appointment looks at the start of the visit itself too (`VisitIsToCome`); `ChangeAppointmentTest` | 24f3cd6 |
| A41 | nice | **The link stops working when Facebook adds something to it.** Someone books for a partner and sends them the link through Messenger. Facebook puts `fbclid=…` behind links, and then the signature is wrong: "This link no longer works". Tried with `fbclid` and `utm_source` behind it; that Messenger does it wasn't tried | The signature leaves out `fbclid` and the five of `utm_…` (`AppointmentLink::SIGNED`). Whether Messenger adds it still wasn't tried; `ChangeAppointmentTest` | 24f3cd6 |
| A42 | nice | **A reminder can come after the visit.** The queue stands still for a day, and then sends what waits. The booker gets "Reminder of your appointment" for yesterday, with a link that no longer works | No email about a visit that has started, to the booker or to the practice (`AboutAppointment::send()`); `AppointmentMailTest` | edb0676 |
| A43 | should | **Ten rules of booking can be broken without a test noticing.** 102 were broken on purpose, one at a time. All ten work today, but the next change can break them and nobody would know. That the hidden field against robots is in the booking form and in the contact form (the tests only send it). That two taps at the same moment wait for each other: booking, moving, and the questions before a visit. That a second tap on "Yes, move it" doesn't count for the three an hour. That bookings and messages each have their own 30 an hour. That "Several messages" and "Several links" are said on the page. That a service that is off the site has no "Book this again" | A test for each: `BookingTest`, `MessageTest`, `VisitsTest`, `ChangeAppointmentTest`, and for the waiting taps `RoutesTest`, which looks at the setting of the route and not at two taps. All ten were broken again, and each was noticed | c1394b2, 24f3cd6 |

## Done

Reviewed on 23 December 2026, by a chat that made none of these fixes. The test of each row was run on the code from before its commit, and failed there. For A8, A22, A23 and A30, which only added tests, rules were broken on purpose instead: of A23 a sample of 22, of A30 each of the three in two or three ways, and a test noticed every one. A13, A25 and A31 needed a second round, by another chat again. For A31, every address with an id was tried with 20 ids that can't exist, and every form with the same in each field: 4,024 requests, none an error. What only shows in a browser was tried in one.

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
| A13 | should | Since 03d972b one half of an IPv6 address counted as a line, but providers give a line 256 of those (a /56) or 65,536 (a /48). Someone at home with a /56 could still send 7,680 forms an hour, and try 1,280 passwords a minute for one login | The first 48 bits count (`App\Support\InternetLine`). The price: where a provider gives less than a /48, some lines share the 30 forms an hour, as over IPv4; `MessageTest`, `TakeoverTest` | 11e77b3 |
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
| A25 | nice | The home page wasn't 94 KB since 7b74128: the font is 48 KB and not 40. Together 99 to 101 KB, and 8 more for the icon in the browser's tab, where our own rule says at most 100 | The same logo saved smaller, and the icon without its size of 48 pixels: 97 to 99 KB with everything. The test weighs the icon too; `HomeTest` | 6160bd1 |
| A26 | nice | Tries with a passkey were still counted per address and not per line, unlike the others (A13) | The same way (`FortifyServiceProvider`); `TakeoverTest` | 9ebe5b2 |
| A27 | nice | After removing a question from a list with a mistake in it, the message stood at the wrong question | It goes until the next time it is saved (`QuestionsInput.vue`). No test; tried in a browser | 7694365 |
| A28 | nice | The calendar had a copy of its own of what `lib/clock.ts` does | It uses that one (`Calendar.vue`) | 7694365 |
| A29 | nice | Two more lines in the documents that were no longer true: erasing a dossier comes later, and the limits count an address | Corrected (`design/patients.md`, `design/booking.md`) | with this row |
| A30 | should | Of three fixes, a part could be taken out and all tests still passed: that removing a passkey shows in the log (A7), that the live site refuses a name in front of its own (A3), and where one IPv6 line ends and the next begins (A13) | A line in the test of each; `AuditTest`, `TakeoverTest`, `MessageTest` | d073d23, 11e77b3 |
| A31 | nice | Since b6f5dad a login and a passkey with an id that can't be one are "not found", but `/practice/episodes/x` still gave an error page and an email to the owner. Of all addresses with an id, tried with 15 ids that can't exist, it was the only one left | "Not found" there too: Laravel looks the episode up and checks the id (`EpisodeController::show()`); `ErrorNoticeTest` | 7ddabde |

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
- The limit for a passkey (A26) counts per passkey and line, so another made-up passkey each time gets around it. There is nothing to guess: a passkey is a key and no password.
- The test of the home page (A25) weighs the pictures and the icon, not the font, the styles and the text. With everything it is 98 KB now, so a few KB more of those would pass the 100 without a test noticing.
- With a few requests at once the time still tells who has a login (A5): accepted by the owner on 23 December 2026. On two processors, four at once took 0.63 to 0.66 seconds for an address with a login and 0.54 to 0.55 for another, on `/login` and `/reset-password`. A longer wait only asks for more requests at once. It tells no more than that there is a login; the password, the limits and the second factor still stand in between. Closing it means comparing a password for every address: more code of our own in the most delicate place.
- Whether an email address was used can be found out with five appointments (`VisitorRequest`): after four of your own with that address, a fifth is refused when its owner also booked within the hour. It costs four real appointments and as many emails to that person, and any limit per address tells this much.
- Who was just too late finds what they typed again at every next time they choose, for as long as the session lasts (two hours). On a shared phone the next person can see it, as with any form that a browser remembers.
