import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";

export default defineConfig({
    publicDir: false, // ✅ fix utama
    plugins: [
        laravel({
            input: [
                "resources/css/filament/admin/theme.css",
                "resources/css/app.css",
                "resources/js/app.js",
            ],
            refresh: true,
        }),
    ],
    build: {
        manifest: true,
        outDir: "public/build", // ✅ Laravel cari di sini
        emptyOutDir: true,
    },
    cacheDir: "node_modules/.vite", // ✅ opsional, gak nyampur ke public
});
