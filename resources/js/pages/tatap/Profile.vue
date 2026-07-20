<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { CreditCard, Download, LogOut, Printer, Shield } from '@lucide/vue';
import QrcodeVue from 'qrcode.vue';
import { ref } from 'vue';
import { useTatap } from '@/composables/useTatap';

const { getQrPayload, userId, userName } = useTatap();

const qrValue = getQrPayload();
const cardRef = ref<HTMLDivElement>();

function printCard() {
    window.print();
}

function downloadCard() {
    const card = cardRef.value;

    if (!card) {
        return;
    }

    const W = 1125;
    const H = Math.round(W / 1.586);
    const canvas = document.createElement('canvas');
    canvas.width = W;
    canvas.height = H;
    const ctx = canvas.getContext('2d');

    if (!ctx) {
        return;
    }

    // Card background gradient
    const grad = ctx.createLinearGradient(0, 0, W, H);
    grad.addColorStop(0, '#10B981');
    grad.addColorStop(0.5, '#059669');
    grad.addColorStop(1, '#047857');
    ctx.fillStyle = grad;
    roundRect(ctx, 0, 0, W, H, 32);
    ctx.fill();

    // Decorative circles
    ctx.fillStyle = 'rgba(255,255,255,0.06)';
    ctx.beginPath();
    ctx.arc(W + 60, -60, 180, 0, Math.PI * 2);
    ctx.fill();

    ctx.fillStyle = 'rgba(255,255,255,0.04)';
    ctx.beginPath();
    ctx.arc(-50, H + 40, 130, 0, Math.PI * 2);
    ctx.fill();

    // "tatap" wordmark
    ctx.fillStyle = 'rgba(255,255,255,0.9)';
    ctx.font = '800 32px Manrope, sans-serif';
    ctx.textAlign = 'right';
    ctx.fillText('tatap', W - 50, 55);

    // EMV chip
    drawChip(ctx, 50, 35);

    // QR code — draw the SVG from the DOM
    const qrSvg = card.querySelector('.cashless-card svg');

    if (qrSvg) {
        const svgData = new XMLSerializer().serializeToString(qrSvg);
        const img = new Image();

        img.onload = () => {
            // White QR background
            ctx.fillStyle = '#ffffff';
            roundRect(ctx, 50, H / 2 - 10, 160, 160, 14);
            ctx.fill();

            ctx.drawImage(img, 62, H / 2 + 2, 136, 136);

            // Tatap ID label + value
            ctx.fillStyle = 'rgba(255,255,255,0.4)';
            ctx.font = '500 16px Manrope, sans-serif';
            ctx.textAlign = 'left';
            ctx.fillText('TATAP ID', 230, H / 2 + 30);

            ctx.fillStyle = '#ffffff';
            ctx.font = '700 32px monospace';
            ctx.fillText(userId.value, 230, H / 2 + 70);

            // Card holder label + name
            ctx.fillStyle = 'rgba(255,255,255,0.4)';
            ctx.font = '500 16px Manrope, sans-serif';
            ctx.fillText('CARD HOLDER', 50, H - 40);

            ctx.fillStyle = '#ffffff';
            ctx.font = '600 28px Manrope, sans-serif';
            ctx.fillText(userName.value.toUpperCase(), 50, H - 12);

            // NFC icon (simple arcs)
            ctx.strokeStyle = 'rgba(255,255,255,0.4)';
            ctx.lineWidth = 2.5;
            ctx.lineCap = 'round';

            for (let i = 0; i < 3; i++) {
                ctx.beginPath();
                ctx.arc(W - 55, H - 30, 10 + i * 10, -0.8, 0.8);
                ctx.stroke();
            }

            // Download
            const url = canvas.toDataURL('image/png');
            const a = document.createElement('a');
            a.href = url;
            a.download = `tatap-card-${userId.value}.png`;
            a.click();
        };

        img.src = 'data:image/svg+xml;base64,' + btoa(svgData);
    }
}

function roundRect(
    ctx: CanvasRenderingContext2D,
    x: number,
    y: number,
    w: number,
    h: number,
    r: number,
) {
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.lineTo(x + w - r, y);
    ctx.quadraticCurveTo(x + w, y, x + w, y + r);
    ctx.lineTo(x + w, y + h - r);
    ctx.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
    ctx.lineTo(x + r, y + h);
    ctx.quadraticCurveTo(x, y + h, x, y + h - r);
    ctx.lineTo(x, y + r);
    ctx.quadraticCurveTo(x, y, x + r, y);
    ctx.closePath();
}

function drawChip(ctx: CanvasRenderingContext2D, x: number, y: number) {
    const w = 56;
    const h = 42;

    // Chip body
    const chipGrad = ctx.createLinearGradient(x, y, x + w, y + h);
    chipGrad.addColorStop(0, '#f5d77a');
    chipGrad.addColorStop(0.3, '#d4a843');
    chipGrad.addColorStop(0.5, '#f0d060');
    chipGrad.addColorStop(0.7, '#c99a2e');
    chipGrad.addColorStop(1, '#e8c84a');

    roundRect(ctx, x, y, w, h, 8);
    ctx.fillStyle = chipGrad;
    ctx.fill();

    // Chip lines
    ctx.strokeStyle = 'rgba(160,120,30,0.5)';
    ctx.lineWidth = 1;
    ctx.beginPath();
    ctx.moveTo(x + 8, y + h * 0.35);
    ctx.lineTo(x + w - 8, y + h * 0.35);
    ctx.stroke();

    ctx.beginPath();
    ctx.moveTo(x + 8, y + h * 0.55);
    ctx.lineTo(x + w * 0.7, y + h * 0.55);
    ctx.stroke();

    ctx.beginPath();
    ctx.moveTo(x + 8, y + h * 0.75);
    ctx.lineTo(x + w * 0.85, y + h * 0.75);
    ctx.stroke();
}
</script>

<template>
    <Head title="Profile" />

    <div class="space-y-6 px-5 pt-4 pb-4">
        <!-- User info -->
        <div class="flex items-center gap-4">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-gradient-to-br from-[#10B981] to-[#34D399] text-xl font-bold text-white shadow-[0_4px_12px_rgba(16,185,129,0.3)]">
                {{ userName.charAt(0) }}
            </div>
            <div>
                <p class="text-base font-bold text-[#1C1C1E]">{{ userName }}</p>
                <p class="font-mono text-sm font-medium text-[#10B981]">{{ userId }}</p>
            </div>
        </div>

        <!-- Physical Card -->
        <div class="space-y-3">
            <h2 class="text-sm font-semibold text-[#6B6D82]">Your Cashless Card</h2>

            <div
                ref="cardRef"
                class="cashless-card relative mx-auto overflow-hidden rounded-2xl text-white"
            >
                <!-- Background pattern -->
                <div class="absolute inset-0">
                    <div class="absolute inset-0 bg-gradient-to-br from-[#10B981] via-[#059669] to-[#047857]" />
                    <div class="absolute -right-16 -top-16 h-48 w-48 rounded-full bg-white/[0.06]" />
                    <div class="absolute -bottom-12 -left-12 h-36 w-36 rounded-full bg-white/[0.04]" />
                    <div class="absolute right-1/4 top-1/3 h-64 w-64 rounded-full bg-white/[0.03]" />
                    <!-- Grid pattern -->
                    <div class="absolute inset-0 opacity-[0.04]" style="background-image: url(&quot;data:image/svg+xml,%3Csvg width='40' height='40' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M0 0h40v40H0z' fill='none'/%3E%3Cpath d='M0 20h40M20 0v40' stroke='white' stroke-width='0.5'/%3E%3C/svg%3E&quot;); background-size: 40px 40px;" />
                </div>

                <div class="relative flex h-full flex-col justify-between p-5 sm:p-6">
                    <!-- Top row: chip + brand -->
                    <div class="flex items-start justify-between">
                        <!-- EMV Chip -->
                        <div class="chip mt-0.5">
                            <div class="chip-body">
                                <div class="chip-line" />
                                <div class="chip-line chip-line-2" />
                                <div class="chip-line chip-line-3" />
                            </div>
                        </div>

                        <p class="font-manrope text-lg font-extrabold tracking-tight text-white/90">
                            tatap
                        </p>
                    </div>

                    <!-- Middle: QR code -->
                    <div class="flex items-center gap-4">
                        <div class="rounded-lg bg-white p-2.5 shadow-[0_2px_8px_rgba(0,0,0,0.15)]">
                            <QrcodeVue
                                :value="qrValue"
                                :size="90"
                                level="H"
                                render-as="svg"
                                foreground="#1C1C1E"
                                background="white"
                            />
                        </div>
                        <div>
                            <p class="text-[9px] uppercase tracking-[0.2em] text-white/40">
                                Tatap ID
                            </p>
                            <p class="font-mono text-base font-bold tracking-wider">
                                {{ userId }}
                            </p>
                        </div>
                    </div>

                    <!-- Bottom row: name + contactless -->
                    <div class="flex items-end justify-between">
                        <div>
                            <p class="text-[9px] uppercase tracking-[0.2em] text-white/40">
                                Card Holder
                            </p>
                            <p class="text-sm font-semibold uppercase tracking-wide">
                                {{ userName }}
                            </p>
                        </div>
                        <!-- Contactless / NFC icon -->
                        <svg class="h-6 w-6 text-white/40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 18C10 14 10 10 6 6" />
                            <path d="M10 18C14 14 14 10 10 6" />
                            <path d="M14 18C18 14 18 10 14 6" />
                        </svg>
                    </div>
                </div>
            </div>

            <div class="flex gap-3">
                <button
                    type="button"
                    class="flex flex-1 items-center justify-center gap-2 rounded-xl bg-[#10B981] py-3 text-sm font-semibold text-white transition-all duration-200 shadow-[0_4px_12px_rgba(16,185,129,0.3)] hover:bg-[#059669] active:scale-[0.98]"
                    @click="printCard"
                >
                    <Printer class="h-4 w-4" />
                    Print Card
                </button>
                <button
                    type="button"
                    class="flex flex-1 items-center justify-center gap-2 rounded-xl border border-[#10B981]/20 bg-white py-3 text-sm font-semibold text-[#10B981] transition-all duration-200 hover:bg-[#10B981]/5 active:scale-[0.98]"
                    @click="downloadCard"
                >
                    <Download class="h-4 w-4" />
                    Download PNG
                </button>
            </div>
        </div>

        <!-- Menu items -->
        <div class="space-y-2">
            <button
                type="button"
                class="flex w-full items-center gap-3 rounded-2xl bg-[#F2F2F7] p-4 transition-all duration-200 hover:bg-gray-200 active:scale-[0.98]"
            >
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#10B981]/10">
                    <CreditCard class="h-5 w-5 text-[#10B981]" />
                </div>
                <div class="text-left">
                    <p class="text-sm font-semibold text-[#1C1C1E]">Linked Accounts</p>
                    <p class="text-[10px] text-gray-400">Manage payment channels</p>
                </div>
            </button>

            <button
                type="button"
                class="flex w-full items-center gap-3 rounded-2xl bg-[#F2F2F7] p-4 transition-all duration-200 hover:bg-gray-200 active:scale-[0.98]"
            >
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#10B981]/10">
                    <Shield class="h-5 w-5 text-[#10B981]" />
                </div>
                <div class="text-left">
                    <p class="text-sm font-semibold text-[#1C1C1E]">Security</p>
                    <p class="text-[10px] text-gray-400">PIN, 2FA, passkeys</p>
                </div>
            </button>

            <button
                type="button"
                class="flex w-full items-center gap-3 rounded-2xl bg-[#FEE2E2]/60 p-4 transition-all duration-200 hover:bg-red-100 active:scale-[0.98]"
            >
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-100">
                    <LogOut class="h-5 w-5 text-red-500" />
                </div>
                <div class="text-left">
                    <p class="text-sm font-semibold text-red-600">Log Out</p>
                    <p class="text-[10px] text-red-400">Sign out of your account</p>
                </div>
            </button>
        </div>
    </div>
</template>

<style scoped>
.cashless-card {
    width: 100%;
    max-width: 380px;
    aspect-ratio: 1.586 / 1;
    border-radius: 16px;
    box-shadow:
        0 8px 32px rgba(16, 185, 129, 0.35),
        0 2px 8px rgba(0, 0, 0, 0.08),
        inset 0 1px 0 rgba(255, 255, 255, 0.15);
}

.chip {
    width: 40px;
    height: 30px;
    border-radius: 6px;
    background: linear-gradient(135deg, #f5d77a 0%, #d4a843 30%, #f0d060 50%, #c99a2e 70%, #e8c84a 100%);
    box-shadow:
        inset 0 1px 2px rgba(255, 255, 255, 0.5),
        inset 0 -1px 2px rgba(0, 0, 0, 0.15),
        0 1px 3px rgba(0, 0, 0, 0.2);
    padding: 4px 3px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 3px;
}

.chip-line {
    height: 1px;
    background: rgba(160, 120, 30, 0.5);
    border-radius: 1px;
}

.chip-line-2 {
    width: 70%;
    margin-left: auto;
}

.chip-line-3 {
    width: 85%;
}

/* Print styles */
@media print {
    body * {
        visibility: hidden !important;
    }

    .cashless-card,
    .cashless-card * {
        visibility: visible !important;
    }

    .cashless-card {
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 85.6mm !important;
        max-width: none !important;
        height: 53.98mm !important;
        aspect-ratio: auto !important;
        border-radius: 3mm;
        box-shadow: none !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}
</style>
