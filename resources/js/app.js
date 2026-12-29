import './bootstrap';
// Use the UNIFIED notification system (single source of truth)
import './unified-notifications';

// DISABLED: All other notification systems to prevent duplicates
// import './fixed-notifications';
// import './notifications-unified';
// import './working-notifications';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Global error handling for production debugging
window.addEventListener('error', (e) => {
    console.error('Global JavaScript error:', e.error);
});

window.addEventListener('unhandledrejection', (e) => {
    console.error('Unhandled promise rejection:', e.reason);
});

Alpine.start();

// Lazy-mount Clinical Monitoring React App only when mount roots exist,
// so React/Chart.js/Lucide are code-split and not loaded on every page.
const mountClinicalMonitoring = () => {
    const hasMountPoint =
        document.getElementById('clinical-dashboard-root') ||
        document.getElementById('alert-management-root') ||
        document.getElementById('clinical-config-root');

    if (!hasMountPoint) {
        return;
    }

    import('./components/ClinicalMonitoringApp')
        .then(({ default: ClinicalMonitoringApp }) => {
            ClinicalMonitoringApp();
        })
        .catch((error) => {
            console.error('Failed to load clinical monitoring app:', error);
        });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mountClinicalMonitoring);
} else {
    mountClinicalMonitoring();
}
