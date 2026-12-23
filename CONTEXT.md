# MetaFysio

The website, booking and patient records of one physiotherapy practice on Aruba. These are the words we use in code, on screen and when talking. A word under _Avoid_ means something else here, or is one of two words for the same thing.

## People

**Practice**:
The business: one practice, in one place.
_Avoid_: clinic, company, tenant

**Practitioner**:
A physiotherapist who treats patients here. Each has their own opening hours, time off and calendar.
_Avoid_: therapist, doctor, provider

**Staff**:
Everyone who can log in to the practice side.
_Avoid_: admin, user

**Role**:
What a login of staff may open. There are three: the main practitioner, a practitioner, and the owner.

**Main practitioner**:
The practitioner whose practice it is, and the boss of the other staff. In code: `lead`.
_Avoid_: owner, admin

**Owner**:
The person who builds and maintains this app and decides about the repository. Not the owner of the practice, and not someone who reads patient records.
_Avoid_: maintainer, developer

**Visitor**:
Anyone looking at the public site.

**Booker**:
The person who fills in the booking form. Often the patient-to-be, but also a parent or a partner.
_Avoid_: customer, client

**Patient**:
A person the practitioner treats, from the first visit on. Someone who only booked is not a patient yet.
_Avoid_: client, customer

**Guardian**:
The parent or guardian of someone under 18, who has to agree to the treatment.

**Account**:
What a visitor sees after proving that an email address is theirs, with a link and no password: the visits booked with it. Always optional. Staff have a login too, but we don't call that an account.

## Site

**Specialty**:
Something the practice treats, with a page of its own: "Back and neck", "Sports rehab". It is what an ad links to. Nobody books a specialty.
_Avoid_: service, treatment

**Campaign**:
One ad or post, known by a short code in its link, so the practice sees how many appointments it brought.
_Avoid_: tracking, source, UTM

**Message**:
What a visitor writes in the contact form. It is there until staff has answered it, and belongs to no patient.
_Avoid_: inquiry, ticket, lead

## Booking

**Service**:
What is booked: a kind of visit with a length and a price, such as "First visit" or "Follow-up".
_Avoid_: treatment, product, appointment type

**Opening hours**:
The weekly pattern in which a practitioner can be booked. The site shows those of everyone together.

**Extra hours**:
A stretch on one date in which a practitioner can be booked, on top of the opening hours.
_Avoid_: exception, special hours

**Time off**:
A stretch in which a practitioner, or everyone, can't be booked, whatever the opening hours say: a vacation, a course, a public holiday.
_Avoid_: closure, block, holiday

**Slot**:
A moment at which a service could start. It is worked out when someone looks; it is not a thing that exists.
_Avoid_: timeslot, availability

**Booking**:
The act of making an appointment. The result is an appointment.

**Appointment**:
One service, at one time, for one person, with one practitioner. It is booked, cancelled, attended or missed.
_Avoid_: booking, reservation, session

**Booking question**:
A question of the practice's own on the booking form of a service.

## Intake

**Questionnaire**:
A list of questions the practice wrote, for whoever books a service that has it.
_Avoid_: form, survey

**Intake**:
One questionnaire, filled in for one appointment before the visit. It keeps the words of the questions, so it never changes with the questionnaire.

**Follow-up**:
A question that is only asked after a certain answer to one above it.

**Flag**:
A hint that a rule of the practice puts on an intake: "possible candidate for shockwave". It never decides; the practitioner does.
_Avoid_: result, advice, outcome

**Estimate**:
The price someone sees before booking. Never a promise.
_Avoid_: quote

## Dossier

**Dossier**:
Everything the practice keeps about one patient: details, intakes, episodes and notes.
_Avoid_: file, chart, EPD

**Body chart**:
The outline of a body on which the practitioner taps a region.

**Region**:
A part of the body on the body chart: shoulder, lower back.

**Complaint**:
A kind of problem in the practice's own list, under a region: "frozen shoulder". It belongs to the list, not to a patient.
_Avoid_: condition, disorder

**Episode**:
One patient's course of treatment for one complaint, from the first visit until it is closed. The same complaint two years later is a new episode.
_Avoid_: case, complaint, treatment

**Diagnosis**:
What the practitioner or the referring doctor concluded for one episode.

**Note**:
What the practitioner writes about one visit, within an episode.

**Revision**:
One version of a note. A correction adds a revision; the earlier ones stay readable.

## Records

**Audit log**:
Who looked at or changed which record, and when.

**Export**:
A full copy of a dossier, for the patient.

**Erasure**:
Removing a patient's dossier at their request, old revisions included.
_Avoid_: delete, deactivate

**Grievance**:
A complaint about the practice itself. The practice must have a procedure for it.
_Avoid_: complaint

## Insurance

**AZV**:
Aruba's public health insurer (Algemene Ziektekostenverzekering).

**Referral**:
A doctor's letter that sends a patient to the practitioner for one episode.

**Approval**:
AZV's permission, asked beforehand, for a number of visits in one episode. In Dutch: machtiging.
_Avoid_: authorisation

**Claim**:
A request to AZV to pay for visits.
_Avoid_: invoice, declaration
