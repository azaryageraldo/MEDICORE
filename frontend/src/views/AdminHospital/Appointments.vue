<script setup>
import { ref, onMounted, computed, h, watch } from 'vue';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import Breadcrumb from "@/components/layout/Breadcrumb.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Plus, Edit, Trash2, Eye, User, CalendarDays, CheckCircle2, XCircle, Loader2, Stethoscope, Megaphone, Clock, CalendarCheck, Activity } from "lucide-vue-next";
import api from '@/services/api';

const appointments = ref([]);
const patients = ref([]);
const doctors = ref([]);
const isLoading = ref(true);
const isSubmitting = ref(false);

const pagination = ref({
    currentPage: 1,
    lastPage: 1,
    total: 0,
    perPage: 10
});
const searchQuery = ref('');
const statusFilter = ref('');
const dateFilter = ref('');

// Notification Modal State
const notification = ref({ show: false, type: 'success', title: '', message: '' });
const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
};

// Modals State
const showCreateModal = ref(false);
const showEditModal = ref(false);
const showDeleteModal = ref(false);
const showDetailModal = ref(false);

const currentAppointment = ref(null);

const form = ref({
    patient_id: '',
    doctor_id: '',
    appointment_date: '',
    poly_assigned: '',
    status: 'scheduled',
    complaint: ''
});

const resetForm = () => {
    form.value = {
        patient_id: '',
        doctor_id: '',
        appointment_date: '',
        poly_assigned: '',
        status: 'scheduled',
        complaint: ''
    };
};

const fetchDependencies = async () => {
    try {
        const [patientsRes, doctorsRes] = await Promise.all([
            api.get('/admin-hospital/patients?per_page=100'),
            api.get('/admin-hospital/doctors?per_page=100')
        ]);
        patients.value = patientsRes.data.data;
        doctors.value = doctorsRes.data.data;
    } catch (error) {
        console.error('Gagal memuat data referensi:', error.response?.data || error.message);
        showNotification('error', 'Peringatan', 'Gagal memuat data pasien/dokter. Refresh halaman untuk mencoba ulang.');
    }
};

const fetchAppointments = async (page = 1) => {
    isLoading.value = true;
    try {
        let url = `/admin-hospital/appointments?page=${page}&search=${searchQuery.value}`;
        if (statusFilter.value && statusFilter.value !== 'all') {
            url += `&status=${statusFilter.value}`;
        }
        if (dateFilter.value) {
            url += `&date=${dateFilter.value}`;
        }
        const response = await api.get(url);
        appointments.value = response.data.data;
        pagination.value = {
            currentPage: response.data.current_page,
            lastPage: response.data.last_page,
            total: response.data.total,
            perPage: response.data.per_page
        };
    } catch (error) {
        console.error("Gagal memuat data appointment:", error);
        showNotification('error', 'Gagal', 'Gagal memuat daftar antrian dari server.');
    } finally {
        isLoading.value = false;
    }
};

onMounted(() => {
    fetchDependencies();
    fetchAppointments();
});

const handleSearch = () => {
    fetchAppointments(1);
};

const clearDateFilter = () => {
    dateFilter.value = '';
    handleSearch();
};

const openCreateModal = () => {
    resetForm();
    showCreateModal.value = true;
};

const openEditModal = (appointment) => {
    currentAppointment.value = appointment;
    form.value = { 
        patient_id: appointment.patient_id.toString(),
        doctor_id: appointment.doctor_id.toString(),
        appointment_date: appointment.appointment_date ? appointment.appointment_date.substring(0, 10) : '',
        poly_assigned: appointment.poly_assigned || '',
        status: appointment.status || 'scheduled',
        complaint: appointment.complaint || ''
    };
    showEditModal.value = true;
};

const openDeleteModal = (appointment) => {
    currentAppointment.value = appointment;
    showDeleteModal.value = true;
};

const openDetailModal = (appointment) => {
    currentAppointment.value = appointment;
    showDetailModal.value = true;
};

// Auto fill poly when doctor is selected
watch(() => form.value.doctor_id, (newDoctorId) => {
    if (newDoctorId) {
        const doctor = doctors.value.find(d => d.id.toString() === newDoctorId.toString());
        if (doctor && doctor.poly_assigned) {
            form.value.poly_assigned = doctor.poly_assigned;
        }
    }
});

const submitCreate = async () => {
    // Validate required fields before submitting
    if (!form.value.patient_id || !form.value.doctor_id || !form.value.appointment_date) {
        showNotification('error', 'Validasi Gagal', 'Pasien, Dokter, dan Tanggal wajib diisi.');
        return;
    }
    isSubmitting.value = true;
    try {
        await api.post('/admin-hospital/appointments', form.value);
        showCreateModal.value = false;
        showNotification('success', 'Berhasil', 'Appointment & Antrian berhasil ditambahkan.');
        fetchAppointments(1);
    } catch (error) {
        console.error('Appointment create error:', error.response?.data);
        const errData = error.response?.data;
        let errMsg = 'Mohon periksa kembali isian formulir.';
        if (errData?.errors) {
            const firstField = Object.keys(errData.errors)[0];
            errMsg = errData.errors[firstField][0];
        } else if (errData?.message) {
            errMsg = errData.message;
        }
        showNotification('error', 'Gagal Booking', errMsg);
    } finally {
        isSubmitting.value = false;
    }
};

const submitEdit = async () => {
    isSubmitting.value = true;
    try {
        await api.put(`/admin-hospital/appointments/${currentAppointment.value.id}`, form.value);
        showEditModal.value = false;
        showNotification('success', 'Berhasil', 'Data appointment berhasil diperbarui.');
        fetchAppointments(pagination.value.currentPage);
    } catch (error) {
        console.error('Appointment update error:', error.response?.data);
        const errData = error.response?.data;
        let errMsg = 'Ada masalah saat menghubungi server.';
        if (errData?.errors) {
            const firstField = Object.keys(errData.errors)[0];
            errMsg = errData.errors[firstField][0];
        } else if (errData?.message) {
            errMsg = errData.message;
        }
        showNotification('error', 'Gagal Edit', errMsg);
    } finally {
        isSubmitting.value = false;
    }
};

const submitDelete = async () => {
    isSubmitting.value = true;
    try {
        await api.delete(`/admin-hospital/appointments/${currentAppointment.value.id}`);
        showDeleteModal.value = false;
        showNotification('success', 'Berhasil', 'Appointment telah dihapus dari sistem.');
        fetchAppointments(pagination.value.currentPage);
    } catch (error) {
        showNotification('error', 'Gagal Hapus', error.response?.data?.message || 'Terjadi kesalahan sistem.');
    } finally {
        isSubmitting.value = false;
    }
};

const callPatient = async (appointment) => {
    try {
        const response = await api.post(`/admin-hospital/appointments/${appointment.id}/call`);
        showNotification('success', 'Panggilan Antrian', response.data.message);
    } catch (error) {
        showNotification('error', 'Gagal', 'Gagal memanggil pasien.');
    }
};

const getStatusBadge = (status) => {
    const map = {
        'scheduled': 'bg-blue-50 text-blue-700 border-blue-200',
        'confirmed': 'bg-indigo-50 text-indigo-700 border-indigo-200',
        'completed': 'bg-teal-50 text-teal-700 border-teal-200',
        'cancelled': 'bg-red-50 text-red-700 border-red-200',
        'no_show': 'bg-slate-100 text-slate-700 border-slate-300',
    };
    return map[status] || 'bg-slate-50 text-slate-700 border-slate-200';
};

const getStatusLabel = (status) => {
    const map = {
        'scheduled': 'Scheduled',
        'confirmed': 'Confirmed',
        'completed': 'Completed',
        'cancelled': 'Cancelled',
        'no_show': 'No Show',
    };
    return map[status] || status;
};

// DataTable Columns
const columns = [
    {
        accessorKey: 'queue_number',
        header: 'Antrian',
        cell: ({ row }) => h('div', { class: 'w-10 h-10 flex items-center justify-center bg-slate-800 text-white font-black text-lg' }, [
            row.original.queue_number
        ])
    },
    {
        accessorKey: 'patient.name',
        header: 'Pasien',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-3' }, [
            h('div', { class: 'h-10 w-10 bg-emerald-50 border border-emerald-100 flex items-center justify-center shrink-0' }, [
                h(User, { class: 'h-5 w-5 text-emerald-600' })
            ]),
            h('div', {}, [
                h('p', { class: 'text-sm font-black text-slate-800 uppercase' }, row.original.patient?.name || 'Unknown'),
                h('p', { class: 'text-[11px] font-bold text-slate-500 tracking-wider' }, `RM: ${row.original.patient?.medical_record_number || '-'}`),
                row.original.complaint ? h('p', { class: 'text-[11px] text-slate-400 italic mt-0.5 max-w-[180px] line-clamp-1' }, `"${row.original.complaint}"`) : null
            ])
        ])
    },
    {
        accessorKey: 'doctor.name',
        header: 'Dokter & Poli',
        cell: ({ row }) => h('div', {}, [
            h('p', { class: 'text-sm font-bold text-slate-800' }, row.original.doctor?.name || '-'),
            h('p', { class: 'text-[11px] font-black uppercase tracking-widest text-slate-500 mt-0.5' }, row.original.poly_assigned || '-')
        ])
    },
    {
        accessorKey: 'appointment_date',
        header: 'Jadwal',
        cell: ({ row }) => {
            const dateStr = row.original.appointment_date ? new Date(row.original.appointment_date).toLocaleDateString('id-ID', { year: 'numeric', month: 'long', day: 'numeric' }) : '-';
            return h('span', { class: 'inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest bg-blue-50 text-blue-700 border border-blue-200' }, [
                h(CalendarDays, { class: 'h-3 w-3' }),
                ` ${dateStr}`
            ]);
        }
    },
    {
        accessorKey: 'status',
        header: 'Status',
        cell: ({ row }) => h('span', { class: `inline-flex items-center gap-1.5 px-2.5 py-1 text-[10px] font-black uppercase tracking-widest border ${getStatusBadge(row.original.status)}` }, [
            h(Clock, { class: 'h-3 w-3' }),
            ` ${getStatusLabel(row.original.status)}`
        ])
    },
    {
        id: 'actions',
        header: () => h('div', { class: 'text-right' }, 'Aksi'),
        cell: ({ row }) => h('div', { class: 'flex items-center justify-end gap-2' }, [
            h(Button, { 
                variant: 'outline', 
                size: 'sm', 
                onClick: () => callPatient(row.original), 
                class: 'rounded-none border-emerald-200 bg-emerald-50 text-emerald-700 hover:text-emerald-800 hover:bg-emerald-100 h-8 px-3 font-bold text-xs uppercase tracking-widest' 
            }, () => [h(Megaphone, { class: 'h-3.5 w-3.5 mr-1.5' }), ' Panggil']),
            h(Button, { variant: 'outline', size: 'sm', onClick: () => openDetailModal(row.original), class: 'rounded-none border-slate-200 text-slate-600 hover:text-blue-600 hover:bg-blue-50 h-8 px-2' }, () => h(Eye, { class: 'h-4 w-4' })),
            h(Button, { variant: 'outline', size: 'sm', onClick: () => openEditModal(row.original), class: 'rounded-none border-slate-200 text-slate-600 hover:text-amber-600 hover:bg-amber-50 h-8 px-2' }, () => h(Edit, { class: 'h-4 w-4' })),
            h(Button, { variant: 'outline', size: 'sm', onClick: () => openDeleteModal(row.original), class: 'rounded-none border-slate-200 text-slate-600 hover:text-red-600 hover:bg-red-50 h-8 px-2' }, () => h(Trash2, { class: 'h-4 w-4' }))
        ])
    }
];
</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 rounded-none min-h-screen">
      <!-- Breadcrumb -->
      <Breadcrumb :items="[
        { label: 'Appointment & Antrian' },
        { label: 'Daftar Antrian' }
      ]" />

      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Antrian & Appointment</h1>
          <p class="text-slate-500 font-medium mt-1">Kelola booking pasien, jadwal dokter, dan pemanggilan antrian.</p>
        </div>
        <div class="flex flex-wrap gap-3">
          <div class="relative flex items-center">
             <Input 
                v-model="dateFilter" 
                type="date"
                @change="handleSearch"
                class="w-40 bg-white rounded-none border-slate-300"
             />
             <Button v-if="dateFilter" @click="clearDateFilter" variant="ghost" size="sm" class="absolute right-1 h-7 px-2 text-slate-400 hover:text-slate-600">
                <XCircle class="h-4 w-4" />
             </Button>
          </div>
          <div class="relative">
             <Input 
                v-model="searchQuery" 
                @keyup.enter="handleSearch"
                placeholder="Cari Pasien / Dokter..." 
                class="w-56 bg-white rounded-none border-slate-300"
             />
          </div>
          <Select :model-value="statusFilter" @update:model-value="val => { statusFilter = val; handleSearch(); }">
            <SelectTrigger class="w-[150px] bg-white rounded-none border-slate-300">
              <SelectValue placeholder="Status" />
            </SelectTrigger>
            <SelectContent class="rounded-none">
              <SelectItem value="all">Semua Status</SelectItem>
              <SelectItem value="scheduled">Scheduled</SelectItem>
              <SelectItem value="confirmed">Confirmed</SelectItem>
              <SelectItem value="completed">Completed</SelectItem>
              <SelectItem value="cancelled">Cancelled</SelectItem>
              <SelectItem value="no_show">No Show</SelectItem>
            </SelectContent>
          </Select>
          <Button @click="openCreateModal" class="bg-emerald-600 hover:bg-emerald-700 text-white rounded-none font-bold shadow-sm uppercase tracking-widest text-xs flex items-center gap-2">
            <Plus class="h-4 w-4" /> Booking Baru
          </Button>
        </div>
      </div>

      <!-- Main Content -->
      <div class="bg-white border border-slate-200 shadow-sm rounded-none">
        <!-- Loading State -->
        <div v-if="isLoading" class="flex flex-col items-center justify-center py-20">
          <Loader2 class="h-8 w-8 animate-spin text-emerald-600 mb-4" />
          <p class="text-sm font-bold text-slate-500 uppercase tracking-widest">Memuat data antrian...</p>
        </div>

        <!-- Empty State -->
        <div v-else-if="appointments.length === 0" class="flex flex-col items-center justify-center py-20 text-center">
          <CalendarCheck class="h-12 w-12 text-slate-300 mb-3" />
          <h3 class="text-lg font-black text-slate-700 uppercase tracking-tight">Tidak ada data antrian</h3>
          <p class="text-sm text-slate-500 mt-1">{{ dateFilter || statusFilter ? 'Tidak ada data sesuai filter.' : 'Belum ada data appointment yang tercatat.' }}</p>
        </div>

        <!-- Table -->
        <div v-else class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead>
              <tr class="bg-slate-50 border-b border-slate-200">
                <th class="text-left px-4 py-3 text-[11px] font-black uppercase tracking-widest text-slate-600">No. Antrian</th>
                <th class="text-left px-4 py-3 text-[11px] font-black uppercase tracking-widest text-slate-600">Pasien</th>
                <th class="text-left px-4 py-3 text-[11px] font-black uppercase tracking-widest text-slate-600">Dokter & Poli</th>
                <th class="text-left px-4 py-3 text-[11px] font-black uppercase tracking-widest text-slate-600">Jadwal</th>
                <th class="text-left px-4 py-3 text-[11px] font-black uppercase tracking-widest text-slate-600">Status</th>
                <th class="text-right px-4 py-3 text-[11px] font-black uppercase tracking-widest text-slate-600">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="appt in appointments" :key="appt.id" class="hover:bg-slate-50 transition-colors">
                <!-- Queue Number -->
                <td class="px-4 py-3">
                  <span class="inline-flex items-center justify-center h-9 w-9 bg-emerald-50 border border-emerald-100 text-emerald-700 font-black text-sm">
                    {{ appt.queue_number }}
                  </span>
                </td>

                <!-- Patient -->
                <td class="px-4 py-3">
                  <div class="flex items-center gap-2">
                    <div class="h-8 w-8 bg-emerald-50 border border-emerald-100 flex items-center justify-center shrink-0">
                      <User class="h-4 w-4 text-emerald-600" />
                    </div>
                    <div>
                      <p class="font-black text-slate-800 uppercase text-xs">{{ appt.patient?.name || '-' }}</p>
                      <p class="text-[11px] text-slate-500 font-bold">RM: {{ appt.patient?.medical_record_number || '-' }}</p>
                      <p v-if="appt.complaint" class="text-[11px] italic text-slate-400 max-w-[160px] truncate">"{{ appt.complaint }}"</p>
                    </div>
                  </div>
                </td>

                <!-- Doctor & Poly -->
                <td class="px-4 py-3">
                  <p class="font-bold text-slate-800 text-xs">{{ appt.doctor?.name || '-' }}</p>
                  <p class="text-[11px] font-black uppercase tracking-widest text-slate-500 mt-0.5">{{ appt.poly_assigned || '-' }}</p>
                </td>

                <!-- Schedule Date -->
                <td class="px-4 py-3">
                  <span class="inline-flex items-center gap-1.5 px-2 py-1 text-[11px] font-black uppercase tracking-widest bg-blue-50 text-blue-700 border border-blue-200">
                    <CalendarDays class="h-3 w-3" />
                    {{ appt.appointment_date ? new Date(appt.appointment_date).toLocaleDateString('id-ID', { year: 'numeric', month: 'short', day: 'numeric' }) : '-' }}
                  </span>
                </td>

                <!-- Status -->
                <td class="px-4 py-3">
                  <span :class="`inline-flex items-center gap-1.5 px-2 py-1 text-[11px] font-black uppercase tracking-widest border ${getStatusBadge(appt.status)}`">
                    <Clock class="h-3 w-3" />
                    {{ getStatusLabel(appt.status) }}
                  </span>
                </td>

                <!-- Actions -->
                <td class="px-4 py-3">
                  <div class="flex items-center justify-end gap-1">
                    <Button variant="outline" size="sm" @click="callPatient(appt)" class="rounded-none border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 h-7 px-2 font-bold text-xs uppercase tracking-widest">
                      <Megaphone class="h-3.5 w-3.5 mr-1" /> Panggil
                    </Button>
                    <Button variant="outline" size="sm" @click="openDetailModal(appt)" class="rounded-none border-slate-200 text-slate-600 hover:text-blue-600 hover:bg-blue-50 h-7 w-7 p-0"><Eye class="h-4 w-4" /></Button>
                    <Button variant="outline" size="sm" @click="openEditModal(appt)" class="rounded-none border-slate-200 text-slate-600 hover:text-amber-600 hover:bg-amber-50 h-7 w-7 p-0"><Edit class="h-4 w-4" /></Button>
                    <Button variant="outline" size="sm" @click="openDeleteModal(appt)" class="rounded-none border-slate-200 text-slate-600 hover:text-red-600 hover:bg-red-50 h-7 w-7 p-0"><Trash2 class="h-4 w-4" /></Button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>

          <!-- Pagination -->
          <div class="flex items-center justify-between px-4 py-3 border-t border-slate-100">
            <p class="text-xs text-slate-500 font-medium">
              Menampilkan {{ ((pagination.currentPage - 1) * pagination.perPage) + 1 }}–{{ Math.min(pagination.currentPage * pagination.perPage, pagination.total) }} dari {{ pagination.total }} data
            </p>
            <div class="flex items-center gap-2">
              <Button variant="outline" size="sm" :disabled="pagination.currentPage <= 1" @click="fetchAppointments(pagination.currentPage - 1)" class="rounded-none h-8 text-xs font-bold uppercase tracking-widest">Sebelumnya</Button>
              <span class="text-xs font-bold text-slate-600 px-2">{{ pagination.currentPage }} / {{ pagination.lastPage }}</span>
              <Button variant="outline" size="sm" :disabled="pagination.currentPage >= pagination.lastPage" @click="fetchAppointments(pagination.currentPage + 1)" class="rounded-none h-8 text-xs font-bold uppercase tracking-widest">Selanjutnya</Button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Create Modal -->
    <Dialog :open="showCreateModal" @update:open="showCreateModal = $event">
      <DialogContent class="sm:max-w-[700px] rounded-none p-0 overflow-hidden border-t-4 border-t-emerald-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100">
            <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800 flex items-center gap-2">
                <CalendarCheck class="h-5 w-5 text-emerald-600" /> Booking Appointment Baru
            </DialogTitle>
            <DialogDescription class="text-slate-500 mt-1 font-medium">Nomor antrian akan dihasilkan otomatis berdasarkan jadwal dokter.</DialogDescription>
        </div>
        
        <div class="p-6 max-h-[60vh] overflow-y-auto">
            <div class="space-y-6">
                <!-- Pasien -->
                <div class="space-y-2">
                    <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Pilih Pasien</Label>
                    <Select :model-value="form.patient_id" @update:model-value="val => form.patient_id = val">
                        <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-emerald-500">
                            <SelectValue placeholder="Pilih Pasien Terdaftar..." />
                        </SelectTrigger>
                        <SelectContent class="rounded-none max-h-[200px]">
                            <SelectItem v-for="pt in patients" :key="pt.id" :value="pt.id.toString()">
                                {{ pt.name }} (RM: {{ pt.medical_record_number }})
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div class="grid grid-cols-2 gap-6">
                    <!-- Dokter -->
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Pilih Dokter</Label>
                        <Select :model-value="form.doctor_id" @update:model-value="val => form.doctor_id = val">
                            <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-emerald-500">
                                <SelectValue placeholder="Pilih Dokter..." />
                            </SelectTrigger>
                            <SelectContent class="rounded-none">
                                <SelectItem v-for="doc in doctors" :key="doc.id" :value="doc.id.toString()">
                                    {{ doc.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <!-- Poli -->
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Poliklinik</Label>
                        <Input v-model="form.poly_assigned" class="rounded-none border-slate-300 focus-visible:ring-emerald-500" placeholder="Masukkan nama poliklinik..." />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Tanggal Jadwal</Label>
                        <Input v-model="form.appointment_date" type="date" class="rounded-none border-slate-300 focus-visible:ring-emerald-500" />
                    </div>
                    
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Status Booking</Label>
                        <Select :model-value="form.status" @update:model-value="val => form.status = val">
                            <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-emerald-500">
                                <SelectValue placeholder="Status" />
                            </SelectTrigger>
                            <SelectContent class="rounded-none">
                                <SelectItem value="scheduled">Scheduled</SelectItem>
                                <SelectItem value="confirmed">Confirmed</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                <div class="space-y-2">
                    <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Catatan / Keluhan Awal (Opsional)</Label>
                    <textarea v-model="form.complaint" placeholder="Misal: Sakit kepala, pusing sejak 3 hari yang lalu..." rows="3" class="w-full flex min-h-[80px] w-full rounded-none border border-slate-300 bg-transparent px-3 py-2 text-sm placeholder:text-slate-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"></textarea>
                </div>
            </div>
        </div>

        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
            <Button variant="outline" @click="showCreateModal = false" :disabled="isSubmitting" class="rounded-none uppercase tracking-widest text-xs font-bold">Batal</Button>
            <Button @click="submitCreate" :disabled="isSubmitting" class="bg-emerald-600 hover:bg-emerald-700 text-white rounded-none uppercase tracking-widest text-xs font-bold min-w-[120px]">
                <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin mr-2" />
                <span v-else>Simpan Booking</span>
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Edit Modal -->
    <Dialog :open="showEditModal" @update:open="showEditModal = $event">
      <DialogContent class="sm:max-w-[700px] rounded-none p-0 overflow-hidden border-t-4 border-t-amber-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100">
            <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800 flex items-center gap-2">
                <Edit class="h-5 w-5 text-amber-600" /> Edit Appointment
            </DialogTitle>
            <DialogDescription class="text-slate-500 mt-1 font-medium">Perbarui status atau jadwal antrian pasien.</DialogDescription>
        </div>
        
        <div class="p-6 max-h-[60vh] overflow-y-auto">
            <div class="space-y-6">
                <!-- Pasien -->
                <div class="space-y-2">
                    <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Pilih Pasien</Label>
                    <Select :model-value="form.patient_id" @update:model-value="val => form.patient_id = val">
                        <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-amber-500">
                            <SelectValue placeholder="Pilih Pasien Terdaftar..." />
                        </SelectTrigger>
                        <SelectContent class="rounded-none max-h-[200px]">
                            <SelectItem v-for="pt in patients" :key="pt.id" :value="pt.id.toString()">
                                {{ pt.name }} (RM: {{ pt.medical_record_number }})
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div class="grid grid-cols-2 gap-6">
                    <!-- Dokter -->
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Pilih Dokter</Label>
                        <Select :model-value="form.doctor_id" @update:model-value="val => form.doctor_id = val">
                            <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-amber-500">
                                <SelectValue placeholder="Pilih Dokter..." />
                            </SelectTrigger>
                            <SelectContent class="rounded-none">
                                <SelectItem v-for="doc in doctors" :key="doc.id" :value="doc.id.toString()">
                                    {{ doc.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <!-- Poli -->
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Poliklinik</Label>
                        <Input v-model="form.poly_assigned" readonly class="rounded-none border-slate-300 bg-slate-100 text-slate-500" />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Tanggal Jadwal</Label>
                        <Input v-model="form.appointment_date" type="date" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                    </div>
                    
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Status Booking</Label>
                        <Select :model-value="form.status" @update:model-value="val => form.status = val">
                            <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-amber-500 font-bold">
                                <SelectValue placeholder="Status" />
                            </SelectTrigger>
                            <SelectContent class="rounded-none">
                                <SelectItem value="scheduled">Scheduled</SelectItem>
                                <SelectItem value="confirmed">Confirmed</SelectItem>
                                <SelectItem value="completed">Completed</SelectItem>
                                <SelectItem value="cancelled">Cancelled</SelectItem>
                                <SelectItem value="no_show">No Show</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                <div class="space-y-2">
                    <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Catatan / Keluhan Awal (Opsional)</Label>
                    <textarea v-model="form.complaint" placeholder="Misal: Sakit kepala, pusing sejak 3 hari yang lalu..." rows="3" class="w-full flex min-h-[80px] w-full rounded-none border border-slate-300 bg-transparent px-3 py-2 text-sm placeholder:text-slate-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500"></textarea>
                </div>
            </div>
        </div>

        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
            <Button variant="outline" @click="showEditModal = false" :disabled="isSubmitting" class="rounded-none uppercase tracking-widest text-xs font-bold">Batal</Button>
            <Button @click="submitEdit" :disabled="isSubmitting" class="bg-amber-500 hover:bg-amber-600 text-white rounded-none uppercase tracking-widest text-xs font-bold min-w-[120px]">
                <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin mr-2" />
                <span v-else>Simpan Perubahan</span>
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Delete Modal -->
    <Dialog :open="showDeleteModal" @update:open="showDeleteModal = $event">
      <DialogContent class="sm:max-w-[425px] rounded-none p-0 overflow-hidden border-t-4 border-t-red-500">
        <div class="p-6 text-center space-y-4">
            <div class="w-16 h-16 bg-red-50 rounded-full flex items-center justify-center mx-auto">
                <Trash2 class="h-8 w-8 text-red-500" />
            </div>
            <DialogTitle class="text-2xl font-black uppercase tracking-tight text-slate-800">Batalkan/Hapus?</DialogTitle>
            <DialogDescription class="text-slate-500 font-medium">
                Anda yakin ingin menghapus jadwal <strong class="text-slate-800">{{ currentAppointment?.patient?.name }}</strong>? Data akan terhapus permanen.
            </DialogDescription>
        </div>
        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200 grid grid-cols-2 gap-2">
            <Button variant="outline" @click="showDeleteModal = false" :disabled="isSubmitting" class="rounded-none uppercase tracking-widest text-xs font-bold w-full">Kembali</Button>
            <Button @click="submitDelete" :disabled="isSubmitting" class="bg-red-600 hover:bg-red-700 text-white rounded-none uppercase tracking-widest text-xs font-bold w-full">
                <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin mr-2" />
                <span v-else>Ya, Hapus</span>
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Detail Modal -->
    <Dialog :open="showDetailModal" @update:open="showDetailModal = $event">
      <DialogContent class="sm:max-w-[600px] rounded-none p-0 overflow-hidden border-t-4 border-t-blue-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100 flex items-start gap-4">
            <div class="h-16 w-16 bg-slate-800 text-white flex flex-col items-center justify-center shrink-0">
                <span class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Antrian</span>
                <span class="text-2xl font-black">{{ currentAppointment?.queue_number }}</span>
            </div>
            <div class="flex-1">
                <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800">{{ currentAppointment?.patient?.name }}</DialogTitle>
                <div class="flex flex-wrap gap-2 mt-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest bg-blue-50 text-blue-700 border border-blue-200">
                        <CalendarDays class="h-3 w-3" /> {{ currentAppointment?.appointment_date ? new Date(currentAppointment.appointment_date).toLocaleDateString('id-ID') : '-' }}
                    </span>
                    <span :class="`inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest border ${currentAppointment ? getStatusBadge(currentAppointment.status) : ''}`">
                        <Clock class="h-3 w-3" /> {{ currentAppointment ? getStatusLabel(currentAppointment.status) : '' }}
                    </span>
                </div>
            </div>
        </div>
        
        <div class="p-6">
            <div class="grid grid-cols-2 gap-y-6 gap-x-4">
                <div class="space-y-1">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><User class="h-3 w-3" /> Dokter Tujuan</p>
                    <p class="text-sm font-bold text-slate-800">{{ currentAppointment?.doctor?.name }}</p>
                </div>
                <div class="space-y-1">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><Stethoscope class="h-3 w-3" /> Poliklinik</p>
                    <p class="text-sm font-bold text-slate-800">{{ currentAppointment?.poly_assigned || '-' }}</p>
                </div>
            </div>

            <div class="mt-6 pt-6 border-t border-slate-100">
                <p class="text-xs font-black text-slate-400 uppercase tracking-widest flex items-center gap-1 mb-2"><Activity class="h-3 w-3" /> Catatan / Keluhan Awal</p>
                <div class="bg-slate-50 p-4 border border-slate-200 text-sm text-slate-700 leading-relaxed font-medium">
                    {{ currentAppointment?.complaint || 'Tidak ada catatan atau keluhan awal yang dilampirkan pasien ini.' }}
                </div>
            </div>

            <div class="mt-6 pt-6 border-t border-slate-100 text-center">
                <Button @click="callPatient(currentAppointment)" class="bg-emerald-600 hover:bg-emerald-700 text-white rounded-none uppercase tracking-widest text-xs font-bold w-full max-w-xs">
                    <Megaphone class="h-4 w-4 mr-2" /> Panggil Pasien Ini
                </Button>
            </div>
        </div>

        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
            <Button @click="showDetailModal = false" class="bg-slate-800 hover:bg-slate-900 text-white rounded-none uppercase tracking-widest text-xs font-bold">Tutup Detail</Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Notification Modal -->
    <Dialog :open="notification.show" @update:open="notification.show = $event">
      <DialogContent class="sm:max-w-[400px] rounded-none p-0 overflow-hidden" :class="notification.type === 'success' ? 'border-t-4 border-t-teal-500' : 'border-t-4 border-t-red-500'">
        <div class="p-6 text-center space-y-4">
            <div class="h-16 w-16 rounded-full flex items-center justify-center mx-auto border" :class="notification.type === 'success' ? 'bg-teal-50 text-teal-500 border-teal-100' : 'bg-red-50 text-red-500 border-red-100'">
                <CheckCircle2 v-if="notification.type === 'success'" class="h-8 w-8" />
                <XCircle v-else class="h-8 w-8" />
            </div>
            <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800">{{ notification.title }}</DialogTitle>
            <DialogDescription class="text-slate-600 font-medium">
                {{ notification.message }}
            </DialogDescription>
        </div>
        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
            <Button @click="notification.show = false" class="w-full rounded-none font-bold uppercase tracking-widest text-xs" :class="notification.type === 'success' ? 'bg-teal-600 hover:bg-teal-700 text-white' : 'bg-red-600 hover:bg-red-700 text-white'">
                Tutup
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  </DashboardLayout>
</template>
