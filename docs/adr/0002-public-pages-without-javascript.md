---
status: proposed (2026-12-22); that public pages are rendered on the server is accepted (owner, 2026-12-21)
---

# Public pages and the booking form are Blade, without JavaScript

The owner wanted public pages rendered on the server, so that Google and link previews can read them, and left open whether with Blade or with Inertia's server-side rendering. We take Blade, and no script at all, for the booking form too. Visitors come from an ad, mostly inside Facebook's own browser on a phone: a page of plain HTML and one stylesheet shows at once and has nothing that can fail halfway. Where people type about their health, the browser can be told to run no script whatsoever, which closes the door to most attacks and to every tracker. It uses Laravel's own translations, and there is no Node process to keep running on the server.

Considered: Inertia with server-side rendering, one way of working for everything. It would send a Vue app to each visitor and add that Node process, for pages that are mostly text. (That such an app is bad for search engines is not the reason; rendered on the server it is fine.)

What follows: two ways to make a page, Blade for the public and Vue for the practice; the address tells which. Choosing a day and seeing its hours is done with links or CSS. If a public page ever needs a script, it must still work without it, and the test in `tests/Guards/SiteTest.php` is changed on purpose, in the same commit as this record.
