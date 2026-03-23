<script setup>
import { ref, onMounted, h, watch } from 'vue';
import DashboardLayout from '@/layouts/DashboardLayout.vue';
import Breadcrumb from "@/components/layout/Breadcrumb.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogFooter } from "@/components/ui/dialog";
import { Pill, Loader2, Calendar, User, Search, FilePlus, Activity, CheckCircle2, AlertCircle, Plus, Trash2, Hash, X } from "lucide-vue-next";
import api from '@/services/api';

const activeTab = ref('history'); // 'history' or 'pending'
const records = ref({ data: [], current_page: 1, last_page: 1 });
const pendingEMRs = ref([]);

const loading = ref({
    history: false,
    pending: false,
    submit: false,
    medicines: false
});

const filters = ref({
    search: '',
});

// Notifications
const notification = ref({ show: false, type: 'success', title: '', message: '' });
const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
};

// Form State
const prescriptionModal = ref({
    show: false,
    emrId: null,
    patientName: '',
    medicalRecordNumber: '',
    diagnosis: ''
});

const form = ref({
    notes: '',
    items: []
});

const availableMedicines = ref([]);

const resetForm = () => {
    form.value = {
        notes: '',
        items: []
    };
    availableMedicines.value = [];
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    const options = { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' };
    return new Date(dateString).toLocaleDateString('id-ID', options);
};

// DataTable Columns for History
const historyColumns = [
    {
        accessorKey: 'created_at',
        header: 'Tanggal Resep',
        cell: ({ row }) => h('div', { class: 'text-sm font-bold text-slate-700' }, formatDate(row.original.created_at))
    },
    {
        accessorKey: 'patient',
        header: 'Data Pasien',
        cell: ({ row }) => h('div', {}, [
            h('p', { class: 'text-sm font-black text-slate-800 uppercase' }, row.original.medical_record?.patient?.name),
            h('p', { class: 'text-xs font-bold text-slate-500' }, `RM: ${row.original.medical_record?.patient?.medical_record_number}`)
        ])
    },
    {
        accessorKey: 'diagnosis',
        header: 'Diagnosis Medis',
        cell: ({ row }) => h('div', { class: 'text-xs font-bold text-slate-600 truncate max-w-[200px]' }, row.original.medical_record?.diagnosis || '-')
    },
    {
        accessorKey: 'status',
        header: 'Status Farmasi',
        cell: ({ row }) => {
            const status = row.original.status;
            const isDispensed = status === 'dispensed';
            return h('span', { 
                class: `inline-flex items-center gap-1.5 px-2 py-0.5 text-[10px] font-black uppercase tracking-widest border ${isDispensed ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200'}` 
            }, [
                h(isDispensed ? CheckCircle2 : AlertCircle, { class: 'h-3 w-3' }),
                isDispensed ? 'Ditebus' : 'Menunggu'
            ]);
        }
    }
];

// Fetch Data
const fetchHistory = async (page = 1) => {
    loading.value.history = true;
    try {
        const params = {
            page,
            search: filters.value.search,
            per_page: 10
        };
        const response = await api.get('/doctor/prescriptions', { params });
        records.value = response.data;
    } catch (error) {
        showNotification('error', 'Gagal', 'Gagal memuat riwayat resep obat.');
    } finally {
        loading.value.history = false;
    }
};

const fetchPendingEMRs = async () => {
    loading.value.pending = true;
    try {
        const response = await api.get('/doctor/prescriptions/pending');
        pendingEMRs.value = response.data;
    } catch (error) {
        showNotification('error', 'Gagal', 'Gagal memuat daftar rekam medis yang belum diresepkan.');
    } finally {
        loading.value.pending = false;
    }
};

let searchTimeout = null;
const debounceSearch = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        fetchHistory(1);
    }, 500);
};

// Medicines Search
let medicineSearchTimeout = null;

// Prescription Builder Actions
const openNewPrescription = (emr) => {
    resetForm();
    prescriptionModal.value = {
        show: true,
        emrId: emr.id,
        patientName: emr.patient?.name,
        medicalRecordNumber: emr.patient?.medical_record_number,
        diagnosis: emr.diagnosis
    };
    
    // Add default empty item to start
    addPrescriptionItem();
};

const addPrescriptionItem = () => {
    form.value.items.push({
        medicine_id: null,
        medicine_name: '',
        searchMedicineQuery: '',
        quantity: 1,
        dosage: '',
        showDropdown: false
    });
};

const removePrescriptionItem = (index) => {
    form.value.items.splice(index, 1);
};

const selectMedicine = (index, medicine) => {
    form.value.items[index].medicine_id = medicine.id;
    form.value.items[index].medicine_name = medicine.name;
    form.value.items[index].searchMedicineQuery = medicine.name;
    form.value.items[index].showDropdown = false;
};

// Medicines Search inside items
const handleMedicineSearchInput = (index) => {
    const query = form.value.items[index].searchMedicineQuery;
    form.value.items[index].showDropdown = true;
    
    if (!query) {
        availableMedicines.value = [];
        return;
    }
    
    if (medicineSearchTimeout) clearTimeout(medicineSearchTimeout);
    medicineSearchTimeout = setTimeout(async () => {
        loading.value.medicines = true;
        try {
            const response = await api.get('/doctor/prescriptions/medicines', { params: { q: query } });
            availableMedicines.value = response.data;
        } catch (error) {
            // handle error silently
        } finally {
            loading.value.medicines = false;
        }
    }, 300);
};

const submitPrescription = async () => {
    // Basic validation
    if (form.value.items.length === 0) {
        showNotification('error', 'Validasi', 'Minimal satu obat harus diresepkan.');
        return;
    }
    
    for (const item of form.value.items) {
        if (!item.medicine_id || !item.quantity || !item.dosage) {
            showNotification('error', 'Validasi', 'Mohon lengkapi semua field obat (Nama Obat, Jumlah, dan Dosis/Aturan Pakai).');
            return;
        }
    }

    loading.value.submit = true;
    
    const payload = {
        medical_record_id: prescriptionModal.value.emrId,
        notes: form.value.notes,
        items: form.value.items.map(i => ({
            medicine_id: i.medicine_id,
            quantity: parseInt(i.quantity),
            dosage: i.dosage
        }))
    };

    try {
        await api.post('/doctor/prescriptions', payload);
        showNotification('success', 'Berhasil', 'E-Prescription berhasil dikirim ke Farmasi.');
        prescriptionModal.value.show = false;
        fetchHistory(1);
        fetchPendingEMRs();
    } catch (error) {
        const msg = error.response?.data?.message || 'Gagal membuat resep obat.';
        showNotification('error', 'Gagal', msg);
    } finally {
        loading.value.submit = false;
    }
};

onMounted(() => {
    fetchHistory();
    fetchPendingEMRs();
});
</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 rounded-none min-h-screen">
      <!-- Breadcrumb -->
      <Breadcrumb :items="[
        { label: 'E-Prescription' }
      ]" />

      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">E-Prescription</h1>
          <p class="text-slate-500 font-medium mt-1">Buat resep obat digital dan teruskan otomatis ke Instalasi Farmasi.</p>
        </div>
      </div>

      <!-- Tab Buttons -->
      <div class="flex space-x-2 border-b border-slate-200">
        <button
          @click="activeTab = 'history'"
          :class="['px-6 py-3 text-sm font-bold uppercase tracking-widest border-b-2 transition-colors flex items-center gap-2', activeTab === 'history' ? 'border-teal-600 text-teal-700 bg-teal-50/50' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300']"
        >
          <Activity class="h-4 w-4" /> Riwayat Resep
        </button>
        <button
          @click="activeTab = 'pending'"
          :class="['px-6 py-3 text-sm font-bold uppercase tracking-widest border-b-2 transition-colors flex items-center gap-2', activeTab === 'pending' ? 'border-teal-600 text-teal-700 bg-teal-50/50' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300']"
        >
          <Pill class="h-4 w-4" /> Perlu Diresepkan
          <span v-if="pendingEMRs.length > 0" class="ml-1 inline-flex items-center justify-center px-2 py-0.5 text-[10px] font-black text-white bg-rose-500 rounded-full">
            {{ pendingEMRs.length }}
          </span>
        </button>
      </div>

      <!-- Content: History -->
      <div v-show="activeTab === 'history'" class="bg-white border border-slate-200 shadow-sm rounded-none mt-6">
        <div class="p-6 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="relative w-full md:w-96">
                <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                <Input 
                    v-model="filters.search" 
                    @keyup.enter="debounceSearch"
                    @input="debounceSearch"
                    placeholder="Cari pasien..." 
                    class="w-full bg-white rounded-none border-slate-300 h-10 pl-9"
                />
            </div>
            <Button @click="fetchHistory(1)" class="bg-teal-600 hover:bg-teal-700 text-white rounded-none font-bold shadow-sm uppercase tracking-widest text-xs h-10">
                <Search class="mr-2 h-4 w-4" /> Cari
            </Button>
        </div>

        <DataTable 
          :data="records.data || []"
          :columns="historyColumns"
          :loading="loading.history"
          :pagination="{
            currentPage: typeof records.current_page === 'number' ? records.current_page : 1,
            totalPages: typeof records.last_page === 'number' ? records.last_page : 1
          }"
          @page-change="fetchHistory"
        />
      </div>

      <!-- Content: Pending -->
      <div v-show="activeTab === 'pending'" class="mt-6">
        <div v-if="loading.pending" class="flex justify-center items-center py-20 bg-white border border-slate-200 shadow-sm">
            <Loader2 class="h-8 w-8 animate-spin text-teal-600" />
        </div>
        
        <div v-else-if="pendingEMRs.length === 0" class="bg-white border border-slate-200 p-16 text-center shadow-sm">
            <div class="h-16 w-16 bg-slate-50 border border-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <Pill class="h-8 w-8 text-slate-300" />
            </div>
            <h3 class="text-lg font-black text-slate-700 uppercase tracking-tight">Tidak Ada Pasien Menunggu Resep</h3>
            <p class="text-sm text-slate-500 font-medium mt-1">Semua EMR pasien telah diberikan resep obatnya.</p>
        </div>
        
        <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div v-for="emr in pendingEMRs" :key="emr.id" class="bg-white p-6 border-t-4 border-rose-400 shadow-sm hover:shadow-md transition-all">
                <div class="flex items-center justify-between mb-4">
                    <span class="px-2 py-1 bg-rose-50 text-rose-700 text-[10px] font-black uppercase tracking-widest border border-rose-200">
                        Belum Diresepkan
                    </span>
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">
                        EMR: {{ new Date(emr.created_at).toLocaleTimeString('id-ID', {hour: '2-digit', minute:'2-digit'}) }} WIB
                    </span>
                </div>
                
                <h4 class="text-xl font-black text-slate-800 uppercase tracking-tight line-clamp-1">{{ emr.patient?.name }}</h4>
                <div class="flex flex-col gap-1 mt-2">
                    <span class="text-xs font-bold text-slate-500"><Hash class="inline h-3 w-3 -mt-0.5" /> {{ emr.patient?.medical_record_number }}</span>
                    <span class="text-xs font-bold text-teal-700 bg-teal-50 px-2 py-1 w-fit border border-teal-100 mt-1 truncate max-w-full" :title="emr.diagnosis">
                        Dx: {{ emr.diagnosis }}
                    </span>
                </div>
                
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <Button @click="openNewPrescription(emr)" class="w-full bg-teal-600 hover:bg-teal-700 text-white rounded-none font-bold uppercase tracking-widest text-xs h-10">
                        <Pill class="mr-2 h-4 w-4" /> Buat Resep Obat
                    </Button>
                </div>
            </div>
        </div>
      </div>
    </div>

    <!-- Prescription Form Modal -->
    <Dialog :open="prescriptionModal.show" @update:open="prescriptionModal.show = $event">
      <DialogContent class="sm:max-w-[900px] max-h-[90vh] overflow-y-auto rounded-none p-0 border-t-4 border-t-teal-500 flex flex-col bg-slate-50">
        <DialogHeader class="p-6 border-b border-slate-100 bg-white sticky top-0 z-20 shadow-sm">
            <div>
                <DialogTitle class="text-2xl font-black uppercase tracking-tight text-slate-800">
                    E-Prescription Baru
                </DialogTitle>
                <DialogDescription class="text-slate-500 font-medium mt-1">
                    Pasien: <span class="font-bold text-slate-700">{{ prescriptionModal.patientName }}</span> | RM: {{ prescriptionModal.medicalRecordNumber }}
                </DialogDescription>
                <div class="mt-3 inline-block px-3 py-1.5 bg-rose-50 border border-rose-100">
                    <p class="text-xs font-black text-rose-700 uppercase tracking-widest">Diagnosis Utama: {{ prescriptionModal.diagnosis }}</p>
                </div>
            </div>
        </DialogHeader>

        <div class="p-6 flex-1">
            <form @submit.prevent="submitPrescription" id="rxForm" class="space-y-6">
                
                <!-- Items Builder -->
                <div class="bg-white p-6 border border-slate-200 shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                        <div class="flex items-center gap-2">
                            <Pill class="h-5 w-5 text-teal-600" />
                            <h3 class="text-lg font-black text-slate-800 uppercase tracking-widest">Daftar Obat (R/)</h3>
                        </div>
                        <Button type="button" variant="outline" @click="addPrescriptionItem" class="rounded-none text-xs font-bold uppercase tracking-widest border-teal-200 text-teal-700 hover:bg-teal-50 h-8">
                            <Plus class="h-4 w-4 mr-1" /> Tambah Obat
                        </Button>
                    </div>

                    <div v-if="form.items.length === 0" class="text-center py-8 border-2 border-dashed border-slate-200 bg-slate-50">
                        <p class="text-sm font-bold text-slate-400 uppercase tracking-widest">Belum ada obat yang ditambahkan</p>
                    </div>

                    <div v-else class="space-y-4">
                        <div v-for="(item, index) in form.items" :key="index" class="p-4 bg-slate-50 border border-slate-200 relative group">
                            
                            <button type="button" @click="removePrescriptionItem(index)" class="absolute -top-2 -right-2 h-6 w-6 bg-rose-500 text-white rounded-full flex items-center justify-center hover:bg-rose-600 shadow-sm z-10 transition-transform hover:scale-110">
                                <X class="h-3 w-3" />
                            </button>

                            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                                <!-- Medicine Search/Select -->
                                <div class="md:col-span-6 relative">
                                    <Label class="text-[10px] font-bold uppercase tracking-widest text-slate-500 mb-1 block">Nama Obat <span class="text-rose-500">*</span></Label>
                                    
                                    <div v-if="item.medicine_id" class="flex items-center justify-between p-2.5 bg-white border border-teal-500 shadow-inner">
                                        <span class="text-sm font-black text-slate-800">{{ item.medicine_name }}</span>
                                        <button type="button" @click="item.medicine_id = null; item.medicine_name = '';" class="text-xs font-bold text-teal-600 hover:underline">Ganti</button>
                                    </div>
                                    
                                    <div v-else class="relative">
                                        <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                                        <Input 
                                            v-model="item.searchMedicineQuery"
                                            @focus="item.showDropdown = true"
                                            @input="handleMedicineSearchInput(index)"
                                            placeholder="Ketik nama obat..." 
                                            class="w-full bg-white rounded-none border-slate-300 h-10 pl-9 focus-visible:ring-teal-500"
                                            autocomplete="off"
                                        />
                                        <!-- Autocomplete Dropdown -->
                                        <div v-if="item.showDropdown && (availableMedicines.length > 0 || loading.medicines)" class="absolute z-30 w-full mt-1 bg-white border border-slate-200 shadow-lg max-h-60 overflow-y-auto">
                                            <div v-if="loading.medicines" class="p-3 text-center">
                                                <Loader2 class="h-4 w-4 animate-spin text-teal-600 mx-auto" />
                                            </div>
                                            <div v-else>
                                                <div v-for="med in availableMedicines" :key="med.id" @click="selectMedicine(index, med)" class="p-3 border-b border-slate-50 hover:bg-teal-50 cursor-pointer flex justify-between items-center transition-colors">
                                                    <div>
                                                        <p class="text-sm font-bold text-slate-800">{{ med.name }}</p>
                                                        <p class="text-[10px] text-slate-500 font-bold uppercase tracking-widest mt-0.5">Sisa Stok: {{ med.stock }} {{ med.unit }}</p>
                                                    </div>
                                                    <span class="text-xs font-black text-teal-700 bg-teal-100 px-2 py-0.5 rounded-sm">{{ med.unit }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Quantity -->
                                <div class="md:col-span-2">
                                    <Label class="text-[10px] font-bold uppercase tracking-widest text-slate-500 mb-1 block">Jumlah <span class="text-rose-500">*</span></Label>
                                    <Input type="number" v-model="item.quantity" min="1" required class="bg-white rounded-none border-slate-300 focus-visible:ring-teal-500 text-center font-bold" />
                                </div>

                                <!-- Dosage / Signa -->
                                <div class="md:col-span-4">
                                    <Label class="text-[10px] font-bold uppercase tracking-widest text-slate-500 mb-1 block">Aturan Pakai (Signa) <span class="text-rose-500">*</span></Label>
                                    <Input v-model="item.dosage" placeholder="Mis: 3 x 1 Sesudah Makan" required class="bg-white rounded-none border-slate-300 focus-visible:ring-teal-500 font-medium" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notes Section -->
                <div class="bg-white p-6 border border-slate-200 shadow-sm">
                    <Label for="notes" class="text-xs font-bold uppercase tracking-widest text-slate-500 block mb-2">Catatan Tambahan untuk Apoteker (Opsional)</Label>
                    <Textarea id="notes" v-model="form.notes" placeholder="Catatan khusus, peringatan alergi, atau instruksi peracikan puyer..." class="rounded-none border-slate-300 resize-none h-24 focus-visible:ring-teal-500 bg-slate-50 focus:bg-white transition-colors" />
                </div>

            </form>
        </div>
        
        <DialogFooter class="p-4 bg-white border-t border-slate-200 grid grid-cols-2 gap-2 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)] z-20 relative">
            <Button type="button" variant="outline" @click="prescriptionModal.show = false" :disabled="loading.submit" class="rounded-none uppercase tracking-widest text-xs font-bold w-full">
                Batal
            </Button>
            <Button type="submit" form="rxForm" :disabled="loading.submit" class="w-full rounded-none font-bold uppercase tracking-widest text-xs bg-teal-600 hover:bg-teal-700 text-white">
                <Loader2 v-if="loading.submit" class="h-4 w-4 animate-spin mr-2" />
                <span v-else>Kirim Resep ke Farmasi</span>
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Global Notification -->
    <Dialog :open="notification.show" @update:open="notification.show = $event">
      <DialogContent class="sm:max-w-[400px] rounded-none p-0 overflow-hidden border-t-4" :class="notification.type === 'success' ? 'border-t-teal-500' : 'border-t-red-500'">
        <div class="p-6 text-center space-y-4">
            <div class="h-16 w-16 rounded-full flex items-center justify-center mx-auto border" :class="notification.type === 'success' ? 'bg-teal-50 text-teal-500 border-teal-100' : 'bg-red-50 text-red-500 border-red-100'">
                <CheckCircle2 v-if="notification.type === 'success'" class="h-8 w-8" />
                <AlertCircle v-else class="h-8 w-8" />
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
