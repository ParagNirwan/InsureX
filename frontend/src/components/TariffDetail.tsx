import type { QuoteResult } from '../types';
import { Link, useParams } from 'react-router';
import { ContractForm } from './ContractForm';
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
      <h2>Tariff Details: {tariffDetail?.provider}</h2>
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
      {tariffDetail ? (
        <>
          {tariffDetail.provider}'s {tariffDetail.name} ...
          <ContractForm quoteResultId={tariffDetail.quoteResultId} />
        </>
      ) : (
        <button>
          <Link to={`/buyTariff`} style={{ textDecoration: 'none' }}>
            Buy this Tariff
          </Link>
        </button>
      )}

      <br />
      <button>
        <Link to="/" style={{ textDecoration: 'none' }}>
          Back
        </Link>
      </button>
    </>
  );
}
