const rupiahFormat = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

/** 150000 → "Rp 150.000" */
export function rupiah(value: number): string {
    return rupiahFormat.format(value).replace(/ /g, ' ');
}

/** ISO datetime → "22 Des 2026, 14.20" */
export function dateTime(iso: string): string {
    return new Date(iso).toLocaleString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}
