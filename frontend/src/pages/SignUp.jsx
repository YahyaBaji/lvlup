import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { Link } from 'react-router-dom';
import { Mail, Lock, Calendar, FileCheck, ArrowRight } from 'lucide-react';
import { Button } from '../components/Button';
import { Input } from '../components/Input';
import { auth } from '../api/endpoints';
import { useAuth } from '../contexts/AuthContext';

function calculateAge(birthDate) {
  if (!birthDate) return null;
  const birth = new Date(`${birthDate}T00:00:00`);
  if (Number.isNaN(birth.getTime())) return null;
  const today = new Date();
  let age = today.getFullYear() - birth.getFullYear();
  const monthDiff = today.getMonth() - birth.getMonth();
  if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birth.getDate())) {
    age -= 1;
  }
  return age;
}

export default function SignUp() {
  const [form, setForm] = useState({
    email: '',
    password: '',
    birth_date: '',
    interface_language: 'en',
    terms: false,
  });
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);
  const navigate = useNavigate();
  const { checkAuth } = useAuth();

  const age = calculateAge(form.birth_date);
  const localAgeError = age !== null && age < 13 ? 'You must be at least 13 years old' : null;

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError('');
    if (localAgeError) {
      setError(localAgeError);
      return;
    }
    setLoading(true);
    try {
      await auth.register(form);
      try {
        sessionStorage.setItem('lvlup_verify_email', form.email.trim());
      } catch {
        // sessionStorage may be unavailable
      }
      // Sign the new user in right away so they can start onboarding immediately.
      // Email verification remains optional and the link was still emailed.
      try {
        const loginRes = await auth.login({ email: form.email, password: form.password });
        if (loginRes.data?.csrf_token) {
          localStorage.setItem('lvlup_csrf_token', loginRes.data.csrf_token);
        }
        await checkAuth();
        navigate('/');
      } catch {
        navigate('/login', { state: { registered: true, email: form.email } });
      }
    } catch (err) {
      setError(err.response?.data?.error || 'Registration failed');
    } finally {
      setLoading(false);
    }
  };

  const emailError = error && /email/i.test(error) ? error : undefined;
  const passwordError = error && /password/i.test(error) ? error : undefined;
  const birthError = error && /(age|young|birth)/i.test(error) ? error : localAgeError || undefined;
  const generalError = error && !emailError && !passwordError && !birthError ? error : '';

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
              <FileCheck className="w-6 h-6 text-white" />
            </div>
            <h2 className="text-2xl font-bold text-white mb-2">Create account</h2>
            <p className="text-gray-400">Join LvlUp and find your teammates</p>
          </div>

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
              value={form.email}
              onChange={(e) => setForm({ ...form, email: e.target.value })}
              placeholder="you@example.com"
              required
              error={emailError}
            >
              <Mail className="w-4 h-4 text-gray-500" />
            </Input>

            <Input
              id="password"
              label="Password (min 8 characters)"
              type="password"
              value={form.password}
              onChange={(e) => setForm({ ...form, password: e.target.value })}
              placeholder="••••••••"
              required
              minLength={8}
              error={passwordError}
            >
              <Lock className="w-4 h-4 text-gray-500" />
            </Input>

            <Input
              id="birth_date"
              label="Birth Date"
              type="date"
              value={form.birth_date}
              onChange={(e) => setForm({ ...form, birth_date: e.target.value })}
              required
              error={birthError}
            >
              <Calendar className="w-4 h-4 text-gray-500" />
            </Input>

            <div className="mb-4">
              <label className="block text-sm font-medium text-gray-300 mb-2">Interface Language</label>
              <div className="flex gap-2">
                {['en', 'fr', 'ar'].map((lang) => (
                  <button
                    key={lang}
                    type="button"
                    onClick={() => setForm({ ...form, interface_language: lang })}
                    className={`w-10 h-10 rounded-lg flex items-center justify-center text-sm font-medium border transition-colors ${
                      form.interface_language === lang
                        ? 'bg-purple-600 border-purple-600 text-white'
                        : 'bg-gray-800 border-gray-700 text-gray-300 hover:text-white'
                    }`}
                    title={lang.toUpperCase()}
                  >
                    {lang.toUpperCase()}
                  </button>
                ))}
              </div>
            </div>

            <div className="flex items-start gap-2">
              <input
                id="terms"
                type="checkbox"
                checked={form.terms}
                onChange={(e) => setForm({ ...form, terms: e.target.checked })}
                required
                className="w-4 h-4 text-purple-600 bg-gray-800 border-gray-600 rounded focus:ring-purple-500 mt-0.5"
              />
              <label htmlFor="terms" className="text-sm text-gray-300 leading-relaxed">
                I agree to the{' '}
                <Link to="/terms" className="text-purple-400 hover:text-purple-300">Terms of Service</Link>{' '}
                and{' '}
                <Link to="/privacy" className="text-purple-400 hover:text-purple-300">Privacy Notice</Link>
              </label>
            </div>

            <Button type="submit" variant="primary" className="w-full" disabled={loading}>
              {loading ? <span className="flex items-center gap-2"><Spinner size="sm" /> Creating account...</span> : <span className="flex items-center gap-2">Create Account <ArrowRight className="w-4 h-4" /></span>}
            </Button>
          </form>

          <p className="mt-6 text-center text-sm text-gray-400">
            Already have an account?{' '}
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
