import { useParams } from 'react-router';
import { updateClaimStatusType } from '../types';
import type { claimDetails, claimStatus, claimStatusInterface } from '../types';
import { useEffect, useState } from 'react';

export function UpdateClaimStatus() {
  const [error, setError] = useState<string | null>(null);
  const [claim, setClaim] = useState<claimDetails | null>(null);
  const { claimId } = useParams();
  const [successMessage, setSuccessMessage] = useState<string | null>(null);
  const [claimStatusData, setClaimStatusData] = useState<claimStatusInterface>({
    updateStatusTo: updateClaimStatusType[0],
  });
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
  if (error && !claim) {
    return <>{error}</>;
  }
  if (!claim) {
    return <>Loading...</>;
  }
  return (
    <>
      <div>Update Status For Claim id: {claimId}</div>
      <div>Current Claim: {claim.status}</div>
      <form>
        <label htmlFor="statusUpdate">Status</label>

        <select
          id="statusUpdate"
          value={claimStatusData.updateStatusTo}
          onChange={(e) =>
            setClaimStatusData({
              ...claimStatusData,
              updateStatusTo: e.target.value as claimStatus,
            })
          }
        >
          {updateClaimStatusType.map((type) => (
            <option key={type} id={type} value={type}>
              {type}
            </option>
          ))}
        </select>
      </form>
      <button onClick={() => requestStatusUpdate(Number(claimId))}>
        Update Status
      </button>
      {error && (
        <div>
          <span style={{ color: 'red' }}>{error}</span>
        </div>
      )}
      {successMessage && (
        <div>
          <span style={{ color: 'green' }}>{successMessage}</span>
        </div>
      )}
    </>
  );

  async function requestStatusUpdate(claimId: number) {
    if (!claim) return;
    setError(null);
    setSuccessMessage(null);
    let response;
    try {
      response = await fetch(
        'http://localhost:8000/api/claims/' + claimId + '/status',
        {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
          },
          body: JSON.stringify(claimStatusData),
        },
      );
      const data = await response?.json();
      if (response?.ok) {
        setClaim({ ...claim, status: data.status, payout: data.payout });
        if (data?.payout && data?.payout > 0) {
          setSuccessMessage(
            'Status Update Success. Payout calculated is : ' +
              data?.payout / 100 +
              '€',
          );
        } else setSuccessMessage('Status Update Successful');
      } else {
        setError(data?.message);
      }
    } catch {
      setError('Something went wrong');
    }
  }
}
