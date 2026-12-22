# How we work

For the owner: what to type, and when. For an agent: who decides what, and how a piece of work goes. The state of the work is never in a chat, always in this repository, so any chat can pick it up.

## Who decides what

- **The owner** decides what is built and in which order, everything that costs money or becomes public, and which decisions are accepted ([adr/](adr/README.md)).
- **The practitioner** decides about treatment, texts, prices and rules of the practice. Questions for the practitioner go through the owner ([QUESTIONS.md](QUESTIONS.md)).
- **An agent** decides how something is made, inside the rules of these documents. For a small choice it takes the obvious one and says so. It asks when an answer changes what people see, what is stored about them, what it costs, or can't be undone.

## What to type

A new chat starts from the repository's default branch; [WHATS-NEXT.md](WHATS-NEXT.md) says which branch holds the latest work.

| You want | Type |
|---|---|
| To go on | "Do the first thing under 'Up next' in docs/WHATS-NEXT.md" |
| To know where things stand | "Where do we stand? Read docs/WHATS-NEXT.md. Five lines, and start with what waits on me" |
| To answer what is open | "Go through the owner's questions in docs/QUESTIONS.md with me, one at a time, each with your advice. Write every answer where it belongs" |
| To ask the practitioner | "Make a message for the practitioner out of the questions in docs/QUESTIONS.md that block the next milestone. Ask me for the language first" |
| Something new | "I want this: … Ask me what you need, one question at a time, and then write a card" |
| A bug gone | "This happens: … I expected: … Find the cause, write a test that fails because of it, then fix it" |

What makes it cheap and good: one task per chat, a new chat for the next one, and saying what "done" looks like. A chat that has become long reads everything again at every step.

Before you leave a chat that knows something the repository doesn't: "Write what isn't in the repository yet into docs/WHATS-NEXT.md, and push".

## How a piece of work goes

1. **Card.** What to build, decided to the last name, by someone who thought about it: [the brief skill](../.claude/skills/brief/SKILL.md). Rows marked `ready` in [ROADMAP.md](ROADMAP.md) have one.
2. **Build.** One card, one chat, one branch, one commit or a few. If the card and the code disagree, stop and say so.
3. **Check.** `composer ci:check`, and a look in a browser at what changed.
4. **Review,** for a card with medium or high risk: in a new chat, by someone who didn't build it. It first writes down what must be true, then tries to break the change. What a review finds twice becomes a test.
5. **Docs,** in the same commit ([codestyle.md](codestyle.md#10-docs-with-the-change)).
6. **Push the branch.** GitHub runs the checks. The owner merges.

A bigger piece, led by one agent that hands parts to others: [the orchestrate skill](../.claude/skills/orchestrate/SKILL.md).

## Which model

Model names change, so we use three tiers: the small and cheap one, the everyday one, and the most capable one.

| Tier | Good for | Not for |
|---|---|---|
| **small** | reading and summing up, translations to be checked by a person, a row in a document, running the checks | anything with a choice in it |
| **medium** | building a card, tests, a bug that can be repeated | designing, a change to how patient data is kept |
| **large** | writing cards, decisions, reviews of high risk, a bug nobody can repeat | routine that a card or a recipe covers |

## Branches

- `main` is what is good. Nobody works on it directly.
- Work happens on a branch and is pushed there. GitHub runs all checks on every push.
- The owner merges, when the checks are green and the result was looked at. From the day the site is live, `main` is what runs there.
- Several agents at once: each on its own branch, on files that the others don't touch.
