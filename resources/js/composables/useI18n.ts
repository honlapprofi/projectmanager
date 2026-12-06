import { hu } from '@/i18n/hu';

/**
 * Egyszerű, függőség nélküli fordítási réteg. Új nyelv: i18n/<kód>.ts
 * ugyanazzal a kulcsszerkezettel, és felvétel a `locales` objektumba.
 */
type Messages = { [key: string]: string | Messages };

const locales: Record<string, Messages> = { hu };
const activeLocale = 'hu';

function lookup(messages: Messages, key: string): string | undefined {
    let node: string | Messages | undefined = messages;

    for (const part of key.split('.')) {
        if (node === undefined || typeof node === 'string') {
            return undefined;
        }

        node = node[part];
    }

    return typeof node === 'string' ? node : undefined;
}

export function t(
    key: string,
    replacements: Record<string, string | number> = {},
): string {
    const message = lookup(locales[activeLocale] ?? hu, key);

    if (message === undefined) {
        if (import.meta.env.DEV) {
            console.warn(`[i18n] Hiányzó fordítás: ${key}`);
        }

        return key;
    }

    return Object.entries(replacements).reduce(
        (text, [name, value]) => text.replaceAll(`:${name}`, String(value)),
        message,
    );
}

export function useI18n(): { t: typeof t } {
    return { t };
}
