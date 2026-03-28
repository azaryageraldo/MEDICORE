import api from './api';

export default {
    /**
     * Get all billings with optional status and search filters
     */
    getAllBillings(params = {}) {
        return api.get('/cashier/billings', { params });
    },

    /**
     * Get pending appointments (unbilled) from EMR
     */
    getUnbilledAppointments(params = {}) {
        return api.get('/cashier/billings/unbilled', { params });
    },

    /**
     * Generate new billing from an appointment/EMR
     */
    generateBilling(appointmentId) {
        return api.post('/cashier/billings/generate', { appointment_id: appointmentId });
    },

    /**
     * Get billing details
     */
    getBillingDetails(id) {
        return api.get(`/cashier/billings/${id}`);
    }
};
