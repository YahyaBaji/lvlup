import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { useNavigate } from 'react-router-dom';
import { matches as matchesApi } from '../api/endpoints';
import { Card } from '../components/Card';
import { MessageCircle, Clock, User, ArrowRight } from 'lucide-react';

export default function MatchesPage() {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const [myMatches, setMyMatches] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    loadMatches();
  }, []);

  const loadMatches = async () => {
    try {
      const response = await matchesApi.listMyMatches();
      setMyMatches(response.data.matches || []);
    } catch (err) {
      console.error('Failed to load matches', err);
    } finally {
      setLoading(false);
    }
  };

  const openChat = (matchId) => {
    navigate(`/chat/${matchId}`);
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
        <h1 className="text-2xl font-bold text-white mb-6">{t('matches.title')}</h1>

        {myMatches.length === 0 ? (
          <div className="text-center py-20">
            <div className="w-16 h-16 bg-gray-800 rounded-full flex items-center justify-center mx-auto mb-4">
              <MessageCircle className="w-8 h-8 text-gray-500" />
            </div>
            <h2 className="text-lg font-medium text-white mb-2">{t('matches.noMatches')}</h2>
            <p className="text-gray-400 text-sm mb-6">{t('matches.noMatchesDesc')}</p>
            <button
              onClick={() => navigate('/')}
              className="bg-purple-600 hover:bg-purple-500 text-white px-6 py-2 rounded-lg font-medium"
            >
              {t('matches.findTeammates')}
            </button>
          </div>
        ) : (
          <div className="space-y-3">
            {myMatches.map((match) => (
              <Card
                key={match.id}
                className="p-4 cursor-pointer hover:border-purple-500/50 transition-colors"
                onClick={() => openChat(match.id)}
              >
                <div className="flex items-center justify-between">
                  <div className="flex items-center gap-4">
                    <div className="w-10 h-10 rounded-full bg-gray-700 flex items-center justify-center">
                      <span className="text-xs font-medium">
                        {match.other_username?.charAt(0) || '?'}
                      </span>
                    </div>
                    <div>
                      <p className="text-sm font-medium text-white">{match.other_username}</p>
                      <p className="text-xs text-gray-400 capitalize">{match.age_pool}</p>
                    </div>
                  </div>
                  <div className="text-right">
                    <p className="text-xs text-gray-500">{new Date(match.created_at).toLocaleDateString()}</p>
                  </div>
                </div>
                <div className="mt-3 flex items-center gap-2 text-xs text-purple-400">
                  <ArrowRight className="w-3 h-3" />
                  <span>{t('matches.openChat')}</span>
                </div>
              </Card>
            ))}
          </div>
        )}
      </div>
    </div>
  );
}