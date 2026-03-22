<script setup>
import { ref, onMounted, h } from 'vue';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import Breadcrumb from "@/components/layout/Breadcrumb.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Plus, Edit, Trash2, Calendar, User, Clock, Users, CheckCircle2, XCircle, Loader2 } from "lucide-vue-next";
import api from '@/services/api';

const schedules = ref([]);
const doctors = ref([]);
const isLoading = ref(true);
const isSubmitting = ref(false);

const pagination = ref({
    currentPage: 1,
    lastPage: 1,
    total: 0,
    perPage: 10
});

// Notification Modal State
const notification = ref({ show: false, type: 'success', title: '', message: '' });
const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
};

// Modals State
const showCreateModal = ref(false);
const showEditModal = ref(false);
const showDeleteModal = ref(false);

const currentSchedule = ref(null);

const form = ref({
    doctor_id: '',
    day: 'monday',
    start_time: '08:00',
    end_time: '12:00',
    max_patients: 20,
    is_active: true,
});

const resetForm = () => {
    form.value = {
        doctor_id: '',
        day: 'monday',
        start_time: '08:00',
        end_time: '12:00',
        max_patients: 20,
        is_active: true,
    };
};

const fetchDoctors = async () => {
    try {
        const response = await api.get('/admin-hospital/doctors?per_page=100');
        doctors.value = response.data.data;
    } catch (error) {
        console.error("Gagal memuat data dokter:", error);
    }
};

const fetchSchedules = async (page = 1) => {
    isLoading.value = true;
    try {
        const response = await api.get(`/admin-hospital/doctor-schedules?page=${page}`);
        schedules.value = response.data.data;
        pagination.value = {
            currentPage: response.data.current_page,
            lastPage: response.data.last_page,
            total: response.data.total,
            perPage: response.data.per_page
        };
    } catch (error) {
        console.error("Gagal memuat jadwal:", error);
        showNotification('error', 'Gagal', 'Gagal memuat daftar jadwal dari server.');
    } finally {
        isLoading.value = false;
    }
};

onMounted(() => {
    fetchDoctors();
    fetchSchedules();
});

const openCreateModal = () => {
    resetForm();
    showCreateModal.value = true;
};

const openEditModal = (schedule) => {
    currentSchedule.value = schedule;
    form.value = { 
        doctor_id: schedule.doctor_id,
        day: schedule.day,
        start_time: schedule.start_time.substring(0, 5), // Format HH:mm
        end_time: schedule.end_time.substring(0, 5), // Format HH:mm
        max_patients: schedule.max_patients,
        is_active: schedule.is_active,
    };
    showEditModal.value = true;
};

const openDeleteModal = (schedule) => {
    currentSchedule.value = schedule;
    showDeleteModal.value = true;
};

const submitCreate = async () => {
    isSubmitting.value = true;
    try {
        await api.post('/admin-hospital/doctor-schedules', form.value);
        showCreateModal.value = false;
        showNotification('success', 'Berhasil', 'Jadwal praktek berhasil ditambahkan.');
        fetchSchedules(1);
    } catch (error) {
        showNotification('error', 'Gagal Tambah', error.response?.data?.message || 'Mohon periksa kembali isian formulir.');
    } finally {
        isSubmitting.value = false;
    }
};

const submitEdit = async () => {
    isSubmitting.value = true;
    try {
        await api.put(`/admin-hospital/doctor-schedules/${currentSchedule.value.id}`, form.value);
        showEditModal.value = false;
        showNotification('success', 'Berhasil', 'Jadwal praktek berhasil diperbarui.');
        fetchSchedules(pagination.value.currentPage);
    } catch (error) {
        showNotification('error', 'Gagal Edit', error.response?.data?.message || 'Ada masalah saat menghubungi server.');
    } finally {
        isSubmitting.value = false;
    }
};

const submitDelete = async () => {
    isSubmitting.value = true;
    try {
        await api.delete(`/admin-hospital/doctor-schedules/${currentSchedule.value.id}`);
        showDeleteModal.value = false;
        showNotification('success', 'Berhasil', 'Jadwal praktek telah dihapus.');
        fetchSchedules(pagination.value.currentPage);
    } catch (error) {
        showNotification('error', 'Gagal Hapus', error.response?.data?.message || 'Terjadi kesalahan sistem.');
    } finally {
        isSubmitting.value = false;
    }
};

const formatTime = (time) => {
    return time ? time.substring(0, 5) : '-';
};

const dayMap = {
    monday: 'Senin',
    tuesday: 'Selasa',
    wednesday: 'Rabu',
    thursday: 'Kamis',
    friday: 'Jumat',
    saturday: 'Sabtu',
    sunday: 'Minggu'
};

// DataTable Columns
const columns = [
    {
        accessorKey: 'doctor.name',
        header: 'Nama Dokter',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-3' }, [
            h('div', { class: 'h-8 w-8 bg-teal-50 border border-teal-100 flex items-center justify-center shrink-0' }, [
                h(User, { class: 'h-4 w-4 text-teal-600' })
            ]),
            h('div', {}, [
                h('p', { class: 'text-sm font-black text-slate-800' }, row.original.doctor?.name || '-'),
                h('p', { class: 'text-xs text-slate-500' }, row.original.doctor?.specialization || '-')
            ])
        ])
    },
    {
        accessorKey: 'day',
        header: 'Hari Praktek',
        cell: ({ row }) => h('span', { class: 'text-sm font-bold text-slate-800 uppercase tracking-widest' }, dayMap[row.original.day] || row.original.day)
    },
    {
        id: 'time',
        header: 'Jam Praktek',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-1.5 text-sm font-bold text-slate-600 bg-slate-100 px-2 py-1 border border-slate-200 w-fit' }, [
            h(Clock, { class: 'h-3.5 w-3.5 text-slate-400' }),
            `${formatTime(row.original.start_time)} - ${formatTime(row.original.end_time)}`
        ])
    },
    {
        accessorKey: 'max_patients',
        header: 'Kuota',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-1.5 text-sm font-bold text-teal-700' }, [
            h(Users, { class: 'h-3.5 w-3.5 text-teal-600' }),
            `${row.original.max_patients} Pasien`
        ])
    },
    {
        accessorKey: 'is_active',
        header: 'Status',
        cell: ({ row }) => row.original.is_active
            ? h('span', { class: 'inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest bg-teal-50 text-teal-700 border border-teal-200' }, [
                h(CheckCircle2, { class: 'h-3.5 w-3.5' }), ' Aktif'
            ])
            : h('span', { class: 'inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest bg-red-50 text-red-700 border border-red-200' }, [
                h(XCircle, { class: 'h-3.5 w-3.5' }), ' Nonaktif'
            ])
    },
    {
        id: 'actions',
        header: () => h('div', { class: 'text-right' }, 'Aksi'),
        cell: ({ row }) => h('div', { class: 'flex items-center justify-end gap-2' }, [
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
        { label: 'Manajemen Dokter' },
        { label: 'Jadwal Praktek' }
      ]" />

      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Jadwal Praktek</h1>
          <p class="text-slate-500 font-medium mt-1">Kelola hari, jam operasional, dan kuota pasien dokter.</p>
        </div>
        <div class="flex gap-3">
          <Button @click="openCreateModal" class="bg-teal-600 hover:bg-teal-700 text-white rounded-none font-bold shadow-sm uppercase tracking-widest text-xs flex items-center gap-2">
            <Plus class="h-4 w-4" /> Tambah Jadwal
          </Button>
        </div>
      </div>

      <!-- Main Content -->
      <div class="bg-white border border-slate-200 shadow-sm rounded-none">
        <DataTable 
          :data="schedules"
          :columns="columns"
          :loading="isLoading"
          :pagination="{
            currentPage: pagination.currentPage,
            totalPages: pagination.lastPage
          }"
          @page-change="fetchSchedules"
        />
      </div>
    </div>

    <!-- Create Modal -->
    <Dialog :open="showCreateModal" @update:open="showCreateModal = $event">
      <DialogContent class="sm:max-w-[500px] rounded-none p-0 overflow-hidden border-t-4 border-t-teal-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100">
            <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800 flex items-center gap-2">
                <Plus class="h-5 w-5 text-teal-600" /> Tambah Jadwal Praktek
            </DialogTitle>
            <DialogDescription class="text-slate-500 mt-1 font-medium">Tentukan waktu ketersediaan dokter melayani pasien.</DialogDescription>
        </div>
        
        <div class="p-6 max-h-[60vh] overflow-y-auto space-y-4">
            <div class="space-y-2">
                <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Pilih Dokter</Label>
                <select v-model="form.doctor_id" class="flex h-10 w-full border border-slate-300 bg-white px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 rounded-none">
                    <option value="" disabled>Pilih Dokter...</option>
                    <option v-for="doc in doctors" :key="doc.id" :value="doc.id">{{ doc.name }} - {{ doc.specialization }}</option>
                </select>
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div class="space-y-2">
                    <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Hari Praktek</Label>
                    <select v-model="form.day" class="flex h-10 w-full border border-slate-300 bg-white px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 rounded-none">
                        <option value="monday">Senin</option>
                        <option value="tuesday">Selasa</option>
                        <option value="wednesday">Rabu</option>
                        <option value="thursday">Kamis</option>
                        <option value="friday">Jumat</option>
                        <option value="saturday">Sabtu</option>
                        <option value="sunday">Minggu</option>
                    </select>
                </div>
                <div class="space-y-2">
                    <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Kuota Pasien / Hari</Label>
                    <Input type="number" min="1" v-model="form.max_patients" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div class="space-y-2">
                    <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide flex items-center gap-1"><Clock class="h-3 w-3"/> Jam Mulai</Label>
                    <Input type="time" v-model="form.start_time" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                </div>
                <div class="space-y-2">
                    <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide flex items-center gap-1"><Clock class="h-3 w-3"/> Jam Selesai</Label>
                    <Input type="time" v-model="form.end_time" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                </div>
            </div>

            <div class="space-y-2 pt-2 border-t border-slate-200">
                <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Status Jadwal</Label>
                <div class="flex items-center gap-4 mt-2">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" v-model="form.is_active" :value="true" class="text-teal-600 focus:ring-teal-500 border-slate-300" />
                        <span class="text-sm font-medium text-slate-700">Aktif</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" v-model="form.is_active" :value="false" class="text-red-600 focus:ring-red-500 border-slate-300" />
                        <span class="text-sm font-medium text-slate-700">Nonaktif</span>
                    </label>
                </div>
            </div>
        </div>
        
        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200 flex sm:justify-between gap-3">
            <Button variant="outline" @click="showCreateModal = false" class="rounded-none font-bold uppercase tracking-widest text-xs border-slate-300 text-slate-600 hover:bg-slate-100">
                Batal
            </Button>
            <Button @click="submitCreate" :disabled="isSubmitting" class="bg-teal-600 hover:bg-teal-700 text-white rounded-none font-bold uppercase tracking-widest text-xs">
                <Loader2 v-if="isSubmitting" class="w-4 h-4 mr-2 animate-spin" />
                Simpan Jadwal
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Edit Modal -->
    <Dialog :open="showEditModal" @update:open="showEditModal = $event">
      <DialogContent class="sm:max-w-[500px] rounded-none p-0 overflow-hidden border-t-4 border-t-amber-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100">
            <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800 flex items-center gap-2">
                <Edit class="h-5 w-5 text-amber-600" /> Edit Jadwal Praktek
            </DialogTitle>
            <DialogDescription class="text-slate-500 mt-1 font-medium">Perbarui waktu ketersediaan dokter melayani pasien.</DialogDescription>
        </div>
        
        <div class="p-6 max-h-[60vh] overflow-y-auto space-y-4">
            <div class="space-y-2">
                <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Pilih Dokter</Label>
                <select v-model="form.doctor_id" disabled class="flex h-10 w-full border border-slate-200 bg-slate-100 text-slate-500 px-3 py-2 text-sm focus-visible:outline-none rounded-none cursor-not-allowed">
                    <option v-for="doc in doctors" :key="doc.id" :value="doc.id">{{ doc.name }} - {{ doc.specialization }}</option>
                </select>
                <p class="text-[10px] text-slate-400">Dokter tidak dapat diubah. Buat jadwal baru jika salah.</p>
            </div>
            
            <div class="grid grid-cols-2 gap-4">
                <div class="space-y-2">
                    <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Hari Praktek</Label>
                    <select v-model="form.day" class="flex h-10 w-full border border-slate-300 bg-white px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 rounded-none">
                        <option value="monday">Senin</option>
                        <option value="tuesday">Selasa</option>
                        <option value="wednesday">Rabu</option>
                        <option value="thursday">Kamis</option>
                        <option value="friday">Jumat</option>
                        <option value="saturday">Sabtu</option>
                        <option value="sunday">Minggu</option>
                    </select>
                </div>
                <div class="space-y-2">
                    <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Kuota Pasien / Hari</Label>
                    <Input type="number" min="1" v-model="form.max_patients" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div class="space-y-2">
                    <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide flex items-center gap-1"><Clock class="h-3 w-3"/> Jam Mulai</Label>
                    <Input type="time" v-model="form.start_time" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                </div>
                <div class="space-y-2">
                    <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide flex items-center gap-1"><Clock class="h-3 w-3"/> Jam Selesai</Label>
                    <Input type="time" v-model="form.end_time" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                </div>
            </div>

            <div class="space-y-2 pt-2 border-t border-slate-200">
                <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Status Jadwal</Label>
                <div class="flex items-center gap-4 mt-2">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" v-model="form.is_active" :value="true" class="text-amber-600 focus:ring-amber-500 border-slate-300" />
                        <span class="text-sm font-medium text-slate-700">Aktif</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" v-model="form.is_active" :value="false" class="text-red-600 focus:ring-red-500 border-slate-300" />
                        <span class="text-sm font-medium text-slate-700">Nonaktif</span>
                    </label>
                </div>
            </div>
        </div>
        
        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200 flex sm:justify-between gap-3">
            <Button variant="outline" @click="showEditModal = false" class="rounded-none font-bold uppercase tracking-widest text-xs border-slate-300 text-slate-600 hover:bg-slate-100">
                Batal
            </Button>
            <Button @click="submitEdit" :disabled="isSubmitting" class="bg-amber-600 hover:bg-amber-700 text-white rounded-none font-bold uppercase tracking-widest text-xs">
                <Loader2 v-if="isSubmitting" class="w-4 h-4 mr-2 animate-spin" />
                Simpan Perubahan
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Delete Confirmation Modal -->
    <Dialog :open="showDeleteModal" @update:open="showDeleteModal = $event">
      <DialogContent class="sm:max-w-[400px] rounded-none p-0 border-t-4 border-t-red-500">
        <div class="p-6 text-center space-y-4">
            <div class="h-16 w-16 bg-red-50 text-red-500 rounded-full flex items-center justify-center mx-auto border border-red-100">
                <Trash2 class="h-8 w-8" />
            </div>
            <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800">Hapus Jadwal?</DialogTitle>
            <DialogDescription class="text-slate-600 font-medium">
                Apakah Anda yakin ingin menghapus jadwal praktek <strong>{{ currentSchedule?.doctor?.name }}</strong> untuk hari <strong>{{ currentSchedule?.day }}</strong>?
            </DialogDescription>
        </div>
        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200 flex sm:justify-between gap-3">
            <Button variant="outline" @click="showDeleteModal = false" :disabled="isSubmitting" class="rounded-none font-bold uppercase tracking-widest text-xs border-slate-300 text-slate-600 hover:bg-slate-100">
                Batal
            </Button>
            <Button @click="submitDelete" :disabled="isSubmitting" class="bg-red-600 hover:bg-red-700 text-white rounded-none font-bold uppercase tracking-widest text-xs">
                <Loader2 v-if="isSubmitting" class="w-4 h-4 mr-2 animate-spin" />
                Hapus Permanen
            </Button>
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
