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
import { Search, Loader2, Plus, X, Microscope, Activity, CheckCircle2, AlertCircle, FilePlus, TestTube2, User, Hash } from "lucide-vue-next";
import api from '@/services/api';

const activeTab = ref('history'); // 'history' or 'new_order'
const orders = ref({ data: [], current_page: 1, last_page: 1 });
const recentPatients = ref([]);

const loading = ref({
    history: false,
    patients: false,
    submit: false
});

const filters = ref({
    search: '',
    type: '' // 'lab' or 'radiology' or ''
});

// Notifications
const notification = ref({ show: false, type: 'success', title: '', message: '' });
const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
};

// Form State
const orderModal = ref({
    show: false,
    patient: null,
});

const form = ref({
    type: 'lab',
    priority: 'normal',
    clinical_diagnosis: '',
    notes: '',
    items: []
});

const searchPatientQuery = ref('');

const resetForm = () => {
    form.value = {
        type: 'lab',
        priority: 'normal',
        clinical_diagnosis: '',
        notes: '',
        items: []
    };
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    const options = { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' };
    return new Date(dateString).toLocaleDateString('id-ID', options);
};

// DataTable Columns
const columns = [
    {
        accessorKey: 'created_at',
        header: 'Tanggal Order',
        cell: ({ row }) => h('div', { class: 'text-sm font-bold text-slate-700' }, formatDate(row.original.created_at))
    },
    {
        accessorKey: 'patient',
        header: 'Data Pasien',
        cell: ({ row }) => h('div', {}, [
            h('p', { class: 'text-sm font-black text-slate-800 uppercase' }, row.original.patient?.name),
            h('p', { class: 'text-xs font-bold text-slate-500' }, `RM: ${row.original.patient?.medical_record_number}`)
        ])
    },
    {
        accessorKey: 'type',
        header: 'Jenis & Prioritas',
        cell: ({ row }) => h('div', { class: 'flex flex-col items-start gap-1' }, [
            h('span', { class: `px-2 py-0.5 text-[10px] font-black uppercase tracking-widest ${row.original.type === 'lab' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-fuchsia-50 text-fuchsia-700 border border-fuchsia-200'}` }, row.original.type === 'lab' ? 'Laboratorium' : 'Radiologi'),
            h('span', { class: `text-[10px] font-bold uppercase tracking-widest ${row.original.priority === 'cito' ? 'text-rose-600' : 'text-slate-500'}` }, row.original.priority)
        ])
    },
    {
        accessorKey: 'status',
        header: 'Status',
        cell: ({ row }) => {
            const status = row.original.status;
            let bgClass = 'bg-slate-50 text-slate-700 border-slate-200';
            let icon = AlertCircle;
            let label = 'Menunggu';
            
            if (status === 'completed') {
                bgClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                icon = CheckCircle2;
                label = 'Selesai';
            } else if (status === 'in_progress') {
                bgClass = 'bg-amber-50 text-amber-700 border-amber-200';
                icon = Activity;
                label = 'Diproses';
            } else if (status === 'cancelled') {
                bgClass = 'bg-rose-50 text-rose-700 border-rose-200';
                icon = X;
                label = 'Dibatalkan';
            }
            
            return h('span', { class: `inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest border ${bgClass}` }, [
                h(icon, { class: 'h-3 w-3' }), ` ${label}`
            ]);
        }
    }
];

// Fetch Data
const fetchOrders = async (page = 1) => {
    loading.value.history = true;
    try {
        const params = {
            page,
            search: filters.value.search,
            type: filters.value.type,
            per_page: 10
        };
        const response = await api.get('/doctor/orders', { params });
        orders.value = response.data;
    } catch (error) {
        showNotification('error', 'Gagal', 'Gagal memuat riwayat order penunjang.');
    } finally {
        loading.value.history = false;
    }
};

let searchTimeout = null;
const debounceSearch = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        fetchOrders(1);
    }, 500);
};

// Patient Search
let patientSearchTimeout = null;
const searchPatients = async (query = '') => {
    loading.value.patients = true;
    try {
        const response = await api.get('/doctor/orders/patients', { params: { q: query } });
        recentPatients.value = response.data;
    } catch (error) {
        showNotification('error', 'Gagal', 'Gagal mencari pasien.');
    } finally {
        loading.value.patients = false;
    }
};

watch(searchPatientQuery, (newVal) => {
    if (patientSearchTimeout) clearTimeout(patientSearchTimeout);
    patientSearchTimeout = setTimeout(() => {
        searchPatients(newVal);
    }, 300);
});

// Order Builder Actions
const openNewOrder = (patient) => {
    resetForm();
    orderModal.value = {
        show: true,
        patient: patient
    };
    addOrderItem();
};

const addOrderItem = () => {
    form.value.items.push({
        test_name: '',
        notes: ''
    });
};

const removeOrderItem = (index) => {
    form.value.items.splice(index, 1);
};

const submitOrder = async () => {
    // Validasi
    if (form.value.items.length === 0) {
        showNotification('error', 'Validasi', 'Minimal satu jenis tes harus ditambahkan.');
        return;
    }
    
    for (const item of form.value.items) {
        if (!item.test_name) {
            showNotification('error', 'Validasi', 'Nama tes/pemeriksaan tidak boleh kosong.');
            return;
        }
    }

    loading.value.submit = true;
    
    const payload = {
        patient_id: orderModal.value.patient.id,
        type: form.value.type,
        priority: form.value.priority,
        clinical_diagnosis: form.value.clinical_diagnosis,
        notes: form.value.notes,
        items: form.value.items
    };

    try {
        await api.post('/doctor/orders', payload);
        showNotification('success', 'Berhasil', `Order ${form.value.type === 'lab' ? 'Laboratorium' : 'Radiologi'} berhasil diteruskan.`);
        orderModal.value.show = false;
        fetchOrders(1);
    } catch (error) {
        const msg = error.response?.data?.message || 'Gagal membuat order penunjang.';
        showNotification('error', 'Gagal', msg);
    } finally {
        loading.value.submit = false;
    }
};

onMounted(() => {
    fetchOrders();
    searchPatients(); // Load recent/all patients initially
});
</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 rounded-none min-h-screen">
      <!-- Breadcrumb -->
      <Breadcrumb :items="[
        { label: 'Order Penunjang' }
      ]" />

      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Order Penunjang</h1>
          <p class="text-slate-500 font-medium mt-1">Buat instruksi pemeriksaan Laboratorium atau Radiologi pasien.</p>
        </div>
      </div>

      <!-- Tab Buttons -->
      <div class="flex space-x-2 border-b border-slate-200">
        <button
          @click="activeTab = 'history'"
          :class="['px-6 py-3 text-sm font-bold uppercase tracking-widest border-b-2 transition-colors flex items-center gap-2', activeTab === 'history' ? 'border-teal-600 text-teal-700 bg-teal-50/50' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300']"
        >
          <Activity class="h-4 w-4" /> Riwayat Order
        </button>
        <button
          @click="activeTab = 'new_order'"
          :class="['px-6 py-3 text-sm font-bold uppercase tracking-widest border-b-2 transition-colors flex items-center gap-2', activeTab === 'new_order' ? 'border-teal-600 text-teal-700 bg-teal-50/50' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300']"
        >
          <FilePlus class="h-4 w-4" /> Buat Order Baru
        </button>
      </div>

      <!-- Content: History -->
      <div v-show="activeTab === 'history'" class="bg-white border border-slate-200 shadow-sm rounded-none mt-6">
        <div class="p-6 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex flex-col md:flex-row gap-4 w-full md:w-auto">
                <div class="relative w-full md:w-72">
                    <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                    <Input 
                        v-model="filters.search" 
                        @keyup.enter="debounceSearch"
                        @input="debounceSearch"
                        placeholder="Cari pasien / RM..." 
                        class="w-full bg-white rounded-none border-slate-300 h-10 pl-9"
                    />
                </div>
                <select 
                    v-model="filters.type"
                    @change="fetchOrders(1)"
                    class="flex h-10 w-full md:w-48 border border-slate-300 bg-white px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 rounded-none font-bold text-slate-600 uppercase tracking-widest"
                >
                    <option value="">Semua Jenis</option>
                    <option value="lab">Laboratorium</option>
                    <option value="radiology">Radiologi</option>
                </select>
            </div>
            <Button @click="fetchOrders(1)" class="bg-teal-600 hover:bg-teal-700 text-white rounded-none font-bold shadow-sm uppercase tracking-widest text-xs h-10">
                <Search class="mr-2 h-4 w-4" /> Filter
            </Button>
        </div>

        <DataTable 
          :data="orders.data || []"
          :columns="columns"
          :loading="loading.history"
          :pagination="{
            currentPage: typeof orders.current_page === 'number' ? orders.current_page : 1,
            totalPages: typeof orders.last_page === 'number' ? orders.last_page : 1
          }"
          @page-change="fetchOrders"
        />
      </div>

      <!-- Content: New Order -->
      <div v-show="activeTab === 'new_order'" class="mt-6 space-y-6">
        <div class="bg-white border border-slate-200 shadow-sm p-6">
            <h2 class="text-lg font-black text-slate-800 uppercase tracking-tight flex items-center gap-2 border-b border-slate-100 pb-4 mb-6">
                <User class="h-5 w-5 text-slate-500" />
                Pilih Pasien
            </h2>
            
            <div class="relative max-w-xl mx-auto mb-8">
                <Search class="absolute left-4 top-1/2 -translate-y-1/2 h-5 w-5 text-slate-400" />
                <Input 
                    v-model="searchPatientQuery"
                    placeholder="Cari nama pasien atau No. Rekam Medis..." 
                    class="w-full bg-slate-50 border-2 border-slate-200 h-14 pl-12 text-lg focus-visible:ring-teal-500 rounded-none shadow-inner"
                />
            </div>

            <div v-if="loading.patients" class="flex justify-center items-center py-10">
                <Loader2 class="h-8 w-8 animate-spin text-teal-600" />
            </div>
            
            <div v-else-if="recentPatients.length === 0" class="text-center py-10">
                <p class="text-sm font-bold text-slate-500 uppercase tracking-widest">Tidak ada pasien ditemukan</p>
            </div>
            
            <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div v-for="patient in recentPatients" :key="patient.id" class="flex flex-col justify-between bg-white border border-slate-200 p-5 hover:border-teal-400 transition-colors shadow-sm group">
                    <div>
                        <div class="flex items-start justify-between mb-3">
                            <div class="h-10 w-10 bg-teal-50 text-teal-600 flex items-center justify-center font-black text-lg border border-teal-100">
                                {{ patient.name.charAt(0) }}
                            </div>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-slate-100 text-slate-600 border border-slate-200 text-[10px] font-black uppercase tracking-widest">
                                <Hash class="h-3 w-3" /> {{ patient.medical_record_number }}
                            </span>
                        </div>
                        <h4 class="text-base font-black text-slate-800 uppercase tracking-tight line-clamp-1 mb-1">{{ patient.name }}</h4>
                        <p class="text-xs font-bold text-slate-500">{{ patient.gender === 'L' ? 'Laki-laki' : 'Perempuan' }} • {{ patient.blood_type || 'Gol Darah -' }}</p>
                    </div>
                    <div class="mt-5 pt-4 border-t border-slate-100 grid grid-cols-2 gap-2">
                        <Button @click="() => { form.type = 'lab'; openNewOrder(patient); }" variant="outline" class="rounded-none text-[10px] font-bold uppercase tracking-widest border-indigo-200 text-indigo-700 hover:bg-indigo-50">
                            <Microscope class="h-3 w-3 mr-1" /> Lab
                        </Button>
                        <Button @click="() => { form.type = 'radiology'; openNewOrder(patient); }" variant="outline" class="rounded-none text-[10px] font-bold uppercase tracking-widest border-fuchsia-200 text-fuchsia-700 hover:bg-fuchsia-50">
                            <Activity class="h-3 w-3 mr-1" /> Radiologi
                        </Button>
                    </div>
                </div>
            </div>
        </div>
      </div>
    </div>

    <!-- Order Form Modal -->
    <Dialog :open="orderModal.show" @update:open="orderModal.show = $event">
      <DialogContent class="sm:max-w-[700px] max-h-[90vh] overflow-y-auto rounded-none p-0 border-t-4" :class="form.type === 'lab' ? 'border-t-indigo-500' : 'border-t-fuchsia-500'">
        <DialogHeader class="p-6 border-b border-slate-100 bg-white sticky top-0 z-20 shadow-sm flex flex-row items-start justify-between">
            <div>
                <DialogTitle class="text-2xl font-black uppercase tracking-tight text-slate-800 flex items-center gap-2">
                    <Microscope v-if="form.type === 'lab'" class="h-6 w-6 text-indigo-600" />
                    <Activity v-else class="h-6 w-6 text-fuchsia-600" />
                    Order {{ form.type === 'lab' ? 'Laboratorium' : 'Radiologi' }}
                </DialogTitle>
                <DialogDescription class="text-slate-500 font-medium mt-2">
                    Pasien: <span class="font-bold text-slate-700">{{ orderModal.patient?.name }}</span> | RM: {{ orderModal.patient?.medical_record_number }}
                </DialogDescription>
            </div>
        </DialogHeader>

        <div class="p-6 bg-slate-50 flex-1">
            <form @submit.prevent="submitOrder" id="orderForm" class="space-y-6">
                <!-- Info Klinis & Prioritas -->
                <div class="bg-white p-6 border border-slate-200 shadow-sm space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <Label for="priority" class="text-xs font-bold uppercase tracking-widest text-slate-500">Prioritas Pemeriksaan <span class="text-rose-500">*</span></Label>
                            <select 
                                id="priority"
                                v-model="form.priority"
                                class="flex h-10 w-full border border-slate-300 bg-white px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 rounded-none font-bold"
                                :class="form.priority === 'cito' ? 'text-rose-600 bg-rose-50' : 'text-slate-700'"
                            >
                                <option value="normal">Normal / Biasa</option>
                                <option value="cito">CITO (Segera / Darurat)</option>
                            </select>
                        </div>
                        <div class="space-y-2">
                            <Label for="clinical_diagnosis" class="text-xs font-bold uppercase tracking-widest text-slate-500">Diagnosis Klinis Sementara</Label>
                            <Input id="clinical_diagnosis" v-model="form.clinical_diagnosis" placeholder="Mis: Suspek Thypoid" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                        </div>
                    </div>
                </div>
                
                <!-- Items Builder -->
                <div class="bg-white p-6 border border-slate-200 shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                        <div class="flex items-center gap-2">
                            <TestTube2 class="h-5 w-5 text-slate-600" />
                            <h3 class="text-lg font-black text-slate-800 uppercase tracking-widest">Daftar Pemeriksaan</h3>
                        </div>
                        <Button type="button" variant="outline" @click="addOrderItem" class="rounded-none text-xs font-bold uppercase tracking-widest border-slate-300 text-slate-700 hover:bg-slate-50 h-8">
                            <Plus class="h-4 w-4 mr-1" /> Tambah Pemeriksaan
                        </Button>
                    </div>

                    <div v-if="form.items.length === 0" class="text-center py-8 border-2 border-dashed border-slate-200 bg-slate-50">
                        <p class="text-sm font-bold text-slate-400 uppercase tracking-widest">Belum ada tes yang ditambahkan</p>
                    </div>

                    <div v-else class="space-y-4">
                        <div v-for="(item, index) in form.items" :key="index" class="p-4 bg-slate-50 border border-slate-200 relative group">
                            
                            <button type="button" @click="removeOrderItem(index)" class="absolute -top-2 -right-2 h-6 w-6 bg-rose-500 text-white rounded-full flex items-center justify-center hover:bg-rose-600 shadow-sm z-10 transition-transform hover:scale-110">
                                <X class="h-3 w-3" />
                            </button>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="space-y-1">
                                    <Label class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Nama Tes / Pemeriksaan <span class="text-rose-500">*</span></Label>
                                    <Input v-model="item.test_name" :placeholder="form.type === 'lab' ? 'Mis: Darah Rutin, Widal' : 'Mis: Rontgen Thorax AP/PA'" required class="bg-white rounded-none border-slate-300 focus-visible:ring-teal-500 font-bold" />
                                </div>
                                <div class="space-y-1">
                                    <Label class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Keterangan Khusus / Instruksi (Opsional)</Label>
                                    <Input v-model="item.notes" placeholder="Mis: Puasa 10 jam" class="bg-white rounded-none border-slate-300 focus-visible:ring-teal-500" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notes Section -->
                <div class="bg-white p-6 border border-slate-200 shadow-sm">
                    <Label for="notes" class="text-xs font-bold uppercase tracking-widest text-slate-500 block mb-2">Catatan Tambahan untuk Petugas (Opsional)</Label>
                    <Textarea id="notes" v-model="form.notes" placeholder="Instruksi tambahan lainnya..." class="rounded-none border-slate-300 resize-none h-20 focus-visible:ring-teal-500 bg-slate-50 focus:bg-white transition-colors" />
                </div>

            </form>
        </div>
        
        <DialogFooter class="p-4 bg-white border-t border-slate-200 grid grid-cols-2 gap-2 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)] z-20 relative">
            <Button type="button" variant="outline" @click="orderModal.show = false" :disabled="loading.submit" class="rounded-none uppercase tracking-widest text-xs font-bold w-full">
                Batal
            </Button>
            <Button type="submit" form="orderForm" :disabled="loading.submit" class="w-full rounded-none font-bold uppercase tracking-widest text-xs text-white" :class="form.type === 'lab' ? 'bg-indigo-600 hover:bg-indigo-700' : 'bg-fuchsia-600 hover:bg-fuchsia-700'">
                <Loader2 v-if="loading.submit" class="h-4 w-4 animate-spin mr-2" />
                <span v-else>Kirim Order ke {{ form.type === 'lab' ? 'Laboratorium' : 'Radiologi' }}</span>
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
