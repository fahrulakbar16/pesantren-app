/** Format tanggal "YYYY-MM-DD" ke bahasa Indonesia tanpa geser zona waktu. */
export function formatDate(
    value: string,
    options: Intl.DateTimeFormatOptions = {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    },
): string {
    const [y, m, d] = value.split('-').map(Number);

    return new Date(y, (m ?? 1) - 1, d ?? 1).toLocaleDateString(
        'id-ID',
        options,
    );
}

export const longDate: Intl.DateTimeFormatOptions = {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
};
