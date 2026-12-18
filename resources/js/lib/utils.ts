import { clsx, type ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

export function formatMoney(cents: number, options: { compact?: boolean } = {}): string {
    const value = cents / 100;

    if (options.compact && Math.abs(value) >= 10000) {
        return `€${(value / 1000).toFixed(1)}k`;
    }

    return new Intl.NumberFormat('en-IE', {
        style: 'currency',
        currency: 'EUR',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    })
        .format(value)
        .replace('€', '€');
}

export function formatAmountInput(cents: number): string {
    return (cents / 100).toFixed(2);
}

export function formatDate(date: string, style: 'long' | 'medium' | 'short' = 'medium'): string {
    const parsed = parseDate(date);
    if (!parsed) return date;

    if (style === 'long') {
        return parsed.toLocaleDateString('zh-CN', {
            year: 'numeric',
            month: 'long',
            day: 'numeric',
            weekday: 'long',
        });
    }
    if (style === 'short') {
        return parsed.toLocaleDateString('zh-CN', { month: 'numeric', day: 'numeric' });
    }

    return parsed.toLocaleDateString('zh-CN', { year: 'numeric', month: 'long', day: 'numeric' });
}

export function parseDate(date: string): Date | null {
    if (!date) return null;
    const [year, month, day] = date.slice(0, 10).split('-').map(Number);
    if (!year || !month || !day) return null;
    return new Date(year, month - 1, day);
}

export function todayIso(): string {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

export function monthRange(offset = 0): { from: string; to: string; label: string } {
    const now = new Date();
    const start = new Date(now.getFullYear(), now.getMonth() + offset, 1);
    const end = new Date(now.getFullYear(), now.getMonth() + offset + 1, 0);
    return {
        from: toIsoDate(start),
        to: toIsoDate(end),
        label: start.toLocaleDateString('zh-CN', { year: 'numeric', month: 'long' }),
    };
}

export function toIsoDate(date: Date): string {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

export function remainingDaysInMonth(date = new Date()): number {
    return new Date(date.getFullYear(), date.getMonth() + 1, 0).getDate() - date.getDate() + 1;
}

export function isoWeekday(date: string): string {
    const parsed = parseDate(date);
    if (!parsed) return '';
    return parsed.toLocaleDateString('zh-CN', { weekday: 'short' });
}

export function percent(value: number, total: number): number {
    if (!total) return 0;
    return Math.round((value / total) * 1000) / 10;
}

export function clamp(value: number, min: number, max: number): number {
    return Math.min(max, Math.max(min, value));
}

export function escapeHtml(value: string): string {
    return value
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
