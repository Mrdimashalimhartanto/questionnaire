import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";

export default defineConfig({
    plugins: [
        laravel({
            input: [
                "resources/css/filament/admin/theme.css",
                "resources/css/app.css", // ✅ tambahkan ini untuk styling
                "resources/js/app.js",
            ],
            refresh: true,
        }),
    ],
    build: {
        manifest: true,
        outDir: "public/build",
        emptyOutDir: true,
    },
});
