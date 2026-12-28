import { useState, useEffect, useCallback } from 'react';
import { notifications } from '../api/endpoints';

export function useNotifications() {
  const [notificationsList, setNotificationsList] = useState([]);
  const [unreadCount, setUnreadCount] = useState(0);
  const [loading, setLoading] = useState(false);

  const load = useCallback(async () => {
    setLoading(true);
    try {
      const response = await notifications.list();
      setNotificationsList(response.data.notifications || []);
      setUnreadCount(response.data.unread_count || 0);
    } catch (err) {
      console.error('Failed to load notifications', err);
    } finally {
      setLoading(false);
    }
  }, []);

  const markRead = async (id) => {
    try {
      await notifications.markRead(id);
      await load();
    } catch (err) {
      console.error('Failed to mark notification as read', err);
    }
  };

  const markAllRead = async () => {
    try {
      await notifications.markAllRead();
      await load();
    } catch (err) {
      console.error('Failed to mark all notifications as read', err);
    }
  };

  // Poll only while the tab is visible
  useEffect(() => {
    load();
    const interval = setInterval(() => {
      if (!document.hidden) load();
    }, 10000);
    return () => clearInterval(interval);
  }, [load]);

  return { notificationsList, unreadCount, loading, markRead, markAllRead, load };
}