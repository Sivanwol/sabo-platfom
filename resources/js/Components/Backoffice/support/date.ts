import { format, formatDistanceToNowStrict, isValid, parseISO } from 'date-fns';

export type DateValue = Date | string | null | undefined;

export function toDateValue(value: DateValue): Date | null {
    if (!value) {
        return null;
    }

    const date = value instanceof Date ? value : parseISO(value);

    return isValid(date) ? date : null;
}

export function formatBackofficeDate(value: DateValue, pattern = 'dd/MM/yyyy'): string {
    const date = toDateValue(value);

    return date ? format(date, pattern) : '';
}

export function formatBackofficeDateTime(value: DateValue, pattern = 'dd/MM/yyyy HH:mm'): string {
    const date = toDateValue(value);

    return date ? format(date, pattern) : '';
}

export function formatBackofficeDistance(value: DateValue): string {
    const date = toDateValue(value);

    return date ? formatDistanceToNowStrict(date, { addSuffix: true }) : '';
}
