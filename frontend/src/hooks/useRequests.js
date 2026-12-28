import { useState, useEffect, useCallback } from 'react';
import { requests } from '../api/endpoints';

export function useRequests() {
  const [incoming, setIncoming] = useState([]);
  const [outgoing, setOutgoing] = useState([]);
  const [loading, setLoading] = useState(false);

  const loadIncoming = useCallback(async () => {
    setLoading(true);
    try {
      const response = await requests.incoming();
      setIncoming(response.data.requests || []);
    } catch (err) {
      console.error('Failed to load incoming requests', err);
    } finally {
      setLoading(false);
    }
  }, []);

  const loadOutgoing = useCallback(async () => {
    setLoading(true);
    try {
      const response = await requests.outgoing();
      setOutgoing(response.data.requests || []);
    } catch (err) {
      console.error('Failed to load outgoing requests', err);
    } finally {
      setLoading(false);
    }
  }, []);

  const createRequest = async (toUserId) => {
    try {
      const response = await requests.create({ to_user_id: toUserId });
      await loadOutgoing();
      await loadIncoming();
      return response.data;
    } catch (err) {
      throw new Error(err.response?.data?.error || 'Failed to send request');
    }
  };

  const respondToRequest = async (id, response) => {
    try {
      await requests.respond(id, response);
      await loadIncoming();
    } catch (err) {
      throw new Error(err.response?.data?.error || 'Failed to respond to request');
    }
  };

  const cancelRequest = async (id) => {
    try {
      await requests.cancel(id);
      await loadOutgoing();
    } catch (err) {
      throw new Error(err.response?.data?.error || 'Failed to cancel request');
    }
  };

  useEffect(() => {
    loadIncoming();
    loadOutgoing();
  }, [loadIncoming, loadOutgoing]);

  return { incoming, outgoing, loading, createRequest, respondToRequest, cancelRequest, loadIncoming, loadOutgoing };
}