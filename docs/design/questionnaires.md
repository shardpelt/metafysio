# Questionnaires

What the practitioner wants to know before a visit, asked after booking. **Built,** except flags: those wait on questions P9 and L4 in [QUESTIONS.md](../QUESTIONS.md).

## Making one

- The main practitioner and the owner make them, under Questionnaires. A name for staff, and questions of the same kinds as on the booking form ([booking.md](booking.md#the-practices-own-questions)), at most forty.
- **A service says which one goes with it,** or none. Several services can use the same one.
- There is no delete: a questionnaire that no service uses goes to nobody.

## Filling it in

1. The page after booking has the button "Answer the questions", and the confirmation and the reminder say that there are some. No email says which: a phone shows it on its lock screen.
2. The questions are on a page of their own, behind the same link as the appointment, in the language of the booker. The page doesn't say who comes or for what.
3. It is sent once. **Nobody can read the answers back there,** also not the booker, because links are forwarded and inboxes are shared. What was forgotten is told at the visit. Whoever sends them again reads that the first ones stay. Only the browser that sent them hears it when both are the same (a second tap), because anyone else could find the answers by guessing.

The link stops when the visit starts. Someone who doesn't fill it in can come just the same; the appointment then says to staff that it isn't filled in. Half of it is never kept: what has to be answered is asked again on the same page.

## What is kept

An intake belongs to one appointment, and through that to a patient. It has the name of the questionnaire, and each answer with the words of its question, as the person read them, encrypted. So a questionnaire can be changed at any time without versions: what was answered stays as it was. The order of the questions is kept, what was skipped isn't.

Staff read it on the page of the appointment. The page of the patient says at which visits there is one.

## Not built

- **Flags** ("this answer gives that flag"). The rule will be data at a question, and the intake will keep the words of the flag, as it does with the question.
- **Staff filling it in** with someone who couldn't.
