import api from './api';

const prescriptionService = {
  getPrescriptions(params) {
    return api.get('/pharmacy-panel/prescriptions', { params });
  },

  getPrescription(id) {
    return api.get(`/pharmacy-panel/prescriptions/${id}`);
  },

  updateStatus(id, data) {
    return api.patch(`/pharmacy-panel/prescriptions/${id}/status`, data);
  }
};

export default prescriptionService;
