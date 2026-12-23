---
status: accepted (owner, 2026-12-23)
---

# The site is built around booking, and released in steps

The practitioner's side suggested building the site around booking, to send people to it from Facebook ads. We agree, and it changes the order of the work. One goal per page, a Book button always in reach, and a page per specialty that an ad can land on. The first plan had the site, booking, emails and intake in one release, then the dossier, then AZV. Now it is: the site, booking, clients with intake, the dossier, accounts, AZV ([ROADMAP.md](../ROADMAP.md)).

The site can go live first, with Call and WhatsApp buttons. It keeps nothing about anyone, so it needs none of the safety work, and ads can start while booking is being built. Booking does need that work, because an appointment with a physiotherapist is health data already: encryption, audit log, tested backups and an agreement come with booking, not with the dossier.

Considered:

- **Booking through a form that opens WhatsApp**, as in the first mockup. No free times to choose from, double bookings by hand, and what people write about their health ends up with Meta.
- **A ready-made booking tool** inside the site. Another company with the health data, and no line to the dossier later.
- **A quickly generated back end.** Fine for a demo. For patient records the hard parts are the ones a demo doesn't show: who may see what, what is logged, what comes back after a backup is restored.
