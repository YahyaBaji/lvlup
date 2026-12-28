import { useEffect } from 'react';
import { useTranslation } from 'react-i18next';
import { X, Gamepad2, Filter, Clock } from 'lucide-react';
import { Button } from '../components/Button';
import { Chip } from '../components/Chip';

export function MobileFilterDrawer({ isOpen, onClose, filters, onFiltersChange, games, languages }) {
  const { t } = useTranslation();

  useEffect(() => {
    if (!isOpen) return undefined;
    const handleKeyDown = (e) => {
      if (e.key === 'Escape') onClose();
    };
    document.addEventListener('keydown', handleKeyDown);
    return () => document.removeEventListener('keydown', handleKeyDown);
  }, [isOpen, onClose]);

  const handleChange = (key, value) => {
    onFiltersChange({ ...filters, [key]: value });
  };

  if (!isOpen) return null;

  return (
    <div className="fixed inset-0 z-50 flex flex-col md:flex-row md:justify-end" role="dialog" aria-modal="true" aria-label={t('filters.title')}>
      <div className="absolute inset-0 bg-black/60 backdrop-blur-sm" onClick={onClose} />
      <div className="relative flex-1 md:flex-none md:w-96 md:max-w-full h-full flex flex-col bg-gray-900 border-l border-gray-700 shadow-2xl overflow-hidden">
        <div className="px-4 sm:px-6 py-4 border-b border-gray-700 flex items-center justify-between shrink-0">
          <h2 className="text-lg font-semibold text-white">{t('filters.title')}</h2>
          <button
            type="button"
            onClick={onClose}
            className="p-2 text-gray-300 hover:text-white"
            aria-label="Close filters"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        <div className="flex-1 overflow-y-auto p-4 sm:p-6 space-y-6">
          {/* Game filter */}
          <div>
            <h3 className="text-sm font-medium text-gray-300 mb-3 flex items-center gap-2">
              <Gamepad2 className="w-4 h-4" /> {t('filters.game')}
            </h3>
            <div className="flex flex-wrap gap-2">
              {games.map((game) => (
                <Chip
                  key={game.id}
                  variant={filters.game === game.id ? 'primary' : 'default'}
                  onClick={() => handleChange('game', game.id)}
                >
                  {game.name}
                </Chip>
              ))}
              <Chip
                variant={filters.game === 'all' ? 'primary' : 'outline'}
                onClick={() => handleChange('game', 'all')}
              >
                {t('filters.allGames')}
              </Chip>
            </div>
          </div>

          {/* Language filter */}
          <div>
            <h3 className="text-sm font-medium text-gray-300 mb-3 flex items-center gap-2">
              <Filter className="w-4 h-4" /> {t('filters.language')}
            </h3>
            <div className="flex flex-wrap gap-2">
              {languages.map((lang) => (
                <Chip
                  key={lang.code}
                  variant={filters.language === lang.code ? 'primary' : 'default'}
                  onClick={() => handleChange('language', lang.code)}
                >
                  {lang.name}
                </Chip>
              ))}
              <Chip
                variant={filters.language === 'all' ? 'primary' : 'outline'}
                onClick={() => handleChange('language', 'all')}
              >
                {t('filters.allLanguages')}
              </Chip>
            </div>
          </div>

          {/* Skill tier filter */}
          <div>
            <h3 className="text-sm font-medium text-gray-300 mb-3">{t('filters.skillTier')}</h3>
            <div className="flex flex-wrap gap-2">
              {[1, 2, 3, 4].map((tier) => (
                <Chip
                  key={tier}
                  variant={filters.skillTier === tier ? 'primary' : 'default'}
                  onClick={() => handleChange('skillTier', tier)}
                >
                  {t('filters.tier', { tier })}
                </Chip>
              ))}
              <Chip
                variant={filters.skillTier === 'all' ? 'primary' : 'outline'}
                onClick={() => handleChange('skillTier', 'all')}
              >
                {t('filters.all')}
              </Chip>
            </div>
          </div>

          {/* Looking now */}
          <div className="flex items-center justify-between">
            <div className="flex items-center gap-3">
              <Clock className="w-5 h-5 text-purple-400" />
              <div>
                <p className="text-sm font-medium text-white">{t('filters.lookingNow')}</p>
                <p className="text-xs text-gray-400">{t('filters.lookingNowDesc')}</p>
              </div>
            </div>
            <button
              type="button"
              role="switch"
              aria-checked={!!filters.lookingNow}
              onClick={() => handleChange('lookingNow', !filters.lookingNow)}
              className={`w-14 h-7 rounded-full transition-colors ${filters.lookingNow ? 'bg-purple-600' : 'bg-gray-700'} relative`}
            >
              <div className={`w-5 h-5 rounded-full bg-white absolute top-1 transition-transform ${filters.lookingNow ? 'translate-x-8' : 'translate-x-1'}`} />
            </button>
          </div>
        </div>

        <div className="p-4 sm:p-6 border-t border-gray-700 shrink-0">
          <Button
            variant="primary"
            onClick={onClose}
            className="w-full"
          >
            {t('filters.apply')}
          </Button>
        </div>
      </div>
    </div>
  );
}
