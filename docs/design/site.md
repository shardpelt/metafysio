# The site: look and pages

What the public site looks like, which pages it has and why, and the cards of what comes next. Why it runs no script is in [adr/0002](../adr/0002-public-pages-without-javascript.md); why it is built around booking in [adr/0003](../adr/0003-booking-first.md).

## Where the look comes from

Two files in this folder, made for the practice in December 2026 and kept as they came:

- [mockup-2026-12.html](mockup-2026-12.html): one page, to open in a browser. "A potential starting point", not a decision.
- [logo-2026-12.jpg](logo-2026-12.jpg): the logo so far. "Subject to change still."

## The look

- **Name:** MetaFysio. The logo writes it METAFYSIO, black and teal, with an F that is half of each.
- **Headlines:** Inter at its heaviest, capitals, tight. Everything else is Inter in normal weight and size. One font file, served by ourselves.
- **Shape:** white cards with a thin line and large rounded corners on a very light grey-green page; one blob of teal running into mint, with a figure seen from the back.
- **Voice:** short, direct, a little playful. "Move beyond pain." "Bon bini. Bon kuido."
- **Light only.** The mockup had a dark version with a button. The site has none; the practice side follows the device.

The colours are in `resources/css/app.css`. The mockup's two brand colours are too pale to read as text on a light page, so each has a darker twin:

| Name | Value | For | Contrast on the page |
|---|---|---|---|
| `teal` | `#5fa8b3` | surfaces with dark text on them | 2.5 to 1: never for text |
| `mint` | `#8fc4a8` | surfaces with dark text on them | 1.9 to 1: never for text |
| `teal-strong` | `#2b7a86` | text and links | 4.7 to 1 |
| `mint-strong` | `#3f8f6d` | large text only | 3.7 to 1 |
| `foreground` | `#0b0d0d` | text; on `teal` it reaches 7.2 to 1, on `mint` 9.9 to 1 | |
| `muted-foreground` | `#55605f` | text that matters less | |
| `destructive` | a red | what went wrong | 5.0 to 1 |
| `ring` | `teal-strong` | the ring around what has the focus | 4.7 to 1 |

## What we keep from the mockup, and what we change

Kept: the big headline, one goal for the whole page, the bar at the bottom of a phone with Call and Book, the three steps, the six specialties, the tone.

Changed:

| In the mockup | Here | Why |
|---|---|---|
| The booking form opens WhatsApp with name, problem and message | Free times and a real appointment; until then a WhatsApp link with a neutral sentence | [adr/0003](../adr/0003-booking-first.md) |
| Parts stay invisible until a script fades them in | Everything is there from the start | In Facebook's own browser a script can fail, and then the page is empty |
| Teal text | `teal-strong` | Readable in sunlight |
| A moving band of words | Left out | It made the page wider than a phone's screen, and it moves without saying much |
| English, with a few words of Dutch and Papiamento | Every text in every language | Who the ads are for |
| "What we fix", "results last longer than the session", "24h reply on bookings" | Left out until the practitioner confirms them; the other words are stand-ins too (P7 in [QUESTIONS.md](../QUESTIONS.md)) | It is a promise about health, made in the practitioner's name |

## The logo

The site and the practice side show the logo as it is now, cut out of the JPEG: `public/mark.webp` (the drawing), `public/wordmark.webp` (the name), `favicon.ico`, `apple-touch-icon.png` and `share.jpg` (1200 by 630, for a shared link). When the final one comes, replace those five files. The first three load with every page: together at most 32 KB, and the first two no larger than three times the size at which they show.

What the final one still needs (P16):

- **A vector file** (SVG). What we have is a JPEG of 2000 by 1117 pixels, so ours is sharp up to about 545 pixels wide.
- **A simple version** for a browser tab. At 16 pixels the brain and the vertebrae turn into a smudge.
- **A version for a dark background,** because META is black. Until then the practice side writes the name as text.
- **One set of colours.** The logo's blue and green are stronger than the mockup's teal and mint. Which one leads?
- **The rights.** If a program or a stock library made (part of) the drawing, check that the practice may use it as its brand, and register it.

## Found and shared

- **A shared link** shows `public/share.jpg` with the title and the text of that page. A specialty has its own text, so a link to it tells what it is about.
- **The site map** (`/sitemap.xml`, named in `/robots.txt`) has the pages worth finding, in every language. An appointment and the free times are never in it, and tell search engines to leave them out.
- **The practice as data** is on the home page (`components/site/business.blade.php`): name, phone, address, and the hours when anyone is there. Search engines use it for the box beside the results. It has the form of a script element, but a browser runs none of it.
- **After going live** the owner gives the site map to Google Search Console, and the practitioner claims the practice in Google Business Profile. That second one decides most of what people on the island see when they search.

## Pages

| Page | Address | State |
|---|---|---|
| Home | `/{locale}` | Built |
| Specialty | `/{locale}/specialties/{slug}` | Built |
| Booking | `/{locale}/book/…` | Built: [booking.md](booking.md) |
| Contact form | `/{locale}/contact` | Built, closed as long as booking is |
| Privacy, grievance procedure, rules for cancelling | `/{locale}/privacy` and so on | Wait for texts (L5, P6) |
| Something isn't there, or went wrong | any | Built |

**Home,** from top to bottom: headline with the Book button; what we treat; how it goes, in three steps; the way we work; services and prices; address, hours and contact. What the practice left empty isn't there: without a phone number there is no Call button.

**Book** goes where `components/site/book-button.blade.php` says: to the list of services, or on a specialty's page straight to the times of its service. While booking is closed ([booking.md](booking.md)) it opens WhatsApp with a neutral message, or else the phone; when the practice has neither, there is no Book button.

**A specialty** is where an ad lands, so it stands on its own:

1. The problem as a headline, as a statement. Never a question to the reader: Meta refuses ads that suggest someone has a condition ([privacy-and-law.md](../privacy-and-law.md#ads-and-facebook)).
2. What we do about it, in a few sentences.
3. What a first visit costs and how long it takes, with the Book button. On a phone these are in view without much scrolling.
4. What happens in a first visit.
5. Where the practice is.

The practice writes the first two (name, summary, text) under **Specialties**, picks the visit whose price is shown, and copies the page's address for the ad from there. The address is made once from the first name in the main language and stays when the name changes, because ads keep pointing to it. For the same reason a specialty can be hidden but not removed. The example data has the mockup's six.

**The contact form** asks a name, a phone number or email address, and a question of at most 2000 characters. People write about their health in such a form, so the page asks to keep that for later, the text is stored encrypted, and the email to the practice says only that there is a message. It is linked under Contact on every page. Staff read it under **Messages**, whoever waits longest first, answer by phone or email, and then remove it. Today says how many wait. Nothing removes a message by itself.

**When something isn't there or went wrong,** `resources/views/errors/minimal.blade.php` fills the page: what is the matter in one sentence, Book, the way home, and how to reach the practice. Ads and old links outlive the pages they point to, so this page has to keep someone who came to book. It is in the language of the address, or else of the browser, and it also works when the database is what broke: then without Book and contact. It never shows the message of the error itself. Staff get the same page, with the way back to the practice.

## Rules for every public page

- No script, and nothing from another host. (a test holds this)
- Light: the home page is 97 to 99 KB, sent compressed: 48 for the font, 28 for the logo, 3 for the icon in the browser's tab, and the rest for the styles and the page. So there is no room for more. Keep it under 100 KB; a photo is loaded only when it comes into view. (a test holds this for the pictures)
- One main button per page.
- Works from 320 pixels wide. What can be tapped is 44 pixels high. Text has a contrast of at least 4.5 to 1. What has the focus has a ring around it, which `resources/css/app.css` draws by itself.
- A title and a description of its own, and a picture for when the link is shared.
- Every text in every language of the site. (a test holds this for `__('…')`)
- Only promises that the practitioner confirmed.

## Texts the practice edits

The practitioner changes the site's texts without us. Lists (services, specialties) have their own screens. The loose texts, such as the headline, are on **Texts** in the practice side:

- `config/texts.php` lists them in groups, one screen per group: a label, a maximum length, and our own version in English. Its translations are in `lang/`, with all other texts of the code.
- The table `texts` holds only what the practice changed, per language. An emptied field gets ours back. So a new text needs no migration, and an improvement of ours reaches the site by itself where the practice wrote nothing.
- A public page has all of them as `$texts['home.headline']`, printed in the visitor's language. A test finds a text that no page shows, and one that a page shows but doesn't exist.
- Labels and buttons ("Book", "min") are not in it. They belong to the code and stay in `__('…')`.

How to add one: [recipes.md](../recipes.md#add-a-text-the-practice-can-edit).

## Cards

None ready. The next ones are in [ROADMAP.md](../ROADMAP.md) under M1; they need an answer or a brief first. A new card goes here, in the form of [the brief skill](../../.claude/skills/brief/SKILL.md), and is deleted when it is done.
