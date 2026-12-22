# The site: look and pages

What the public site looks like, which pages it has and why, and the task cards that build it. Why it runs no script is in [adr/0002](../adr/0002-public-pages-without-javascript.md); why it is built around booking in [adr/0003](../adr/0003-booking-first.md).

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
| `teal` | `#5fa8b3` | surfaces with dark text on them, the wordmark | 2.5 to 1: never for text |
| `mint` | `#8fc4a8` | surfaces with dark text on them | 1.9 to 1: never for text |
| `teal-strong` | `#2b7a86` | text and links | 4.7 to 1 |
| `mint-strong` | `#3f8f6d` | large text only | 3.7 to 1 |
| `foreground` | `#0b0d0d` | text; on `teal` it reaches 7.2 to 1, on `mint` 9.9 to 1 | |
| `muted-foreground` | `#55605f` | text that matters less | |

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
| "What we fix", "results last longer than the session", "24h reply on bookings" | Stand-ins until the practitioner confirms them (P7 in [QUESTIONS.md](../QUESTIONS.md)) | It is a promise about health, made in the practitioner's name |

## What the logo still needs

For whoever finishes it (P16):

- **A vector file** (SVG). What we have is a JPEG of 2000 by 1117 pixels on white.
- **A simple version** for a browser tab and a phone's home screen. At that size the brain and the vertebrae turn into a smudge. Until then the mockup's own small drawing stands in: `public/mark.svg`, `favicon.ico`, `apple-touch-icon.png`.
- **A version for a dark background,** because META is black.
- **One set of colours.** The logo's blue and green are stronger than the mockup's teal and mint. Which one leads?
- **The rights.** If a program or a stock library made (part of) the drawing, check that the practice may use it as its brand, and register it.

## Pages

| Page | Address | State |
|---|---|---|
| Home | `/{locale}` | Built: headline and services. The rest: card `home` |
| Specialty | `/{locale}/specialties/{slug}` | Card `specialties` |
| Booking | `/{locale}/book/…` | [booking.md](booking.md) |
| Privacy, grievance procedure, rules for cancelling | `/{locale}/privacy` and so on | Wait for texts (L5, P6) |

**Home,** from top to bottom: headline with the Book button; what we treat; how it goes, in three steps; the way we work; services and prices; address, hours and contact.

**A specialty** is where an ad lands, so it stands on its own:

1. The problem as a headline, as a statement. Never a question to the reader: Meta refuses ads that suggest someone has a condition ([privacy-and-law.md](../privacy-and-law.md#ads-and-facebook)).
2. What we do about it, in a few sentences.
3. What a first visit costs and how long it takes, with the Book button. On a phone these are in view without much scrolling.
4. What happens in a first visit.
5. Where the practice is.

## Rules for every public page

- No script, and nothing from another host. (a test holds this)
- Light: the first view of the home page is about 64 KB, sent compressed. Keep it under 100 KB; a photo is loaded only when it comes into view.
- One main button per page.
- Works from 320 pixels wide. What can be tapped is 44 pixels high. Text has a contrast of at least 4.5 to 1.
- A title and a description of its own, and a picture for when the link is shared.
- Every text in every language of the site. (a test holds this for `__('…')`)
- Only promises that the practitioner confirmed.

## Texts the practice edits

The practitioner changes the site's texts without us. Lists (services, specialties) have their own screens. For the loose texts, the headline, the introduction, the address:

- `config/texts.php` lists them, in groups: per text a label for the edit screen, a maximum length, and a default in each language.
- The table `texts` holds only what the practice changed. Empty a field and the default is back. So a new text needs no migration, and a better default reaches the site by itself unless the practice wrote its own.
- A page shows one with `{{ Text::of('home.headline') }}`, which is the visitor's language, or the main one.
- Labels and buttons ("Book", "min") are not in it. They belong to the code and stay in `__('…')`.

## Cards

What the parts of a card mean, and the checks and stop rules that hold for every card, is in [the brief skill](../../.claude/skills/brief/SKILL.md). A finished card is deleted here.

### headers: security headers

- **Tier** medium. **Risk** medium: a policy that is too strict breaks the practice side.
- **Asked:** "Encryption, HTTPS everywhere."
- **Why:** the browser then refuses scripts, frames and hosts that we never use, which matters most where people type about their health.
- **Read first:** `bootstrap/app.php`, `resources/views/app.blade.php`, `resources/views/components/site/layout.blade.php`.
- **Design:**
  - `App\Http\Middleware\SecurityHeaders`, last in the `web` group.
  - Always: `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: same-origin`, `Permissions-Policy: camera=(), geolocation=(), microphone=()`. Over HTTPS also `Strict-Transport-Security: max-age=31536000`.
  - `Content-Security-Policy` with a nonce from `Vite::useCspNonce()`, called before the page is made. Public pages (route names that start with `site.` or `booking.`): `default-src 'none'`, own styles, fonts, images and forms, no script at all. All others: `default-src 'self'` and scripts with the nonce; styles may be inline, because the components set them.
  - The inline script and style in `app.blade.php` get the nonce. While Vite's development server runs (`Vite::isRunningHot()`), leave the policy out.
- **Tests:** `tests/Feature/SecurityHeadersTest.php`: the home page's policy has no `script-src`; the login page's has a nonce that is also in the page.
- **Done when:** a walk through login, today, services and settings shows no error in the browser's console ([recipes.md](../recipes.md#look-at-a-page-without-a-screen)).
- **Commit:** `app: headers that tell the browser what we never do`

### texts: texts the practice edits

- **Tier** medium. **Risk** low.
- **Asked:** the practitioner "edits logo, texts, services and prices himself".
- **Read first:** "Texts the practice edits" above; the Service slice ([codestyle.md](../codestyle.md#2-the-example-to-copy)); `app/Support/TranslatedText.php`.
- **Design:**
  - Table `texts`: `key` (string, primary), `value` (`jsonb`), `timestampsTz`. Model `App\Models\Content\Text`, with `value` cast to `TranslatedText`.
  - `Text::of(string $key): TranslatedText`: the default from `config/texts.php`, with the practice's languages over it. All rows are read once per request (`once()`). A key that isn't in the config is an error.
  - `config/texts.php`: group => key => `label`, `max`, `multiline`, `default` (per language). Start with group `home`: the headline's two halves and the introduction that `home.blade.php` has now, moved out of `lang/nl.json`.
  - Practice: `practice/texts` lists the groups, `practice/texts/{group}` edits one. `App\Http\Controllers\Practice\TextController` (`index`, `edit`, `update`), `TextRequest` with rules from the config, the action `App\Actions\Content\SaveTexts` (one transaction; a value equal to its default removes the row). Pages `practice/texts/Index.vue` and `Edit.vue` with `TranslatedInput`. A link in `AppSidebar.vue`.
- **Tests:** saved texts show on the site; an emptied one falls back; an unknown group is not found. A guard in `tests/Guards/TranslationsTest.php`: every `Text::of('…')` in the views is in the config and the other way round, and every default has every language.
- **Docs:** move the section above to "as built"; `texts` from designed to built in [ARCHITECTURE.md](../ARCHITECTURE.md#data-model); a recipe "Add a text the practice can edit".
- **Commit:** `content: the practice edits the texts of the site`

### home: the whole home page

- **Tier** medium. **Risk** low. **After** `texts`.
- **Asked:** "landing page that shows off the clinic, what he does and offers"; "the site should really be built around booking".
- **Read first:** the mockup in a browser, at the width of a phone and of a computer; "Pages" and "Rules for every public page" above.
- **Design:**
  - Sections in `resources/views/site/home.blade.php`, in the order of "Home" above. A section longer than some 40 lines becomes `resources/views/components/site/<name>.blade.php`.
  - New texts in `config/texts.php`, with the mockup's words as defaults: group `home` (the three steps, the way we work with its four facts) and group `contact` (address, phone, WhatsApp number, email, hours as text). An empty contact text hides its line or button.
  - `components/site/book-button.blade.php`: the one place that knows where Book goes. Until there is booking: `https://wa.me/<number>?text=` and a neutral sentence ("Hello, I would like to make an appointment."), or `tel:` when there is no WhatsApp number.
  - `components/site/bar.blade.php`: the bar at the bottom, only on a phone: Call and Book. It respects the phone's own bottom edge (`env(safe-area-inset-bottom)`).
- **Don't:** no animation, no moving band, no counters, no photo from a stock library.
- **Tests:** the Book button's address with and without a WhatsApp number; an empty address shows no empty line.
- **Done when:** at 320, 390 and 1280 pixels nothing sticks out sideways, in every language.
- **Commit:** `site: the home page`

### specialties: a page per thing we treat

- **Tier** medium. **Risk** low. **After** `home`.
- **Asked:** "link people to it from Facebook ads".
- **Read first:** the Service slice; "A specialty" above; "Ads and Facebook" in [privacy-and-law.md](../privacy-and-law.md#ads-and-facebook).
- **Design:**
  - Table `specialties`: UUID, `slug` (unique), `name`, `summary`, `body` (`jsonb` texts), `service_id` (what its Book button opens; may be empty), `position` (small integer), `is_published` (default false), `timestampsTz`. Model `App\Models\Content\Specialty` with the scopes `published` and `listed` (by position).
  - Practice: a list and a form like those of services. The slug is made from the English name on the first save and stays the same after, because ads point to it.
  - Site: `Route::get('specialties/{specialty:slug}', …)->name('specialties.show')`, controller `App\Http\Controllers\Site\SpecialtyController`. An unpublished one is not found. `body` is plain text; an empty line starts a paragraph.
  - Home shows the published ones as cards, under "What we treat".
  - The seeder gets the mockup's six, in English and Dutch.
- **Tests:** published shows, unpublished is a 404; the slug survives a change of name; the language menu keeps the visitor on the same specialty.
- **Commit:** `site: a page for each specialty`
