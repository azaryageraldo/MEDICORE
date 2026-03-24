<script setup>
import { ref, onMounted, watch, computed } from 'vue';
import DashboardLayout from '@/layouts/DashboardLayout.vue';
import Breadcrumb from '@/components/layout/Breadcrumb.vue';
import medicineService from '@/services/medicineService';
import { 
    Pill, Search, Filter, Plus, Edit, Trash2, Eye, 
    Loader2, ChevronLeft, ChevronRight, Package, 
    AlertTriangle, CheckCircle2, XCircle, Info, AlertCircle,
    BarChart3, Tag, Building, Calendar, History,
    RefreshCw, MoreVertical, X
} from 'lucide-vue-next';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogFooter } from "@/components/ui/dialog";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";

// ── State ────────────────────────────────────────────────────
const medicines = ref([]);
const loading = ref(true);
const pagination = ref({
    current_page: 1,
    last_page: 1,
    total: 0,
    per_page: 10
});

const filters = ref({
    search: '',
    category: '',
    stock_status: '',
    per_page: 10
});

// Modals
const showFormModal = ref(false);
const showDeleteModal = ref(false);
const showDetailModal = ref(false);
const isEdit = ref(false);
const submitLoading = ref(false);
const detailLoading = ref(false);

const selectedMedicine = ref(null);
const form = ref({
    id: null,
    name: '',
    category: '',
    unit: '',
    description: '',
    price: 0,
    stock: 0,
    minimum_stock: 10,
    batch_number: '',
    expired_date: '',
    supplier: ''
});

// Notification State
const notification = ref({ show: false, type: 'success', title: '', message: '' });
const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
};

// ── Fetch Data ───────────────────────────────────────────────
const fetchMedicines = async (page = 1) => {
    loading.value = true;
    try {
        const response = await medicineService.getMedicines({
            page,
            ...filters.value
        });
        medicines.value = response.data.data;
        pagination.value = {
            current_page: response.data.current_page,
            last_page: response.data.last_page,
            total: response.data.total,
            per_page: response.data.per_page
        };
    } catch (error) {
        console.error('Gagal memuat data obat:', error);
        showNotification('error', 'Gagal', 'Gagal memuat data obat dari server.');
    } finally {
        loading.value = false;
    }
};

const openCreateModal = () => {
    isEdit.value = false;
    form.value = {
        id: null,
        name: '',
        category: '',
        unit: '',
        description: '',
        price: 0,
        stock: 0,
        minimum_stock: 10,
        batch_number: '',
        expired_date: '',
        supplier: ''
    };
    showFormModal.value = true;
};

const openEditModal = (medicine) => {
    isEdit.value = true;
    form.value = { ...medicine };
    
    // Ensure category & unit are empty strings if null to match DB nullable and avoid select display issues
    if (form.value.category === null) form.value.category = '';
    if (form.value.unit === null) form.value.unit = '';
    
    // Format date for <input type="date">
    if (form.value.expired_date) {
        // Handle ISO string or standard date
        const dateObj = new Date(form.value.expired_date);
        if (!isNaN(dateObj)) {
            form.value.expired_date = dateObj.toISOString().split('T')[0];
        }
    }
    
    showFormModal.value = true;
};

const openDetailModal = async (id) => {
    detailLoading.value = true;
    showDetailModal.value = true;
    try {
        const response = await medicineService.getMedicine(id);
        selectedMedicine.value = response.data;
    } catch (error) {
        console.error('Gagal memuat detail obat:', error);
        showNotification('error', 'Gagal', 'Gagal memuat detail obat.');
        showDetailModal.value = false;
    } finally {
        detailLoading.value = false;
    }
};

const openDeleteModal = (medicine) => {
    selectedMedicine.value = medicine;
    showDeleteModal.value = true;
};

const handleSubmit = async () => {
    submitLoading.value = true;
    
    // Ensure empty strings are converted to null for nullable fields to avoid validation errors (especially dates)
    const payload = { ...form.value };
    if (payload.expired_date === '') payload.expired_date = null;
    if (payload.description === '') payload.description = null;
    if (payload.batch_number === '') payload.batch_number = null;
    if (payload.supplier === '') payload.supplier = null;
    if (payload.category === '') payload.category = null;
    if (payload.unit === '') payload.unit = null;

    // Parse numbers to ensure strict integer/numeric types
    payload.price = parseFloat(payload.price) || 0;
    payload.stock = parseInt(payload.stock, 10) || 0;
    payload.minimum_stock = parseInt(payload.minimum_stock, 10) || 0;

    try {
        if (isEdit.value) {
            await medicineService.updateMedicine(payload.id, payload);
            showNotification('success', 'Berhasil', 'Data obat berhasil diperbarui.');
        } else {
            await medicineService.storeMedicine(payload);
            showNotification('success', 'Berhasil', 'Data obat baru berhasil ditambahkan.');
        }
        showFormModal.value = false;
        fetchMedicines(pagination.value.current_page);
    } catch (error) {
        console.error('Gagal menyimpan data obat:', error.response?.data);
        
        let errMsg = error.response?.data?.message || 'Terjadi kesalahan saat menyimpan data.';
        // If validation error, extract the first error message
        if (error.response?.status === 422 && error.response?.data?.errors) {
            const firstErrorKey = Object.keys(error.response.data.errors)[0];
            errMsg = error.response.data.errors[firstErrorKey][0];
        }
        
        showNotification('error', 'Gagal Validasi', errMsg);
    } finally {
        submitLoading.value = false;
    }
};

const handleDelete = async () => {
    submitLoading.value = true;
    try {
        await medicineService.deleteMedicine(selectedMedicine.value.id);
        showNotification('success', 'Berhasil', 'Data obat berhasil dihapus.');
        showDeleteModal.value = false;
        fetchMedicines(pagination.value.current_page);
    } catch (error) {
        console.error('Gagal menghapus data obat:', error);
        showNotification('error', 'Gagal', 'Gagal menghapus data obat dari server.');
    } finally {
        submitLoading.value = false;
    }
};

// ── Watchers ─────────────────────────────────────────────────
watch(() => [filters.value.category, filters.value.stock_status], () => {
    fetchMedicines(1);
});

let searchTimeout;
watch(() => filters.value.search, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        fetchMedicines(1);
    }, 500);
});

onMounted(() => {
    fetchMedicines();
});

// ── Helpers ───────────────────────────────────────────────────
const formatPrice = (price) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format(price);
};

const getStockStatus = (stock, min) => {
    if (stock <= 0) return { text: 'Habis', cls: 'bg-rose-50 text-rose-700 border-rose-200', icon: XCircle };
    if (stock <= min) return { text: 'Menipis', cls: 'bg-amber-50 text-amber-700 border-amber-200', icon: AlertTriangle };
    return { text: 'Tersedia', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200', icon: CheckCircle2 };
};

const categories = [
    'Obat Bebas', 'Obat Bebas Terbatas', 'Obat Keras', 
    'Psikotropika', 'Narkotika', 'Alat Kesehatan', 'Lainnya'
];

const units = [
    'Tablet', 'Kapsul', 'Sirup (Botol)', 'Salep (Tube)', 
    'Injeksi (Vial)', 'Injeksi (Ampul)', 'Infus (Plabottle)',
    'Pcs', 'Box', 'Strip'
];
</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 min-h-screen">
      
      <!-- ── Breadcrumb ─────────────────────────── -->
      <Breadcrumb :items="[{ label: 'Panel Farmasi' }, { label: 'Master Data Obat' }]" />

      <!-- ── Header ────────────────────────────── -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Master Data Obat</h1>
          <p class="text-slate-500 font-medium mt-1">Kelola inventaris obat, stok, kategori, dan informasi supplier.</p>
        </div>
        <Button @click="openCreateModal" class="bg-teal-600 hover:bg-teal-700 text-white shadow-lg shadow-teal-500/20 rounded-none font-black uppercase tracking-widest text-xs h-11 px-6">
          <Plus class="h-4 w-4 mr-2" /> Tambah Obat Baru
        </Button>
      </div>

      <!-- ── Filters & Stats Overview ───────────── -->
      <div class="grid grid-cols-1 lg:grid-cols-4 gap-4">
        <div class="lg:col-span-3 bg-white p-4 border border-slate-200 shadow-sm flex flex-col md:flex-row gap-4 items-center">
            <div class="relative flex-1 w-full">
                <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                <input 
                    v-model="filters.search"
                    type="text" 
                    placeholder="Cari Nama Obat, Batch, atau Supplier..."
                    class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 text-sm font-bold focus:outline-none focus:border-teal-500 transition-colors"
                />
            </div>
            
            <div class="flex items-center gap-2 w-full md:w-auto">
                <select 
                    v-model="filters.category"
                    class="w-full md:w-40 px-3 py-2 bg-slate-50 border border-slate-200 text-sm font-bold focus:outline-none focus:border-teal-500 transition-colors"
                >
                    <option value="">Semua Kategori</option>
                    <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
                </select>
                <select 
                    v-model="filters.stock_status"
                    class="w-full md:w-40 px-3 py-2 bg-slate-50 border border-slate-200 text-sm font-bold focus:outline-none focus:border-teal-500 transition-colors"
                >
                    <option value="">Semua Stok</option>
                    <option value="low">Stok Menipis</option>
                    <option value="out">Stok Habis</option>
                </select>
            </div>
        </div>
        
        <div class="bg-slate-900 p-4 border border-slate-800 flex items-center justify-between text-white shadow-sm">
            <div>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest leading-none">Total Item</p>
                <p class="text-2xl font-black mt-1">{{ pagination.total }}</p>
            </div>
            <div class="h-10 w-10 bg-teal-500/10 border border-teal-500/20 flex items-center justify-center">
                <Package class="h-5 w-5 text-teal-400" />
            </div>
        </div>
      </div>

      <!-- ── Medicine Table ─────────────────────── -->
      <div class="bg-white border border-slate-200 shadow-sm overflow-hidden">
        <div v-if="loading" class="p-20 flex flex-col items-center justify-center gap-4 text-center">
          <Loader2 class="h-10 w-10 animate-spin text-teal-600 mx-auto" />
          <p class="text-xs font-black text-slate-400 uppercase tracking-widest">Memuat Master Data Obat...</p>
        </div>

        <div v-else-if="medicines.length === 0" class="p-20 text-center">
          <Pill class="h-16 w-16 text-slate-100 mx-auto mb-4" />
          <p class="text-slate-400 font-bold uppercase text-sm tracking-widest">Tidak ada data obat ditemukan</p>
        </div>

        <div v-else class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-black uppercase tracking-widest text-slate-500">
                <th class="px-6 py-4">Nama Obat / Kategori</th>
                <th class="px-6 py-4">Harga Satuan</th>
                <th class="px-6 py-4">Stok / Unit</th>
                <th class="px-6 py-4">No. Batch / Expired</th>
                <th class="px-6 py-4 text-center">Status Stok</th>
                <th class="px-6 py-4 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="med in medicines" :key="med.id" class="hover:bg-slate-50/50 transition-colors group">
                <td class="px-6 py-4">
                  <div class="flex flex-col">
                    <span class="text-sm font-black text-slate-800 group-hover:text-teal-700 transition-colors uppercase">
                      {{ med.name }}
                    </span>
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mt-0.5">
                      {{ med.category || 'Tanpa Kategori' }}
                    </span>
                  </div>
                </td>
                <td class="px-6 py-4">
                  <span class="text-xs font-black text-slate-700">
                    {{ formatPrice(med.price) }}
                  </span>
                </td>
                <td class="px-6 py-4">
                  <div class="flex items-center gap-2">
                    <span class="text-sm font-black text-slate-800">{{ med.stock }}</span>
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">{{ med.unit }}</span>
                  </div>
                </td>
                <td class="px-6 py-4 text-xs font-bold text-slate-500">
                  <div class="flex flex-col">
                    <span>Batch: {{ med.batch_number || '-' }}</span>
                    <span :class="{'text-rose-600': new Date(med.expired_date) < new Date()}">
                        Exp: {{ med.expired_date ? new Date(med.expired_date).toLocaleDateString('id-ID') : '-' }}
                    </span>
                  </div>
                </td>
                <td class="px-6 py-4">
                  <div class="flex justify-center">
                    <span :class="`text-[9px] font-black uppercase tracking-widest border px-3 py-1 flex items-center gap-1.5 ${getStockStatus(med.stock, med.minimum_stock).cls}`">
                      <component :is="getStockStatus(med.stock, med.minimum_stock).icon" class="h-3 w-3" />
                      {{ getStockStatus(med.stock, med.minimum_stock).text }}
                    </span>
                  </div>
                </td>
                <td class="px-6 py-4 text-right">
                  <div class="flex items-center justify-end gap-1">
                    <button @click="openDetailModal(med.id)" class="p-2 hover:bg-slate-100 text-slate-400 hover:text-slate-800 transition-colors">
                      <Eye class="h-4 w-4" />
                    </button>
                    <button @click="openEditModal(med)" class="p-2 hover:bg-slate-100 text-slate-400 hover:text-amber-600 transition-colors">
                      <Edit class="h-4 w-4" />
                    </button>
                    <button @click="openDeleteModal(med)" class="p-2 hover:bg-slate-100 text-slate-400 hover:text-rose-600 transition-colors">
                      <Trash2 class="h-4 w-4" />
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div class="p-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
          <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">
            Menampilkan {{ medicines.length }} dari {{ pagination.total }} Item
          </p>
          <div class="flex items-center gap-1">
            <button 
              @click="fetchMedicines(pagination.current_page - 1)"
              :disabled="pagination.current_page === 1"
              class="p-2 border border-slate-200 bg-white disabled:opacity-50 hover:bg-slate-50 transition-colors"
            >
              <ChevronLeft class="h-4 w-4 text-slate-600" />
            </button>
            <span class="px-4 text-xs font-black text-slate-700">
                Halaman {{ pagination.current_page }} / {{ pagination.last_page }}
            </span>
            <button 
              @click="fetchMedicines(pagination.current_page + 1)"
              :disabled="pagination.current_page === pagination.last_page"
              class="p-2 border border-slate-200 bg-white disabled:opacity-50 hover:bg-slate-50 transition-colors"
            >
              <ChevronRight class="h-4 w-4 text-slate-600" />
            </button>
          </div>
        </div>
      </div>

      <!-- ── Form Modal (Create/Edit) ────────────── -->
      <Dialog :open="showFormModal" @update:open="showFormModal = $event">
        <DialogContent class="sm:max-w-[850px] max-h-[90vh] overflow-y-auto rounded-none p-0 border-t-4" :class="isEdit ? 'border-t-amber-500' : 'border-t-teal-500'">
            <DialogHeader class="p-6 border-b border-slate-100 bg-white sticky top-0 z-20 shadow-sm">
                <div class="flex items-center gap-4">
                    <div class="h-12 w-12 flex items-center justify-center" :class="isEdit ? 'bg-amber-50 text-amber-600' : 'bg-teal-50 text-teal-600'">
                        <Package class="h-6 w-6" />
                    </div>
                    <div>
                        <DialogTitle class="text-2xl font-black uppercase tracking-tight text-slate-800">
                            {{ isEdit ? 'Perbarui Data Obat' : 'Tambah Obat Baru' }}
                        </DialogTitle>
                        <DialogDescription class="text-slate-500 font-medium mt-1">
                            Lengkapi informasi detail obat dan parameter inventaris di bawah ini.
                        </DialogDescription>
                    </div>
                </div>
            </DialogHeader>

            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <!-- Basic Information -->
                    <div class="space-y-4">
                        <h3 class="text-[10px] font-black text-slate-400 uppercase tracking-widest border-b border-slate-100 pb-2">Informasi Dasar</h3>
                        <div class="space-y-2">
                            <Label class="text-[10px] font-black uppercase text-slate-500">Nama Obat <span class="text-rose-500">*</span></Label>
                            <Input v-model="form.name" placeholder="Mis: Paracetamol 500mg" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <Label class="text-[10px] font-black uppercase text-slate-500">Kategori</Label>
                                <select v-model="form.category" class="w-full px-3 py-2 bg-white border border-slate-300 text-sm focus:outline-none focus:border-teal-500 transition-colors">
                                    <option value="">Pilih Kategori</option>
                                    <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
                                </select>
                            </div>
                            <div class="space-y-2">
                                <Label class="text-[10px] font-black uppercase text-slate-500">Satuan / Unit <span class="text-rose-500">*</span></Label>
                                <select v-model="form.unit" class="w-full px-3 py-2 bg-white border border-slate-300 text-sm focus:outline-none focus:border-teal-500 transition-colors">
                                    <option value="">Pilih Unit</option>
                                    <option v-for="u in units" :key="u" :value="u">{{ u }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="space-y-2">
                            <Label class="text-[10px] font-black uppercase text-slate-500">Deskripsi / Indikasi</Label>
                            <Textarea v-model="form.description" placeholder="Keterangan obat..." class="rounded-none border-slate-300 focus-visible:ring-teal-500 min-h-[100px]" />
                        </div>
                    </div>

                    <!-- Inventory & Pricing -->
                    <div class="space-y-4">
                        <h3 class="text-[10px] font-black text-slate-400 uppercase tracking-widest border-b border-slate-100 pb-2">Inventaris & Harga</h3>
                        <div class="space-y-2">
                            <Label class="text-[10px] font-black uppercase text-slate-500">Harga Jual Satuan (IDR) <span class="text-rose-500">*</span></Label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-black text-slate-400">Rp</span>
                                <Input type="number" v-model="form.price" class="rounded-none border-slate-300 focus-visible:ring-teal-500 pl-10 font-black" />
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <Label class="text-[10px] font-black uppercase text-slate-500">Stok Saat Ini <span class="text-rose-500">*</span></Label>
                                <Input type="number" v-model="form.stock" class="rounded-none border-slate-300 focus-visible:ring-teal-500 font-black" />
                            </div>
                            <div class="space-y-2">
                                <Label class="text-[10px] font-black uppercase text-slate-500">Minimum Stok <span class="text-rose-500">*</span></Label>
                                <Input type="number" v-model="form.minimum_stock" class="rounded-none border-slate-300 focus-visible:ring-teal-500 font-black text-amber-600" />
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <Label class="text-[10px] font-black uppercase text-slate-500">Nomor Batch</Label>
                                <Input v-model="form.batch_number" placeholder="Batch-XXXX" class="rounded-none border-slate-300 focus-visible:ring-teal-500 uppercase font-bold" />
                            </div>
                            <div class="space-y-2">
                                <Label class="text-[10px] font-black uppercase text-slate-500">Tanggal Kadaluarsa</Label>
                                <Input type="date" v-model="form.expired_date" class="rounded-none border-slate-300 focus-visible:ring-teal-500 font-bold" />
                            </div>
                        </div>
                        <div class="space-y-2">
                            <Label class="text-[10px] font-black uppercase text-slate-500">Supplier / PBF</Label>
                            <div class="relative">
                                <Building class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                                <Input v-model="form.supplier" placeholder="Nama Supplier" class="rounded-none border-slate-300 focus-visible:ring-teal-500 pl-10" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
                <Button variant="outline" @click="showFormModal = false" :disabled="submitLoading" class="rounded-none uppercase tracking-widest text-[10px] font-black">Batal</Button>
                <Button @click="handleSubmit" :disabled="submitLoading" class="min-w-[150px] rounded-none uppercase tracking-widest text-[10px] font-black" :class="isEdit ? 'bg-amber-600 hover:bg-amber-700 text-white' : 'bg-teal-600 hover:bg-teal-700 text-white'">
                    <Loader2 v-if="submitLoading" class="h-4 w-4 animate-spin mr-2" />
                    {{ isEdit ? 'Simpan Perubahan' : 'Tambah Obat' }}
                </Button>
            </DialogFooter>
        </DialogContent>
      </Dialog>

      <!-- ── Detail Modal ───────────────────────── -->
      <Dialog :open="showDetailModal" @update:open="showDetailModal = $event">
        <DialogContent class="sm:max-w-[700px] rounded-none p-0 overflow-hidden border-t-4 border-t-slate-800">
            <div v-if="detailLoading" class="p-20 text-center">
                <Loader2 class="h-10 w-10 animate-spin text-teal-600 mx-auto" />
            </div>
            <div v-else-if="selectedMedicine" class="flex flex-col">
                <div class="p-6 bg-slate-900 text-white flex items-start gap-4">
                    <div class="h-16 w-16 bg-teal-500 flex items-center justify-center shrink-0">
                        <Pill class="h-8 w-8 text-white" />
                    </div>
                    <div class="flex-1">
                        <div class="flex justify-between items-start">
                            <div>
                                <DialogTitle class="text-2xl font-black uppercase tracking-tight m-0">{{ selectedMedicine.name }}</DialogTitle>
                                <DialogDescription class="text-xs font-bold text-teal-400 uppercase tracking-widest mt-1 m-0">
                                    ID: #{{ selectedMedicine.id }} | Kategori: {{ selectedMedicine.category || '-' }}
                                </DialogDescription>
                            </div>
                            <span :class="`text-[10px] font-black uppercase tracking-widest border px-3 py-1 ${getStockStatus(selectedMedicine.stock, selectedMedicine.minimum_stock).cls}`">
                                {{ getStockStatus(selectedMedicine.stock, selectedMedicine.minimum_stock).text }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="p-6 bg-slate-50 grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-4">
                        <div class="bg-white p-4 border border-slate-200 shadow-sm">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3">Informasi Stok</p>
                            <div class="space-y-3">
                                <div class="flex justify-between items-end">
                                    <span class="text-xs font-bold text-slate-500">Stok Tersedia</span>
                                    <span class="text-xl font-black text-slate-800">{{ selectedMedicine.stock }} <span class="text-[10px] text-slate-400">{{ selectedMedicine.unit }}</span></span>
                                </div>
                                <div class="flex justify-between items-end">
                                    <span class="text-xs font-bold text-slate-500">Minimum Stok</span>
                                    <span class="text-sm font-black text-amber-600">{{ selectedMedicine.minimum_stock }}</span>
                                </div>
                                <div class="h-2 bg-slate-100 mt-2 overflow-hidden">
                                    <div class="h-full bg-teal-500" :style="`width: ${Math.min((selectedMedicine.stock / (selectedMedicine.minimum_stock * 3)) * 100, 100)}%`"></div>
                                </div>
                            </div>
                        </div>

                        <div class="bg-white p-4 border border-slate-200 shadow-sm">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3 text-emerald-600">Informasi Keuangan</p>
                            <div class="flex justify-between items-center">
                                <span class="text-xs font-bold text-slate-500">Harga Jual / Unit</span>
                                <span class="text-lg font-black text-slate-800">{{ formatPrice(selectedMedicine.price) }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div class="bg-white p-4 border border-slate-200 shadow-sm">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3">Detail Batch & Kadaluarsa</p>
                            <div class="space-y-3">
                                <div class="flex justify-between">
                                    <span class="text-xs font-bold text-slate-500">No. Batch</span>
                                    <span class="text-xs font-black text-slate-800 uppercase">{{ selectedMedicine.batch_number || '-' }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-xs font-bold text-slate-500">Kadaluarsa</span>
                                    <span class="text-xs font-black text-slate-800" :class="{'text-rose-600': new Date(selectedMedicine.expired_date) < new Date()}">
                                        {{ selectedMedicine.expired_date ? new Date(selectedMedicine.expired_date).toLocaleDateString('id-ID', {day: '2-digit', month: 'long', year: 'numeric'}) : '-' }}
                                    </span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-xs font-bold text-slate-500">Supplier</span>
                                    <span class="text-xs font-black text-slate-800">{{ selectedMedicine.supplier || '-' }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="bg-white p-4 border border-slate-200 shadow-sm h-full">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3">Deskripsi Produk</p>
                            <p class="text-[11px] font-medium text-slate-600 leading-relaxed italic">
                                "{{ selectedMedicine.description || 'Tidak ada deskripsi tersedia.' }}"
                            </p>
                        </div>
                    </div>
                </div>

                <DialogFooter class="p-4 bg-white border-t border-slate-100 flex justify-between items-center">
                    <p class="text-[10px] font-bold text-slate-400">Terakhir diperbarui: {{ new Date(selectedMedicine.updated_at).toLocaleString('id-ID') }}</p>
                    <Button @click="showDetailModal = false" class="bg-slate-800 hover:bg-slate-900 text-white rounded-none uppercase tracking-widest text-[10px] font-black">Tutup</Button>
                </DialogFooter>
            </div>
        </DialogContent>
      </Dialog>

      <!-- ── Delete Modal ───────────────────────── -->
      <Dialog :open="showDeleteModal" @update:open="showDeleteModal = $event">
        <DialogContent class="sm:max-w-[425px] rounded-none p-0 overflow-hidden border-t-4 border-t-rose-500">
            <div class="p-6 text-center space-y-4">
                <div class="w-16 h-16 bg-rose-50 rounded-full flex items-center justify-center mx-auto border border-rose-100">
                    <Trash2 class="h-8 w-8 text-rose-500" />
                </div>
                <DialogTitle class="text-2xl font-black uppercase tracking-tight text-slate-800">Hapus Data Obat?</DialogTitle>
                <DialogDescription class="text-slate-500 font-medium leading-relaxed">
                    Anda akan menghapus data <strong class="text-slate-900">{{ selectedMedicine?.name }}</strong>. Tindakan ini bersifat permanen dan akan menghapus riwayat inventaris item ini.
                </DialogDescription>
            </div>
            <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200 grid grid-cols-2 gap-2">
                <Button variant="outline" @click="showDeleteModal = false" :disabled="submitLoading" class="rounded-none uppercase tracking-widest text-xs font-bold w-full">Batal</Button>
                <Button @click="handleDelete" :disabled="submitLoading" class="bg-rose-600 hover:bg-rose-700 text-white rounded-none uppercase tracking-widest text-xs font-bold w-full shadow-lg shadow-rose-500/20">
                    <Loader2 v-if="submitLoading" class="h-4 w-4 animate-spin mr-2" />
                    <span v-else>Ya, Hapus Data</span>
                </Button>
            </DialogFooter>
        </DialogContent>
      </Dialog>

      <!-- ── Notification Modal ─────────────────── -->
      <Dialog :open="notification.show" @update:open="notification.show = $event">
        <DialogContent class="sm:max-w-[400px] rounded-none p-0 overflow-hidden border-t-4" :class="notification.type === 'success' ? 'border-t-teal-500' : 'border-t-rose-500'">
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
.custom-scrollbar::-webkit-scrollbar {
  width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 10px;
}
</style>
