const rupiahFormatter = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
});

const tanggalFormatter = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

const tanggalWaktuFormatter = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
});

export function formatRupiah(
    value: number | string | null | undefined,
): string {
    const numeric =
        typeof value === 'string'
            ? Number.parseFloat(value)
            : Number(value ?? 0);

    if (Number.isNaN(numeric)) {
        return rupiahFormatter.format(0);
    }

    return rupiahFormatter.format(numeric);
}

export function formatTanggal(
    value: string | Date | null | undefined,
    withTime = false,
): string {
    if (!value) {
        return '-';
    }

    const date = value instanceof Date ? value : new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '-';
    }

    return withTime
        ? tanggalWaktuFormatter.format(date)
        : tanggalFormatter.format(date);
}

export function formatRoleLabel(role?: string | null): string {
    switch (role) {
        case 'admin':
            return 'Admin / Owner';
        case 'petugas':
            return 'Petugas Operasional';
        case 'penyewa':
            return 'Penyewa';
        default:
            return 'Pengguna';
    }
}
