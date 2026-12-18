# InsureX — Project Plan

## 1. Project vision

Build a learning-focused, full-stack car-insurance comparison platform inspired by common comparison-site workflows. InsureX will use its own name, interface, sample data, and business rules; it will not copy CHECK24 branding, proprietary designs, or private APIs.

The project has two equally important goals:

1. Build a realistic application that can be demonstrated in a full-stack interview.
2. Practise **SOLID principles** and **Domain-Driven Design (DDD)** through deliberate, explainable implementation decisions.

## 2. Product scope

### Initial product: German car insurance (Kfz-Versicherung)

A customer should be able to:

- Enter vehicle, driver, and insurance preferences through a multi-step questionnaire.
- Request a comparison based on those answers.
- View sample offers from multiple fictional insurance providers.
- Filter and sort offers by price and coverage features.
- Compare up to three tariffs side by side.
- Save a quote and favourite offers in an account.
- Start a simulated application for a selected offer.

**Important scope boundary:** prices and offers will initially be generated from seeded sample data and an explicitly documented demo pricing model. We will not claim to provide real insurer quotes or connect to real insurer systems.

## 3. Technology stack

| Area | Technology |
|---|---|
| Backend | PHP 8.5, Symfony |
| Frontend | React, TypeScript, Vite |
| Database | MySQL 8.4 |
| ORM and migrations | Doctrine ORM, Doctrine Migrations |
| API | REST, JSON |
| Styling | Tailwind CSS (optional; choose during frontend setup) |
| **Internationalisation** | **Symfony Translation, ICU MessageFormat, react-i18next, CLDR data** |
| Backend tests | PHPUnit / Symfony testing tools |
| Frontend tests | Vitest and React Testing Library |
| Local environment | Docker Compose |
| Version control | Git and GitHub |

Use supported, compatible package versions when the project is scaffolded; verify PHP, Symfony, and package compatibility before pinning dependencies.

## 4. Architecture principles

### 4.1 DDD: model the insurance domain

Start with a **modular monolith**, not microservices. Keep the code organised around business capabilities so domain logic is not coupled to HTTP controllers, Symfony, or Doctrine.

Proposed initial bounded contexts / modules:

- **Customer** — customer account and profile.
- **Vehicle** — vehicle details relevant to a quote.
- **Quotation** — quote request, quote lifecycle, and generated results.
- **Insurance Catalog** — providers, tariffs, and coverage definitions.
- **Application** — the customer's simulated application for a selected tariff.

These are initial boundaries, not a commitment to create separate deployable services. Refine them as we learn more about the domain.

### 4.2 Layer responsibilities

Within a module, use clear boundaries where they add value:

- **Domain** — business concepts, invariants, value objects, domain services, and domain events. No framework or database dependencies.
- **Application** — use cases and orchestration, such as `CreateQuote` and `CompareTariffs`.
- **Infrastructure** — Doctrine repositories, database mappings, external-service adapters, and persistence implementations.
- **Presentation** — Symfony controllers, request/response DTOs, validation, and API serialization.

Avoid creating empty layers or interfaces for every class. Introduce abstractions when they protect a domain boundary, support a real variation, or make testing materially easier.

### 4.3 SOLID rules we will apply

- **S — Single Responsibility:** controllers handle HTTP concerns; use cases coordinate workflows; domain objects enforce business rules; repositories handle persistence.
- **O — Open/Closed:** add a new pricing strategy or coverage rule through a well-defined extension point instead of repeatedly editing a large conditional block. Do not abstract prematurely.
- **L — Liskov Substitution:** implementations of an interface must honour its behavioural contract. Prefer composition if inheritance would create surprising behaviour.
- **I — Interface Segregation:** define small, consumer-focused interfaces rather than one broad repository or provider interface.
- **D — Dependency Inversion:** high-level use cases depend on domain-owned abstractions; Symfony's dependency injection container wires infrastructure implementations at the edge.

For every important design choice, record the problem it solves and the trade-off. SOLID is a tool, not a requirement to maximise the number of interfaces.

### 4.4 Internationalisation (i18n) architecture

**Core principle:** Translation is a *presentation concern*, not a domain concern. Domain objects (e.g., `Premium`, `Deductible`) carry raw data; formatting for locale happens at the presentation layer.

| Layer | Responsibility |
|---|---|
| **Domain** | Pure value objects (`Premium` = amount + currency code). No locale awareness. |
| **Application** | Use cases return domain objects. May accept `Locale` as input for orchestration (e.g., selecting catalog translations). |
| **Infrastructure** | Doctrine repositories fetch translatable catalog data (provider names, tariff names, coverage descriptions) via translation tables or JSON columns. |
| **Presentation (API)** | `Accept-Language` header → `Locale` value object. Controllers use Symfony Translation component for API messages. Responses include `Content-Language`. Currency/number/date formatting via `NumberFormatter` / `MessageFormatter` (ICU). |
| **Presentation (Frontend)** | `react-i18next` with ICU MessageFormat. CLDR data for currency/number/date formatting. Locale negotiated from browser / user preference / API. |

**Catalog translation strategy:**
- Providers, tariffs, coverages have *translatable fields* (name, description).
- Store translations in dedicated tables (`tariff_translation`, `coverage_translation`) keyed by `locale` + entity ID.
- Fallback chain: requested locale → `de_DE` (default) → `en_US` → key.

**Interview talking points:**
1. Why domain objects don't format themselves (separation of concerns, testability).
2. How `Premium` as a value object enables correct rounding per currency (CHF rounds to 0.05, EUR to 0.01).
3. ICU MessageFormat handles pluralization, gender, select — no string concatenation.
4. API vs frontend locale negotiation (who owns the truth?).

## 5. Initial domain model

Potential concepts to explore and refine during implementation:

- `Customer`
- `Vehicle`
- `DriverProfile`
- `Quote` / `QuoteRequest`
- `QuoteResult`
- `InsuranceProvider`
- `InsuranceTariff`
- `Coverage`
- `Premium` (value object: amount + currency code; formatting delegated to presentation)
- `Deductible` (value object: amount + currency code)
- `InsuranceApplication`
- `Locale` (value object: BCP 47 tag, e.g., `de-DE`, `en-US`)
- `TranslationKey` (value object for type-safe translation lookup)

Potential relationships:

- A customer can create many quotes.
- A quote captures the inputs used for that comparison.
- A quote can have many quote results.
- Each quote result refers to a tariff and stores the calculated premium and relevant result snapshot.
- A provider can offer multiple tariffs.
- A tariff can include multiple coverages.
- **Translatable catalog entities** (`InsuranceProvider`, `InsuranceTariff`, `Coverage`) have 1:N translation rows (name, description per locale).

We must distinguish **catalog data** (the current tariff definition) from **quote snapshots** (what the customer was shown at the time). This prevents later tariff edits from silently changing historical quote results.

**Quote snapshots include locale context:** A `QuoteResult` stores the `Locale` used for formatting so the exact display can be reconstructed.

Do not assume every noun needs its own entity or table. Choose entities, value objects, and relationships based on identity, lifecycle, invariants, and query needs.

## 6. Delivery phases

### Phase 0 — Local foundation

- [x] Create the InsureX project folder.
- [x] Verify Docker Desktop and Docker Compose.
- [x] Start MySQL 8.4 with Docker Compose.
- [x] Verify the database and credentials from inside the container.
- [ ] Add a `.gitignore` and safe local environment configuration.
- [ ] Move development credentials out of committed configuration and use an ignored `.env` file or local secrets.

**Exit criteria:** MySQL starts reliably, data survives container recreation, and secrets are not committed.

### Phase 1 — Backend foundation

- [ ] Create a PHP 8.5 backend Docker image with required extensions and Composer (`intl` extension required for ICU).
- [ ] Scaffold a compatible Symfony application.
- [ ] Configure Symfony environment variables and MySQL connection.
- [ ] Install and configure Doctrine ORM and Doctrine Migrations.
- [ ] Add a health endpoint and a basic automated test.
- [ ] Establish the initial module/layer directory structure.
- [ ] **Configure Symfony Translation component** (YAML/XLIFF/PHP files, fallback locales, `translation.loader`).
- [ ] **Add `Locale` value object** + `Accept-Language` header parsing in a kernel event subscriber.
- [ ] **Configure `NumberFormatter` / `MessageFormatter` services** for currency/number/date formatting per locale.

**Exit criteria:** Symfony runs in Docker, connects to MySQL, tests run reproducibly, locale negotiation works, formatters return correct output for `de-DE` and `en-US`.

### Phase 2 — Domain modelling

- [ ] Write down the quote creation and comparison workflows in plain language.
- [ ] Identify bounded contexts, aggregates, entities, value objects, and invariants.
- [ ] Define the first use cases and repository contracts.
- [ ] Implement domain tests without booting Symfony or MySQL.
- [ ] Document key decisions and trade-offs.
- [ ] **Define `Premium`, `Deductible`, `Locale`, `TranslationKey` as value objects** (immutable, self-validating, no framework deps).
- [ ] **Specify translation repository contracts** (e.g., `TariffTranslationRepositoryInterface::findByLocaleAndTariffId(Locale, TariffId): TariffTranslation[]`).
- [ ] **Write domain tests for value object invariants** (e.g., `Premium` rejects negative amounts; `Locale` only accepts valid BCP 47 tags).

**Exit criteria:** The core insurance rules can be tested independently of the framework and database. Value objects enforce invariants. Translation repository contracts exist.

### Phase 3 — Insurance catalog and quote API

- [ ] Add fictional providers, tariffs, and coverage seed data **with translations** (`de-DE`, `en-US`).
- [ ] Implement quote creation and input validation.
- [ ] Implement a demo premium calculation policy.
- [ ] Generate and persist quote-result snapshots **including the `Locale` used**.
- [ ] Add filtering, sorting, and server-side pagination.
- [ ] Add API integration tests and database constraints/indexes where justified.
- [ ] **API returns `Content-Language` header**; error messages via Symfony Translation.
- [ ] **Quote comparison response includes formatted strings** (currency, numbers, dates) per requested locale using ICU formatters.
- [ ] **Catalog endpoints support `Accept-Language`** for translated tariff/coverage names.

**Exit criteria:** An API client can submit a quote request and retrieve stable, filterable comparison results with locale-aware formatting. Catalog data returns translations per `Accept-Language`.

### Phase 4 — React application

- [ ] Scaffold React + TypeScript with Vite.
- [ ] **Install & configure `react-i18next` + `i18next-icu`**; add CLDR data (`cldr-core`, `cldr-numbers-full`).
- [ ] **Locale detection**: browser `navigator.language` → user preference (localStorage) → API `Content-Language` → fallback `de-DE`.
- [ ] Build the multi-step insurance questionnaire **with ICU MessageFormat translations** (pluralization, select, date/number/currency formatting).
- [ ] Add API client functions and typed request/response models (**send `Accept-Language` header**).
- [ ] Build comparison results, filters, sorting, and pagination (**format currency/numbers/dates via `Intl.NumberFormat` / `Intl.DateTimeFormat` using CLDR**).
- [ ] Build a three-tariff comparison view.
- [ ] Add loading, empty, validation, and error states (**translated via i18next**).
- [ ] Add component and user-flow tests (**test with multiple locales**).

**Exit criteria:** A user can complete the quote journey from the browser and inspect comparison results in `de-DE` and `en-US` with correct formatting.

### Phase 5 — Accounts and applications

- [ ] Add customer registration and login.
- [ ] Implement secure authentication and authorization.
- [ ] **Store user's preferred `Locale` on `Customer` entity**; use it as default for API/frontend.
- [ ] Allow customers to save quotes and favourite offers.
- [ ] Add a simulated application workflow (**application confirmation email/content translated to user's locale**).
- [ ] Ensure customers can access only their own records.
- [ ] **Locale preference editable in account settings**; persists across sessions.

**Exit criteria:** The customer journey works end to end with appropriate access controls. User's locale preference drives API and email formatting.

### Phase 6 — Engineering quality

- [ ] Add structured logging and useful error responses (**localized error codes, not messages in logs**).
- [ ] Review SQL queries, indexes, pagination, and N+1 query risks (**including translation table joins**).
- [ ] Add caching only where measurements or clear access patterns justify it (**cache translated catalog fragments per locale**).
- [ ] Add CI checks for formatting, static analysis, and tests (**i18next extraction check, missing translation detection**).
- [ ] Review security, validation, secrets, and dependency updates.
- [ ] Document setup, architecture, API examples, and design decisions (**include i18n architecture decision record**).
- [ ] **Add translation coverage report** (percentage of keys translated per locale).
- [ ] **Test ICU pluralization rules** for target locales (German: 2 forms; English: 2 forms; future: Polish 3+, Arabic 6+).

**Exit criteria:** Another developer can run the project from the README and understand the important architectural decisions. Translation coverage ≥ 95% for supported locales.

## 7. Engineering practices

- Build one vertical slice at a time: domain rule → use case → persistence/API → React UI → tests.
- Keep controllers thin and avoid putting business rules in Doctrine entities or React components.
- Prefer domain-focused names over generic names such as `Manager`, `Helper`, or `Utils`.
- Use DTOs at API boundaries; do not expose Doctrine entities directly as API responses.
- Validate input at the boundary and enforce important business invariants in the domain.
- Use database transactions for workflows that must persist atomically.
- Add indexes based on actual query patterns, not guesses.
- Write tests for business rules first, then use-case and API integration tests.
- Use realistic but fictional data; never store real customer or insurance information.
- Make small Git commits with clear messages.
- **Never concatenate translated strings** — use ICU MessageFormat (`{count, plural, one {# item} other {# items}}`).
- **Never hardcode currency symbols or number formats** — use `NumberFormatter` / `Intl.NumberFormat` with locale.
- **Extract translation keys early**; don't defer to "later."
- **Test with at least 2 locales** (German + English) from Phase 1 onward.

## 8. Interview learning log

For each major feature, be able to explain:

1. What business problem does it solve?
2. Which domain concepts and rules are involved?
3. Which SOLID principles influenced the design, and why?
4. Why is the chosen DDD boundary appropriate?
5. What alternatives did we consider?
6. How is it tested?
7. What would change at significantly higher traffic or with real insurer integrations?

**i18n-specific talking points (have 2-3 ready):**

- **Domain vs. presentation**: Why `Premium` doesn't format itself. How `NumberFormatter` at the edge enables correct CHF rounding (0.05) vs EUR (0.01).
- **ICU MessageFormat**: How it handles pluralization, gender, select without string concatenation. Show a real example from the questionnaire.
- **Locale negotiation**: Who owns the truth — browser, user preference, API header, DB? How fallback chains work.
- **Catalog translations**: Translation tables vs JSON columns. How quote snapshots preserve the locale used at quote time.
- **Frontend/Backend coordination**: `Accept-Language` ↔ `Content-Language`. How React formats numbers/dates from raw API data using CLDR.
- **Testing i18n**: Snapshot tests with multiple locales. Missing-key detection in CI. Pluralization rule verification.

Maintain a short `docs/decisions/` record for important architectural decisions, including the context, decision, alternatives, and consequences.

## 9. Definition of done

A feature is done when:

- Its acceptance criteria are met.
- Domain rules are covered by automated tests.
- API input and output are validated and documented where relevant.
- Failure cases are handled deliberately.
- No secrets or real personal data are committed.
- The implementation respects the module boundaries, or documents why an exception is justified.
- The feature can be explained clearly in an interview.

## 10. Immediate next steps

1. Create the root `.gitignore` and local `.env` setup.
2. Create the PHP 8.5 backend Dockerfile.
3. Add the PHP service to Docker Compose.
4. Scaffold Symfony and verify the first endpoint.
5. Connect Symfony to the existing MySQL container.

**Guiding principle:** Build a maintainable modular monolith with a genuinely useful domain model. Apply SOLID and DDD to solve real design problems, not as ceremony.
