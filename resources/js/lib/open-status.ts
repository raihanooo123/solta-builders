import type { OpeningScheduleData } from '@/generated/types';

/**
 * The live open/closed status, worked out in the browser in UK time (pages
 * are cached, so the server cannot say "open now"). Holiday closures from
 * Company settings count as closed days.
 */
export type OpenStatus =
    | { open: true; closes: string }
    | {
          open: false;
          closedToday: boolean;
          /** The next opening within a week; null when there is none. */
          next: { inDays: number; weekday: string; opens: string } | null;
      };

const WEEKDAYS = [
    'sunday',
    'monday',
    'tuesday',
    'wednesday',
    'thursday',
    'friday',
    'saturday',
];

/** The date and time in London as plain numbers. */
function londonNow(now: Date): {
    y: number;
    m: number;
    d: number;
    minutes: number;
} {
    const parts = Object.fromEntries(
        new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Europe/London',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            hourCycle: 'h23',
        })
            .formatToParts(now)
            .map((part) => [part.type, part.value]),
    );

    return {
        y: Number(parts.year),
        m: Number(parts.month),
        d: Number(parts.day),
        minutes: Number(parts.hour) * 60 + Number(parts.minute),
    };
}

function toMinutes(time: string): number {
    const [hours, minutes] = time.split(':').map(Number);

    return (hours ?? 0) * 60 + (minutes ?? 0);
}

export function openStatus(
    schedule: OpeningScheduleData,
    now: Date = new Date(),
): OpenStatus {
    const today = londonNow(now);
    let closedToday = false;

    for (let inDays = 0; inDays <= 7; inDays++) {
        // Calendar arithmetic in UTC: no daylight-saving surprises.
        const date = new Date(Date.UTC(today.y, today.m - 1, today.d + inDays));
        const iso = date.toISOString().slice(0, 10);
        const weekday = WEEKDAYS[date.getUTCDay()];
        const periods = schedule.closures.includes(iso)
            ? []
            : [...(schedule.days[weekday] ?? [])].sort(
                  (a, b) => toMinutes(a.opens) - toMinutes(b.opens),
              );

        if (inDays === 0) {
            closedToday = periods.length === 0;
            const current = periods.find(
                (period) =>
                    toMinutes(period.opens) <= today.minutes &&
                    today.minutes < toMinutes(period.closes),
            );

            if (current) {
                return { open: true, closes: current.closes.slice(0, 5) };
            }

            const later = periods.find(
                (period) => toMinutes(period.opens) > today.minutes,
            );

            if (later) {
                return {
                    open: false,
                    closedToday,
                    next: { inDays, weekday, opens: later.opens.slice(0, 5) },
                };
            }

            continue;
        }

        if (periods.length > 0) {
            return {
                open: false,
                closedToday,
                next: { inDays, weekday, opens: periods[0].opens.slice(0, 5) },
            };
        }
    }

    return { open: false, closedToday, next: null };
}

/** "09:00" → "9am", "17:30" → "5:30pm". */
export function formatTime(time: string): string {
    const minutes = toMinutes(time);
    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;
    const suffix = hours >= 12 ? 'pm' : 'am';
    const twelve = hours % 12 === 0 ? 12 : hours % 12;

    if (hours === 12 && rest === 0) {
        return '12pm';
    }

    return `${twelve}${rest === 0 ? '' : `:${String(rest).padStart(2, '0')}`}${suffix}`;
}
