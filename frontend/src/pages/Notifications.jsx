import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { notifications as notificationsApi } from '../api/endpoints';
import { Card } from '../components/Card';
import { Bell, Clock, MessageCircle, User } from 'lucide-react';

export default function NotificationsPage() {
  const { t } = useTranslation();
  const [notificationsList, setNotificationsList] = useState([]);
  const [unreadCount, setUnreadCount] = useState(0);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    loadNotifications();
  }, []);

  const loadNotifications = async () => {
    try {
      const response = await notificationsApi.list();
      setNotificationsList(response.data.notifications || []);
      setUnreadCount(response.data.unread_count || 0);
    } catch (err) {
      console.error('Failed to load notifications', err);
    } finally {
      setLoading(false);
    }
  };

  const markRead = async (id) => {
    try {
      await notificationsApi.markRead(id);
      await loadNotifications();
    } catch (err) {
      console.error('Failed to mark read', err);
    }
  };

  const markAllRead = async () => {
    try {
      await notificationsApi.markAllRead();
      await loadNotifications();
    } catch (err) {
      console.error('Failed to mark all read', err);
    }
  };

  const iconByType = {
    request_received: User,
    request_accepted: MessageCircle,
    request_declined: MessageCircle,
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
      <div className="max-w-2xl mx-auto">
        <div className="flex flex-wrap justify-between items-center gap-2 mb-6">
          <h1 className="text-xl sm:text-2xl font-bold text-white flex items-center gap-2">
            <Bell className="w-5 h-5" /> {t('notifications.title')}
          </h1>
          <button
            onClick={markAllRead}
            disabled={unreadCount === 0}
            className="text-xs sm:text-sm text-purple-400 hover:text-purple-300 disabled:opacity-50 whitespace-nowrap"
          >
            {t('notifications.markAllRead')}
          </button>
        </div>

        <p className="text-sm text-gray-400 mb-6">
          {t('notifications.unreadCount', { count: unreadCount })}
        </p>

        {notificationsList.length === 0 ? (
          <div className="text-center py-16">
            <div className="w-16 h-16 bg-gray-800 rounded-full flex items-center justify-center mx-auto mb-4">
              <Clock className="w-8 h-8 text-gray-500" />
            </div>
            <p className="text-gray-400">{t('notifications.noNotifications')}</p>
          </div>
        ) : (
          <div className="space-y-3">
            {notificationsList.map((notification) => {
              const TheIcon = iconByType[notification.type] || Bell;
              return (
                <Card
                  key={notification.id}
                  className={`p-4 cursor-pointer hover:bg-gray-800/50 transition-colors ${
                    !notification.is_read ? 'border-l-2 border-purple-500 pl-3' : ''
                  }`}
                  onClick={() => { if (!notification.is_read) markRead(notification.id); }}
                >
                  <div className="flex items-start gap-3">
                    <div className="w-8 h-8 rounded bg-gray-700 flex items-center justify-center flex-shrink-0 mt-0.5">
                      <TheIcon className="w-4 h-4 text-gray-400" />
                    </div>
                    <div className="flex-1">
                      <p className="text-sm font-medium text-white">{notification.title}</p>
                      <p className="text-sm text-gray-400 mt-1">{notification.body}</p>
                      <p className="text-xs text-gray-500 mt-2">
                        {new Date(notification.created_at).toLocaleString()}
                      </p>
                    </div>
                  </div>
                </Card>
              );
            })}
          </div>
        )}
      </div>
    </div>
  );
}
