export type UserRole = 'admin' | 'petugas' | 'penyewa';

export type User = {
    id: number;
    name: string;
    email: string;
    nik_identitas: string | null;
    role: UserRole;
    no_hp: string | null;
    alamat: string | null;
    is_active: boolean;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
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
