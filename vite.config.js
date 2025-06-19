import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";

export default defineConfig({
    plugins: [
        laravel({
            input: [
                "resources/css/filament/admin/theme.css",
                "resources/js/app.js",
                "resources/css/app.css",
            ],
            refresh: true,
        }),
    ],
    build: {
        manifest: true,
        outDir: "public/build",
        emptyOutDir: true,
    },
    publicDir: false,
    // atur biar bisa kebaca
});
