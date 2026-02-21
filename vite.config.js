import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import { resolve } from 'path';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/app.js'],
            refresh: true, // автоматически обновляет страницу при изменении PHP/Blade файлов
        }),
        vue(),
    ],
    resolve: {
        alias: {
            // @ будет означать папку resources/js
            // можно писать import X from '@/views/LoginView.vue' вместо '../views/LoginView.vue'
            '@': resolve(__dirname, 'resources/js'),
        },
    },
});
