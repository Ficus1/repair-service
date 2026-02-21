<template>
  <div>
    <!-- Показываем навбар только если пользователь авторизован -->
    <Navbar v-if="authStore.token" />

    <!-- Здесь Vue Router будет отрисовывать текущую страницу -->
    <main class="container">
      <RouterView />
    </main>
  </div>
</template>

<script setup>
import { RouterView } from 'vue-router';
import Navbar from '@/components/Navbar.vue';
import { useAuthStore } from '@/store/auth.js';

const authStore = useAuthStore();
</script>

<style>
/* Глобальные стили */
* {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
}

body {
  font-family: Arial, sans-serif;
  background: #f5f5f5;
  color: #333;
}

.container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 20px;
}

/* Стили для кнопок */
button {
  padding: 6px 14px;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 14px;
}

button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.btn-primary { background: #3498db; color: white; }
.btn-danger  { background: #e74c3c; color: white; }
.btn-success { background: #2ecc71; color: white; }
.btn-warning { background: #f39c12; color: white; }

/* Сообщения */
.alert-success {
  background: #d4edda;
  color: #155724;
  padding: 10px 16px;
  border-radius: 4px;
  margin-bottom: 16px;
}

.alert-error {
  background: #f8d7da;
  color: #721c24;
  padding: 10px 16px;
  border-radius: 4px;
  margin-bottom: 16px;
}

/* Таблица */
table {
  width: 100%;
  border-collapse: collapse;
  background: white;
  border-radius: 8px;
  overflow: hidden;
  box-shadow: 0 1px 4px rgba(0,0,0,0.1);
}

th, td {
  padding: 12px 16px;
  text-align: left;
  border-bottom: 1px solid #eee;
}

th {
  background: #2c3e50;
  color: white;
  font-weight: 600;
}

tr:last-child td {
  border-bottom: none;
}

tr:hover td {
  background: #f9f9f9;
}

/* Статусы заявок */
.status-new         { color: #3498db; font-weight: bold; }
.status-assigned    { color: #f39c12; font-weight: bold; }
.status-in_progress { color: #9b59b6; font-weight: bold; }
.status-done        { color: #2ecc71; font-weight: bold; }
.status-canceled    { color: #e74c3c; font-weight: bold; }
</style>
