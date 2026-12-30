import React from 'react';
import { createRoot } from 'react-dom/client';
import DentalLandingPage from './DentalLandingPage';

const rootEl = document.getElementById('dental-landing-root');

if (rootEl) {
    const dataset = rootEl.dataset;
    const monthlyPrice = Number.parseFloat(dataset.monthlyPrice ?? '');
    createRoot(rootEl).render(
        <React.StrictMode>
            <DentalLandingPage
                trialUrl={dataset.trialUrl || '/register?role=doctor'}
                loginUrl={dataset.loginUrl || '/login'}
                whatsappUrl={dataset.whatsappUrl || '/contact'}
                contactUrl={dataset.contactUrl || '/contact'}
                monthlyPrice={Number.isFinite(monthlyPrice) && monthlyPrice > 0 ? monthlyPrice : 30}
                currency={dataset.currency || '$'}
                logoUrl={dataset.logoUrl || '/images/medcura-ai-logo-transparent.png'}
            />
        </React.StrictMode>
    );
}
