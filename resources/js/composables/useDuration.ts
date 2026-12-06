import { onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * Időtartam formázása: 1:05:09 (óra:perc:mp) vagy rövid alak: 1 ó 5 p.
 */
export function formatClock(totalSeconds: number): string {
    const s = Math.max(0, Math.floor(totalSeconds));
    const h = Math.floor(s / 3600);
    const m = Math.floor((s % 3600) / 60);
    const sec = s % 60;
    const pad = (n: number) => String(n).padStart(2, '0');

    return `${h}:${pad(m)}:${pad(sec)}`;
}

export function formatDuration(totalSeconds: number): string {
    const minutes = Math.round(Math.max(0, totalSeconds) / 60);
    const h = Math.floor(minutes / 60);
    const m = minutes % 60;

    if (h === 0) {
        return `${m} p`;
    }

    return m === 0 ? `${h} ó` : `${h} ó ${m} p`;
}

/**
 * Másodpercenként frissülő „most” időbélyeg a futó számlálókhoz.
 */
export function useNow() {
    const now = ref(Date.now());
    let timer: ReturnType<typeof setInterval> | undefined;

    onMounted(() => {
        timer = setInterval(() => (now.value = Date.now()), 1000);
    });
    onBeforeUnmount(() => clearInterval(timer));

    return now;
}
