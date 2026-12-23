# What the practice needs

What the app has to do, for whom, and who said so. How it is built is in [ARCHITECTURE.md](ARCHITECTURE.md), the order in [ROADMAP.md](ROADMAP.md), the words in [CONTEXT.md](../CONTEXT.md).

This page was written on 2026-12-22 from everything known until then: the owner's notes of a first planning talk and a voice note (21 December 2026), and the practitioner's side: a mockup, a logo and a message. Those sources are no longer needed. What is not on this page, we don't know.

Each point says where it comes from:

- **asked**: the owner or the practitioner's side asked for it;
- **needed**: a law asks for it ([privacy-and-law.md](privacy-and-law.md)), or patient data can't be kept safely without it;
- **advised**: our advice, waiting for a yes. Build it this way until someone says otherwise.

## The situation

A friend of the owner is a physiotherapist and starts his own practice on Aruba. It is a private practice at first; a contract with the public insurer AZV may come later. At a former workplace he used a patient-record program that he found poor, and he was surprised that one could be made to measure.

The owner is a web developer who works with Laravel, Inertia and Vue every day, builds the app alone, from the Netherlands, and looks after it for the long term. So the app has to stay small, cheap to run and easy to come back to after months away.

## Who uses it, and where

| Who | Where they are | What they want |
|---|---|---|
| Visitor | On a phone, often inside the Facebook app after tapping an ad, on a mobile connection | To know whether this practice treats their problem, what it costs, and to book |
| Booker | The same phone, a minute later | An appointment without making an account |
| Practitioner | An iPad in the treatment room, minutes between two patients; a computer after hours | The next patient's history at a glance, and notes written before the next one comes in |
| Patient | At home, weeks later | To move an appointment, or book the same thing again |
| Owner | The Netherlands, now and then | To change the app without ever seeing a patient's record |

## The idea behind it

The practitioner's side put it like this (translated from Papiamento, December 2026): "Perhaps you can have it make a backend that is really useful for the physio to handle clients, and options to customise the form to book appointments. The site should really be built around booking, to link people to it from Facebook ads."

So the site has one job: bring someone from an ad to an appointment. Everything else on it helps with that or goes ([adr/0003](adr/0003-booking-first.md)).

## Public site

- Shows the practice, what it does and what it offers. (asked)
- A page for each specialty, which an ad can link to, with the price, what a first visit is like and a button to book. (advised, from the wish to link ads to the site)
- Services with their length and price. (asked)
- Practical information: address, opening hours, phone, and a way to ask a question. (asked)
- A contact form that reaches the practitioner, with a hidden field that catches spam robots. (asked) People write about their health in such a form, so the message is kept in the practice side and the email only says that there is one. (advised)
- Several languages. (advised) English, Dutch and Papiamento, in the spelling of Aruba (asked by the owner), are built; Spanish waits for the practitioner ([QUESTIONS.md](QUESTIONS.md)).
- Fast, readable and complete without JavaScript, because of where visitors come from. ([adr/0002](adr/0002-public-pages-without-javascript.md))
- Found by Google and shown well when shared: real HTML, a title, a description, a picture. (asked)
- Privacy page, and the practice's grievance procedure. (needed)
- No trackers and no cookie banner. ([adr/0005](adr/0005-no-ad-trackers.md))

## Booking

- Choose a service, then a day out of only the days that have room, then a free hour. No login, the way a barbershop does it. (asked)
- Free times follow from the practice's own schedule, automatically. (asked)
- The practitioner decides what else the booking form asks, per service. (asked)
- The form stays short: who comes (name, date of birth), how to reach the booker (email, phone), and the practice's own questions. A long questionnaire comes after booking, by link. (advised; see "What other systems do")
- Date of birth is asked, and under 18 a guardian's name, phone and agreement. (needed)
- The price is shown as an estimate before confirming. (asked)
- A confirmation by email to the booker and to the practitioner. (asked) The practitioner's one says that there is a booking, not for what complaint. (needed)
- Move or cancel through a link in the email, until a deadline that the practice sets. (advised; the owner asked for rescheduling as part of accounts)
- A reminder by email the day before. (asked: the owner planned a queue for "confirmation emails and reminders")
- The practitioner sees how many appointments each ad brought. (advised, instead of a Facebook tracker)
- The app never tells a booker whether someone is already a patient. (needed)

## The practice side: appointments and clients

- A calendar of the day and the week, on a tablet and a computer. (asked: "handle clients")
- Add an appointment for someone who calls; move, cancel, mark as attended or missed. (advised)
- Time off, with a list of the appointments that are in the way. (advised)
- More than one practitioner, probably two. Each sets a weekly pattern of days and times, and in a month blocks or adds days; only those times can be booked. (asked)
- The booker can choose a practitioner and then sees only their times; it starts at "Doesn't matter". (asked) Then whoever has the fewest appointments that day gets it, and there is no choice while there is only one. (advised)
- Who does which service. (advised)
- A list of patients, with search, and per patient everything about them in one place. (asked)
- The main practitioner is the boss of the other staff: only he and the owner change the site, such as its texts. (asked)
- An appointment made online is linked to a patient by staff, at the first visit. ([adr/0004](adr/0004-a-booking-is-not-a-patient.md))

## Intake

- Booking, or the link after it, asks what the complaint is, with questions that follow from the answers. (asked)
- The practitioner makes his own questionnaires, per complaint. (asked) His example: for erectile dysfunction, certain answers mean the shockwave machine suits this patient, other answers mean it doesn't.
- Simple rules, "this answer gives that flag", are data that the practitioner can edit. Anything more complicated stays with the owner. (asked)
- The app flags "possible candidate, the physio confirms". It never decides on a treatment. (asked)
- The answers end up in the patient's dossier. (asked)

## Dossier

What a visit looks like on the tablet: log in, open the next patient, tap the shoulder on the body chart, type three or four letters and pick the complaint, write notes while treating, done.

- Opens on the day's patients, the next one first. (asked)
- An outline of the body; tap a region to get its list of common complaints, which filters while typing. (asked)
- Free notes during the visit. (asked)
- The history per complaint, over years. A patient's dossier keeps growing. (asked)
- A note is never silently overwritten; earlier versions stay readable. (needed)
- A copy of the full dossier for the patient, and full erasure on request. (needed)
- The practitioner logs in with a second factor, and a tablet left alone locks itself. (needed)
- Every look at and change to a dossier is logged. (needed)
- Notes are structured along the KNGF guidelines (the Dutch physiotherapists' association), which AZV checks dossiers against. (advised; [azv.md](azv.md))

## Accounts for patients

- Saved details, past visits, book the same thing again, move an appointment. (asked, as optional)
- Booking works without an account and with one. (asked)
- Someone who came before and then makes an account sees the earlier visits in it. (asked)
- An account has no password: the patient logs in through a link in an email. (advised)

## AZV

Only once the practitioner has a contract: AZV's forms, its dossier format, and what it needs to approve and pay. The owner expects this to be the one big change after launch, and takes it on. (asked) What we know is in [azv.md](azv.md).

## What the practitioner changes himself

Everything that changes is data, not code. (asked)

| He does it himself | The owner does it |
|---|---|
| Logo, texts, address, opening hours | New kinds of pages or screens |
| Services, prices, specialties | Rules that need more than "this answer gives that flag" |
| Complaints per region | Anything about AZV |
| Questionnaires, their questions and simple flags | |

As a fallback for small changes to the app itself, he could one day use an AI assistant on this repository. (asked, as an idea) The rules and tests here are written with that in mind.

## What other systems do

Looked up on 21 December 2026.

- **Jane**, a large platform for physiotherapists, makes new patients create a username and password to book. It advises keeping the required booking fields to a minimum and sending the intake form with the confirmation. ([guide](https://jane.app/guide/chapter-5-patient-experience), [booking tips](https://jane.app/blog/online-booking-made-easy-tips-to-enhance-the-client-experience))
- **Intake:** forms go out by themselves after a booking, and the answers land in the patient's record. ([Jane](https://www.jane.app/features/intake-forms))
- **Body charts:** Cliniko offers several charts per note that you draw on with a stylus, a finger or a mouse. ([Cliniko](https://www.cliniko.com/blog/news/body-charts-are-here/)) Ours is a chart you tap, with a list of complaints behind each region. That is more structured, so a complaint can be followed over years.
- Buying one of these instead was weighed and turned down: [adr/0001](adr/0001-our-own-app-on-laravel.md).

## Not in the plan

Nobody asked for these. Leave them out, and don't prepare for them: a phone app, video visits, chat with patients, paying online, a newsletter, more than one practice, advice to patients by an AI. Whether invoices or receipts are needed is an open question ([QUESTIONS.md](QUESTIONS.md)).
