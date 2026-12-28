import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { useNavigate } from 'react-router-dom';
import { games as gamesApi } from '../api/endpoints';
import { Card } from '../components/Card';
import { Gamepad2, ArrowRight } from 'lucide-react';
import { getGameLogo } from '../utils/games';

export default function GamesPage() {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const [gamesList, setGamesList] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    loadGames();
  }, []);

  const loadGames = async () => {
    try {
      const response = await gamesApi.list();
      setGamesList(response.data.games || []);
    } catch (err) {
      console.error('Failed to load games', err);
    } finally {
      setLoading(false);
    }
  };

  if (loading) {
    return (
      <div className="flex items-center justify-center py-20">
        <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-purple-500"></div>
      </div>
    );
  }

  return (
    <div>
      <div className="max-w-4xl mx-auto">
        <h1 className="text-2xl font-bold text-white mb-3">{t('games.title')}</h1>
        <p className="text-gray-400 mb-6 sm:mb-8">{t('games.desc')}</p>

        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
          {gamesList.map((game) => {
            const logo = getGameLogo(game);
            return (
              <Card
                key={game.id}
                className="p-4 sm:p-6 hover:border-purple-500/50 transition-colors cursor-pointer"
                onClick={() => navigate('/')}
              >
                <div className="relative h-24 rounded-xl bg-gray-900 border border-gray-700 flex items-center justify-center px-5 py-4 mb-4 shadow-lg">
                  {logo ? (
                    <img src={logo} alt={game.name} className="max-h-full max-w-full object-contain" />
                  ) : (
                    <Gamepad2 className="w-8 h-8 text-gray-400" />
                  )}
                  <span className="absolute top-2 right-2 text-[10px] font-medium text-gray-400 uppercase bg-gray-800/90 px-2 py-0.5 rounded">
                    {game.is_ranked ? t('games.ranked') : t('games.unranked')}
                  </span>
                </div>
                <h3 className="text-lg font-semibold text-white mb-2">{game.name}</h3>
                <p className="text-gray-400 text-sm mb-4">
                  {game.name} is a {game.is_ranked ? t('games.rankedGame') : t('games.casualGame')} title on LvlUp.
                </p>
                <button
                  type="button"
                  onClick={(e) => { e.stopPropagation(); navigate('/'); }}
                  className="flex items-center gap-2 text-sm text-purple-400 hover:text-purple-300 font-medium"
                >
                  {t('games.playNow')} <ArrowRight className="w-3 h-3" />
                </button>
              </Card>
            );
          })}
        </div>
      </div>
    </div>
  );
}
