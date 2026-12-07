<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import {
    BadgeCheck,
    Pencil,
    Plus,
    Power,
    Search,
    Trash2,
    UserCheck,
    UserX,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import PaginationLinks, {
    type PaginationLink,
} from '@/components/PaginationLinks.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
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
import { dashboard } from '@/routes';
import {
    destroy,
    index,
    store,
    toggleActive,
    update,
} from '@/routes/admin/users';
import type { UserRole } from '@/types/auth';
import { formatRoleLabel } from '@/utils/format';

type UserRow = {
    id: number;
    name: string;
    email: string;
    nik_identitas: string | null;
    role: UserRole;
    no_hp: string | null;
    alamat: string | null;
    is_active: boolean;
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
    filters: {
        search: string;
        role: string;
        status: string;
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

const search = ref(props.filters.search);
const roleFilter = ref(props.filters.role);
const statusFilter = ref(props.filters.status);

function applyFilters(): void {
    router.get(
        index.url(),
        {
            search: search.value || undefined,
            role: roleFilter.value || undefined,
            status: statusFilter.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function resetFilters(): void {
    search.value = '';
    roleFilter.value = '';
    statusFilter.value = '';
    applyFilters();
}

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
</script>

<template>
    <Head title="Manajemen Pengguna" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Manajemen Pengguna
                </h1>
                <p class="text-sm text-muted-foreground">
                    Kelola akun Admin, Petugas, dan Penyewa beserta verifikasi
                    identitas (NIK/KTP/SIM).
                </p>
            </div>
            <Button @click="openCreateModal">
                <Plus class="size-4" />
                Tambah Pengguna
            </Button>
        </div>

        <Card>
            <CardHeader class="pb-4">
                <CardTitle class="text-base">Daftar Pengguna</CardTitle>
                <CardDescription>
                    Cari pengguna berdasarkan nama, email, NIK, atau nomor HP.
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-4">
                <form
                    @submit.prevent="applyFilters"
                    class="grid gap-3 md:grid-cols-12"
                >
                    <div class="relative md:col-span-5">
                        <Search
                            class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground"
                        />
                        <Input
                            v-model="search"
                            placeholder="Cari nama, email, NIK, atau HP..."
                            class="pl-9"
                        />
                    </div>
                    <select
                        v-model="roleFilter"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:col-span-3 dark:bg-input/30"
                        @change="applyFilters"
                    >
                        <option value="">Semua Peran</option>
                        <option value="admin">Admin / Owner</option>
                        <option value="petugas">Petugas Operasional</option>
                        <option value="penyewa">Penyewa</option>
                    </select>
                    <select
                        v-model="statusFilter"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:col-span-2 dark:bg-input/30"
                        @change="applyFilters"
                    >
                        <option value="">Semua Status</option>
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif</option>
                    </select>
                    <div class="flex gap-2 md:col-span-2">
                        <Button type="submit" variant="secondary" class="flex-1"
                            >Filter</Button
                        >
                        <Button
                            v-if="search || roleFilter || statusFilter"
                            type="button"
                            variant="ghost"
                            @click="resetFilters"
                            >Reset</Button
                        >
                    </div>
                </form>

                <div class="overflow-x-auto rounded-lg border">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b bg-muted/50 text-xs uppercase">
                            <tr>
                                <th class="px-4 py-3 font-semibold">
                                    Pengguna
                                </th>
                                <th class="px-4 py-3 font-semibold">Peran</th>
                                <th class="px-4 py-3 font-semibold">
                                    NIK / Identitas
                                </th>
                                <th class="px-4 py-3 font-semibold">Kontak</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="px-4 py-3 text-right font-semibold">
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr
                                v-for="user in users.data"
                                :key="user.id"
                                class="hover:bg-muted/30"
                            >
                                <td class="px-4 py-3">
                                    <div class="font-medium">
                                        {{ user.name }}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ user.email }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <Badge
                                        :variant="
                                            user.role === 'admin'
                                                ? 'default'
                                                : user.role === 'petugas'
                                                  ? 'secondary'
                                                  : 'outline'
                                        "
                                    >
                                        {{ formatRoleLabel(user.role) }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3">
                                    <div
                                        v-if="user.nik_identitas"
                                        class="flex items-center gap-1.5 font-mono text-xs"
                                    >
                                        <BadgeCheck
                                            class="size-4 text-emerald-600 dark:text-emerald-400"
                                        />
                                        <span>{{ user.nik_identitas }}</span>
                                    </div>
                                    <span
                                        v-else
                                        class="text-xs text-muted-foreground"
                                    >
                                        Belum dilengkapi
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-xs">
                                        {{ user.no_hp ?? '-' }}
                                    </div>
                                    <div
                                        v-if="user.alamat"
                                        class="max-w-48 truncate text-xs text-muted-foreground"
                                        :title="user.alamat"
                                    >
                                        {{ user.alamat }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <Badge
                                        v-if="user.is_active"
                                        variant="secondary"
                                        class="bg-emerald-500/15 text-emerald-700 dark:text-emerald-300"
                                    >
                                        <UserCheck class="size-3" />
                                        Aktif
                                    </Badge>
                                    <Badge v-else variant="destructive">
                                        <UserX class="size-3" />
                                        Nonaktif
                                    </Badge>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div
                                        class="flex items-center justify-end gap-1"
                                    >
                                        <Button
                                            v-if="user.id !== currentUserId"
                                            size="icon"
                                            variant="ghost"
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
                                            size="icon"
                                            variant="ghost"
                                            title="Edit pengguna"
                                            @click="openEditModal(user)"
                                        >
                                            <Pencil class="size-4" />
                                        </Button>
                                        <Button
                                            v-if="user.id !== currentUserId"
                                            size="icon"
                                            variant="ghost"
                                            class="text-destructive hover:text-destructive"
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
                                    class="px-4 py-8 text-center text-muted-foreground"
                                >
                                    Tidak ada data pengguna yang cocok dengan
                                    filter.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <PaginationLinks
                    :links="users.links"
                    :from="users.from"
                    :to="users.to"
                    :total="users.total"
                />
            </CardContent>
        </Card>
    </div>

    <!-- Modal Tambah / Edit Pengguna -->
    <Dialog v-model:open="isFormOpen">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-lg">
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
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:opacity-50 dark:bg-input/30"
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
                        />
                        <InputError :message="form.errors.no_hp" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="user-password">
                            Password
                            <span
                                v-if="editingUser"
                                class="text-xs font-normal text-muted-foreground"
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
                        class="flex min-h-16 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30"
                    />
                    <InputError :message="form.errors.alamat" />
                </div>

                <label
                    v-if="editingUser?.id !== currentUserId"
                    class="flex items-center gap-2 text-sm"
                >
                    <input
                        v-model="form.is_active"
                        type="checkbox"
                        class="size-4 rounded border-input accent-primary"
                    />
                    <span>Akun aktif (dapat login ke aplikasi)</span>
                </label>
                <InputError :message="form.errors.is_active" />

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="isFormOpen = false"
                    >
                        Batal
                    </Button>
                    <Button type="submit" :disabled="form.processing">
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
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Hapus Pengguna?</DialogTitle>
                <DialogDescription>
                    Pengguna
                    <span class="font-semibold">{{ deletingUser?.name }}</span>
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
                    :disabled="isDeleting"
                    @click="executeDelete"
                >
                    {{ isDeleting ? 'Menghapus...' : 'Ya, Hapus' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
