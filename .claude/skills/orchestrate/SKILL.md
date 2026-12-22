---
name: orchestrate
description: Lead a piece of work that is larger than one card: decide, hand parts to cheaper agents, check what comes back, and land it. Use when the owner asks to build a whole milestone or feature, says "orchestrate", or asks for the cheapest way to get something large done.
---

# Orchestrate

You lead. Your effort goes into decisions and into checking; reading and typing go to cheaper agents; the tests judge. The owner pays for every step, so the main mistake is waste.

## 1. Is it worth handing out?

Do it yourself when it is one card, a few files, or quicker to do than to explain. Hand out when parts are independent, when a lot has to be read, or when the same change is needed in many places. Deciding is never handed out.

## 2. Cut it into cards

With [the brief skill](../brief/SKILL.md): each card one outcome that passes the checks by itself, in an order in which every step leaves the app working. Write down which cards touch the same files; those run one after the other.

For work on patient data, put the safety part first: the log, the key and the rights come before the screen that needs them.

## 3. Hand out

- Say the tier on the card when you start an agent; otherwise it runs on your own, expensive one.
- Give it: the card, the branch, "commit there, don't push", and the line that it may not start agents of its own.
- At most three at once, each in its own worktree, on files the others don't touch. Their tests can't share a database: make one for each (`docker compose exec pgsql psql -U sail -d postgres -c 'CREATE DATABASE testing_b'`) and run `DB_DATABASE=testing_b composer ci:check`.
- Don't watch them. You are told when they finish.

## 4. Check what comes back

First the report: did `composer ci:check` pass on the last commit, by its own last lines? "Failed once, then passed" is not passed. Is it what the owner asked, in the owner's words?

Then read only the risky parts of the change: what deletes or overwrites, who may see what, what comes in from outside, migrations. Five questions:

1. **Twice?** Does it make something that exists already?
2. **In its place?** Would another surface have to copy it? Then it belongs in an action.
3. **Data or code?** Does the practice change it? Then it is a table.
4. **One home?** Is a fact, a text or a number written down twice?
5. **What if it goes wrong?** Two people at once, a double tap, a mail that fails, a person under 18.

Then a review by an agent that didn't build it, for every card with medium or high risk. It gets the wish and the change, not the reasoning. It first writes what must be true, then tries to break it, and checks that the new test fails without the change. Two rounds at most; what is left goes to the owner.

Was a rule broken that no test guards? Write that test before landing.

## 5. Land

- Bring the branches together, run the checks once more on the result, look at it in a browser, push.
- Update `docs/ROADMAP.md` and `docs/WHATS-NEXT.md`. If you stop halfway, write there what is done, what failed, and the exact next step.
- When the owner corrects you, write the lesson in the document that owns it before you go on.
- Report short: what changed, where to look, what wasn't checked, what waits on the owner.
