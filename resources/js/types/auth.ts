export type UserRole = 'admin' | 'petugas' | 'penyewa';

export type KycStatus =
    | 'belum_lengkap'
    | 'menunggu_verifikasi'
    | 'terverifikasi'
    | 'ditolak';

export type User = {
    id: number;
    name: string;
    email: string;
    nik_identitas: string | null;
    role: UserRole;
    no_hp: string | null;
    no_whatsapp?: string | null;
    alamat: string | null;
    kyc_status?: KycStatus;
    kyc_catatan?: string | null;
    has_kyc_foto?: boolean;
    is_active: boolean;
    is_blacklisted?: boolean;
    blacklist_alasan?: string | null;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type NotificationItem = {
    id: string;
    title: string;
    message: string;
    category: string;
    url: string | null;
    read_at: string | null;
    created_at: string | null;
};

export type NotificationsSummary = {
    unread_count: number;
    items: NotificationItem[];
};

export type Auth = {
    user: User;
};

export type ReceiptFlash = {
    id_penyewaan: number;
    kode_transaksi: string;
    type: 'serah_terima' | 'pengembalian';
};

export type AppSettings = {
    nama_toko: string;
    tagline_toko: string;
    logo_url: string | null;
    alamat_gudang: string;
    no_whatsapp: string;
    jam_operasional: string;
    nama_bank: string;
    nomor_rekening: string;
    atas_nama_rekening: string;
    qris_url: string | null;
    max_active_rentals: number;
    require_kyc_for_rental?: boolean;
    footer_struk: string;
};

export type FlashMessages = {
    success?: string | null;
    error?: string | null;
    receipt_penyewaan?: ReceiptFlash | null;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
