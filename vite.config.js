import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';
import { transform } from 'lightningcss';

/**
 * The storefront is light only (owner, 2026-11-28), but TallStackUI's components carry dark: classes, so Tailwind
 * still writes their rules (about 40% of the CSS). This drops every selector that needs the `.dark` class before Vite
 * minifies and hashes the file. lightningcss comes with Vite.
 */
const containsDarkClass = (node) => {
    if (Array.isArray(node)) {
        return node.some(containsDarkClass);
    }

    if (node === null || typeof node !== 'object') {
        return false;
    }

    return (node.type === 'class' && node.name === 'dark') || Object.values(node).some(containsDarkClass);
};

const dropDarkRules = () => ({
    name: 'drop-dark-rules',
    apply: 'build',
    // After Tailwind (also "pre", listed before this) and before Vite minifies and hashes the file.
    enforce: 'pre',
    transform(code, id) {
        if (!id.split('?')[0].endsWith('.css')) {
            return null;
        }

        const result = transform({
            filename: id,
            code: Buffer.from(code),
            visitor: {
                Rule: {
                    style(rule) {
                        const selectors = rule.value.selectors.filter((selector) => !containsDarkClass(selector));

                        if (selectors.length === rule.value.selectors.length) {
                            return undefined;
                        }

                        if (selectors.length === 0) {
                            return [];
                        }

                        rule.value.selectors = selectors;

                        return rule;
                    },
                },
            },
        });

        return { code: result.code.toString(), map: null };
    },
});

/**
 * The fonts plugin writes a separate @font-face for each .woff2 and its .woff twin with the same range, so browsers
 * download both (GTmetrix / PageSpeed, 2026-11-29: about 95 KB more, and the late .woff files held back the mobile
 * LCP text). Every browser the shop supports reads WOFF2, so this drops the .woff faces and files from the build.
 */
const woffFace = /@font-face\s*\{[^}]*format\("woff"\)[^}]*\}\s*/g;

const dropWoffFonts = () => ({
    name: 'drop-woff-fonts',
    apply: 'build',
    enforce: 'post',
    generateBundle(options, bundle) {
        for (const [fileName, asset] of Object.entries(bundle)) {
            if (asset.type !== 'asset') {
                continue;
            }

            if (fileName.endsWith('.woff')) {
                delete bundle[fileName];
            } else if (fileName === 'fonts-manifest.json') {
                const manifest = JSON.parse(asset.source.toString());

                for (const [alias, css] of Object.entries(manifest.style.familyStyles)) {
                    manifest.style.familyStyles[alias] = css.replace(woffFace, '');
                }

                for (const family of Object.values(manifest.families)) {
                    for (const variant of Object.values(family.variants)) {
                        variant.files = variant.files.filter((file) => file.format !== 'woff');
                    }
                }

                asset.source = JSON.stringify(manifest, null, 2);
            } else if (/(^|\/)fonts-[^/]*\.css$/.test(fileName)) {
                asset.source = asset.source.toString().replace(woffFace, '');
            }
        }
    },
});

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                // Self-hosted at build time (roadmap B4): Persian + Latin glyphs only, preload the two main weights.
                bunny('Vazirmatn', {
                    weights: [400, 500, 700],
                    subsets: ['arabic', 'latin'],
                    preload: [{ weight: 400 }, { weight: 700 }],
                    // Metric-matched fallbacks need the extra "fontaine" package; swap + preload is enough here.
                    optimizedFallbacks: false,
                }),
            ],
        }),
        tailwindcss(),
        dropDarkRules(),
        // Listed after laravel(), so it runs once the fonts plugin has emitted its CSS and manifest.
        dropWoffFonts(),
    ],
    server: {
        // Listen on all interfaces so the dev server is reachable from the app container's published port.
        host: '0.0.0.0',
        port: 5173,
        strictPort: true,
        hmr: {
            host: 'localhost',
        },
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
