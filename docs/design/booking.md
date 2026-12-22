# Booking

How someone gets from an ad to an appointment, and how the practice keeps its calendar. **Designed, not built.** When a part is built, this page says how it works now, and its card goes.

It keeps health data, so it goes live only after the safety work that [ROADMAP.md](../ROADMAP.md) lists with it.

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

All of it works without a script. A choice is a link or a radio button, and what depends on a choice (the hours of a day, the guardian) is shown with CSS. The server checks everything again.

## For the practice

- **Calendar:** a day and a week, on the tablet and on a computer. An appointment shows the hour, the name and the service; tapping it shows the rest, with the answers.
- **Appointments by phone:** staff may choose any time, also outside opening hours and at short notice. Only an overlap is refused. Email and date of birth may be missing.
- **The next visit:** from an appointment, make another one for the same person, with the details filled in. Patients come back weekly, so this is the button used most.
- **Move, cancel, attended, missed.** The booker gets an email about a move or a cancellation.
- **Time off** over existing appointments is allowed. It shows which ones are in the way, to move or cancel them one by one.
- **Per campaign:** how many appointments came, how many were attended.

## Free times

Worked out when someone looks, never stored.

A start is free when all of this is true:

- it lies on a step of 15 minutes counted from the start of a block of opening hours;
- the whole service fits before that block ends;
- it is at least 4 hours from now, and at most 60 days ahead;
- it touches no time off and no appointment that isn't cancelled. Ending at ten and starting at ten is not touching.

The three numbers are in `config/practice.php` until the practice wants to change them itself; its own numbers are question P6 in [QUESTIONS.md](../QUESTIONS.md). Opening hours are clock times on Aruba; the comparison is done in UTC.

## Two people, one time

Between looking and booking someone else may take the hour. Three layers:

1. The page shows only free starts.
2. The form's check asks for the free starts again.
3. PostgreSQL refuses an appointment that overlaps another. This one also holds when two requests arrive at the same moment, and for staff:

```sql
ALTER TABLE appointments ADD CONSTRAINT appointments_do_not_overlap
EXCLUDE USING gist (tstzrange(starts_at, ends_at) WITH &&) WHERE (status <> 'cancelled');
```

Tried on PostgreSQL 18: two that touch are accepted, an overlap is refused with error `23P01`, and a cancelled one frees its time. The booker then reads "Someone just took this time" above the hours that are left, and what was typed is still there.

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
| Answers to the practice's questions, encrypted | So the practitioner can prepare. Each with the question as it was then |
| Language | Emails in the same language |
| Campaign code | Counting |

Not asked: address, gender, identity number, insurer, doctor. The dossier asks for what it needs, when it needs it.

A booking that never led to a treatment is removed six months after its date (question L3). One that did belongs to the dossier.

## Emails

| Email | To | Says | Never says |
|---|---|---|---|
| Confirmation, move, cancellation, reminder | booker | Day, hour, address, length, price, the link | Answers. The subject doesn't name the service, because a phone shows subjects on its lock screen |
| New, moved or cancelled appointment | practice | Day, hour, and a link to the calendar | Name, answers |

The link in an email is signed and works until the visit starts. It opens a page with the day, the hour and the address, and nothing about the person. Emails go through the queue, in the booker's language, and a failed one shows on the practice's page for today.

## Cases to get right

- **The email address has a typo.** The confirmation on the screen has everything, and the phone number of the practice. Staff see the phone number that was given.
- **Someone books for a child or a partner.** The form asks who comes, and separately how to reach you.
- **The same person books twice.** Allowed, and both show in the calendar. The app says nothing about the first one to the booker.
- **The button is tapped twice.** The second request overlaps the first and is refused by the database; if name, start and email are equal, it shows the first one's confirmation.
- **A service is hidden or changed** while someone fills in the form: hidden means it can't be booked any more, and a new length is checked again.
- **Someone books from another timezone:** always Aruba time, and it says so.
- **The practitioner is ill:** time off for today, then call or email from the list of appointments in the way.
- **A robot fills in the form:** a hidden field that people don't see, and limits per hour. A code by email only if that turns out not to be enough.

## Left out on purpose

Until the practice asks: a waiting list, series of appointments, group lessons, paying online, messages by SMS or WhatsApp, and a link with Google's or Apple's calendar. That last one would copy patients' names to another company; if it is asked for, it gets times without names.

## Cards

What the parts of a card mean, and the checks and stop rules that hold for every card, is in [the brief skill](../../.claude/skills/brief/SKILL.md). In this order; a finished card is deleted here.

### hours: opening hours and time off

- **Tier** medium. **Risk** low.
- **Asked:** "Availability should be automatic from his schedule."
- **Read first:** the Service slice ([codestyle.md](../codestyle.md#2-the-example-to-copy)); "Time, money, ids" in [ARCHITECTURE.md](../ARCHITECTURE.md#time-money-ids).
- **Design:**
  - `opening_hours`: UUID, `weekday` (small integer, 1 is Monday, 7 is Sunday), `opens_at` and `closes_at` (`time`), `timestampsTz`. Checks in the table: weekday from 1 to 7, closing after opening. Model `App\Models\Scheduling\OpeningHour`.
  - `time_off`: UUID, `starts_at`, `ends_at` (`timestampTz`), `note` (nullable), `timestampsTz`. Check: the end after the start. Model `App\Models\Scheduling\TimeOff` with `$table = 'time_off'`.
  - One page, `practice/hours/Edit.vue`: per weekday its blocks (from, until), with buttons to add and remove one; under it the coming time off, with a form to add and a button to remove.
  - `PUT practice/hours` sends the whole week. `OpeningHoursRequest` refuses a block that ends before it starts and two that overlap on one day. The action `App\Actions\Scheduling\SaveOpeningHours` replaces all rows in one transaction.
  - Time off is typed in Aruba time and stored in UTC: `POST practice/time-off`, `DELETE practice/time-off/{timeOff}`.
  - The contact part of the home page shows this week instead of the text `contact.hours`, which goes from `config/texts.php`: one place for the hours.
  - Seeder: Monday to Friday, 8:00 to 12:00 and 13:00 to 17:00.
- **Tests:** a week is saved and shown again; the two refusals; time off typed as 09:00 is stored as 13:00 UTC.
- **Commit:** `scheduling: opening hours and time off`

### records-key: a key of its own for health data

- **Tier** medium. **Risk** high: a mistake here makes records unreadable.
- **Asked:** "Encryption."
- **Read first:** [adr/0006](../adr/0006-notes-keep-every-version.md).
- **Design:** `RECORDS_KEY` in `.env`, read in `config/practice.php` as `records_key`. In `AppServiceProvider`: `Model::encryptUsing(…)` with an `Illuminate\Encryption\Encrypter` made from it, so every `encrypted` cast uses it. No key means an error when something is encrypted, never a silent fall back to `APP_KEY`. `.env.example` says how to make one (`php artisan key:generate --show`); `tools/cloud-setup.sh` makes one; `phpunit.xml` has a fixed one.
- **Tests:** what is stored can't be read with `APP_KEY`; without a key saving fails with a message that says what to do.
- **Commit:** `records: health data has a key of its own`

### appointments: the appointment, never two at once

- **Tier** medium. **Risk** medium. **After** `records-key`.
- **Asked:** "Date picker that only shows days with free slots, then the free hours."
- **Design:**
  - The enum `App\Enums\Scheduling\AppointmentStatus`: `Booked`, `Cancelled`, `Attended`, `Missed`, stored as lower-case text.
  - `appointments`: UUID; `service_id`; `starts_at`, `ends_at` (`timestampTz`); `status`; `price` (`decimal(8,2)`, nullable); `name`; `date_of_birth` (nullable); `email` (nullable); `phone` (nullable); `guardian_name`, `guardian_phone` (nullable); `locale`; `campaign` (40 characters, nullable); `answers` (`text`, cast `encrypted:array`, a list of question and answer); `timestampsTz`. An index on `starts_at`, and the constraint from "Two people, one time".
  - Model `App\Models\Scheduling\Appointment`, `@property`s documented, with the scope `standing`: not cancelled. `answers`, `email` and `phone` are `#[Hidden]`, so a page gets them only when it asks for them by name.
  - A factory with the states `cancelled` and `at(string $localTime)`. The seeder makes a few for this week and the next, with made-up people.
- **Tests:** an overlap is refused by the database, touching is fine, a cancelled one frees the time; answers are unreadable in the table.
- **Commit:** `scheduling: appointments that can't overlap`

### slots: free times

- **Tier** medium. **Risk** medium. **After** `hours` and `appointments`.
- **Design:**
  - `config/practice.php`: `booking` with `step_minutes` 15, `notice_hours` 4, `days_ahead` 60.
  - `App\Actions\Scheduling\FindFreeSlots`, `handle(Service $service): array`: from the local date (`Y-m-d`) to a list of `CarbonImmutable` starts, in order; a day without room is not in it. Three queries whatever the number of days: opening hours, time off, appointments.
- **Tests:** one dataset with a row per rule of "Free times", at a fixed moment: before opening, over lunch, the last start that fits, too soon, too far, against an appointment, against a cancelled one, in time off that starts halfway a block, a day that is full.
- **Commit:** `scheduling: work out the free times`

### booking-form: from a service to an appointment

- **Tier** large, or medium with a review by large. **Risk** high: the first form that takes personal data from the public. **After** `slots`.
- **Asked:** "Works without login (barbershop style)."
- **Design:**
  - `routes/booking.php`, required from `routes/web.php` with the same language prefix as the site but with a session, names `booking.`: `GET book` (services), `GET book/{service}` (times), `GET book/{service}/details?start=…`, `POST book/{service}`, `GET appointments/{appointment}` (confirmation; signed).
  - Controllers in `App\Http\Controllers\Booking`, pages in `resources/views/site/booking/`, in the site's layout. The Book button (`resources/views/components/site/book-button.blade.php`) now goes to `book`, or on a specialty's page straight to the times of its service, and the text of step 1 in `config/texts.php` says so.
  - `BookingRequest`: `starts_at` must be one of `FindFreeSlots`; under 18 on the day of the visit needs the guardian; a filled hidden field answers as if all went well and stores nothing.
  - The action `App\Actions\Scheduling\BookAppointment`, `handle(Service $service, CarbonImmutable $startsAt, array $details): Appointment`: copies length and price, inserts, and turns PostgreSQL's `23P01` into `App\Exceptions\TimeTaken`. Staff's calendar uses the same action later.
  - Limits on the `POST`: 5 per hour per email address, 30 per hour per internet address. Not lower, because many phones on one mobile network share an address.
  - `tests/Guards/RoutesTest.php`: names that start with `booking.` are open to everyone, like `site.`.
- **Tests:** the whole path; each refusal; the time is taken between looking and booking; the page says the same to someone who is a patient already (later, when there are patients).
- **Done when:** the path works on a phone's screen in a browser with JavaScript switched off, in every language.
- **Commit:** `booking: book a free time without an account`
