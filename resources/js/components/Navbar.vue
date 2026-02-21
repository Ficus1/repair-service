<template>
  <nav class="navbar">
    <div class="navbar-brand">🔧 Ремонтная служба</div>

    <div class="navbar-links">
      <!-- Ссылки для диспетчера -->
      <template v-if="authStore.isDispatcher">
        <RouterLink to="/dispatcher">Заявки</RouterLink>
      </template>

      <!-- Ссылки для мастера -->
      <template v-if="authStore.isMaster">
        <RouterLink to="/master">Мои заявки</RouterLink>
      </template>

      <!-- Создать заявку доступно всем -->
      <RouterLink to="/create">Новая заявка</RouterLink>
    </div>

    <div class="navbar-user">
      <span>{{ authStore.user?.name }} ({{ authStore.user?.role }})</span>
      <button @click="authStore.logout()" class="btn-danger">Выйти</button>
    </div>
  </nav>
</template>

<script setup>
import { RouterLink } from 'vue-router';
import { useAuthStore } from '@/store/auth.js';

const authStore = useAuthStore();
</script>

<style scoped>
.navbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 12px 24px;
  background: #2c3e50;
  color: white;
  box-shadow: 0 2px 4px rgba(0,0,0,0.2);
}

.navbar-brand {
  font-size: 18px;
  font-weight: bold;
}

.navbar-links {
  display: flex;
  gap: 16px;
}

.navbar-links a {
  color: #ecf0f1;
  text-decoration: none;
  padding: 4px 8px;
  border-radius: 4px;
}

.navbar-links a:hover,
.navbar-links a.router-link-active {
  background: rgba(255,255,255,0.15);
}

.navbar-user {
  display: flex;
  align-items: center;
  gap: 12px;
  font-size: 14px;
}
</style>
