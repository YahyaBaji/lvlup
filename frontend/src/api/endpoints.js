import api from './client';

export const auth = {
  register: (data) => api.post('/auth/register', data),
  login: (data) => api.post('/auth/login', data),
  logout: () => api.post('/auth/logout'),
  verifyEmail: (token) => api.post('/auth/verify-email', { token }),
  resendVerification: (email) => api.post('/auth/resend-verification', { email }),
  forgotPassword: (email) => api.post('/auth/forgot-password', { email }),
  resetPassword: (token, password) => api.post('/auth/reset-password', { token, password }),
};

export const users = {
  me: () => api.get('/me'),
  getPublic: (id) => api.get(`/users/${id}`),
  updateMe: (data) => api.patch('/me', data),
  deleteMe: () => api.delete('/me'),
  settings: () => api.get('/settings'),
  updateSettings: (data) => api.patch('/settings', data),
  updateDiscord: (data) => api.patch('/me/discord', data),
};

export const games = {
  list: () => api.get('/games'),
  listLanguages: () => api.get('/languages'),
};

export const onboarding = {
  status: () => api.get('/onboarding/status'),
  saveStep: (step, data) => api.post('/onboarding/step', { step, data }),
  quizQuestions: (lang = 'en') => api.get(`/quiz/questions?lang=${lang}`),
};

export const matches = {
  feed: (params) => api.get('/matches/feed', { params }),
  suggestions: (params) => api.get('/matches/feed/suggestions', { params }),
  listMyMatches: () => api.get('/matches'),
};

export const requests = {
  create: (data) => api.post('/requests', data),
  incoming: () => api.get('/requests/incoming'),
  outgoing: () => api.get('/requests/outgoing'),
  respond: (id, response) => api.patch(`/requests/${id}/respond`, { response }),
  cancel: (id) => api.delete(`/requests/${id}`),
};

export const messages = {
  list: (matchId) => api.get(`/matches/${matchId}/messages`),
  send: (matchId, body) => api.post(`/matches/${matchId}/messages`, { body }),
};

export const notifications = {
  list: () => api.get('/notifications'),
  markRead: (id) => api.patch(`/notifications/${id}/read`),
  markAllRead: () => api.patch('/notifications/read-all'),
};

export const reports = {
  create: (data) => api.post('/reports', data),
};

export const blocks = {
  create: (data) => api.post('/blocks', data),
  list: () => api.get('/blocks'),
  remove: (id) => api.delete(`/blocks/${id}`),
};

export const admin = {
  reports: () => api.get('/admin/reports'),
  userLookup: (id) => api.get(`/admin/users/${id}`),
  suspend: (id, reason) => api.post(`/admin/users/${id}/suspend`, { reason }),
  ban: (id, reason) => api.post(`/admin/users/${id}/ban`, { reason }),
  auditLog: () => api.get('/admin/audit-log'),
  blockedTerms: () => api.get('/admin/blocked-terms'),
  addBlockedTerm: (data) => api.post('/admin/blocked-terms', data),
};

export const analytics = {
  record: (data) => api.post('/analytics/events', data),
};

export const health = {
  check: () => api.get('/health'),
};