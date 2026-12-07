import type { HLJSApi, LanguageFn } from 'highlight.js';

/**
 * Szintaxiskiemelés highlight.js-szel, igény szerint betöltve: csak a
 * Saját kódjaim oldalon, és csak a ténylegesen használt nyelvek töltődnek le.
 * A kimenet a highlight.js által escape-elt HTML, így v-html-lel biztonságos.
 */
type Loader = () => Promise<{ default: LanguageFn }>;

const loaders: Record<string, Loader> = {
    apache: () => import('highlight.js/lib/languages/apache'),
    bash: () => import('highlight.js/lib/languages/bash'),
    c: () => import('highlight.js/lib/languages/c'),
    cpp: () => import('highlight.js/lib/languages/cpp'),
    csharp: () => import('highlight.js/lib/languages/csharp'),
    css: () => import('highlight.js/lib/languages/css'),
    dart: () => import('highlight.js/lib/languages/dart'),
    diff: () => import('highlight.js/lib/languages/diff'),
    dockerfile: () => import('highlight.js/lib/languages/dockerfile'),
    go: () => import('highlight.js/lib/languages/go'),
    graphql: () => import('highlight.js/lib/languages/graphql'),
    ini: () => import('highlight.js/lib/languages/ini'),
    java: () => import('highlight.js/lib/languages/java'),
    javascript: () => import('highlight.js/lib/languages/javascript'),
    json: () => import('highlight.js/lib/languages/json'),
    kotlin: () => import('highlight.js/lib/languages/kotlin'),
    less: () => import('highlight.js/lib/languages/less'),
    lua: () => import('highlight.js/lib/languages/lua'),
    makefile: () => import('highlight.js/lib/languages/makefile'),
    markdown: () => import('highlight.js/lib/languages/markdown'),
    nginx: () => import('highlight.js/lib/languages/nginx'),
    objectivec: () => import('highlight.js/lib/languages/objectivec'),
    perl: () => import('highlight.js/lib/languages/perl'),
    php: () => import('highlight.js/lib/languages/php'),
    powershell: () => import('highlight.js/lib/languages/powershell'),
    python: () => import('highlight.js/lib/languages/python'),
    r: () => import('highlight.js/lib/languages/r'),
    ruby: () => import('highlight.js/lib/languages/ruby'),
    rust: () => import('highlight.js/lib/languages/rust'),
    scss: () => import('highlight.js/lib/languages/scss'),
    sql: () => import('highlight.js/lib/languages/sql'),
    swift: () => import('highlight.js/lib/languages/swift'),
    twig: () => import('highlight.js/lib/languages/twig'),
    typescript: () => import('highlight.js/lib/languages/typescript'),
    xml: () => import('highlight.js/lib/languages/xml'),
    yaml: () => import('highlight.js/lib/languages/yaml'),
};

/** Nyelvek, amelyeket egy rokon nyelv kiemelőjével jelenítünk meg. */
const aliases: Record<string, string> = {
    html: 'xml',
    vue: 'xml',
};

let core: Promise<HLJSApi> | null = null;
const registered = new Set<string>();

function loadCore(): Promise<HLJSApi> {
    core ??= import('highlight.js/lib/core').then((m) => m.default);

    return core;
}

export async function highlightCode(
    code: string,
    language: string,
): Promise<string | null> {
    const name = aliases[language] ?? language;
    const loader = loaders[name];

    if (!loader) {
        return null;
    }

    const hljs = await loadCore();

    if (!registered.has(name)) {
        hljs.registerLanguage(name, (await loader()).default);
        registered.add(name);
    }

    return hljs.highlight(code, { language: name, ignoreIllegals: true }).value;
}
