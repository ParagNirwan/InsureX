import { useState } from 'react';
import { useNavigate } from 'react-router';

interface loginDataInterface {
  email: string;
  password: string;
}

export function LoginPage() {
  const [loginData, setLoginData] = useState<loginDataInterface>({
    email: '',
    password: '',
  });
  const navigate = useNavigate();

  const [error, setError] = useState<string | null>(null);
  return (
    <>
      <form>
        <div>
          <label htmlFor="email">Email: </label>
          <input
            type="email"
            id="email"
            value={loginData.email}
            onChange={(e) => {
              setLoginData({ ...loginData, email: e.target.value });
            }}
          />
        </div>
        <div>
          <label htmlFor="password">Password: </label>
          <input
            type="password"
            id="password"
            value={loginData.password}
            onChange={(e) => {
              setLoginData({ ...loginData, password: e.target.value });
            }}
          />
        </div>
        {error && <p style={{ color: 'red' }}>{error}</p>}
      </form>
      <button onClick={() => login(loginData)}>Login</button>
    </>
  );

  async function login(loginData: loginDataInterface) {
    setError(null);
    if (loginData.email === '' || loginData.password === '') {
      setError('Email and Password cannot be empty');
      return;
    }

    let response;
    try {
      response = await fetch('http://localhost:8000/api/login', {
        method: 'POST',
        credentials: 'include',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
        },
        body: JSON.stringify(loginData),
      });

      if (response.ok) {
        navigate('/QuoteForm');
      } else {
        const data = await response.json();
        setError(data?.message ?? 'Login failed');
      }
    } catch {
      setError('Server not reachable');
    }
  }
}
