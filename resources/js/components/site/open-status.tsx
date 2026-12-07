import { Link, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { useTranslations } from '@/lib/i18n';
import { formatTime, openStatus } from '@/lib/open-status';
import type { OpenStatus as Status } from '@/lib/open-status';
import { cn } from '@/lib/utils';

/**
 * "Open now until 5pm" / "Closed now, opens tomorrow at 8am", in UK time.
 * Worked out after the page loads (never in server rendering, which may be
 * cached), refreshed every minute. When closed, it can offer a callback.
 */
export function OpenStatus({
    withCallback = false,
    className,
}: {
    withCallback?: boolean;
    className?: string;
}) {
    const { company } = usePage().props;
    const t = useTranslations();
    const [status, setStatus] = useState<Status | null>(null);
    const schedule = company.schedule;

    useEffect(() => {
        if (!schedule) {
            return;
        }

        const update = () => setStatus(openStatus(schedule));
        update();
        const timer = window.setInterval(update, 60_000);

        return () => window.clearInterval(timer);
    }, [schedule]);

    if (!status) {
        return null;
    }

    let detail = '';

    if (status.open) {
        detail = t('site.hours.open_until', {
            time: formatTime(status.closes),
        });
    } else if (status.next) {
        const time = formatTime(status.next.opens);
        detail =
            status.next.inDays === 0
                ? t('site.hours.opens_today', { time })
                : status.next.inDays === 1
                  ? t('site.hours.opens_tomorrow', { time })
                  : t('site.hours.opens_on', {
                        day: t(`site.days.${status.next.weekday}`),
                        time,
                    });
    }

    const heading = status.open
        ? t('site.hours.open_now')
        : status.closedToday
          ? t('site.hours.closed_today')
          : t('site.hours.closed_now');

    return (
        <p
            data-testid="open-status"
            data-open={status.open ? 'true' : 'false'}
            className={cn(
                'flex flex-wrap items-center gap-x-2 gap-y-1',
                className,
            )}
        >
            <span className="inline-flex items-center gap-2">
                <span
                    aria-hidden
                    className={cn(
                        'size-2.5 rounded-full',
                        status.open ? 'bg-emerald-500' : 'bg-charcoal-300',
                    )}
                />
                <span className="font-semibold">{heading}</span>
                {detail && <span>{detail}</span>}
            </span>
            {!status.open && withCallback && company.callbackHref && (
                <Link
                    href={company.callbackHref}
                    className="text-link underline underline-offset-4"
                >
                    {t('site.hours.request_callback')}
                </Link>
            )}
        </p>
    );
}
