import { useState, useEffect, useRef, useCallback } from 'react';
import { useTranslation } from 'react-i18next';
import { useNavigate, useParams } from 'react-router-dom';
import { messages as messagesApi, matches as matchesApi, reports as reportsApi, blocks as blocksApi } from '../api/endpoints';
import { usePolling } from '../hooks/usePolling';
import { useAuth } from '../contexts/AuthContext';
import { Card } from '../components/Card';
import { Input } from '../components/Input';
import { Button } from '../components/Button';
import { MessageCircle, Send, Shield, X as XIcon } from 'lucide-react';

const ICEBREAKERS = [
  'Hey! Ready to play?',
  'What role do you usually play?',
  'When are you typically online?',
  'Looking for regular teammates?',
  'Good to meet you!',
];

const REPORT_REASONS = ['harassment', 'hate_speech', 'cheating', 'inappropriate_content', 'scam', 'other'];

export default function Chat() {
  const { t } = useTranslation();
  const { matchId } = useParams();
  const navigate = useNavigate();
  const { user } = useAuth();
  const [messages, setMessages] = useState([]);
  const [match, setMatch] = useState(null);
  const [inputValue, setInputValue] = useState('');
  const [loading, setLoading] = useState(true);
  const [sendError, setSendError] = useState('');
  const [safetyOpen, setSafetyOpen] = useState(false);
  const [reportReason, setReportReason] = useState(REPORT_REASONS[0]);
  const [reportDescription, setReportDescription] = useState('');
  const [safetyBusy, setSafetyBusy] = useState(false);
  const [safetyError, setSafetyError] = useState('');
  const bottomRef = useRef(null);

  const loadMatch = useCallback(async () => {
    try {
      const response = await matchesApi.listMyMatches();
      const m = (response.data.matches || []).find((item) => Number(item.id) === Number(matchId));
      setMatch(m || null);
      if (!m) {
        navigate('/matches');
      }
    } catch (err) {
      console.error('Failed to load match', err);
      setSendError(err.response?.data?.error || t('chat.loadFailed', 'Failed to load match'));
    }
  }, [matchId, navigate, t]);

  const loadMessages = useCallback(async () => {
    try {
      const response = await messagesApi.list(matchId);
      setMessages(response.data.messages || []);
    } catch (err) {
      console.error('Failed to load messages', err);
    } finally {
      setLoading(false);
    }
  }, [matchId]);

  useEffect(() => {
    setLoading(true);
    loadMatch();
    loadMessages();
  }, [loadMatch, loadMessages]);

  useEffect(() => {
    bottomRef.current?.scrollIntoView({ behavior: 'smooth' });
  }, [messages]);

  // Polling hook already pauses while the tab is hidden
  usePolling(loadMessages, 5000);

  const handleSend = async (e) => {
    e.preventDefault();
    if (!inputValue.trim()) return;
    setSendError('');
    try {
      await messagesApi.send(matchId, inputValue);
      setInputValue('');
      await loadMessages();
    } catch (err) {
      setSendError(err.response?.data?.error || t('chat.sendFailed', 'Failed to send message'));
    }
  };

  const handleReport = async () => {
    if (!match) return;
    setSafetyBusy(true);
    setSafetyError('');
    try {
      await reportsApi.create({
        reported_id: match.other_user_id,
        reason: reportReason,
        description: reportDescription.trim() || null,
      });
      setSafetyOpen(false);
      setReportDescription('');
      alert(t('chat.reportSubmitted', 'Report submitted. Thank you.'));
    } catch (err) {
      setSafetyError(err.response?.data?.error || t('chat.reportFailed', 'Failed to submit report'));
    } finally {
      setSafetyBusy(false);
    }
  };

  const handleBlock = async () => {
    if (!match) return;
    if (!window.confirm(t('chat.blockConfirm', 'Block this user? You will no longer be able to message each other.'))) {
      return;
    }
    setSafetyBusy(true);
    setSafetyError('');
    try {
      await blocksApi.create({ blocked_id: match.other_user_id });
      navigate('/matches');
    } catch (err) {
      setSafetyError(err.response?.data?.error || t('chat.blockFailed', 'Failed to block user'));
      setSafetyBusy(false);
    }
  };

  if (loading || !match) {
    return (
      <div className="min-h-screen bg-gray-900 flex items-center justify-center">
        <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-purple-500"></div>
      </div>
    );
  }

  const currentUserId = Number(user?.id);

  return (
    <div className="flex flex-col h-[calc(100dvh-11rem)] md:h-[calc(100dvh-7rem)] min-h-[380px] bg-gray-900 rounded-xl border border-gray-800 overflow-hidden">
      {/* Header */}
      <div className="h-14 sm:h-16 shrink-0 bg-gray-800 border-b border-gray-700 flex items-center justify-between gap-2 px-3 sm:px-4">
        <div className="flex items-center gap-2 sm:gap-3 cursor-pointer min-w-0" onClick={() => navigate('/matches')}>
          <div className="w-8 h-8 rounded-full bg-gray-700 flex items-center justify-center">
            <span className="text-xs font-medium">{match.other_username?.charAt(0) || '?'}</span>
          </div>
          <div>
            <p className="text-sm font-medium text-white">{match.other_username}</p>
            <p className="text-xs text-gray-400 capitalize">{match.age_pool}</p>
          </div>
        </div>
        <div className="flex items-center gap-2">
          <Button variant="outline" onClick={() => { setSafetyError(''); setSafetyOpen(true); }} className="!px-2.5 !py-1.5 text-xs shrink-0">
            <Shield className="w-3.5 h-3.5 sm:w-4 sm:h-4 sm:mr-1" /> <span className="hidden sm:inline">{t('chat.safety')}</span>
          </Button>
          <Button variant="ghost" size="sm" onClick={() => navigate('/matches')} aria-label={t('chat.close', 'Close')}>
            <XIcon className="w-4 h-4" />
          </Button>
        </div>
      </div>

      {/* Messages */}
      <div className="flex-1 min-h-0 overflow-y-auto p-3 sm:p-4 space-y-4">
        {messages.length === 0 && (
          <div className="flex flex-col items-center justify-center h-full text-center">
            <div className="w-12 h-12 bg-gray-800 rounded-full flex items-center justify-center mb-4">
              <MessageCircle className="w-6 h-6 text-gray-500" />
            </div>
            <p className="text-gray-400 text-sm">{t('chat.noMessages')}</p>
            <div className="mt-6 space-y-2">
              <p className="text-xs text-gray-500 font-medium mb-2">{t('chat.icebreakers')}</p>
              <div className="flex flex-wrap justify-center gap-2">
                {ICEBREAKERS.map((icebreaker, i) => (
                  <button
                    key={i}
                    onClick={() => setInputValue(icebreaker)}
                    className="px-4 py-2 rounded-lg bg-gray-800 border border-gray-600 text-sm text-gray-300 hover:text-white hover:border-purple-500 transition-colors"
                  >
                    {icebreaker}
                  </button>
                ))}
              </div>
            </div>
          </div>
        )}
        {messages.map((msg) => {
          const isOwn = Number(msg.sender_id) === currentUserId;
          return (
            <div key={msg.id} className={`flex ${isOwn ? 'justify-end' : 'justify-start'}`}>
              <Card className={`
                max-w-[80%] ${isOwn ? 'bg-purple-600 text-white' : 'bg-gray-800 text-white border border-gray-700'}
              `}>
                <p className="text-sm whitespace-pre-wrap break-words">{msg.body}</p>
                <p className={`text-[10px] mt-1 text-right ${isOwn ? 'text-purple-200' : 'text-gray-400'}`}>
                  {new Date(msg.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}
                </p>
              </Card>
            </div>
          );
        })}
        <div ref={bottomRef} />
      </div>

      {/* Input */}
      <div className="p-3 sm:p-4 border-t border-gray-800 bg-gray-900/80 backdrop-blur shrink-0">
        {sendError && (
          <div className="mb-2 max-w-2xl mx-auto p-2 rounded-lg bg-red-900/20 border border-red-500/30 text-red-400 text-xs">
            {sendError}
          </div>
        )}
        <form onSubmit={handleSend} className="flex items-center gap-2 max-w-2xl mx-auto">
          <Input
            type="text"
            value={inputValue}
            onChange={(e) => setInputValue(e.target.value)}
            placeholder={t('chat.typeMessage')}
            className="flex-1 min-w-0 !mb-0"
          />
          <Button type="submit" variant="primary" className="!p-3 shrink-0" disabled={!inputValue.trim()}>
            <Send className="w-4 h-4" />
          </Button>
        </form>
      </div>

      {/* Safety dialog */}
      {safetyOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
          <div className="fixed inset-0 bg-black/60 backdrop-blur-sm" onClick={() => setSafetyOpen(false)} />
          <Card className="relative w-full max-w-md p-6 bg-gray-800 border border-gray-700">
            <div className="flex items-center justify-between mb-4">
              <h2 className="text-lg font-semibold text-white flex items-center gap-2">
                <Shield className="w-5 h-5 text-purple-400" /> {t('chat.safety')}
              </h2>
              <button
                onClick={() => setSafetyOpen(false)}
                className="p-1 text-gray-400 hover:text-white"
                aria-label={t('chat.close', 'Close')}
              >
                <XIcon className="w-5 h-5" />
              </button>
            </div>

            {safetyError && (
              <div className="mb-4 p-3 rounded-lg bg-red-900/20 border border-red-500/30 text-red-400 text-sm">
                {safetyError}
              </div>
            )}

            <div className="space-y-3 mb-6">
              <div>
                <label className="block text-xs font-medium text-gray-400 mb-1">
                  {t('chat.reportReason', 'Reason')}
                </label>
                <select
                  value={reportReason}
                  onChange={(e) => setReportReason(e.target.value)}
                  className="w-full px-3 py-2 rounded-lg bg-gray-900 border border-gray-600 text-white text-sm focus:outline-none focus:ring-2 focus:ring-purple-500"
                >
                  {REPORT_REASONS.map((reason) => (
                    <option key={reason} value={reason}>
                      {reason.replace(/_/g, ' ')}
                    </option>
                  ))}
                </select>
              </div>
              <div>
                <label className="block text-xs font-medium text-gray-400 mb-1">
                  {t('chat.reportDetails', 'Details (optional)')}
                </label>
                <textarea
                  value={reportDescription}
                  onChange={(e) => setReportDescription(e.target.value)}
                  rows={3}
                  maxLength={1000}
                  className="w-full px-3 py-2 rounded-lg bg-gray-900 border border-gray-600 text-white text-sm focus:outline-none focus:ring-2 focus:ring-purple-500"
                />
              </div>
            </div>

            <div className="flex flex-col gap-2">
              <Button variant="primary" onClick={handleReport} disabled={safetyBusy}>
                {t('chat.reportUser', 'Report user')}
              </Button>
              <Button variant="danger" onClick={handleBlock} disabled={safetyBusy}>
                {t('chat.blockUser', 'Block user')}
              </Button>
              <Button variant="outline" onClick={() => setSafetyOpen(false)} disabled={safetyBusy}>
                {t('chat.cancel', 'Cancel')}
              </Button>
            </div>
          </Card>
        </div>
      )}
    </div>
  );
}
