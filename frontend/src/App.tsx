import { Routes, Route } from 'react-router';
import './App.css';
import { useState } from 'react';
import type { QuoteResponse } from './types';
import { QuoteForm } from './components/QuoteForm';
import { TariffDetail } from './components/TariffDetail';
import { ContractDetail } from './components/ContractDetail';
import { ReportClaim } from './components/ReportClaim';
import { ClaimDetails } from './components/ClaimDetails';
import { UpdateClaimStatus } from './components/UpdateClaimStatus';
import { LoginPage } from './components/LoginPage';
function App() {
  const [responseData, setResponseData] = useState<QuoteResponse | null>(null);

  return (
    <>
      <h1>InsureX</h1>
      <Routes>
        <Route path="/" element={<LoginPage />} />
        <Route
          path="/QuoteForm"
          element={
            <QuoteForm
              responseData={responseData}
              setResponseData={setResponseData}
            />
          }
        />

        <Route
          path="/tariffs/:id"
          element={
            <TariffDetail results={responseData ? responseData?.results : []} />
          }
        />
        <Route path="/contracts/:contractNumber" element={<ContractDetail />} />
        <Route path="/claim/:contractNumber" element={<ReportClaim />} />
        <Route path="/claim/:claimId/status" element={<ClaimDetails />} />
        <Route path="/claim/:claimId/update" element={<UpdateClaimStatus />} />
      </Routes>
    </>
  );
}

export default App;
