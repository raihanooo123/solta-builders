import { Section } from '@/components/site/section';
import { SectionHeader } from '@/components/site/section-header';
import { TapToPlayVideo } from '@/components/video/tap-to-play-video';
import type { VideoSectionData } from '@/generated/types';

/** A service's video; the server leaves it out when there is none. */
export function VideoSection({ section }: { section: VideoSectionData }) {
    return (
        <Section tone="white" aria-labelledby="video-heading">
            <div className="grid gap-8 lg:grid-cols-12">
                <SectionHeader
                    id="video-heading"
                    eyebrow={section.eyebrow}
                    title={section.heading}
                    intro={section.intro}
                    className="lg:col-span-4"
                />
                <div className="lg:col-span-8">
                    <TapToPlayVideo video={section.video} />
                </div>
            </div>
        </Section>
    );
}
