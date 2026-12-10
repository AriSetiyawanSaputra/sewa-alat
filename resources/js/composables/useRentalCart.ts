import { computed, ref, watch } from 'vue';

export type CartBarangItem = {
    barang_id: number;
    nama_barang: string;
    tarif_sewa_harian: number;
    denda_per_hari: number;
    stok_tersedia: number;
    jumlah: number;
    kode_warna?: string | null;
};

export type CartPaketItem = {
    paket_bundling_id: number;
    nama_paket: string;
    harga_paket_per_hari: number;
    jumlah: number;
    items_summary: string;
};

type StoredCart = {
    items: CartBarangItem[];
    pakets: CartPaketItem[];
};

const STORAGE_KEY = 'sewaalat_rental_cart_v1';

function loadInitialCart(): StoredCart {
    if (typeof window === 'undefined') {
        return { items: [], pakets: [] };
    }

    try {
        const raw = window.localStorage.getItem(STORAGE_KEY);
        if (!raw) {
            return { items: [], pakets: [] };
        }
        const parsed = JSON.parse(raw) as Partial<StoredCart>;

        return {
            items: Array.isArray(parsed.items) ? parsed.items : [],
            pakets: Array.isArray(parsed.pakets) ? parsed.pakets : [],
        };
    } catch {
        return { items: [], pakets: [] };
    }
}

const initial = loadInitialCart();
const cartItems = ref<CartBarangItem[]>(initial.items);
const cartPakets = ref<CartPaketItem[]>(initial.pakets);

function persist(): void {
    if (typeof window === 'undefined') {
        return;
    }

    try {
        window.localStorage.setItem(
            STORAGE_KEY,
            JSON.stringify({
                items: cartItems.value,
                pakets: cartPakets.value,
            }),
        );
    } catch {
        // Ignore storage quota errors
    }
}

watch([cartItems, cartPakets], persist, { deep: true });

export function useRentalCart() {
    const totalCount = computed(
        () =>
            cartItems.value.reduce((acc, item) => acc + item.jumlah, 0) +
            cartPakets.value.reduce((acc, p) => acc + p.jumlah, 0),
    );

    const isEmpty = computed(
        () => cartItems.value.length === 0 && cartPakets.value.length === 0,
    );

    function addBarang(item: Omit<CartBarangItem, 'jumlah'>, qty = 1): void {
        const existing = cartItems.value.find(
            (i) => i.barang_id === item.barang_id,
        );
        if (existing) {
            existing.jumlah = Math.min(100, existing.jumlah + qty);
        } else {
            cartItems.value = [
                ...cartItems.value,
                { ...item, jumlah: Math.max(1, qty) },
            ];
        }
    }

    function updateBarangQty(barangId: number, qty: number): void {
        if (qty <= 0) {
            removeBarang(barangId);
            return;
        }
        const target = cartItems.value.find((i) => i.barang_id === barangId);
        if (target) {
            target.jumlah = Math.min(100, Math.max(1, qty));
        }
    }

    function removeBarang(barangId: number): void {
        cartItems.value = cartItems.value.filter(
            (i) => i.barang_id !== barangId,
        );
    }

    function addPaket(paket: Omit<CartPaketItem, 'jumlah'>, qty = 1): void {
        const existing = cartPakets.value.find(
            (p) => p.paket_bundling_id === paket.paket_bundling_id,
        );
        if (existing) {
            existing.jumlah = Math.min(50, existing.jumlah + qty);
        } else {
            cartPakets.value = [
                ...cartPakets.value,
                { ...paket, jumlah: Math.max(1, qty) },
            ];
        }
    }

    function updatePaketQty(paketId: number, qty: number): void {
        if (qty <= 0) {
            removePaket(paketId);
            return;
        }
        const target = cartPakets.value.find(
            (p) => p.paket_bundling_id === paketId,
        );
        if (target) {
            target.jumlah = Math.min(50, Math.max(1, qty));
        }
    }

    function removePaket(paketId: number): void {
        cartPakets.value = cartPakets.value.filter(
            (p) => p.paket_bundling_id !== paketId,
        );
    }

    function clearCart(): void {
        cartItems.value = [];
        cartPakets.value = [];
    }

    return {
        cartItems,
        cartPakets,
        totalCount,
        isEmpty,
        addBarang,
        updateBarangQty,
        removeBarang,
        addPaket,
        updatePaketQty,
        removePaket,
        clearCart,
    };
}
