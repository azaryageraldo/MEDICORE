<script setup>
import { ref, onMounted, h } from 'vue';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Building2, Users, UserRound, Calendar, Loader2, Clock, CheckCircle2, XCircle, Ban } from "lucide-vue-next";
import api from '@/services/api';

const activities = ref([]);
const isLoading = ref(true);

const fetchActivities = async () => {
    isLoading.value = true;
    try {
        const response = await api.get('/superadmin/usage/hospital-activity');
        activities.value = response.data.data;
    } catch (error) {
        console.error("Gagal memuat aktivitas rumah sakit:", error);
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchActivities);

const statusClasses = {
    active: 'text-teal-700 bg-teal-50 border-teal-200',
    inactive: 'text-slate-700 bg-slate-100 border-slate-300',
    suspended: 'text-rose-700 bg-rose-50 border-rose-200',
};

const statusLabels = {
    active: 'AKTIF',
    inactive: 'NON-AKTIF',
    suspended: 'DITANGGUHKAN',
};

const columns = [
  {
    accessorKey: 'name',
    header: 'Nama Rumah Sakit',
    cell: ({ row }) => h('div', { class: 'font-bold text-slate-800 text-[15px] flex items-center gap-2' }, [
        h(Building2, { class: 'w-4 h-4 text-slate-400' }),
        row.original.name
    ]),
  },
  {
    id: 'stats',
    header: 'Statistik Data',
    cell: ({ row }) => h('div', { class: 'flex gap-4' }, [
        h('div', { class: 'flex flex-col' }, [
            h('span', { class: 'text-[10px] font-bold text-slate-400 uppercase tracking-widest' }, 'Pasien'),
            h('span', { class: 'text-sm font-black text-slate-700' }, row.original.patients_count),
        ]),
        h('div', { class: 'flex flex-col border-l border-slate-100 pl-4' }, [
            h('span', { class: 'text-[10px] font-bold text-slate-400 uppercase tracking-widest' }, 'Dokter'),
            h('span', { class: 'text-sm font-black text-slate-700' }, row.original.doctors_count),
        ]),
        h('div', { class: 'flex flex-col border-l border-slate-100 pl-4' }, [
            h('span', { class: 'text-[10px] font-bold text-slate-400 uppercase tracking-widest' }, 'Appointment'),
            h('span', { class: 'text-sm font-black text-slate-700' }, row.original.appointments_count),
        ]),
    ]),
  },
  {
    accessorKey: 'last_activity',
    header: 'Aktivitas Terakhir',
    cell: ({ row }) => h('div', { class: 'flex flex-col gap-1' }, [
        h('div', { class: 'flex items-center gap-1.5 text-xs font-semibold text-slate-600' }, [
            h(Clock, { class: 'w-3 h-3 text-teal-500' }),
            row.original.last_activity ? new Date(row.original.last_activity).toLocaleString('id-ID') : 'Tidak ada aktivitas'
        ]),
    ]),
  },
  {
    accessorKey: 'status',
    header: 'Status',
    cell: ({ row }) => h('div', { class: 'flex items-center' }, [
      h('span', { 
        class: `px-3 py-1 rounded-sm text-[10px] font-black border ${statusClasses[row.original.status] || statusClasses.inactive}` 
      }, statusLabels[row.original.status] || 'UNKNOWN'),
    ]),
  },
];

</script>

<template>
  <DashboardLayout>
    <div class="flex flex-col gap-6 w-full p-2">
      
      <!-- Header Section -->
      <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 bg-white p-6 rounded-sm border border-slate-200 shadow-sm">
        <div>
          <div class="flex items-center gap-2 text-xs text-slate-500 mb-2 font-bold uppercase tracking-widest">
             <span class="text-teal-600">Super Admin</span>
             <span>/</span>
             <span class="text-slate-800">Monitoring Penggunaan</span>
             <span>/</span>
             <span class="text-slate-800">Aktivitas RS</span>
          </div>
          <h1 class="text-2xl font-black tracking-tight text-slate-900 flex items-center gap-3 uppercase">
            <Building2 class="h-7 w-7 text-teal-600" />
            AKTIVITAS RUMAH SAKIT
          </h1>
          <p class="text-slate-500 mt-1 text-sm font-medium">
            Monitoring intensitas penggunaan sistem dan volume data pada tiap rumah sakit mitra.
          </p>
        </div>
      </div>

      <!-- Data Table -->
      <div class="bg-white border border-slate-200 rounded-sm shadow-sm flex flex-col">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
            <div class="text-xs font-bold text-slate-500 uppercase tracking-wider">Daftar Aktivitas Institusi</div>
            <div class="text-xs font-bold text-slate-400 uppercase tracking-widest">Total: {{ activities.length }} Rumah Sakit</div>
        </div>

        <div v-if="isLoading" class="flex flex-col items-center justify-center py-20">
            <Loader2 class="h-10 w-10 text-teal-600 animate-spin mb-4" />
            <p class="text-slate-500 font-medium text-sm uppercase tracking-widest">Memuat Data Aktivitas...</p>
        </div>
        
        <div v-else class="p-4">
            <DataTable :data="activities" :columns="columns" searchPlaceholder="Cari rumah sakit..." />
        </div>
      </div>

    </div>
  </DashboardLayout>
</template>
