import { useEffect, useState } from 'react';
import { cn } from '@/lib/utils';
import { ContactIcons } from './contact-icons';

/** Past this, the (non-sticky) tablet header has scrolled away. */
const HEADER_HEIGHT = 64;

/**
 * Call and WhatsApp at the bottom right on tablets (768–1023px), once the
 * header with the same buttons has scrolled out of view. Phones have the
 * action bar; from 1024px the header is sticky, so its buttons stay in view.
 * It sits under the header, dialogs, menus and the cookie banner (z-30).
 */
export function FloatingContact() {
    const [shown, setShown] = useState(false);

    useEffect(() => {
        const update = () => setShown(window.scrollY > HEADER_HEIGHT);
        update();
        window.addEventListener('scroll', update, { passive: true });

        return () => window.removeEventListener('scroll', update);
    }, []);

    return (
        <div
            data-testid="floating-contact"
            // Hidden buttons must not be reachable by keyboard either.
            inert={!shown}
            className={cn(
                'fixed right-6 bottom-6 z-30 hidden transition duration-300 ease-out motion-reduce:transition-none md:block lg:hidden print:hidden',
                shown
                    ? 'translate-y-0 opacity-100'
                    : 'pointer-events-none translate-y-4 opacity-0',
            )}
        >
            <ContactIcons size="floating" className="flex-col-reverse" />
        </div>
    );
}
