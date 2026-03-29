import api from './api';

export default {
  /**
   * Fetch financial report from the server.
   * @param {Object} params - Query parameters. Example: { type: 'daily', date: '2026-03-29' } or { type: 'monthly', date: '2026-03' }
   * @returns {Promise} Axios response promise
   */
  getFinancialReport(params) {
    return api.get('/cashier/reports', { params });
  }
};
