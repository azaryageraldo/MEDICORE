<script setup>
import { ref, onMounted, watch } from 'vue';
import DashboardLayout from '@/layouts/DashboardLayout.vue';
import Breadcrumb from '@/components/layout/Breadcrumb.vue';
import pharmacyReportService from '@/services/pharmacyReportService';
import { 
    FileText, History, Search, Filter, 
    Loader2, ChevronLeft, ChevronRight, 
    Calendar, User, Pill, Activity,
    CheckCircle2, Clock, AlertTriangle,
    ArrowRight, Info, Building
} from 'lucide-vue-next';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogFooter } from "@/components/ui/dialog";
import { Button } from "@/components/ui/button";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";

// ── State ────────────────────────────────────────────────────
const activeTab = ref('history');
const historyData = ref([]);
const activityData = ref([]);
const stats = ref({
    total: 0,
    today: 0,
    pending: 0,
    completed: 0,
    low_stock: 0
});

const loading = ref(true);
const historyPagination = ref({ current_page: 1, last_page: 1, total: 0 });
const activityPagination = ref({ current_page: 1, last_page: 1, total: 0 });

const filters = ref({
    search: '',
    status: '',
    start_date: '',
    end_date: '',
    per_page: 10
});

const logFilters = ref({
    search: '',
    per_page: 10
});

const selectedPrescription = ref(null);
const showDetailModal = ref(false);
const detailLoading = ref(false);

// ── Fetch Data ───────────────────────────────────────────────
const fetchStats = async () => {
    try {
        const response = await pharmacyReportService.getStatistics();
        stats.value = response.data;
    } catch (error) {
        console.error('Gagal memuat statistik:', error);
    }
};

const fetchHistory = async (page = 1) => {
    loading.value = true;
    try {
        const response = await pharmacyReportService.getPrescriptionHistory({
            page,
            ...filters.value
        });
        historyData.value = response.data.data;
        historyPagination.value = {
            current_page: response.data.current_page,
            last_page: response.data.last_page,
            total: response.data.total
        };
    } catch (error) {
        console.error('Gagal memuat riwayat resep:', error);
    } finally {
        loading.value = false;
    }
};

const fetchActivityLogs = async (page = 1) => {
    loading.value = true;
    try {
        const response = await pharmacyReportService.getActivityLogs({
            page,
            ...logFilters.value
        });
        activityData.value = response.data.data;
        activityPagination.value = {
            current_page: response.data.current_page,
            last_page: response.data.last_page,
            total: response.data.total
        };
    } catch (error) {
        console.error('Gagal memuat log aktivitas:', error);
    } finally {
        loading.value = false;
    }
};

const openDetailModal = (prescription) => {
    selectedPrescription.value = prescription;
    showDetailModal.value = true;
};

// ── Watchers ─────────────────────────────────────────────────
watch(activeTab, (newTab) => {
    if (newTab === 'history') fetchHistory(1);
    else if (newTab === 'activity') fetchActivityLogs(1);
});

let searchTimeout;
watch(() => [filters.value.search, filters.value.status, filters.value.start_date, filters.value.end_date], () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        fetchHistory(1);
    }, 500);
});

watch(() => logFilters.value.search, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        fetchActivityLogs(1);
    }, 500);
});

onMounted(() => {
    fetchStats();
    fetchHistory();
});

// ── Helpers ───────────────────────────────────────────────────
const getStatusLabel = (status) => {
    switch (status) {
        case 'pending': return { text: 'Menunggu', cls: 'bg-amber-50 text-amber-700 border-amber-200', icon: Clock };
        case 'processing': return { text: 'Diproses', cls: 'bg-blue-50 text-blue-700 border-blue-200', icon: Activity };
        case 'dispensed': return { text: 'Selesai', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200', icon: CheckCircle2 };
        case 'cancelled': return { text: 'Batal', cls: 'bg-rose-50 text-rose-700 border-rose-200', icon: AlertTriangle };
        default: return { text: status, cls: 'bg-slate-50 text-slate-700 border-slate-200', icon: Info };
    }
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};
</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 min-h-screen">
      
      <!-- ── Breadcrumb ─────────────────────────── -->
      <Breadcrumb :items="[{ label: 'Panel Farmasi' }, { label: 'Laporan & Riwayat' }]" />

      <!-- ── Header ────────────────────────────── -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Laporan & Riwayat</h1>
          <p class="text-slate-500 font-medium mt-1">Pantau riwayat resep, stok, dan log aktivitas operasional farmasi.</p>
        </div>
      </div>

      <!-- ── Stats Cards ────────────────────────── -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 border border-slate-200 shadow-sm flex items-center gap-4">
            <div class="h-12 w-12 bg-teal-50 flex items-center justify-center text-teal-600 border border-teal-100">
                <FileText class="h-6 w-6" />
            </div>
            <div>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest leading-none">Total Resep</p>
                <p class="text-2xl font-black text-slate-800 mt-1">{{ stats.total }}</p>
            </div>
        </div>
        
        <div class="bg-white p-5 border border-slate-200 shadow-sm flex items-center gap-4">
            <div class="h-12 w-12 bg-blue-50 flex items-center justify-center text-blue-600 border border-blue-100">
                <Calendar class="h-6 w-6" />
            </div>
            <div>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest leading-none">Resep Hari Ini</p>
                <p class="text-2xl font-black text-slate-800 mt-1">{{ stats.today }}</p>
            </div>
        </div>

        <div class="bg-white p-5 border border-slate-200 shadow-sm flex items-center gap-4">
            <div class="h-12 w-12 bg-amber-50 flex items-center justify-center text-amber-600 border border-amber-100">
                <Clock class="h-6 w-6" />
            </div>
            <div>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest leading-none">Menunggu</p>
                <p class="text-2xl font-black text-slate-800 mt-1">{{ stats.pending }}</p>
            </div>
        </div>

        <div class="bg-white p-5 border border-slate-200 shadow-sm flex items-center gap-4">
            <div class="h-12 w-12 bg-rose-50 flex items-center justify-center text-rose-600 border border-rose-100">
                <AlertTriangle class="h-6 w-6" />
            </div>
            <div>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest leading-none">Stok Menipis</p>
                <p class="text-2xl font-black text-rose-600 mt-1">{{ stats.low_stock }}</p>
            </div>
        </div>
      </div>

      <!-- ── Main Content Tabs ──────────────────── -->
      <Tabs v-model="activeTab" class="w-full">
        <TabsList class="bg-white border border-slate-200 p-1 rounded-none h-14 w-full md:w-auto">
            <TabsTrigger value="history" class="px-8 font-black uppercase tracking-widest text-[10px] h-full data-[state=active]:bg-slate-900 data-[state=active]:text-white rounded-none">
                <History class="h-4 w-4 mr-2" /> Riwayat Resep
            </TabsTrigger>
            <TabsTrigger value="activity" class="px-8 font-black uppercase tracking-widest text-[10px] h-full data-[state=active]:bg-slate-900 data-[state=active]:text-white rounded-none">
                <Activity class="h-4 w-4 mr-2" /> Log Aktivitas
            </TabsTrigger>
        </TabsList>

        <TabsContent value="history" class="mt-4 space-y-4">
            <!-- History Filters -->
            <div class="bg-white p-4 border border-slate-200 shadow-sm flex flex-col md:flex-row gap-4 items-center">
                <div class="relative flex-1 w-full">
                    <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                    <input 
                        v-model="filters.search"
                        type="text" 
                        placeholder="Cari Nama Pasien..."
                        class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 text-sm font-bold focus:outline-none focus:border-teal-500 transition-colors"
                    />
                </div>
                <div class="flex items-center gap-2 w-full md:w-auto">
                        <select 
                            v-model="filters.status"
                            class="w-full md:w-40 px-3 py-2 bg-slate-50 border border-slate-200 text-sm font-bold focus:outline-none focus:border-teal-500 transition-colors"
                        >
                            <option value="">Semua Status</option>
                            <option value="pending">Menunggu</option>
                            <option value="processing">Diproses</option>
                            <option value="dispensed">Selesai</option>
                            <option value="cancelled">Batal</option>
                        </select>
                    <input 
                        type="date" 
                        v-model="filters.start_date"
                        class="w-full md:w-40 px-3 py-2 bg-slate-50 border border-slate-200 text-sm font-bold focus:outline-none focus:border-teal-500 transition-colors"
                    />
                    <ArrowRight class="h-4 w-4 text-slate-400 hidden md:block" />
                    <input 
                        type="date" 
                        v-model="filters.end_date"
                        class="w-full md:w-40 px-3 py-2 bg-slate-50 border border-slate-200 text-sm font-bold focus:outline-none focus:border-teal-500 transition-colors"
                    />
                </div>
            </div>

            <!-- History Table -->
            <div class="bg-white border border-slate-200 shadow-sm overflow-hidden">
                <div v-if="loading && activeTab === 'history'" class="p-20 flex flex-col items-center justify-center gap-4 text-center">
                    <Loader2 class="h-10 w-10 animate-spin text-teal-600" />
                    <p class="text-xs font-black text-slate-400 uppercase tracking-widest">Memuat Riwayat Resep...</p>
                </div>
                <div v-else-if="historyData.length === 0" class="p-20 text-center">
                    <FileText class="h-16 w-16 text-slate-100 mx-auto mb-4" />
                    <p class="text-slate-400 font-bold uppercase text-sm tracking-widest">Tidak ada riwayat resep ditemukan</p>
                </div>
                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-black uppercase tracking-widest text-slate-500">
                                <th class="px-6 py-4">Waktu & ID Resep</th>
                                <th class="px-6 py-4">Informasi Pasien</th>
                                <th class="px-6 py-4">Dokter Pemeriksa</th>
                                <th class="px-6 py-4">Item Obat</th>
                                <th class="px-6 py-4 text-center">Status</th>
                                <th class="px-6 py-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="res in historyData" :key="res.id" class="hover:bg-slate-50/50 transition-colors group">
                                <td class="px-6 py-4">
                                    <div class="flex flex-col">
                                        <span class="text-xs font-black text-slate-800">#RES-{{ res.id }}</span>
                                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mt-1">
                                            {{ formatDate(res.created_at) }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex flex-col">
                                        <span class="text-sm font-black text-slate-800 uppercase">{{ res.medical_record?.patient?.name }}</span>
                                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">RM: {{ res.medical_record?.patient?.medical_record_number }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <div class="h-8 w-8 bg-slate-100 flex items-center justify-center text-slate-400">
                                            <User class="h-4 w-4" />
                                        </div>
                                        <span class="text-xs font-bold text-slate-700">{{ res.medical_record?.doctor?.name }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-xs font-black text-slate-700 bg-slate-100 px-2 py-1">
                                        {{ res.items?.length || 0 }} Item Obat
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex justify-center">
                                        <span :class="`text-[9px] font-black uppercase tracking-widest border px-3 py-1 flex items-center gap-1.5 ${getStatusLabel(res.status).cls}`">
                                            <component :is="getStatusLabel(res.status).icon" class="h-3 w-3" />
                                            {{ getStatusLabel(res.status).text }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <button @click="openDetailModal(res)" class="text-[10px] font-black uppercase text-teal-600 hover:text-teal-800 underline tracking-widest">
                                        Lihat Detail
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- History Pagination -->
                <div class="p-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">
                        Total {{ historyPagination.total }} Transaksi
                    </p>
                    <div class="flex items-center gap-1">
                        <button @click="fetchHistory(historyPagination.current_page - 1)" :disabled="historyPagination.current_page === 1" class="p-2 border border-slate-200 bg-white disabled:opacity-50 hover:bg-slate-50">
                            <ChevronLeft class="h-4 w-4 text-slate-600" />
                        </button>
                        <span class="px-4 text-xs font-black text-slate-700">Hal {{ historyPagination.current_page }} / {{ historyPagination.last_page }}</span>
                        <button @click="fetchHistory(historyPagination.current_page + 1)" :disabled="historyPagination.current_page === historyPagination.last_page" class="p-2 border border-slate-200 bg-white disabled:opacity-50 hover:bg-slate-50">
                            <ChevronRight class="h-4 w-4 text-slate-600" />
                        </button>
                    </div>
                </div>
            </div>
        </TabsContent>

        <TabsContent value="activity" class="mt-4 space-y-4">
            <!-- Activity Filters -->
            <div class="bg-white p-4 border border-slate-200 shadow-sm flex gap-4 items-center">
                <div class="relative flex-1">
                    <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                    <input 
                        v-model="logFilters.search"
                        type="text" 
                        placeholder="Cari User atau Aktivitas..."
                        class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 text-sm font-bold focus:outline-none focus:border-slate-900 transition-colors"
                    />
                </div>
            </div>

            <!-- Activity List -->
            <div class="bg-white border border-slate-200 shadow-sm overflow-hidden">
                <div v-if="loading && activeTab === 'activity'" class="p-20 flex flex-col items-center justify-center gap-4 text-center">
                    <Loader2 class="h-10 w-10 animate-spin text-slate-900" />
                    <p class="text-xs font-black text-slate-400 uppercase tracking-widest">Memuat Log Aktivitas...</p>
                </div>
                <div v-else-if="activityData.length === 0" class="p-20 text-center">
                    <Activity class="h-16 w-16 text-slate-100 mx-auto mb-4" />
                    <p class="text-slate-400 font-bold uppercase text-sm tracking-widest">Tidak ada aktivitas tercatat</p>
                </div>
                <div v-else class="divide-y divide-slate-100">
                    <div v-for="log in activityData" :key="log.id" class="p-4 flex items-start gap-4 hover:bg-slate-50 transition-colors">
                        <div class="h-10 w-10 bg-slate-900 flex items-center justify-center shrink-0">
                            <Activity class="h-5 w-5 text-white" />
                        </div>
                        <div class="flex-1">
                            <div class="flex justify-between">
                                <span class="text-xs font-black text-slate-800 uppercase tracking-tight">{{ log.user?.name }}</span>
                                <span class="text-[10px] font-bold text-slate-400">{{ formatDate(log.created_at) }}</span>
                            </div>
                            <p class="text-sm font-medium text-slate-600 mt-1">{{ log.description }}</p>
                            <div class="flex items-center gap-3 mt-2">
                                <span class="text-[9px] font-black uppercase tracking-widest bg-slate-100 text-slate-500 px-2 py-0.5 border border-slate-200">
                                    {{ log.action }}
                                </span>
                                <span class="text-[9px] font-bold text-slate-400 flex items-center gap-1">
                                    <Building class="h-3 w-3" /> IP: {{ log.ip_address }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Activity Pagination -->
                <div class="p-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">
                        Total {{ activityPagination.total }} Aktivitas
                    </p>
                    <div class="flex items-center gap-1">
                        <button @click="fetchActivityLogs(activityPagination.current_page - 1)" :disabled="activityPagination.current_page === 1" class="p-2 border border-slate-200 bg-white disabled:opacity-50">
                            <ChevronLeft class="h-4 w-4 text-slate-600" />
                        </button>
                        <span class="px-4 text-xs font-black text-slate-700">{{ activityPagination.current_page }} / {{ activityPagination.last_page }}</span>
                        <button @click="fetchActivityLogs(activityPagination.current_page + 1)" :disabled="activityPagination.current_page === activityPagination.last_page" class="p-2 border border-slate-200 bg-white disabled:opacity-50">
                            <ChevronRight class="h-4 w-4 text-slate-600" />
                        </button>
                    </div>
                </div>
            </div>
        </TabsContent>
      </Tabs>

      <!-- ── Detail Modal ───────────────────────── -->
      <Dialog :open="showDetailModal" @update:open="showDetailModal = $event">
        <DialogContent class="sm:max-w-[700px] rounded-none p-0 overflow-hidden border-t-4 border-t-teal-600">
            <div v-if="selectedPrescription" class="flex flex-col">
                <div class="p-6 bg-slate-900 text-white flex items-start justify-between">
                    <div class="flex items-center gap-4">
                        <div class="h-14 w-14 bg-teal-500 flex items-center justify-center shrink-0">
                            <FileText class="h-8 w-8 text-white" />
                        </div>
                        <div>
                            <DialogTitle class="text-2xl font-black uppercase tracking-tight m-0">Detail Resep #RES-{{ selectedPrescription.id }}</DialogTitle>
                            <p class="text-xs font-bold text-teal-400 uppercase tracking-widest mt-1">Dibuat pada: {{ formatDate(selectedPrescription.created_at) }}</p>
                        </div>
                    </div>
                    <span :class="`text-[10px] font-black uppercase tracking-widest border px-4 py-1.5 ${getStatusLabel(selectedPrescription.status).cls}`">
                        {{ getStatusLabel(selectedPrescription.status).text }}
                    </span>
                </div>

                <div class="p-6 bg-slate-50 space-y-6">
                    <!-- Info Grid -->
                    <div class="grid grid-cols-2 gap-4">
                        <div class="bg-white p-4 border border-slate-200">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Informasi Pasien</p>
                            <h4 class="text-lg font-black text-slate-800 uppercase">{{ selectedPrescription.medical_record?.patient?.name }}</h4>
                            <p class="text-xs font-bold text-slate-500">No. Rekam Medis: {{ selectedPrescription.medical_record?.patient?.medical_record_number }}</p>
                        </div>
                        <div class="bg-white p-4 border border-slate-200">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Dokter Pemeriksa</p>
                            <h4 class="text-lg font-black text-slate-800 uppercase">{{ selectedPrescription.medical_record?.doctor?.name }}</h4>
                            <p class="text-xs font-bold text-slate-500">Spesialis: {{ selectedPrescription.medical_record?.doctor?.specialization || 'Dokter Umum' }}</p>
                        </div>
                    </div>

                    <!-- Items List -->
                    <div class="bg-white border border-slate-200">
                        <div class="p-4 border-b border-slate-100 flex justify-between items-center">
                            <p class="text-[10px] font-black text-slate-800 uppercase tracking-widest">Daftar Obat & Instruksi</p>
                            <span class="text-[10px] font-black bg-slate-900 text-white px-2 py-0.5">{{ selectedPrescription.items?.length || 0 }} Item</span>
                        </div>
                        <div class="divide-y divide-slate-50 max-h-[300px] overflow-y-auto">
                            <div v-for="item in selectedPrescription.items" :key="item.id" class="p-4 flex items-start gap-4 hover:bg-slate-50/50">
                                <div class="h-10 w-10 bg-slate-50 border border-slate-100 flex items-center justify-center shrink-0">
                                    <Pill class="h-5 w-5 text-slate-400" />
                                </div>
                                <div class="flex-1">
                                    <div class="flex justify-between">
                                        <span class="text-sm font-black text-slate-800 uppercase">{{ item.medicine?.name }}</span>
                                        <span class="text-xs font-black text-teal-600">{{ item.quantity }} {{ item.medicine?.unit }}</span>
                                    </div>
                                    <p class="text-[11px] font-bold text-slate-500 mt-1 italic uppercase tracking-tight">"{{ item.instructions }}"</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Notes -->
                    <div v-if="selectedPrescription.notes" class="bg-amber-50 border border-amber-100 p-4">
                        <p class="text-[10px] font-black text-amber-700 uppercase tracking-widest mb-1 flex items-center gap-2">
                            <Info class="h-3 w-3" /> Catatan Farmasi
                        </p>
                        <p class="text-xs font-medium text-amber-800 italic">"{{ selectedPrescription.notes }}"</p>
                    </div>
                </div>

                <DialogFooter class="p-4 bg-white border-t border-slate-100">
                    <Button @click="showDetailModal = false" class="bg-slate-800 hover:bg-slate-900 text-white rounded-none uppercase tracking-widest text-[10px] font-black w-full h-11">
                        Tutup Laporan
                    </Button>
                </DialogFooter>
            </div>
        </DialogContent>
      </Dialog>

    </div>
  </DashboardLayout>
</template>

<style scoped>
.tabs-trigger[data-state=active] {
    box-shadow: none !important;
}
</style>
