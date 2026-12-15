import { defineConfig, loadEnv } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import os from 'node:os';

/**
 * Prefer an explicit VITE_DEV_HOST, else the first private LAN IPv4, else localhost.
 * Phones on the same Wi‑Fi need the LAN address — emcainvitation.test does not resolve there.
 */
const lanHost = () => {
    const fromEnv = process.env.VITE_DEV_HOST?.trim();

    if (fromEnv) {
        return fromEnv;
    }

    for (const entries of Object.values(os.networkInterfaces())) {
        for (const net of entries ?? []) {
            if ((net.family === 'IPv4' || net.family === 4) && ! net.internal) {
                return net.address;
            }
        }
    }

    return 'localhost';
};

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), '');
    const host = env.VITE_DEV_HOST?.trim() || lanHost();

    return {
        plugins: [
            laravel({
                input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/emca-swal.js'],
                refresh: true,
            }),
            tailwindcss(),
        ],
        server: {
            host: true,
            port: 5173,
            strictPort: true,
            hmr: {
                host,
            },
            watch: {
                ignored: ['**/storage/framework/views/**'],
            },
        },
    };
});
