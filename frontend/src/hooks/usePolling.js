import { useEffect, useRef } from 'react';

/**
 * Hook that polls a callback only while the tab is visible.
 * Stops when tab is hidden, resumes when visible again.
 */
export function usePolling(callback, intervalMs, enabled = true) {
  const intervalRef = useRef(null);
  const callbackRef = useRef(callback);
  const enabledRef = useRef(enabled);

  // Keep latest callback/enabled refs without mutating during render
  useEffect(() => {
    callbackRef.current = callback;
  }, [callback]);

  useEffect(() => {
    enabledRef.current = enabled;
  }, [enabled]);

  useEffect(() => {
    const stop = () => {
      if (intervalRef.current) {
        clearInterval(intervalRef.current);
        intervalRef.current = null;
      }
    };

    const start = () => {
      if (intervalRef.current) return;
      if (document.hidden || !enabledRef.current) return;
      intervalRef.current = setInterval(() => {
        if (!document.hidden && enabledRef.current) callbackRef.current();
      }, intervalMs);
    };

    const handleVisibilityChange = () => {
      if (document.hidden) {
        stop();
      } else {
        start();
      }
    };

    document.addEventListener('visibilitychange', handleVisibilityChange);
    start();

    return () => {
      document.removeEventListener('visibilitychange', handleVisibilityChange);
      stop();
    };
  }, [intervalMs, enabled]);

  const start = () => {
    if (intervalRef.current || document.hidden || !enabledRef.current) return;
    intervalRef.current = setInterval(() => {
      if (!document.hidden && enabledRef.current) callbackRef.current();
    }, intervalMs);
  };

  const stop = () => {
    if (intervalRef.current) {
      clearInterval(intervalRef.current);
      intervalRef.current = null;
    }
  };

  return { start, stop };
}
