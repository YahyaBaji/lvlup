import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { requests as requestsApi } from '../api/endpoints';
import { Card } from '../components/Card';
import { Button } from '../components/Button';

export default function RequestsPage() {
  const { t } = useTranslation();
  const [incoming, setIncoming] = useState([]);
  const [outgoing, setOutgoing] = useState([]);
  const [loading, setLoading] = useState(true);
  const [activeTab, setActiveTab] = useState('incoming');
  const [error, setError] = useState('');

  useEffect(() => {
    loadRequests();
  }, []);

  const loadRequests = async () => {
    setError('');
    try {
      const [incomingRes, outgoingRes] = await Promise.all([
        requestsApi.incoming(),
        requestsApi.outgoing(),
      ]);
      setIncoming(incomingRes.data.requests || []);
      setOutgoing(outgoingRes.data.requests || []);
    } catch (err) {
      setError(err.response?.data?.error || t('requests.loadFailed', 'Failed to load requests'));
    } finally {
      setLoading(false);
    }
  };

  const respond = async (id, response) => {
    setError('');
    try {
      await requestsApi.respond(id, response);
      setIncoming((prev) => prev.filter((r) => r.id !== id));
    } catch (err) {
      setError(err.response?.data?.error || t('requests.respondFailed', 'Failed to respond'));
    }
  };

  const cancel = async (id) => {
    setError('');
    try {
      await requestsApi.cancel(id);
      setOutgoing((prev) => prev.filter((r) => r.id !== id));
    } catch (err) {
      setError(err.response?.data?.error || t('requests.cancelFailed', 'Failed to cancel'));
    }
  };

  if (loading) {
    return (
      <div className="flex items-center justify-center py-20">
        <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-purple-500"></div>
      </div>
    );
  }

  const tabClass = (key) =>
    `pb-2 border-b-2 font-medium text-sm transition-colors ${
      activeTab === key
        ? 'border-purple-500 text-purple-400'
        : 'border-transparent text-gray-400 hover:text-gray-300'
    }`;

  return (
    <div>
      <div className="max-w-3xl mx-auto">
        <h1 className="text-2xl font-bold text-white mb-6">{t('requests.title')}</h1>

        {error && (
          <div className="mb-4 p-3 rounded-lg bg-red-900/20 border border-red-500/30 text-red-400 text-sm">
            {error}
          </div>
        )}

        <div className="flex flex-wrap gap-4 mb-6 border-b border-gray-800 pb-2">
          <button type="button" onClick={() => setActiveTab('incoming')} className={tabClass('incoming')}>
            {t('requests.incoming')} ({incoming.length})
          </button>
          <button type="button" onClick={() => setActiveTab('outgoing')} className={tabClass('outgoing')}>
            {t('requests.outgoing')} ({outgoing.length})
          </button>
        </div>

        {activeTab === 'incoming' ? (
          <div className="mb-8">
            <h2 className="text-lg font-semibold text-white mb-4">{t('requests.incomingRequests')}</h2>
            {incoming.length === 0 ? (
              <p className="text-gray-400 text-sm">{t('requests.noIncoming')}</p>
            ) : (
              <div className="space-y-3">
                {incoming.map((req) => (
                  <Card key={req.id} className="p-4">
                    <div className="flex flex-wrap items-center justify-between gap-2 mb-3">
                      <div className="flex items-center gap-3">
                        <div className="w-10 h-10 rounded-full bg-gray-700 flex items-center justify-center">
                          <span className="text-xs font-medium">{req.from_username?.charAt(0) || '?'}</span>
                        </div>
                        <div>
                          <p className="text-sm font-medium text-white">{req.from_username}</p>
                          <p className="text-xs text-gray-400">{new Date(req.created_at).toLocaleDateString()}</p>
                        </div>
                      </div>
                      <span className="text-xs bg-gray-800 text-gray-300 px-2 py-1 rounded">
                        {t('requests.pending')}
                      </span>
                    </div>
                    {req.message && (
                      <p className="text-sm text-gray-300 mb-4 italic">"{req.message}"</p>
                    )}
                    <div className="flex gap-2">
                      <Button
                        variant="primary"
                        size="sm"
                        onClick={() => respond(req.id, 'accept')}
                      >
                        {t('requests.accept')}
                      </Button>
                      <Button
                        variant="outline"
                        size="sm"
                        onClick={() => respond(req.id, 'decline')}
                      >
                        {t('requests.decline')}
                      </Button>
                    </div>
                  </Card>
                ))}
              </div>
            )}
          </div>
        ) : (
          <div>
            <h2 className="text-lg font-semibold text-white mb-4">{t('requests.outgoingRequests')}</h2>
            {outgoing.length === 0 ? (
              <p className="text-gray-400 text-sm">{t('requests.noOutgoing')}</p>
            ) : (
              <div className="space-y-3">
                {outgoing.map((req) => (
                  <Card key={req.id} className="p-4">
                    <div className="flex items-center justify-between">
                      <div className="flex items-center gap-3">
                        <div className="w-10 h-10 rounded-full bg-gray-700 flex items-center justify-center">
                          <span className="text-xs font-medium">{req.to_username?.charAt(0) || '?'}</span>
                        </div>
                        <div>
                          <p className="text-sm font-medium text-white">{req.to_username}</p>
                          <p className="text-xs text-gray-400">{new Date(req.created_at).toLocaleDateString()}</p>
                        </div>
                      </div>
                      <Button variant="outline" size="sm" onClick={() => cancel(req.id)}>
                        {t('requests.cancel')}
                      </Button>
                    </div>
                    {req.message && (
                      <p className="text-sm text-gray-300 mt-3 italic">"{req.message}"</p>
                    )}
                  </Card>
                ))}
              </div>
            )}
          </div>
        )}
      </div>
    </div>
  );
}
