import { usePage } from '@inertiajs/vue3';

/**
 * Magyar dátum- és számformázás. Az időpontok a szerver által megadott
 * megjelenítési időzónában (Europe/Budapest) jelennek meg.
 */
const LOCALE = 'hu-HU';

function timezone(): string {
    try {
        return (usePage().props.timezone as string) || 'Europe/Budapest';
    } catch {
        return 'Europe/Budapest';
    }
}

/** 'YYYY-MM-DD' dátum (időzóna nélkül) formázása: 2026. dec. 6. */
export function formatDate(value: string | null | undefined): string {
    if (!value) {
        return '';
    }

    const [year, month, day] = value.slice(0, 10).split('-').map(Number);

    return new Intl.DateTimeFormat(LOCALE, {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        timeZone: 'UTC',
    }).format(new Date(Date.UTC(year, month - 1, day)));
}

/** ISO időpont formázása: 2026. dec. 6. 14:05 */
export function formatDateTime(value: string | null | undefined): string {
    if (!value) {
        return '';
    }

    return new Intl.DateTimeFormat(LOCALE, {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        timeZone: timezone(),
    }).format(new Date(value));
}

/** Relatív idő: „3 órája”, „2 nap múlva”. */
export function formatRelative(value: string | null | undefined): string {
    if (!value) {
        return '';
    }

    const diffSeconds = (new Date(value).getTime() - Date.now()) / 1000;
    const units: [Intl.RelativeTimeFormatUnit, number][] = [
        ['year', 31536000],
        ['month', 2592000],
        ['week', 604800],
        ['day', 86400],
        ['hour', 3600],
        ['minute', 60],
    ];
    const formatter = new Intl.RelativeTimeFormat(LOCALE, { numeric: 'auto' });

    for (const [unit, seconds] of units) {
        if (Math.abs(diffSeconds) >= seconds) {
            return formatter.format(Math.round(diffSeconds / seconds), unit);
        }
    }

    return formatter.format(Math.round(diffSeconds), 'second');
}

/** A mai nap 'YYYY-MM-DD' alakban, a megjelenitesi idozonaban. */
export function todayIso(): string {
    return new Intl.DateTimeFormat('en-CA', { timeZone: timezone() }).format(
        new Date(),
    );
}

/** Hány nap van hátra a határidőig (negatív = lejárt). */
export function daysUntil(value: string | null | undefined): number | null {
    if (!value) {
        return null;
    }

    const [y1, m1, d1] = todayIso().split('-').map(Number);
    const [y2, m2, d2] = value.slice(0, 10).split('-').map(Number);

    return Math.round(
        (Date.UTC(y2, m2 - 1, d2) - Date.UTC(y1, m1 - 1, d1)) / 86400000,
    );
}

export function formatBytes(bytes: number): string {
    const units = ['B', 'KB', 'MB', 'GB'];
    let value = bytes;
    let unit = 0;

    while (value >= 1024 && unit < units.length - 1) {
        value /= 1024;
        unit++;
    }

    return `${new Intl.NumberFormat(LOCALE, { maximumFractionDigits: 1 }).format(value)} ${units[unit]}`;
}

export function formatNumber(value: number): string {
    return new Intl.NumberFormat(LOCALE).format(value);
}
