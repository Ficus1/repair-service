import { defineStore } from 'pinia';
import axios from 'axios';
import router from '@/router/index.js';

export const useAuthStore = defineStore('auth', {
    // state — данные хранилища (как data() в компоненте)
    state: () => ({
        token: localStorage.getItem('token') || null,
        user: JSON.parse(localStorage.getItem('user') || 'null'),
        loading: false,
        error: null,
    }),

    // getters — вычисляемые значения (как computed)
    getters: {
        isLoggedIn: (state) => !!state.token,
        isDispatcher: (state) => state.user?.role === 'dispatcher',
        isMaster: (state) => state.user?.role === 'master',
    },

    // actions — методы (как methods в компоненте)
    actions: {
        async login(email, password) {
            this.loading = true;
            this.error = null;

            try {
                const response = await axios.post('/api/login', { email, password });

                const { token, user } = response.data;

                // Сохраняем в состоянии
                this.token = token;
                this.user = user;

                // Сохраняем в localStorage чтобы не разлогинивало при перезагрузке
                localStorage.setItem('token', token);
                localStorage.setItem('user', JSON.stringify(user));

                // Добавляем токен в заголовки всех будущих axios запросов
                axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;

                // Перенаправляем на нужную панель в зависимости от роли
                if (user.role === 'dispatcher') {
                    router.push('/dispatcher');
                } else if (user.role === 'master') {
                    router.push('/master');
                }

            } catch (error) {
                // Показываем сообщение об ошибке из ответа сервера
                this.error = error.response?.data?.message || 'Ошибка входа';
            } finally {
                this.loading = false;
            }
        },

        async logout() {
            try {
                // Говорим серверу удалить токен
                await axios.post('/api/logout');
            } catch (e) {
                // Даже если запрос не прошёл — всё равно разлогиниваем локально
            }

            // Очищаем всё
            this.token = null;
            this.user = null;
            localStorage.removeItem('token');
            localStorage.removeItem('user');
            delete axios.defaults.headers.common['Authorization'];

            router.push('/login');
        },
    },
});
