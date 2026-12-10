<script setup lang="ts">
import {
    AlertCircle,
    Camera,
    CameraOff,
    CheckCircle2,
    Flashlight,
    Keyboard,
    Plus,
    RefreshCw,
} from '@lucide/vue';
import { Html5Qrcode } from 'html5-qrcode';
import { computed, onBeforeUnmount, onMounted, onUnmounted, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

const props = withDefaults(
    defineProps<{
        autoStart?: boolean;
        manualPlaceholder?: string;
        manualButtonLabel?: string;
        disabled?: boolean;
        feedbackStatus?: 'idle' | 'success' | 'error';
        feedbackMessage?: string | null;
    }>(),
    {
        autoStart: false,
        manualPlaceholder: 'Ketik kode aset manual (mis. CAM-0001)',
        manualButtonLabel: 'Tambah',
        disabled: false,
        feedbackStatus: 'idle',
        feedbackMessage: null,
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
const internalFlash = ref<'idle' | 'success' | 'error'>('idle');
const lastCapturedCode = ref<string | null>(null);

let html5QrCode: Html5Qrcode | null = null;
let lastScannedCode = '';
let lastScannedAt = 0;
let flashTimer: number | null = null;

function triggerVisualFlash(type: 'success' | 'error'): void {
    internalFlash.value = type;
    if (flashTimer !== null && typeof window !== 'undefined') {
        window.clearTimeout(flashTimer);
    }
    if (typeof window !== 'undefined') {
        flashTimer = window.setTimeout(() => {
            internalFlash.value = 'idle';
        }, 1800);
    }
}

const activeFeedback = computed<'idle' | 'success' | 'error'>(() => {
    if (props.feedbackStatus !== 'idle') {
        return props.feedbackStatus;
    }
    return internalFlash.value;
});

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
    triggerVisualFlash('success');
    playBeep(880, 120, 1);
    if (typeof navigator !== 'undefined' && 'vibrate' in navigator) {
        navigator.vibrate(100);
    }
}

function playErrorFeedback(): void {
    triggerVisualFlash('error');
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
                lastCapturedCode.value = normalized;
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

    lastCapturedCode.value = normalized;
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
    if (flashTimer !== null && typeof window !== 'undefined') {
        window.clearTimeout(flashTimer);
    }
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
        <!-- Modern Camera Viewfinder Frame (intentionally dark for comfortable QR scanning) -->
        <div
            class="relative overflow-hidden rounded-2xl border-2 bg-slate-900 text-white shadow-xs transition-colors"
            :class="
                activeFeedback === 'success'
                    ? 'border-emerald-400 ring-4 ring-emerald-500/20'
                    : activeFeedback === 'error'
                      ? 'border-rose-400 ring-4 ring-rose-500/20'
                      : 'border-slate-200'
            "
        >
            <div :id="scannerElementId" class="min-h-60 w-full" />

            <!-- Active Camera Status Pill & Blue Corner Guides -->
            <template v-if="isRunning">
                <div
                    class="pointer-events-none absolute top-3 left-3 z-10 inline-flex items-center gap-1.5 rounded-full bg-slate-900/80 px-2.5 py-1 text-[11px] font-semibold text-blue-200 backdrop-blur"
                >
                    <span
                        class="size-2 animate-pulse rounded-full bg-emerald-400"
                    />
                    <span>Kamera Aktif</span>
                </div>

                <!-- Viewfinder Corner Accents -->
                <div
                    class="pointer-events-none absolute inset-0 flex items-center justify-center"
                >
                    <div class="relative size-48">
                        <span
                            class="absolute top-0 left-0 h-6 w-6 rounded-tl-lg border-t-4 border-l-4 border-blue-400"
                        />
                        <span
                            class="absolute top-0 right-0 h-6 w-6 rounded-tr-lg border-t-4 border-r-4 border-blue-400"
                        />
                        <span
                            class="absolute bottom-0 left-0 h-6 w-6 rounded-bl-lg border-b-4 border-l-4 border-blue-400"
                        />
                        <span
                            class="absolute right-0 bottom-0 h-6 w-6 rounded-br-lg border-r-4 border-b-4 border-blue-400"
                        />
                    </div>
                </div>
            </template>

            <!-- Idle Camera Overlay -->
            <div
                v-if="!isRunning && !isStarting"
                class="absolute inset-0 flex flex-col items-center justify-center gap-3.5 bg-slate-900/95 p-6 text-center"
            >
                <div
                    class="flex size-14 items-center justify-center rounded-2xl bg-blue-500/15 text-blue-400 ring-1 ring-blue-400/30"
                >
                    <Camera class="size-7" />
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-bold tracking-tight text-white">
                        Pemindai Kamera QR Aset
                    </p>
                    <p class="max-w-xs text-xs leading-relaxed text-slate-300">
                        Aktifkan kamera untuk memindai stiker QR secara instan,
                        atau ketik kode aset manual di bawah.
                    </p>
                </div>
                <Button
                    type="button"
                    class="min-h-[44px] rounded-xl bg-blue-600 px-5 font-semibold text-white hover:bg-blue-700"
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
                class="absolute right-3 bottom-3 z-10 flex items-center gap-2"
            >
                <Button
                    v-if="torchSupported"
                    type="button"
                    size="icon"
                    class="size-11 rounded-full shadow-md"
                    :class="
                        torchEnabled
                            ? 'bg-blue-600 text-white hover:bg-blue-700'
                            : 'bg-slate-900/80 text-white hover:bg-slate-800'
                    "
                    title="Toggle senter"
                    @click="toggleTorch"
                >
                    <Flashlight class="size-4" />
                </Button>
                <Button
                    type="button"
                    size="icon"
                    class="size-11 rounded-full bg-slate-900/80 text-white shadow-md hover:bg-slate-800"
                    title="Ganti kamera depan/belakang"
                    @click="switchCamera"
                >
                    <RefreshCw class="size-4" />
                </Button>
                <Button
                    type="button"
                    size="icon"
                    class="size-11 rounded-full bg-rose-600 text-white shadow-md hover:bg-rose-700"
                    title="Matikan kamera"
                    @click="stopScanner"
                >
                    <CameraOff class="size-4" />
                </Button>
            </div>
        </div>

        <!-- Visual Scan Feedback Banner -->
        <div
            v-if="activeFeedback === 'success'"
            class="flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-semibold text-emerald-700"
        >
            <CheckCircle2 class="size-4 shrink-0 text-emerald-600" />
            <span>
                {{
                    feedbackMessage ||
                    (lastCapturedCode
                        ? `Kode ${lastCapturedCode} berhasil terbaca.`
                        : 'QR Code berhasil dipindai.')
                }}
            </span>
        </div>

        <div
            v-else-if="activeFeedback === 'error'"
            class="flex items-center gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-semibold text-rose-700"
        >
            <AlertCircle class="size-4 shrink-0 text-rose-600" />
            <span>
                {{
                    feedbackMessage ||
                    'Kode aset tidak valid atau tidak cocok dengan transaksi.'
                }}
            </span>
        </div>

        <!-- Camera Permission / Hardware Fallback Notice -->
        <p
            v-if="cameraError"
            class="rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs font-medium text-amber-700"
        >
            {{ cameraError }}
        </p>

        <!-- Prominent Manual Asset Code Input Fallback -->
        <form
            @submit.prevent="submitManual"
            class="rounded-xl border border-slate-200/80 bg-white p-2.5 shadow-sm"
        >
            <div class="mb-1.5 flex items-center gap-1.5 px-1">
                <Keyboard class="size-3.5 text-slate-400" />
                <span
                    class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase"
                >
                    Input Manual Kode Aset (Fallback)
                </span>
            </div>
            <div class="flex items-center gap-2">
                <Input
                    v-model="manualCode"
                    type="text"
                    :placeholder="manualPlaceholder"
                    :disabled="disabled"
                    class="min-h-[44px] flex-1 border-slate-300 bg-white font-mono text-sm font-semibold tracking-wider uppercase focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/20"
                />
                <Button
                    type="submit"
                    class="min-h-[44px] shrink-0 rounded-lg bg-blue-600 px-4 font-semibold text-white hover:bg-blue-700 active:bg-blue-800"
                    :disabled="disabled || !manualCode.trim()"
                >
                    <Plus class="size-4" />
                    {{ manualButtonLabel }}
                </Button>
            </div>
        </form>
    </div>
</template>
