import { formatBytes } from '@/composables/useFormat';
import { t } from '@/composables/useI18n';
import type { AttachmentRules } from '@/types';

/** A fajlvalaszto accept erteke. */
export function acceptedTypes(rules: AttachmentRules): string {
    return rules.extensions.map((ext) => `.${ext}`).join(',');
}

/** Feltoltes elotti ellenorzes; a szerver ugyanezt ujra ellenorzi. */
export function validateFiles(files: File[], rules: AttachmentRules): string[] {
    const problems: string[] = [];

    if (files.length > rules.max_files) {
        problems.push(t('attachments.too_many', { count: rules.max_files }));
    }

    for (const file of files) {
        const ext = file.name.split('.').pop()?.toLowerCase() ?? '';

        if (!rules.extensions.includes(ext)) {
            problems.push(t('attachments.bad_type', { name: file.name }));
        } else if (file.size > rules.max_kb * 1024) {
            problems.push(
                t('attachments.too_large', {
                    name: file.name,
                    max: formatBytes(rules.max_kb * 1024),
                }),
            );
        }
    }

    return problems;
}
