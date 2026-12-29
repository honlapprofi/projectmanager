import type { CalendarEvent } from '@/types';

/**
 * Havi naptarracs szamitasa. A datumok 'EEEE-HH-NN' szovegek, a szamolas
 * UTC-ben megy, igy az oraatallitas nem csusztat el napot.
 */
const DAY = 86400000;

export type CalendarSegment = {
    event: CalendarEvent;
    /** Hetfo = 0, vasarnap = 6. */
    column: number;
    span: number;
    lane: number;
    /** A csik ebben a hetben kezdodik, illetve er veget. */
    starts: boolean;
    ends: boolean;
};

export type CalendarWeek = {
    days: { iso: string; day: number; inMonth: boolean }[];
    segments: CalendarSegment[];
};

function toTime(iso: string): number {
    const [y, m, d] = iso.split('-').map(Number);

    return Date.UTC(y, m - 1, d);
}

function toIso(time: number): string {
    return new Date(time).toISOString().slice(0, 10);
}

export function shiftMonth(month: string, delta: number): string {
    const [y, m] = month.split('-').map(Number);

    return toIso(Date.UTC(y, m - 1 + delta, 1)).slice(0, 7);
}

export function monthBounds(month: string): { first: string; last: string } {
    const [y, m] = month.split('-').map(Number);

    return { first: `${month}-01`, last: toIso(Date.UTC(y, m, 0)) };
}

export function isMultiDay(event: CalendarEvent): boolean {
    return event.end > event.start;
}

/** Elorebb a korabban kezdodo, azonos napon a hosszabb. */
function compare(a: CalendarEvent, b: CalendarEvent): number {
    return (
        a.start.localeCompare(b.start) ||
        b.end.localeCompare(a.end) ||
        a.key.localeCompare(b.key)
    );
}

function weekSegments(
    events: CalendarEvent[],
    from: string,
    to: string,
): CalendarSegment[] {
    // Soronkent az utolso foglalt oszlop: egy sorba csak egymas utani csik fer.
    const lanes: number[] = [];

    return events
        .filter((e) => e.start <= to && e.end >= from)
        .map((event) => {
            const start = event.start < from ? from : event.start;
            const end = event.end > to ? to : event.end;
            const column = (toTime(start) - toTime(from)) / DAY;
            const last = (toTime(end) - toTime(from)) / DAY;
            const free = lanes.findIndex((used) => used < column);
            const lane = free === -1 ? lanes.length : free;
            lanes[lane] = last;

            return {
                event,
                column,
                span: last - column + 1,
                lane,
                starts: event.start >= from,
                ends: event.end <= to,
            };
        });
}

export function buildWeeks(
    month: string,
    events: CalendarEvent[],
): CalendarWeek[] {
    const { first, last } = monthBounds(month);
    const sorted = [...events].sort(compare);
    const weekday = (new Date(toTime(first)).getUTCDay() + 6) % 7;
    const weeks: CalendarWeek[] = [];

    for (
        let monday = toTime(first) - weekday * DAY;
        monday <= toTime(last);
        monday += 7 * DAY
    ) {
        const days = Array.from({ length: 7 }, (_, i) => {
            const iso = toIso(monday + i * DAY);

            return {
                iso,
                day: Number(iso.slice(8)),
                inMonth: iso.startsWith(month),
            };
        });

        weeks.push({
            days,
            segments: weekSegments(sorted, days[0].iso, days[6].iso),
        });
    }

    return weeks;
}

/** A honapba eso bejegyzesek idorendben (mobil lista). */
export function eventsInMonth(
    month: string,
    events: CalendarEvent[],
): CalendarEvent[] {
    const { first, last } = monthBounds(month);

    return events
        .filter((e) => e.start <= last && e.end >= first)
        .sort(compare);
}
