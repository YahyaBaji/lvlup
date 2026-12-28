import { Routes, Route, Navigate } from 'react-router-dom';

// Pages
import Landing from './pages/Landing';
import Login from './pages/Login';
import SignUp from './pages/SignUp';
import ForgotPassword from './pages/ForgotPassword';
import ResetPassword from './pages/ResetPassword';
import VerifyEmail from './pages/VerifyEmail';
import Onboarding from './pages/Onboarding';
import Home from './pages/Home';
import Games from './pages/Games';
import Matches from './pages/Matches';
import Requests from './pages/Requests';
import Profile from './pages/Profile';
import Settings from './pages/Settings';
import Chat from './pages/Chat';
import Notifications from './pages/Notifications';
import Admin from './pages/Admin';
import Legal from './pages/Legal';
import NotFound from './pages/NotFound';

// Layout
import { TopNav } from './layout/TopNav';
import { BottomTabBar } from './layout/BottomTabBar';

// Hooks
import { useAuth } from './contexts/AuthContext';
import { useLanguage } from './hooks/useLanguage';

function App() {
  const { user, loading } = useAuth();
  useLanguage();

  const isAuthenticated = !!user;
  const isOnboardingComplete = !!user?.onboarding_completed;

  // Public routes (no auth required)
  const publicRoutes = (
    <Routes>
      <Route path="/" element={<Landing />} />
      <Route path="/login" element={<Login />} />
      <Route path="/signup" element={<SignUp />} />
      <Route path="/forgot-password" element={<ForgotPassword />} />
      <Route path="/reset-password" element={<ResetPassword />} />
      <Route path="/verify-email" element={<VerifyEmail />} />
      <Route path="/terms" element={<Legal page="terms" />} />
      <Route path="/privacy" element={<Legal page="privacy" />} />
      <Route path="/safety" element={<Legal page="safety" />} />
      <Route path="*" element={<NotFound />} />
    </Routes>
  );

  // Onboarding routes (auth required, onboarding incomplete)
  const onboardingRoutes = (
    <Routes>
      <Route path="/onboarding" element={<Onboarding />} />
      <Route path="*" element={<Navigate to="/onboarding" replace />} />
    </Routes>
  );

  // App routes (auth required, onboarding complete)
  const appRoutes = (
    <Routes>
      <Route path="/" element={<Home />} />
      <Route path="/onboarding" element={<Navigate to="/" replace />} />
      <Route path="/games" element={<Games />} />
      <Route path="/matches" element={<Matches />} />
      <Route path="/requests" element={<Requests />} />
      <Route path="/profile" element={<Profile />} />
      <Route path="/profile/:userId" element={<Profile />} />
      <Route path="/settings" element={<Settings />} />
      <Route path="/chat/:matchId" element={<Chat />} />
      <Route path="/notifications" element={<Notifications />} />
      <Route path="/admin" element={user?.role === 'admin' ? <Admin /> : <Navigate to="/" replace />} />
      <Route path="/terms" element={<Legal page="terms" />} />
      <Route path="/privacy" element={<Legal page="privacy" />} />
      <Route path="/safety" element={<Legal page="safety" />} />
      <Route path="*" element={<NotFound />} />
    </Routes>
  );

  return (
    <div className="min-h-screen bg-gray-900 text-white transition-colors duration-300">
      {loading ? (
        <div className="flex h-screen items-center justify-center">
          <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-purple-500"></div>
        </div>
      ) : !isAuthenticated ? (
        publicRoutes
      ) : !isOnboardingComplete ? (
        onboardingRoutes
      ) : (
        <>
          <TopNav user={user} />
          <div className="flex flex-col pt-16 min-h-screen">
            <main className="flex-grow w-full p-4 pb-24 md:p-6">
              {appRoutes}
            </main>
          </div>
          <BottomTabBar />
        </>
      )}
    </div>
  );
}

export default App;
