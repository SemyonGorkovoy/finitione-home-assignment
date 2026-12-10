const formatter = new Intl.DateTimeFormat('en-US', {
    dateStyle: 'medium',
    timeStyle: 'short',
});

/** An ISO 8601 timestamp from the API as "Dec 10, 2026, 3:04 PM". */
export function formatDateTime(iso: string): string {
    return formatter.format(new Date(iso));
}
