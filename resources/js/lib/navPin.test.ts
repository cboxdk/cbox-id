import { describe, expect, it } from 'vitest';
import { navPinChoice, railPinned } from './navPin';

describe('the rail: labels or icons', () => {
    it('reads the choice out of the cookies, and no choice when there is none', () => {
        expect(navPinChoice('cbox-theme=dark; cbox-nav-pinned=0')).toBe(false);
        expect(navPinChoice('cbox-nav-pinned=1; cbox-theme=dark')).toBe(true);
        expect(navPinChoice('cbox-theme=dark')).toBeNull();
        // Another cookie whose name only ends the same is not this one.
        expect(navPinChoice('legacy-cbox-nav-pinned=0')).toBeNull();
    });

    it('starts as icons where there is no room, and pinned where there is', () => {
        expect(railPinned(null, false)).toBe(false);
        expect(railPinned(null, true)).toBe(true);
    });

    it('keeps what the person chose on any width', () => {
        expect(railPinned(true, false)).toBe(true);
        expect(railPinned(false, true)).toBe(false);
    });
});
