import { Head, usePage } from '@inertiajs/react';
import { Eyebrow } from '@/components/site/eyebrow';
import { Heading } from '@/components/site/heading';
import { Section } from '@/components/site/section';

/**
 * Placeholder until the home page is built (build step 4). Text comes from
 * company settings; nothing is hardcoded.
 */
export default function Home() {
    const { company } = usePage().props;

    return (
        <>
            <Head>
                <meta name="robots" content="noindex" />
            </Head>
            <Section tone="paper" blueprint aria-labelledby="home-title">
                <div className="flex flex-col gap-4 py-12">
                    <Eyebrow>{company.serviceAreaLabel}</Eyebrow>
                    <Heading as="h1" id="home-title" size="display">
                        {company.tradingName}
                    </Heading>
                </div>
            </Section>
        </>
    );
}
