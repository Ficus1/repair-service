import axios from 'axios';

export default {
    // Получить список мастеров
    getMasters() {
        return axios.get('/api/users', { params: { role: 'master' } });
    },
};
