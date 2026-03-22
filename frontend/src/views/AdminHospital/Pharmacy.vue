<script setup>
import { ref, onMounted, computed, h } from 'vue';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import Breadcrumb from "@/components/layout/Breadcrumb.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Plus, Edit, Trash2, Eye, Pill, CheckCircle2, XCircle, Loader2, Package, CalendarX, AlertTriangle, Building2, Tag } from "lucide-vue-next";
import api from '@/services/api';

const medicines = ref([]);
const isLoading = ref(true);
const isSubmitting = ref(false);

const pagination = ref({
    currentPage: 1,
    lastPage: 1,
    total: 0,
    perPage: 10
});
const searchQuery = ref('');
const categoryFilter = ref('');

// Notification Modal State
const notification = ref({ show: false, type: 'success', title: '', message: '' });
const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
};

// Modals State
const showCreateModal = ref(false);
const showEditModal = ref(false);
const showDeleteModal = ref(false);
const showDetailModal = ref(false);

const currentMedicine = ref(null);

const form = ref({
    name: '',
    category: '',
    unit: 'Strip',
    description: '',
    price: 0,
    stock: 0,
    minimum_stock: 10,
    batch_number: '',
    expired_date: '',
    supplier: ''
});

const resetForm = () => {
    form.value = {
        name: '',
        category: '',
        unit: 'Strip',
        description: '',
        price: 0,
        stock: 0,
        minimum_stock: 10,
        batch_number: '',
        expired_date: '',
        supplier: ''
    };
};

const fetchMedicines = async (page = 1) => {
    isLoading.value = true;
    try {
        let url = `/admin-hospital/pharmacy?page=${page}&search=${searchQuery.value}`;
        if (categoryFilter.value && categoryFilter.value !== 'all') {
            url += `&category=${categoryFilter.value}`;
        }
        const response = await api.get(url);
        medicines.value = response.data.data;
        pagination.value = {
            currentPage: response.data.current_page,
            lastPage: response.data.last_page,
            total: response.data.total,
            perPage: response.data.per_page
        };
    } catch (error) {
        console.error("Gagal memuat inventory:", error);
        showNotification('error', 'Gagal', 'Gagal memuat daftar obat dari server.');
    } finally {
        isLoading.value = false;
    }
};

onMounted(() => fetchMedicines());

const handleSearch = () => {
    fetchMedicines(1);
};

const openCreateModal = () => {
    resetForm();
    showCreateModal.value = true;
};

const openEditModal = (medicine) => {
    currentMedicine.value = medicine;
    form.value = { 
        name: medicine.name || '',
        category: medicine.category || '',
        unit: medicine.unit || 'Strip',
        description: medicine.description || '',
        price: medicine.price || 0,
        stock: medicine.stock || 0,
        minimum_stock: medicine.minimum_stock || 10,
        batch_number: medicine.batch_number || '',
        expired_date: medicine.expired_date || '',
        supplier: medicine.supplier || ''
    };
    showEditModal.value = true;
};

const openDeleteModal = (medicine) => {
    currentMedicine.value = medicine;
    showDeleteModal.value = true;
};

const openDetailModal = (medicine) => {
    currentMedicine.value = medicine;
    showDetailModal.value = true;
};

const submitCreate = async () => {
    isSubmitting.value = true;
    try {
        await api.post('/admin-hospital/pharmacy', form.value);
        showCreateModal.value = false;
        showNotification('success', 'Berhasil', 'Obat baru berhasil ditambahkan ke inventory.');
        fetchMedicines(1);
    } catch (error) {
        showNotification('error', 'Gagal Tambah', error.response?.data?.message || 'Mohon periksa kembali isian formulir.');
    } finally {
        isSubmitting.value = false;
    }
};

const submitEdit = async () => {
    isSubmitting.value = true;
    try {
        await api.put(`/admin-hospital/pharmacy/${currentMedicine.value.id}`, form.value);
        showEditModal.value = false;
        showNotification('success', 'Berhasil', 'Data inventory berhasil diperbarui.');
        fetchMedicines(pagination.value.currentPage);
    } catch (error) {
        showNotification('error', 'Gagal Edit', error.response?.data?.message || 'Ada masalah saat menghubungi server.');
    } finally {
        isSubmitting.value = false;
    }
};

const submitDelete = async () => {
    isSubmitting.value = true;
    try {
        await api.delete(`/admin-hospital/pharmacy/${currentMedicine.value.id}`);
        showDeleteModal.value = false;
        showNotification('success', 'Berhasil', 'Obat telah dihapus dari sistem.');
        fetchMedicines(pagination.value.currentPage);
    } catch (error) {
        showNotification('error', 'Gagal Hapus', error.response?.data?.message || 'Terjadi kesalahan sistem.');
    } finally {
        isSubmitting.value = false;
    }
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value);
};

// DataTable Columns
const columns = [
    {
        accessorKey: 'name',
        header: 'Nama Obat & Kategori',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-3' }, [
            h('div', { class: 'h-10 w-10 bg-teal-50 border border-teal-100 flex items-center justify-center shrink-0' }, [
                h(Pill, { class: 'h-5 w-5 text-teal-600' })
            ]),
            h('div', {}, [
                h('p', { class: 'text-sm font-black text-slate-800' }, row.original.name),
                h('span', { class: 'inline-flex items-center px-1.5 py-0.5 mt-0.5 text-[9px] font-black uppercase tracking-widest bg-slate-100 text-slate-600 border border-slate-200' }, row.original.category || 'Tanpa Kategori')
            ])
        ])
    },
    {
        accessorKey: 'stock',
        header: 'Stok Tersedia',
        cell: ({ row }) => {
            const isLowStock = row.original.stock <= row.original.minimum_stock;
            return h('div', { class: 'flex items-center gap-2' }, [
                h('span', { class: `text-sm font-black ${isLowStock ? 'text-red-600' : 'text-slate-700'}` }, `${row.original.stock} ${row.original.unit || ''}`),
                isLowStock ? h(AlertTriangle, { class: 'h-4 w-4 text-red-500' }) : null
            ]);
        }
    },
    {
        accessorKey: 'price',
        header: 'Harga Satuan',
        cell: ({ row }) => h('span', { class: 'text-sm font-bold text-slate-700' }, formatCurrency(row.original.price))
    },
    {
        accessorKey: 'expired_date',
        header: 'Expired Date',
        cell: ({ row }) => {
            if (!row.original.expired_date) return h('span', { class: 'text-xs text-slate-400' }, '-');
            const expDate = new Date(row.original.expired_date);
            const isExpired = expDate < new Date();
            const dateStr = expDate.toLocaleDateString('id-ID', { year: 'numeric', month: 'short', day: 'numeric' });
            
            return h('span', { class: `inline-flex items-center gap-1.5 px-2.5 py-1 text-[10px] font-black uppercase tracking-widest ${isExpired ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-slate-50 text-slate-600 border border-slate-200'}` }, [
                h(CalendarX, { class: 'h-3 w-3' }), dateStr
            ]);
        }
    },
    {
        id: 'actions',
        header: () => h('div', { class: 'text-right' }, 'Aksi'),
        cell: ({ row }) => h('div', { class: 'flex items-center justify-end gap-2' }, [
            h(Button, { variant: 'outline', size: 'sm', onClick: () => openDetailModal(row.original), class: 'rounded-none border-slate-200 text-slate-600 hover:text-blue-600 hover:bg-blue-50 h-8 px-2' }, () => h(Eye, { class: 'h-4 w-4' })),
            h(Button, { variant: 'outline', size: 'sm', onClick: () => openEditModal(row.original), class: 'rounded-none border-slate-200 text-slate-600 hover:text-amber-600 hover:bg-amber-50 h-8 px-2' }, () => h(Edit, { class: 'h-4 w-4' })),
            h(Button, { variant: 'outline', size: 'sm', onClick: () => openDeleteModal(row.original), class: 'rounded-none border-slate-200 text-slate-600 hover:text-red-600 hover:bg-red-50 h-8 px-2' }, () => h(Trash2, { class: 'h-4 w-4' }))
        ])
    }
];
</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 rounded-none min-h-screen">
      <!-- Breadcrumb -->
      <Breadcrumb :items="[
        { label: 'Farmasi & Inventory Obat' },
        { label: 'Master Obat' }
      ]" />

      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Farmasi & Inventory</h1>
          <p class="text-slate-500 font-medium mt-1">Kelola master obat, stok gudang, dan masa kedaluwarsa.</p>
        </div>
        <div class="flex flex-wrap gap-3">
          <div class="relative">
             <Input 
                v-model="searchQuery" 
                @keyup.enter="handleSearch"
                placeholder="Cari Nama / Batch..." 
                class="w-64 bg-white rounded-none border-slate-300"
             />
          </div>
          <Select :model-value="categoryFilter" @update:model-value="val => { categoryFilter = val; handleSearch(); }">
            <SelectTrigger class="w-[180px] bg-white rounded-none border-slate-300">
              <SelectValue placeholder="Semua Kategori" />
            </SelectTrigger>
            <SelectContent class="rounded-none">
              <SelectItem value="all">Semua Kategori</SelectItem>
              <SelectItem value="Analgesik">Analgesik</SelectItem>
              <SelectItem value="Antibiotik">Antibiotik</SelectItem>
              <SelectItem value="Vitamin">Vitamin & Suplemen</SelectItem>
              <SelectItem value="Syrup">Sirup Anak</SelectItem>
              <SelectItem value="Salep">Salep / Topikal</SelectItem>
            </SelectContent>
          </Select>
          <Button @click="openCreateModal" class="bg-teal-600 hover:bg-teal-700 text-white rounded-none font-bold shadow-sm uppercase tracking-widest text-xs flex items-center gap-2">
            <Plus class="h-4 w-4" /> Tambah Obat Baru
          </Button>
        </div>
      </div>

      <!-- Main Content -->
      <div class="bg-white border border-slate-200 shadow-sm rounded-none">
        <DataTable 
          :data="medicines"
          :columns="columns"
          :loading="isLoading"
          :pagination="{
            currentPage: pagination.currentPage,
            totalPages: pagination.lastPage
          }"
          @page-change="fetchMedicines"
        />
      </div>
    </div>

    <!-- Create Modal -->
    <Dialog :open="showCreateModal" @update:open="showCreateModal = $event">
      <DialogContent class="sm:max-w-[800px] rounded-none p-0 overflow-hidden border-t-4 border-t-teal-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100">
            <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800 flex items-center gap-2">
                <Package class="h-5 w-5 text-teal-600" /> Tambah Obat ke Inventory
            </DialogTitle>
            <DialogDescription class="text-slate-500 mt-1 font-medium">Lengkapi detail harga, stok awal, dan data supplier.</DialogDescription>
        </div>
        
        <div class="p-6 max-h-[60vh] overflow-y-auto custom-scrollbar">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Master Data -->
                <div class="space-y-4">
                    <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-200 pb-2 mb-4">Master Data Obat</h3>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Nama Obat / Medis</Label>
                        <Input v-model="form.name" placeholder="Misal: Paracetamol 500mg" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Kategori</Label>
                            <Select :model-value="form.category" @update:model-value="val => form.category = val">
                                <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-teal-500">
                                    <SelectValue placeholder="Pilih..." />
                                </SelectTrigger>
                                <SelectContent class="rounded-none">
                                    <SelectItem value="Analgesik">Analgesik</SelectItem>
                                    <SelectItem value="Antibiotik">Antibiotik</SelectItem>
                                    <SelectItem value="Vitamin">Vitamin & Suplemen</SelectItem>
                                    <SelectItem value="Syrup">Sirup Anak</SelectItem>
                                    <SelectItem value="Salep">Salep / Topikal</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Satuan</Label>
                            <Select :model-value="form.unit" @update:model-value="val => form.unit = val">
                                <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-teal-500">
                                    <SelectValue placeholder="Pilih Satuan" />
                                </SelectTrigger>
                                <SelectContent class="rounded-none">
                                    <SelectItem value="Strip">Strip</SelectItem>
                                    <SelectItem value="Tablet">Tablet</SelectItem>
                                    <SelectItem value="Kapsul">Kapsul</SelectItem>
                                    <SelectItem value="Botol">Botol</SelectItem>
                                    <SelectItem value="Ampul">Ampul</SelectItem>
                                    <SelectItem value="Tube">Tube</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Harga Satuan (Rp)</Label>
                        <Input v-model="form.price" type="number" min="0" class="rounded-none border-slate-300 focus-visible:ring-teal-500 font-mono" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Deskripsi / Komposisi (Opsional)</Label>
                        <textarea v-model="form.description" rows="2" class="w-full flex min-h-[60px] rounded-none border border-slate-300 bg-transparent px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500"></textarea>
                    </div>
                </div>

                <!-- Inventory Control -->
                <div class="space-y-4">
                    <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-200 pb-2 mb-4">Inventory & Tracking</h3>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Stok Awal</Label>
                            <Input v-model="form.stock" type="number" min="0" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                        </div>
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide flex items-center gap-1"><AlertTriangle class="h-3 w-3 text-amber-500"/> Min Stok Alert</Label>
                            <Input v-model="form.minimum_stock" type="number" min="0" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Nomor Batch</Label>
                        <Input v-model="form.batch_number" class="rounded-none border-slate-300 focus-visible:ring-teal-500 font-mono text-sm" placeholder="Misal: B123998" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide text-red-600">Expired Date (Kedaluwarsa)</Label>
                        <Input v-model="form.expired_date" type="date" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                    </div>
                    <div class="space-y-2 mt-4">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide flex items-center gap-1"><Building2 class="h-3 w-3" /> Nama Supplier / PBF</Label>
                        <Input v-model="form.supplier" class="rounded-none border-slate-300 focus-visible:ring-teal-500" placeholder="PT. Kimia Farma" />
                    </div>
                </div>
            </div>
        </div>

        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
            <Button variant="outline" @click="showCreateModal = false" :disabled="isSubmitting" class="rounded-none uppercase tracking-widest text-xs font-bold">Batal</Button>
            <Button @click="submitCreate" :disabled="isSubmitting" class="bg-teal-600 hover:bg-teal-700 text-white rounded-none uppercase tracking-widest text-xs font-bold min-w-[120px]">
                <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin mr-2" />
                <span v-else>Simpan Obat</span>
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Edit Modal -->
    <Dialog :open="showEditModal" @update:open="showEditModal = $event">
      <DialogContent class="sm:max-w-[800px] rounded-none p-0 overflow-hidden border-t-4 border-t-amber-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100">
            <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800 flex items-center gap-2">
                <Edit class="h-5 w-5 text-amber-600" /> Edit Master Obat & Inventory
            </DialogTitle>
        </div>
        
        <div class="p-6 max-h-[60vh] overflow-y-auto custom-scrollbar">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Master Data -->
                <div class="space-y-4">
                    <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-200 pb-2 mb-4">Master Data Obat</h3>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Nama Obat / Medis</Label>
                        <Input v-model="form.name" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Kategori</Label>
                            <Select :model-value="form.category" @update:model-value="val => form.category = val">
                                <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-amber-500">
                                    <SelectValue placeholder="Pilih..." />
                                </SelectTrigger>
                                <SelectContent class="rounded-none">
                                    <SelectItem value="Analgesik">Analgesik</SelectItem>
                                    <SelectItem value="Antibiotik">Antibiotik</SelectItem>
                                    <SelectItem value="Vitamin">Vitamin & Suplemen</SelectItem>
                                    <SelectItem value="Syrup">Sirup Anak</SelectItem>
                                    <SelectItem value="Salep">Salep / Topikal</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Satuan</Label>
                            <Select :model-value="form.unit" @update:model-value="val => form.unit = val">
                                <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-amber-500">
                                    <SelectValue placeholder="Pilih Satuan" />
                                </SelectTrigger>
                                <SelectContent class="rounded-none">
                                    <SelectItem value="Strip">Strip</SelectItem>
                                    <SelectItem value="Tablet">Tablet</SelectItem>
                                    <SelectItem value="Kapsul">Kapsul</SelectItem>
                                    <SelectItem value="Botol">Botol</SelectItem>
                                    <SelectItem value="Ampul">Ampul</SelectItem>
                                    <SelectItem value="Tube">Tube</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Harga Satuan (Rp)</Label>
                        <Input v-model="form.price" type="number" min="0" class="rounded-none border-slate-300 focus-visible:ring-amber-500 font-mono" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Deskripsi / Komposisi</Label>
                        <textarea v-model="form.description" rows="2" class="w-full flex min-h-[60px] rounded-none border border-slate-300 bg-transparent px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500"></textarea>
                    </div>
                </div>

                <!-- Inventory Control -->
                <div class="space-y-4">
                    <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-200 pb-2 mb-4">Inventory & Tracking</h3>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Stok Saat Ini</Label>
                            <Input v-model="form.stock" type="number" min="0" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                        </div>
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide flex items-center gap-1"><AlertTriangle class="h-3 w-3 text-amber-500"/> Min Stok Alert</Label>
                            <Input v-model="form.minimum_stock" type="number" min="0" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Nomor Batch</Label>
                        <Input v-model="form.batch_number" class="rounded-none border-slate-300 focus-visible:ring-amber-500 font-mono text-sm" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide text-red-600">Expired Date (Kedaluwarsa)</Label>
                        <Input v-model="form.expired_date" type="date" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                    </div>
                    <div class="space-y-2 mt-4">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide flex items-center gap-1"><Building2 class="h-3 w-3" /> Nama Supplier / PBF</Label>
                        <Input v-model="form.supplier" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                    </div>
                </div>
            </div>
        </div>

        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
            <Button variant="outline" @click="showEditModal = false" :disabled="isSubmitting" class="rounded-none uppercase tracking-widest text-xs font-bold">Batal</Button>
            <Button @click="submitEdit" :disabled="isSubmitting" class="bg-amber-500 hover:bg-amber-600 text-white rounded-none uppercase tracking-widest text-xs font-bold min-w-[120px]">
                <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin mr-2" />
                <span v-else>Simpan Perubahan</span>
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Delete Modal -->
    <Dialog :open="showDeleteModal" @update:open="showDeleteModal = $event">
      <DialogContent class="sm:max-w-[425px] rounded-none p-0 overflow-hidden border-t-4 border-t-red-500">
        <div class="p-6 text-center space-y-4">
            <div class="w-16 h-16 bg-red-50 rounded-full flex items-center justify-center mx-auto">
                <Trash2 class="h-8 w-8 text-red-500" />
            </div>
            <DialogTitle class="text-2xl font-black uppercase tracking-tight text-slate-800">Hapus Obat?</DialogTitle>
            <DialogDescription class="text-slate-500 font-medium">
                Tindakan ini tidak dapat dibatalkan. Obat <strong class="text-slate-800">{{ currentMedicine?.name }}</strong> beserta data stoknya akan dihapus permanen.
            </DialogDescription>
        </div>
        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200 grid grid-cols-2 gap-2">
            <Button variant="outline" @click="showDeleteModal = false" :disabled="isSubmitting" class="rounded-none uppercase tracking-widest text-xs font-bold w-full">Batal</Button>
            <Button @click="submitDelete" :disabled="isSubmitting" class="bg-red-600 hover:bg-red-700 text-white rounded-none uppercase tracking-widest text-xs font-bold w-full">
                <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin mr-2" />
                <span v-else>Ya, Hapus Data</span>
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Detail Modal -->
    <Dialog :open="showDetailModal" @update:open="showDetailModal = $event">
      <DialogContent class="sm:max-w-[600px] rounded-none p-0 overflow-hidden border-t-4 border-t-teal-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100 flex items-start gap-4">
            <div class="h-20 w-20 bg-teal-100 flex items-center justify-center shrink-0 border border-teal-200">
                <Pill class="h-10 w-10 text-teal-600" />
            </div>
            <div class="flex-1">
                <DialogTitle class="text-2xl font-black uppercase tracking-tight text-slate-800">{{ currentMedicine?.name }}</DialogTitle>
                <div class="flex flex-wrap gap-2 mt-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest bg-slate-200 text-slate-700">
                        <Tag class="h-3 w-3" /> {{ currentMedicine?.category || 'Umum' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest bg-emerald-50 text-emerald-700 border border-emerald-200">
                         {{ formatCurrency(currentMedicine?.price || 0) }} / {{ currentMedicine?.unit }}
                    </span>
                </div>
            </div>
        </div>
        
        <div class="p-6">
            <div class="grid grid-cols-2 gap-y-6 gap-x-4 mb-6 pb-6 border-b border-slate-100">
                <div class="space-y-1">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><Package class="h-3 w-3" /> Stok Tersedia</p>
                    <p class="text-2xl font-black text-slate-800" :class="currentMedicine?.stock <= currentMedicine?.minimum_stock ? 'text-red-600' : ''">
                        {{ currentMedicine?.stock }} <span class="text-sm font-bold text-slate-500">{{ currentMedicine?.unit }}</span>
                    </p>
                    <p v-if="currentMedicine?.stock <= currentMedicine?.minimum_stock" class="text-[10px] font-bold text-red-500 uppercase mt-1 flex items-center">
                        <AlertTriangle class="h-3 w-3 mr-1" /> Peringatan Stok Rendah
                    </p>
                </div>
                <div class="space-y-1">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><CalendarX class="h-3 w-3" /> Expired Date</p>
                    <p class="text-sm font-bold text-slate-800">
                        {{ currentMedicine?.expired_date ? new Date(currentMedicine.expired_date).toLocaleDateString('id-ID', { year: 'numeric', month: 'long', day: 'numeric'}) : '-' }}
                    </p>
                    <p class="text-[10px] font-bold text-slate-500 uppercase mt-1">Batch: {{ currentMedicine?.batch_number || '-' }}</p>
                </div>
                <div class="col-span-2 space-y-1">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-widest flex items-center gap-1"><Building2 class="h-3 w-3" /> Supplier / PBF</p>
                    <p class="text-sm font-bold text-slate-800">{{ currentMedicine?.supplier || 'Tidak ada data supplier' }}</p>
                </div>
                <div class="col-span-2 space-y-1">
                    <p class="text-xs font-black text-slate-400 uppercase tracking-widest">Deskripsi / Komposisi Obat</p>
                    <p class="text-sm font-medium text-slate-700 bg-slate-50 p-3 border border-slate-100">{{ currentMedicine?.description || '-' }}</p>
                </div>
            </div>
        </div>

        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
            <Button @click="showDetailModal = false" class="bg-slate-800 hover:bg-slate-900 text-white rounded-none uppercase tracking-widest text-xs font-bold">Tutup</Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Notification Modal -->
    <Dialog :open="notification.show" @update:open="notification.show = $event">
      <DialogContent class="sm:max-w-[400px] rounded-none p-0 overflow-hidden" :class="notification.type === 'success' ? 'border-t-4 border-t-teal-500' : 'border-t-4 border-t-red-500'">
        <div class="p-6 text-center space-y-4">
            <div class="h-16 w-16 rounded-full flex items-center justify-center mx-auto border" :class="notification.type === 'success' ? 'bg-teal-50 text-teal-500 border-teal-100' : 'bg-red-50 text-red-500 border-red-100'">
                <CheckCircle2 v-if="notification.type === 'success'" class="h-8 w-8" />
                <XCircle v-else class="h-8 w-8" />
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
