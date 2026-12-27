# The dossier

What the practice keeps about a patient's treatment. **Built:** complaints, the body chart and episodes. Notes wait on questions P10 and P11 ([QUESTIONS.md](../QUESTIONS.md)).

## Complaints

The practice's own list, by region of the body, under Complaints. The main practitioner and the owner keep it; it says nothing about a person. A complaint that is no longer used is hidden: it stays with the episodes that have it, and isn't offered for a new one. A new name shows in every dossier that has it, so a complaint is corrected, not turned into another one.

Regions are fixed in code (`App\Enums\Dossier\Region`), because each is a shape in the body chart. Sixteen for now, of which the whole body has no shape; how fine they should be is P12. The complaints in the example data are ours, to show how it works.

## Episodes

One course of treatment for one complaint: complaint, side, from when, until when, diagnosis, who referred them, and how many visits an insurer approved. The last two are there for AZV ([azv.md](../azv.md)) and can stay empty.

- **Opened** from the page of an appointment, and then that visit is in it and its day is the first, or from the page of a patient.
- **Choosing the complaint:** tap a region on the body, from the front or the back (`BodyChart.vue`), type a few letters, tap the complaint. It doesn't fill in the side.
  - The list starts with what this practice sees most: the complaint with the most episodes, counted each time, and by name when that is equal. So a new practice starts with a list by name.
  - Typing leaves only what has the letters, the nearest first: names that start with them, then a later word that does, then the rest.
  - The menu with regions stays next to the body. It says which one is chosen, has the whole body, and is the way in for a keyboard and a screen reader, which don't see the drawing.
  - The app only orders the list. What it is, the practitioner says.
- **Which visits are in it** is said on the page of the appointment. The next visit that staff make from there is in the same one, until it is closed. An appointment that someone books on the site is in none until staff say so, as with the patient.
- **How often they came** is counted from the visits that were marked as attended.
- **Closed** by filling in a date. It can be opened again by emptying it. The same complaint two years later is a new episode.
- **Removed** only when no visit is in it. It leaves a line in the list of erasures, so that a restored backup doesn't bring it back: it can hold the diagnosis of someone else, when it was opened in the wrong dossier. Erasing a dossier is something else.

When an appointment is linked to someone else, it leaves its episode. PostgreSQL refuses a visit in an episode of another patient.

## A copy for the patient

"Download the whole dossier" on the page of a patient gives one file with everything the app keeps about them, notes too once they exist: details, episodes, every appointment, and what they answered. It is a page of HTML, because that opens on any phone and prints. The name of the file says nothing about whose it is, but what is in it isn't locked: hand it over in person or in a way the patient chooses, and remove it from the tablet afterwards.

The law gives a month to answer such a request ([privacy-and-law.md](../privacy-and-law.md)). The words around the data are in English, as on the practice side.

## Erasing

At the patient's request, the main practitioner erases the whole dossier: details, episodes, appointments and answers, and notes once they exist. The rows are really gone; there is no trash. The page says what goes, asks for the name to be typed, and offers the copy first.

- **An appointment that is still coming** has to be cancelled first, so that the patient hears about it. The email that says so must have left too: until then nothing can be erased, at most until the visit would have started. When we gave up on that email, after an hour and a half, the page says to call the patient first, and they can be erased.
- **Appointments that were never linked** but have the same email, or the same name and date of birth, are shown first. They stay unless they are linked, because the app can't know whose they are.
- **Contact messages** from the same email address or phone are counted, with a link to remove them: a message belongs to no patient.
- **What stays** is a line in `erasures` and the lines in the audit log: ids, dates and who did it, nothing about the patient.
- **Backups** still have the dossier until they expire. After a restore, `erasures:apply` removes it again ([recipes.md](../recipes.md#restore-a-backup)).
- **What the app can't reach:** the emails that were sent, a copy that was downloaded, and anything on paper.
