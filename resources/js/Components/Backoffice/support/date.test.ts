import { describe, expect, it } from 'vitest';

import {
    formatBackofficeDate,
    formatBackofficeDateTime,
    formatBackofficeDistance,
    toDateValue,
} from '@/Components/Backoffice/support/date';

describe('date helpers', () => {
    it('normalizes supported date inputs', () => {
        expect(toDateValue('2026-03-21T12:00:00+02:00')).toBeInstanceOf(Date);
        expect(toDateValue(new Date('2026-03-21T12:00:00+02:00'))).toBeInstanceOf(Date);
        expect(toDateValue('not-a-date')).toBeNull();
        expect(toDateValue(null)).toBeNull();
    });

    it('formats dates and datetimes for the back office', () => {
        expect(formatBackofficeDate('2026-03-21T12:00:00+02:00')).toBe('21/03/2026');
        expect(formatBackofficeDateTime('2026-03-21T12:00:00+02:00')).toBe('21/03/2026 12:00');
        expect(formatBackofficeDate(undefined)).toBe('');
    });

    it('formats relative distance strings', () => {
        expect(formatBackofficeDistance(new Date(Date.now() - 60_000))).toContain('minute');
        expect(formatBackofficeDistance(undefined)).toBe('');
    });
});
