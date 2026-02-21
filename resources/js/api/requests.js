import axios from 'axios';

// Все функции для работы с API заявок собраны в одном месте.
// Это удобно: если изменится URL — меняем в одном месте, а не по всему коду.

export default {
    // Создать заявку (публично, без авторизации)
    create(data) {
        return axios.post('/api/requests', data);
    },

    // Список всех заявок (для диспетчера)
    // status — необязательный фильтр: 'new', 'assigned' и т.д.
    getAll(status = '') {
        const params = {};
        if (status) params.status = status;
        return axios.get('/api/requests', { params });
    },

    // Назначить мастера
    assign(requestId, masterId) {
        return axios.put(`/api/requests/${requestId}/assign`, { masterId });
    },

    // Отменить заявку
    cancel(requestId) {
        return axios.put(`/api/requests/${requestId}/cancel`);
    },

    // Мои заявки (для мастера)
    myRequests() {
        return axios.get('/api/my-requests');
    },

    // Взять в работу
    take(requestId) {
        return axios.put(`/api/requests/${requestId}/take`);
    },

    // Завершить
    done(requestId) {
        return axios.put(`/api/requests/${requestId}/done`);
    },

    // История действий по заявке
    getLogs(requestId) {
        return axios.get(`/api/requests/${requestId}/logs`);
    },
};

// Отдельный файл для работы с пользователями
// resources/js/api/users.js
