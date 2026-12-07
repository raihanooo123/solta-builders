import { usePage } from '@inertiajs/react';
import { useEffect, useSyncExternalStore } from 'react';

/**
 * What the visitor is looking at, for the pre-filled WhatsApp message: the
 * service of the current page and a postcode typed on it. Pages register
 * these with useEnquiryContext and they are cleared when the page unmounts,
 * so a postcode is only used on the page where it was typed. Nothing is
 * stored.
 */
type EnquiryContext = { service: string | null; postcode: string | null };

const EMPTY: EnquiryContext = { service: null, postcode: null };

let state: EnquiryContext = EMPTY;
const listeners = new Set<() => void>();

function set(changes: Partial<EnquiryContext>): void {
    const next = { ...state, ...changes };

    if (next.service === state.service && next.postcode === state.postcode) {
        return;
    }

    state = next;
    listeners.forEach((listener) => listener());
}

function subscribe(listener: () => void): () => void {
    listeners.add(listener);

    return () => listeners.delete(listener);
}

/** Register the page's service (name) and/or a valid postcode typed on it. */
export function useEnquiryContext(context: Partial<EnquiryContext>): void {
    const hasService = 'service' in context;
    const hasPostcode = 'postcode' in context;
    const { service, postcode } = context;

    useEffect(() => {
        if (hasService) {
            set({ service: service ?? null });
        }

        if (hasPostcode) {
            set({ postcode: postcode ?? null });
        }
    }, [hasService, hasPostcode, service, postcode]);

    useEffect(
        () => () => {
            set({
                ...(hasService ? { service: null } : {}),
                ...(hasPostcode ? { postcode: null } : {}),
            });
        },
        [hasService, hasPostcode],
    );
}

/** The WhatsApp message for a context, from the templates in Site settings. */
export function whatsAppMessage(
    templates: { general: string; service: string; postcode: string },
    context: EnquiryContext,
): string {
    const opening = context.service
        ? templates.service.replaceAll(':service', context.service)
        : templates.general;
    const postcode = context.postcode
        ? templates.postcode.replaceAll(':postcode', context.postcode)
        : '';

    return [opening, postcode].filter((part) => part.trim() !== '').join(' ');
}

/**
 * The company's WhatsApp link with the message typed in (the visitor can
 * change it before sending), or null when no WhatsApp number is set.
 */
export function useWhatsAppHref(): string | null {
    const { company } = usePage().props;
    const context = useSyncExternalStore(
        subscribe,
        () => state,
        () => EMPTY,
    );

    if (!company.whatsapp) {
        return null;
    }

    if (!company.whatsappMessages) {
        return company.whatsapp.href;
    }

    const message = whatsAppMessage(company.whatsappMessages, context);

    return message === ''
        ? company.whatsapp.href
        : `${company.whatsapp.href}?text=${encodeURIComponent(message)}`;
}
