import type { ToothStatus } from './types';

export function getErrorMessage(err: unknown, fallback: string): string {
    if (err instanceof Error && err.message) {
        return err.message;
    }
    return fallback;
}

export function toothStatusLabel(status: ToothStatus, isAr: boolean): string {
    if (isAr) {
        return status === 'planned' ? 'مخطط' : status === 'in_progress' ? 'قيد التنفيذ' : 'مكتمل';
    }
    return status === 'planned' ? 'Planned' : status === 'in_progress' ? 'In Progress' : 'Completed';
}

export const toothStatusBadgeStyle: Record<ToothStatus, string> = {
    planned: 'bg-amber-100 text-amber-800 border-amber-200',
    in_progress: 'bg-primary-100 text-primary-800 border-primary-200',
    completed: 'bg-emerald-100 text-emerald-800 border-emerald-200',
};
