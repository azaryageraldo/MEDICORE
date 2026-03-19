<script setup>
import { ref, onMounted, h } from 'vue';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Button } from "@/components/ui/button";
import { 
  AlertOctagon, 
  Trash2, 
  Eye, 
  Loader2,
  Filter,
  Clock,
  Globe,
  ServerCrash,
  XCircle,
  CheckCircle2
} from "lucide-vue-next";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import api from '@/services/api';
import { format } from 'date-fns';
import { id } from 'date-fns/locale';

const logs = ref([]);
const isLoading = ref(true);
const isClearing = ref(false);
const showDetailModal = ref(false);
const currentLog = ref(null);

// Confirmation Modal State
const confirmModal = ref({
    show: false,
    title: '',
    message: '',
    action: null,
    loading: false
});

const notification = ref({ show: false, type: 'success', title: '', message: '' });
const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
    if(type === 'success') {
        setTimeout(() => {
            notification.value.show = false;
        }, 3000);
    }
};

const fetchLogs = async () => {
    isLoading.value = true;
    try {
        const response = await api.get('/superadmin/monitoring/error-logs');
        logs.value = response.data.data;
    } catch (error) {
        console.error("Gagal memuat log error:", error);
    } finally {
        isLoading.value = false;
    }
};

const handleClearLogs = () => {
    confirmModal.value = {
        show: true,
        title: 'Bersihkan Semua Log',
        message: 'Apakah Anda yakin ingin menghapus seluruh riwayat log error? Tindakan ini tidak dapat dibatalkan.',
        action: clearLogsExecute,
        loading: false
    };
};

const clearLogsExecute = async () => {
    confirmModal.value.loading = true;
    isClearing.value = true;
    try {
        await api.delete('/superadmin/monitoring/error-logs');
        showNotification('success', 'Berhasil', 'Seluruh log error telah dibersihkan.');
        confirmModal.value.show = false;
        fetchLogs();
    } catch (error) {
        showNotification('error', 'Gagal', 'Terjadi kesalahan saat membersihkan log.');
    } finally {
        isClearing.value = false;
        confirmModal.value.loading = false;
    }
};

const handleDeleteLog = (id) => {
    confirmModal.value = {
        show: true,
        title: 'Hapus Log Error',
        message: 'Apakah Anda yakin ingin menghapus log error ini?',
        action: () => deleteLogExecute(id),
        loading: false
    };
};

const deleteLogExecute = async (id) => {
    confirmModal.value.loading = true;
    try {
        await api.delete(`/superadmin/monitoring/error-logs/${id}`);
        showNotification('success', 'Berhasil', 'Log berhasil dihapus.');
        confirmModal.value.show = false;
        fetchLogs();
    } catch (error) {
        showNotification('error', 'Gagal', 'Gagal menghapus log.');
    } finally {
        confirmModal.value.loading = false;
    }
};

onMounted(fetchLogs);

const openDetailModal = (log) => {
    currentLog.value = log;
    showDetailModal.value = true;
};

const levelClasses = {
    critical: 'bg-rose-100 text-rose-700 border-rose-200',
    error: 'bg-orange-100 text-orange-700 border-orange-200',
    warning: 'bg-amber-100 text-amber-700 border-amber-200',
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
    accessorKey: 'level',
    header: 'Level',
    cell: ({ row }) => h('div', { 
        class: `px-2 py-0.5 rounded-sm text-[10px] font-black border uppercase inline-block ${levelClasses[row.original.level] || 'bg-slate-100 text-slate-700'}` 
    }, row.original.level),
  },
  {
    accessorKey: 'message',
    header: 'Pesan Error',
    cell: ({ row }) => h('div', { class: 'text-sm font-bold text-slate-800 truncate max-w-[300px]' }, row.original.message),
  },
  {
    accessorKey: 'url',
    header: 'Endpoint',
    cell: ({ row }) => h('div', { class: 'text-[11px] font-mono text-slate-500' }, [
        h('span', { class: 'font-black text-slate-700 mr-1' }, row.original.method),
        row.original.url
    ]),
  },
  {
    id: 'actions',
    header: 'Aksi',
    cell: ({ row }) => h('div', { class: 'flex items-center gap-1' }, [
        h(Button, { 
            variant: 'ghost', 
            size: 'icon', 
            class: 'h-8 w-8 text-blue-600 hover:bg-blue-50',
            onClick: () => openDetailModal(row.original)
        }, () => h(Eye, { class: 'h-4 w-4' })),
        h(Button, { 
            variant: 'ghost', 
            size: 'icon', 
            class: 'h-8 w-8 text-rose-600 hover:bg-rose-50',
            onClick: () => handleDeleteLog(row.original.id)
        }, () => h(Trash2, { class: 'h-4 w-4' })),
    ])
  }
];

</script>

<template>
  <DashboardLayout>
    <div class="flex flex-col gap-6 w-full p-2">
      
      <!-- Confirmation Dialog -->
      <Dialog :open="confirmModal.show" @update:open="confirmModal.show = $event">
        <DialogContent class="sm:max-w-[400px] p-6 rounded-none border-0 shadow-2xl bg-white">
          <div class="flex flex-col items-center text-center">
            <div class="mx-auto flex items-center justify-center h-16 w-16 mb-4 text-rose-600">
                <AlertOctagon class="h-16 w-16" stroke-width="1.5" />
            </div>
            <DialogTitle class="text-xl font-bold text-slate-800 uppercase tracking-wide">{{ confirmModal.title }}</DialogTitle>
            <DialogDescription class="text-sm text-slate-500 mt-2 font-medium">
              {{ confirmModal.message }}
            </DialogDescription>
            <div class="mt-8 flex w-full gap-3">
                 <Button type="button" variant="outline" @click="confirmModal.show = false" :disabled="confirmModal.loading" class="flex-1 rounded-sm h-10 font-bold uppercase tracking-wider">
                   Batal
                 </Button>
                 <Button type="button" @click="confirmModal.action" :disabled="confirmModal.loading" class="flex-1 rounded-sm h-10 font-bold uppercase tracking-wider bg-rose-600 hover:bg-rose-700 text-white">
                   <Loader2 v-if="confirmModal.loading" class="mr-2 h-4 w-4 animate-spin" />
                   Ya, Hapus
                 </Button>
            </div>
          </div>
        </DialogContent>
      </Dialog>

      <!-- Notification -->
      <Dialog :open="notification.show" @update:open="notification.show = $event">
        <DialogContent class="sm:max-w-[400px] p-6 rounded-none border-0 shadow-2xl items-center text-center bg-white">
          <div :class="`mx-auto flex items-center justify-center h-16 w-16 mb-4 ${notification.type === 'success' ? 'text-teal-600' : 'text-rose-600'}`">
              <CheckCircle2 v-if="notification.type === 'success'" class="h-16 w-16" stroke-width="1.5" />
              <XCircle v-else class="h-16 w-16" stroke-width="1.5" />
          </div>
          <DialogTitle class="text-xl font-bold text-slate-800 uppercase tracking-wide">{{ notification.title }}</DialogTitle>
          <DialogDescription class="text-sm text-slate-500 mt-2 font-medium">
            {{ notification.message }}
          </DialogDescription>
          <div class="mt-6 flex w-full justify-center">
               <Button type="button" @click="notification.show = false" :class="`w-full rounded-sm h-10 font-bold uppercase tracking-wider ${notification.type === 'success' ? 'bg-teal-600 hover:bg-teal-700 text-white' : 'bg-rose-600 hover:bg-rose-700 text-white'}`">
                 Tutup
               </Button>
          </div>
        </DialogContent>
      </Dialog>

      <!-- Header Section -->
      <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 bg-white p-6 rounded-sm border border-slate-200 shadow-sm">
        <div>
          <div class="flex items-center gap-2 text-xs text-slate-500 mb-2 font-bold uppercase tracking-widest">
             <span class="text-teal-600">Monitoring</span>
             <span>/</span>
             <span class="text-slate-800">Error Log</span>
          </div>
          <h1 class="text-2xl font-black tracking-tight text-slate-900 flex items-center gap-3 uppercase">
            <AlertOctagon class="h-7 w-7 text-rose-600" />
            SYSTEM ERROR LOG
          </h1>
          <p class="text-slate-500 mt-1 text-sm font-medium">
            Laporan kesalahan sistem dan bug yang terdeteksi secara otomatis.
          </p>
        </div>
        <div>
           <Button @click="handleClearLogs" :disabled="isClearing || logs.length === 0" class="bg-rose-600 hover:bg-rose-700 text-white rounded-sm font-bold uppercase tracking-wider text-xs h-10 px-6">
              <Trash2 class="w-4 h-4 mr-2" /> Bersihkan Semua Log
           </Button>
        </div>
      </div>

      <!-- Data Table -->
      <div class="bg-white border border-slate-200 rounded-sm shadow-sm flex flex-col">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
            <div class="flex items-center gap-2">
                <ServerCrash class="w-4 h-4 text-slate-400" />
                <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">Log Kesalahan Sistem</span>
            </div>
            <div class="text-xs font-bold text-slate-400">Total Error: {{ logs.length }} Kejadian</div>
        </div>

        <div v-if="isLoading" class="flex flex-col items-center justify-center py-20">
            <Loader2 class="h-10 w-10 text-teal-600 animate-spin mb-4" />
            <p class="text-slate-500 font-medium text-sm uppercase tracking-widest">Memuat Data Error...</p>
        </div>
        
        <div v-else class="p-4">
            <DataTable :data="logs" :columns="columns" searchPlaceholder="Cari pesan error..." />
        </div>
      </div>

    </div>

    <!-- DETAIL MODAL -->
    <Dialog :open="showDetailModal" @update:open="showDetailModal = $event">
      <DialogContent class="sm:max-w-[700px] p-0 overflow-hidden rounded-sm border border-slate-200 shadow-xl">
        <DialogHeader class="p-6 bg-rose-900 border-b border-rose-800 text-left">
           <DialogTitle class="text-xl font-black text-white uppercase tracking-wider">Laporan Bug Sistem</DialogTitle>
           <DialogDescription class="text-rose-100/70 font-medium mt-1 uppercase text-[10px] tracking-widest">
             Rincian teknis kesalahan eksekusi.
           </DialogDescription>
        </DialogHeader>
        <div class="p-0 max-h-[70vh] overflow-y-auto bg-white">
           <div class="p-6 space-y-6">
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
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Level Bahaya</p>
                    <div :class="`px-2 py-0.5 rounded-sm text-[10px] font-black border uppercase inline-block ${currentLog ? levelClasses[currentLog.level] : ''}`">
                      {{ currentLog?.level }}
                    </div>
                 </div>
                 <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">User Terdampak</p>
                    <p class="text-sm font-bold text-slate-800">{{ currentLog?.user?.name || 'Guest/Unauthenticated' }}</p>
                 </div>
              </div>

              <div>
                 <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Pesan Kesalahan</p>
                 <p class="text-sm font-bold text-rose-700 leading-relaxed p-4 bg-rose-50 border border-rose-100 rounded-sm italic">
                     "{{ currentLog?.message }}"
                 </p>
              </div>

              <div>
                 <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Request Info</p>
                 <div class="bg-slate-900 rounded-sm p-4 font-mono text-[11px] text-slate-300 space-y-2">
                    <p><span class="text-teal-400">METHOD:</span> {{ currentLog?.method }}</p>
                    <p><span class="text-teal-400">URL:</span> {{ currentLog?.url }}</p>
                    <p><span class="text-teal-400">AGENT:</span> {{ currentLog?.user_agent }}</p>
                 </div>
              </div>

              <div>
                 <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Stack Trace</p>
                 <pre class="bg-slate-50 border border-slate-200 rounded-sm p-4 font-mono text-[10px] text-slate-600 overflow-x-auto whitespace-pre-wrap leading-relaxed">
{{ currentLog?.stack_trace }}
                 </pre>
              </div>
           </div>
        </div>
        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-100 flex justify-end">
             <Button type="button" variant="outline" @click="showDetailModal = false" class="rounded-sm font-bold uppercase tracking-wider text-xs px-6">Tutup Laporan</Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

  </DashboardLayout>
</template>
