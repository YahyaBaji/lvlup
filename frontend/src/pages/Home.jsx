import { useState, useEffect, useCallback } from 'react';
import { useTranslation } from 'react-i18next';
import { useNavigate } from 'react-router-dom';
import { matches } from '../api/endpoints';
import { games as gamesApi } from '../api/endpoints';
import { Card } from '../components/Card';
import { Chip } from '../components/Chip';
import { Button } from '../components/Button';
import { Users, ArrowRight, Search, Filter } from 'lucide-react';
import { MobileFilterDrawer } from '../layout/MobileFilterDrawer';
import { getAvatarSrc } from '../utils/avatars';
import { getGameIcon } from '../utils/games';

const DEFAULT_FILTERS = {
  game: 'all',
  language: 'all',
  skillTier: 'all',
  lookingNow: false,
  newPlayers: false,
};

function toBackendParams(filters) {
  const params = {};
  if (filters.game !== 'all') params.game_id = filters.game;
  if (filters.language !== 'all') params.language = filters.language;
  if (filters.skillTier !== 'all') params.skill_tier = filters.skillTier;
  if (filters.lookingNow) params.looking_now = '1';
  if (filters.newPlayers) params.new_players = '1';
  return params;
}

export default function Home() {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const [suggestions, setSuggestions] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [gamesList, setGamesList] = useState([]);
  const [languagesList, setLanguagesList] = useState([]);
  const [filters, setFilters] = useState(DEFAULT_FILTERS);
  const [activeTab, setActiveTab] = useState('all');
  const [search, setSearch] = useState('');
  const [filterDrawerOpen, setFilterDrawerOpen] = useState(false);

  useEffect(() => {
    const loadMeta = async () => {
      try {
        const [gamesRes, languagesRes] = await Promise.all([
          gamesApi.list(),
          gamesApi.listLanguages(),
        ]);
        setGamesList(gamesRes.data.games || []);
        setLanguagesList(languagesRes.data.languages || []);
      } catch (err) {
        console.error('Failed to load filter options', err);
      }
    };
    loadMeta();
  }, []);

  const loadFeed = useCallback(async (currentFilters) => {
    setLoading(true);
    setError('');
    try {
      const response = await matches.feed(toBackendParams(currentFilters));
      setSuggestions(response.data.suggestions || []);
    } catch (err) {
      console.error('Failed to load feed', err);
      setError(err.response?.data?.error || t('home.loadFailed', 'Failed to load feed'));
      setSuggestions([]);
    } finally {
      setLoading(false);
    }
  }, [t]);

  useEffect(() => {
    loadFeed(filters);
  }, [filters, loadFeed]);

  const handleFilterChange = (newFilters) => {
    if (newFilters.lookingNow !== filters.lookingNow) {
      setActiveTab(newFilters.lookingNow ? 'looking' : 'all');
      setFilters({ ...newFilters, newPlayers: false });
      return;
    }
    setFilters(newFilters);
  };

  const handleTabClick = (key) => {
    setActiveTab(key);
    setFilters({ ...filters, lookingNow: key === 'looking', newPlayers: key === 'new' });
  };

  const resetFilters = () => {
    setActiveTab('all');
    setFilters(DEFAULT_FILTERS);
  };

  const visibleSuggestions = search.trim()
    ? suggestions.filter((p) => (p.username || '').toLowerCase().includes(search.trim().toLowerCase()))
    : suggestions;

  return (
    <div className="flex flex-col">
      {/* Desktop filter bar */}
      <div className="hidden md:flex flex-wrap items-center gap-3 px-4 py-3 mb-6 rounded-xl border border-gray-800 bg-gray-900/90 backdrop-blur sticky top-20 z-10">
        <div className="flex-1 min-w-[180px] relative">
          <Search className="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-500" />
          <input
            type="text"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder={t('home.searchPlayers')}
            className="w-full pl-9 pr-4 py-2 rounded-lg bg-gray-800 border border-gray-600 text-white focus:outline-none focus:ring-2 focus:ring-purple-500"
          />
        </div>
        <div className="flex gap-2 flex-wrap">
          {gamesList.map((game) => {
            const icon = getGameIcon(game);
            return (
              <Chip
                key={game.id}
                variant={filters.game === game.id ? 'primary' : 'outline'}
                onClick={() => handleFilterChange({ ...filters, game: game.id })}
                className="!pl-2"
              >
                <span className="inline-flex items-center gap-2">
                  {icon && <img src={icon} alt="" className="w-4 h-4 object-contain shrink-0" />}
                  <span>{game.name}</span>
                </span>
              </Chip>
            );
          })}
          <Chip variant={filters.game === 'all' ? 'primary' : 'outline'} onClick={() => handleFilterChange({ ...filters, game: 'all' })}>
            {t('home.allGames')}
          </Chip>
        </div>
        <Button
          variant="outline"
          onClick={() => setFilterDrawerOpen(true)}
          aria-label={t('home.filters')}
          title={t('home.filters')}
          className="w-9 h-9 !p-0 inline-flex items-center justify-center shrink-0"
        >
          <Filter className="w-4 h-4" />
        </Button>
      </div>

      <div className="flex-1">
        <div className="max-w-7xl mx-auto">
          {/* Mobile-only section header */}
          <div className="md:hidden flex justify-between items-center gap-3 mb-4">
            <h2 className="text-lg font-bold text-white">{t('home.suggestedTeammates')}</h2>
            <Button
              variant="outline"
              onClick={() => setFilterDrawerOpen(true)}
              aria-label={t('home.filters')}
              title={t('home.filters')}
              className="w-9 h-9 !p-0 inline-flex items-center justify-center shrink-0"
            >
              <Filter className="w-4 h-4" />
            </Button>
          </div>

          {/* Tabs */}
          <div className="flex gap-4 sm:gap-6 mb-6 border-b border-gray-800 pb-2 overflow-x-auto">
            {[['all', t('home.tabAll')], ['looking', t('home.tabLookingNow')], ['new', t('home.tabNewPlayers')]].map(([key, label]) => (
              <button
                key={key}
                onClick={() => handleTabClick(key)}
                className={`pb-2 border-b-2 font-medium text-sm whitespace-nowrap shrink-0 transition-colors ${
                  activeTab === key
                    ? 'border-purple-500 text-purple-400'
                    : 'border-transparent text-gray-400 hover:text-gray-300'
                }`}
              >
                {label}
              </button>
            ))}
          </div>

          {error && (
            <div className="mb-4 p-3 rounded-lg bg-red-900/20 border border-red-500/30 text-red-400 text-sm">
              {error}
            </div>
          )}

          {/* Suggestions grid */}
          {loading ? (
            <div className="flex justify-center py-20">
              <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-purple-500"></div>
            </div>
          ) : (
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
              {visibleSuggestions.length === 0 ? (
                <div className="col-span-full flex flex-col items-center justify-center py-20 text-center">
                  <div className="w-16 h-16 bg-gray-800 rounded-full flex items-center justify-center mb-4">
                    <Users className="w-8 h-8 text-gray-500" />
                  </div>
                  <h3 className="text-lg font-medium text-white mb-2">{t('home.noMatches')}</h3>
                  <p className="text-gray-400 text-sm mb-6">{t('home.noMatchesDesc')}</p>
                  <Button variant="primary" onClick={resetFilters}>
                    {t('home.resetFilters')}
                  </Button>
                </div>
              ) : (
                visibleSuggestions.map((player) => {
                  const sharedGame = gamesList.find((g) => Number(g.id) === Number(player.shared_game_id));
                  const sharedLogo = getGameIcon(sharedGame);
                  return (
                    <Card key={player.id} className="p-4 hover:border-purple-500/50 transition-colors group">
                      <div className="flex items-center gap-3 mb-3">
                        <div className="w-11 h-11 rounded-full overflow-hidden bg-gray-700 border border-gray-600 flex-shrink-0">
                          <img
                            src={getAvatarSrc(player.avatar_type)}
                            alt={player.username || 'avatar'}
                            className="w-full h-full object-cover"
                          />
                        </div>
                        <div className="min-w-0">
                          <p className="text-sm font-medium text-white truncate">{player.username}</p>
                          <p className="text-xs text-gray-400 capitalize">{(player.age_pool || '').replace('_', ' ')}</p>
                        </div>
                        <div className="ml-auto shrink-0">
                          <Chip variant={player.match_score >= 75 ? 'success' : 'default'}>
                            {player.match_score}%
                          </Chip>
                        </div>
                      </div>
                      <div className="flex flex-wrap gap-2 mb-3">
                        <Chip variant="outline" className="text-xs">
                          {sharedGame ? (
                            <span className="inline-flex items-center gap-1.5">
                              {sharedLogo && <img src={sharedLogo} alt="" className="w-4 h-4 object-contain shrink-0" />}
                              <span>{sharedGame.name}</span>
                            </span>
                          ) : 'Game Match'}
                        </Chip>
                        <Chip variant="primary" className="text-xs">
                          {player.age_pool === 'under_18' ? t('home.under18') : t('home.over18')}
                        </Chip>
                      </div>
                      <Button
                        variant="outline"
                        className="w-full"
                        onClick={() => navigate(`/profile/${player.id}`)}
                      >
                        {t('home.viewProfile')} <ArrowRight className="w-3 h-3 ml-1" />
                      </Button>
                    </Card>
                  );
                })
              )}
            </div>
          )}

          {/* Mobile filter drawer */}
          <MobileFilterDrawer
            isOpen={filterDrawerOpen}
            onClose={() => setFilterDrawerOpen(false)}
            filters={filters}
            onFiltersChange={handleFilterChange}
            games={gamesList}
            languages={languagesList}
          />
        </div>
      </div>
    </div>
  );
}
