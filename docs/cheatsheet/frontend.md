# Frontend: React + TypeScript + Vite

## Start a project

```bash
npm create vite@latest frontend -- --template react-ts
cd frontend
npm install
npm run dev                      # http://localhost:5173
npm install react-router         # only if you need pages
```

`main.tsx` renders `<App />` into `<div id="root">`. Components are functions that return JSX, and their names start with a capital letter.

## Types for API data (`types.ts`)

```ts
export type Deductible = 0 | 150 | 300 | 500 | 1000;   // union of allowed values

export interface QuoteResult {
  id: number;
  provider: string;
  price: number;          // cents from the API -> divide by 100 to show
  deductible: Deductible;
}

export interface QuoteResponse {
  quoteId: number;
  results: QuoteResult[];
}
```

`import type { QuoteResult } from './types';` is a type-only import.

## State

```tsx
const [loading, setLoading] = useState<boolean>(false);
const [error, setError] = useState<string | null>(null);
const [responseData, setResponseData] = useState<QuoteResponse | null>(null);
```

- Changing state re-renders the component. Never change state directly: `state.x = 1` does nothing.
- Object state: copy, then overwrite one field: `setQuoteRequest({ ...quoteRequest, postcode: e.target.value })`.
- Work out values from state while rendering (sorted list, filtered list). Don't store them in a second state.

## Controlled form inputs

```tsx
<label htmlFor="postcode">Postcode:</label>
<input
  id="postcode"
  type="text"
  value={quoteRequest.postcode}
  onChange={(e) => setQuoteRequest({ ...quoteRequest, postcode: e.target.value })}
/>

<input type="number" value={quoteRequest.driverAge}
  onChange={(e) => setQuoteRequest({ ...quoteRequest, driverAge: e.target.valueAsNumber })} />

<select value={quoteRequest.deductible}
  onChange={(e) => setQuoteRequest({ ...quoteRequest, deductible: Number(e.target.value) as Deductible })}>
  <option value="500">500 €</option>
</select>
```

- `value` + `onChange` = controlled: React state is the single source of truth.
- `e.target.value` is always a **string**. Use `valueAsNumber` or `Number(...)` for numbers.
- JSX uses `htmlFor` and `className`, not `for` and `class`.
- A button inside a `<form>` submits by default. For other buttons, use `type="button"`.

## Submit with fetch (loading + error)

```tsx
<form onSubmit={(e) => getQuotes(e, quoteRequest)}>

async function getQuotes(e: React.SubmitEvent, quoteRequest: QuoteRequest) {
  e.preventDefault();               // stop the page reload
  setLoading(true);
  setError(null);
  try {
    const response = await fetch('http://localhost:8000/api/quotes', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify(quoteRequest),
    });
    const data = await response.json();
    if (response.ok) {
      setResponseData(data);
    } else {
      setError(data?.detail);       // Symfony puts the message in "detail" (422 etc.)
    }
  } catch {
    setError('Server not reachable');   // network error / CORS / API down
  } finally {
    setLoading(false);              // runs on success and on error
  }
}
```

- `fetch` does **not** throw on 404 or 422. Check `response.ok` yourself.
- It throws only when there is no response at all (server down, CORS blocked).

### Load data when the page opens (GET)

```tsx
useEffect(() => {
  fetch('http://localhost:8000/api/tariffs')
    .then((r) => r.json())
    .then((data) => setTariffs(data))
    .catch(() => setError('Server not reachable'));
}, []);            // [] = run once after the first render
```

## Conditional rendering

```tsx
{loading && <p>Loading...</p>}                      // show only if true
{error && <p style={{ color: 'red' }}>{error}</p>}
{tariff ? <Details tariff={tariff} /> : <p>Not found</p>}
```

Careful: `{list.length && ...}` renders `0` when the list is empty. Write `{list.length > 0 && ...}`.

## Lists

```tsx
<ul>
  {results.map((res) => (
    <li key={res.id}>{res.provider}: {eur.format(res.price / 100)}</li>
  ))}
</ul>
```

`key` must be unique and stable, so use the id, not the array index.

## Sort and filter (while rendering)

```ts
const filtered = filter === 'All'
  ? results
  : results.filter((r) => r.deductible === Number(filter));

const sorted = [...filtered].sort((a, b) => a.price - b.price);   // copy first!
```

- `.sort()` changes the array in place, so sort a copy `[...array]`, never the state itself.
- Numbers: `a.price - b.price` (ascending), `b.price - a.price` (descending).
- Strings: `a.provider.localeCompare(b.provider)`.
- `.filter(callback)` returns a new array, and `.find(callback)` returns one item or `undefined`.

## JSX rules that cost time

```tsx
{cond && (
  <>                                  {/* one parent: a Fragment adds no extra DOM */}
    <button>Report Claim</button>
    <button>Withdraw</button>
  </>
)}

{error ? <p>{error}</p> : !claim ? <p>Loading...</p> : <Details />}   // nest with ( ), never { }
```

- After `&&` or `?` you need **one** expression, so wrap siblings in `<> </>`.
- `{ }` opens JavaScript only directly in JSX. Inside JavaScript, a `{` starts an object: group with `( )`.
- `{ }` takes an expression, not a statement: no `for`, `if` or `try` inside JSX. Use `.map()` and ternaries.
- Attribute values need `{ }` unless they are a quoted string: `onClick={...}`, not `onClick=...`.
- Text is literal: `<>error</>` shows the word "error". `<>{error}</>` shows the value.

## Event handlers: pass a function, don't call it

```tsx
<button onClick={() => save(formData)}>Save</button>    // runs on click
<button onClick={save(formData)}>Save</button>          // WRONG: runs on every render
```

`value` is data and `onChange` is the function: `value={state.x} onChange={(e) => ...}`.

## Union types → dropdown

```ts
export const DAMAGE_TYPES = ['Storm', 'Fire', 'Water', 'Burglary'] as const;  // a real value
export type DamageType = typeof DAMAGE_TYPES[number];                          // derived type
```

```tsx
<select value={form.damageType}
  onChange={(e) => setForm({ ...form, damageType: e.target.value as DamageType })}>
  {DAMAGE_TYPES.map((type) => (
    <option key={type} value={type}>{type}</option>
  ))}
</select>
```

- Types are deleted at runtime, so you can't loop over a type, only over an array.
- `as const` keeps the exact strings. Without it, the type is just `string`.
- `.map((item, index) => ...)`: the item comes first.

## Early returns for loading and errors

```tsx
const [claim, setClaim] = useState<ClaimDetails>();     // starts undefined, not null
const [error, setError] = useState<string | null>(null);

if (error && !claim) return <p>{error}</p>;   // loading failed
if (!claim) return <p>Loading...</p>;         // still loading
return <p>{claim.status}</p>;                 // claim is set here: no ?. needed
```

- Order matters: check the error first, or a failed load shows "Loading..." forever.
- Use `!claim`, which catches both `undefined` and `null`.
- Keep a **separate** state for errors from a later action (e.g. `updateError`), or they hide the page.
- Narrowing doesn't reach into other functions: in a handler, add `if (!claim) return;`.
- Use `?.` only where a value can really be missing. Elsewhere it hides bugs.

## Never call a state setter during render

```tsx
if (error) { setError(error); }   // WRONG: "Too many re-renders"
```

Call setters only in event handlers, in `useEffect` and in fetch callbacks.

## URL params and navigation

```tsx
const { contractNumber } = useParams();      // object destructuring { }, not [ ]
const navigate = useNavigate();              // at the top of the component
navigate(`/claim/${data.claimId}/status`);   // inside the handler
```

- Params are `string | undefined`, so add a fallback: `contractNumber ?? ''`.
- `redirect()` only works in loaders and actions. In components, use `useNavigate`.
- Template strings: `` `/claim/${id}` ``, with `$` before the `{`.

## fetch details

```ts
const response = await fetch(url, options);
const data = await response.json();   // call it: .json() — and only once per response
```

- Show backend errors with a fallback: `setError(data.message ?? 'Something went wrong')`.
- Clear old messages at the **start** of the handler: `setError(null); setSuccess(null);`.
- `catch` without a variable is fine: `catch { setError('Server not reachable'); }`.
- `catch (e)` is `unknown`, and an `Error` has `.message`, not `.value`.
- `try` is a statement, not a value. Put the whole flow inside it, not `const x = try ...`.

## Operators

- `a || b`: `b` if `a` is falsy (`0`, `''`, `null`, `undefined`).
- `a ?? b`: `b` only if `a` is `null` or `undefined`.
- `a | b` is bitwise OR on numbers, not a fallback.
- `x / 100 + ' €' || 'pending'` never falls back, because a non-empty string is truthy. Check `x === null` first.

## Number inputs

- Starting state `0` displays "0", and the digits you type get appended. Use `value={state.amount || ''}`.
- Enter euros, send cents: `Math.round(euros * 100)`. `19.99 * 100` is `1998.9999…`.
- For decimals, add `step="0.01"`.

## Money formatting

```ts
const eur = new Intl.NumberFormat('de-DE', { style: 'currency', currency: 'EUR' });
eur.format(1234.5);   // "1.234,50 €"
```

Create it once, outside the component.

## Components and props

```tsx
interface ResultListProps {
  results: QuoteResult[];
}

export function ResultList({ results }: ResultListProps) {
  return <ul>...</ul>;
}

<ResultList results={sortedResults} />
```

- Props flow down, from parent to child. A child changes parent state through a function prop:
  `setResponseData: (data: QuoteResponse | null) => void`.
- If two pages need the same data, **lift the state up** into their common parent (here `App`).

## React Router

```tsx
// main.tsx
<BrowserRouter><App /></BrowserRouter>

// App.tsx
<Routes>
  <Route path="/" element={<QuoteForm ... />} />
  <Route path="/tariffs/:id" element={<TariffDetail results={results} />} />
</Routes>

// link (no page reload)
<Link to={`/tariffs/${res.id}`}>Details</Link>

// TariffDetail.tsx
const { id } = useParams();                                  // always a string!
const tariff = results.find((t) => t.id === Number(id));     // undefined -> show "not found"
```

Imports come from `'react-router'`. After a browser refresh, state is empty, so the detail page must handle "not found".

## Mobile check

- In DevTools, use the device toolbar (Ctrl+Shift+M) at a 375 px width.
- `index.html` needs `<meta name="viewport" content="width=device-width, initial-scale=1.0">` (Vite adds it).
- Inputs and buttons should be at least about 44 px high, with `width: 100%` on small screens.

```css
@media (max-width: 600px) {
  form input, form select, form button { width: 100%; }
}
```
