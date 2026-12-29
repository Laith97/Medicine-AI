import { useEffect, useRef, useCallback } from 'react';
import { RealTimeUpdate } from '../types/dashboard';

export const useRealTimeUpdates = (
  dashboardId: string,
  onUpdate: (update: RealTimeUpdate) => void
) => {
  const onUpdateRef = useRef(onUpdate);
  onUpdateRef.current = onUpdate;

  const channelRef = useRef<any>(null);

  const connect = useCallback(() => {
    const echo = (window as any).Echo;
    if (!echo || typeof echo.private !== 'function') {
      return;
    }

    if (channelRef.current) {
      return;
    }

    try {
      const userId = document.querySelector('meta[name="user-id"]')?.getAttribute('content');
      const channelName = userId ? `App.User.${userId}` : 'clinic-staff';
      const channel = echo.private(channelName);

      channel.listen('.analytics.dashboard.update', (payload: any) => {
        const update = payload?.update || payload;
        if (!update) return;
        onUpdateRef.current({
          event: 'analytics.dashboard.update',
          dashboard: update.dashboard || dashboardId,
          component: update.component || '',
          data: update.data || update,
          timestamp: update.timestamp || new Date().toISOString(),
        });
      });

      channelRef.current = channel;
    } catch (error) {
      console.warn('Real-time analytics subscription unavailable');
    }
  }, [dashboardId]);

  const disconnect = useCallback(() => {
    if (channelRef.current && typeof channelRef.current.stopListening === 'function') {
      try {
        channelRef.current.stopListening('.analytics.dashboard.update');
      } catch (error) {
        // Ignore cleanup errors
      }
    }
    channelRef.current = null;
  }, []);

  useEffect(() => {
    connect();
    return () => disconnect();
  }, [connect, disconnect]);

  return { connect, disconnect };
};
