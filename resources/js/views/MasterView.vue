<template>
  <div>
    <h1>Мои заявки</h1>

    <div class="toolbar">
      <button class="btn-primary" @click="loadRequests">🔄 Обновить</button>
    </div>

    <p v-if="loading">Загрузка...</p>

    <div v-if="message" :class="messageType === 'success' ? 'alert-success' : 'alert-error'">
      {{ message }}
    </div>

    <p v-if="!loading && requests.length === 0">
      Нет заявок. Диспетчер назначит вам заявки.
    </p>

    <table v-if="requests.length > 0">
      <thead>
        <tr>
          <th>ID</th>
          <th>Клиент</th>
          <th>Телефон</th>
          <th>Адрес</th>
          <th>Проблема</th>
          <th>Статус</th>
          <th>Обновлена</th>
          <th>Действия</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="req in requests" :key="req.id">
          <td>{{ req.id }}</td>
          <td>{{ req.clientName }}</td>
          <td>{{ req.phone }}</td>
          <td>{{ req.address }}</td>
          <td>{{ req.problemText }}</td>
          <td>
            <span :class="'status-' + req.status">{{ statusLabel(req.status) }}</span>
          </td>
          <td>{{ formatDate(req.updated_at) }}</td>
          <td class="actions-cell">
            <!-- Взять в работу -->
            <button
              v-if="req.status === 'assigned'"
              class="btn-primary"
              :disabled="actionLoading[req.id]"
              @click="takeRequest(req.id)"
            >
              {{ actionLoading[req.id] ? '...' : 'Взять в работу' }}
            </button>

            <!-- Завершить -->
            <button
              v-if="req.status === 'in_progress'"
              class="btn-success"
              :disabled="actionLoading[req.id]"
              @click="doneRequest(req.id)"
            >
              {{ actionLoading[req.id] ? '...' : 'Завершить' }}
            </button>

            <!-- Завершённые и отменённые — нет кнопок -->
            <span v-if="['done', 'canceled'].includes(req.status)" style="color:#aaa; font-size:13px">
              Нет действий
            </span>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue';
import requestsApi from '@/api/requests.js';

const requests = ref([]);
const loading = ref(false);
const message = ref('');
const messageType = ref('success');
const actionLoading = reactive({});

async function loadRequests() {
  loading.value = true;
  message.value = '';
  try {
    const response = await requestsApi.myRequests();
    requests.value = response.data;
  } catch (e) {
    showMessage('Ошибка загрузки заявок', 'error');
  } finally {
    loading.value = false;
  }
}

async function takeRequest(requestId) {
  actionLoading[requestId] = true;
  try {
    await requestsApi.take(requestId);
    showMessage('Заявка взята в работу!', 'success');
    await loadRequests();
  } catch (e) {
    // 409 — заявка уже взята (гонка)
    if (e.response?.status === 409) {
      showMessage('Заявка уже недоступна (возможно, уже взята)', 'error');
    } else {
      showMessage(e.response?.data?.message || 'Ошибка', 'error');
    }
    await loadRequests(); // обновляем список в любом случае
  } finally {
    actionLoading[requestId] = false;
  }
}

async function doneRequest(requestId) {
  actionLoading[requestId] = true;
  try {
    await requestsApi.done(requestId);
    showMessage('Заявка завершена!', 'success');
    await loadRequests();
  } catch (e) {
    showMessage(e.response?.data?.message || 'Ошибка', 'error');
  } finally {
    actionLoading[requestId] = false;
  }
}

function showMessage(text, type = 'success') {
  message.value = text;
  messageType.value = type;
  setTimeout(() => { message.value = ''; }, 4000);
}

function statusLabel(status) {
  const labels = {
    new: 'Новая',
    assigned: 'Назначена',
    in_progress: 'В работе',
    done: 'Завершена',
    canceled: 'Отменена',
  };
  return labels[status] || status;
}

function formatDate(dateStr) {
  if (!dateStr) return '—';
  return new Date(dateStr).toLocaleString('ru-RU');
}

onMounted(loadRequests);
</script>

<style scoped>
h1 { margin-bottom: 20px; }
.toolbar { margin-bottom: 20px; }
.actions-cell { min-width: 140px; }
</style>
