# Test Day: How to Approach the Task

Use the same routine every time. On the day you only think about the problem, not about how to work.

## The 4-hour routine

| Time | Step | What you do |
|---|---|---|
| 0:00–0:15 | **Understand** (no code) | Read the task twice. Nouns become entities, verbs become endpoints. Ask questions now. Write a must / nice-to-have list in the README. |
| 0:15–0:25 | **Plan out loud** | Say it in 2–3 sentences. Sketch the entity fields and the endpoint list on paper. |
| 0:25–0:40 | **Setup** | Start from the starter template: Docker, Symfony, MySQL, React. Commit "Initial setup". |
| 0:40–2:00 | **Backend, thin slices** | Entity + migration → endpoint with hard-coded JSON, checked with curl → real data + validation → logic in a service + unit test. Commit after each working step. |
| 2:00–3:15 | **Frontend** | List with fetch → form with POST, loading and error → sort or filter if it's a must-have → check at phone width. |
| 3:15–3:30 | **One extra** | One nice-to-have **only** if everything else works. Otherwise add more tests. |
| 3:30–4:00 | **Stop adding features** | Clean up (dead code, `console.log`, names). Run the tests. Write the README. Final commit. |

### Questions worth asking at the start
- "Is it OK if I store X in MySQL, or is in-memory enough?"
- "Is the UI or the backend more important to you?"
- "Should I focus on few features done well or many features?"

### Plan out loud, an example
"I'll make a `HausratQuote` entity, a `POST /api/quotes` endpoint with validation, a `PriceCalculator` service with unit tests, and a React form plus a result list."

### README at the end
1. How to run it
2. What I built
3. What I skipped and why
4. What I'd do with more time

## Rules that save you

- **Working end to end beats perfect halves.** An ugly app where the form saves and shows the result beats a beautiful backend with no UI.
- **If you're stuck for 15 minutes, change something.** Simplify the feature, hard-code it, or ask. Say out loud what you tried.
- **Think aloud when someone watches.** They grade your reasoning as much as the result.
- **Skip on purpose, and say so.** For example: "No auth, because it wasn't asked for. I'd add it with Symfony Security."
- **Commit every 30–45 minutes**, with messages that say what changed.

## After each mock task

1. Compare where you planned to be at 2:00 with where you actually were.
2. Write down the 3 things that slowed you down, and practise exactly those the next day.
3. Explain the code out loud in English for 5 minutes: what you built, why that structure, what you skipped, what's next.

## What the job asks for (CHECK24 Sachversicherungen)

| JD point | Show it like this |
|---|---|
| Unit and integration tests | PHPUnit for the service + at least one `WebTestCase` in every task |
| Code reviews | Be ready to review code out loud and to defend your own choices |
| Mobile UX | A usable form and list at 375 px width |
| Clean code, architecture | Thin controllers, logic in services, DTOs with validation |
| AI tools (Claude Code, Cursor) | Have one honest answer: how you used AI to learn React, and where you check its output yourself |

## Domain: Sachversicherung (property / non-life)

| German | English | Example |
|---|---|---|
| Hausrat | home contents | theft, fire, water damage |
| Privathaftpflicht | personal liability | you break someone else's phone |
| Wohngebäude | building insurance | storm damage to the house |
| Rechtsschutz | legal expenses | lawyer costs |
| Tierhalterhaftpflicht | pet owner liability | dog or horse owners |
| Tarif | tariff / plan | |
| Beitrag | premium | monthly or yearly price |
| Selbstbeteiligung (SB) | deductible | |
| Versicherungssumme | sum insured | |
| Leistungen | benefits / coverage | |
| Vergleich | comparison | |

Car insurance (Kfz) is a separate CHECK24 company. A Hausrat price could be: living space (m²) × rate for the postcode zone, minus a discount for the deductible, plus extras like bike theft.
