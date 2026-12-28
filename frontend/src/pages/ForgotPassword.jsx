import { useState } from 'react';
import { Link } from 'react-router-dom';
import { Mail, ArrowLeft, ArrowRight, KeyRound } from 'lucide-react';
import { Button } from '../components/Button';
import { Input } from '../components/Input';
import { auth } from '../api/endpoints';

export default function ForgotPassword() {
  const [email, setEmail] = useState('');
  const [error, setError] = useState('');
  const [sent, setSent] = useState(false);
  const [localResetPath, setLocalResetPath] = useState('');
  const [loading, setLoading] = useState(false);

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError('');
    setLoading(true);
    try {
      const res = await auth.forgotPassword(email.trim());
      setSent(true);
      const url = res.data?.dev_reset_url;
      if (url && typeof url === 'string') {
        try {
          const parsed = new URL(url, window.location.origin);
          setLocalResetPath(parsed.pathname + parsed.search);
        } catch {
          setLocalResetPath('');
        }
      } else {
        setLocalResetPath('');
      }
    } catch (err) {
      setError(err.response?.data?.error || err.response?.data?.message || 'Failed to send reset email. Please try again.');
    } finally {
      setLoading(false);
    }
  };

  if (sent) {
    return (
      <div className="min-h-screen bg-gray-900 flex flex-col">
        <nav className="border-b border-gray-800 px-6 py-4">
          <Link to="/" className="inline-flex items-center" aria-label="LvlUp home">
            <img src="/logo.png" alt="LvlUp" className="h-14 w-auto object-contain sm:h-16" />
          </Link>
        </nav>
        <div className="flex-1 flex items-center justify-center px-4 py-10">
          <div className="w-full max-w-md text-center">
            <div className="w-16 h-16 bg-green-600/20 rounded-full flex items-center justify-center mx-auto mb-6">
              <Mail className="w-8 h-8 text-green-400" />
            </div>
            <h2 className="text-2xl font-bold text-white mb-2">Check your email</h2>
            <p className="text-gray-400 mb-6">
              If an account exists for <span className="text-gray-200 break-all">{email}</span>, a password reset link has been sent. Please also check your spam folder.
            </p>

            {localResetPath && (
              <div className="mb-6 p-4 rounded-xl bg-purple-900/20 border border-purple-500/40 text-left">
                <p className="text-sm font-medium text-purple-200 mb-2 flex items-center gap-2">
                  <KeyRound className="w-4 h-4 shrink-0" /> Direct reset link (local mode)
                </p>
                <p className="text-xs text-gray-400 mb-3">
                  Email SMTP is not configured on this machine yet, so you can reset your password directly with this secure link:
                </p>
                <Link
                  to={localResetPath}
                  className="inline-flex items-center justify-center gap-2 w-full bg-purple-600 hover:bg-purple-500 text-white px-4 py-2.5 rounded-lg font-medium text-sm transition-colors"
                >
                  Open Reset Link <ArrowRight className="w-4 h-4" />
                </Link>
              </div>
            )}

            <Link to="/login" className="inline-flex items-center text-purple-400 hover:text-purple-300 font-medium">
              <ArrowLeft className="w-4 h-4 mr-2" /> Back to sign in
            </Link>
          </div>
        </div>
      </div>
    );
  }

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
            <h2 className="text-2xl font-bold text-white mb-2">Forgot password</h2>
            <p className="text-gray-400">Enter your email to reset your password</p>
          </div>

          {error && (
            <div className="mb-4 p-3 rounded-lg bg-red-900/20 border border-red-500/30 text-red-400 text-sm" role="alert">
              {error}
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
            >
              <Mail className="w-4 h-4 text-gray-500" />
            </Input>

            <Button type="submit" variant="primary" className="w-full" disabled={loading}>
              {loading ? <span className="flex items-center justify-center gap-2"><Spinner size="sm" /> Sending...</span> : 'Send Reset Link'}
            </Button>
          </form>

          <p className="mt-6 text-center text-sm text-gray-400">
            Remember your password?{' '}
            <Link to="/login" className="text-purple-400 hover:text-purple-300 font-medium">
              Sign in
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
