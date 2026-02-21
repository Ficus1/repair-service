<template>
  <div class="create-wrapper">
    <div class="create-card">
      <h1>Подать заявку</h1>
      <p class="subtitle">Заполните форму и мы свяжемся с вами</p>

      <!-- Успешное создание -->
      <div v-if="success" class="alert-success">
        ✅ Заявка №{{ createdId }} успешно создана! Мы скоро свяжемся с вами.
        <br>
        <button class="btn-primary" style="margin-top:12px" @click="resetForm">
          Подать ещё одну заявку
        </button>
      </div>

      <!-- Форма -->
      <form v-else @submit.prevent="submitForm">
        <div class="form-group">
          <label>Ваше имя *</label>
          <input
            v-model="form.clientName"
            type="text"
            placeholder="Иван Иванов"
            required
          />
          <span v-if="errors.clientName" class="field-error">{{ errors.clientName[0] }}</span>
        </div>

        <div class="form-group">
          <label>Телефон *</label>
          <input
            v-model="form.phone"
            type="tel"
            placeholder="+7 900 000-00-00"
            required
          />
          <span v-if="errors.phone" class="field-error">{{ errors.phone[0] }}</span>
        </div>

        <div class="form-group">
          <label>Адрес *</label>
          <input
            v-model="form.address"
            type="text"
            placeholder="ул. Ленина, д. 10, кв. 5"
            required
          />
          <span v-if="errors.address" class="field-error">{{ errors.address[0] }}</span>
        </div>

        <div class="form-group">
          <label>Описание проблемы *</label>
          <textarea
            v-model="form.problemText"
            placeholder="Опишите подробно что случилось..."
            rows="4"
            required
          ></textarea>
          <span v-if="errors.problemText" class="field-error">{{ errors.problemText[0] }}</span>
        </div>

        <!-- Общая ошибка (не валидация) -->
        <div v-if="generalError" class="alert-error">{{ generalError }}</div>

        <button type="submit" class="btn-primary" :disabled="loading">
          {{ loading ? 'Отправка...' : 'Подать заявку' }}
        </button>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue';
import requestsApi from '@/api/requests.js';

const loading = ref(false);
const success = ref(false);
const createdId = ref(null);
const generalError = ref('');

const form = reactive({
  clientName: '',
  phone: '',
  address: '',
  problemText: '',
});

// Объект для хранения ошибок валидации от Laravel
const errors = reactive({});

async function submitForm() {
  loading.value = true;
  generalError.value = '';

  // Сбрасываем прошлые ошибки
  Object.keys(errors).forEach(key => delete errors[key]);

  try {
    const response = await requestsApi.create({ ...form });
    createdId.value = response.data.id;
    success.value = true;
  } catch (error) {
    if (error.response?.status === 422) {
      // 422 — ошибки валидации Laravel
      // error.response.data.errors содержит объект: { поле: ['сообщение'] }
      Object.assign(errors, error.response.data.errors);
    } else {
      generalError.value = error.response?.data?.message || 'Произошла ошибка. Попробуйте позже.';
    }
  } finally {
    loading.value = false;
  }
}

function resetForm() {
  form.clientName = '';
  form.phone = '';
  form.address = '';
  form.problemText = '';
  success.value = false;
  createdId.value = null;
}
</script>

<style scoped>
.create-wrapper {
  min-height: 100vh;
  display: flex;
  align-items: flex-start;
  justify-content: center;
  padding: 40px 20px;
  background: #f0f2f5;
}

.create-card {
  background: white;
  padding: 40px;
  border-radius: 12px;
  box-shadow: 0 4px 16px rgba(0,0,0,0.12);
  width: 100%;
  max-width: 520px;
}

h1 { font-size: 22px; margin-bottom: 6px; }
.subtitle { color: #888; margin-bottom: 24px; font-size: 14px; }

.form-group {
  margin-bottom: 18px;
}

.form-group label {
  display: block;
  margin-bottom: 6px;
  font-size: 14px;
  color: #555;
  font-weight: 600;
}

.form-group input,
.form-group textarea {
  width: 100%;
  padding: 10px 12px;
  border: 1px solid #ddd;
  border-radius: 6px;
  font-size: 14px;
  font-family: inherit;
  resize: vertical;
}

.form-group input:focus,
.form-group textarea:focus {
  outline: none;
  border-color: #3498db;
}

.field-error {
  display: block;
  color: #e74c3c;
  font-size: 12px;
  margin-top: 4px;
}

button[type="submit"] {
  width: 100%;
  padding: 12px;
  font-size: 15px;
}
</style>
