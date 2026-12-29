import { useState, useEffect, useCallback } from 'react';
import axios from 'axios';
import { ApiResponse, WidgetData } from '../types/dashboard';

interface DashboardData {
  summary?: {
    revenue?: WidgetData;
    patient_satisfaction?: WidgetData;
    operational_efficiency?: WidgetData;
    clinical_outcomes?: WidgetData;
  };
  charts?: {
    revenue_trend?: WidgetData;
    patient_satisfaction_distribution?: WidgetData;
    appointments_trend?: WidgetData;
  };
  alerts?: Array<{
    id: string;
    type: string;
    message: string;
    severity?: 'low' | 'medium' | 'high' | 'critical';
  }>;
}

export const useDashboardData = (dashboardId: string) => {
  const [data, setData] = useState<DashboardData | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [refreshKey, setRefreshKey] = useState(0);

  useEffect(() => {
    let cancelled = false;

    const fetchDashboardData = async () => {
      try {
        setLoading(true);
        setError(null);

        const authToken = localStorage.getItem('auth_token');
        const headers: Record<string, string> = {};
        if (authToken) {
          headers.Authorization = `Bearer ${authToken}`;
        }

        let response;
        try {
          response = await axios.get<ApiResponse<DashboardData>>(
            `/api/analytics/dashboard/${dashboardId}`,
            { headers }
          );
        } catch (err) {
          // Backend currently exposes only /api/analytics/dashboard/executive;
          // fall back to it for other role templates when the role endpoint 404s.
          if (axios.isAxiosError(err) && err.response?.status === 404 && dashboardId !== 'executive') {
            response = await axios.get<ApiResponse<DashboardData>>(
              '/api/analytics/dashboard/executive',
              { headers }
            );
          } else {
            throw err;
          }
        }

        if (cancelled) return;

        if (response.data.status === 'success') {
          setData(response.data.data);
        } else {
          setError(response.data.message || 'Failed to load dashboard data');
        }
      } catch (err) {
        if (cancelled) return;
        if (axios.isAxiosError(err)) {
          setError(err.response?.data?.message || 'Network error occurred');
        } else {
          setError('An unexpected error occurred');
        }
      } finally {
        if (!cancelled) setLoading(false);
      }
    };

    if (dashboardId) {
      fetchDashboardData();
    }

    return () => {
      cancelled = true;
    };
  }, [dashboardId, refreshKey]);

  const refetch = useCallback(() => {
    setError(null);
    setLoading(true);
    setRefreshKey((prev) => prev + 1);
  }, []);

  return { data, loading, error, refetch };
};
