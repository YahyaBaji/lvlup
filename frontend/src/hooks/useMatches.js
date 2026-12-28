import { useState, useEffect, useCallback } from 'react';
import { matches } from '../api/endpoints';

export function useMatches() {
  const [suggestions, setSuggestions] = useState([]);
  const [myMatches, setMyMatches] = useState([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);

  const loadFeed = useCallback(async (params = {}) => {
    setLoading(true);
    setError(null);
    try {
      const response = await matches.feed(params);
      setSuggestions(response.data.suggestions || []);
    } catch (err) {
      setError(err.response?.data?.error || 'Failed to load feed');
    } finally {
      setLoading(false);
    }
  }, []);

  const loadMyMatches = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const response = await matches.listMyMatches();
      setMyMatches(response.data.matches || []);
    } catch (err) {
      setError(err.response?.data?.error || 'Failed to load matches');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    loadFeed();
  }, [loadFeed]);

  return { suggestions, myMatches, loading, error, loadFeed, loadMyMatches };
}