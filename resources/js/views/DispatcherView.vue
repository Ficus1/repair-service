<template>
  <div>
    <h1>Панель диспетчера</h1>

    <!-- Фильтр по статусу -->
    <div class="toolbar">
      <label>Фильтр по статусу:</label>
      <select v-model="filterStatus" @change="loadRequests">
        <option value="">Все заявки</option>
        <option value="new">Новые</option>
        <option value="assigned">Назначены</option>
        <option value="in_progress">В работе</option>
        <option value="done">Завершены</option>
        <option value="canceled">Отменены</option>
      </select>

      <button class="btn-primary" @click="loadRequests">🔄 Обновить</button>
    </div>

    <!-- Индикатор загрузки -->
    <p v-if="loading">Загрузка...</p>

    <!-- Сообщение об успехе/ошибке -->
    <div v-if="message" :class="messageType === 'success' ? 'alert-success' : 'alert-error'">
      {{ message }}
    </div>

    <!-- Нет заявок -->
    <p v-if="!loading && requests.length === 0">Заявок нет.</p>

    <!-- Таблица заявок -->
    <table v-if="requests.length > 0">
      <thead>
        <tr>
          <th>ID</th>
          <th>Клиент</th>
          <th>Телефон</th>
          <th>Адрес</th>
          <th>Проблема</th>
          <th>Статус</th>
          <th>Мастер</th>
          <th>Создана</th>
          <th>Действия</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="req in requests" :key="req.id">
          <td>{{ req.id }}</td>
          <td>{{ req.clientName }}</td>
          <td>{{ req.phone }}</td>
          <td>{{ req.address }}</td>
          <td class="problem-cell">{{ req.problemText }}</td>
          <td>
            <span :class="'status-' + req.status">{{ statusLabel(req.status) }}</span>
          </td>
          <td>{{ req.master?.name || '—' }}</td>
          <td>{{ formatDate(req.created_at) }}</td>
          <td class="actions-cell">
            <!-- Назначить мастера — только для новых заявок -->
            <div v-if="req.status === 'new'" class="assign-block">
              <select v-model="selectedMasters[req.id]">
                <option value="">Выбрать мастера</option>
                <option v-for="m in masters" :key="m.id" :value="m.id">
                  {{ m.name }}
                </option>
              </select>
              <button
                class="btn-primary"
                :disabled="!selectedMasters[req.id] || actionLoading[req.id]"
                @click="assignMaster(req.id)"
              >
                Назначить
              </button>
            </div>

            <!-- Отменить — для любых кроме done и canceled -->
            <button
              v-if="!['done', 'canceled'].includes(req.status)"
              class="btn-danger"
              :disabled="actionLoading[req.id]"
              @click="cancelRequest(req.id)"
            >
              Отменить
            </button>

            <!-- История -->
            <button class="btn-warning" @click="showLogs(req.id)">
              История
            </button>
          </td>
        </tr>
      </tbody>
    </table>

    <!-- Модальное окно с историей -->
    <div v-if="logsModal.show" class="modal-overlay" @click.self="logsModal.show = false">
      <div class="modal">
        <h3>История заявки #{{ logsModal.requestId }}</h3>
        <table>
          <thead>
            <tr><th>Время</th><th>Действие</th><th>Кто</th></tr>
          </thead>
          <tbody>
            <tr v-for="log in logsModal.logs" :key="log.id">
              <td>{{ formatDate(log.created_at) }}</td>
              <td>{{ actionLabel(log.action) }}</td>
              <td>{{ log.user?.name || 'Система' }}</td>
            </tr>
          </tbody>
        </table>
        <button class="btn-primary" style="margin-top:16px" @click="logsModal.show = false">
          Закрыть
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue';
import requestsApi from '@/api/requests.js';
import usersApi from '@/api/users.js';

const requests = ref([]);
const masters = ref([]);
const loading = ref(false);
const filterStatus = ref('');
const message = ref('');
const messageType = ref('success');

// Для каждой заявки храним выбранного мастера
const selectedMasters = reactive({});

// Для каждой заявки — индикатор загрузки кнопок
const actionLoading = reactive({});

// Модалка с историей
const logsModal = reactive({
  show: false,
  requestId: null,
  logs: [],
});

// Загрузить заявки
async function loadRequests() {
  loading.value = true;
  message.value = '';
  try {
    const response = await requestsApi.getAll(filterStatus.value);
    requests.value = response.data;
  } catch (e) {
    showMessage('Ошибка загрузки заявок', 'error');
  } finally {
    loading.value = false;
  }
}

// Загрузить список мастеров
async function loadMasters() {
  try {
    const response = await usersApi.getMasters();
    masters.value = response.data;
  } catch (e) {
    console.error('Не удалось загрузить мастеров');
  }
}

// Назначить мастера
async function assignMaster(requestId) {
  actionLoading[requestId] = true;
  try {
    await requestsApi.assign(requestId, selectedMasters[requestId]);
    showMessage('Мастер назначен', 'success');
    await loadRequests();
  } catch (e) {
    showMessage(e.response?.data?.message || 'Ошибка', 'error');
  } finally {
    actionLoading[requestId] = false;
  }
}

// Отменить заявку
async function cancelRequest(requestId) {
  if (!confirm('Вы уверены что хотите отменить заявку?')) return;

  actionLoading[requestId] = true;
  try {
    await requestsApi.cancel(requestId);
    showMessage('Заявка отменена', 'success');
    await loadRequests();
  } catch (e) {
    showMessage(e.response?.data?.message || 'Ошибка', 'error');
  } finally {
    actionLoading[requestId] = false;
  }
}

// Показать историю
async function showLogs(requestId) {
  try {
    const response = await requestsApi.getLogs(requestId);
    logsModal.requestId = requestId;
    logsModal.logs = response.data;
    logsModal.show = true;
  } catch (e) {
    showMessage('Не удалось загрузить историю', 'error');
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

function actionLabel(action) {
  const labels = {
    created: 'Создана',
    assigned: 'Назначен мастер',
    canceled: 'Отменена',
    taken_in_progress: 'Взята в работу',
    done: 'Завершена',
  };
  return labels[action] || action;
}

function formatDate(dateStr) {
  if (!dateStr) return '—';
  return new Date(dateStr).toLocaleString('ru-RU');
}

// При загрузке компонента сразу загружаем данные
onMounted(() => {
  loadRequests();
  loadMasters();
});
</script>

<style scoped>
h1 { margin-bottom: 20px; }

.toolbar {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 20px;
  flex-wrap: wrap;
}

.toolbar label { font-weight: 600; }

.toolbar select {
  padding: 8px 12px;
  border: 1px solid #ddd;
  border-radius: 6px;
  font-size: 14px;
}

.problem-cell {
  max-width: 200px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.actions-cell {
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 180px;
}

.assign-block {
  display: flex;
  gap: 6px;
  flex-wrap: wrap;
}

.assign-block select {
  padding: 4px 8px;
  border: 1px solid #ddd;
  border-radius: 4px;
  font-size: 13px;
}

/* Модальное окно */
.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}

.modal {
  background: white;
  padding: 32px;
  border-radius: 12px;
  max-width: 600px;
  width: 90%;
  max-height: 80vh;
  overflow-y: auto;
}

.modal h3 { margin-bottom: 16px; }
</style>
