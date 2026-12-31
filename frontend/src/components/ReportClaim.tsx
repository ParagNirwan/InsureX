import { useState } from 'react';
import { type claimsForm, type damageTypes, DAMAGE_TYPES } from '../types';
import { useParams, useNavigate } from 'react-router';
export function ReportClaim() {
  const navigate = useNavigate();
  const { contractNumber } = useParams();
  const [claimsFormData, setClaimsFormData] = useState<claimsForm>({
    contractNumber: contractNumber || '',
    damageType: DAMAGE_TYPES[0],
    claimedAmountCents: 0,
    damageDate: '',
    description: '',
  });
  const [error, setError] = useState<string | null>(null);

  return (
    <>
      <form id="claimsForm" name="claimsForm">
        <div>
          <label htmlFor="damageType">Damage Type: </label>
          <select
            id="damageType"
            onChange={(e) =>
              setClaimsFormData({
                ...claimsFormData,
                damageType: e.target.value as damageTypes,
              })
            }
          >
            {DAMAGE_TYPES.map((type) => (
              <option key={type} value={type}>
                {type}
              </option>
            ))}
          </select>
        </div>
        <div>
          <label htmlFor="claimedAmountCents">Claimed Amount in €: </label>
          <input
            type="number"
            id="claimedAmountCents"
            name="claimedAmountCents"
            placeholder="example: 2000"
            value={claimsFormData.claimedAmountCents || ''}
            onChange={(e) =>
              setClaimsFormData({
                ...claimsFormData,
                claimedAmountCents: Number(e.target.value),
              })
            }
          ></input>
        </div>
        <div>
          <label htmlFor="damageDate">Damage Date: </label>
          <input
            type="date"
            id="damageDate"
            name="damageDate"
            value={claimsFormData.damageDate}
            onChange={(e) =>
              setClaimsFormData({
                ...claimsFormData,
                damageDate: e.target.value,
              })
            }
          ></input>
        </div>
        <div>
          <label htmlFor="description">Description:</label>
          <br />
          <textarea
            name="description"
            id="description"
            style={{ resize: 'none', width: '200px', height: '50px' }}
            maxLength={200}
            value={claimsFormData.description || ''}
            onChange={(e) =>
              setClaimsFormData({
                ...claimsFormData,
                description: e.target.value,
              })
            }
          ></textarea>
          <p style={{ color: 'gray' }}>
            {claimsFormData.description?.length}/200
          </p>
        </div>
      </form>
      <button onClick={() => submitClaim(claimsFormData)}>Submit Claim</button>
      {error && <span style={{ color: 'red' }}>{error}</span>}
    </>
  ); 

  async function submitClaim(claimsFormData: claimsForm) {
    setError(null);
    let response;
    try {
      response = await fetch('http://localhost:8000/api/claims', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        // the input is in euros, the backend expects cents
        body: JSON.stringify({
          ...claimsFormData,
          claimedAmountCents: Math.round(claimsFormData.claimedAmountCents * 100),
        }),
      });
      const data = await response?.json();
      if (response?.ok) {
        console.log(response);
        navigate(`/claim/${data.claimId}/status`);
      } else {
        setError(
          data?.message || 'Something went wrong, please try again later',
        );
      }
    } catch (e: any) {
      setError(e.message);
    }
  }
}
