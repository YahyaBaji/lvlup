import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { admin as adminApi } from '../api/endpoints';
import { Card } from '../components/Card';
import { Button } from '../components/Button';
import { Shield, Mail, Search, Clock, User, Ban } from 'lucide-react';

export default function AdminPage() {
  const { t } = useTranslation();
  const [reports, setReports] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [search, setSearch] = useState('');
  const [lookupId, setLookupId] = useState('');
  const [lookupResult, setLookupResult] = useState(null);
  const [lookupError, setLookupError] = useState('');
  const [lookupLoading, setLookupLoading] = useState(false);
  const [auditLog, setAuditLog] = useState([]);
  const [blockedTerms, setBlockedTerms] = useState([]);
  const [newTerm, setNewTerm] = useState('');
  const [newTermLang, setNewTermLang] = useState('*');
  const [termBusy, setTermBusy] = useState(false);
  const [termError, setTermError] = useState('');

  useEffect(() => {
    loadAll();
  }, []);

  const loadReports = async () => {
    try {
      const response = await adminApi.reports();
      setReports(response.data.reports || []);
    } catch (err) {
      console.error('Failed to load reports', err);
      setError(err.response?.data?.error || t('admin.loadFailed', 'Failed to load admin data'));
    }
  };

  const loadAuditLog = async () => {
    try {
      const response = await adminApi.auditLog();
      setAuditLog(response.data.audit_log || []);
    } catch (err) {
      console.error('Failed to load audit log', err);
    }
  };

  const loadBlockedTerms = async () => {
    try {
      const response = await adminApi.blockedTerms();
      setBlockedTerms(response.data.blocked_terms || []);
    } catch (err) {
      console.error('Failed to load blocked terms', err);
    }
  };

  const loadAll = async () => {
    setLoading(true);
    setError('');
    await Promise.all([loadReports(), loadAuditLog(), loadBlockedTerms()]);
    setLoading(false);
  };

  const handleSuspend = async (userId, reason) => {
    if (!reason || !reason.trim()) {
      alert(t('admin.reasonRequired'));
      return;
    }
    try {
      await adminApi.suspend(userId, reason.trim());
      await Promise.all([loadReports(), loadAuditLog()]);
    } catch (err) {
      alert(err.response?.data?.error || t('admin.suspendFailed'));
    }
  };

  const handleBan = async (userId, reason) => {
    if (!reason || !reason.trim()) {
      alert(t('admin.reasonRequired'));
      return;
    }
    try {
      await adminApi.ban(userId, reason.trim());
      await Promise.all([loadReports(), loadAuditLog()]);
    } catch (err) {
      alert(err.response?.data?.error || t('admin.banFailed'));
    }
  };

  const handleLookup = async (e) => {
    e.preventDefault();
    setLookupError('');
    setLookupResult(null);
    const id = lookupId.trim();
    if (!/^\d+$/.test(id)) {
      setLookupError(t('admin.invalidUserId', 'Enter a numeric user ID'));
      return;
    }
    setLookupLoading(true);
    try {
      const response = await adminApi.userLookup(id);
      setLookupResult(response.data);
    } catch (err) {
      setLookupError(err.response?.data?.error || t('admin.lookupFailed', 'User not found'));
    } finally {
      setLookupLoading(false);
    }
  };

  const handleAddTerm = async (e) => {
    e.preventDefault();
    setTermError('');
    const term = newTerm.trim();
    if (!term) {
      setTermError(t('admin.termRequired', 'Term is required'));
      return;
    }
    setTermBusy(true);
    try {
      await adminApi.addBlockedTerm({ term, language_code: newTermLang });
      setNewTerm('');
      await loadBlockedTerms();
    } catch (err) {
      setTermError(err.response?.data?.error || t('admin.termAddFailed', 'Failed to add blocked term'));
    } finally {
      setTermBusy(false);
    }
  };

  if (loading) {
    return (
      <div className="flex items-center justify-center py-20">
        <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-purple-500"></div>
      </div>
    );
  }

  const filteredReports = reports.filter((r) => {
    const q = search.trim().toLowerCase();
    if (!q) return true;
    return (
      (r.reported_username || '').toLowerCase().includes(q) ||
      (r.reporter_username || '').toLowerCase().includes(q) ||
      (r.reason || '').toLowerCase().includes(q)
    );
  });

  return (
    <div>
      <div className="max-w-6xl mx-auto">
        <h1 className="text-2xl font-bold text-white mb-6 flex items-center">
          <Shield className="w-5 h-5 mr-2 text-purple-400" /> {t('admin.title')}
        </h1>

        {error && (
          <div className="mb-4 p-3 rounded-lg bg-red-900/20 border border-red-500/30 text-red-400 text-sm">
            {error}
          </div>
        )}

        {/* Search */}
        <div className="relative mb-6">
          <Search className="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-500" />
          <input
            type="text"
            placeholder={t('admin.searchReports')}
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            className="w-full pl-9 pr-4 py-3 rounded-lg bg-gray-800 border border-gray-600 text-white focus:outline-none focus:ring-2 focus:ring-purple-500"
          />
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
          {/* Reports Queue */}
          <div className="lg:col-span-2">
            <div className="flex justify-between items-center mb-4">
              <h2 className="text-lg font-semibold text-white">{t('admin.reportsQueue')}</h2>
              <span className="text-xs font-medium bg-gray-700 text-gray-300 px-2 py-1 rounded">
                {reports.length} {t('admin.pending')}
              </span>
            </div>

            {filteredReports.length === 0 ? (
              <div className="text-center py-10">
                <div className="w-12 h-12 bg-gray-800 rounded-full flex items-center justify-center mx-auto mb-4">
                  <Mail className="w-6 h-6 text-gray-500" />
                </div>
                <p className="text-gray-400">{t('admin.noReports')}</p>
              </div>
            ) : (
              <div className="space-y-3">
                {filteredReports.map((report) => (
                  <Card key={report.id} className="p-4">
                    <div className="flex flex-wrap justify-between items-start gap-2 mb-3">
                      <div className="flex items-center gap-3">
                        <div className="w-8 h-8 rounded-full bg-gray-700 flex items-center justify-center">
                          <span className="text-xs font-medium">{report.reporter_username?.charAt(0) || '?'}</span>
                        </div>
                        <div>
                          <p className="text-sm font-medium text-white">
                            {report.reporter_username || `#${report.reporter_id}`}
                            <span className="text-gray-500"> → </span>
                            {report.reported_username || `#${report.reported_id}`}
                          </p>
                          <p className="text-xs text-gray-400 capitalize">{report.reason}</p>
                        </div>
                      </div>
                      <span className="text-xs bg-gray-800 text-gray-300 px-2 py-1 rounded">
                        {t('admin.pending')}
                      </span>
                    </div>
                    <p className="text-sm text-gray-300 mb-4">{report.description || t('admin.noDescription')}</p>
                    <div className="flex flex-wrap gap-2">
                      <button
                        onClick={() => handleSuspend(report.reported_id, prompt(t('admin.enterReason'), ''))}
                        className="flex-1 bg-red-600 hover:bg-red-500 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors"
                      >
                        {t('admin.suspend')}
                      </button>
                      <button
                        onClick={() => handleBan(report.reported_id, prompt(t('admin.enterReason'), ''))}
                        className="flex-1 bg-red-800 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors border border-red-600"
                      >
                        {t('admin.ban')}
                      </button>
                    </div>
                  </Card>
                ))}
              </div>
            )}
          </div>

          {/* Sidebar */}
          <div className="space-y-6">
            {/* User lookup */}
            <div>
              <h2 className="text-lg font-semibold text-white mb-4">{t('admin.userLookup')}</h2>
              <Card className="p-4">
                <form onSubmit={handleLookup} className="space-y-3">
                  <div>
                    <label htmlFor="admin_user_id" className="block text-xs font-medium text-gray-400 mb-1">
                      {t('admin.userIdLabel')}
                    </label>
                    <input
                      id="admin_user_id"
                      type="text"
                      inputMode="numeric"
                      value={lookupId}
                      onChange={(e) => setLookupId(e.target.value)}
                      className="w-full px-3 py-2 rounded-lg bg-gray-800 border border-gray-600 text-white focus:outline-none focus:ring-2 focus:ring-purple-500"
                    />
                  </div>
                  <Button type="submit" variant="outline" className="w-full" disabled={lookupLoading}>
                    {lookupLoading ? t('settings.saving') : t('admin.lookup')}
                  </Button>
                </form>

                {lookupError && (
                  <div className="mt-3 p-2 rounded bg-red-900/20 border border-red-500/30 text-red-400 text-xs">
                    {lookupError}
                  </div>
                )}

                {lookupResult && (
                  <div className="mt-4 p-3 rounded-lg bg-gray-800 border border-gray-700 text-xs space-y-1">
                    <p className="flex items-center gap-1.5 text-white font-medium">
                      <User className="w-3.5 h-3.5" /> {lookupResult.id} — {lookupResult.email}
                    </p>
                    <p className="text-gray-400 capitalize">Role: {lookupResult.role} · Status: {lookupResult.status}</p>
                    <p className="text-gray-400 capitalize">Age pool: {lookupResult.age_pool?.replace('_', ' ')}</p>
                    <p className="text-gray-400">
                      Verified: {lookupResult.email_verified ? 'Yes' : 'No'} · Onboarded: {lookupResult.onboarding_completed ? 'Yes' : 'No'}
                    </p>
                    <div className="flex gap-2 pt-2">
                      <button
                        onClick={() => handleSuspend(lookupResult.id, prompt(t('admin.enterReason'), ''))}
                        className="flex-1 bg-red-600 hover:bg-red-500 text-white px-2 py-1.5 rounded text-xs font-medium"
                      >
                        {t('admin.suspend')}
                      </button>
                      <button
                        onClick={() => handleBan(lookupResult.id, prompt(t('admin.enterReason'), ''))}
                        className="flex-1 bg-red-800 hover:bg-red-700 text-white px-2 py-1.5 rounded text-xs font-medium"
                      >
                        {t('admin.ban')}
                      </button>
                    </div>
                  </div>
                )}
              </Card>
            </div>

            {/* Blocked terms */}
            <div>
              <h2 className="text-lg font-semibold text-white mb-4 flex items-center gap-2">
                <Ban className="w-4 h-4" /> {t('admin.blockedTerms')}
              </h2>
              <Card className="p-4 space-y-3">
                <form onSubmit={handleAddTerm} className="space-y-2">
                  <div className="flex gap-2">
                    <input
                      type="text"
                      value={newTerm}
                      onChange={(e) => setNewTerm(e.target.value)}
                      maxLength={100}
                      placeholder={t('admin.termPlaceholder', 'New blocked term')}
                      className="flex-1 min-w-0 px-3 py-2 rounded-lg bg-gray-800 border border-gray-600 text-white text-sm focus:outline-none focus:ring-2 focus:ring-purple-500"
                    />
                    <select
                      value={newTermLang}
                      onChange={(e) => setNewTermLang(e.target.value)}
                      className="px-2 py-2 rounded-lg bg-gray-800 border border-gray-600 text-white text-sm"
                    >
                      <option value="*">*</option>
                      <option value="en">en</option>
                      <option value="fr">fr</option>
                      <option value="ar">ar</option>
                      <option value="dy">dy</option>
                    </select>
                  </div>
                  <Button type="submit" variant="outline" className="w-full" disabled={termBusy}>
                    {t('admin.addTerm', 'Add term')}
                  </Button>
                </form>
                {termError && <p className="text-xs text-red-400">{termError}</p>}
                {blockedTerms.length === 0 ? (
                  <p className="text-xs text-gray-500">{t('admin.noBlockedTerms', 'No blocked terms.')}</p>
                ) : (
                  <div className="max-h-56 overflow-y-auto space-y-1">
                    {blockedTerms.map((item) => (
                      <div key={item.id} className="flex items-center justify-between text-xs px-2 py-1.5 rounded bg-gray-800">
                        <span className="text-gray-200 truncate">{item.term}</span>
                        <span className="text-gray-500 ml-2 uppercase">{item.language_code}</span>
                      </div>
                    ))}
                  </div>
                )}
              </Card>
            </div>

            {/* Audit log */}
            <div>
              <h2 className="text-lg font-semibold text-white mb-4 flex items-center gap-2">
                <Clock className="w-4 h-4" /> {t('admin.auditLog')}
              </h2>
              <Card className="p-4">
                {auditLog.length === 0 ? (
                  <p className="text-xs text-gray-400">{t('admin.auditLogDesc')}</p>
                ) : (
                  <div className="max-h-72 overflow-y-auto space-y-2">
                    {auditLog.map((entry) => (
                      <div key={entry.id} className="text-xs border-b border-gray-700 pb-2 last:border-b-0">
                        <p className="text-gray-200">
                          <span className="font-medium capitalize text-purple-400">{entry.action}</span>{' '}
                          {entry.moderator_username || `#${entry.moderator_id}`}
                          {entry.target_user_id ? ` → #${entry.target_user_id}` : ''}
                        </p>
                        {entry.reason && <p className="text-gray-400 mt-0.5">{entry.reason}</p>}
                        <p className="text-gray-500 mt-0.5">{new Date(entry.created_at).toLocaleString()}</p>
                      </div>
                    ))}
                  </div>
                )}
              </Card>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
