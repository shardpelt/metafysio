# Patients

How someone who booked becomes a patient, and how staff find them again. **Built.** Questionnaires before the visit are in [questionnaires.md](questionnaires.md); episodes and notes in [dossier.md](dossier.md).

This follows [adr/0004](../adr/0004-a-booking-is-not-a-patient.md), which the owner hasn't accepted yet (O3 in [QUESTIONS.md](../QUESTIONS.md)). Another answer changes when a patient is made, not what is on these pages.

## From a booking to a patient

1. Someone books on the site. The appointment keeps what was typed, and the page of the appointment says "Not linked to a patient yet".
2. They come. Staff tap **Link a patient** and see who it may be: patients with the same name, date of birth, phone number or email address, the most alike first, with what is the same (`App\Actions\Patients\FindLikelyPatients`). Accents don't count in a name, nor the country in a phone number.
3. Staff choose one, search for another, or tap **New here**. Then the form of a new patient has what was typed at booking, to check with the person: a date of birth can be wrong, and the phone can be a parent's.

Nothing links by itself, however much is the same. A returning patient who books on the site without an account is linked again at that visit, which is one tap. An appointment that staff make from the page of a patient, or as the next visit of one, is linked from the start.

- **A wrong link** is corrected with "Someone else" on the appointment.
- **Someone is in it twice.** Link the visits of one to the other, then remove the empty one. Only a patient without appointments and episodes can be removed; the database holds that too. It leaves a line in the list of erasures, so that a restored backup doesn't bring it back. Erasing a dossier is something else: [dossier.md](dossier.md#erasing).
- **Linking changes nothing else** about the appointment, also not when it was last changed: the reminder goes by that.

## What is kept

Name, date of birth, language, and when there is one: phone, email, and a guardian's name and phone. The date of birth is required, because it tells two people with one name apart. The appointment keeps its own copy of what was typed; a change on the page of the patient doesn't change it. The next appointment starts from the patient's details.

Names, dates and contact details are readable in the database, or nobody could be found. What is said about someone's health is encrypted.

## Finding someone

- By parts of the name in any order, without minding accents, or by at least four digits of the phone number.
- **What someone types is never in an address,** because addresses end up in logs and in the history of the browser. So searching is a `POST`, and the audit log says that the page was opened, not who was looked for.
- At most 20 answers. The list below the search box has everyone, by name.
- Everyone who treats sees every patient, as with the calendar (question P13).
