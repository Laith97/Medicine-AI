import type { ToothStatus } from './types';

export function getErrorMessage(err: unknown, fallback: string): string {
    if (err instanceof Error && err.message) {
        return err.message;
    }
    return fallback;
}

export function isWebGL2Available(): boolean {
    if (typeof document === 'undefined' || typeof window === 'undefined' || !window.WebGL2RenderingContext) {
        return false;
    }
    try {
        const canvas = document.createElement('canvas');
        const gl = canvas.getContext('webgl2');
        if (!gl) return false;
        const loseContext = gl.getExtension('WEBGL_lose_context');
        if (loseContext) loseContext.loseContext();
        return true;
    } catch {
        return false;
    }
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
