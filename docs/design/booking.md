# Booking

How someone gets from an ad to an appointment, and how the practice keeps its calendar. What a visitor does on the screen is **built**; the practice's calendar, the emails and the practice's own questions are **designed**. When a part is built, this page says how it works now, and its card goes.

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
5. **Confirmation,** on the screen and by email, with a file that puts it in the phone's calendar. The link in the email moves or cancels the appointment.
6. **Reminder** by email the day before.

Steps 2 to 5 are built. Not yet in them: the campaign code, the deadline for cancelling, the practice's questions and the privacy link on the form, the email and the calendar file. Each comes with its own row of the roadmap.

All of it works without a script. A choice is a link, and what depends on a choice (the hours of a day, the guardian) opens with a `<details>`. The server checks everything again: when the date of birth says under 18, the form comes back with the guardian's part open. The pages of booking have no Book button of their own, because tapping it would throw away what was typed.

**In the code:** `routes/booking.php`, the controllers in `App\Http\Controllers\Booking`, their pages in `resources/views/site/booking/`. `BookingRequest` checks the form. `App\Actions\Scheduling\BookAppointment` copies length and price, stores the appointment, and throws `App\Exceptions\TimeTaken` when PostgreSQL says that it overlaps; the calendar for staff will use the same action.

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
| Confirmation, move, cancellation, reminder | booker | Day, hour, address, length, price, the link | Answers. The subject doesn't name the service, because a phone shows subjects on its lock screen |
| New, moved or cancelled appointment | practice | Day, hour, and a link to the calendar | Name, answers |

The link in an email is signed and works until the visit starts. It opens the page of step 5 (built): the day, the hour, the service, the price and the address, and nothing about the person, because whoever has the link can open it. Emails go through the queue, in the booker's language, and a failed one shows on the practice's page for today.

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

### change-appointment: the booker moves or cancels it

- **Tier** medium. **Risk** high: whoever has the link can change someone's appointment. **After** nothing.
- **Asked:** a link to move or cancel, on the page that the link opens; the deadline, which the form shows too.
- **Read first:** `app/Http/Controllers/Booking/AppointmentController.php`, `app/Actions/Scheduling/`, `resources/views/site/booking/`, `tests/Feature/Booking/BookingTest.php`.
- **Design:**
  - The deadline is `practice.booking.change_hours`, 24 hours before the visit, until P6 is answered. `Appointment::deadline()` works it out. The form shows it with what was chosen; when it has passed already, it says that changing goes by phone.
  - `AppointmentController` gets `edit` (choose another time), `update` (move) and `destroy` (cancel), next to `show`: `GET /appointments/{appointment}/edit`, `PUT` and `DELETE /appointments/{appointment}`. All four sit behind one signature, which leaves out the host (an email is written by a worker that only knows `APP_URL`) and the parameter `start`. `App\Support\AppointmentLink` makes these addresses, because the emails need them too.
  - Never on opening a link: programs that check emails open every link in them. Cancelling is a button inside a `<details>`, moving is a page that shows the old and the new time with one button.
  - Moving keeps the appointment, its length and its price, also when the service changed. It offers the same free times as booking, and the appointment itself is not in its own way: `FindFreeSlots::handle(int $minutes, ?Appointment $moving = null)`.
  - `App\Actions\Scheduling\MoveAppointment` and `CancelAppointment`. What `BookAppointment` does with PostgreSQL's refusal is shared by all.
  - A cancelled appointment keeps its page: it says so, with Book. After the deadline the page has no buttons and says to call. A second tap changes nothing and shows the same page.
  - At most 3 moves an hour per appointment, because each one sends an email. The page then says what the form says after too many bookings.
- **Don't:** ask for a reason; tell on the page who comes; let a cancelled one be booked again.
- **Tests:** moved, also to a time that overlaps its old one; the length stays when the service changed; cancelled, and its time is free again; a second tap; too late; a time taken in between; without a signature, and with that of another appointment; while booking is closed; the limit; in Dutch.
- **Done when:** someone with only the link moves and then cancels an appointment on a phone, without a script.
- **Commit:** `booking: let the booker move or cancel through the link`

### booking-mails: emails about an appointment

- **Tier** medium. **Risk** high: emails leave the building. **After** change-appointment.
- **Asked:** confirmation to both, a calendar file, a link to move or cancel.
- **Read first:** "Emails" above, [recipes.md](../recipes.md#add-an-email), `app/Actions/Scheduling/`, [privacy-and-law.md](../privacy-and-law.md#what-patient-data-needs).
- **Design:**
  - `App\Mail\AppointmentMail` to the booker and `App\Mail\PracticeNotice` to the practice, each for booked, moved and cancelled (`App\Enums\Scheduling\AppointmentChange`). The actions of the calendar send them, so staff get the same later. Who left no email address gets none.
  - The practice's address is `contact.email` of Texts; without it there is no notice. It is also where an answer to the booker's email goes.
  - The address is worked out when the email is sent, not when it is queued, so that the queue holds nothing about a person.
  - Numbers and links follow the language of the email by themselves: on Laravel's `LocaleUpdated`.
  - The booker's email says day, hour, length, price, address, until when it can be changed, and has a button to its page. Not the service, and not who comes. It has a calendar file with it, unless it is cancelled; the page has the same file at `/appointments/{appointment}/calendar`.
  - The calendar file (`App\Support\CalendarFile`) says only the name of the practice, the time and the address, because people share their calendar. Its id is that of the appointment, so a moved one replaces the old one.
  - What a mail server answers often quotes the address. So the error is replaced by one that doesn't, before it reaches the log or `failed_jobs`.
  - Five tries in about an hour and a half. Then `appointments.mail_failed_at` is set, and Today shows the day, the hour, the name and the phone number of whoever has to be called, until the visit starts or a later email gets through.
- **Don't:** remote images, counting who opens it, an email to someone else than these two.
- **Tests:** what each of the six says and never says, also in Dutch; what the queue holds; a refused email; the calendar file, with a comma and two lines in the address; the button in the email opens the page.
- **Done when:** a booking, a move and a cancellation in the browser give six emails in Mailpit, and the button in one of them works.
- **Commit:** `booking: email the booker and the practice`
