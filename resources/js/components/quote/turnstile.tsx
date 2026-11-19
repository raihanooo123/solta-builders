import { useEffect, useRef, useState } from 'react';
import { useTranslations } from '@/lib/i18n';

type TurnstileApi = {
    render: (element: HTMLElement, options: Record<string, unknown>) => string;
    reset: (widgetId?: string) => void;
    remove: (widgetId: string) => void;
};

declare global {
    interface Window {
        turnstile?: TurnstileApi;
    }
}

let scriptPromise: Promise<void> | null = null;

/** Loads Cloudflare's script once, only on pages that show the widget. */
function loadTurnstile(): Promise<void> {
    scriptPromise ??= new Promise<void>((resolve, reject) => {
        const script = document.createElement('script');
        script.src =
            'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
        script.async = true;
        script.onload = () => resolve();
        script.onerror = () => {
            scriptPromise = null;
            reject(new Error('Turnstile failed to load'));
        };
        document.head.appendChild(script);
    });

    return scriptPromise;
}

/**
 * Cloudflare Turnstile spam check. `onToken` receives the token (or '' when it
 * expires or fails). Change `resetKey` to get a fresh token after a failed
 * submission (tokens are single-use).
 */
export function Turnstile({
    siteKey,
    onToken,
    resetKey,
}: {
    siteKey: string;
    onToken: (token: string) => void;
    resetKey?: number;
}) {
    const t = useTranslations();
    const container = useRef<HTMLDivElement>(null);
    const widgetId = useRef<string | null>(null);
    const callback = useRef(onToken);
    const [failed, setFailed] = useState(false);

    useEffect(() => {
        callback.current = onToken;
    }, [onToken]);

    useEffect(() => {
        let cancelled = false;

        loadTurnstile()
            .then(() => {
                if (cancelled || !container.current || !window.turnstile) {
                    return;
                }

                widgetId.current = window.turnstile.render(container.current, {
                    sitekey: siteKey,
                    language: 'en',
                    theme: 'light',
                    callback: (token: string) => callback.current(token),
                    'expired-callback': () => callback.current(''),
                    'error-callback': () => callback.current(''),
                });
            })
            .catch(() => setFailed(true));

        return () => {
            cancelled = true;

            if (widgetId.current && window.turnstile) {
                window.turnstile.remove(widgetId.current);
                widgetId.current = null;
            }
        };
    }, [siteKey]);

    useEffect(() => {
        if (resetKey && widgetId.current && window.turnstile) {
            window.turnstile.reset(widgetId.current);
        }
    }, [resetKey]);

    return (
        <div>
            <div ref={container} />
            {failed && (
                <p role="alert" className="text-sm text-danger">
                    {t('site.validation.turnstile')}
                </p>
            )}
        </div>
    );
}
