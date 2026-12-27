import { Routes, Route } from 'react-router';
import './App.css';
import { QuoteForm } from './components/QuoteForm';
import { TariffDetail } from './components/TariffDetail';
function App() {
  return (
    <>
      <h1>InsureX</h1>
      <Routes>
        <Route path="/" element={<QuoteForm/>}/>

        <Route path="/tariffs/:id" element={<TariffDetail/>}/>
      </Routes>
    </>
  );
}

export default App;
