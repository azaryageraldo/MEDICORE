<script setup>
import { ref, onMounted, watch, h } from 'vue';
import DashboardLayout from '@/layouts/DashboardLayout.vue';
import Breadcrumb from '@/components/layout/Breadcrumb.vue';
import prescriptionService from '@/services/prescriptionService';
import { 
    FileText, Pill, Search, Filter, Eye, CheckCircle2, XCircle, 
    Clock, Loader2, ChevronLeft, ChevronRight, User, Hash,
    Calendar, ClipboardList, Info, AlertCircle, Printer
} from 'lucide-vue-next';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogFooter } from "@/components/ui/dialog";
import { Button } from "@/components/ui/button";

// ── State ────────────────────────────────────────────────────
const prescriptions = ref([]);
const loading = ref(true);
const pagination = ref({
    current_page: 1,
    last_page: 1,
    total: 0,
    per_page: 10
});

const filters = ref({
    search: '',
    status: '',
    per_page: 10
});

const selectedPrescription = ref(null);
const detailLoading = ref(false);
const showDetailModal = ref(false);
const updateLoading = ref(false);

// Confirmation Modal State
const showConfirmModal = ref(false);
const confirmData = ref({ id: null, status: '', title: '', message: '' });

// Notification State
const notification = ref({ show: false, type: 'success', title: '', message: '' });
const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
};

// ── Fetch Data ───────────────────────────────────────────────
const fetchPrescriptions = async (page = 1) => {
    loading.value = true;
    try {
        const response = await prescriptionService.getPrescriptions({
            page,
            ...filters.value
        });
        prescriptions.value = response.data.data;
        pagination.value = {
            current_page: response.data.current_page,
            last_page: response.data.last_page,
            total: response.data.total,
            per_page: response.data.per_page
        };
    } catch (error) {
        console.error('Gagal memuat resep:', error);
        showNotification('error', 'Gagal', 'Gagal memuat data resep dari server.');
    } finally {
        loading.value = false;
    }
};

const viewDetail = async (id) => {
    detailLoading.value = true;
    showDetailModal.value = true; 
    try {
        const response = await prescriptionService.getPrescription(id);
        selectedPrescription.value = response.data;
    } catch (error) {
        console.error('Gagal memuat detail resep:', error);
        const errMsg = error.response?.data?.error || 'Gagal memuat detail resep.';
        showNotification('error', 'Gagal', errMsg);
        showDetailModal.value = false;
    } finally {
        detailLoading.value = false;
    }
};

const confirmUpdateStatus = (id, status) => {
    confirmData.value = {
        id,
        status,
        title: status === 'dispensed' ? 'Selesaikan Resep?' : 'Batalkan Resep?',
        message: status === 'dispensed' 
            ? 'Apakah Anda yakin ingin menyelesaikan resep ini? Stok obat akan berkurang secara otomatis dari inventaris RS.' 
            : 'Apakah Anda yakin ingin membatalkan resep ini? Tindakan ini tidak dapat dibatalkan.'
    };
    showConfirmModal.value = true;
};

const executeUpdateStatus = async () => {
    const { id, status } = confirmData.value;
    updateLoading.value = true;
    try {
        await prescriptionService.updateStatus(id, { status });
        showNotification('success', 'Berhasil', `Status resep berhasil diperbarui menjadi ${status === 'dispensed' ? 'Selesai' : 'Batal'}.`);
        showDetailModal.value = false;
        showConfirmModal.value = false;
        fetchPrescriptions(pagination.value.current_page);
    } catch (error) {
        console.error('Gagal update status:', error);
        showNotification('error', 'Gagal', error.response?.data?.message || 'Gagal memperbarui status resep.');
    } finally {
        updateLoading.value = false;
    }
};

const printLabels = () => {
    window.print();
};

// ── Watchers ─────────────────────────────────────────────────
watch(() => filters.value.status, () => {
    fetchPrescriptions(1);
});

let searchTimeout;
watch(() => filters.value.search, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        fetchPrescriptions(1);
    }, 500);
});

onMounted(() => {
    fetchPrescriptions();
});

// ── Helpers ───────────────────────────────────────────────────
const statusLabel = (status) => ({
    pending:    { text: 'Menunggu', cls: 'bg-amber-50 text-amber-700 border-amber-200' },
    processing: { text: 'Diproses',  cls: 'bg-blue-50 text-blue-700 border-blue-200'   },
    dispensed:  { text: 'Selesai',  cls: 'bg-teal-50 text-teal-700 border-teal-200'   },
    cancelled:  { text: 'Batal',    cls: 'bg-red-50 text-red-700 border-red-200'       },
})[status] || { text: status, cls: 'bg-slate-100 text-slate-600 border-slate-200' };

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', {
        day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit'
    });
};

const getAge = (birthDate) => {
    if (!birthDate) return '-';
    const today = new Date();
    const birth = new Date(birthDate);
    let age = today.getFullYear() - birth.getFullYear();
    const m = today.getMonth() - birth.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) age--;
    return age + ' Thn';
};
</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 min-h-screen">
      
      <!-- ── Breadcrumb ─────────────────────────── -->
      <Breadcrumb :items="[{ label: 'Panel Farmasi' }, { label: 'Manajemen Resep' }]" />

      <!-- ── Header ────────────────────────────── -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Manajemen Resep</h1>
          <p class="text-slate-500 font-medium mt-1">Kelola dan proses resep elektronik (E-Prescription) dari dokter.</p>
        </div>
        <div class="flex items-center gap-2">
           <div class="h-10 w-10 bg-white border border-slate-200 flex items-center justify-center shadow-sm">
             <FileText class="h-5 w-5 text-teal-600" />
           </div>
           <div class="text-right">
             <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Total Resep</p>
             <p class="text-lg font-black text-slate-800 leading-none">{{ pagination.total }}</p>
           </div>
        </div>
      </div>

      <!-- ── Filters & Search ───────────────────── -->
      <div class="bg-white p-4 border border-slate-200 shadow-sm flex flex-col md:flex-row gap-4 items-center">
        <div class="relative flex-1 w-full">
          <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
          <input 
            v-model="filters.search"
            type="text" 
            placeholder="Cari Nama Pasien atau No. RM..."
            class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 text-sm font-bold focus:outline-none focus:border-teal-500 transition-colors"
          />
        </div>
        
        <div class="flex items-center gap-2 w-full md:w-auto">
          <Filter class="h-4 w-4 text-slate-400 shrink-0" />
          <select 
            v-model="filters.status"
            class="w-full md:w-48 px-3 py-2 bg-slate-50 border border-slate-200 text-sm font-bold focus:outline-none focus:border-teal-500 transition-colors"
          >
            <option value="">Semua Status</option>
            <option value="pending">Menunggu</option>
            <option value="processing">Diproses</option>
            <option value="dispensed">Selesai</option>
            <option value="cancelled">Batal</option>
          </select>
        </div>

        <button @click="fetchPrescriptions(1)" class="w-full md:w-auto px-6 py-2 bg-slate-800 text-white text-xs font-black uppercase tracking-widest hover:bg-teal-600 transition-colors">
          Refresh
        </button>
      </div>

      <!-- ── Prescription List ──────────────────── -->
      <div class="bg-white border border-slate-200 shadow-sm overflow-hidden">
        <div v-if="loading" class="p-20 flex flex-col items-center justify-center gap-4">
          <Loader2 class="h-10 w-10 animate-spin text-teal-600" />
          <p class="text-xs font-black text-slate-400 uppercase tracking-widest">Memuat Data...</p>
        </div>

        <div v-else-if="prescriptions.length === 0" class="p-20 text-center">
          <FileText class="h-16 w-16 text-slate-100 mx-auto mb-4" />
          <p class="text-slate-400 font-bold uppercase text-sm tracking-widest">Tidak ada resep ditemukan</p>
        </div>

        <div v-else class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-black uppercase tracking-widest text-slate-500">
                <th class="px-6 py-4">Pasien / No. RM</th>
                <th class="px-6 py-4">Dokter</th>
                <th class="px-6 py-4">Item Obat</th>
                <th class="px-6 py-4">Waktu Masuk</th>
                <th class="px-6 py-4 text-center">Status</th>
                <th class="px-6 py-4 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="rx in prescriptions" :key="rx.id" class="hover:bg-slate-50/50 transition-colors group">
                <td class="px-6 py-4">
                  <div class="flex flex-col">
                    <span class="text-sm font-black text-slate-800 group-hover:text-teal-700 transition-colors">
                      {{ rx.medical_record?.patient?.name || '-' }}
                    </span>
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mt-0.5">
                      RM: {{ rx.medical_record?.patient?.medical_record_number || '-' }}
                    </span>
                  </div>
                </td>
                <td class="px-6 py-4">
                  <div class="flex items-center gap-2">
                    <User class="h-3 w-3 text-slate-400" />
                    <span class="text-xs font-bold text-slate-600">{{ rx.medical_record?.doctor?.name || '-' }}</span>
                  </div>
                </td>
                <td class="px-6 py-4">
                   <div class="flex flex-wrap gap-1 max-w-xs">
                     <span v-for="(item, idx) in rx.items.slice(0, 2)" :key="item.id" 
                       class="text-[9px] font-black bg-white border border-slate-200 px-2 py-0.5 text-slate-600">
                       {{ item.medicine?.name }}
                     </span>
                     <span v-if="rx.items.length > 2" class="text-[9px] font-black bg-teal-50 border border-teal-100 px-2 py-0.5 text-teal-600">
                       +{{ rx.items.length - 2 }} lainnya
                     </span>
                   </div>
                </td>
                <td class="px-6 py-4">
                  <div class="flex items-center gap-2 text-xs font-bold text-slate-500">
                    <Clock class="h-3 w-3" />
                    {{ formatDate(rx.created_at) }}
                  </div>
                </td>
                <td class="px-6 py-4">
                  <div class="flex justify-center">
                    <span :class="`text-[10px] font-black uppercase tracking-widest border px-3 py-1 ${statusLabel(rx.status).cls}`">
                      {{ statusLabel(rx.status).text }}
                    </span>
                  </div>
                </td>
                <td class="px-6 py-4 text-right">
                  <button 
                    @click="viewDetail(rx.id)"
                    class="p-2 hover:bg-white hover:border-teal-200 border border-transparent transition-all group/btn"
                  >
                    <Eye class="h-4 w-4 text-slate-400 group-hover/btn:text-teal-600" />
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div class="p-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
          <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">
            Menampilkan {{ prescriptions.length }} dari {{ pagination.total }} Resep
          </p>
          <div class="flex items-center gap-1">
            <button 
              @click="fetchPrescriptions(pagination.current_page - 1)"
              :disabled="pagination.current_page === 1"
              class="p-2 border border-slate-200 bg-white disabled:opacity-50 hover:bg-slate-50 transition-colors"
            >
              <ChevronLeft class="h-4 w-4 text-slate-600" />
            </button>
            <div class="flex items-center">
              <span class="px-4 text-xs font-black text-slate-700">
                Halaman {{ pagination.current_page }} / {{ pagination.last_page }}
              </span>
            </div>
            <button 
              @click="fetchPrescriptions(pagination.current_page + 1)"
              :disabled="pagination.current_page === pagination.last_page"
              class="p-2 border border-slate-200 bg-white disabled:opacity-50 hover:bg-slate-50 transition-colors"
            >
              <ChevronRight class="h-4 w-4 text-slate-600" />
            </button>
          </div>
        </div>
      </div>

      <!-- ── Detail Modal ───────────────────────── -->
      <Dialog :open="showDetailModal" @update:open="showDetailModal = $event">
        <DialogContent class="sm:max-w-[900px] max-h-[90vh] overflow-y-auto rounded-none p-0 border-t-4 border-t-teal-500 flex flex-col bg-slate-50">
          <!-- Modal Header -->
          <div class="p-6 border-b border-slate-100 flex items-center justify-between bg-white sticky top-0 z-20 shadow-sm">
            <div class="flex items-center gap-4">
              <div class="h-12 w-12 bg-teal-500 flex items-center justify-center">
                <FileText class="h-6 w-6 text-white" />
              </div>
              <div>
                <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800">Detail Resep Elektronik</DialogTitle>
                <DialogDescription class="text-[10px] font-bold text-teal-600 uppercase tracking-widest mt-0.5">ID RESEP: #{{ selectedPrescription?.id || '-' }}</DialogDescription>
              </div>
            </div>
          </div>

          <!-- Modal Body -->
          <div class="p-6 flex-1 bg-slate-50">
            <div v-if="detailLoading" class="p-20 flex flex-col items-center justify-center gap-4 text-center">
              <Loader2 class="h-10 w-10 animate-spin text-teal-600 mx-auto" />
              <p class="text-xs font-black text-slate-400 uppercase tracking-widest">Memuat Detail Resep...</p>
            </div>

            <div v-else-if="selectedPrescription" class="space-y-6">
              <!-- Patient & Info Grid -->
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-white p-4 border border-slate-200 shadow-sm">
                  <h3 class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3 flex items-center gap-2">
                    <User class="h-3 w-3 text-teal-500" /> Informasi Pasien
                  </h3>
                  <div class="space-y-2">
                    <div class="flex justify-between">
                      <span class="text-[11px] font-bold text-slate-500 uppercase">Nama Lengkap</span>
                      <span class="text-xs font-black text-slate-800 uppercase">{{ selectedPrescription.medical_record?.patient?.name }}</span>
                    </div>
                    <div class="flex justify-between">
                      <span class="text-[11px] font-bold text-slate-500 uppercase">No. Rekam Medis</span>
                      <span class="text-xs font-black text-slate-800">{{ selectedPrescription.medical_record?.patient?.medical_record_number }}</span>
                    </div>
                    <div class="flex justify-between">
                      <span class="text-[11px] font-bold text-slate-500 uppercase">Gender / Umur</span>
                      <span class="text-xs font-black text-slate-800 uppercase">
                        {{ selectedPrescription.medical_record?.patient?.gender === 'male' ? 'Laki-laki' : 'Perempuan' }} / 
                        {{ getAge(selectedPrescription.medical_record?.patient?.dob) }}
                      </span>
                    </div>
                  </div>
                </div>

                <div class="bg-white p-4 border border-slate-200 shadow-sm">
                  <h3 class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3 flex items-center gap-2">
                    <ClipboardList class="h-3 w-3 text-teal-500" /> Informasi Medis
                  </h3>
                  <div class="space-y-2">
                    <div class="flex justify-between">
                      <span class="text-[11px] font-bold text-slate-500 uppercase">Dokter Perujuk</span>
                      <span class="text-xs font-black text-slate-800 uppercase">{{ selectedPrescription.medical_record?.doctor?.name }}</span>
                    </div>
                    <div class="flex justify-between">
                      <span class="text-[11px] font-bold text-slate-500 uppercase">Tanggal Resep</span>
                      <span class="text-xs font-black text-slate-800 uppercase">{{ formatDate(selectedPrescription.created_at) }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                      <span class="text-[11px] font-bold text-slate-500 uppercase">Status</span>
                      <span :class="`text-[9px] font-black uppercase tracking-widest border px-2 py-0.5 ${statusLabel(selectedPrescription.status).cls}`">
                        {{ statusLabel(selectedPrescription.status).text }}
                      </span>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Medicine Items -->
              <div class="bg-white border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-3 bg-slate-800 flex items-center gap-2">
                  <Pill class="h-4 w-4 text-teal-400" />
                  <h3 class="text-[10px] font-black text-white uppercase tracking-widest">Daftar Item Obat (R/)</h3>
                </div>
                <div class="overflow-x-auto">
                  <table class="w-full text-left">
                    <thead>
                      <tr class="bg-slate-50 border-b border-slate-200 text-[9px] font-black uppercase tracking-widest text-slate-500">
                        <th class="px-4 py-3">Nama Obat</th>
                        <th class="px-4 py-3">Jumlah</th>
                        <th class="px-4 py-3">Dosis / Aturan Pakai</th>
                        <th class="px-4 py-3 text-right">Stok Tersedia</th>
                      </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                      <tr v-for="item in selectedPrescription.items" :key="item.id" class="text-xs font-bold text-slate-700">
                        <td class="px-4 py-3">
                          <div class="flex flex-col">
                            <span class="font-black text-slate-800 uppercase">{{ item.medicine?.name }}</span>
                            <span class="text-[9px] text-slate-400 uppercase tracking-tighter">{{ item.medicine?.unit }}</span>
                          </div>
                        </td>
                        <td class="px-4 py-3 text-teal-700 font-black">{{ item.quantity }} {{ item.medicine?.unit }}</td>
                        <td class="px-4 py-3">
                          <span class="bg-slate-50 border border-slate-200 px-2 py-1 text-[10px] italic">
                            {{ item.dosage }}
                          </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                          <span :class="`px-2 py-1 text-[10px] font-black border ${item.medicine?.stock < item.quantity ? 'bg-rose-50 text-rose-600 border-rose-200' : 'bg-slate-50 text-slate-600 border-slate-200'}`">
                            {{ item.medicine?.stock }} {{ item.medicine?.unit }}
                          </span>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>

              <!-- Notes -->
              <div v-if="selectedPrescription.notes" class="bg-amber-50 border-l-4 border-amber-400 p-4 shadow-sm">
                 <div class="flex gap-2">
                   <Info class="h-4 w-4 text-amber-600 shrink-0" />
                   <div>
                     <p class="text-[10px] font-black text-amber-800 uppercase tracking-widest mb-1">Catatan Dokter / Apoteker:</p>
                     <p class="text-xs font-bold text-amber-700 leading-relaxed">{{ selectedPrescription.notes }}</p>
                   </div>
                 </div>
              </div>
            </div>
          </div>

          <!-- Modal Footer -->
          <DialogFooter class="p-6 bg-white border-t border-slate-100 flex flex-col md:flex-row gap-3 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)] sticky bottom-0">
            <Button 
              variant="outline"
              @click="showDetailModal = false"
              class="rounded-none text-[10px] font-black uppercase tracking-widest"
            >
              Tutup
            </Button>
            
            <div class="flex-1"></div>

            <div v-if="selectedPrescription?.status === 'pending' || selectedPrescription?.status === 'processing'" class="flex flex-col md:flex-row gap-2">
               <Button 
                variant="outline"
                @click="confirmUpdateStatus(selectedPrescription.id, 'cancelled')"
                :disabled="updateLoading"
                class="border-rose-200 text-rose-600 hover:bg-rose-50 rounded-none text-[10px] font-black uppercase tracking-widest"
              >
                <XCircle class="h-4 w-4 mr-2" /> Batalkan Resep
              </Button>
              
              <Button 
                @click="confirmUpdateStatus(selectedPrescription.id, 'dispensed')"
                :disabled="updateLoading"
                class="bg-teal-600 hover:bg-teal-700 text-white shadow-lg shadow-teal-500/20 rounded-none text-[10px] font-black uppercase tracking-widest"
              >
                <Loader2 v-if="updateLoading" class="h-4 w-4 animate-spin mr-2" />
                <CheckCircle2 v-else class="h-4 w-4 mr-2" /> Selesaikan & Berikan Obat
              </Button>
            </div>

            <Button 
              v-if="selectedPrescription?.status === 'dispensed'"
              @click="printLabels"
              class="bg-slate-800 hover:bg-slate-900 text-white rounded-none text-[10px] font-black uppercase tracking-widest"
            >
              <Printer class="h-4 w-4 mr-2" /> Cetak Label Obat
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      <!-- ── Print Label Template (Hidden from UI) ── -->
      <div id="print-label-container" class="print-only">
        <div v-if="selectedPrescription" class="print-wrapper">
          <div v-for="item in selectedPrescription.items" :key="item.id" class="modern-label">
            <!-- Left Accent Strip -->
            <div class="accent-strip"></div>
            
            <div class="label-content">
              <!-- Header -->
              <div class="label-header">
                <div class="hospital-info">
                  <h2 class="hospital-name">MEDICORE HOSPITAL</h2>
                  <p class="hospital-sub">INSTALASI FARMASI</p>
                </div>
                <div class="label-date">{{ formatDate(selectedPrescription.updated_at) }}</div>
              </div>

              <!-- Patient Info Box -->
              <div class="patient-box">
                <div class="patient-name">{{ selectedPrescription.medical_record?.patient?.name }}</div>
                <div class="patient-rm">RM: {{ selectedPrescription.medical_record?.patient?.medical_record_number }}</div>
              </div>

              <!-- Dosage & Medicine -->
              <div class="medicine-section">
                <div class="medicine-name">{{ item.medicine?.name }}</div>
                <div class="dosage-badge">
                  <span class="dosage-text">{{ item.dosage }}</span>
                </div>
              </div>

              <!-- Footer info -->
              <div class="label-footer">
                <div class="footer-note">Simpan di tempat kering (25-30°C)</div>
                <div class="footer-id">Rx-{{ selectedPrescription.id }}-{{ item.id }}</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- ── Confirmation Modal ─────────────────── -->
      <Dialog :open="showConfirmModal" @update:open="showConfirmModal = $event">
        <DialogContent class="sm:max-w-[425px] rounded-none p-0 overflow-hidden border-t-4" :class="confirmData.status === 'dispensed' ? 'border-t-teal-500' : 'border-t-rose-500'">
          <div class="p-6 text-center space-y-4">
              <div class="w-16 h-16 rounded-full flex items-center justify-center mx-auto border" :class="confirmData.status === 'dispensed' ? 'bg-teal-50 text-teal-500 border-teal-100' : 'bg-rose-50 text-rose-500 border-rose-100'">
                  <CheckCircle2 v-if="confirmData.status === 'dispensed'" class="h-8 w-8" />
                  <AlertCircle v-else class="h-8 w-8" />
              </div>
              <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800">{{ confirmData.title }}</DialogTitle>
              <DialogDescription class="text-slate-500 font-medium leading-relaxed">
                  {{ confirmData.message }}
              </DialogDescription>
          </div>
          <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200 grid grid-cols-2 gap-2">
              <Button variant="outline" @click="showConfirmModal = false" :disabled="updateLoading" class="rounded-none uppercase tracking-widest text-xs font-bold w-full">Batal</Button>
              <Button @click="executeUpdateStatus" :disabled="updateLoading" class="rounded-none uppercase tracking-widest text-xs font-bold w-full" :class="confirmData.status === 'dispensed' ? 'bg-teal-600 hover:bg-teal-700 text-white' : 'bg-rose-600 hover:bg-rose-700 text-white'">
                  <Loader2 v-if="updateLoading" class="h-4 w-4 animate-spin mr-2" />
                  <span v-else>Ya, Lanjutkan</span>
              </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      <!-- ── Notification Modal ─────────────────── -->
      <Dialog :open="notification.show" @update:open="notification.show = $event">
        <DialogContent class="sm:max-w-[400px] rounded-none p-0 overflow-hidden" :class="notification.type === 'success' ? 'border-t-4 border-t-teal-500' : 'border-t-4 border-t-rose-500'">
          <div class="p-6 text-center space-y-4">
              <div class="h-16 w-16 rounded-full flex items-center justify-center mx-auto border" :class="notification.type === 'success' ? 'bg-teal-50 text-teal-500 border-teal-100' : 'bg-rose-50 text-rose-500 border-rose-100'">
                  <CheckCircle2 v-if="notification.type === 'success'" class="h-8 w-8" />
                  <AlertCircle v-else class="h-8 w-8" />
              </div>
              <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800">{{ notification.title }}</DialogTitle>
              <DialogDescription class="text-slate-600 font-medium leading-relaxed">
                  {{ notification.message }}
              </DialogDescription>
          </div>
          <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
              <Button @click="notification.show = false" class="w-full rounded-none font-bold uppercase tracking-widest text-xs" :class="notification.type === 'success' ? 'bg-teal-600 hover:bg-teal-700 text-white' : 'bg-rose-600 hover:bg-rose-700 text-white'">
                  Tutup
              </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

    </div>
  </DashboardLayout>
</template>

<style scoped>
/* Standard scrollbar logic */
.custom-scrollbar::-webkit-scrollbar { width: 4px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }

/* Hidden container on screen */
.print-only {
  display: none;
}

@media print {
  /* Hide UI elements */
  body * {
    visibility: hidden;
    margin: 0;
    padding: 0;
  }

  /* Show only the print container */
  .print-only, .print-only * {
    visibility: visible;
    display: block !important;
  }

  /* Reset print area position */
  .print-only {
    position: fixed;
    left: 0;
    top: 0;
    width: 100%;
    z-index: 99999;
    background: #fff;
  }

  .print-wrapper {
    width: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 20px 0;
  }

  /* Modern Label Styles (Simulating PDF look) */
  .modern-label {
    width: 90mm; /* A bit larger for better detail */
    height: 55mm;
    background: #fff;
    border: 1px solid #1a1a1a;
    display: flex !important;
    position: relative;
    margin-bottom: 30px;
    page-break-after: always;
    box-shadow: none;
    font-family: "Inter", -apple-system, sans-serif;
  }

  .accent-strip {
    width: 8px;
    background: #0d9488; /* Teal accent */
    height: 100%;
  }

  .label-content {
    flex: 1;
    padding: 12px 15px;
    display: flex !important;
    flex-direction: column;
    justify-content: space-between;
  }

  .label-header {
    display: flex !important;
    justify-content: space-between;
    align-items: flex-start;
    border-bottom: 1px solid #e5e7eb;
    padding-bottom: 6px;
  }

  .hospital-name {
    font-size: 11px;
    font-weight: 900;
    color: #111827;
    letter-spacing: -0.01em;
  }

  .hospital-sub {
    font-size: 8px;
    font-weight: 700;
    color: #4b5563;
    letter-spacing: 0.05em;
  }

  .label-date {
    font-size: 8px;
    font-weight: 600;
    color: #6b7280;
  }

  .patient-box {
    margin: 8px 0;
    background: #f9fafb;
    padding: 6px 10px;
    border: 1px solid #f3f4f6;
  }

  .patient-name {
    font-size: 13px;
    font-weight: 900;
    color: #111827;
    text-transform: uppercase;
  }

  .patient-rm {
    font-size: 9px;
    font-weight: 700;
    color: #4b5563;
  }

  .medicine-section {
    text-align: center;
    padding: 4px 0;
  }

  .medicine-name {
    font-size: 14px;
    font-weight: 900;
    color: #111827;
    margin-bottom: 4px;
    text-transform: uppercase;
  }

  .dosage-badge {
    display: inline-block !important;
    background: #111827;
    color: #fff;
    padding: 4px 12px;
    border-radius: 2px;
  }

  .dosage-text {
    font-size: 12px;
    font-weight: 900;
    letter-spacing: 0.02em;
    text-transform: uppercase;
  }

  .label-footer {
    display: flex !important;
    justify-content: space-between;
    align-items: center;
    border-top: 1px solid #f3f4f6;
    padding-top: 6px;
    margin-top: auto;
  }

  .footer-note {
    font-size: 7px;
    font-weight: 600;
    color: #6b7280;
    font-style: italic;
  }

  .footer-id {
    font-size: 7px;
    font-weight: 700;
    color: #9ca3af;
  }
}
</style>
