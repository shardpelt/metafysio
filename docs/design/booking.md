# Booking

How someone gets from an ad to an appointment, and how the practice keeps its calendar. What a visitor does on the screen is **built**; so are the emails. The practice's calendar and its own questions are **designed**. When a part is built, this page says how it works now, and its card goes.

It keeps health data, so it opens only after the safety work that [ROADMAP.md](../ROADMAP.md) lists with it. Until then `BOOKING_OPEN` is missing from the live site's `.env`: the pages for booking answer 404, and the Book button opens WhatsApp or calls. Someone who has an appointment keeps its page. In development it is on.

## What has to be true

- A minute is enough, on a phone, with one thumb.
- Two people never get the same time.
- The practice keeps one calendar, here. Free times follow from it by themselves.
- Nobody learns anything about anyone else, not even that they are a patient.

## For the booker

1. **Arrive** on a specialty or the home page. The ad's link may carry a campaign code: `/en/specialties/back-and-neck?c=spring-back`.
2. **Service.** The Book button of a specialty already chose one, nearly always the first visit. The Book button in the header or the bar shows the list.
3. **Time.** The days that have room, the next one first; tapping a day shows its free hours. Days without room are not there. The page says that times are Aruba time.
4. **Details.** On top what was chosen: service, day, hour, price as an estimate, address, and until when it can be cancelled. Below that the form: who comes (name, date of birth), how to reach you (phone, email), the practice's own questions, a link to the privacy page. For someone under 18 also a guardian: name, phone, and "I am the parent or guardian and I agree". One button.
5. **Confirmation,** on the screen and by email, with a file that puts it in the phone's calendar. The same page, through the link in the email, moves or cancels the appointment until the deadline.
6. **Reminder** by email the day before.

Steps 2 to 5 are built. Not yet in them: the campaign code, the practice's questions and the privacy link on the form. Each comes with its own row of the roadmap.

All of it works without a script. A choice is a link, and what depends on a choice (the hours of a day, the guardian) opens with a `<details>`. The server checks everything again: when the date of birth says under 18, the form comes back with the guardian's part open. The pages of booking have no Book button of their own, because tapping it would throw away what was typed.

**In the code:** `routes/booking.php`, the controllers in `App\Http\Controllers\Booking`, their pages in `resources/views/site/booking/`. `BookingRequest` checks the form. `App\Actions\Scheduling\BookAppointment` copies length and price, stores the appointment, and throws `App\Exceptions\TimeTaken` when PostgreSQL says that it overlaps; the calendar for staff will use the same action, and the ones below.

## Moving and cancelling

The deadline is 24 hours before the visit (`change_hours` in `config/practice.php`) until the practice says otherwise (P6). The form says until when, and so does the page. After it, and when a visit is booked on short notice, the page asks to call or to send a message.

- **The link is all it takes.** `App\Support\AppointmentLink` signs it, so nobody can make one up, and it stops when the visit starts. It opens nothing about who comes. The signature leaves out the host, because an email is written by a worker that only knows `APP_URL`.
- **Opening a link never changes anything,** because programs that check emails open every link in them. Cancelling and moving are buttons on a page, each with a second step that says what will happen.
- **Moving** (`MoveAppointment`) offers the same free times as booking. The appointment isn't in its own way, so it can move by a quarter of an hour. It keeps its length and price, also when the service changed.
- **Cancelling** (`CancelAppointment`) is final. The page then says that it is cancelled, with Book.
- **At most three moves an hour,** because each one sends an email. A second tap moves nothing and doesn't count.

## For the practice

- **Calendar:** a day and a week, on the tablet and on a computer. An appointment shows the hour, the name and the service; tapping it shows the rest, with the answers.
- **Appointments by phone:** staff may choose any time, also outside opening hours and at short notice. Only an overlap is refused. Email and date of birth may be missing.
- **The next visit:** from an appointment, make another one for the same person, with the details filled in. Patients come back weekly, so this is the button used most.
- **Move, cancel, attended, missed.** The booker gets an email about a move or a cancellation.
- **Time off** over existing appointments is allowed. It shows which ones are in the way, to move or cancel them one by one.
- **Per campaign:** how many appointments came, how many were attended.

## Free times

Worked out when someone looks, never stored: `App\Actions\Scheduling\FindFreeSlots` (built).

A start is free when all of this is true:

- it lies on a step of 15 minutes counted from the start of a block of opening hours;
- the whole service fits before that block ends;
- it is at least 4 hours from now, and at most 60 days ahead;
- it touches no time off and no appointment that isn't cancelled. Ending at ten and starting at ten is not touching.

The three numbers are in `config/practice.php`, under `booking`, until the practice wants to change them itself; its own numbers are question P6 in [QUESTIONS.md](../QUESTIONS.md). Opening hours are clock times on Aruba; the comparison is done in UTC.

**Opening hours and time off** are one screen for staff (built). The week is saved as a whole; a day can have several stretches, with a break between them. Time off is typed as the clock on Aruba says, whole days unless a time is changed, and has a note that only staff see. The site shows the same week in its contact part, so there is one place to change the hours. It doesn't show time off.

## Two people, one time

Between looking and booking someone else may take the hour. Three layers:

1. The page shows only free starts.
2. When the form arrives, the free starts are worked out again.
3. PostgreSQL refuses an appointment that overlaps another. This one also holds when two requests arrive at the same moment, and for staff:

```sql
ALTER TABLE appointments ADD CONSTRAINT appointments_do_not_overlap
EXCLUDE USING gist (tstzrange(starts_at, ends_at) WITH &&) WHERE (status <> 'cancelled');
```

Two that touch are accepted, an overlap is refused with error `23P01`, and a cancelled one frees its time. The booker then reads "That time is no longer free" above the hours that are left, and what was typed is still there. Tried with six requests at the same moment: one appointment, five who choose again.

No time is held while someone fills in the form. If that turns out to disappoint people, hold it for ten minutes then.

## An appointment's life

| From | To | Who | What else happens |
|---|---|---|---|
| | booked | booker, staff | Confirmation to the booker, a short notice to the practice |
| booked | booked, at another time | booker until the deadline, staff always | The same appointment; both get an email |
| booked | cancelled | booker until the deadline, staff always | Its time is free again; both get an email. Final: a new wish is a new appointment |
| booked | attended or missed | staff | Can be corrected by staff |

Length and price are copied from the service when it is booked, so a later change of the service doesn't change what was agreed.

## What we keep, and what we don't ask

| Kept | Why |
|---|---|
| Name and date of birth of who comes | To call someone in, and to know whether a guardian has to agree |
| Email and phone of the booker | Confirmation; a call when the practitioner is ill |
| Guardian's name and phone, under 18 | The law ([privacy-and-law.md](../privacy-and-law.md)) |
| Answers to the practice's questions, encrypted | So the practitioner can prepare. Each with the question as it was then. The column comes with `booking-questions` |
| Language | Emails in the same language |
| Campaign code | Counting. The column comes with `campaigns` |

Not asked: address, gender, identity number, insurer, doctor. The dossier asks for what it needs, when it needs it.

A booking that never led to a treatment is removed six months after its date (question L3). One that did belongs to the dossier.

## Emails

| Email | To | Says | Never says |
|---|---|---|---|
| Confirmation, move, cancellation; later a reminder | booker (`App\Mail\AppointmentMail`) | Day, hour, address, length, price, until when it can be changed, the link | The service, who comes, answers. A phone shows emails on its lock screen |
| New, moved or cancelled appointment | practice (`App\Mail\PracticeNotice`) | Day, hour, and a link to the practice side | Name, answers |

The link in an email opens the page of step 5: [Moving and cancelling](#moving-and-cancelling).

- **Who gets them.** `App\Actions\Scheduling\SaveAppointment` sends both, so a change by staff will send them too. Who left no email address gets none. The practice's address is the one in Texts, and answers to the booker's email go there; while it is empty there is no notice.
- **The queue holds only the appointment's id.** An email looks up its receiver when it is sent. One that still waits when the appointment is cancelled isn't sent.
- **A failed one** is tried five times in an hour and a half. Then Today shows whom to call, with the phone number, until a later email arrives or the visit starts. An address that the mail server takes and only later sends back isn't noticed yet: that needs the mail service.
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
- **Someone fills the calendar, or another person's inbox:** at most 5 appointments an hour per email address and 30 per internet address, not lower, because many phones on a mobile network share one. Only appointments that were made count. It isn't Laravel's own middleware: that one answers how many attempts are left, and so tells whether an email address was used. A code by email only if this turns out not to be enough.

## Left out on purpose

Until the practice asks: a waiting list, series of appointments, group lessons, paying online, messages by SMS or WhatsApp, and a link with Google's or Apple's calendar. That last one would copy patients' names to another company; if it is asked for, it gets times without names.

## Cards

Ready to build, in this order. The other rows of [ROADMAP.md](../ROADMAP.md) under M2 need a brief first. A new card goes here, in the form of [the brief skill](../../.claude/skills/brief/SKILL.md), and is deleted when it is done.

### calendar: a day and a week, and what staff do with an appointment

- **Tier** large. **Risk** medium: names on a screen, only behind the second factor.
- **Asked:** a calendar of the day and the week, on a tablet and a computer; move, cancel, attended, missed.
- **Read first:** "For the practice" and "An appointment's life" above, `app/Actions/Scheduling/`, `resources/js/pages/practice/hours/Edit.vue`.
- **Design:**
  - `App\Actions\Scheduling\ReadCalendar::handle($firstDay, $days)` gives each day its appointments (not the cancelled ones), opening hours and time off, in minutes since midnight on Aruba. The page only draws. No package: two appointments never overlap, so there is nothing hard to draw.
  - `/practice/calendar?date=2027-01-11&view=week` or `day`; without them this week. Saturday and Sunday only when there is something on them. Also in the sidebar.
  - Today shows the appointments of today as a list, under the people to call.
  - `/practice/appointments/{appointment}`: everything about it, and its buttons. `…/edit` moves it to any day and time; only an overlap is refused. `PUT …/status` makes it attended, missed, booked again or cancelled.
  - `Appointment::nextStatuses()` is the table of "An appointment's life". Attended and missed only from the day of the visit. Cancelled is final and asks first.
  - No email when the time has already passed.
- **Tests:** what is on which day and at which minute, late in the evening too; each step of the table, and the ones that are refused; an overlap; who may look.
- **Done when:** staff can do all of it on a tablet.
- **Commit:** `practice: a calendar, and what to do with an appointment`

### by-phone: staff make an appointment

- **Tier** medium. **Risk** low. **After** calendar.
- **Asked:** appointments by phone; from an appointment, the next one for the same person.
- **Design:**
  - `/practice/appointments/create`, a button on the calendar and Today: service (also a hidden one), day, time, name, phone; not required are email, date of birth, and a guardian's name and phone. The language of the emails. Any time; only an overlap is refused.
  - `?from={appointment}` fills in everything, a week later at the same time. The address holds only the id. The button on the appointment is "Next visit".
  - Saved by `BookAppointment`, so the emails go out.
- **Tests:** at night and at short notice is fine; an overlap isn't, and what was typed stays; the next visit; without email.
- **Done when:** a weekly patient gets the next visit in three taps.
- **Commit:** `practice: make an appointment by phone, and the next visit`
