# Booking

How someone gets from an ad to an appointment, and how the practice keeps its calendar. What a visitor does on the screen is **built**; so are the emails, the practice's own questions and its calendar. When a part is built, this page says how it works now, and its card goes.

It keeps health data, so it opens only after the safety work that [ROADMAP.md](../ROADMAP.md) lists with it. Until then `BOOKING_OPEN` is missing from the live site's `.env`: the pages for booking answer 404, and the Book button opens WhatsApp or calls. Someone who has an appointment keeps its page. In development it is on.

## What has to be true

- A minute is enough, on a phone, with one thumb.
- Two people never get the same time with the same practitioner.
- The practice keeps one calendar, here. Free times follow from it by themselves.
- Nobody learns anything about anyone else, not even that they are a patient.

## For the booker

1. **Arrive** on a specialty or the home page. The ad's link may carry a campaign code: `/en/specialties/back-and-neck?c=spring-back`. It goes along in every link up to the form, in the address and never in a cookie.
2. **Service.** The Book button of a specialty already chose one, nearly always the first visit. The Book button in the header or the bar shows the list.
3. **Time.** The days that have room, the next one first; tapping a day shows its free hours. Days without room are not there. The page says that times are Aruba time. When more than one practitioner has time for this service, the booker can choose one; it starts at "Doesn't matter".
4. **Details.** On top what was chosen: service, day, hour, price as an estimate, address, and until when it can be cancelled. Below that the form: who comes (name, date of birth), how to reach you (phone, email), the practice's own questions, a link to the privacy page. For someone under 18 also a guardian: name, phone, and "I am the parent or guardian and I agree". One button.
5. **Confirmation,** on the screen and by email, with a file that puts it in the phone's calendar. The same page, through the link in the email, moves or cancels the appointment until the deadline.
6. **Reminder** by email the day before (built).

Steps 2 to 5 are built. Not yet in them: the privacy link on the form. It comes with `legal-pages`, which has to be there before anyone real books.

All of it works without a script. A choice is a link, and what depends on a choice (the hours of a day, the guardian) opens with a `<details>`. The server checks everything again: when the date of birth says under 18, the form comes back with the guardian's part open. The pages of booking have no Book button of their own, because tapping it would throw away what was typed.

**In the code:** `routes/booking.php`, the controllers in `App\Http\Controllers\Booking`, their pages in `resources/views/site/booking/`. `BookingRequest` checks the form. `App\Actions\Scheduling\BookAppointment` copies length and price, stores the appointment, and throws `App\Exceptions\TimeTaken` when PostgreSQL says that it overlaps; the calendar for staff will use the same action, and the ones below.

## Moving and cancelling

The deadline is 24 hours before the visit (`change_hours` in `config/practice.php`) until the practice says otherwise (P6). The form says until when, and so does the page. After it, and when a visit is booked on short notice, the page asks to call or to send a message.

- **The link is all it takes.** `App\Support\AppointmentLink` signs it, so nobody can make one up, and it stops when the visit starts, also an old one of a visit that moved to an earlier day (`VisitIsToCome`). What Facebook and other apps put behind a shared link (`fbclid`, `utm_…`) doesn't break it. It opens nothing about who comes. The signature leaves out the host, because an email is written by a worker that only knows `APP_URL`.
- **Opening a link never changes anything,** because programs that check emails open every link in them. Cancelling and moving are buttons on a page, each with a second step that says what will happen.
- **Moving** (`MoveAppointment`) offers the free times of the same practitioner. Another one is a new appointment, or a call. The appointment isn't in its own way, so it can move by a quarter of an hour. It keeps its length and price, also when the service changed. Who turned 18 before the visit, so that nobody asked for a guardian, gets no day before that birthday (`Appointment::lacksGuardianOn()`). The page asks to call for an earlier day and doesn't say why, because it says nothing about who comes. Staff can move it to any day.
- **Cancelling** (`CancelAppointment`) is final. The page then says that it is cancelled, with Book.
- **At most three moves an hour,** because each one sends an email. A move also counts for the five appointments an hour of its email address, so that several appointments don't give more. A second tap moves nothing and doesn't count. Cancelling is always possible.

## For the practice

- **Calendar** (built): a day and a week of one practitioner, first your own, on the tablet and on a computer. An appointment shows the hour, the name and the service; tapping it shows the rest, with the answers. `App\Actions\Scheduling\ReadCalendar` works out what is on each day, in minutes since midnight on Aruba, and the page only draws it. Cancelled ones are not in it. Saturday and Sunday show only when there is something on them. Today lists who comes to you today; messages and whom to call are for everyone.
- **The month** (built) is for planning: per day the hours, what is blocked, and how many are booked, without names. Tap a day to block it or a part of it, or to open extra hours on that date only. A colleague's month can be looked at; only the main practitioner changes it.
- **Appointments by phone** (built): staff may choose any time, also outside opening hours and at short notice. Only an overlap is refused. It is with whoever staff choose, also when that person doesn't do the service. Email and date of birth may be missing.
- **The next visit** (built): from an appointment, or from the page of a patient, make another one for the same person, with the details filled in, a week later at the same time, with the same practitioner. After a visit of long ago it is the first such day that is still to come. Patients come back weekly, so this is the button used most.
- **Move, cancel, attended, missed** (built). Staff move it to any time, or to a colleague; only an overlap is refused. The booker gets an email about a move or a cancellation, unless the time has already passed. When the booker or a colleague changed the appointment since staff opened the page, nothing is saved and they see how it is now (`AsStaffSawIt`).
- **Time off** over existing appointments is allowed (built). It says how many are in the way, and the page of the opening hours lists them, to move or cancel one by one.
- **A change never moves an appointment** (built). After new opening hours the page lists what is booked outside them (`FindOutsideHours`), and the page of someone who is switched off lists what is still booked with them.
- **Per campaign:** how many appointments came, how many were attended.

## Free times

Worked out when someone looks, never stored: `App\Actions\Scheduling\FindFreeSlots` (built).

A start is free with a practitioner when all of this is true for them. The page shows a start when anyone is free:

- they do the service, and work here;
- it lies on a step of 15 minutes counted from the start of a block of opening hours or extra hours;
- the whole service fits before that block ends;
- it is at least 4 hours from now, and at most 60 days ahead;
- it touches no time off and no appointment that isn't cancelled. Ending at ten and starting at ten is not touching.

The three numbers are in `config/practice.php`, under `booking`, until the practice wants to change them itself; its own numbers are question P6 in [QUESTIONS.md](../QUESTIONS.md). Opening hours are clock times on Aruba; the comparison is done in UTC.

**Who gets it** when it doesn't matter: whoever is free then and has the fewest appointments that day (`App\Actions\Scheduling\ChoosePractitioner`). The confirmation says who it is. With one practitioner, or one who has time, there is no choice on the page.

**Opening hours and time off** are one screen for staff (built), per practitioner. The week is saved as a whole; a day can have several stretches, with a break between them. Hours that touch are one stretch, so a visit can go across. Time off for everyone, like a public holiday, is made by the main practitioner. One date that differs is changed in the month of the calendar. Time off is typed as the clock on Aruba says, whole days unless a time is changed, and has a note that only staff see. The site shows the weeks of everyone together in its contact part, so there is one place to change the hours. It doesn't show time off or extra hours.

## Two people, one time

Between looking and booking someone else may take the hour. Three layers:

1. The page shows only free starts.
2. When the form arrives, the free starts are worked out again.
3. PostgreSQL refuses an appointment that overlaps another of the same practitioner. This one also holds when two requests arrive at the same moment, and for staff:

```sql
ALTER TABLE appointments ADD CONSTRAINT appointments_do_not_overlap
EXCLUDE USING gist (practitioner_id WITH =, tstzrange(starts_at, ends_at) WITH &&) WHERE (status <> 'cancelled');
```

Two that touch are accepted, an overlap is refused with error `23P01`, and a cancelled one frees its time. The booker then reads "That time is no longer free" above the hours that are left, and what was typed is still there. Staff read that another appointment is in the way.

Whoever saves at the same moment waits in a row: `Appointment::save()` first locks the row of the appointment and then that of the practitioner, in the same transaction. So everything waits: booking, moving and cancelling, but also attended, missed, and linking a patient, which make PostgreSQL look for an overlap too. Without that they wait for each other, and PostgreSQL stops them with `40P01`, which says nothing about the time. Three details matter:

- **Who has the visit is read from the locked appointment,** not from what was read before. A colleague may have given it away in between, and then the wrong practitioner would be locked.
- **When a colleague takes a visit over, both practitioners are locked,** always in the order of their id. Otherwise two of the staff who give each other a visit of the same hour still wait for each other.
- **The lock is `FOR NO KEY UPDATE`,** not Laravel's `lockForUpdate()`. That one also stops every new row that points to the practitioner, such as a line in the audit log. Two of the staff who book for each other then wait for each other.

`SameMomentTest` holds this, with a connection for each person.

No time is held while someone fills in the form. If that turns out to disappoint people, hold it for ten minutes then.

## An appointment's life

| From | To | Who | What else happens |
|---|---|---|---|
| | booked | booker, staff | Confirmation to the booker, a short notice to the practice |
| booked | booked, at another time | booker until the deadline, staff always | The same appointment; both get an email |
| booked | cancelled | booker until the deadline, staff always | Its time is free again; both get an email. Final: a new wish is a new appointment |
| booked | attended or missed | staff, from the day of the visit | Can be corrected by staff |

Length and price are copied from the service when it is booked, so a later change of the service doesn't change what was agreed.

## Your visits

`/{locale}/visits`, linked at the bottom of every public page. Built. Someone fills in their email address, gets a link, and sees every appointment that was booked with that address: the coming ones to move or cancel, the earlier ones to book again.

- **There is no table of accounts and no password.** Having the inbox is the proof, and that inbox got the emails of these appointments anyway. The session remembers the address until it ends or they log out.
- **The page answers the same for every address.** The email goes out only when there is something to see, and that is looked up in the queue, so the time it takes tells nothing either.
- **The link** works for half an hour and holds only a code (`App\Support\VisitorLogin`). Opening it shows a button; the button logs in, because programs that check emails open every link in them.
- **One address, several people:** all of them are in the list, each with a first name. Whoever shares an inbox shares this.
- **Nothing from the patient file is here.** A visit that was booked with another address, or without one, isn't in the list, also when staff linked both to one patient. Missed and cancelled appointments aren't either.

## The practice's own questions

- **Where.** On the page of a service, with its other fields. A question has a text in every language, a kind of answer (one line, a longer text, yes or no, one of a list, any number of a list), and whether it has to be answered (`App\Support\Question`).
- **A follow-up** is only asked after one answer to a question above it: "When was the operation?" after "yes". It appears with CSS alone, so the page still runs no script; a very old browser shows it from the start. What someone typed in a follow-up and then took back by changing the answer above isn't kept.
- **At most five** (`Service::MOST_QUESTIONS`), because each one makes someone give up. A longer list is a questionnaire, after booking ([questionnaires.md](questionnaires.md)).
- **A changed question changes no answer.** The appointment keeps the words of the question as the booker read them, in their language, next to the answer. When a question changes while someone is filling in the form, what they typed for it is dropped, and if it has to be answered they are asked again.
- **What to ask** is question P8 in [QUESTIONS.md](../QUESTIONS.md). Until then the example data has "What can we help you with?", which can be skipped.

## What we keep, and what we don't ask

| Kept | Why |
|---|---|
| Name and date of birth of who comes | To call someone in, and to know whether a guardian has to agree |
| Email and phone of the booker | Confirmation; a call when the practitioner is ill |
| Guardian's name and phone, under 18 | The law ([privacy-and-law.md](../privacy-and-law.md)) |
| Answers to the practice's questions, encrypted | So the practitioner can prepare. Each with the question as it was then. |
| Language | Emails in the same language |
| Campaign code | Counting which ad brings appointments |

Not asked: address, gender, identity number, insurer, doctor. The dossier asks for what it needs, when it needs it.

A booking that never led to a treatment is removed six months after its date (question L3). One that did belongs to the dossier.

## Emails

| Email | To | Says | Never says |
|---|---|---|---|
| Confirmation, move, cancellation, reminder | booker (`App\Mail\AppointmentMail`) | Day, hour, with whom, address, length, price, until when it can be changed, the link, and that there are questions when there are | The service, who comes, answers. A phone shows emails on its lock screen |
| New, moved or cancelled appointment | practice and practitioner, and who had it before when a colleague takes it over (`App\Mail\PracticeNotice`) | Day, hour, with whom, and a link to the practice side | Name, answers |

The link in an email opens the page of step 5: [Moving and cancelling](#moving-and-cancelling).

- **Who gets them.** `App\Actions\Scheduling\SaveAppointment` sends both, so a change by staff sends them too. Who left no email address gets none. The practice's address is the one in Texts, and answers to the booker's email go there; while it is empty only the practitioner gets the notice, at the address they log in with.
- **The queue holds only the appointment's id.** An email looks up its receiver when it is sent. One that still waits when the appointment is cancelled, or when the visit has started, isn't sent.
- **A failed one** is tried five times in an hour and a half. Then Today shows whom to call, with the phone number, until a later email arrives or the visit starts. Whether the email about a cancellation still waits is kept with the appointment (`awaits_cancel_mail`), because a dossier isn't erased before it has left ([dossier.md](dossier.md#erasing)). An address that the mail server takes and only later sends back isn't noticed yet: that needs the mail service.
- **The reminder** goes out 26 hours before the visit (`remind_hours` in `config/practice.php`), so that there is still time to move or cancel. `App\Actions\Scheduling\SendReminders` looks every hour. Whoever booked or moved the appointment in the last two days before the visit gets none, because they just had an email.
- **An error never quotes the mail server,** because its answer often holds the address.
- **The calendar file** (`App\Support\CalendarFile`) is attached, and is behind a button on the page. It says only the practice, the time and the address, because people share their calendar. After a move the new file replaces the old appointment.

## Cases to get right

- **The email address has a typo.** The confirmation on the screen has everything, and the phone number of the practice. Staff see the phone number that was given.
- **Someone books for a child or a partner.** The form asks who comes, and separately how to reach you.
- **The same person books twice.** Allowed, and both show in the calendar. The app says nothing about the first one to the booker.
- **The button is tapped twice.** The second request waits for the first, and when start, name and email are equal it shows the same confirmation. Only in the same browser: someone else who types those details reads that the time is taken, and nothing more.
- **A service is hidden or changed** while someone fills in the form: hidden means it can't be booked any more, and a new length is checked again.
- **Someone books from another timezone:** always Aruba time, and it says so.
- **The practitioner is ill:** time off for today, then call or email from the list of appointments in the way.
- **A robot fills in the form:** a field that people don't see. Who fills it in is refused in words, not in silence, because a browser that fills in forms can do it for a person too.
- **Someone fills the calendar, or another person's inbox:** at most 5 appointments an hour per email address and 30 per internet line (`App\Support\InternetLine`), not lower, because many phones on a mobile network share one, and over IPv6 a few lines can count as one. Only appointments that were made or moved count. It isn't Laravel's own middleware: that one answers how many attempts are left, and so tells whether an email address was used. A code by email only if this turns out not to be enough.

## Left out on purpose

Until the practice asks: a waiting list, series of appointments, group lessons, paying online, messages by SMS or WhatsApp, and a link with Google's or Apple's calendar. That last one would copy patients' names to another company; if it is asked for, it gets times without names.

## Cards

Ready to build, in this order. The other rows of [ROADMAP.md](../ROADMAP.md) under M2 need a brief first. A new card goes here, in the form of [the brief skill](../../.claude/skills/brief/SKILL.md), and is deleted when it is done.
