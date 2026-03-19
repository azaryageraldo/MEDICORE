<script setup>
import { ref, onMounted, h, computed } from 'vue';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Button } from "@/components/ui/button";
import { Badge } from "@/components/ui/badge";
import { 
  Activity, 
  User, 
  Building2, 
  Calendar, 
  Info, 
  Search, 
  Loader2,
  Filter,
  Eye,
  Clock,
  Globe
} from "lucide-vue-next";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import api from '@/services/api';
import { format } from 'date-fns';
import { id } from 'date-fns/locale';

const logs = ref([]);
const isLoading = ref(true);
const showDetailModal = ref(false);
const currentLog = ref(null);

const fetchLogs = async () => {
    isLoading.value = true;
    try {
        const response = await api.get('/superadmin/monitoring/activity-logs');
        logs.value = response.data.data;
    } catch (error) {
        console.error("Gagal memuat log aktivitas:", error);
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchLogs);

const openDetailModal = (log) => {
    currentLog.value = log;
    showDetailModal.value = true;
};

const actionLabels = {
    'create_patient': 'Tambah Pasien',
    'update_patient': 'Edit Pasien',
    'create_appointment': 'Buat Janji Temu',
    'complete_appointment': 'Selesaikan Janji',
    'create_medical_record': 'Rekam Medis Baru',
    'create_prescription': 'Resep Obat',
    'create_billing': 'Buat Tagihan',
    'update_billing': 'Update Tagihan',
    'add_medicine': 'Tambah Stok Obat',
    'update_hospital': 'Update RS',
};

const getActionColor = (action) => {
    if (action.includes('create') || action.includes('add')) return 'bg-emerald-50 text-emerald-700 border-emerald-200';
    if (action.includes('update')) return 'bg-amber-50 text-amber-700 border-amber-200';
    if (action.includes('delete')) return 'bg-rose-50 text-rose-700 border-rose-200';
    return 'bg-blue-50 text-blue-700 border-blue-200';
};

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
        h('span', { class: 'text-sm font-bold text-slate-800' }, row.original.user?.name || 'Sistem'),
        h('span', { class: 'text-[11px] text-slate-500 uppercase tracking-tighter font-black' }, row.original.user?.role || 'SYSTEM'),
    ]),
  },
  {
    id: 'hospital',
    header: 'Rumah Sakit',
    cell: ({ row }) => h('div', { class: 'flex items-center gap-2' }, [
        h(Building2, { class: 'w-4 h-4 text-slate-400' }),
        h('span', { class: 'text-sm font-medium text-slate-600' }, row.original.hospital?.name || 'Platform'),
    ]),
  },
  {
    accessorKey: 'action',
    header: 'Aktivitas',
    cell: ({ row }) => h('div', { 
        class: `px-2 py-0.5 rounded-sm text-[10px] font-black border uppercase inline-block ${getActionColor(row.original.action)}` 
    }, actionLabels[row.original.action] || row.original.action),
  },
  {
    accessorKey: 'description',
    header: 'Keterangan',
    cell: ({ row }) => h('div', { class: 'text-sm text-slate-600 truncate max-w-[250px]' }, row.original.description),
  },
  {
    id: 'actions',
    header: 'Detail',
    cell: ({ row }) => h(Button, { 
        variant: 'ghost', 
        size: 'icon', 
        class: 'h-8 w-8 text-teal-600 hover:bg-teal-50',
        onClick: () => openDetailModal(row.original)
    }, () => h(Eye, { class: 'h-4 w-4' }))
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
             <span class="text-slate-800">Activity Log</span>
          </div>
          <h1 class="text-2xl font-black tracking-tight text-slate-900 flex items-center gap-3 uppercase">
            <Activity class="h-7 w-7 text-teal-600" />
            ACTIVITY LOG
          </h1>
          <p class="text-slate-500 mt-1 text-sm font-medium">
            Monitoring seluruh aktivitas pengguna dan perubahan data dalam platform.
          </p>
        </div>
      </div>

      <!-- Data Table -->
      <div class="bg-white border border-slate-200 rounded-sm shadow-sm flex flex-col">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
            <div class="flex items-center gap-2">
                <Filter class="w-4 h-4 text-slate-400" />
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Log Aktivitas Sistem</span>
            </div>
            <div class="text-xs font-bold text-slate-400">Total Log: {{ logs.length }} Data</div>
        </div>

        <div v-if="isLoading" class="flex flex-col items-center justify-center py-20">
            <Loader2 class="h-10 w-10 text-teal-600 animate-spin mb-4" />
            <p class="text-slate-500 font-medium text-sm uppercase tracking-widest">Memuat Data Log...</p>
        </div>
        
        <div v-else class="p-4">
            <DataTable :data="logs" :columns="columns" searchPlaceholder="Cari aktivitas atau user..." />
        </div>
      </div>

    </div>

    <!-- DETAIL MODAL -->
    <Dialog :open="showDetailModal" @update:open="showDetailModal = $event">
      <DialogContent class="sm:max-w-[500px] p-0 overflow-hidden rounded-sm border border-slate-200 shadow-xl">
        <DialogHeader class="p-6 bg-slate-900 border-b border-slate-800 text-left">
           <DialogTitle class="text-xl font-black text-white uppercase tracking-wider">Detail Aktivitas</DialogTitle>
           <DialogDescription class="text-slate-400 font-medium mt-1">
             Rincian lengkap jejak audit sistem.
           </DialogDescription>
        </DialogHeader>
        <div class="p-6 space-y-6 bg-white">
           <div class="grid grid-cols-2 gap-6">
              <div>
                 <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1 flex items-center gap-1.5"><Clock class="w-3 h-3"/> Waktu Kejadian</p>
                 <p class="text-sm font-bold text-slate-800" v-if="currentLog">
                    {{ format(new Date(currentLog.created_at), 'eeee, dd MMMM yyyy HH:mm:ss', { locale: id }) }}
                 </p>
              </div>
              <div>
                 <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1 flex items-center gap-1.5"><Globe class="w-3 h-3"/> Alamat IP</p>
                 <p class="text-sm font-bold text-slate-800">{{ currentLog?.ip_address || '-' }}</p>
              </div>
              <div>
                 <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1 flex items-center gap-1.5"><User class="w-3 h-3"/> Pengguna</p>
                 <p class="text-sm font-bold text-slate-800">{{ currentLog?.user?.name || 'Sistem' }}</p>
                 <p class="text-[10px] text-slate-500 font-black uppercase">{{ currentLog?.user?.role || 'SYSTEM' }}</p>
              </div>
              <div>
                 <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1 flex items-center gap-1.5"><Building2 class="w-3 h-3"/> Rumah Sakit</p>
                 <p class="text-sm font-bold text-slate-800">{{ currentLog?.hospital?.name || 'Platform Central' }}</p>
              </div>
           </div>

           <div>
              <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Aktivitas Dilakukan</p>
              <div :class="`px-3 py-1 rounded-sm text-xs font-black border uppercase inline-block mb-2 ${currentLog ? getActionColor(currentLog.action) : ''}`">
                {{ currentLog ? (actionLabels[currentLog.action] || currentLog.action) : '' }}
              </div>
              <p class="text-sm font-semibold text-slate-700 leading-relaxed p-3 bg-slate-50 border border-slate-100 rounded-sm">
                  {{ currentLog?.description }}
              </p>
           </div>

           <div v-if="currentLog?.model" class="border-t border-slate-100 pt-4">
              <h4 class="text-xs font-black text-slate-800 uppercase tracking-widest mb-3 flex items-center gap-2">
                 <Info class="w-4 h-4 text-teal-600"/> Data Terdampak
              </h4>
              <div class="grid grid-cols-2 gap-4">
                 <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Model / Tabel</p>
                    <p class="text-sm font-bold text-slate-800">{{ currentLog?.model }}</p>
                 </div>
                 <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">ID Data</p>
                    <p class="text-sm font-bold text-slate-800">#{{ currentLog?.model_id }}</p>
                 </div>
              </div>
           </div>
        </div>
        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-100 flex justify-end">
             <Button type="button" variant="outline" @click="showDetailModal = false" class="rounded-sm font-bold uppercase tracking-wider text-xs px-6">Tutup Log</Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

  </DashboardLayout>
</template>
