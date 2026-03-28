import api from './api';

export default {
    /**
     * Get pending payments (unpaid or partial billings)
     */
    getPendingPayments(params = {}) {
        return api.get('/cashier/payments/pending', { params });
    },

    /**
     * Process payment
     */
    processPayment(id, data) {
        return api.post(`/cashier/payments/${id}/process`, data);
    },

    /**
     * Get payment history
     */
    getPaymentHistory(params = {}) {
        return api.get('/cashier/payments/history', { params });
    },

    /**
     * Get billing details
     */
    getBillingDetails(id) {
        return api.get(`/cashier/billings/${id}`);
    }
};
