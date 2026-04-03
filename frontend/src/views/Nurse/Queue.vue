<script setup>
import { ref, onMounted, h } from 'vue';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import Breadcrumb from "@/components/layout/Breadcrumb.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { User, Volume2, CheckCircle2, Clock, Stethoscope, AlertCircle, Loader2, XCircle } from "lucide-vue-next";
import api from '@/services/api';

const queues = ref([]);
const doctors = ref([]);
const isLoading = ref(true);
const isCalling = ref(false);
const isUpdating = ref(false);

const pagination = ref({
    currentPage: 1,
    lastPage: 1,
    total: 0,
    perPage: 10
});
const searchQuery = ref('');
const doctorFilter = ref('all');
const statusFilter = ref('pending');

// Notification Modal State
const notification = ref({ show: false, type: 'success', title: '', message: '' });
const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
    // Auto hide after 3s
    setTimeout(() => { notification.value.show = false; }, 3000);
};

const fetchQueues = async (page = 1) => {
    isLoading.value = true;
    try {
        let url = `/nurse/queue?page=${page}&search=${searchQuery.value}&status=${statusFilter.value}&doctor_id=${doctorFilter.value}`;
        const response = await api.get(url);
        queues.value = response.data.queues.data;
        doctors.value = response.data.doctors;
        
        pagination.value = {
            currentPage: response.data.queues.current_page,
            lastPage: response.data.queues.last_page,
            total: response.data.queues.total,
            perPage: response.data.queues.per_page
        };
    } catch (error) {
        console.error("Gagal memuat data antrian:", error);
        showNotification('error', 'Gagal', 'Tidak dapat mengambil data dari server.');
    } finally {
        isLoading.value = false;
    }
};

onMounted(() => fetchQueues());

const handleFilterChange = () => {
    fetchQueues(1);
};

const callPatient = async (id) => {
    if (isCalling.value) return;
    isCalling.value = true;
    try {
        const response = await api.post(`/nurse/queue/${id}/call`);
        showNotification('success', 'Dipanggil', response.data.message);
        
        // Use browser speech synthesis to announce
        if ('speechSynthesis' in window) {
            const queue = queues.value.find(q => q.id === id);
            if (queue) {
                const text = `Panggilan untuk nomor antrian, ${queue.queue_number}, atas nama, ${queue.patient.name}, silahkan menuju ruang pemeriksaan dokter ${queue.doctor.name}.`;
                const msg = new SpeechSynthesisUtterance(text);
                msg.lang = 'id-ID';
                window.speechSynthesis.speak(msg);
            }
        }
    } catch (error) {
        showNotification('error', 'Gagal', error.response?.data?.message || 'Gagal memanggil pasien.');
    } finally {
        isCalling.value = false;
    }
};

const updateStatus = async (id, status) => {
    isUpdating.value = true;
    try {
        await api.patch(`/nurse/queue/${id}/status`, { status });
        showNotification('success', 'Berhasil', 'Status antrian berhasil diperbarui.');
        fetchQueues(pagination.value.currentPage);
    } catch (error) {
        showNotification('error', 'Gagal', error.response?.data?.message || 'Gagal memperbarui status.');
    } finally {
        isUpdating.value = false;
    }
};

const getStatusBadge = (status) => {
    switch (status) {
        case 'scheduled':
        case 'pending': return 'bg-amber-100 text-amber-700 border-amber-200';
        case 'in_progress': return 'bg-blue-100 text-blue-700 border-blue-200';
        case 'completed': return 'bg-emerald-100 text-emerald-700 border-emerald-200';
        case 'cancelled': return 'bg-rose-100 text-rose-700 border-rose-200';
        default: return 'bg-slate-100 text-slate-700 border-slate-200';
    }
};

const getStatusIcon = (status) => {
    switch (status) {
        case 'scheduled':
        case 'pending': return Clock;
        case 'in_progress': return Stethoscope;
        case 'completed': return CheckCircle2;
        case 'cancelled': return XCircle;
        default: return AlertCircle;
    }
};

const columns = [
    {
        accessorKey: 'queue_number',
        header: 'Nomor',
        cell: ({ row }) => h('div', { class: 'text-2xl font-black text-indigo-700 bg-indigo-50/50 px-4 py-2 inline-block rounded-lg shadow-sm border border-indigo-100' }, row.original.queue_number)
    },
    {
        accessorKey: 'patient',
        header: 'Biodata Pasien',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-3' }, [
            h('div', { class: 'h-12 w-12 bg-blue-50 border border-blue-100 rounded-full flex items-center justify-center shrink-0' }, [
                h(User, { class: 'h-6 w-6 text-blue-600' })
            ]),
            h('div', {}, [
                h('p', { class: 'text-sm font-black text-slate-800 uppercase' }, row.original.patient?.name || '-'),
                h('p', { class: 'text-xs font-bold text-slate-500 tracking-wider' }, `RM: ${row.original.patient?.medical_record_number || '-'}`)
            ])
        ])
    },
    {
        accessorKey: 'doctor',
        header: 'Dokter Pemeriksa',
        cell: ({ row }) => h('span', { class: 'text-sm font-bold text-slate-700' }, row.original.doctor?.name || '-')
    },
    {
        accessorKey: 'status',
        header: 'Status',
        cell: ({ row }) => h('span', { class: `inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-black uppercase tracking-widest rounded-full border shadow-sm ${getStatusBadge(row.original.status)}` }, [
            h(getStatusIcon(row.original.status), { class: 'h-4 w-4' }),
            ` ${['pending', 'scheduled'].includes(row.original.status) ? 'Menunggu' : row.original.status === 'in_progress' ? 'Diperiksa' : row.original.status === 'completed' ? 'Selesai' : 'Dibatalkan'}`
        ])
    },
    {
        id: 'actions',
        header: () => h('div', { class: 'text-right' }, 'Aksi & Panggilan'),
        cell: ({ row }) => {
            const status = row.original.status;
            const buttons = [];

            // Button Call Patient (Audio) - always available unless completed/cancelled
            if (['pending', 'in_progress'].includes(status)) {
                buttons.push(
                    h(Button, { 
                        onClick: () => callPatient(row.original.id), 
                        disabled: isCalling.value,
                        class: 'bg-indigo-600 hover:bg-indigo-700 text-white rounded-none h-10 px-4 text-xs font-bold uppercase tracking-widest shadow-sm flex-1'
                    }, () => [
                        h(Volume2, { class: 'h-4 w-4 mr-2' }),
                        'Panggil Audio'
                    ])
                );
            }

            // Quick Status Actions
            if (status === 'pending') {
                buttons.push(
                    h(Button, { 
                        variant: 'outline',
                        onClick: () => updateStatus(row.original.id, 'cancelled'), 
                        disabled: isUpdating.value,
                        class: 'border-rose-200 text-rose-600 hover:bg-rose-50 rounded-none h-10 px-3 text-xs font-bold uppercase'
                    }, () => 'Batal')
                );
            }

            return h('div', { class: 'flex items-center justify-end gap-2' }, buttons.length > 0 ? buttons : '-');
        }
    }
];
</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 rounded-none min-h-screen relative">
      
      <!-- Toast Notification (Floating) -->
      <div v-if="notification.show" class="fixed top-4 right-4 z-50 animate-in slide-in-from-top-5 fade-in duration-300">
        <div :class="[
            'px-6 py-4 rounded-lg shadow-lg border-l-4 flex items-start gap-3',
            notification.type === 'success' ? 'bg-white border-emerald-500' : 'bg-white border-red-500'
        ]">
            <CheckCircle2 v-if="notification.type === 'success'" class="h-6 w-6 text-emerald-500 shrink-0" />
            <AlertCircle v-else class="h-6 w-6 text-red-500 shrink-0" />
            <div>
                <h4 class="text-sm font-black text-slate-800 uppercase tracking-wide">{{ notification.title }}</h4>
                <p class="text-xs font-medium text-slate-500 mt-0.5">{{ notification.message }}</p>
            </div>
        </div>
      </div>

      <!-- Breadcrumb -->
      <Breadcrumb :items="[
        { label: 'Kelola Antrian' }
      ]" />

      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Monitor Antrian Poliklinik</h1>
          <p class="text-slate-500 font-medium mt-1">Lakukan panggilan audio untuk mengarahkan pasien ke ruang dokter.</p>
        </div>
        <div class="flex flex-wrap gap-3">
          <div class="relative">
             <Input 
                v-model="searchQuery" 
                @keyup.enter="handleFilterChange"
                placeholder="Cari Nama / No. RM..." 
                class="w-56 bg-white rounded-none border-slate-300 focus-visible:ring-indigo-500 h-10"
             />
          </div>
          
          <Select :model-value="doctorFilter" @update:model-value="val => { doctorFilter = val; handleFilterChange(); }">
            <SelectTrigger class="w-[200px] bg-white rounded-none border-slate-300 focus-visible:ring-indigo-500 h-10">
              <SelectValue placeholder="Pilih Dokter" />
            </SelectTrigger>
            <SelectContent class="rounded-none">
              <SelectItem value="all">Semua Dokter</SelectItem>
              <SelectItem v-for="doc in doctors" :key="doc.id" :value="doc.id.toString()">
                Dr. {{ doc.name }}
              </SelectItem>
            </SelectContent>
          </Select>

          <Select :model-value="statusFilter" @update:model-value="val => { statusFilter = val; handleFilterChange(); }">
            <SelectTrigger class="w-[180px] bg-white rounded-none border-slate-300 focus-visible:ring-indigo-500 h-10">
              <SelectValue placeholder="Status Antrian" />
            </SelectTrigger>
            <SelectContent class="rounded-none">
              <SelectItem value="all">Semua Status</SelectItem>
              <SelectItem value="pending">Menunggu</SelectItem>
              <SelectItem value="in_progress">Diperiksa Dokter</SelectItem>
              <SelectItem value="completed">Selesai</SelectItem>
              <SelectItem value="cancelled">Dibatalkan</SelectItem>
            </SelectContent>
          </Select>
        </div>
      </div>

      <!-- Main Content -->
      <div class="bg-white border border-slate-200 shadow-sm rounded-xl overflow-hidden">
        <DataTable 
          :data="queues"
          :columns="columns"
          :loading="isLoading"
          :pagination="{
            currentPage: pagination.currentPage,
            totalPages: pagination.lastPage
          }"
          @page-change="fetchQueues"
        />
      </div>
    </div>
  </DashboardLayout>
</template>
