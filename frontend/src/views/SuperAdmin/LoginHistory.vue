<script setup>
import { ref, onMounted, h } from 'vue';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Button } from "@/components/ui/button";
import { 
  LogIn, 
  User, 
  Building2, 
  Loader2,
  Filter,
  Clock,
  Globe,
  Monitor
} from "lucide-vue-next";
import api from '@/services/api';
import { format } from 'date-fns';
import { id } from 'date-fns/locale';

const logs = ref([]);
const isLoading = ref(true);

const fetchLogs = async () => {
    isLoading.value = true;
    try {
        const response = await api.get('/superadmin/monitoring/login-history');
        logs.value = response.data.data;
    } catch (error) {
        console.error("Gagal memuat riwayat login:", error);
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchLogs);

const columns = [
  {
    accessorKey: 'created_at',
    header: 'Waktu',
    cell: ({ row }) => h('div', { class: 'flex flex-col gap-0.5' }, [
        h('span', { class: 'text-sm font-bold text-slate-700' }, format(new Date(row.original.created_at), 'dd MMM yyyy', { locale: id })),
        h('span', { class: 'text-[11px] font-medium text-slate-400 flex items-center gap-1' }, [h(Clock, {class: 'w-3 h-3'}), format(new Date(row.original.created_at), 'HH:mm:ss')]),
    ]),
  },
  {
    id: 'user',
    header: 'Pengguna',
    cell: ({ row }) => h('div', { class: 'flex flex-col gap-0.5' }, [
        h('span', { class: 'text-sm font-bold text-slate-800' }, row.original.user?.name || 'Unknown'),
        h('span', { class: 'text-[11px] text-slate-500 uppercase tracking-tighter font-black' }, row.original.user?.role || '-'),
    ]),
  },
  {
    id: 'hospital',
    header: 'Rumah Sakit',
    cell: ({ row }) => h('div', { class: 'flex items-center gap-2' }, [
        h(Building2, { class: 'w-4 h-4 text-slate-400' }),
        h('span', { class: 'text-sm font-medium text-slate-600' }, row.original.hospital?.name || 'Platform Central'),
    ]),
  },
  {
    accessorKey: 'action',
    header: 'Aksi',
    cell: ({ row }) => h('div', { 
        class: `px-3 py-1 rounded-full text-[10px] font-black border uppercase inline-block ${row.original.action === 'login' ? 'bg-teal-50 text-teal-700 border-teal-200' : 'bg-slate-50 text-slate-700 border-slate-200'}` 
    }, row.original.action === 'login' ? 'MASUK' : 'KELUAR'),
  },
  {
    accessorKey: 'ip_address',
    header: 'Alamat IP',
    cell: ({ row }) => h('div', { class: 'flex items-center gap-1.5 text-sm text-slate-600 font-mono' }, [
        h(Globe, { class: 'w-3 h-3 text-slate-400' }),
        row.original.ip_address
    ]),
  },
  {
    accessorKey: 'description',
    header: 'Status/Keterangan',
    cell: ({ row }) => h('div', { class: 'text-xs text-slate-500 font-medium' }, row.original.description),
  }
];

</script>

<template>
  <DashboardLayout>
    <div class="flex flex-col gap-6 w-full p-2">
      
      <!-- Header Section -->
      <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 bg-white p-6 rounded-sm border border-slate-200 shadow-sm">
        <div>
          <div class="flex items-center gap-2 text-xs text-slate-500 mb-2 font-bold uppercase tracking-widest">
             <span class="text-teal-600">Monitoring</span>
             <span>/</span>
             <span class="text-slate-800">Login History</span>
          </div>
          <h1 class="text-2xl font-black tracking-tight text-slate-900 flex items-center gap-3 uppercase">
            <LogIn class="h-7 w-7 text-teal-600" />
            LOGIN HISTORY
          </h1>
          <p class="text-slate-500 mt-1 text-sm font-medium">
            Pantau riwayat akses pengguna dan durasi sesi pada platform.
          </p>
        </div>
      </div>

      <!-- Data Table -->
      <div class="bg-white border border-slate-200 rounded-sm shadow-sm flex flex-col">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
            <div class="flex items-center gap-2">
                <Monitor class="w-4 h-4 text-slate-400" />
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Riwayat Akses Terkini</span>
            </div>
            <div class="text-xs font-bold text-slate-400">Total Sesi: {{ logs.length }} Data</div>
        </div>

        <div v-if="isLoading" class="flex flex-col items-center justify-center py-20">
            <Loader2 class="h-10 w-10 text-teal-600 animate-spin mb-4" />
            <p class="text-slate-500 font-medium text-sm uppercase tracking-widest">Memuat Riwayat...</p>
        </div>
        
        <div v-else class="p-4">
            <DataTable :data="logs" :columns="columns" searchPlaceholder="Cari nama user atau IP..." />
        </div>
      </div>

    </div>
  </DashboardLayout>
</template>
