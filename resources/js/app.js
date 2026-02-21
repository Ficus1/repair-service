import './bootstrap';
import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import router from './router/index.js';
import axios from 'axios';

// Настраиваем axios глобально
// Все запросы будут идти с этим заголовком — Laravel понимает что нужен JSON
axios.defaults.headers.common['Accept'] = 'application/json';
axios.defaults.headers.common['Content-Type'] = 'application/json';

// Если токен уже есть в localStorage (пользователь уже входил) — подставляем его
const token = localStorage.getItem('token');
if (token) {
    axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;
}

// Создаём Vue приложение
const app = createApp(App);

// Подключаем Pinia (управление состоянием)
app.use(createPinia());

// Подключаем Vue Router (навигация между страницами)
app.use(router);

// Монтируем приложение в div#app из resources/views/app.blade.php
app.mount('#app');
