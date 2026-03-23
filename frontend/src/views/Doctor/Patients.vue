<script setup>
import { ref, onMounted, h } from 'vue';
import DashboardLayout from '@/layouts/DashboardLayout.vue';
import Breadcrumb from "@/components/layout/Breadcrumb.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogFooter } from "@/components/ui/dialog";
import { Users, User, Search, Activity, Calendar, MapPin, Phone, Droplet, Shield, Loader2, FileText, Stethoscope, ChevronRight, Hash } from "lucide-vue-next";
import api from '@/services/api';

const patients = ref({ data: [], current_page: 1, last_page: 1 });
const loading = ref({
    list: false,
    detail: false,
    history: false
});

const filters = ref({
    search: '',
});

// Modal State
const detailModal = ref({
    show: false,
    activeTab: 'profile', // 'profile' or 'history'
    patient: null,
    history: { data: [], current_page: 1, last_page: 1 }
});

// Notifications
const notification = ref({ show: false, type: 'success', title: '', message: '' });
const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
};

const extractPage = (pageVal) => typeof pageVal === 'number' ? pageVal : 1;

// DataTable Columns
const columns = [
    {
        accessorKey: 'medical_record_number',
        header: 'No. Rekam Medis',
        cell: ({ row }) => h('div', { class: 'font-black text-slate-700 uppercase tracking-widest' }, row.original.medical_record_number)
    },
    {
        accessorKey: 'name',
        header: 'Data Pasien',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-3' }, [
            h('div', { class: 'h-10 w-10 bg-slate-100 border border-slate-200 flex items-center justify-center shrink-0' }, [
                h(User, { class: 'h-5 w-5 text-slate-500' })
            ]),
            h('div', {}, [
                h('p', { class: 'text-sm font-black text-slate-800 uppercase tracking-tight' }, row.original.name),
                h('p', { class: 'text-xs font-bold text-slate-500' }, `NIK: ${row.original.nik || '-'}`)
            ])
        ])
    },
    {
        accessorKey: 'gender',
        header: 'Jenis Kelamin',
        cell: ({ row }) => h('div', { class: 'text-xs font-bold text-slate-600 uppercase tracking-widest' }, row.original.gender === 'L' ? 'Laki-Laki' : 'Perempuan')
    },
    {
        accessorKey: 'blood_type',
        header: 'Gol. Darah',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-1.5' }, [
            h(Droplet, { class: 'h-4 w-4 text-rose-500' }),
            h('span', { class: 'text-sm font-black text-slate-700' }, row.original.blood_type || '-')
        ])
    },
    {
        id: 'actions',
        header: () => h('div', { class: 'text-right' }, 'Aksi'),
        cell: ({ row }) => h('div', { class: 'flex items-center justify-end gap-2' }, [
            h(Button, { 
                variant: 'outline', 
                size: 'sm', 
                onClick: () => openPatientDetail(row.original.id), 
                class: 'rounded-none border-teal-200 text-teal-700 hover:bg-teal-50 hover:text-teal-800 uppercase tracking-widest text-[10px] font-bold h-8'
            }, () => [h(FileText, { class: 'h-3.5 w-3.5 mr-1.5' }), 'Detail Medis'])
        ])
    }
];

// Fetch Data
const fetchPatients = async (page = 1) => {
    loading.value.list = true;
    try {
        const params = {
            page,
            search: filters.value.search,
            per_page: 10
        };
        const response = await api.get('/doctor/patients', { params });
        patients.value = response.data;
    } catch (error) {
        showNotification('error', 'Gagal', 'Gagal memuat daftar pasien.');
    } finally {
        loading.value.list = false;
    }
};

let searchTimeout = null;
const debounceSearch = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        fetchPatients(1);
    }, 500);
};

// Modal Actions
const openPatientDetail = async (id) => {
    detailModal.value.show = true;
    detailModal.value.activeTab = 'profile';
    detailModal.value.patient = null;
    await fetchPatientProfile(id);
    fetchPatientHistory(id, 1);
};

const fetchPatientProfile = async (id) => {
    loading.value.detail = true;
    try {
        const response = await api.get(`/doctor/patients/${id}`);
        detailModal.value.patient = response.data;
    } catch (error) {
        showNotification('error', 'Gagal', 'Gagal memuat detail pasien.');
    } finally {
        loading.value.detail = false;
    }
};

const fetchPatientHistory = async (id, page = 1) => {
    loading.value.history = true;
    try {
        const response = await api.get(`/doctor/patients/${id}/history`, { params: { page, per_page: 5 } });
        detailModal.value.history = response.data;
    } catch (error) {
        showNotification('error', 'Gagal', 'Gagal memuat riwayat medis pasien.');
    } finally {
        loading.value.history = false;
    }
};

const calculateAge = (dob) => {
    if (!dob) return '-';
    const birthDate = new Date(dob);
    const difference = Date.now() - birthDate.getTime();
    const ageDate = new Date(difference);
    return Math.abs(ageDate.getUTCFullYear() - 1970) + ' Tahun';
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    const options = { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' };
    return new Date(dateString).toLocaleDateString('id-ID', options);
};

onMounted(() => {
    fetchPatients();
});
</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 rounded-none min-h-screen">
      <!-- Breadcrumb -->
      <Breadcrumb :items="[
        { label: 'Data Pasien' }
      ]" />

      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Data Pasien</h1>
          <p class="text-slate-500 font-medium mt-1">Cari dan lihat detail rekam medis pasien Anda secara lengkap.</p>
        </div>
      </div>

      <!-- Main Content -->
      <div class="bg-white border border-slate-200 shadow-sm rounded-none mt-6">
        <!-- Toolbar -->
        <div class="p-6 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="relative w-full md:w-96">
                <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                <Input 
                    v-model="filters.search" 
                    @keyup.enter="debounceSearch"
                    @input="debounceSearch"
                    placeholder="Cari pasien (Nama / No. RM / NIK)..." 
                    class="w-full bg-white rounded-none border-slate-300 h-10 pl-9"
                />
            </div>
            <Button @click="fetchPatients(1)" class="bg-teal-600 hover:bg-teal-700 text-white rounded-none font-bold shadow-sm uppercase tracking-widest text-xs h-10">
                <Search class="mr-2 h-4 w-4" /> Cari Data
            </Button>
        </div>

        <DataTable 
          :data="patients.data || []"
          :columns="columns"
          :loading="loading.list"
          :pagination="{
            currentPage: extractPage(patients.current_page) || 1,
            totalPages: extractPage(patients.last_page) || 1
          }"
          @page-change="fetchPatients"
        />
      </div>
    </div>

    <!-- Patient Detail Modal -->
    <Dialog :open="detailModal.show" @update:open="detailModal.show = $event">
      <DialogContent class="sm:max-w-[800px] max-h-[90vh] overflow-y-auto rounded-none p-0 border-t-4 border-t-teal-500 flex flex-col">
        <DialogHeader class="p-6 border-b border-slate-100 bg-white sticky top-0 z-10">
            <div class="flex items-start justify-between">
                <div>
                    <DialogTitle class="text-2xl font-black uppercase tracking-tight text-slate-800">Detail Pasien</DialogTitle>
                    <DialogDescription class="text-slate-500 font-medium mt-1">
                        Informasi profil dan rekam medis lengkap.
                    </DialogDescription>
                </div>
            </div>
            
            <!-- Tabs inside Modal -->
            <div class="flex space-x-2 border-b border-slate-200 mt-6 -mb-6">
                <button
                @click="detailModal.activeTab = 'profile'"
                :class="['px-6 py-3 text-xs font-bold uppercase tracking-widest border-b-2 transition-colors', detailModal.activeTab === 'profile' ? 'border-teal-600 text-teal-700 bg-teal-50/50' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300']"
                >
                Profil Pasien
                </button>
                <button
                @click="detailModal.activeTab = 'history'"
                :class="['px-6 py-3 text-xs font-bold uppercase tracking-widest border-b-2 transition-colors', detailModal.activeTab === 'history' ? 'border-teal-600 text-teal-700 bg-teal-50/50' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300']"
                >
                Riwayat Medis
                </button>
            </div>
        </DialogHeader>

        <div class="p-6 bg-slate-50 flex-1">
            <div v-if="loading.detail && !detailModal.patient" class="flex justify-center items-center py-20">
                <Loader2 class="h-8 w-8 animate-spin text-teal-600 mb-4" />
            </div>

            <template v-else-if="detailModal.patient">
                <!-- Tab: Profile -->
                <div v-show="detailModal.activeTab === 'profile'" class="space-y-6">
                    <!-- Quick Info Card -->
                    <div class="bg-white border-l-4 border-teal-500 p-6 shadow-sm flex items-center gap-6">
                        <div class="h-20 w-20 bg-slate-100 border border-slate-200 flex items-center justify-center shrink-0">
                            <User class="h-10 w-10 text-slate-400" />
                        </div>
                        <div>
                            <h2 class="text-2xl font-black text-slate-800 uppercase tracking-tight">{{ detailModal.patient.name }}</h2>
                            <div class="flex items-center gap-4 mt-2">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-slate-100 border border-slate-200 text-[10px] font-black uppercase tracking-widest text-slate-700">
                                    <Hash class="h-3 w-3" /> RM: {{ detailModal.patient.medical_record_number }}
                                </span>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-teal-50 border border-teal-200 text-[10px] font-black uppercase tracking-widest text-teal-700">
                                    <Shield class="h-3 w-3" /> NIK: {{ detailModal.patient.nik }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Details Grid -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="bg-white p-5 border border-slate-200 shadow-sm">
                            <div class="flex items-start gap-3">
                                <Calendar class="h-5 w-5 text-slate-400 mt-0.5" />
                                <div>
                                    <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Tanggal Lahir & Umur</p>
                                    <p class="text-sm font-bold text-slate-800 mt-0.5">{{ detailModal.patient.dob || '-' }} <span class="text-slate-400 font-normal">({{ calculateAge(detailModal.patient.dob) }})</span></p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white p-5 border border-slate-200 shadow-sm">
                            <div class="flex items-start gap-3">
                                <Phone class="h-5 w-5 text-slate-400 mt-0.5" />
                                <div>
                                    <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Nomor Telepon</p>
                                    <p class="text-sm font-bold text-slate-800 mt-0.5">{{ detailModal.patient.phone || '-' }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white p-5 border border-slate-200 shadow-sm">
                            <div class="flex items-start gap-3">
                                <Users class="h-5 w-5 text-slate-400 mt-0.5" />
                                <div>
                                    <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Jenis Kelamin</p>
                                    <p class="text-sm font-bold text-slate-800 mt-0.5">{{ detailModal.patient.gender === 'L' ? 'Laki-Laki' : 'Perempuan' }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white p-5 border border-slate-200 shadow-sm">
                            <div class="flex items-start gap-3">
                                <Droplet class="h-5 w-5 text-rose-500 mt-0.5" />
                                <div>
                                    <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Golongan Darah</p>
                                    <p class="text-sm font-black text-rose-600 mt-0.5">{{ detailModal.patient.blood_type || 'Belum Diketahui' }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white p-5 border border-slate-200 shadow-sm md:col-span-2">
                            <div class="flex items-start gap-3">
                                <MapPin class="h-5 w-5 text-slate-400 mt-0.5" />
                                <div>
                                    <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Alamat Lengkap</p>
                                    <p class="text-sm font-medium text-slate-700 mt-0.5 leading-relaxed">{{ detailModal.patient.address || '-' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tab: History -->
                <div v-show="detailModal.activeTab === 'history'" class="space-y-4">
                    <div v-if="loading.history" class="py-12 text-center">
                        <Loader2 class="h-6 w-6 animate-spin text-teal-600 mx-auto" />
                        <p class="text-xs font-bold text-slate-500 uppercase mt-4">Memuat riwayat...</p>
                    </div>
                    
                    <div v-else-if="detailModal.history.data?.length === 0" class="bg-white border border-slate-200 p-12 text-center shadow-sm">
                        <Activity class="h-12 w-12 text-slate-300 mx-auto mb-3" />
                        <h3 class="text-lg font-black text-slate-700 uppercase tracking-tight">Belum Ada Riwayat</h3>
                        <p class="text-sm text-slate-500 font-medium mt-1">Pasien ini belum memiliki rekam medis di rumah sakit ini.</p>
                    </div>

                    <div v-else class="space-y-4">
                        <div v-for="(record, index) in detailModal.history.data" :key="record.id" class="bg-white border border-slate-200 shadow-sm hover:border-teal-300 transition-colors">
                            <div class="p-4 border-b border-slate-100 bg-slate-50/50 flex flex-col md:flex-row md:items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <Calendar class="h-4 w-4 text-teal-600" />
                                    <span class="text-sm font-black text-slate-800">{{ formatDate(record.created_at) }}</span>
                                </div>
                                <div class="flex items-center gap-2 text-xs font-bold text-slate-500 uppercase tracking-widest">
                                    <Stethoscope class="h-3.5 w-3.5" />
                                    Oleh: <span class="text-slate-700">{{ record.doctor?.name || 'Dokter' }}</span>
                                </div>
                            </div>
                            <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Diagnosis Utama (ICD-10)</p>
                                    <div class="flex items-start gap-2">
                                        <span class="inline-block px-2 py-0.5 bg-rose-50 text-rose-700 font-black text-xs border border-rose-100">{{ record.icd10_code || 'N/A' }}</span>
                                        <p class="text-sm font-bold text-slate-700">{{ record.diagnosis || 'Diagnosis belum diisi' }}</p>
                                    </div>
                                </div>
                                <div>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Keluhan Utama (Subjective)</p>
                                    <p class="text-sm text-slate-600 font-medium line-clamp-2" :title="record.subjective || record.initial_complaint">
                                        {{ record.subjective || record.initial_complaint || '-' }}
                                    </p>
                                </div>
                                <div class="md:col-span-2 pt-4 border-t border-slate-100 flex justify-end">
                                    <!-- Here we can add button to open full EMR read-only view in the future -->
                                    <Button variant="outline" size="sm" class="rounded-none text-[10px] uppercase font-bold tracking-widest h-8 text-teal-700 border-teal-200 hover:bg-teal-50">
                                        Lihat Detail EMR <ChevronRight class="h-3 w-3 ml-1" />
                                    </Button>
                                </div>
                            </div>
                        </div>

                        <!-- Pagination for History (Basic implementation) -->
                        <div class="flex justify-between items-center py-4" v-if="detailModal.history.last_page > 1">
                            <Button 
                                variant="outline" 
                                size="sm" 
                                :disabled="detailModal.history.current_page === 1"
                                @click="fetchPatientHistory(detailModal.patient.id, detailModal.history.current_page - 1)"
                                class="rounded-none text-xs uppercase font-bold"
                            >
                                Sebelumnya
                            </Button>
                            <span class="text-xs font-bold text-slate-500">Halaman {{ detailModal.history.current_page }} dari {{ detailModal.history.last_page }}</span>
                            <Button 
                                variant="outline" 
                                size="sm" 
                                :disabled="detailModal.history.current_page === detailModal.history.last_page"
                                @click="fetchPatientHistory(detailModal.patient.id, detailModal.history.current_page + 1)"
                                class="rounded-none text-xs uppercase font-bold"
                            >
                                Selanjutnya
                            </Button>
                        </div>
                    </div>
                </div>
            </template>
        </div>
        
        <DialogFooter class="p-4 bg-white border-t border-slate-200">
            <Button @click="detailModal.show = false" class="w-full sm:w-auto rounded-none font-bold uppercase tracking-widest text-xs bg-slate-800 hover:bg-slate-900 text-white">
                Tutup Jendela
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Global Notification -->
    <Dialog :open="notification.show" @update:open="notification.show = $event">
      <DialogContent class="sm:max-w-[400px] rounded-none p-0 overflow-hidden border-t-4 border-t-red-500">
        <div class="p-6 text-center space-y-4">
            <div class="h-16 w-16 rounded-full flex items-center justify-center mx-auto border bg-red-50 text-red-500 border-red-100">
                <Activity class="h-8 w-8" />
            </div>
            <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800">{{ notification.title }}</DialogTitle>
            <DialogDescription class="text-slate-600 font-medium">
                {{ notification.message }}
            </DialogDescription>
        </div>
        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
            <Button @click="notification.show = false" class="w-full rounded-none font-bold uppercase tracking-widest text-xs bg-red-600 hover:bg-red-700 text-white">
                Tutup
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

  </DashboardLayout>
</template>
