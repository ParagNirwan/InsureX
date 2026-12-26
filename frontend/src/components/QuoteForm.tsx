import { useState } from 'react';
import type { Deductible, QuoteRequest, QuoteResponse } from '../types';
const eur = new Intl.NumberFormat('de-DE', {
  style: 'currency',
  currency: 'EUR',
});
export function QuoteForm() {
  const [quoteRequest, setQuoteRequest] = useState<QuoteRequest>({
    carBrand: '',
    carYear: 2000,
    driverAge: 18,
    postcode: '',
    deductible: 0,
  });
  const [loading, setLoading] = useState<boolean>(false);
  const [error, setError] = useState<string | null>(null);
  const [result, setResult] = useState<QuoteResponse | null>(null);

  return (
    <>
      {loading && (
        <div>
          <h1>Loading...</h1>
        </div>
      )}

      <form onSubmit={(e) => getQuotes(e, quoteRequest)}>
        <div>
          <label htmlFor="carBrand">Car Brand:</label>
          <input
            type="text"
            name="carBrand"
            id="carBrand"
            value={quoteRequest.carBrand}
            onChange={(e) =>
              setQuoteRequest({ ...quoteRequest, carBrand: e.target.value })
            }
          />
        </div>
        <div>
          <label htmlFor="carYear">Year of Manufacturing:</label>
          <input
            type="number"
            name="carYear"
            id="carYear"
            min={1920}
            max={2027}
            value={quoteRequest.carYear}
            onChange={(e) =>
              setQuoteRequest({
                ...quoteRequest,
                carYear: e.target.valueAsNumber,
              })
            }
          />
        </div>
        <div>
          <label htmlFor="driverAge">Driver's Age:</label>
          <input
            type="number"
            name="driverAge"
            id="driverAge"
            min={17}
            max={99}
            value={quoteRequest.driverAge}
            onChange={(e) =>
              setQuoteRequest({
                ...quoteRequest,
                driverAge: e.target.valueAsNumber,
              })
            }
          />
        </div>
        <div>
          <label htmlFor="postcode">Postcode:</label>
          <input
            type="text"
            name="postcode"
            id="postcode"
            value={quoteRequest.postcode}
            onChange={(e) =>
              setQuoteRequest({
                ...quoteRequest,
                postcode: e.target.value,
              })
            }
          />
        </div>
        <div>
          <label htmlFor="deductible">Deductible Plan:</label>
          <select
            name="deductible"
            id="deductible"
            value={quoteRequest.deductible}
            onChange={(e) =>
              setQuoteRequest({
                ...quoteRequest,
                deductible: Number(e.target.value) as Deductible,
              })
            }
          >
            <option value="0">Zero (0€)</option>
            <option value="150">Min (150€)</option>
            <option value="300">Lower Mid (300€)</option>
            <option value="500">Upper Mid (500€)</option>
            <option value="1000">Max (1000€)</option>
          </select>
        </div>
        <div>
          <button type="submit" disabled={loading}>
            Get Quote
          </button>
        </div>
        {error && <p style={{ color: 'red' }}>{error}</p>}
      </form>
      <br />
      {result !== null && (
        <ul>
          {result.results.map((res) => (
            <li key={res.id}>
              {res.provider}'s {res.name} @ {eur.format(res.price / 100)}.
              Deductible: {eur.format(res.deductible)}
            </li>
          ))}
        </ul>
      )}
    </>
  );

  //Submit Function
  async function getQuotes(e: React.SubmitEvent, quoteRequest: QuoteRequest) {
    e.preventDefault();
    setLoading(true);
    setError(null);
    setResult(null);

    try {
      const response = await fetch('http://localhost:8000/api/quotes', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        body: JSON.stringify(quoteRequest),
      });
      const data = await response.json();
      if (response.ok) {
        setResult(data);
      } else {
        setError(data?.detail);
      }
    } catch {
      setError('Server Not Reachable');
    } finally {
      setLoading(false);
    }
  }
}
