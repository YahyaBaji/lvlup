import { useState, useEffect } from 'react';
import { useTranslation } from 'react-i18next';
import { useNavigate } from 'react-router-dom';
import { users as usersApi, blocks as blocksApi } from '../api/endpoints';
import { Card } from '../components/Card';
import { Button } from '../components/Button';
import { useAuth } from '../contexts/AuthContext';
import { useLanguage } from '../hooks/useLanguage';
import { Globe, Shield, Trash2, Unlock } from 'lucide-react';

export default function Settings() {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const { setUser } = useAuth();
  const { changeLanguage } = useLanguage();
  const [settings, setSettings] = useState({
    interface_language: 'en',
    languages: [],
  });
  const [catalog, setCatalog] = useState([]);
  const [blockedUsers, setBlockedUsers] = useState([]);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [deleting, setDeleting] = useState(false);
  const [error, setError] = useState('');

  useEffect(() => {
    loadSettings();
  }, []);

  const loadSettings = async () => {
    try {
      const [meRes, settingsRes, blocksRes] = await Promise.all([
        usersApi.me(),
        usersApi.settings(),
        blocksApi.list(),
      ]);
      const me = meRes.data || {};
      const data = settingsRes.data || {};
      const selected = (me.languages || []).map((l) => (typeof l === 'string' ? l : l.code));
      setCatalog(data.languages || []);
      setSettings({
        interface_language: data.interface_language || me.interface_language || 'en',
        languages: selected,
      });
      setBlockedUsers(blocksRes.data.blocks || []);
    } catch (err) {
      console.error('Failed to load settings', err);
      setError(err.response?.data?.error || t('settings.saveFailed'));
    } finally {
      setLoading(false);
    }
  };

  const handleSave = async (e) => {
    e.preventDefault();
    setError('');
    if (settings.languages.length === 0) {
      setError(t('settings.languagesRequired', 'Choose at least one language you speak.'));
      return;
    }
    setSaving(true);
    try {
      await usersApi.updateSettings({
        interface_language: settings.interface_language,
        languages: settings.languages,
      });
      changeLanguage(settings.interface_language);
      setUser((prev) => (prev ? { ...prev, interface_language: settings.interface_language } : prev));
      alert(t('settings.saved'));
    } catch (err) {
      alert(err.response?.data?.error || t('settings.saveFailed'));
    } finally {
      setSaving(false);
    }
  };

  const handleLanguageChange = (code) => {
    setSettings({ ...settings, interface_language: code });
  };

  const handleLanguageToggle = (code) => {
    setSettings({
      ...settings,
      languages: settings.languages.includes(code)
        ? settings.languages.filter((c) => c !== code)
        : [...settings.languages, code],
    });
  };

  const handleUnblock = async (block) => {
    try {
      await blocksApi.remove(block.id);
      setBlockedUsers((prev) => prev.filter((b) => b.id !== block.id));
    } catch (err) {
      alert(err.response?.data?.error || t('settings.saveFailed'));
    }
  };

  const handleDeleteAccount = async () => {
    if (!window.confirm(t('settings.deleteAccountConfirm', 'Delete your account permanently? This cannot be undone.'))) {
      return;
    }
    setDeleting(true);
    try {
      await usersApi.deleteMe();
      setUser(null);
      navigate('/login');
    } catch (err) {
      alert(err.response?.data?.error || t('settings.deleteAccountFailed', 'Failed to delete account.'));
      setDeleting(false);
    }
  };

  if (loading) {
    return (
      <div className="flex items-center justify-center py-20">
        <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-purple-500"></div>
      </div>
    );
  }

  const displayCatalog = catalog.length > 0
    ? catalog
    : [
        { code: 'en', name: 'English' },
        { code: 'fr', name: 'French' },
        { code: 'ar', name: 'Arabic' },
        { code: 'dy', name: 'Darija' },
      ];
  const interfaceLanguages = ['en', 'fr', 'ar'];

  return (
    <div>
      <div className="max-w-2xl mx-auto">
        <h1 className="text-2xl font-bold text-white mb-6">{t('settings.title')}</h1>

        {error && (
          <div className="mb-4 p-3 rounded-lg bg-red-900/20 border border-red-500/30 text-red-400 text-sm">
            {error}
          </div>
        )}

        <form onSubmit={handleSave} className="space-y-6">
          {/* Interface language */}
          <Card className="p-4 sm:p-6">
            <h2 className="text-lg font-semibold text-white mb-4 flex items-center">
              <Globe className="w-5 h-5 mr-2" /> {t('settings.interfaceLanguage')}
            </h2>
            <p className="text-sm text-gray-400 mb-4">{t('settings.interfaceLanguageDesc')}</p>
            <div className="flex gap-2">
              {interfaceLanguages.map((code) => (
                <button
                  key={code}
                  type="button"
                  onClick={() => handleLanguageChange(code)}
                  className={`w-12 h-12 rounded-lg flex items-center justify-center text-sm font-medium border transition-colors ${
                    settings.interface_language === code
                      ? 'bg-purple-600 border-purple-600 text-white'
                      : 'bg-gray-800 border-gray-700 text-gray-300 hover:text-white'
                  }`}
                >
                  {code.toUpperCase()}
                </button>
              ))}
            </div>
          </Card>

          {/* Languages */}
          <Card className="p-4 sm:p-6">
            <h2 className="text-lg font-semibold text-white mb-4 flex items-center">
              <Globe className="w-5 h-5 mr-2" /> {t('settings.languages')}
            </h2>
            <p className="text-sm text-gray-400 mb-4">{t('settings.languagesDesc')}</p>
            <div className="flex flex-wrap gap-2">
              {displayCatalog.map((lang, index) => {
                const code = typeof lang === 'string' ? lang : lang.code;
                const label = typeof lang === 'string' ? lang : (lang.name || lang.code);
                return (
                  <button
                    key={`${code}-${index}`}
                    type="button"
                    onClick={() => handleLanguageToggle(code)}
                    title={label}
                    className={`px-3 h-10 rounded-lg flex items-center justify-center text-sm font-medium border transition-colors ${
                      settings.languages.includes(code)
                        ? 'bg-purple-600 border-purple-600 text-white'
                        : 'bg-gray-800 border-gray-700 text-gray-300 hover:text-white'
                    }`}
                  >
                    {code.toUpperCase()}
                  </button>
                );
              })}
            </div>
          </Card>

          {/* Blocked users */}
          <Card className="p-4 sm:p-6">
            <h2 className="text-lg font-semibold text-white mb-4 flex items-center">
              <Shield className="w-5 h-5 mr-2" /> {t('settings.blockedUsers')}
            </h2>
            <p className="text-sm text-gray-400 mb-4">{t('settings.blockedUsersDesc')}</p>
            {blockedUsers.length === 0 ? (
              <p className="text-xs text-gray-500">{t('settings.noBlockedUsers')}</p>
            ) : (
              <div className="space-y-2">
                {blockedUsers.map((block) => (
                  <div
                    key={block.id}
                    className="flex items-center justify-between gap-3 px-3 py-2 rounded-lg bg-gray-800 border border-gray-700"
                  >
                    <div className="flex items-center gap-2 min-w-0">
                      <div className="w-8 h-8 rounded-full bg-gray-700 flex items-center justify-center flex-shrink-0">
                        <span className="text-xs font-medium">
                          {block.blocked_username?.charAt(0)?.toUpperCase() || '?'}
                        </span>
                      </div>
                      <span className="text-sm text-white truncate">
                        {block.blocked_username || `#${block.blocked_id}`}
                      </span>
                    </div>
                    <button
                      type="button"
                      onClick={() => handleUnblock(block)}
                      className="flex items-center gap-1 text-xs text-purple-400 hover:text-purple-300"
                    >
                      <Unlock className="w-3 h-3" /> {t('settings.unblock', 'Unblock')}
                    </button>
                  </div>
                ))}
              </div>
            )}
          </Card>

          {/* Account deletion */}
          <Card className="p-6 border-red-900/20 bg-red-900/5">
            <h2 className="text-lg font-semibold text-white mb-4 flex items-center">
              <Trash2 className="w-5 h-5 mr-2 text-red-400" /> {t('settings.deleteAccount')}
            </h2>
            <p className="text-sm text-gray-400 mb-4">{t('settings.deleteAccountDesc')}</p>
            <Button type="button" variant="danger" onClick={handleDeleteAccount} disabled={deleting}>
              {deleting ? t('settings.saving') : t('settings.deleteAccountAction')}
            </Button>
          </Card>

          <Button type="submit" variant="primary" className="w-full" disabled={saving}>
            {saving ? t('settings.saving') : t('settings.saveChanges')}
          </Button>
        </form>
      </div>
    </div>
  );
}
