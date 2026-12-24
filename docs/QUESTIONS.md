# Open questions

What we don't know yet, by who can answer it. Nothing here stops the work that [WHATS-NEXT.md](WHATS-NEXT.md) lists as next; the last column says what we build on until there is an answer.

**When one is answered:** write the answer in the document it belongs to (the last lines of this page say which), change what was built on the assumption, and delete the row. Numbers are never used again.

**Asking the owner:** one question at a time, with your recommended answer and the reason, then wait. The questions for the others go through the owner, who can copy a whole table into a message.

## The owner

| | Question | Why it matters | Until then |
|---|---|---|---|
| O3 | Someone who booked becomes a patient only when staff links them at the first visit? | Shapes the tables | Yes: [adr/0004](adr/0004-a-booking-is-not-a-patient.md) |
| O4 | No Facebook pixel; count appointments per ad with our own code? | The practitioner may expect Facebook's own numbers | Yes: [adr/0005](adr/0005-no-ad-trackers.md) |
| O5 | The booking form is a plain page like the rest of the site; Vue only on the practice side? | You work with Inertia daily and may prefer one way for everything | Yes: [adr/0002](adr/0002-public-pages-without-javascript.md) |
| O6 | At which host does the live site run, and with which second company are its backups? | Needed before the site can go live | One small server in the EU; the demo already goes that way ([recipes.md](recipes.md#put-the-demo-online)) |
| O7 | One practice, for good? | Making it fit several practices later is a rebuild | Yes: [adr/0007](adr/0007-one-practice.md) |
| O8 | Add Laravel Boost to the development tools? It gives AI agents the documentation of the installed versions | Laravel 13, Inertia 3 and Pest 5 are newer than what some models know | Not added. It writes its own guideline files, so look at those first |

## The practitioner

| | Question | Why it matters | Until then |
|---|---|---|---|
| P1 | Will you keep patients' health data in this app from the start, or first only bookings? | Decides how much of the safety work comes first | The dossier comes in a later release |
| P2 | What rules did your former employer follow for dossiers? And what exactly was poor about their program? | Tells us what the dossier must do better | |
| P3 | Is Spanish needed too, next to English, Dutch and Papiamento? Who can write or check it? | A poor translation costs trust | No Spanish |
| P4 | Which web address? Is the name MetaFysio free: domain, chamber of commerce, another practice? | Needed before the site can go live, and before anything is printed | Candidates of the practitioner, free on 22 December 2026 by their own check, none registered yet: metafysio.com, metafys.io, metafysio.aw, with info@ as the email address. We write metafysio.com where an example needs one |
| P5 | Which services, how long, what price? May the prices be on the site? | The heart of the booking | Three made-up services |
| P6 | Opening hours? Time between two appointments? How soon before, and how far ahead, may someone book? Until when can they cancel, and does a missed visit cost money? | The rules for free times | 15-minute steps, at least 4 hours ahead, at most 60 days ahead, no time in between. The booker moves or cancels it until 24 hours before |
| P7 | Which specialties do you want ads for, and which are you certified for? Are the promises in the mockup right ("results last longer than the session", slipped discs, stroke, dry needling)? | It becomes public under your name | The mockup's texts, on a site that search engines can't list |
| P8 | What do you want to ask someone who books, per service? | The booking form's own questions | "What can we help you with?", not required |
| P9 | Your questionnaires. For the shockwave one: which answers make someone a candidate, which rule it out? | Intake and flags | None |
| P10 | Notes: free text, or fixed parts such as SOEP (what the patient tells, what you find, what you conclude, the plan)? | The shape of a note, and what AZV may check later | Free text |
| P11 | Do photos, letters or scans belong in the dossier? | Files need their own storage, encryption and backup | No files |
| P12 | The body chart: front and back? How fine? Which complaints belong to which region? | The heart of the dossier | Front and back, sixteen regions, and a list of complaints of our own as an example |
| P13 | Will there be a receptionist? May practitioners see each other's appointments, and later each other's dossiers? Does each have a room? | Who may see what, and whether two visits can overlap | Two practitioners, says the owner. They see each other's calendar, and treat at the same time, each in a room. No receptionist |
| P14 | How do patients pay? Do they need a receipt or an invoice for their own insurer? Do you sell sets of visits? | Nobody mentioned it yet, and it could be a part of its own | Not in the plan |
| P15 | WhatsApp for questions: which number, and who answers? | The site's second button | |
| P16 | The logo as a vector file (SVG), photos of the practice, and your own texts? | See [design/site.md](design/site.md) | The logo as it was in December 2026, cut out of its JPEG |
| P17 | In which language do you want the practice side? | It is only for you; one language keeps it simple | English |
| P18 | What do you use now for appointments and notes? Does anything have to move over? What do other practices on Aruba use? | A move is work of its own | Start empty |
| P19 | Do you visit patients at home? | Travel time changes the free times | No |
| P20 | When does the practice open? | Sets the pace | |
| P21 | After how many minutes without a touch should the tablet lock? | Short is safer, long is easier during a treatment | Ten |

## AZV

Only when a contract comes near.

| | Question |
|---|---|
| Z1 | What does a file with claims look like, and which checks does the portal do? |
| Z2 | Is there an API, or only the web portal? |
| Z3 | What exactly has to be in a request for approval? |
| Z4 | Is there a new contract with the physiotherapists' association (AVF), and what does it say? |

## A lawyer

Before the first real booking, except L4.

| | Question | Until then |
|---|---|---|
| L1 | What is the owner's role under the GDPR, and what must be in the agreement between the practice and the owner? | The owner is a processor |
| L2 | Does the rule of 10 years still stand (our text is from 2001), and does this part of the law cover physiotherapists? | Yes to both |
| L3 | How long may a booking be kept that never led to a treatment? | Six months after its date, then it is removed |
| L4 | Does a questionnaire that flags someone as a possible candidate for a treatment count as a medical device? Before the first flag | It only gives a hint, and the practitioner decides |
| L5 | What must the site show: registration, the grievance procedure, a privacy text? | All three |
| L6 | Is a tick by the guardian in the booking form enough, or is a signature needed at the first visit? | A tick, confirmed by staff at the first visit |
| L7 | May the records be kept on a server in the EU? | Yes, with the agreement of L1 |
| L8 | How long do we keep the log of who opened or changed what? | Five years |

## Where the answers go

Needs and wishes: [REQUIREMENTS.md](REQUIREMENTS.md). Law and data: [privacy-and-law.md](privacy-and-law.md). AZV: [azv.md](azv.md). A choice between ways to build it: a record in [adr/](adr/README.md). A new word: [CONTEXT.md](../CONTEXT.md).
