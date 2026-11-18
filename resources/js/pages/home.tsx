import { Head } from '@inertiajs/react';
import { Logo } from '@/components/site/logo';
import { Section } from '@/components/site/section';

/**
 * Placeholder until the home page is built (build step 4).
 * Shows only the logo; no copy is hardcoded.
 */
export default function Home() {
    return (
        <>
            <Head>
                <meta name="robots" content="noindex" />
            </Head>
            <main className="grid min-h-svh place-items-center">
                <Section
                    spacing="none"
                    blueprint
                    className="grid min-h-svh w-full place-items-center"
                >
                    <h1>
                        <Logo variant="stacked" height={200} />
                    </h1>
                </Section>
            </main>
        </>
    );
}
