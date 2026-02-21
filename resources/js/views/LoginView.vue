<template>
  <div class="login-wrapper">
    <div class="login-card">
      <h1>🔧 Ремонтная служба</h1>
      <h2>Вход в систему</h2>

      <!-- Сообщение об ошибке -->
      <div v-if="authStore.error" class="alert-error">
        {{ authStore.error }}
      </div>

      <form @submit.prevent="handleLogin">
        <div class="form-group">
          <label>Email</label>
          <input
            v-model="email"
            type="email"
            placeholder="dispatcher@test.com"
            required
            autocomplete="email"
          />
        </div>

        <div class="form-group">
          <label>Пароль</label>
          <input
            v-model="password"
            type="password"
            placeholder="password"
            required
            autocomplete="current-password"
          />
        </div>

        <button
          type="submit"
          class="btn-primary"
          :disabled="authStore.loading"
        >
          {{ authStore.loading ? 'Вход...' : 'Войти' }}
        </button>
      </form>

      <!-- Подсказка с тестовыми данными -->
      <div class="hint">
        <p><strong>Тестовые пользователи:</strong></p>
        <p>Диспетчер: dispatcher@test.com</p>
        <p>Мастер 1: master1@test.com</p>
        <p>Мастер 2: master2@test.com</p>
        <p>Пароль для всех: <code>password</code></p>
      </div>

      <!-- Ссылка на публичную форму -->
      <p class="public-link">
        <RouterLink to="/create">Подать заявку без входа →</RouterLink>
      </p>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { RouterLink } from 'vue-router';
import { useAuthStore } from '@/store/auth.js';

const authStore = useAuthStore();
const email = ref('');
const password = ref('');

async function handleLogin() {
  await authStore.login(email.value, password.value);
}
</script>

<style scoped>
.login-wrapper {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #f0f2f5;
}

.login-card {
  background: white;
  padding: 40px;
  border-radius: 12px;
  box-shadow: 0 4px 16px rgba(0,0,0,0.12);
  width: 100%;
  max-width: 420px;
}

h1 { font-size: 24px; text-align: center; margin-bottom: 4px; }
h2 { font-size: 16px; color: #666; text-align: center; margin-bottom: 24px; }

.form-group {
  margin-bottom: 16px;
}

.form-group label {
  display: block;
  margin-bottom: 6px;
  font-size: 14px;
  color: #555;
}

.form-group input {
  width: 100%;
  padding: 10px 12px;
  border: 1px solid #ddd;
  border-radius: 6px;
  font-size: 14px;
}

.form-group input:focus {
  outline: none;
  border-color: #3498db;
  box-shadow: 0 0 0 2px rgba(52,152,219,0.2);
}

button[type="submit"] {
  width: 100%;
  padding: 12px;
  font-size: 15px;
  margin-top: 8px;
}

.hint {
  margin-top: 24px;
  padding: 12px;
  background: #f8f9fa;
  border-radius: 6px;
  font-size: 13px;
  color: #666;
  line-height: 1.7;
}

.hint code {
  background: #e9ecef;
  padding: 2px 6px;
  border-radius: 3px;
}

.public-link {
  text-align: center;
  margin-top: 16px;
  font-size: 14px;
}
</style>
