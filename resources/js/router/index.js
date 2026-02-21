import { createRouter, createWebHistory } from 'vue-router';
import LoginView from '@/views/LoginView.vue';
import CreateRequestView from '@/views/CreateRequestView.vue';
import DispatcherView from '@/views/DispatcherView.vue';
import MasterView from '@/views/MasterView.vue';

const routes = [
    {
        path: '/login',
        component: LoginView,
        meta: { requiresGuest: true }, // только для неавторизованных
    },
    {
        path: '/create',
        component: CreateRequestView,
        // Публичная страница — доступна всем
    },
    {
        path: '/dispatcher',
        component: DispatcherView,
        meta: { requiresAuth: true, role: 'dispatcher' },
    },
    {
        path: '/master',
        component: MasterView,
        meta: { requiresAuth: true, role: 'master' },
    },
    {
        // Главная страница — перенаправляем на логин
        path: '/',
        redirect: '/login',
    },
    {
        // Любой несуществующий маршрут — на логин
        path: '/:pathMatch(.*)*',
        redirect: '/login',
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

// Навигационный охранник — выполняется перед каждым переходом
router.beforeEach((to, from, next) => {
    const token = localStorage.getItem('token');
    const user = JSON.parse(localStorage.getItem('user') || 'null');

    // Если страница требует авторизации и токена нет — на логин
    if (to.meta.requiresAuth && !token) {
        return next('/login');
    }

    // Если страница требует определённой роли — проверяем
    if (to.meta.role && user?.role !== to.meta.role) {
        // Перенаправляем на правильную панель
        if (user?.role === 'dispatcher') return next('/dispatcher');
        if (user?.role === 'master') return next('/master');
        return next('/login');
    }

    // Если авторизованный идёт на /login — отправляем в его панель
    if (to.meta.requiresGuest && token) {
        if (user?.role === 'dispatcher') return next('/dispatcher');
        if (user?.role === 'master') return next('/master');
    }

    next();
});

export default router;
