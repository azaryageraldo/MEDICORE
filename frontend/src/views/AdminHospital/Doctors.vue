<script setup>
import { ref, onMounted, computed } from 'vue';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Plus, Edit, Trash2, Eye, User, Phone, Mail, Stethoscope, BriefcaseMedical, CheckCircle2, XCircle, Loader2 } from "lucide-vue-next";
import api from '@/services/api';

const doctors = ref([]);
const isLoading = ref(true);
const isSubmitting = ref(false);

const pagination = ref({
    currentPage: 1,
    lastPage: 1,
    total: 0,
    perPage: 10
});
const searchQuery = ref('');

// Notification Modal State
const notification = ref({ show: false, type: 'success', title: '', message: '' });
const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
    if(type === 'success') {
        setTimeout(() => {
            notification.value.show = false;
        }, 3000);
    }
};

// Modals State
const showCreateModal = ref(false);
const showEditModal = ref(false);
const showDeleteModal = ref(false);
const showDetailModal = ref(false);

const currentDoctor = ref(null);

const form = ref({
    name: '',
    email: '',
    password: '',
    specialization: '',
    sub_specialization: '',
    str_number: '',
    sip_number: '',
    phone: '',
    address: '',
    poly_assigned: '',
    is_active: true,
});

const resetForm = () => {
    form.value = {
        name: '',
        email: '',
        password: '',
        specialization: '',
        sub_specialization: '',
        str_number: '',
        sip_number: '',
        phone: '',
        address: '',
        poly_assigned: '',
        is_active: true,
    };
};

const fetchDoctors = async (page = 1) => {
    isLoading.value = true;
    try {
        const response = await api.get(`/admin-hospital/doctors?page=${page}&search=${searchQuery.value}`);
        doctors.value = response.data.data;
        pagination.value = {
            currentPage: response.data.current_page,
            lastPage: response.data.last_page,
            total: response.data.total,
            perPage: response.data.per_page
        };
    } catch (error) {
        console.error("Gagal memuat data dokter:", error);
        showNotification('error', 'Gagal', 'Gagal memuat daftar dokter dari server.');
    } finally {
        isLoading.value = false;
    }
};

onMounted(() => fetchDoctors());

const handleSearch = () => {
    fetchDoctors(1);
};

const openCreateModal = () => {
    resetForm();
    showCreateModal.value = true;
};

const openEditModal = (doctor) => {
    currentDoctor.value = doctor;
    form.value = { 
        name: doctor.name || '',
        email: doctor.email || '',
        password: '', // Leave empty unless changing
        specialization: doctor.specialization || '',
        sub_specialization: doctor.sub_specialization || '',
        str_number: doctor.str_number || '',
        sip_number: doctor.sip_number || '',
        phone: doctor.phone || '',
        address: doctor.address || '',
        poly_assigned: doctor.poly_assigned || '',
        is_active: doctor.is_active,
    };
    showEditModal.value = true;
};

const openDeleteModal = (doctor) => {
    currentDoctor.value = doctor;
    showDeleteModal.value = true;
};

const openDetailModal = (doctor) => {
    currentDoctor.value = doctor;
    showDetailModal.value = true;
};

const submitCreate = async () => {
    isSubmitting.value = true;
    try {
        await api.post('/admin-hospital/doctors', form.value);
        showCreateModal.value = false;
        showNotification('success', 'Berhasil', 'Data Dokter berhasil ditambahkan.');
        fetchDoctors(1);
    } catch (error) {
        showNotification('error', 'Gagal Tambah', error.response?.data?.message || 'Mohon periksa kembali isian formulir.');
    } finally {
        isSubmitting.value = false;
    }
};

const submitEdit = async () => {
    isSubmitting.value = true;
    try {
        await api.put(`/admin-hospital/doctors/${currentDoctor.value.id}`, form.value);
        showEditModal.value = false;
        showNotification('success', 'Berhasil', 'Data dokter berhasil diperbarui.');
        fetchDoctors(pagination.value.currentPage);
    } catch (error) {
        showNotification('error', 'Gagal Edit', error.response?.data?.message || 'Ada masalah saat menghubungi server.');
    } finally {
        isSubmitting.value = false;
    }
};

const submitDelete = async () => {
    isSubmitting.value = true;
    try {
        await api.delete(`/admin-hospital/doctors/${currentDoctor.value.id}`);
        showDeleteModal.value = false;
        showNotification('success', 'Berhasil', 'Dokter telah dihapus dari sistem.');
        fetchDoctors(pagination.value.currentPage);
    } catch (error) {
        showNotification('error', 'Gagal Hapus', error.response?.data?.message || 'Terjadi kesalahan sistem.');
    } finally {
        isSubmitting.value = false;
    }
};

// DataTable Columns
const columns = [
    { key: 'name', label: 'Nama Dokter', sortable: true },
    { key: 'specialization', label: 'Spesialisasi', sortable: true },
    { key: 'poly_assigned', label: 'Poliklinik' },
    { key: 'phone', label: 'Kontak' },
    { key: 'is_active', label: 'Status' },
    { key: 'actions', label: 'Aksi', align: 'right' }
];
</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 rounded-none min-h-screen">
      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Manajemen Dokter</h1>
          <p class="text-slate-500 font-medium mt-1">Kelola data, jadwal, dan informasi dokter.</p>
        </div>
        <div class="flex gap-3">
          <div class="relative">
             <Input 
                v-model="searchQuery" 
                @keyup.enter="handleSearch"
                placeholder="Cari nama dokter..." 
                class="w-64 bg-white rounded-none border-slate-300"
             />
          </div>
          <Button @click="openCreateModal" class="bg-teal-600 hover:bg-teal-700 text-white rounded-none font-bold shadow-sm uppercase tracking-widest text-xs flex items-center gap-2">
            <Plus class="h-4 w-4" /> Tambah Dokter
          </Button>
        </div>
      </div>

      <!-- Main Content -->
      <div class="bg-white border border-slate-200 shadow-sm rounded-none">
        <DataTable 
          :data="doctors"
          :columns="columns"
          :loading="isLoading"
          :pagination="{
            currentPage: pagination.currentPage,
            totalPages: pagination.lastPage
          }"
          @page-change="fetchDoctors"
        >
            <template #cell-name="{ row }">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 bg-teal-50 border border-teal-100 flex items-center justify-center shrink-0">
                        <User class="h-5 w-5 text-teal-600" />
                    </div>
                    <div>
                        <p class="text-sm font-black text-slate-800">{{ row.name }}</p>
                        <p class="text-xs text-slate-500">{{ row.email }}</p>
                    </div>
                </div>
            </template>

            <template #cell-specialization="{ row }">
                <div>
                    <p class="text-sm font-bold text-slate-800">{{ row.specialization }}</p>
                    <p v-if="row.sub_specialization" class="text-xs text-slate-500">{{ row.sub_specialization }}</p>
                </div>
            </template>

            <template #cell-poly_assigned="{ row }">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest bg-slate-100 text-slate-700 border border-slate-200">
                    <BriefcaseMedical class="h-3 w-3" /> {{ row.poly_assigned || '-' }}
                </span>
            </template>

            <template #cell-phone="{ row }">
                <div class="flex items-center gap-1.5 text-sm text-slate-600">
                    <Phone class="h-3.5 w-3.5" /> {{ row.phone }}
                </div>
            </template>

            <template #cell-is_active="{ row }">
                <span v-if="row.is_active" class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest bg-teal-50 text-teal-700 border border-teal-200">
                    <CheckCircle2 class="h-3.5 w-3.5" /> Aktif
                </span>
                <span v-else class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-black uppercase tracking-widest bg-red-50 text-red-700 border border-red-200">
                    <XCircle class="h-3.5 w-3.5" /> Nonaktif
                </span>
            </template>

            <template #cell-actions="{ row }">
                <div class="flex items-center justify-end gap-2">
                    <Button variant="outline" size="sm" @click="openDetailModal(row)" class="rounded-none border-slate-200 text-slate-600 hover:text-blue-600 hover:bg-blue-50 h-8 px-2">
                        <Eye class="h-4 w-4" />
                    </Button>
                    <Button variant="outline" size="sm" @click="openEditModal(row)" class="rounded-none border-slate-200 text-slate-600 hover:text-amber-600 hover:bg-amber-50 h-8 px-2">
                        <Edit class="h-4 w-4" />
                    </Button>
                    <Button variant="outline" size="sm" @click="openDeleteModal(row)" class="rounded-none border-slate-200 text-slate-600 hover:text-red-600 hover:bg-red-50 h-8 px-2">
                        <Trash2 class="h-4 w-4" />
                    </Button>
                </div>
            </template>
        </DataTable>
      </div>
    </div>

    <!-- Create Modal -->
    <Dialog :open="showCreateModal" @update:open="showCreateModal = $event">
      <DialogContent class="sm:max-w-[700px] rounded-none p-0 overflow-hidden border-t-4 border-t-teal-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100">
            <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800 flex items-center gap-2">
                <Plus class="h-5 w-5 text-teal-600" /> Tambah Dokter Baru
            </DialogTitle>
            <DialogDescription class="text-slate-500 mt-1 font-medium">Lengkapi formulir di bawah untuk mendaftarkan dokter ke sistem.</DialogDescription>
        </div>
        
        <div class="p-6 max-h-[60vh] overflow-y-auto">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Info Dasar -->
                <div class="col-span-2 md:col-span-1 space-y-4">
                    <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-200 pb-2 mb-4">Informasi Dasar</h3>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Nama Lengkap (beserta gelar)</Label>
                        <Input v-model="form.name" placeholder="dr. Jhon Doe, Sp.PD" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Spesialisasi</Label>
                        <Input v-model="form.specialization" placeholder="Penyakit Dalam" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Sub Spesialisasi (Opsional)</Label>
                        <Input v-model="form.sub_specialization" placeholder="Gastroenterohepatologi" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Poliklinik Penugasan</Label>
                        <Input v-model="form.poly_assigned" placeholder="Poli Penyakit Dalam" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                    </div>
                </div>

                <!-- Legalitas & Kontak -->
                <div class="col-span-2 md:col-span-1 space-y-4">
                    <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-200 pb-2 mb-4">Legalitas & Kontak</h3>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">No. STR</Label>
                            <Input v-model="form.str_number" placeholder="123456789" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                        </div>
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">No. SIP</Label>
                            <Input v-model="form.sip_number" placeholder="987654321" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Email</Label>
                        <Input v-model="form.email" type="email" placeholder="jhon.doe@rs.com" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Password</Label>
                        <Input v-model="form.password" type="password" placeholder="Minimal 8 karakter" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Nomor Telepon</Label>
                        <Input v-model="form.phone" placeholder="08123456789" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                    </div>
                </div>

                <!-- Alamat -->
                <div class="col-span-2 space-y-2">
                    <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Alamat Lengkap</Label>
                    <textarea v-model="form.address" rows="3" class="w-full flex min-h-[80px] w-full rounded-none border border-slate-300 bg-transparent px-3 py-2 text-sm placeholder:text-slate-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 disabled:cursor-not-allowed disabled:opacity-50"></textarea>
                </div>
            </div>
        </div>

        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
            <Button variant="outline" @click="showCreateModal = false" :disabled="isSubmitting" class="rounded-none uppercase tracking-widest text-xs font-bold">Batal</Button>
            <Button @click="submitCreate" :disabled="isSubmitting" class="bg-teal-600 hover:bg-teal-700 text-white rounded-none uppercase tracking-widest text-xs font-bold min-w-[120px]">
                <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin mr-2" />
                <span v-else>Simpan</span>
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Edit Modal -->
    <Dialog :open="showEditModal" @update:open="showEditModal = $event">
      <DialogContent class="sm:max-w-[700px] rounded-none p-0 overflow-hidden border-t-4 border-t-amber-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100">
            <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800 flex items-center gap-2">
                <Edit class="h-5 w-5 text-amber-600" /> Edit Data Dokter
            </DialogTitle>
            <DialogDescription class="text-slate-500 mt-1 font-medium">Perbarui informasi dokter {{ currentDoctor?.name }}</DialogDescription>
        </div>
        
        <div class="p-6 max-h-[60vh] overflow-y-auto">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Info Dasar -->
                <div class="col-span-2 md:col-span-1 space-y-4">
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Nama Lengkap (beserta gelar)</Label>
                        <Input v-model="form.name" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Spesialisasi</Label>
                        <Input v-model="form.specialization" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Sub Spesialisasi</Label>
                        <Input v-model="form.sub_specialization" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Poliklinik Penugasan</Label>
                        <Input v-model="form.poly_assigned" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                    </div>
                </div>

                <!-- Legalitas & Kontak -->
                <div class="col-span-2 md:col-span-1 space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">No. STR</Label>
                            <Input v-model="form.str_number" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                        </div>
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">No. SIP</Label>
                            <Input v-model="form.sip_number" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                        </div>
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Email</Label>
                        <Input v-model="form.email" type="email" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Password Baru <span class="text-[10px] text-slate-400 font-normal lowercase">(Kosongkan jika tidak diubah)</span></Label>
                        <Input v-model="form.password" type="password" placeholder="******" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                    </div>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Nomor Telepon</Label>
                        <Input v-model="form.phone" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                    </div>
                </div>

                <!-- Alamat -->
                <div class="col-span-2 space-y-2">
                    <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Alamat Lengkap</Label>
                    <textarea v-model="form.address" rows="3" class="w-full flex min-h-[80px] w-full rounded-none border border-slate-300 bg-transparent px-3 py-2 text-sm placeholder:text-slate-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 disabled:cursor-not-allowed disabled:opacity-50"></textarea>
                </div>
                
                <div class="col-span-2 flex items-center space-x-2">
                    <input type="checkbox" id="isActive" v-model="form.is_active" class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-600" />
                    <Label for="isActive" class="text-sm font-bold text-slate-700">Status Dokter Aktif</Label>
                </div>
            </div>
        </div>

        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
            <Button variant="outline" @click="showEditModal = false" :disabled="isSubmitting" class="rounded-none uppercase tracking-widest text-xs font-bold">Batal</Button>
            <Button @click="submitEdit" :disabled="isSubmitting" class="bg-amber-600 hover:bg-amber-700 text-white rounded-none uppercase tracking-widest text-xs font-bold min-w-[120px]">
                <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin mr-2" />
                <span v-else>Simpan Perubahan</span>
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Detail Modal -->
    <Dialog :open="showDetailModal" @update:open="showDetailModal = $event">
      <DialogContent class="sm:max-w-[500px] rounded-none p-0 overflow-hidden">
        <div class="p-6 bg-slate-900 border-b border-slate-800 text-white flex gap-4 items-start">
            <div class="h-16 w-16 bg-slate-800 border border-slate-700 shrink-0 flex items-center justify-center">
                <User class="h-8 w-8 text-teal-400" />
            </div>
            <div>
                <DialogTitle class="text-2xl font-black uppercase tracking-tight">{{ currentDoctor?.name }}</DialogTitle>
                <DialogDescription class="text-teal-400 mt-1 font-bold">{{ currentDoctor?.specialization }} <span v-if="currentDoctor?.sub_specialization">- {{ currentDoctor?.sub_specialization }}</span></DialogDescription>
                <div class="flex gap-2 mt-3">
                    <span v-if="currentDoctor?.is_active" class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-black uppercase tracking-widest bg-emerald-500/20 text-emerald-400 border border-emerald-500/50">
                        <CheckCircle2 class="h-3 w-3" /> AKTIF
                    </span>
                    <span v-else class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-black uppercase tracking-widest bg-red-500/20 text-red-400 border border-red-500/50">
                        <XCircle class="h-3 w-3" /> NONAKTIF
                    </span>
                </div>
            </div>
        </div>
        <div class="p-6 space-y-6">
            <div class="grid grid-cols-2 gap-4">
                <div class="bg-slate-50 p-3 border border-slate-100">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Poliklinik</p>
                    <p class="text-sm font-black text-slate-800">{{ currentDoctor?.poly_assigned || '-' }}</p>
                </div>
                <div class="bg-slate-50 p-3 border border-slate-100">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Email</p>
                    <p class="text-sm font-black text-slate-800">{{ currentDoctor?.email }}</p>
                </div>
                <div class="bg-slate-50 p-3 border border-slate-100">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Nomor STR</p>
                    <p class="text-sm font-black text-slate-800">{{ currentDoctor?.str_number || '-' }}</p>
                </div>
                <div class="bg-slate-50 p-3 border border-slate-100">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Nomor SIP</p>
                    <p class="text-sm font-black text-slate-800">{{ currentDoctor?.sip_number || '-' }}</p>
                </div>
            </div>
            
            <div class="bg-slate-50 p-3 border border-slate-100">
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1 flex items-center gap-2"><Phone class="h-3 w-3" /> Nomor Telepon</p>
                <p class="text-sm font-black text-slate-800">{{ currentDoctor?.phone || '-' }}</p>
            </div>
            
            <div class="bg-slate-50 p-3 border border-slate-100">
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Alamat Domisili</p>
                <p class="text-sm font-medium text-slate-700 leading-relaxed">{{ currentDoctor?.address || '-' }}</p>
            </div>
        </div>
        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
            <Button @click="showDetailModal = false" class="bg-slate-800 hover:bg-slate-900 text-white rounded-none uppercase tracking-widest text-xs font-bold w-full">
                Tutup
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Delete Confirmation Modal -->
    <Dialog :open="showDeleteModal" @update:open="showDeleteModal = $event">
      <DialogContent class="sm:max-w-[400px] rounded-none p-0 border-t-4 border-t-red-500">
        <div class="p-6 text-center space-y-4">
            <div class="h-16 w-16 bg-red-50 text-red-500 rounded-full flex items-center justify-center mx-auto border border-red-100">
                <Trash2 class="h-8 w-8" />
            </div>
            <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800">Hapus Dokter?</DialogTitle>
            <DialogDescription class="text-slate-600 font-medium">
                Apakah Anda yakin ingin menghapus <strong>{{ currentDoctor?.name }}</strong>? Tindakan ini tidak dapat dibatalkan dan akan mempengaruhi riwayat jadwal.
            </DialogDescription>
        </div>
        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200 grid grid-cols-2 gap-2">
            <Button variant="outline" @click="showDeleteModal = false" :disabled="isSubmitting" class="rounded-none uppercase tracking-widest text-xs font-bold w-full">Batal</Button>
            <Button @click="submitDelete" :disabled="isSubmitting" class="bg-red-600 hover:bg-red-700 text-white rounded-none uppercase tracking-widest text-xs font-bold w-full">
                <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin mr-2" />
                <span v-else>Ya, Hapus</span>
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Notification Toast (Custom simple implementation) -->
    <div v-if="notification.show" class="fixed bottom-4 right-4 z-50 flex items-center gap-3 px-4 py-3 shadow-lg border max-w-sm w-full animate-in slide-in-from-bottom-5" :class="notification.type === 'success' ? 'bg-white border-l-4 border-l-teal-500 border-y-slate-200 border-r-slate-200' : 'bg-white border-l-4 border-l-red-500 border-y-slate-200 border-r-slate-200'">
        <CheckCircle2 v-if="notification.type === 'success'" class="h-5 w-5 text-teal-500 shrink-0" />
        <XCircle v-else class="h-5 w-5 text-red-500 shrink-0" />
        <div class="flex-1">
            <h4 class="text-sm font-black text-slate-800 uppercase tracking-tight">{{ notification.title }}</h4>
            <p class="text-xs font-medium text-slate-600">{{ notification.message }}</p>
        </div>
        <button @click="notification.show = false" class="text-slate-400 hover:text-slate-600">
            <XCircle class="h-4 w-4" />
        </button>
    </div>
  </DashboardLayout>
</template>
