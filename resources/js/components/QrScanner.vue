<script setup lang="ts">
import {
    Camera,
    CameraOff,
    Flashlight,
    Keyboard,
    Plus,
    RefreshCw,
} from '@lucide/vue';
import { Html5Qrcode } from 'html5-qrcode';
import { onBeforeUnmount, onMounted, onUnmounted, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

const props = withDefaults(
    defineProps<{
        autoStart?: boolean;
        manualPlaceholder?: string;
        manualButtonLabel?: string;
        disabled?: boolean;
    }>(),
    {
        autoStart: false,
        manualPlaceholder: 'Ketik kode aset manual (mis. CAM-0001)',
        manualButtonLabel: 'Tambah',
        disabled: false,
    },
);

const emit = defineEmits<{
    (e: 'scan', code: string): void;
}>();

const scannerElementId = `sewaalat-qr-reader-${Math.random().toString(36).slice(2, 9)}`;

const isRunning = ref(false);
const isStarting = ref(false);
const cameraError = ref<string | null>(null);
const facingMode = ref<'environment' | 'user'>('environment');
const torchEnabled = ref(false);
const torchSupported = ref(false);
const manualCode = ref('');

let html5QrCode: Html5Qrcode | null = null;
let lastScannedCode = '';
let lastScannedAt = 0;

function playBeep(frequency: number, durationMs: number, count = 1): void {
    if (typeof window === 'undefined') {
        return;
    }

    try {
        const AudioCtx =
            window.AudioContext ||
            (window as unknown as { webkitAudioContext?: typeof AudioContext })
                .webkitAudioContext;

        if (!AudioCtx) {
            return;
        }

        const ctx = new AudioCtx();
        const now = ctx.currentTime;

        for (let i = 0; i < count; i++) {
            const oscillator = ctx.createOscillator();
            const gain = ctx.createGain();
            const start = now + i * (durationMs / 1000 + 0.06);
            const stop = start + durationMs / 1000;

            oscillator.type = count > 1 ? 'sawtooth' : 'sine';
            oscillator.frequency.setValueAtTime(frequency, start);

            gain.gain.setValueAtTime(0.15, start);
            gain.gain.exponentialRampToValueAtTime(0.001, stop);

            oscillator.connect(gain);
            gain.connect(ctx.destination);

            oscillator.start(start);
            oscillator.stop(stop);
        }

        window.setTimeout(
            () => {
                void ctx.close();
            },
            count * (durationMs + 100) + 100,
        );
    } catch {
        // Ignore browser audio autoplay restrictions
    }
}

function playSuccessFeedback(): void {
    playBeep(880, 120, 1);
    if (typeof navigator !== 'undefined' && 'vibrate' in navigator) {
        navigator.vibrate(100);
    }
}

function playErrorFeedback(): void {
    playBeep(240, 140, 2);
    if (typeof navigator !== 'undefined' && 'vibrate' in navigator) {
        navigator.vibrate([100, 60, 100]);
    }
}

async function stopScanner(): Promise<void> {
    if (!html5QrCode) {
        isRunning.value = false;
        torchEnabled.value = false;
        torchSupported.value = false;
        return;
    }

    try {
        if (html5QrCode.isScanning) {
            await html5QrCode.stop();
        }
    } catch {
        // Ignore stop error if already stopped
    }

    try {
        html5QrCode.clear();
    } catch {
        // Ignore clear error
    }

    html5QrCode = null;
    isRunning.value = false;
    torchEnabled.value = false;
    torchSupported.value = false;
}

async function startScanner(): Promise<void> {
    if (props.disabled || isStarting.value) {
        return;
    }

    await stopScanner();
    cameraError.value = null;
    isStarting.value = true;

    try {
        html5QrCode = new Html5Qrcode(scannerElementId);

        await html5QrCode.start(
            { facingMode: facingMode.value },
            {
                fps: 10,
                qrbox: { width: 220, height: 220 },
                aspectRatio: 1.333,
            },
            (decodedText) => {
                const normalized = decodedText.trim().toUpperCase();
                if (!normalized) {
                    return;
                }

                const now = Date.now();
                if (
                    normalized === lastScannedCode &&
                    now - lastScannedAt < 1500
                ) {
                    return;
                }

                lastScannedCode = normalized;
                lastScannedAt = now;
                playSuccessFeedback();
                emit('scan', normalized);
            },
            () => {
                // Ignore per-frame QR decode misses
            },
        );

        isRunning.value = true;

        try {
            const capabilities =
                html5QrCode.getRunningTrackCapabilities() as MediaTrackCapabilities & {
                    torch?: boolean;
                };
            torchSupported.value = Boolean(capabilities?.torch);
        } catch {
            torchSupported.value = false;
        }
    } catch (error) {
        cameraError.value =
            error instanceof Error
                ? `Kamera tidak dapat diakses (${error.message}). Gunakan input manual di bawah.`
                : 'Kamera tidak tersedia atau izin ditolak. Gunakan input manual kode aset di bawah.';
        await stopScanner();
    } finally {
        isStarting.value = false;
    }
}

async function switchCamera(): Promise<void> {
    facingMode.value =
        facingMode.value === 'environment' ? 'user' : 'environment';
    if (isRunning.value) {
        await startScanner();
    }
}

async function toggleTorch(): Promise<void> {
    if (!html5QrCode || !isRunning.value || !torchSupported.value) {
        return;
    }

    try {
        const nextTorch = !torchEnabled.value;
        await html5QrCode.applyVideoConstraints({
            advanced: [{ torch: nextTorch } as MediaTrackConstraintSet],
        });
        torchEnabled.value = nextTorch;
    } catch {
        torchSupported.value = false;
    }
}

function submitManual(): void {
    const normalized = manualCode.value.trim().toUpperCase();
    if (!normalized || props.disabled) {
        return;
    }

    playSuccessFeedback();
    emit('scan', normalized);
    manualCode.value = '';
}

onMounted(() => {
    if (props.autoStart) {
        void startScanner();
    }
});

onBeforeUnmount(() => {
    void stopScanner();
});

onUnmounted(() => {
    void stopScanner();
});

defineExpose({
    startScanner,
    stopScanner,
    playSuccessFeedback,
    playErrorFeedback,
});
</script>

<template>
    <div class="flex flex-col gap-3">
        <!-- Camera Viewfinder -->
        <div
            class="relative overflow-hidden rounded-xl border bg-slate-950 text-white"
        >
            <div :id="scannerElementId" class="min-h-56 w-full" />

            <div
                v-if="!isRunning && !isStarting"
                class="absolute inset-0 flex flex-col items-center justify-center gap-3 bg-slate-950/90 p-6 text-center"
            >
                <div
                    class="flex size-12 items-center justify-center rounded-full bg-white/10"
                >
                    <Camera class="size-6 text-white" />
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-semibold">Pemindai Kamera QR</p>
                    <p class="max-w-xs text-xs text-slate-300">
                        Aktifkan kamera untuk memindai stiker QR unit secara
                        instan, atau ketik kode aset manual di bawah.
                    </p>
                </div>
                <Button
                    type="button"
                    size="sm"
                    :disabled="disabled"
                    @click="startScanner"
                >
                    <Camera class="size-4" />
                    Aktifkan Kamera
                </Button>
            </div>

            <!-- Floating Camera Controls -->
            <div
                v-if="isRunning"
                class="absolute right-3 bottom-3 flex items-center gap-2"
            >
                <Button
                    v-if="torchSupported"
                    type="button"
                    size="icon"
                    :variant="torchEnabled ? 'default' : 'secondary'"
                    class="size-9 rounded-full shadow"
                    title="Toggle senter"
                    @click="toggleTorch"
                >
                    <Flashlight class="size-4" />
                </Button>
                <Button
                    type="button"
                    size="icon"
                    variant="secondary"
                    class="size-9 rounded-full shadow"
                    title="Ganti kamera depan/belakang"
                    @click="switchCamera"
                >
                    <RefreshCw class="size-4" />
                </Button>
                <Button
                    type="button"
                    size="icon"
                    variant="destructive"
                    class="size-9 rounded-full shadow"
                    title="Matikan kamera"
                    @click="stopScanner"
                >
                    <CameraOff class="size-4" />
                </Button>
            </div>
        </div>

        <p
            v-if="cameraError"
            class="rounded-lg border border-amber-500/40 bg-amber-500/10 px-3 py-2 text-xs text-amber-700 dark:text-amber-300"
        >
            {{ cameraError }}
        </p>

        <!-- Mandatory Manual Input Fallback -->
        <form
            @submit.prevent="submitManual"
            class="flex items-center gap-2 rounded-xl border bg-card p-2.5"
        >
            <Keyboard class="ml-1 size-4 shrink-0 text-muted-foreground" />
            <Input
                v-model="manualCode"
                type="text"
                :placeholder="manualPlaceholder"
                :disabled="disabled"
                class="h-9 flex-1 border-0 bg-transparent font-mono uppercase shadow-none focus-visible:ring-0"
            />
            <Button
                type="submit"
                size="sm"
                :disabled="disabled || !manualCode.trim()"
            >
                <Plus class="size-4" />
                {{ manualButtonLabel }}
            </Button>
        </form>
    </div>
</template>
