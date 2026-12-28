import { useEffect, useState, useCallback } from 'react';
import { useTranslation } from 'react-i18next';
import { useNavigate, useParams } from 'react-router-dom';
import { users as usersApi, requests as requestsApi } from '../api/endpoints';
import { useAuth } from '../contexts/AuthContext';
import { Card } from '../components/Card';
import { Button } from '../components/Button';
import { Input } from '../components/Input';
import { Globe, Gamepad2, Clock, Shield, Edit, UserPlus } from 'lucide-react';
import { AVATARS, getAvatarSrc, getAvatarLabel, DEFAULT_AVATAR } from '../utils/avatars';
import { getGameIcon } from '../utils/games';
import { Chip } from '../components/Chip';

const DAY_LABELS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

export default function Profile({ userId: userIdProp }) {
  const { t } = useTranslation();
  const params = useParams();
  const navigate = useNavigate();
  const { setUser } = useAuth();
  const userId = params.userId || userIdProp || null;
  const isOwn = !userId;

  const [profile, setProfile] = useState(null);
  const [loading, setLoading] = useState(true);
  const [editing, setEditing] = useState(false);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');
  const [form, setForm] = useState({
    username: '',
    avatar_type: DEFAULT_AVATAR,
    discord_username: '',
    discord_reveal_enabled: false,
  });
  const [requesting, setRequesting] = useState(false);

  const loadProfile = useCallback(async () => {
    setLoading(true);
    setError('');
    try {
      if (isOwn) {
        const response = await usersApi.me();
        const data = response.data || {};
        const normalized = {
          id: data.id,
          username: data.profile?.username || data.username || data.email,
          avatar_type: data.profile?.avatar_type || DEFAULT_AVATAR,
          age_pool: data.age_pool,
          languages: data.languages || [],
          games: data.games || [],
          availability: data.availability || [],
          discord_username: data.discord_username || '',
          discord_reveal_enabled: !!data.discord_reveal_enabled,
          isOwn: true,
        };
        setProfile(normalized);
        setForm({
          username: normalized.username || '',
          avatar_type: normalized.avatar_type || DEFAULT_AVATAR,
          discord_username: normalized.discord_username || '',
          discord_reveal_enabled: normalized.discord_reveal_enabled,
        });
      } else {
        const response = await usersApi.getPublic(userId);
        const data = response.data || {};
        setProfile({
          id: data.id,
          username: data.username,
          avatar_type: data.avatar_type,
          age_pool: data.age_pool,
          languages: data.languages || [],
          games: data.games || [],
          isOwn: false,
        });
      }
    } catch (err) {
      console.error('Failed to load profile', err);
      setProfile(null);
      setError(err.response?.data?.error || t('profile.notFound', 'Profile not found'));
    } finally {
      setLoading(false);
    }
  }, [isOwn, userId, t]);

  useEffect(() => {
    loadProfile();
  }, [loadProfile]);

  const handleSave = async (e) => {
    e.preventDefault();
    setError('');
    setSuccess('');
    const username = form.username.trim();
    if (!username) {
      setError(t('profile.usernameRequired', 'Username is required'));
      return;
    }
    setSaving(true);
    try {
      await usersApi.updateMe({
        username,
        avatar_type: form.avatar_type,
        discord_username: form.discord_username.trim() || null,
        discord_reveal_enabled: !!form.discord_reveal_enabled,
      });
      setProfile((prev) => (prev ? {
        ...prev,
        username,
        avatar_type: form.avatar_type,
        discord_username: form.discord_username.trim(),
        discord_reveal_enabled: !!form.discord_reveal_enabled,
      } : prev));
      setUser((prev) => (prev ? {
        ...prev,
        username,
        avatar_type: form.avatar_type,
        profile: { ...(prev.profile || {}), username, avatar_type: form.avatar_type },
        discord_username: form.discord_username.trim() || null,
        discord_reveal_enabled: !!form.discord_reveal_enabled,
      } : prev));
      setEditing(false);
      setSuccess(t('profile.updated', 'Profile updated'));
    } catch (err) {
      setError(err.response?.data?.error || t('profile.updateFailed', 'Failed to update profile'));
    } finally {
      setSaving(false);
    }
  };

  const handleSendRequest = async () => {
    if (!profile) return;
    setRequesting(true);
    setError('');
    setSuccess('');
    try {
      await requestsApi.create({ to_user_id: profile.id });
      setSuccess(t('profile.requestSent', 'Play request sent'));
    } catch (err) {
      setError(err.response?.data?.error || t('profile.requestFailed', 'Failed to send request'));
    } finally {
      setRequesting(false);
    }
  };

  if (loading) {
    return (
      <div className="flex items-center justify-center py-20">
        <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-purple-500"></div>
      </div>
    );
  }

  if (!profile) {
    return (
      <div className="min-h-screen bg-gray-900 flex flex-col items-center justify-center p-4 gap-4">
        <p className="text-white">{error || t('profile.notFound', 'Profile not found')}</p>
        <Button variant="outline" onClick={() => navigate('/')}>{t('nav.home')}</Button>
      </div>
    );
  }

  const languageNames = (profile.languages || [])
    .map((l) => (typeof l === 'string' ? l : l.name || l.code))
    .filter(Boolean);

  const userGames = profile.games || [];
  const userAvailability = profile.availability || [];

  return (
    <div>
      <div className="max-w-3xl mx-auto">
        <div className="flex flex-wrap justify-between items-start gap-3 mb-6">
          <div className="min-w-0">
            <h1 className="text-2xl font-bold text-white break-words">{profile.username}</h1>
            <p className="text-sm text-gray-400 capitalize">{profile.age_pool?.replace('_', ' ')} player</p>
          </div>
          {isOwn ? (
            <Button
              variant="outline"
              onClick={() => { setEditing(!editing); setError(''); setSuccess(''); }}
              className="w-9 h-9 !p-0 inline-flex items-center justify-center shrink-0"
              aria-label={t('profile.edit')}
              title={t('profile.edit')}
            >
              <Edit className="w-4 h-4" />
            </Button>
          ) : (
            <Button variant="primary" onClick={handleSendRequest} disabled={requesting}>
              <UserPlus className="w-4 h-4 mr-2" /> {t('profile.sendRequest', 'Send Play Request')}
            </Button>
          )}
        </div>

        {success && (
          <div className="mb-4 p-3 rounded-lg bg-green-900/20 border border-green-500/30 text-green-400 text-sm">
            {success}
          </div>
        )}
        {error && (
          <div className="mb-4 p-3 rounded-lg bg-red-900/20 border border-red-500/30 text-red-400 text-sm">
            {error}
          </div>
        )}

        {editing && isOwn ? (
          <Card className="p-4 sm:p-6">
            <form onSubmit={handleSave} className="space-y-4">
              <Input
                id="profile_username"
                label={t('onboarding.username_label')}
                type="text"
                value={form.username}
                onChange={(e) => setForm({ ...form, username: e.target.value })}
                maxLength={32}
                required
              />
              <div>
                <p className="text-sm font-medium text-gray-300 mb-2">{t('onboarding.avatar_label')}</p>
                <div className="grid grid-cols-4 sm:grid-cols-7 gap-2 sm:gap-3">
                  {AVATARS.map((avatar) => {
                    const selected = form.avatar_type === avatar.key;
                    return (
                      <button
                        key={avatar.key}
                        type="button"
                        onClick={() => setForm({ ...form, avatar_type: avatar.key })}
                        className={`group flex flex-col items-center gap-1.5 sm:gap-2 p-1.5 sm:p-2 rounded-xl border transition-colors min-w-0 ${
                          selected
                            ? 'border-purple-500 bg-purple-600/10 ring-1 ring-purple-500'
                            : 'border-gray-700 bg-gray-800 hover:border-gray-500'
                        }`}
                        aria-label={avatar.label}
                        aria-pressed={selected}
                      >
                        <img src={avatar.src} alt={avatar.label} className="w-11 h-11 sm:w-14 sm:h-14 rounded-full object-cover" />
                        <span className={`text-[10px] sm:text-[11px] leading-tight text-center break-words max-w-full ${selected ? 'text-purple-300' : 'text-gray-400'}`}>{avatar.label}</span>
                      </button>
                    );
                  })}
                </div>
              </div>
              <Input
                id="discord_username"
                label={t('profile.discordUsername', 'Discord username')}
                type="text"
                value={form.discord_username}
                onChange={(e) => setForm({ ...form, discord_username: e.target.value })}
                maxLength={32}
              />
              <label className="flex items-center gap-2 text-sm text-gray-300">
                <input
                  type="checkbox"
                  checked={form.discord_reveal_enabled}
                  onChange={(e) => setForm({ ...form, discord_reveal_enabled: e.target.checked })}
                  className="w-4 h-4 rounded bg-gray-800 border-gray-600 text-purple-600"
                />
                {t('profile.discordReveal', 'Show Discord username to matches')}
              </label>
              <div className="flex gap-2">
                <Button type="submit" variant="primary" disabled={saving}>
                  {saving ? t('settings.saving') : t('settings.saveChanges')}
                </Button>
                <Button type="button" variant="outline" onClick={() => setEditing(false)} disabled={saving}>
                  {t('chat.cancel', 'Cancel')}
                </Button>
              </div>
            </form>
          </Card>
        ) : (
          <Card className="p-4 sm:p-6">
            <div className="grid md:grid-cols-2 gap-6">
              <div>
                <div className="w-24 h-24 rounded-full overflow-hidden border-2 border-purple-500/40 bg-gray-800 mb-4">
                  <img
                    src={getAvatarSrc(profile.avatar_type)}
                    alt={getAvatarLabel(profile.avatar_type)}
                    className="w-full h-full object-cover"
                  />
                </div>
                <p className="text-xs text-gray-500 uppercase tracking-wider mb-2">Avatar</p>
                <span className="text-sm text-gray-300">{getAvatarLabel(profile.avatar_type)}</span>
              </div>

              <div className="space-y-4 min-w-0">
                <div>
                  <div className="flex items-center gap-2 mb-2">
                    <Globe className="w-4 h-4 text-gray-400 shrink-0" />
                    <span className="text-sm font-medium text-gray-300">{t('profile.languages')}</span>
                  </div>
                  <div className="flex flex-wrap gap-1.5">
                    {languageNames.length > 0 ? languageNames.map((name) => (
                      <Chip key={name} variant="outline">{name}</Chip>
                    )) : <span className="text-xs text-gray-500">—</span>}
                  </div>
                </div>
                <div>
                  <div className="flex items-center gap-2 mb-2">
                    <Gamepad2 className="w-4 h-4 text-gray-400 shrink-0" />
                    <span className="text-sm font-medium text-gray-300">{t('profile.games')}</span>
                  </div>
                  <div className="flex flex-wrap gap-2">
                    {userGames.length > 0 ? userGames.map((g) => {
                      const icon = getGameIcon(g);
                      return (
                        <Chip key={g.id} variant="outline" className="!py-1">
                          <span className="inline-flex items-center gap-1.5">
                            {icon && <img src={icon} alt="" className="w-3.5 h-3.5 object-contain shrink-0" />}
                            <span>{g.name}{g.skill_tier ? ` · T${g.skill_tier}` : ''}</span>
                          </span>
                        </Chip>
                      );
                    }) : <span className="text-xs text-gray-500">—</span>}
                  </div>
                </div>
                {isOwn && (
                  <div>
                    <div className="flex items-center gap-2 mb-2">
                      <Clock className="w-4 h-4 text-gray-400 shrink-0" />
                      <span className="text-sm font-medium text-gray-300">{t('profile.availability')}</span>
                    </div>
                    <div className="flex flex-wrap gap-1.5">
                      {userAvailability.length > 0 ? userAvailability.slice(0, 16).map((s, i) => (
                        <Chip key={`${s.day_of_week}-${s.time_slot}-${i}`} variant="default">
                          {DAY_LABELS[Number(s.day_of_week)] || s.day_of_week} · {String(s.time_slot).charAt(0).toUpperCase() + String(s.time_slot).slice(1)}
                        </Chip>
                      )) : <span className="text-xs text-gray-500">—</span>}
                      {userAvailability.length > 16 && (
                        <Chip variant="default">+{userAvailability.length - 16}</Chip>
                      )}
                    </div>
                  </div>
                )}
              </div>
            </div>
          </Card>
        )}

        {isOwn && (
          <div className="mt-8">
            <h2 className="text-lg font-semibold text-white mb-4">{t('profile.safety')}</h2>
            <Card className="p-4">
              <div className="flex items-center gap-3">
                <Shield className="w-5 h-5 text-purple-400" />
                <span className="text-sm text-gray-300">
                  {t('profile.safetyNote')}
                </span>
              </div>
            </Card>
          </div>
        )}
      </div>
    </div>
  );
}
