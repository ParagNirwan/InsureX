import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router';
import type { ContractDetailData } from '../types';

export function ContractDetail() {
  const eur = new Intl.NumberFormat('de-DE', {
    style: 'currency',
    currency: 'EUR',
  });
  const [contract, setContract] = useState<ContractDetailData | null>(null);
  const [error, setError] = useState<string | null>(null);
  const contractNumber = useParams().contractNumber;
  useEffect(() => {
    fetch(`http://localhost:8000/api/contracts/${contractNumber}`)
      .then(async (response) => {
        if (!response.ok) {
          setError('Contract not found');
          return;
        }
        setContract(await response.json());
      })
      .catch(() => setError('Server Not Reachable'));
  }, [contractNumber]);

  if (error) return <p style={{ color: 'red' }}>{error}</p>;
  if (contract === null) return <p>Loading…</p>;

  async function withdrawRequest() {
    if (!confirm('Do you really want to withdraw this contract?')) return;
    const response = await fetch(
      `http://localhost:8000/api/contracts/withdraw/${contractNumber}`,
      {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
      },
    );
    const data = await response.json();
    if (!response.ok) {
      setError(data.error);
      return;
    }
    setContract(
      (prev) =>
        prev && {
          ...prev,
          status: data.status,
          installments: prev.installments.filter(
            (installment) => installment.paid,
          ),
        },
    );
  }

  return (
    <>
      {contract.status === 'Active' && (
        <h1>Congratulations !!! 🥳 your insurance is activated</h1>
      )}
      <h2>Insurance Details</h2>
      <p>Status: {contract.status}</p>
      <ul>
        {contract.installments.map((installment) => (
          <li key={installment.dueDate}>
            {installment.dueDate}: {eur.format(installment.amountCents / 100)}
          </li>
        ))}
      </ul>
      <p>Contract number: {contract.contractNumber}</p>
      <p>Yearly premium: {eur.format(contract.yearlyPremium / 100)}</p>

      {contract.status === 'Active' && (
        <>
          <button>
            <Link to= {`/claim/${contractNumber}`} style={{textDecoration:"none", color:"red"}}> Report Claim</Link>
          </button>
          &nbsp;
          <button onClick={withdrawRequest}>Withdraw</button>
        </>
      )}
    </>
  );
}
