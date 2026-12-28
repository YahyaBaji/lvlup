import { useState, useEffect, useRef } from 'react';
import { useSearchParams } from 'react-router-dom';
import { Link } from 'react-router-dom';
import { Mail, CheckCircle2, ArrowRight } from 'lucide-react';
import { Button } from '../components/Button';
import { Input } from '../components/Input';
import { auth } from '../api/endpoints';

export default function VerifyEmail() {
  const [searchParams] = useSearchParams();
  const token = searchParams.get('token') || '';
  const initialEmail = searchParams.get('email') || (typeof sessionStorage !== 'undefined' ? sessionStorage.getItem('lvlup_verify_email') : '') || '';
  const [email, setEmail] = useState(initialEmail);
  const [status, setStatus] = useState('idle'); // idle | verifying | success | error
  const [error, setError] = useState('');
  const [notice, setNotice] = useState('');
  const [resending, setResending] = useState(false);
  const verifyStartedRef = useRef(false);

  useEffect(() => {
    if (!token || verifyStartedRef.current) return;
    verifyStartedRef.current = true;
    verify(token);
  }, [token]);

  const verify = async (verifyToken) => {
    setStatus('verifying');
    setError('');
    try {
      await auth.verifyEmail(verifyToken);
      setStatus('success');
      if (typeof sessionStorage !== 'undefined') {
        sessionStorage.removeItem('lvlup_verify_email');
      }
    } catch (err) {
      verifyStartedRef.current = false;
      setStatus('error');
      setError(err.response?.data?.error || 'Verification failed');
    }
  };

  const resend = async () => {
    setError('');
    setNotice('');
    const target = email.trim();
    if (!target) {
      setError('Enter the email address you registered with.');
      return;
    }
    setResending(true);
    try {
      await auth.resendVerification(target);
      setNotice('If that email is registered and unverified, a new verification link has been sent.');
    } catch (err) {
      setError(err.response?.data?.error || 'Failed to resend verification email');
    } finally {
      setResending(false);
    }
  };

  if (status === 'success') {
    return (
      <div className="min-h-screen bg-gray-900 flex flex-col items-center justify-center px-4">
        <div className="text-center">
          <div className="w-16 h-16 bg-green-600/20 rounded-full flex items-center justify-center mx-auto mb-6">
            <CheckCircle2 className="w-8 h-8 text-green-400" />
          </div>
          <h2 className="text-2xl font-bold text-white mb-2">Email verified!</h2>
          <p className="text-gray-400 mb-6">Your account is ready. Sign in to start matching with teammates.</p>
          <Link to="/login" className="inline-flex items-center bg-purple-600 hover:bg-purple-500 text-white px-6 py-3 rounded-xl font-medium">
            Sign in <ArrowRight className="w-4 h-4 ml-2" />
          </Link>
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
      <div className="flex-1 flex flex-col items-center justify-center px-4 py-8">
      <div className="w-full max-w-md">
        <div className="text-center mb-8">
          <div className="w-12 h-12 bg-purple-600 rounded-xl flex items-center justify-center mx-auto mb-4">
            <Mail className="w-6 h-6 text-white" />
          </div>
          <h2 className="text-2xl font-bold text-white mb-2">Verify your email</h2>
          <p className="text-gray-400">If email delivery is active, a verification link is on its way. You can also use LvlUp right away.</p>
        </div>

        {status === 'verifying' && (
          <div className="mb-4 text-center text-sm text-gray-400">Verifying your email...</div>
        )}

        {status === 'error' && (
          <div className="mb-4 p-4 bg-red-900/20 border border-red-500/30 rounded-lg text-red-400 text-sm">
            {error}
          </div>
        )}

        {notice && (
          <div className="mb-4 p-4 bg-green-900/20 border border-green-500/30 rounded-lg text-green-400 text-sm">
            {notice}
          </div>
        )}

        <div className="space-y-3">
          <Input
            id="verify_email"
            label="Email"
            type="email"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            placeholder="you@example.com"
          />
          <Button
            variant="outline"
            onClick={resend}
            disabled={resending}
            className="w-full"
          >
            {resending ? 'Sending...' : 'Resend Verification Email'}
          </Button>
          <Link to="/login" className="mt-2 flex items-center justify-center gap-2 w-full bg-purple-600 hover:bg-purple-500 text-white px-4 py-3 rounded-xl font-medium transition-colors">
            Continue to Sign In <ArrowRight className="w-4 h-4" />
          </Link>
          <p className="text-center text-xs text-gray-500">Email verification is optional to start matching.</p>
        </div>
      </div>
      </div>
    </div>
  );
}
