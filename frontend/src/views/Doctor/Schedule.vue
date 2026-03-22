<script setup>
import { ref, onMounted, h } from 'vue';
import DashboardLayout from '@/layouts/DashboardLayout.vue';
import Breadcrumb from "@/components/layout/Breadcrumb.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogTitle } from "@/components/ui/dialog";
import { Calendar as CalendarIcon, Clock, Users, CheckCircle2, XCircle, Loader2, User, Activity } from "lucide-vue-next";
import api from '@/services/api';

const activeTab = ref('calendar');
const loading = ref({
  schedules: false,
  appointments: false
});

const getTodayDate = () => {
  const d = new Date();
  const year = d.getFullYear();
  let month = '' + (d.getMonth() + 1);
  let day = '' + d.getDate();
  if (month.length < 2) month = '0' + month;
  if (day.length < 2) day = '0' + day;
  return [year, month, day].join('-');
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

const schedules = ref([]);
const appointments = ref({ data: [], current_page: 1, last_page: 1 });
const filters = ref({
  search: '',
  date: getTodayDate(),
  status: ''
});

// Notifications
const notification = ref({ show: false, type: 'success', title: '', message: '' });
const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
};

// Modals
const confirmModal = ref({ show: false, appointment: null, type: '' });
const isSubmittingStatus = ref(false);

const formatTime = (time) => {
    return time ? time.substring(0, 5) : '-';
};

const extractPage = (pageVal) => {
  return typeof pageVal === 'number' ? pageVal : 1;
};

// DataTable Columns for Appointments
const columns = [
    {
        accessorKey: 'queue_number',
        header: 'No. Antrian',
        cell: ({ row }) => h('div', { class: 'text-center' }, [
            h('span', { class: 'inline-flex items-center justify-center h-10 w-10 bg-indigo-50 border border-indigo-100 text-indigo-700 font-black text-lg shadow-sm' }, row.original.queue_number)
        ])
    },
    {
        accessorKey: 'patient',
        header: 'Data Pasien',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-3' }, [
            h('div', { class: 'h-10 w-10 bg-slate-100 border border-slate-200 flex items-center justify-center shrink-0' }, [
                h(User, { class: 'h-5 w-5 text-slate-500' })
            ]),
            h('div', {}, [
                h('p', { class: 'text-sm font-black text-slate-800 uppercase tracking-tight' }, row.original.patient?.name || '-'),
                h('p', { class: 'text-xs font-bold text-slate-500' }, `RM: ${row.original.patient?.medical_record_number || '-'}`)
            ])
        ])
    },
    {
        accessorKey: 'complaint',
        header: 'Keluhan / Catatan Awal',
        cell: ({ row }) => h('div', { class: 'flex items-start gap-2 max-w-[200px]' }, [
            h(Activity, { class: 'h-4 w-4 text-slate-400 mt-0.5 shrink-0' }),
            h('p', { class: 'text-sm text-slate-600 line-clamp-2' }, row.original.complaint || '-')
        ])
    },
    {
        accessorKey: 'status',
        header: 'Status',
        cell: ({ row }) => {
            const status = row.original.status;
            let bgClass = 'bg-slate-50 text-slate-700 border-slate-200';
            let icon = Clock;
            let label = 'Menunggu';
            
            if (status === 'completed') {
                bgClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                icon = CheckCircle2;
                label = 'Selesai';
            } else if (status === 'scheduled') {
                bgClass = 'bg-blue-50 text-blue-700 border-blue-200';
                icon = CalendarIcon;
                label = 'Terjadwal';
            } else if (status === 'cancelled') {
                bgClass = 'bg-red-50 text-red-700 border-red-200';
                icon = XCircle;
                label = 'Dibatalkan';
            }
            
            return h('span', { class: `inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest border ${bgClass}` }, [
                h(icon, { class: 'h-3.5 w-3.5' }), ` ${label}`
            ]);
        }
    },
    {
        id: 'actions',
        header: () => h('div', { class: 'text-right' }, 'Aksi'),
        cell: ({ row }) => {
            if (row.original.status === 'scheduled') {
                return h('div', { class: 'flex items-center justify-end gap-2' }, [
                    h(Button, { 
                        variant: 'outline', 
                        size: 'sm', 
                        onClick: () => openConfirmModal(row.original, 'completed'), 
                        class: 'rounded-none border-slate-200 text-slate-600 hover:text-emerald-600 hover:bg-emerald-50 h-8 px-2',
                        title: 'Tandai Selesai'
                    }, () => h(CheckCircle2, { class: 'h-4 w-4' })),
                    h(Button, { 
                        variant: 'outline', 
                        size: 'sm', 
                        onClick: () => openConfirmModal(row.original, 'cancelled'), 
                        class: 'rounded-none border-slate-200 text-slate-600 hover:text-red-600 hover:bg-red-50 h-8 px-2',
                        title: 'Batalkan'
                    }, () => h(XCircle, { class: 'h-4 w-4' }))
                ]);
            } else {
                return h('div', { class: 'text-right text-xs font-bold text-slate-400 uppercase tracking-widest' }, 'TERKUNCI');
            }
        }
    }
];

// Fetch Data
const fetchSchedules = async () => {
  loading.value.schedules = true;
  try {
    const response = await api.get('/doctor/schedule');
    schedules.value = response.data;
  } catch (error) {
    showNotification('error', 'Gagal', 'Gagal memuat jadwal praktek Anda.');
  } finally {
    loading.value.schedules = false;
  }
};

const fetchAppointments = async (page = 1) => {
  loading.value.appointments = true;
  try {
    const params = {
      page,
      date: filters.value.date,
      status: filters.value.status,
      search: filters.value.search,
      per_page: 10
    };
    
    const response = await api.get('/doctor/appointments', { params });
    appointments.value = response.data;
  } catch (error) {
    showNotification('error', 'Gagal', 'Gagal memuat daftar pasien.');
  } finally {
    loading.value.appointments = false;
  }
};

let searchTimeout = null;
const debounceSearch = () => {
  if (searchTimeout) clearTimeout(searchTimeout);
  searchTimeout = setTimeout(() => {
    fetchAppointments(1);
  }, 500);
};

// Status Update Actions
const openConfirmModal = (appointment, type) => {
    confirmModal.value = { show: true, appointment, type };
};

const executeStatusUpdate = async () => {
    isSubmittingStatus.value = true;
    try {
        await api.patch(`/doctor/appointments/${confirmModal.value.appointment.id}/status`, {
            status: confirmModal.value.type
        });
        confirmModal.value.show = false;
        showNotification('success', 'Berhasil', 'Status antrian berhasil diperbarui.');
        fetchAppointments(appointments.value.current_page || 1);
    } catch (error) {
        showNotification('error', 'Gagal', error.response?.data?.message || 'Gagal memperbarui status');
    } finally {
        isSubmittingStatus.value = false;
    }
};

onMounted(() => {
  fetchSchedules();
  fetchAppointments();
});
</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 rounded-none min-h-screen">
      <!-- Breadcrumb -->
      <Breadcrumb :items="[
        { label: 'Jadwal Saya' }
      ]" />

      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Jadwal Saya</h1>
          <p class="text-slate-500 font-medium mt-1">Kelola jadwal praktek dan daftar antrian pasien Anda secara langsung.</p>
        </div>
      </div>

      <!-- Tab Buttons -->
      <div class="flex space-x-2 border-b border-slate-200">
        <button
          @click="activeTab = 'calendar'"
          :class="['px-6 py-3 text-sm font-bold uppercase tracking-widest border-b-2 transition-colors', activeTab === 'calendar' ? 'border-teal-600 text-teal-700 bg-teal-50/50' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300']"
        >
          Kalender Praktek
        </button>
        <button
          @click="activeTab = 'appointments'"
          :class="['px-6 py-3 text-sm font-bold uppercase tracking-widest border-b-2 transition-colors', activeTab === 'appointments' ? 'border-teal-600 text-teal-700 bg-teal-50/50' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300']"
        >
          Daftar Antrian Pasien
        </button>
      </div>

      <!-- Calendar Tab Content -->
      <div v-show="activeTab === 'calendar'" class="mt-6">
        <div v-if="loading.schedules" class="flex justify-center flex-col items-center py-20">
          <Loader2 class="h-8 w-8 animate-spin text-teal-600 mb-4" />
          <p class="text-sm font-bold text-slate-500 uppercase tracking-widest">Memuat Jadwal...</p>
        </div>
        
        <div v-else>
           <div v-if="schedules.length === 0" class="text-center py-16 bg-white border border-slate-200 shadow-sm rounded-none">
             <CalendarIcon class="mx-auto h-12 w-12 text-slate-300 mb-3" />
             <h3 class="text-lg font-black text-slate-700 uppercase tracking-tight">Belum ada jadwal praktek</h3>
             <p class="text-sm text-slate-500 font-medium mt-1">Hubungi Administrator Rumah Sakit untuk mengatur jadwal Anda.</p>
           </div>
           
           <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
              <div v-for="schedule in schedules" :key="schedule.id" class="bg-white p-6 border-l-4 border-teal-500 shadow-sm transition-all hover:shadow-md">
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1">Hari Praktek</p>
                        <h3 class="text-2xl font-black text-slate-800 uppercase">{{ dayMap[schedule.day] || schedule.day }}</h3>
                    </div>
                    <span :class="schedule.is_active ? 'bg-teal-50 text-teal-700 border-teal-200' : 'bg-red-50 text-red-700 border-red-200'" class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest border">
                       <CheckCircle2 v-if="schedule.is_active" class="h-3 w-3" />
                       <XCircle v-else class="h-3 w-3" />
                       {{ schedule.is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
                
                <div class="space-y-4 pt-4 border-t border-slate-100">
                    <div class="flex items-center gap-3">
                        <div class="h-8 w-8 bg-slate-50 border border-slate-200 flex items-center justify-center shrink-0">
                            <Clock class="h-4 w-4 text-slate-500" />
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Jam Praktek</p>
                            <p class="text-sm font-bold text-slate-800">{{ formatTime(schedule.start_time) }} WIB - {{ formatTime(schedule.end_time) }} WIB</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="h-8 w-8 bg-slate-50 border border-slate-200 flex items-center justify-center shrink-0">
                            <Users class="h-4 w-4 text-slate-500" />
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Kuota Pasien / Sesi</p>
                            <p class="text-sm font-bold text-teal-700">{{ schedule.max_patients }} Pasien</p>
                        </div>
                    </div>
                </div>
              </div>
           </div>
        </div>
      </div>

      <!-- Appointments Tab Content -->
      <div v-show="activeTab === 'appointments'" class="bg-white border border-slate-200 shadow-sm rounded-none mt-6">
        <!-- Toolbar -->
        <div class="p-6 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex flex-col md:flex-row gap-4 w-full md:w-auto">
                <div class="relative w-full md:w-64">
                    <Input 
                        v-model="filters.search" 
                        @keyup.enter="debounceSearch"
                        placeholder="Cari pasien / No. RM..." 
                        class="w-full bg-white rounded-none border-slate-300 h-10"
                    />
                </div>
                <input 
                    type="date" 
                    v-model="filters.date"
                    @change="fetchAppointments(1)"
                    class="flex h-10 w-full md:w-40 border border-slate-300 bg-white px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 rounded-none"
                />
                <select 
                    v-model="filters.status"
                    @change="fetchAppointments(1)"
                    class="flex h-10 w-full md:w-40 border border-slate-300 bg-white px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 rounded-none"
                >
                    <option value="">Semua Status</option>
                    <option value="scheduled">Terjadwal</option>
                    <option value="completed">Selesai</option>
                    <option value="cancelled">Dibatalkan</option>
                </select>
            </div>
            <div class="flex items-center gap-3">
               <Button @click="debounceSearch" class="bg-teal-600 hover:bg-teal-700 text-white rounded-none font-bold shadow-sm uppercase tracking-widest text-xs h-10">
                   Terapkan Filter
               </Button>
            </div>
        </div>

        <DataTable 
          :data="appointments.data || []"
          :columns="columns"
          :loading="loading.appointments"
          :pagination="{
            currentPage: extractPage(appointments.current_page) || 1,
            totalPages: extractPage(appointments.last_page) || 1
          }"
          @page-change="fetchAppointments"
        />
      </div>
    </div>
    
    <!-- Confirm Action Modal -->
    <Dialog :open="confirmModal.show" @update:open="confirmModal.show = $event">
      <DialogContent class="sm:max-w-[400px] rounded-none p-0 border-t-4" :class="confirmModal.type === 'completed' ? 'border-t-emerald-500' : 'border-t-red-500'">
        <div class="p-6 text-center space-y-4">
            <div class="h-16 w-16 rounded-full flex items-center justify-center mx-auto border" :class="confirmModal.type === 'completed' ? 'bg-emerald-50 text-emerald-500 border-emerald-100' : 'bg-red-50 text-red-500 border-red-100'">
                <CheckCircle2 v-if="confirmModal.type === 'completed'" class="h-8 w-8" />
                <XCircle v-else class="h-8 w-8" />
            </div>
            <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800">
                {{ confirmModal.type === 'completed' ? 'Selesaikan Pemeriksaan?' : 'Batalkan Antrian?' }}
            </DialogTitle>
            <DialogDescription class="text-slate-600 font-medium">
                {{ confirmModal.type === 'completed' ? 'Apakah sesi pemeriksaan pasien ini telah selesai?' : 'Yakin ingin membatalkan antrian pasien ini?' }}
            </DialogDescription>
        </div>
        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200 grid grid-cols-2 gap-2">
            <Button variant="outline" @click="confirmModal.show = false" :disabled="isSubmittingStatus" class="rounded-none uppercase tracking-widest text-xs font-bold w-full">Kembali</Button>
            <Button @click="executeStatusUpdate" :disabled="isSubmittingStatus" class="text-white rounded-none uppercase tracking-widest text-xs font-bold w-full" :class="confirmModal.type === 'completed' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-red-600 hover:bg-red-700'">
                <Loader2 v-if="isSubmittingStatus" class="h-4 w-4 animate-spin mr-2" />
                <span v-else>Ya, Proses</span>
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Global Notification Form -->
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
