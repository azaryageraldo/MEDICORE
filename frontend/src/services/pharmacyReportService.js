import api from './api';

const pharmacyReportService = {
  getPrescriptionHistory(params) {
    return api.get('/pharmacy-panel/reports', { params });
  },

  getStatistics() {
    return api.get('/pharmacy-panel/reports/stats');
  },

  getActivityLogs(params) {
    return api.get('/pharmacy-panel/reports/activity-logs', { params });
  }
};

export default pharmacyReportService;
