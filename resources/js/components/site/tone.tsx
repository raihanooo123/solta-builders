import { createContext, useContext } from 'react';

export type Tone = 'paper' | 'sunken' | 'white' | 'emerald' | 'charcoal';

const ToneContext = createContext<Tone>('paper');

export const ToneProvider = ToneContext.Provider;

/** The tone of the nearest Section (defaults to paper). */
export function useTone(): Tone {
    return useContext(ToneContext);
}

export function isDarkTone(tone: Tone): boolean {
    return tone === 'emerald' || tone === 'charcoal';
}

export function toneClass(tone: Tone): string {
    return `tone-${tone}`;
}
