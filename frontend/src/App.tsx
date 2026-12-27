import { Routes, Route } from 'react-router';
import './App.css';
import { useState } from 'react';
import type { QuoteResponse } from './types';
import { QuoteForm } from './components/QuoteForm';
import { TariffDetail } from './components/TariffDetail';
function App() {
  const [responseData, setResponseData] = useState<QuoteResponse | null>(null);
  return (
    <>
      <h1>InsureX</h1>
      <Routes>
        <Route path="/" element={<QuoteForm responseData={responseData} setResponseData={setResponseData}/>}/>

        <Route path="/tariffs/:id" element={<TariffDetail results={(responseData ? responseData?.results : [])}/>} />
      </Routes>
    </>
  );
}

export default App;
