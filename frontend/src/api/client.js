import axios from 'axios';

const API_BASE = '/api';

const api = axios.create({
  baseURL: API_BASE,
  headers: {
    'Content-Type': 'application/json',
  },
  withCredentials: true,
});

// Attach CSRF token on every request
api.interceptors.request.use((config) => {
  if (typeof window !== 'undefined') {
    const token = localStorage.getItem('lvlup_csrf_token');
    if (token) {
      config.headers['X-CSRF-Token'] = token;
    }
  }
  return config;
});

// Store CSRF token from any response that provides one (login, /me, etc.)
function saveCsrfToken(data) {
  if (data && typeof data === 'object' && data.csrf_token) {
    localStorage.setItem('lvlup_csrf_token', data.csrf_token);
  }
}

api.interceptors.response.use(
  (response) => {
    saveCsrfToken(response.data);
    return response;
  },
  async (error) => {
    const status = error.response?.status;
    const message = error.response?.data?.error || '';

    // Recover once from a stale/missing CSRF token by refreshing it via /me.
    if (status === 403 && /CSRF/i.test(message) && !error.config?._csrfRetried) {
      try {
        const refresh = await api.get('/me');
        saveCsrfToken(refresh.data);
      } catch {
        localStorage.removeItem('lvlup_csrf_token');
        return Promise.reject(error);
      }
      const token = localStorage.getItem('lvlup_csrf_token');
      if (token) {
        const config = error.config;
        config._csrfRetried = true;
        config.headers = config.headers || {};
        config.headers['X-CSRF-Token'] = token;
        return api(config);
      }
    }

    const reqUrl = error.config?.url || '';
    const isCredentialAttempt = reqUrl.includes('/auth/login') || reqUrl.includes('/auth/register');

    if (status === 401 && !isCredentialAttempt) {
      localStorage.removeItem('lvlup_csrf_token');
      window.dispatchEvent(new Event('lvlup:unauthorized'));
    }
    return Promise.reject(error);
  }
);

export default api;