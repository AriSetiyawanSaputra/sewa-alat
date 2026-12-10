<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import {
    BadgeCheck,
    Ban,
    CheckCircle2,
    ExternalLink,
    Eye,
    Pencil,
    Plus,
    Power,
    Search,
    ShieldAlert,
    ShieldCheck,
    Trash2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import PaginationLinks, {
    type PaginationLink,
} from '@/components/PaginationLinks.vue';
import StatusBadge from '@/components/shared/StatusBadge.vue';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useInitials } from '@/composables/useInitials';
import { dashboard } from '@/routes';
import {
    blacklist as updateBlacklistRoute,
    destroy,
    index,
    store,
    toggleActive,
    update,
} from '@/routes/admin/users';
import { review as reviewKycRoute } from '@/routes/kyc';
import { kyc as privateKycRoute } from '@/routes/private-files';
import type { KycStatus, UserRole } from '@/types/auth';
import { formatRoleLabel, formatTanggal } from '@/utils/format';

type UserRow = {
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
    suspended_at?: string | null;
    created_at: string | null;
};

type PaginatedUsers = {
    data: UserRow[];
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
};

const props = defineProps<{
    users: PaginatedUsers;
    kycPendingCount?: number;
    blacklistedCount?: number;
    filters: {
        search: string;
        role: string;
        status: string;
        kyc_status?: string;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Manajemen Pengguna', href: index() },
        ],
    },
});

const page = usePage();
const currentUserId = computed(() => page.props.auth.user?.id);
const { getInitials } = useInitials();

const search = ref(props.filters.search);
const roleFilter = ref(props.filters.role);
const statusFilter = ref(props.filters.status);
const kycFilter = ref(props.filters.kyc_status ?? '');

function applyFilters(): void {
    router.get(
        index.url(),
        {
            search: search.value || undefined,
            role: roleFilter.value || undefined,
            status: statusFilter.value || undefined,
            kyc_status: kycFilter.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function resetFilters(): void {
    search.value = '';
    roleFilter.value = '';
    statusFilter.value = '';
    kycFilter.value = '';
    applyFilters();
}

// KYC Review Modal
const kycUser = ref<UserRow | null>(null);
const kycReviewForm = useForm({
    keputusan: 'terverifikasi' as 'terverifikasi' | 'ditolak',
    kyc_catatan: '',
});

function openKycModal(user: UserRow): void {
    kycUser.value = user;
    kycReviewForm.clearErrors();
    kycReviewForm.keputusan = 'terverifikasi';
    kycReviewForm.kyc_catatan = user.kyc_catatan ?? '';
}

function submitKycReview(keputusan: 'terverifikasi' | 'ditolak'): void {
    if (!kycUser.value) {
        return;
    }
    kycReviewForm.keputusan = keputusan;
    kycReviewForm.post(reviewKycRoute.url(kycUser.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            kycUser.value = null;
        },
    });
}

// Blacklist Modal
const blacklistTarget = ref<UserRow | null>(null);
const blacklistForm = useForm({
    is_blacklisted: true,
    blacklist_alasan: '',
});

function openBlacklistModal(user: UserRow): void {
    blacklistTarget.value = user;
    blacklistForm.clearErrors();
    blacklistForm.is_blacklisted = !user.is_blacklisted;
    blacklistForm.blacklist_alasan = user.blacklist_alasan ?? '';
}

function submitBlacklist(): void {
    if (!blacklistTarget.value) {
        return;
    }
    blacklistForm.patch(updateBlacklistRoute.url(blacklistTarget.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            blacklistTarget.value = null;
        },
    });
}

const detailUser = ref<UserRow | null>(null);
const isFormOpen = ref(false);
const editingUser = ref<UserRow | null>(null);

const form = useForm({
    name: '',
    email: '',
    nik_identitas: '',
    password: '',
    role: 'penyewa' as UserRole,
    no_hp: '',
    alamat: '',
    is_active: true,
});

function openCreateModal(): void {
    editingUser.value = null;
    form.reset();
    form.clearErrors();
    form.role = 'penyewa';
    form.is_active = true;
    isFormOpen.value = true;
}

function openEditModal(user: UserRow): void {
    editingUser.value = user;
    form.clearErrors();
    form.name = user.name;
    form.email = user.email;
    form.nik_identitas = user.nik_identitas ?? '';
    form.password = '';
    form.role = user.role;
    form.no_hp = user.no_hp ?? '';
    form.alamat = user.alamat ?? '';
    form.is_active = user.is_active;
    isFormOpen.value = true;
}

function submitForm(): void {
    if (editingUser.value) {
        form.put(update.url(editingUser.value.id), {
            preserveScroll: true,
            onSuccess: () => {
                isFormOpen.value = false;
            },
        });
        return;
    }

    form.post(store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            isFormOpen.value = false;
            form.reset();
        },
    });
}

function handleToggleActive(user: UserRow): void {
    router.patch(
        toggleActive.url(user.id),
        {},
        {
            preserveScroll: true,
        },
    );
}

const deletingUser = ref<UserRow | null>(null);
const isDeleting = ref(false);

function confirmDelete(user: UserRow): void {
    deletingUser.value = user;
}

function executeDelete(): void {
    if (!deletingUser.value) {
        return;
    }

    isDeleting.value = true;
    router.delete(destroy.url(deletingUser.value.id), {
        preserveScroll: true,
        onFinish: () => {
            isDeleting.value = false;
            deletingUser.value = null;
        },
    });
}

function roleBadgeClass(role: UserRole): string {
    switch (role) {
        case 'admin':
            return 'border-blue-200 bg-blue-50 text-blue-700';
        case 'petugas':
            return 'border-blue-200 bg-blue-50 text-blue-700';
        default:
            return 'border-slate-200 bg-slate-100 text-slate-700';
    }
}
</script>

<template>
    <Head title="Manajemen Pengguna" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <!-- Page Header -->
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Manajemen Pengguna
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Kelola akun Admin, Petugas Operasional, dan Penyewa beserta
                    verifikasi identitas (NIK/KTP/SIM).
                </p>
            </div>
            <Button
                class="bg-blue-600 text-white hover:bg-blue-700"
                @click="openCreateModal"
            >
                <Plus class="size-4" />
                Tambah Pengguna
            </Button>
        </div>

        <!-- Filter Toolbar Card -->
        <div
            class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-sm"
        >
            <form
                @submit.prevent="applyFilters"
                class="grid gap-3 md:grid-cols-12"
            >
                <div class="relative md:col-span-4">
                    <Search
                        class="pointer-events-none absolute top-2.5 left-3 size-4 text-slate-400"
                    />
                    <Input
                        v-model="search"
                        placeholder="Cari nama, email, NIK, atau WA..."
                        class="border-slate-200 bg-slate-50/70 pl-9 focus-visible:bg-white"
                    />
                </div>
                <select
                    v-model="roleFilter"
                    class="flex h-9 w-full rounded-md border border-slate-200 bg-slate-50/70 px-3 py-1 text-sm text-slate-900 shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20 md:col-span-2"
                    @change="applyFilters"
                >
                    <option value="">Semua Peran</option>
                    <option value="admin">Admin / Owner</option>
                    <option value="petugas">Petugas Operasional</option>
                    <option value="penyewa">Penyewa</option>
                </select>
                <select
                    v-model="kycFilter"
                    class="flex h-9 w-full rounded-md border border-slate-200 bg-slate-50/70 px-3 py-1 text-sm text-slate-900 shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20 md:col-span-2"
                    @change="applyFilters"
                >
                    <option value="">Semua KYC</option>
                    <option value="menunggu_verifikasi">
                        KYC Menunggu ({{ kycPendingCount ?? 0 }})
                    </option>
                    <option value="terverifikasi">KYC Terverifikasi</option>
                    <option value="ditolak">KYC Ditolak</option>
                    <option value="belum_lengkap">KYC Belum Lengkap</option>
                </select>
                <select
                    v-model="statusFilter"
                    class="flex h-9 w-full rounded-md border border-slate-200 bg-slate-50/70 px-3 py-1 text-sm text-slate-900 shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20 md:col-span-2"
                    @change="applyFilters"
                >
                    <option value="">Semua Status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                    <option value="blacklisted">
                        Blacklist ({{ blacklistedCount ?? 0 }})
                    </option>
                </select>
                <div class="flex gap-2 md:col-span-2">
                    <Button
                        type="submit"
                        variant="outline"
                        class="flex-1 border-slate-200 bg-white text-slate-700 hover:bg-slate-50"
                    >
                        Filter
                    </Button>
                    <Button
                        v-if="search || roleFilter || statusFilter || kycFilter"
                        type="button"
                        variant="ghost"
                        class="text-slate-500 hover:text-slate-900"
                        @click="resetFilters"
                    >
                        Reset
                    </Button>
                </div>
            </form>
        </div>

        <!-- Table Panel -->
        <div class="rounded-xl border border-slate-200 bg-white shadow-2xs">
            <div
                class="flex flex-col justify-between gap-2 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center"
            >
                <div>
                    <h2 class="text-base font-semibold text-slate-900">
                        Daftar Pengguna Terdaftar
                    </h2>
                    <p class="text-xs text-slate-500">
                        Aktifkan/nonaktifkan akses login atau perbarui peran
                        pengguna secara instan.
                    </p>
                </div>
                <span class="text-xs font-medium text-slate-500 tabular-nums">
                    Total {{ users.total }} pengguna
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead
                        class="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold tracking-wider text-slate-500 uppercase"
                    >
                        <tr>
                            <th class="px-5 py-3">Pengguna</th>
                            <th class="px-5 py-3">Peran</th>
                            <th class="px-5 py-3">NIK / Identitas</th>
                            <th class="px-5 py-3">Kontak</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="user in users.data"
                            :key="user.id"
                            class="transition-colors hover:bg-blue-50/40"
                        >
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <Avatar
                                        class="size-9 rounded-lg border border-slate-200"
                                    >
                                        <AvatarFallback
                                            class="rounded-lg bg-slate-100 text-xs font-semibold text-slate-700"
                                        >
                                            {{ getInitials(user.name) }}
                                        </AvatarFallback>
                                    </Avatar>
                                    <div class="min-w-0">
                                        <div
                                            class="truncate font-semibold text-slate-900"
                                        >
                                            {{ user.name }}
                                        </div>
                                        <div
                                            class="truncate text-xs text-slate-500"
                                        >
                                            {{ user.email }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span
                                    class="inline-flex items-center rounded-md border px-2.5 py-0.5 text-xs font-semibold"
                                    :class="roleBadgeClass(user.role)"
                                >
                                    {{ formatRoleLabel(user.role) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <div
                                    v-if="user.nik_identitas"
                                    class="inline-flex items-center gap-1.5 font-mono text-xs tracking-wider text-slate-700"
                                >
                                    <BadgeCheck
                                        class="size-4 shrink-0 text-blue-600"
                                    />
                                    <span>{{ user.nik_identitas }}</span>
                                </div>
                                <span
                                    v-else
                                    class="text-xs text-slate-400 italic"
                                >
                                    Belum dilengkapi
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <div
                                    class="text-xs font-medium text-slate-700 tabular-nums"
                                >
                                    {{ user.no_hp ?? '-' }}
                                </div>
                                <div
                                    v-if="user.alamat"
                                    class="mt-0.5 max-w-48 truncate text-xs text-slate-500"
                                    :title="user.alamat"
                                >
                                    {{ user.alamat }}
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex flex-col items-start gap-1">
                                    <StatusBadge
                                        v-if="user.is_blacklisted"
                                        status="blacklisted"
                                        label="Blacklist"
                                    />
                                    <StatusBadge
                                        v-else
                                        :status="
                                            user.is_active
                                                ? 'tersedia'
                                                : 'nonaktif'
                                        "
                                        :label="
                                            user.is_active
                                                ? 'Aktif'
                                                : 'Nonaktif'
                                        "
                                    />
                                    <StatusBadge
                                        v-if="user.role === 'penyewa'"
                                        :status="
                                            user.kyc_status ?? 'belum_lengkap'
                                        "
                                    />
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div
                                    class="flex items-center justify-end gap-1"
                                >
                                    <Button
                                        v-if="user.role === 'penyewa'"
                                        size="icon-sm"
                                        variant="ghost"
                                        class="text-blue-600 hover:bg-blue-50 hover:text-blue-700"
                                        title="Review KYC Privat"
                                        @click="openKycModal(user)"
                                    >
                                        <ShieldCheck class="size-4" />
                                    </Button>
                                    <Button
                                        v-if="
                                            user.id !== currentUserId &&
                                            user.role !== 'admin'
                                        "
                                        size="icon-sm"
                                        variant="ghost"
                                        :class="
                                            user.is_blacklisted
                                                ? 'text-emerald-600 hover:bg-emerald-50'
                                                : 'text-amber-600 hover:bg-amber-50'
                                        "
                                        :title="
                                            user.is_blacklisted
                                                ? 'Pulihkan dari Blacklist'
                                                : 'Suspend / Blacklist'
                                        "
                                        @click="openBlacklistModal(user)"
                                    >
                                        <CheckCircle2
                                            v-if="user.is_blacklisted"
                                            class="size-4"
                                        />
                                        <Ban v-else class="size-4" />
                                    </Button>
                                    <Button
                                        size="icon-sm"
                                        variant="ghost"
                                        class="text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                                        title="Detail pengguna"
                                        @click="detailUser = user"
                                    >
                                        <Eye class="size-4" />
                                    </Button>
                                    <Button
                                        v-if="user.id !== currentUserId"
                                        size="icon-sm"
                                        variant="ghost"
                                        class="text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                                        :title="
                                            user.is_active
                                                ? 'Nonaktifkan akun'
                                                : 'Aktifkan akun'
                                        "
                                        @click="handleToggleActive(user)"
                                    >
                                        <Power class="size-4" />
                                    </Button>
                                    <Button
                                        size="icon-sm"
                                        variant="ghost"
                                        class="text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                                        title="Edit pengguna"
                                        @click="openEditModal(user)"
                                    >
                                        <Pencil class="size-4" />
                                    </Button>
                                    <Button
                                        v-if="user.id !== currentUserId"
                                        size="icon-sm"
                                        variant="ghost"
                                        class="text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                        title="Hapus pengguna"
                                        @click="confirmDelete(user)"
                                    >
                                        <Trash2 class="size-4" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="users.data.length === 0">
                            <td
                                colspan="6"
                                class="px-5 py-10 text-center text-sm text-slate-500"
                            >
                                Tidak ada data pengguna yang cocok dengan
                                filter.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="px-5 pb-4">
                <PaginationLinks
                    :links="users.links"
                    :from="users.from"
                    :to="users.to"
                    :total="users.total"
                />
            </div>
        </div>
    </div>

    <!-- Modal Detail Pengguna -->
    <Dialog
        :open="detailUser !== null"
        @update:open="(open) => !open && (detailUser = null)"
    >
        <DialogContent class="border-slate-200 bg-white sm:max-w-md">
            <DialogHeader>
                <div v-if="detailUser" class="flex items-center gap-3">
                    <Avatar class="size-11 rounded-xl border border-slate-200">
                        <AvatarFallback
                            class="rounded-xl bg-blue-100 text-sm font-bold text-blue-800"
                        >
                            {{ getInitials(detailUser.name) }}
                        </AvatarFallback>
                    </Avatar>
                    <div>
                        <DialogTitle class="text-slate-900">
                            {{ detailUser.name }}
                        </DialogTitle>
                        <DialogDescription>
                            {{ detailUser.email }}
                        </DialogDescription>
                    </div>
                </div>
            </DialogHeader>

            <dl
                v-if="detailUser"
                class="divide-y divide-slate-100 rounded-xl border border-slate-200 text-sm"
            >
                <div class="flex items-center justify-between px-3.5 py-2.5">
                    <dt class="text-slate-500">Peran</dt>
                    <dd>
                        <span
                            class="inline-flex items-center rounded-md border px-2.5 py-0.5 text-xs font-semibold"
                            :class="roleBadgeClass(detailUser.role)"
                        >
                            {{ formatRoleLabel(detailUser.role) }}
                        </span>
                    </dd>
                </div>
                <div class="flex items-center justify-between px-3.5 py-2.5">
                    <dt class="text-slate-500">Status Akun</dt>
                    <dd>
                        <StatusBadge
                            :status="
                                detailUser.is_active ? 'tersedia' : 'nonaktif'
                            "
                            :label="detailUser.is_active ? 'Aktif' : 'Nonaktif'"
                        />
                    </dd>
                </div>
                <div class="flex items-center justify-between px-3.5 py-2.5">
                    <dt class="text-slate-500">NIK / KTP / SIM</dt>
                    <dd
                        class="font-mono text-xs font-semibold tracking-wider text-slate-800"
                    >
                        {{ detailUser.nik_identitas ?? '-' }}
                    </dd>
                </div>
                <div class="flex items-center justify-between px-3.5 py-2.5">
                    <dt class="text-slate-500">Nomor HP</dt>
                    <dd class="font-medium text-slate-900 tabular-nums">
                        {{ detailUser.no_hp ?? '-' }}
                    </dd>
                </div>
                <div class="flex items-center justify-between px-3.5 py-2.5">
                    <dt class="text-slate-500">Terdaftar</dt>
                    <dd class="text-xs text-slate-700 tabular-nums">
                        {{ formatTanggal(detailUser.created_at) }}
                    </dd>
                </div>
                <div class="px-3.5 py-2.5">
                    <dt class="text-slate-500">Alamat</dt>
                    <dd class="mt-1 text-slate-800">
                        {{ detailUser.alamat || '-' }}
                    </dd>
                </div>
            </dl>

            <DialogFooter>
                <Button variant="outline" @click="detailUser = null">
                    Tutup
                </Button>
                <Button
                    v-if="detailUser"
                    class="bg-blue-600 text-white hover:bg-blue-700"
                    @click="
                        const target = detailUser;
                        detailUser = null;
                        openEditModal(target);
                    "
                >
                    <Pencil class="size-4" />
                    Edit Pengguna
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <!-- Modal Tambah / Edit Pengguna -->
    <Dialog v-model:open="isFormOpen">
        <DialogContent
            class="max-h-[90vh] overflow-y-auto border-slate-200 bg-white sm:max-w-lg"
        >
            <DialogHeader>
                <DialogTitle>
                    {{
                        editingUser
                            ? 'Edit Data Pengguna'
                            : 'Tambah Pengguna Baru'
                    }}
                </DialogTitle>
                <DialogDescription>
                    Lengkapi informasi akun dan identitas pengguna SewaAlat.
                </DialogDescription>
            </DialogHeader>

            <form @submit.prevent="submitForm" class="space-y-4">
                <div class="grid gap-2">
                    <Label for="user-name">Nama Lengkap</Label>
                    <Input id="user-name" v-model="form.name" required />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="user-email">Email</Label>
                    <Input
                        id="user-email"
                        v-model="form.email"
                        type="email"
                        required
                    />
                    <InputError :message="form.errors.email" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="user-role">Peran</Label>
                        <select
                            id="user-role"
                            v-model="form.role"
                            :disabled="editingUser?.id === currentUserId"
                            class="flex h-9 w-full rounded-md border border-slate-200 bg-white px-3 py-1 text-sm shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20 disabled:opacity-50"
                        >
                            <option value="admin">Admin / Owner</option>
                            <option value="petugas">Petugas Operasional</option>
                            <option value="penyewa">Penyewa</option>
                        </select>
                        <InputError :message="form.errors.role" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="user-nik">NIK / KTP / SIM</Label>
                        <Input
                            id="user-nik"
                            v-model="form.nik_identitas"
                            placeholder="Opsional (unik)"
                            class="font-mono tracking-wider"
                        />
                        <InputError :message="form.errors.nik_identitas" />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="user-phone">Nomor HP</Label>
                        <Input
                            id="user-phone"
                            v-model="form.no_hp"
                            placeholder="08xxxxxxxxxx"
                            class="tabular-nums"
                        />
                        <InputError :message="form.errors.no_hp" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="user-password">
                            Password
                            <span
                                v-if="editingUser"
                                class="text-xs font-normal text-slate-500"
                            >
                                (kosongkan jika tetap)
                            </span>
                        </Label>
                        <Input
                            id="user-password"
                            v-model="form.password"
                            type="password"
                            :required="!editingUser"
                        />
                        <InputError :message="form.errors.password" />
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="user-alamat">Alamat</Label>
                    <textarea
                        id="user-alamat"
                        v-model="form.alamat"
                        rows="2"
                        class="flex min-h-16 w-full rounded-md border border-slate-200 bg-white px-3 py-2 text-sm shadow-2xs outline-none focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                    />
                    <InputError :message="form.errors.alamat" />
                </div>

                <label
                    v-if="editingUser?.id !== currentUserId"
                    class="flex items-center gap-2.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm"
                >
                    <input
                        v-model="form.is_active"
                        type="checkbox"
                        class="size-4 rounded border-slate-300 accent-blue-600"
                    />
                    <span>Akun aktif (dapat login ke aplikasi)</span>
                </label>
                <InputError :message="form.errors.is_active" />

                <DialogFooter class="pt-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="isFormOpen = false"
                    >
                        Batal
                    </Button>
                    <Button
                        type="submit"
                        class="bg-blue-600 text-white hover:bg-blue-700"
                        :disabled="form.processing"
                    >
                        {{
                            form.processing
                                ? 'Menyimpan...'
                                : editingUser
                                  ? 'Simpan Perubahan'
                                  : 'Simpan Pengguna'
                        }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <!-- Modal Konfirmasi Hapus -->
    <Dialog
        :open="deletingUser !== null"
        @update:open="(open) => !open && (deletingUser = null)"
    >
        <DialogContent class="border-slate-200 bg-white sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Hapus Pengguna?</DialogTitle>
                <DialogDescription>
                    Pengguna
                    <span class="font-semibold text-slate-900">{{
                        deletingUser?.name
                    }}</span>
                    ({{ deletingUser?.email }}) akan dihapus permanen.
                    Lanjutkan?
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" @click="deletingUser = null">
                    Batal
                </Button>
                <Button
                    variant="destructive"
                    class="bg-rose-600 text-white hover:bg-rose-700"
                    :disabled="isDeleting"
                    @click="executeDelete"
                >
                    {{ isDeleting ? 'Menghapus...' : 'Ya, Hapus' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <!-- Modal Review KYC Privat -->
    <Dialog
        :open="kycUser !== null"
        @update:open="(open) => !open && (kycUser = null)"
    >
        <DialogContent
            class="max-h-[90vh] overflow-y-auto border-slate-200 bg-white sm:max-w-lg"
        >
            <DialogHeader>
                <div class="flex items-center justify-between gap-2">
                    <DialogTitle>Review Verifikasi KYC</DialogTitle>
                    <StatusBadge
                        v-if="kycUser"
                        :status="kycUser.kyc_status ?? 'belum_lengkap'"
                    />
                </div>
                <DialogDescription>
                    Tinjau identitas dan dokumen KTP/SIM privat milik
                    <strong>{{ kycUser?.name }}</strong>.
                </DialogDescription>
            </DialogHeader>

            <div v-if="kycUser" class="space-y-4 text-sm">
                <div
                    class="grid gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs"
                >
                    <div class="flex justify-between">
                        <span class="text-slate-500">NIK / Identitas</span>
                        <span class="font-mono font-semibold text-slate-900">
                            {{ kycUser.nik_identitas || '-' }}
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">WhatsApp / HP</span>
                        <span class="font-semibold text-slate-900">
                            {{ kycUser.no_whatsapp || kycUser.no_hp || '-' }}
                        </span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="shrink-0 text-slate-500">Alamat</span>
                        <span class="text-right text-slate-800">
                            {{ kycUser.alamat || '-' }}
                        </span>
                    </div>
                </div>

                <div
                    v-if="kycUser.has_kyc_foto"
                    class="space-y-2 rounded-xl border border-slate-200 bg-slate-50 p-3"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-700">
                            Dokumen Identitas (Private Storage)
                        </span>
                        <a
                            :href="privateKycRoute.url(kycUser.id)"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:underline"
                        >
                            Buka Penuh
                            <ExternalLink class="size-3.5" />
                        </a>
                    </div>
                    <img
                        :src="privateKycRoute.url(kycUser.id)"
                        alt="Dokumen KYC Privat"
                        class="max-h-56 w-full rounded-lg border border-slate-200 bg-white object-contain"
                    />
                </div>
                <div
                    v-else
                    class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800"
                >
                    Penyewa belum mengunggah foto KTP / kartu identitas.
                </div>

                <div class="space-y-1.5">
                    <Label for="kyc-review-note">
                        Catatan Review (wajib jika menolak)
                    </Label>
                    <textarea
                        id="kyc-review-note"
                        v-model="kycReviewForm.kyc_catatan"
                        rows="2"
                        placeholder="Contoh: Foto KTP buram, mohon unggah ulang yang lebih jelas."
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                    />
                    <InputError :message="kycReviewForm.errors.kyc_catatan" />
                </div>
            </div>

            <DialogFooter class="flex-wrap gap-2">
                <Button variant="outline" @click="kycUser = null">Tutup</Button>
                <Button
                    type="button"
                    variant="outline"
                    class="border-rose-200 text-rose-700 hover:bg-rose-50"
                    :disabled="kycReviewForm.processing"
                    @click="submitKycReview('ditolak')"
                >
                    Tolak KYC
                </Button>
                <Button
                    type="button"
                    class="bg-blue-600 text-white hover:bg-blue-700"
                    :disabled="kycReviewForm.processing"
                    @click="submitKycReview('terverifikasi')"
                >
                    Setujui KYC
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <!-- Modal Suspend / Blacklist Penyewa -->
    <Dialog
        :open="blacklistTarget !== null"
        @update:open="(open) => !open && (blacklistTarget = null)"
    >
        <DialogContent class="border-slate-200 bg-white sm:max-w-md">
            <DialogHeader>
                <div class="flex items-center gap-2">
                    <ShieldAlert
                        class="size-5"
                        :class="
                            blacklistTarget?.is_blacklisted
                                ? 'text-emerald-600'
                                : 'text-rose-600'
                        "
                    />
                    <DialogTitle>
                        {{
                            blacklistTarget?.is_blacklisted
                                ? 'Pulihkan Akun dari Daftar Hitam?'
                                : 'Tangguhkan / Blacklist Penyewa?'
                        }}
                    </DialogTitle>
                </div>
                <DialogDescription>
                    <template v-if="blacklistTarget?.is_blacklisted">
                        Akun <strong>{{ blacklistTarget?.name }}</strong> akan
                        dipulihkan dan dapat kembali mengajukan penyewaan.
                    </template>
                    <template v-else>
                        Akun <strong>{{ blacklistTarget?.name }}</strong> akan
                        diblokir dari pengajuan penyewaan baru.
                    </template>
                </DialogDescription>
            </DialogHeader>

            <div
                v-if="blacklistTarget && !blacklistTarget.is_blacklisted"
                class="space-y-2"
            >
                <Label for="blacklist-reason">Alasan Blacklist (Wajib)</Label>
                <textarea
                    id="blacklist-reason"
                    v-model="blacklistForm.blacklist_alasan"
                    rows="3"
                    required
                    placeholder="Contoh: Terlambat mengembalikan alat > 7 hari tanpa konfirmasi dan merusak unit."
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                />
                <InputError :message="blacklistForm.errors.blacklist_alasan" />
            </div>

            <DialogFooter>
                <Button variant="outline" @click="blacklistTarget = null">
                    Batal
                </Button>
                <Button
                    type="button"
                    :class="
                        blacklistTarget?.is_blacklisted
                            ? 'bg-blue-600 text-white hover:bg-blue-700'
                            : 'bg-rose-600 text-white hover:bg-rose-700'
                    "
                    :disabled="blacklistForm.processing"
                    @click="submitBlacklist"
                >
                    {{
                        blacklistTarget?.is_blacklisted
                            ? 'Ya, Pulihkan Akun'
                            : 'Ya, Masukkan Blacklist'
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
