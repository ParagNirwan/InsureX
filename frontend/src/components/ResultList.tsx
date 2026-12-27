import { Link } from 'react-router';
import type { QuoteResult } from '../types';

interface ResultListProps {
  results: QuoteResult[];
}
const eur = new Intl.NumberFormat('de-DE', {
  style: 'currency',
  currency: 'EUR',
});

export function ResultList({ results }: ResultListProps) {
  return (
    <ul>
      {results?.map((res) => (
        <li key={res.id}>
          <Link to={`/tariffs/${res.id}`}>
            
            {res.provider}'s {res.name} @ {eur.format(res.price / 100)}.
            Deductible: {eur.format(res.deductible)}
          </Link>
        </li>
      ))}
    </ul>
  );
}
