import type { QuoteResult } from '../types';
import { Link, useParams } from 'react-router';
const eur = new Intl.NumberFormat('de-DE', {
  style: 'currency',
  currency: 'EUR',
});
interface TariffDetailsProps {
  results: QuoteResult[];
}
export function TariffDetail({ results }: TariffDetailsProps) {
  const { id } = useParams();
  const tariffDetail = results.find((a) => {
    return a.id === Number(id);
  });
  return (
    <>
      <h2>Tariff Details</h2>
      <h6>ID:{id}</h6>
      {tariffDetail ? (
        <>
          {tariffDetail.provider}'s {tariffDetail.name} @{' '}
          {eur.format(tariffDetail.price / 100)}. Deductible:{' '}
          {eur.format(tariffDetail.deductible)}
        </>
      ) : (
        <>Error: 404: Tariff not found </>
      )}
      <br />
      <button>
        <Link to="/" style={{textDecoration:"none"}}>Back</Link>
      </button>
    </>
  );
}
