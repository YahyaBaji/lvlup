import { createContext, useContext, useState, useCallback, useEffect } from 'react';
import { users } from '../api/endpoints';
import i18n from '../i18n';

const AuthContext = createContext(null);

export function useAuth() {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error('useAuth must be used within an AuthProvider');
  }
  return context;
}

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true);

  const checkAuth = useCallback(async () => {
    try {
      const response = await users.me();
      const data = response.data;
      if (data.interface_language && ['en', 'fr', 'ar'].includes(data.interface_language) && i18n.language !== data.interface_language) {
        i18n.changeLanguage(data.interface_language);
      }
      // Flatten profile fields so components can read user.username / user.avatar_type
      setUser({
        ...data,
        username: data.profile?.username || data.username || data.email,
        avatar_type: data.profile?.avatar_type || data.avatar_type || 'default',
      });
    } catch (error) {
      setUser(null);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    checkAuth();
  }, [checkAuth]);

  // Handle 401 responses from the API client
  useEffect(() => {
    const onUnauthorized = () => {
      setUser(null);
    };
    window.addEventListener('lvlup:unauthorized', onUnauthorized);
    return () => window.removeEventListener('lvlup:unauthorized', onUnauthorized);
  }, []);

  return (
    <AuthContext.Provider value={{ user, setUser, loading, checkAuth }}>
      {children}
    </AuthContext.Provider>
  );
}

export default AuthContext;
