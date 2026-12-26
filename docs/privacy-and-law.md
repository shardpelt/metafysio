# Privacy and law

What the law asks, what the app does about it, and what is still missing. Read it before any work that touches a person's data.

Read from the law texts themselves on 21 December 2026. **This is not legal advice: a lawyer confirms it before real patient data goes in** ([QUESTIONS.md](QUESTIONS.md), L1 to L8).

## Who is who

- **The practice** decides what is kept about patients and why. It is responsible for the data, under the law of Aruba.
- **The owner** runs the app for the practice, from the Netherlands. Being able to open patient data, or hosting it, most likely makes the owner a processor under the GDPR (the European privacy law, in Dutch AVG), although the practice itself is not bound by it. So we build to the level of the GDPR.
- **Aruba is getting a stricter law too:** a joint privacy law with an independent authority is being prepared for the Caribbean countries of the Kingdom ([answer of the Dutch government](https://open.overheid.nl/overheid/openbaarmakingen/api/v0/documenten/1de4a03b-25d9-40aa-95c1-02b6de81c46e)). Building to the GDPR now avoids building twice.

## When is it health data?

Earlier than it seems. That someone has an appointment with a physiotherapist already says something about their health: the GDPR counts registration for health care as health data ([recital 35](https://gdpr-info.eu/recitals/no-35/)). So the rules below start with the first real booking, not with the first note.

## The rules, and what the app does

| Rule | Where it says so | What it means here |
|---|---|---|
| Keep records at least 10 years from when each was made, longer if good care needs it. The Dutch 20 years does not apply | Civil Code Book 7, art. 454 | Nothing in a dossier is removed automatically before that |
| A patient can have records destroyed: within 3 months, unless someone else has a considerable interest in keeping them or a law forbids it | art. 455 | Erasure of a whole dossier, old revisions included ([adr/0006](adr/0006-notes-keep-every-version.md)) |
| A patient gets to see the records and a copy, as soon as possible; a reasonable fee for the copy is allowed | art. 456 | Export of the full dossier |
| Nobody outside the treatment sees records without the patient's consent, unless a law requires it. That includes the owner | art. 457 | The owner develops with made-up data and has no login that opens patient data |
| From 12 to 17 a parent or guardian has to agree too | art. 450 | Date of birth at booking; a guardian's name, phone and agreement under 18 |
| Under 12 the parent or guardian acts for the child | art. 465 | The guardian is the contact |
| Medical data only where it can't be avoided | Privacy ordinance, art. 6 | Ask as little as possible; the long questionnaire comes later, and only where it helps |
| The practice, and whoever processes data for it, must secure it | art. 8 | "What patient data needs", below |
| Answer a request to see one's data within 1 month | art. 12 | Export |
| Answer a request to correct data within 2 months | art. 13 | Notes get a new revision; details can be edited |
| A fine of up to 10,000 florin | art. 26 | |
| No general duty to register the database with anyone | | |
| A processor in the EU needs an agreement with the practice, security, a record of what it processes, and tells the practice about a breach. Rules on moving data out of the EU apply | GDPR; [EDPB Guidelines 3/2018](https://dataprotection.ro/servlet/ViewDocument?id=1783), example 7 | The agreement and the breach routine come before the first real booking |

The texts:

- Civil Code of Aruba, Book 7, art. 446 to 468, the medical treatment contract (AB 2001 no. 107): [text on the health inspectorate's site](https://cuatro.sim-cdn.nl/iva/uploads/nbw-boek-7-afdeling-5-de-overeenkomst-inzake-geneeskundige-behandeling-ab-2001-no.107.pdf). It doesn't name physiotherapists. That it covers them is our reading: it applies to anyone who practises a medical profession, in the same words as the Dutch law.
- Privacy ordinance (Landsverordening persoonsregistratie, AB 2011 no. 37): [text of 2011](https://archive.org/download/DWJZ-AB2011No.37/DWJZ-AB2011No.37.pdf), [copy in the current register](https://cuatro.sim-cdn.nl/arubaoverheid2858bd/uploads/0208ab11.037.pdf).

## The practitioner's own duties

From the ordinance on quality in health care (AB 2014 no. 74, [text](https://www.iva.aw/_flysystem/media/landsverordening-kwaliteit-in-de-gezondheidszorg-ab2014-no.74.pdf)). The app doesn't do these, but the site helps with the second one.

- Register the practice with the inspectorate, every year ([news item](https://www.aruba.nu/nieuws/gezondheidszorg/56448/zorgverleners-op-aruba-verplicht-tot-jaarlijkse-registratie)).
- Have a written grievance procedure that clients know about.
- Publish a quality report before 1 June each year.
- Report calamities. Inspectors may look at patient files.

## What patient data needs

Nothing real goes in before the parts it needs are there. **Built** is in the code today; the milestones are in [ROADMAP.md](ROADMAP.md).

| What | State |
|---|---|
| Staff log in with a second factor; no one can sign up | Built |
| Sessions encrypted; errors and logs without the values of a query, or the row that the database refused | Built |
| The public site and booking can't reach patient records, emails carry no health information (tests hold this) | Built, for what exists |
| Security headers | Built |
| Booking closed on the live site until the parts below are there | Built |
| A guardian who agrees for someone under 18; nothing in the form that a visit doesn't need | Built |
| HTTPS only | With the server |
| Health answers and clinical text encrypted with a key of their own | Built, for the contact form and the answers on the booking form and in questionnaires, and the diagnosis and referral of an episode; the rest when it exists |
| That key kept in two places outside the server | Before the first real booking |
| Audit log: who looked at or changed what | Built |
| Encrypted daily backups elsewhere, expiring within 60 days, with the list of erasures right after each new line in it, and a restore that was really tried | Before the first real booking |
| Roles: the owner's login doesn't open patient data, and whoever leaves is out at once | Built |
| A tablet left alone locks itself | Built |
| Privacy page; processing agreement; breach routine; place of hosting decided | Before the first real booking |
| Export of a dossier; erasure that also survives restoring a backup | Built |
| Revisions of notes | Before the first real note |
| A visitor sees only what was booked with an email address that they proved is theirs | Built |

Always:

- **No personal data where it isn't needed:** not in emails beyond what the receiver needs, not in log files, error reports, addresses of pages, queue contents, the browser's storage, or this repository.
- **Made-up data only** in development, tests, screenshots and chats with an AI. Never a copy of the live database.
- **The app flags, the practitioner decides.** Software that decides on a treatment may count as a medical device (question L4).

One thing no code can fix: whoever runs the server can technically read what is on it. The agreement, the separate key and the log make that an exception that shows, not a habit.

## Ads and Facebook

The practice wants to bring people in through Facebook ads. That works without giving Facebook anything about them.

- **No Meta pixel, no Google Analytics, no embedded maps, videos or fonts from elsewhere.** They tell another company who looked at a page about which complaint. The Swedish regulator fined two pharmacies 37 and 8 million kronor for sending such data to Meta through the pixel ([IMY](https://www.imy.se/en/news/administrative-fines-against-apoteket-and-apohem-for-transferring-personal-data-to-meta/)). A test keeps them out ([adr/0005](adr/0005-no-ad-trackers.md)).
- **It costs little:** Meta limits what health sites may send it for ads anyway ([Search Engine Land](https://searchengineland.com/meta-ads-restrictions-health-wellness-campaigns-453094)).
- **We count ourselves:** the link in an ad carries a campaign code, which is stored with the appointment. Facebook adds its own `fbclid` to links; it points to one person, so we don't store it, and the server's access log leaves out what comes after the `?`.
- **No cookie banner:** reading the site leaves no cookie at all, and booking uses only the two that keep its form safe: the session, and a token against other sites.
- **What an ad may say:** an ad may not suggest that the reader has a condition ([Meta's rules](https://transparency.meta.com/policies/ad-standards/objectionable-content/privacy-violations-personal-attributes/)). "We treat back pain" is fine, "Do you have back pain?" is not.
- **WhatsApp** is fine for a question. The link opens an empty chat or a neutral sentence, never the visitor's complaint filled in by us.

## Not checked

- Whether the 10-year rule was changed after 2001, and the owner's exact role under the GDPR: the lawyer (L1, L2).
- The rules that the practitioner's former employer followed for dossiers (P2).
- NEN 7513, the Dutch norm for logging access to patient records, is a useful checklist for the audit log. It isn't law on Aruba.
