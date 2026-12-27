import { useState } from 'react';
import type {
  Deductible,
  QuoteRequest,
  QuoteResponse,
  QuoteResult,
  SortBy,
} from '../types';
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
  const [responseData, setResponseData] = useState<QuoteResponse | null>(null);
  const [sortBy, setSortBy] = useState<SortBy>('ASC_price');
  const [filter, setFilter] = useState<string>('All');
  const filteredResult = responseData
    ? applyFilter(filter, responseData?.results)
    : [];
  const sortedResults = responseData
    ? updateSortList(sortBy, filteredResult)
    : [];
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

      {responseData !== null && (
        <>
          <div>
            <label htmlFor="sort">Sort By:</label>
            <select
              id="sort"
              name="sort"
              value={sortBy}
              onChange={(e) => setSortBy(e.target.value as SortBy)}
            >
              <option value="ASC_price">Low to High (Price)</option>
              <option value="DSC_price">High to Low (Price)</option>
              <option value="ASC_deductibles">Low to High (Deductibles)</option>
              <option value="DSC_deductibles">High to Low (Deductibles)</option>
              <option value="ASC_provider">Low to High (Provider)</option>
              <option value="DSC_provider">High to Low (Provider)</option>
            </select>
            &nbsp;
            <label htmlFor="filter">Deductible:</label>
            <select
              id="filter"
              name="filter"
              value={filter}
              onChange={(e) => setFilter(e.target.value)}
            >
              <option value="All">All</option>
              <option value="Zero">0</option>
              <option value="Min">150</option>
              <option value="LowerMid">300</option>
              <option value="UpperMid">500</option>
              <option value="Max">1000</option>
            </select>
          </div>
          <br />

          <ul>
            {sortedResults?.map((res) => (
              <li key={res.id}>
                {res.provider}'s {res.name} @ {eur.format(res.price / 100)}.
                Deductible: {eur.format(res.deductible)}
              </li>
            ))}
          </ul>
        </>
      )}
    </>
  );

  //Submit Function
  async function getQuotes(e: React.SubmitEvent, quoteRequest: QuoteRequest) {
    e.preventDefault();
    setLoading(true);
    setError(null);
    setResponseData(null);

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
        setResponseData(data);
      } else {
        setError(data?.detail);
      }
    } catch {
      setError('Server Not Reachable');
    } finally {
      setLoading(false);
    }
  }

  //Sort Function
  function updateSortList(sortBy: SortBy, results: Array<QuoteResult>) {
    const sortedResults = [...results];
    const [order, field] = sortBy.split('_');

    if (order === 'ASC') {
      if (field === 'price') {
        sortedResults.sort((a, b) => {
          return a.price - b.price;
        });
      } else if (field === 'provider') {
        sortedResults.sort((a, b) => {
          return a.provider.localeCompare(b.provider);
        });
      } else if (field === 'deductibles') {
        sortedResults.sort((a, b) => {
          return a.deductible - b.deductible;
        });
      }
    } else {
      if (field === 'price') {
        sortedResults.sort((a, b) => {
          return b.price - a.price;
        });
      } else if (field === 'provider') {
        sortedResults.sort((a, b) => {
          return b.provider.localeCompare(a.provider);
        });
      } else if (field === 'deductibles') {
        sortedResults.sort((a, b) => {
          return b.deductible - a.deductible;
        });
      }
    }

    return sortedResults;
  }

  function applyFilter(filter: string, results: QuoteResult[]) {
    const filteredArray: QuoteResult[] = [];
    if (filter === 'All') {
      return results;
    } else if (filter === 'Zero') {
      results.forEach((element) => {
        if (element.deductible === 0) {
          filteredArray.push(element);
        }
      });
    } else if (filter === 'Min') {
      results.forEach((element) => {
        if (element.deductible === 150) {
          filteredArray.push(element);
        }
      });
    } else if (filter === 'LowerMid') {
      results.forEach((element) => {
        if (element.deductible === 300) {
          filteredArray.push(element);
        }
      });
    } else if (filter === 'UpperMid') {
      results.forEach((element) => {
        if (element.deductible === 500) {
          filteredArray.push(element);
        }
      });
    } else {
      results.forEach((element) => {
        if (element.deductible === 1000) {
          filteredArray.push(element);
        }
      });
    }
    return filteredArray;
  }
}
