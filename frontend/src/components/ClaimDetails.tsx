import { useEffect, useState } from 'react';
import { useParams } from 'react-router';
import type { claimDetails } from '../types';
export function ClaimDetails() {
  const { claimId } = useParams();
  const [claim, setClaim] = useState<claimDetails>();
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    fetch(`http://localhost:8000/api/claims/${claimId}`)
      .then(async (response) => {
        if (!response.ok) {
          setError('Claim with id ' + claimId + ' not found');
          return;
        }
        setClaim(await response.json());
      })
      .catch(() => setError('Server Not Reachable'));
  }, [claimId]);
  if (error) {
    return <>{error}</>;
  } else if (!claim) {
    return <>Loading...</>;
  }
  return (
    <>
      <div>
        <p>Claim ID : {claim.id}</p>
        <p>Claim Status : {claim.status}</p>
        <p>Claimed Amount : {claim.claimedAmountCents / 100} €</p>
        <p>
          Payout :{' '}
          {claim.payout === null
            ? 'Approval Pending'
            : claim?.payout / 100 + ' €'}
        </p>
        <p>Damage Type : {claim.damageType}</p>
        <p>Description : {claim.description || 'No Description Provided'}</p>
        <p>Damage Date : {claim.damageDate}</p>
      </div>
    </>
  );
}
