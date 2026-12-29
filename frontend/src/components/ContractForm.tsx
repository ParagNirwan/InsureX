import { useState } from 'react';
import type {
  contractFormData,
  contractSuccessData,
} from '../types';
import { useNavigate } from 'react-router';

interface contractFormProps {
  quoteResultId: number;
}

export function ContractForm({ quoteResultId }: contractFormProps) {
  const [loading, setLoading] = useState<boolean>(false);
  const [error, setError] = useState<string | null>(null);
  const [contractFormData, setContractFormData] = useState<contractFormData>({
    firstName: '',
    lastName: '',
    phone: '',
    email: '',
    quoteResultId: quoteResultId,
    paymentInterval: 1,
  });
  const navigate = useNavigate();
  
  return (
    <>
      <h1>Contract Form</h1>
      <form onSubmit={(e) => submitForm(e, contractFormData)}>
        <div>
          <label htmlFor="firstName">First Name:</label>
          <input
            type="text"
            name="firstName"
            id="firstName"
            required
            value={contractFormData.firstName}
            onChange={(e) =>
              setContractFormData({
                ...contractFormData,
                firstName: e.target.value,
              })
            }
          />
        </div>
        <div>
          <label htmlFor="lastName">Last Name:</label>
          <input
            type="text"
            name="lastName"
            id="lastName"
            value={contractFormData.lastName}
            onChange={(e) =>
              setContractFormData({
                ...contractFormData,
                lastName: e.target.value,
              })
            }
          />
        </div>
        <div>
          <label htmlFor="phone">Phone Number:</label>
          <input
            type="text"
            name="phone"
            id="phone"
            required
            value={contractFormData.phone}
            onChange={(e) =>
              setContractFormData({
                ...contractFormData,
                phone: e.target.value,
              })
            }
          />
        </div>
        <div>
          <label htmlFor="email">Email ID:</label>
          <input
            type="email"
            name="email"
            id="email"
            value={contractFormData.email}
            onChange={(e) =>
              setContractFormData({
                ...contractFormData,
                email: e.target.value,
              })
            }
          />
        </div>
        <div>
          <label htmlFor="paymentInterval">Payment Interval:</label>
          <select
            required
            value={contractFormData.paymentInterval}
            onChange={(e) =>
              setContractFormData({
                ...contractFormData,
                paymentInterval: Number(e.target.value) as 1 | 4 | 12,
              })
            }
          >
            <option value={12}>Monthly</option>
            <option value={4}>Quarterly</option>
            <option value={1}>Yearly</option>
          </select>
        </div>
        {error && <p style={{ color: 'red' }}>{error}</p>}
        {!loading && (
          <div>
            <button type="submit">Confirm Payment</button>
          </div>
        )}
      </form>
    </>
  );

  async function submitForm(
    e: React.SubmitEvent,
    contractFormData: contractFormData,
  ) {
    e.preventDefault();
    setLoading(true);
    setError(null);
    console.log(contractFormData);
    try {
      const response = await fetch('http://localhost:8000/api/contracts', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        body: JSON.stringify(contractFormData),
      });
      const data = await response.json();
      if (response.ok) {
       
        navigate(`/contracts/${data.contractNumber}`);
      } else if (response.status === 409) {
        setError('This tariff is sold out.');
      } else {
        setError(data?.detail ?? 'Please check your input.');
      }
    } catch {
      setError('Server Not Reachable');
    } finally {
      setLoading(false);
    }
  }
}
