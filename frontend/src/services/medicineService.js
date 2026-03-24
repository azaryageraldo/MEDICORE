import api from './api';

const medicineService = {
  getMedicines(params) {
    return api.get('/pharmacy-panel/medicines', { params });
  },

  getMedicine(id) {
    return api.get(`/pharmacy-panel/medicines/${id}`);
  },

  storeMedicine(data) {
    return api.post('/pharmacy-panel/medicines', data);
  },

  updateMedicine(id, data) {
    return api.put(`/pharmacy-panel/medicines/${id}`, data);
  },

  deleteMedicine(id) {
    return api.delete(`/pharmacy-panel/medicines/${id}`);
  }
};

export default medicineService;
