import api from './api';

export default {
    /**
     * Get all invoices
     */
    getInvoices(params = {}) {
        return api.get('/cashier/invoices', { params });
    },

    /**
     * Get invoice details
     */
    getInvoiceDetails(id) {
        return api.get(`/cashier/invoices/${id}`);
    }
};
