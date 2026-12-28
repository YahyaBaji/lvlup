import { useState, useEffect } from 'react';
import { useTranslation } from 'react-i18next';
import { useNavigate, useLocation, Link } from 'react-router-dom';
import { Menu, X, LogOut, Globe, Bell } from 'lucide-react';
import { useAuth } from '../contexts/AuthContext';
import { useLanguage } from '../hooks/useLanguage';
import { auth as authApi, users as usersApi } from '../api/endpoints';
import { getAvatarSrc } from '../utils/avatars';

export function TopNav({ user }) {
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
  const { t, i18n } = useTranslation();
  const navigate = useNavigate();
  const location = useLocation();
  const { setUser } = useAuth();
  const { changeLanguage } = useLanguage();

  const languages = [
    { code: 'en', name: 'English', native: 'English' },
    { code: 'fr', name: 'French', native: 'Français' },
    { code: 'ar', name: 'Arabic', native: 'العربية' },
  ];

  const handleLogout = async () => {
    try {
      await authApi.logout();
    } catch (e) {
      console.error('Logout error', e);
    } finally {
      localStorage.removeItem('lvlup_csrf_token');
      setUser(null);
      setMobileMenuOpen(false);
      navigate('/login');
    }
  };

  const handleLanguage = (code) => {
    changeLanguage(code);
    setUser((prev) => (prev ? { ...prev, interface_language: code } : prev));
    usersApi.updateSettings({ interface_language: code }).catch(() => {
      // Language still applies locally if the preference could not be saved.
    });
  };

  const navLinks = [
    { to: '/', label: t('nav.home') },
    { to: '/games', label: t('nav.games') },
    { to: '/matches', label: t('nav.matches') },
    { to: '/requests', label: t('nav.requests') },
    { to: '/profile', label: t('nav.profile') },
    { to: '/settings', label: t('nav.settings') },
    { to: '/notifications', label: t('nav.notifications') },
  ];
  if (user?.role === 'admin') {
    navLinks.push({ to: '/admin', label: t('nav.admin') });
  }

  const displayName = user?.username || user?.email || '';
  const initial = (displayName || 'U').charAt(0).toUpperCase();
  const avatarSrc = getAvatarSrc(user?.avatar_type);
  const currentLang = (i18n.language || 'en').slice(0, 2);

  useEffect(() => {
    setMobileMenuOpen(false);
  }, [location.pathname]);

  return (
    <>
      <nav className="fixed top-0 left-0 right-0 h-16 bg-gray-900/95 backdrop-blur border-b border-gray-700 z-40 flex items-center justify-between px-4">
        <div className="flex items-center gap-4">
          <button
            type="button"
            onClick={() => setMobileMenuOpen(!mobileMenuOpen)}
            className="md:hidden p-2 text-gray-300 hover:text-white"
            aria-label="Open menu"
            aria-expanded={mobileMenuOpen}
          >
            {mobileMenuOpen ? <X className="w-5 h-5" /> : <Menu className="w-5 h-5" />}
          </button>

          <Link to="/" className="flex items-center shrink-0" aria-label="LvlUp home">
            <img src="/logo.png" alt="LvlUp" className="h-12 w-auto object-contain sm:h-14" />
          </Link>
        </div>

        <div className="hidden md:flex items-center gap-6">
          <Link to="/" className="px-3 py-2 text-sm font-medium text-gray-300 hover:text-white hover:bg-gray-800 rounded-lg transition-colors">
            {t('nav.home')}
          </Link>
          <Link to="/games" className="px-3 py-2 text-sm font-medium text-gray-300 hover:text-white hover:bg-gray-800 rounded-lg transition-colors">
            {t('nav.games')}
          </Link>
          <Link to="/matches" className="px-3 py-2 text-sm font-medium text-gray-300 hover:text-white hover:bg-gray-800 rounded-lg transition-colors">
            {t('nav.matches')}
          </Link>
          <Link to="/requests" className="px-3 py-2 text-sm font-medium text-gray-300 hover:text-white hover:bg-gray-800 rounded-lg transition-colors">
            {t('nav.requests')}
          </Link>
        </div>

        <div className="flex items-center gap-2 sm:gap-3">
          <div className="hidden md:flex items-center gap-1" role="group" aria-label="Language">
            {languages.map((lang) => (
              <button
                key={lang.code}
                type="button"
                onClick={() => handleLanguage(lang.code)}
                className={`w-9 h-9 rounded-full flex items-center justify-center text-xs font-medium border transition-colors ${
                  currentLang === lang.code
                    ? 'bg-purple-600 border-purple-600 text-white'
                    : 'bg-gray-800 border-gray-700 text-gray-300 hover:text-white hover:border-purple-500'
                }`}
                title={lang.native}
              >
                {lang.code.toUpperCase()}
              </button>
            ))}
          </div>


          <button
            type="button"
            onClick={() => navigate('/notifications')}
            className="relative p-2 text-gray-300 hover:text-white"
            aria-label={t('nav.notifications')}
          >
            <Bell className="w-5 h-5" />
          </button>

          <div className="flex items-center gap-2 sm:pl-3 sm:border-l border-gray-700">
            <div className="hidden md:block text-right">
              <p className="text-sm font-medium text-white">{displayName}</p>
              <p className="text-xs text-gray-400 capitalize">{user?.role}</p>
            </div>
            <Link
              to="/profile"
              className="w-9 h-9 rounded-full border border-gray-600 overflow-hidden bg-gray-800 flex items-center justify-center"
              aria-label={t('nav.profile')}
              title={displayName}
            >
              <img src={avatarSrc} alt={displayName || 'avatar'} className="w-full h-full object-cover" />
            </Link>
            <button
              type="button"
              onClick={handleLogout}
              className="hidden sm:block p-2 text-gray-300 hover:text-red-400"
              aria-label={t('nav.signOut')}
            >
              <LogOut className="w-4 h-4" />
            </button>
          </div>
        </div>
      </nav>

      {/* Mobile menu */}
      {mobileMenuOpen && (
        <div className="fixed inset-0 z-50 md:hidden">
          <div className="absolute inset-0 bg-black/60" onClick={() => setMobileMenuOpen(false)} />
          <div className="absolute top-0 left-0 right-0 bg-gray-900 border-b border-gray-700 p-4 max-h-[85vh] overflow-y-auto">
            <div className="flex items-center justify-between mb-4">
              <Link to="/" onClick={() => setMobileMenuOpen(false)} className="flex items-center shrink-0" aria-label="LvlUp home">
                <img src="/logo.png" alt="LvlUp" className="h-12 w-auto object-contain sm:h-14" />
              </Link>
              <button
                type="button"
                onClick={() => setMobileMenuOpen(false)}
                className="p-2 text-gray-300 hover:text-white"
                aria-label="Close menu"
              >
                <X className="w-5 h-5" />
              </button>
            </div>
            <div className="space-y-1">
              {navLinks.map((link) => (
                <Link
                  key={link.to}
                  to={link.to}
                  onClick={() => setMobileMenuOpen(false)}
                  className="block px-3 py-2 rounded-lg text-sm text-gray-300 hover:text-white hover:bg-gray-800"
                >
                  {link.label}
                </Link>
              ))}
            </div>
            <div className="mt-4 pt-4 border-t border-gray-700">
              <p className="text-xs text-gray-500 mb-2 flex items-center gap-1">
                <Globe className="w-3.5 h-3.5" /> {t('settings.interfaceLanguage')}
              </p>
              <div className="flex gap-2">
                {languages.map((lang) => (
                  <button
                    key={lang.code}
                    type="button"
                    onClick={() => { handleLanguage(lang.code); setMobileMenuOpen(false); }}
                    className={`flex-1 py-2 rounded-lg text-sm font-medium border transition-colors ${
                      currentLang === lang.code
                        ? 'bg-purple-600 border-purple-600 text-white'
                        : 'bg-gray-800 border-gray-700 text-gray-300 hover:text-white'
                    }`}
                  >
                    {lang.native}
                  </button>
                ))}
              </div>
            </div>
            <button
              type="button"
              onClick={handleLogout}
              className="mt-4 w-full flex items-center justify-center gap-2 py-2 rounded-lg bg-gray-800 text-red-400 text-sm font-medium"
            >
              <LogOut className="w-4 h-4" /> {t('nav.signOut')}
            </button>
          </div>
        </div>
      )}
    </>
  );
}
