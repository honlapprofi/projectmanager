import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted } from 'vue';

/**
 * Friss adatok, amikor a felhasznalo visszater az oldalra: masik bongeszolaprol,
 * vagy a Vissza gombbal (ekkor az Inertia az elozmenyekben tarolt, regi adatot
 * mutatja). Csak a megadott propok toltodnek ujra, a szurok es a megnyitott
 * urlapok megmaradnak.
 */
export function useFreshOnReturn(only: string[]): void {
    let stopNavigate: (() => void) | undefined;

    function refresh(): void {
        router.reload({
            only,
            // Hatterfrissites: hiba eseten marad a korabbi tartalom, nincs hibaablak.
            onHttpException: () => false,
            onNetworkError: () => false,
        });
    }

    function onVisibilityChange(): void {
        if (document.visibilityState === 'visible') {
            refresh();
        }
    }

    onMounted(() => {
        document.addEventListener('visibilitychange', onVisibilityChange);
        stopNavigate = router.on('navigate', (event) => {
            if (event.detail.type === 'history') {
                refresh();
            }
        });
    });

    onBeforeUnmount(() => {
        document.removeEventListener('visibilitychange', onVisibilityChange);
        stopNavigate?.();
    });
}
