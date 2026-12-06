import { describe, expect, it } from 'vitest';
import { solve } from './solution.mjs';

describe('solve', () => {
    it('increments by one', () => {
        expect(solve(1)).toBe(2);
    });

    it('handles zero', () => {
        expect(solve(0)).toBe(1);
    });
});