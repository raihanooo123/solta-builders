import type { CSSProperties } from 'react';

/**
 * How an X-ray Reveal photo sits in the shared 4:3 frame: fitted to cover
 * it, then shifted (x, y: percent of the frame), zoomed and rotated about its
 * centre. Same maths as App\Support\Portfolio\RevealFrame and the admin
 * editor; keep them in step.
 */
export type RevealFrame = {
    x: number;
    y: number;
    scale: number;
    rotate: number;
};

export const FRAME_ASPECT = 4 / 3;

/** The photo's box as a percentage of the frame, before zoom. */
export function baseBox(imageAspect: number): {
    width: number;
    height: number;
} {
    return imageAspect >= FRAME_ASPECT
        ? { width: ((3 * imageAspect) / 4) * 100, height: 100 }
        : { width: 100, height: (4 / imageAspect / 3) * 100 };
}

export function framedImageStyle(
    frame: RevealFrame,
    imageAspect: number,
): CSSProperties {
    const box = baseBox(imageAspect);

    return {
        position: 'absolute',
        left: `calc(50% + ${frame.x}%)`,
        top: `calc(50% + ${frame.y}%)`,
        width: `${box.width}%`,
        height: `${box.height}%`,
        maxWidth: 'none',
        transform: `translate(-50%, -50%) rotate(${frame.rotate}deg) scale(${frame.scale})`,
    };
}

/** How much wider than the frame the photo is drawn: for the `sizes` hint. */
export function drawnWidthFactor(
    frame: RevealFrame,
    imageAspect: number,
): number {
    return Math.max(1, (baseBox(imageAspect).width / 100) * frame.scale);
}
