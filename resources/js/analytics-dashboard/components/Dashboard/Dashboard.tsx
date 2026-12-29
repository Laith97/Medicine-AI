import React, { useState, useEffect, useCallback, useRef } from 'react';
import {
  DndContext,
  closestCenter,
  KeyboardSensor,
  PointerSensor,
  useSensor,
  useSensors,
  DragEndEvent,
} from '@dnd-kit/core';
import {
  arrayMove,
  SortableContext,
  sortableKeyboardCoordinates,
  rectSortingStrategy,
} from '@dnd-kit/sortable';

import DashboardHeader from './DashboardHeader';
import DashboardGrid from './DashboardGrid';
import WidgetConfigPanel from './WidgetConfigPanel';
import { Widget, DashboardConfig, WidgetType, RealTimeUpdate } from '../../types/dashboard';
import { useDashboardData } from '../../hooks/useDashboardData';
import { useRealTimeUpdates } from '../../hooks/useRealTimeUpdates';
import { getDashboardTemplate, createDashboardFromTemplate } from '../../utils/dashboardTemplates';

const DEFAULT_WIDGETS: Widget[] = [
  {
    id: 'revenue-card',
    type: 'kpi',
    title: 'Revenue',
    position: { x: 0, y: 0, width: 1, height: 1 },
    config: { metric: 'revenue', showTrend: true, showTarget: true },
  },
  {
    id: 'appointments-chart',
    type: 'chart',
    title: 'Monthly Appointments',
    position: { x: 1, y: 0, width: 2, height: 2 },
    config: { chartType: 'line', dataSource: 'appointments' },
  },
  {
    id: 'patient-satisfaction',
    type: 'kpi',
    title: 'Patient Satisfaction',
    position: { x: 3, y: 0, width: 1, height: 1 },
    config: { metric: 'patient_satisfaction', showTrend: true },
  },
];

const Dashboard: React.FC = () => {
  const [widgets, setWidgets] = useState<Widget[]>([]);
  const [isEditMode, setIsEditMode] = useState(false);
  const [selectedWidget, setSelectedWidget] = useState<Widget | null>(null);
  const [dashboardConfig, setDashboardConfig] = useState<DashboardConfig>({
    id: 'executive',
    name: 'Executive Dashboard',
    layout: 'grid',
    columns: 4,
  });

  const initializedRef = useRef(false);
  const { data, loading, error, refetch } = useDashboardData(dashboardConfig.id);

  const handleRealtimeUpdate = useCallback((update: RealTimeUpdate) => {
    if (!update || !update.component) return;
    setWidgets(prevWidgets =>
      prevWidgets.map(widget =>
        widget.id === update.component ? { ...widget, data: update.data } : widget
      )
    );
  }, []);

  useRealTimeUpdates(dashboardConfig.id, handleRealtimeUpdate);

  const sensors = useSensors(
    useSensor(PointerSensor),
    useSensor(KeyboardSensor, {
      coordinateGetter: sortableKeyboardCoordinates,
    })
  );

  const getWidgetData = useCallback((widget: Widget, dashboardData: any) => {
    switch (widget.config.metric) {
      case 'revenue':
      case 'total_revenue':
        return dashboardData?.summary?.revenue;
      case 'patient_satisfaction':
      case 'satisfaction_score':
        return dashboardData?.summary?.patient_satisfaction;
      case 'operational_efficiency':
        return dashboardData?.summary?.operational_efficiency;
      case 'clinical_outcomes':
        return dashboardData?.summary?.clinical_outcomes;
      default:
        if (widget.config.dataSource === 'appointments') {
          return dashboardData?.charts?.appointments_trend;
        }
        if (widget.config.dataSource === 'revenue_trend') {
          return dashboardData?.charts?.revenue_trend;
        }
        return widget.data;
    }
  }, []);

  // Initialize dashboard once from saved localStorage config or role template
  useEffect(() => {
    if (initializedRef.current) return;

    const userRole = localStorage.getItem('user_role') || 'executive';
    const saved = localStorage.getItem(`dashboard_${dashboardConfig.id}`);
    if (saved) {
      try {
        const config = JSON.parse(saved);
        if (Array.isArray(config.widgets) && config.widgets.length > 0) {
          setWidgets(config.widgets);
          initializedRef.current = true;
          return;
        }
      } catch (err) {
        console.warn('Failed to load saved dashboard configuration');
      }
    }

    const template = getDashboardTemplate(userRole);
    if (template) {
      setDashboardConfig(template.config);
      setWidgets(createDashboardFromTemplate(template));
    } else {
      setWidgets(DEFAULT_WIDGETS);
    }
    initializedRef.current = true;
  }, [dashboardConfig.id]);

  // Merge refreshed API data into existing widgets without wiping user layout/titles
  useEffect(() => {
    if (!data) return;
    setWidgets(prevWidgets =>
      prevWidgets.map(widget => {
        const nextData = getWidgetData(widget, data);
        return nextData !== undefined ? { ...widget, data: nextData } : widget;
      })
    );
  }, [data, getWidgetData]);

  const handleDragEnd = (event: DragEndEvent) => {
    const { active, over } = event;

    if (active.id !== over?.id) {
      setWidgets((items) => {
        const oldIndex = items.findIndex((item) => item.id === active.id);
        const newIndex = items.findIndex((item) => item.id === over?.id);

        if (oldIndex === -1 || newIndex === -1) {
          return items;
        }

        return arrayMove(items, oldIndex, newIndex);
      });
    }
  };

  const handleWidgetUpdate = (widgetId: string, updates: Partial<Widget>) => {
    setWidgets(prevWidgets =>
      prevWidgets.map(widget =>
        widget.id === widgetId ? { ...widget, ...updates } : widget
      )
    );
  };

  // Save dashboard configuration to localStorage
  useEffect(() => {
    if (widgets.length > 0) {
      try {
        localStorage.setItem(
          `dashboard_${dashboardConfig.id}`,
          JSON.stringify({
            widgets,
            dashboardConfig,
            lastSaved: new Date().toISOString(),
          })
        );
      } catch (err) {
        console.warn('Failed to persist dashboard configuration');
      }
    }
  }, [widgets, dashboardConfig]);

  const handleAddWidget = (type: WidgetType) => {
    const newWidget: Widget = {
      id: `widget-${Date.now()}`,
      type,
      title: `New ${type} Widget`,
      position: { x: 0, y: 0, width: 1, height: 1 },
      config: {},
    };
    setWidgets(prev => [...prev, newWidget]);
  };

  const handleDeleteWidget = (widgetId: string) => {
    setWidgets(prev => prev.filter(widget => widget.id !== widgetId));
    if (selectedWidget?.id === widgetId) {
      setSelectedWidget(null);
    }
  };

  const handleExport = () => {
    try {
      const payload = JSON.stringify({ dashboardConfig, widgets }, null, 2);
      const blob = new Blob([payload], { type: 'application/json' });
      const url = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = url;
      link.download = `dashboard-${dashboardConfig.id}.json`;
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
      URL.revokeObjectURL(url);
    } catch (err) {
      console.warn('Failed to export dashboard configuration');
    }
  };

  const activeSelectedWidget = selectedWidget
    ? widgets.find((w) => w.id === selectedWidget.id) ?? null
    : null;

  if (loading) {
    return (
      <div className="flex items-center justify-center min-h-screen">
        <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
      </div>
    );
  }

  if (error) {
    return (
      <div className="flex items-center justify-center min-h-screen">
        <div className="text-red-600 text-center">
          <h2 className="text-xl font-semibold mb-2">Error Loading Dashboard</h2>
          <p>{error}</p>
          <button
            onClick={refetch}
            className="mt-4 inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50"
          >
            <i className="fas fa-sync-alt mr-2"></i>
            Retry
          </button>
        </div>
      </div>
    );
  }

  return (
    <div className="analytics-dashboard min-h-screen bg-gray-50">
      <DashboardHeader
        title={dashboardConfig.name}
        isEditMode={isEditMode}
        onToggleEditMode={() => setIsEditMode(!isEditMode)}
        onAddWidget={handleAddWidget}
        onRefresh={refetch}
        onExport={handleExport}
      />

      <DndContext
        sensors={sensors}
        collisionDetection={closestCenter}
        onDragEnd={handleDragEnd}
      >
        <SortableContext items={widgets.map(w => w.id)} strategy={rectSortingStrategy}>
          <DashboardGrid
            widgets={widgets}
            isEditMode={isEditMode}
            onWidgetSelect={setSelectedWidget}
            onWidgetUpdate={handleWidgetUpdate}
            onWidgetDelete={handleDeleteWidget}
            onAddWidget={handleAddWidget}
          />
        </SortableContext>
      </DndContext>

      {activeSelectedWidget && isEditMode && (
        <WidgetConfigPanel
          widget={activeSelectedWidget}
          onUpdate={(updates) => handleWidgetUpdate(activeSelectedWidget.id, updates)}
          onClose={() => setSelectedWidget(null)}
        />
      )}
    </div>
  );
};

export default Dashboard;
