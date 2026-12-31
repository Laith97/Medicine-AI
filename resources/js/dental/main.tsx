import React, { Suspense } from 'react';
import { createRoot } from 'react-dom/client';
import { FdiDentalChart } from './components/FdiDentalChart';
import { BeforeAfterSlider } from './components/BeforeAfterSlider';
import type { ChartState, DentalScan3D } from './types';

const DentalScanViewer3D = React.lazy(() => import('./components/DentalScanViewer3D'));

function isRecord(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function isChartState(value: unknown): value is ChartState {
    return (
        isRecord(value) &&
        isRecord(value.patient) &&
        isRecord(value.chart) &&
        isRecord(value.plan) &&
        isRecord(value.endpoints) &&
        Array.isArray(value.procedures) &&
        Array.isArray(value.records)
    );
}

function parseProps(el: HTMLElement): Record<string, unknown> {
    const payloadEl = el.dataset.propsId
        ? document.getElementById(el.dataset.propsId)
        : null;
    const raw = payloadEl?.textContent ?? el.dataset.props ?? '';
    if (!raw) {
        return {};
    }
    try {
        const parsed: unknown = JSON.parse(raw);
        return isRecord(parsed) ? parsed : {};
    } catch {
        return {};
    }
}

function mountDentalIslands(): void {
    document.querySelectorAll<HTMLElement>('[data-dental-component]').forEach((el) => {
        if (el.dataset.dentalMounted === 'true') {
            return;
        }

        const component = el.dataset.dentalComponent;
        const props = parseProps(el);

        const root = createRoot(el);
        if (component === 'fdi-chart' && isChartState(props.initialState)) {
            root.render(
                <React.StrictMode>
                    <FdiDentalChart initialState={props.initialState} />
                </React.StrictMode>
            );
            el.dataset.dentalMounted = 'true';
        } else if (
            component === 'before-after-slider' &&
            typeof props.beforeUrl === 'string' &&
            typeof props.afterUrl === 'string'
        ) {
            root.render(
                <React.StrictMode>
                    <BeforeAfterSlider
                        beforeUrl={props.beforeUrl}
                        afterUrl={props.afterUrl}
                        beforeLabel={typeof props.beforeLabel === 'string' ? props.beforeLabel : undefined}
                        afterLabel={typeof props.afterLabel === 'string' ? props.afterLabel : undefined}
                        title={typeof props.title === 'string' ? props.title : undefined}
                        ariaLabel={typeof props.ariaLabel === 'string' ? props.ariaLabel : undefined}
                    />
                </React.StrictMode>
            );
            el.dataset.dentalMounted = 'true';
        } else if (component === 'scan-viewer-3d') {
            const scans = Array.isArray(props.scans) ? (props.scans as DentalScan3D[]) : [];
            root.render(
                <React.StrictMode>
                    <Suspense
                        fallback={
                            <div className="h-[320px] rounded-2xl bg-slate-900 text-slate-300 flex items-center justify-center text-xs font-semibold">
                                Loading 3D Scan Viewer...
                            </div>
                        }
                    >
                        <DentalScanViewer3D
                            scans={scans}
                            isAr={Boolean(props.isAr)}
                        />
                    </Suspense>
                </React.StrictMode>
            );
            el.dataset.dentalMounted = 'true';
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mountDentalIslands);
} else {
    mountDentalIslands();
}
document.addEventListener('livewire:navigated', mountDentalIslands);
