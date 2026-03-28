import api from './api';

export default {
    /**
     * Get cashier dashboard data
     * @param {Object} params - Query parameters like date
     * @returns {Promise<Object>}
     */
    getDashboardData(params = {}) {
        return api.get('/cashier/dashboard', { params });
    }
};