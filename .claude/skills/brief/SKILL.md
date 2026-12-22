---
name: brief
description: Turn a wish, an answer from the practitioner, or a row of docs/ROADMAP.md into a card: a task written so completely that a new chat with a cheaper model can build it and ask nothing. Use when the owner says "brief", "write a card" or "plan this", or describes a feature or a fix to hand over.
---

# Brief

The result is a card, or a few in order. You don't build. All the thinking happens here, because a gap in a card is filled later with a guess.

## 1. Pin down the wish

- Write down the owner's words as they were said. They go into the card.
- Name the screen, the person who uses it and the moment. Check the words against `CONTEXT.md`: an appointment is not a booking, a complaint is not an episode.
- Say what "good" means so that it can be checked.
- If the words can mean two things that lead to different work, look first; then ask one question, with your recommendation.

## 2. Look

- `docs/adr/README.md`: is it decided, or turned down? `docs/QUESTIONS.md`: does it hang on an answer? `docs/design/`: is it designed?
- What exists already: search for the name, read around it. The example to copy is the Service slice (`docs/codestyle.md`).
- For anything about people's data: `docs/privacy-and-law.md`. Ask for less, keep it shorter, log who looks.

## 3. Decide

Everything the builder could hesitate over: names, tables and columns, addresses, who may see it, what happens when it goes wrong, the order, and what is left out. Take the smaller option. What you can't decide is a question for the owner, not a line in the card.

Look up what you aren't sure of in the documentation of the installed version, and try the risky part in a scratch file. A card with a wrong name costs more than no card.

## 4. Write the card

```
### id: title

- **Tier** small, medium or large. **Risk** low, medium or high, and why. **After** the cards it needs.
- **Asked:** the wish, word for word.
- **Why:** only if the wish doesn't say it.
- **Read first:** two to five files.
- **Design:** decided. Names, columns, addresses, texts, rules.
- **Don't:** what must stay as it is, and what is left out.
- **Tests:** what must be proven.
- **Docs:** what changes besides the usual.
- **Done when:** something that isn't true today, and can be checked.
- **Commit:** `area: summary`
```

Leave a line out when it has nothing to say. Never write "decide", "choose" or "if needed".

It goes under "Cards" in the design document of its subject (`docs/design/site.md`, `docs/design/booking.md`, or a new one with a row in `docs/README.md`), and its row in `docs/ROADMAP.md` becomes `ready`. One card is one outcome that passes the checks by itself.

## 5. What holds for every card

So a card doesn't repeat it:

- **Rules:** `AGENTS.md` and `docs/codestyle.md`.
- **Checks:** `composer ci:check` passes. What changed on a screen was looked at in a browser (`docs/recipes.md`, "Look at a page without a screen").
- **Docs:** the table in `docs/codestyle.md`, "Docs with the change".
- **Stop and ask** when the card and the code disagree; when a check still fails after two serious tries; when the change needs files or tables that the card doesn't expect; when a test that has nothing to do with it fails. Leave the work on the branch in a state that passes, and write the question in `docs/WHATS-NEXT.md`.
- **Report,** short: the commit, what the checks said, the choices you made because the card was silent, anything odd you noticed and didn't touch, what wasn't checked.

## 6. Read it as a stranger

Could someone who has never seen this repository build it from the card and the files it names? Does every path and name exist, or does the card say it is new? Is anything missing that the owner said? Is "done when" false today?

Then tell the owner in three lines: what it will do, what you decided for them, and what to type to start it.
