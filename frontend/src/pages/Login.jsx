import { useState } from 'react';
import { useNavigate, useLocation } from 'react-router-dom';
import { Link } from 'react-router-dom';
import { Mail, Lock } from 'lucide-react';
import { Button } from '../components/Button';
import { Input } from '../components/Input';
import { auth } from '../api/endpoints';
import { useAuth } from '../contexts/AuthContext';

export default function Login() {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);
  const navigate = useNavigate();
  const location = useLocation();
  const { checkAuth } = useAuth();
  const notice = location.state?.passwordReset
    ? 'Your password has been reset. Sign in with your new password.'
    : location.state?.registered
      ? 'Account created! Sign in to start finding teammates.'
      : '';

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError('');
    setLoading(true);
    try {
      const response = await auth.login({ email, password });
      if (response.data.csrf_token) {
        localStorage.setItem('lvlup_csrf_token', response.data.csrf_token);
      }
      await checkAuth();
      navigate('/');
    } catch (err) {
      setError(err.response?.data?.error || 'Login failed');
    } finally {
      setLoading(false);
    }
  };

  const mentionsEmail = /email/i.test(error);
  const mentionsPassword = /password/i.test(error);
  const isCredentialError = mentionsEmail && mentionsPassword;
  const emailError = error && !isCredentialError && mentionsEmail ? error : undefined;
  const passwordError = error && !isCredentialError && mentionsPassword ? error : undefined;
  const generalError = error && (isCredentialError || (!emailError && !passwordError)) ? error : '';

  return (
    <div className="min-h-screen bg-gray-900 flex flex-col">
      <nav className="border-b border-gray-800 px-6 py-4">
        <Link to="/" className="inline-flex items-center" aria-label="LvlUp home">
          <img src="/logo.png" alt="LvlUp" className="h-14 w-auto object-contain sm:h-16" />
        </Link>
      </nav>
      <div className="flex-1 flex items-center justify-center px-4 py-8">
        <div className="w-full max-w-md">
          <div className="text-center mb-8">
            <div className="w-12 h-12 bg-purple-600 rounded-xl flex items-center justify-center mx-auto mb-4">
              <Lock className="w-6 h-6 text-white" />
            </div>
            <h2 className="text-2xl font-bold text-white mb-2">Welcome back</h2>
            <p className="text-gray-400">Sign in to your LvlUp account</p>
          </div>

          {notice && (
            <div className="mb-4 p-3 rounded-lg bg-green-900/20 border border-green-500/30 text-green-400 text-sm">
              {notice}
            </div>
          )}

          {generalError && (
            <div className="mb-4 p-3 rounded-lg bg-red-900/20 border border-red-500/30 text-red-400 text-sm">
              {generalError}
            </div>
          )}

          <form onSubmit={handleSubmit} className="space-y-4">
            <Input
              id="email"
              label="Email"
              type="email"
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              placeholder="you@example.com"
              required
              error={emailError}
            >
              <Mail className="w-4 h-4 text-gray-500" />
            </Input>
            <Input
              id="password"
              label="Password"
              type="password"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              placeholder="••••••••"
              required
              minLength={8}
              error={passwordError}
            >
              <Lock className="w-4 h-4 text-gray-500" />
            </Input>
            <Button type="submit" variant="primary" className="w-full" disabled={loading}>
              {loading ? <span className="flex items-center gap-2"><Spinner size="sm" /> Signing in...</span> : 'Sign In'}
            </Button>
          </form>

          <p className="mt-6 text-center text-sm text-gray-400">
            Don't have an account?{' '}
            <Link to="/signup" className="text-purple-400 hover:text-purple-300 font-medium">
              Create one
            </Link>
          </p>
          <p className="mt-2 text-center text-sm text-gray-400">
            <Link to="/forgot-password" className="text-purple-400 hover:text-purple-300">
              Forgot password?
            </Link>
          </p>
        </div>
      </div>
    </div>
  );
}

function Spinner({ size = 'sm' }) {
  return (
    <svg
      className={`animate-spin ${size === 'sm' ? 'h-4 w-4' : 'h-6 w-6'}`}
      xmlns="http://www.w3.org/2000/svg"
      fill="none"
      viewBox="0 0 24 24"
    >
      <circle
        className="opacity-25"
        cx="12"
        cy="12"
        r="10"
        stroke="currentColor"
        strokeWidth="4"
      ></circle>
      <path
        className="opacity-75"
        fill="currentColor"
        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
      ></path>
    </svg>
  );
}
