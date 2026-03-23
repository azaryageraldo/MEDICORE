<script setup>
import { ref, onMounted, h } from 'vue';
import DashboardLayout from '@/layouts/DashboardLayout.vue';
import Breadcrumb from "@/components/layout/Breadcrumb.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogFooter } from "@/components/ui/dialog";
import { Search, Loader2, FileText, Calendar, Activity, CheckCircle2, AlertCircle, Clock, File, User, Hash } from "lucide-vue-next";
import api from '@/services/api';

const records = ref({ data: [], current_page: 1, last_page: 1 });
const loading = ref({
    history: false,
    detail: false
});

const filters = ref({
    search: '',
    date: ''
});

// Notifications
const notification = ref({ show: false, type: 'success', title: '', message: '' });
const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
};

// Modal State
const detailModal = ref({
    show: false,
    consultation: null
});

const formatDate = (dateString) => {
    if (!dateString) return '-';
    const options = { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' };
    return new Date(dateString).toLocaleDateString('id-ID', options);
};

// DataTable Columns
const columns = [
    {
        accessorKey: 'appointment_date',
        header: 'Waktu Kunjungan',
        cell: ({ row }) => h('div', { class: 'text-sm font-bold text-slate-700 flex items-center gap-2' }, [
            h(Calendar, { class: 'h-4 w-4 text-slate-400' }),
            formatDate(row.original.appointment_date)
        ])
    },
    {
        accessorKey: 'patient',
        header: 'Data Pasien',
        cell: ({ row }) => h('div', {}, [
            h('p', { class: 'text-sm font-black text-slate-800 uppercase tracking-tight' }, row.original.patient?.name),
            h('p', { class: 'text-[10px] font-bold text-slate-500 uppercase tracking-widest' }, `RM: ${row.original.patient?.medical_record_number}`)
        ])
    },
    {
        accessorKey: 'complaint',
        header: 'Keluhan Awal',
        cell: ({ row }) => h('div', { class: 'text-xs font-medium text-slate-600 truncate max-w-[200px]' }, row.original.complaint || '-')
    },
    {
        accessorKey: 'emr_status',
        header: 'Status EMR',
        cell: ({ row }) => {
            const hasEMR = !!row.original.medical_record;
            return h('span', { 
                class: `inline-flex items-center gap-1.5 px-2 py-0.5 text-[10px] font-black uppercase tracking-widest border ${hasEMR ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'}` 
            }, [
                h(hasEMR ? CheckCircle2 : AlertCircle, { class: 'h-3 w-3' }),
                hasEMR ? 'Terisi' : 'Belum Diisi'
            ]);
        }
    },
    {
        id: 'actions',
        header: () => h('div', { class: 'text-right' }, 'Aksi'),
        cell: ({ row }) => h('div', { class: 'flex items-center justify-end gap-2' }, [
            h(Button, { 
                variant: 'outline', 
                size: 'sm', 
                onClick: () => openDetail(row.original.id), 
                class: 'rounded-none border-teal-200 text-teal-700 hover:bg-teal-50 hover:text-teal-800 uppercase tracking-widest text-[10px] font-bold h-8'
            }, () => [h(FileText, { class: 'h-3.5 w-3.5 mr-1.5' }), 'Lihat Detail'])
        ])
    }
];

// Fetch Data
const fetchHistory = async (page = 1) => {
    loading.value.history = true;
    try {
        const params = {
            page,
            search: filters.value.search,
            date: filters.value.date,
            per_page: 10
        };
        const response = await api.get('/doctor/consultations', { params });
        records.value = response.data;
    } catch (error) {
        showNotification('error', 'Gagal', 'Gagal memuat riwayat konsultasi pasien.');
    } finally {
        loading.value.history = false;
    }
};

let searchTimeout = null;
const debounceSearch = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        fetchHistory(1);
    }, 500);
};

const openDetail = async (id) => {
    detailModal.value.show = true;
    detailModal.value.consultation = null;
    loading.value.detail = true;
    
    try {
        const response = await api.get(`/doctor/consultations/${id}`);
        detailModal.value.consultation = response.data;
    } catch (error) {
        showNotification('error', 'Gagal', 'Gagal memuat detail konsultasi.');
        detailModal.value.show = false;
    } finally {
        loading.value.detail = false;
    }
};

onMounted(() => {
    fetchHistory();
});
</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 rounded-none min-h-screen">
      <!-- Breadcrumb -->
      <Breadcrumb :items="[
        { label: 'Riwayat Konsultasi' }
      ]" />

      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Riwayat Konsultasi</h1>
          <p class="text-slate-500 font-medium mt-1">Lihat kembali seluruh pasien yang telah selesai Anda periksa beserta hasil rekam medisnya.</p>
        </div>
      </div>

      <!-- Content -->
      <div class="bg-white border border-slate-200 shadow-sm rounded-none mt-6">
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
                <input 
                    type="date" 
                    v-model="filters.date"
                    @change="fetchHistory(1)"
                    class="flex h-10 w-full md:w-48 border border-slate-300 bg-white px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 rounded-none font-bold text-slate-600"
                />
            </div>
            <Button @click="fetchHistory(1)" class="bg-teal-600 hover:bg-teal-700 text-white rounded-none font-bold shadow-sm uppercase tracking-widest text-xs h-10">
                <Search class="mr-2 h-4 w-4" /> Filter
            </Button>
        </div>

        <DataTable 
          :data="records.data || []"
          :columns="columns"
          :loading="loading.history"
          :pagination="{
            currentPage: typeof records.current_page === 'number' ? records.current_page : 1,
            totalPages: typeof records.last_page === 'number' ? records.last_page : 1
          }"
          @page-change="fetchHistory"
        />
      </div>
    </div>

    <!-- Detail Modal -->
    <Dialog :open="detailModal.show" @update:open="detailModal.show = $event">
      <DialogContent class="sm:max-w-[800px] max-h-[90vh] overflow-y-auto rounded-none p-0 border-t-4 border-t-teal-500 flex flex-col bg-slate-50">
        <DialogHeader class="p-6 border-b border-slate-100 bg-white sticky top-0 z-20 shadow-sm flex flex-row items-start justify-between">
            <div>
                <DialogTitle class="text-2xl font-black uppercase tracking-tight text-slate-800 flex items-center gap-2">
                    <Activity class="h-6 w-6 text-teal-600" />
                    Detail Riwayat Konsultasi
                </DialogTitle>
            </div>
        </DialogHeader>

        <div class="p-6 flex-1 relative">
            <div v-if="loading.detail" class="absolute inset-0 bg-slate-50/80 z-20 flex items-center justify-center">
                <Loader2 class="h-10 w-10 animate-spin text-teal-600" />
            </div>

            <div v-if="detailModal.consultation" class="space-y-6">
                
                <!-- Patient Info Card -->
                <div class="bg-white p-5 border border-slate-200 shadow-sm flex items-start gap-4">
                    <div class="h-12 w-12 bg-teal-50 flex items-center justify-center border border-teal-100 shrink-0">
                        <User class="h-6 w-6 text-teal-600" />
                    </div>
                    <div class="flex-1">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-black text-slate-800 uppercase tracking-tight">{{ detailModal.consultation.patient?.name }}</h3>
                            <span class="text-xs font-bold text-slate-500 flex items-center gap-1">
                                <Clock class="h-3.5 w-3.5" /> {{ formatDate(detailModal.consultation.appointment_date) }}
                            </span>
                        </div>
                        <div class="flex items-center gap-3 mt-1">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-slate-100 text-slate-600 border border-slate-200 text-[10px] font-black uppercase tracking-widest">
                                <Hash class="h-3 w-3" /> RM: {{ detailModal.consultation.patient?.medical_record_number }}
                            </span>
                            <span class="text-xs font-bold text-slate-500">{{ detailModal.consultation.patient?.gender === 'L' ? 'Laki-Laki' : 'Perempuan' }}</span>
                        </div>
                    </div>
                </div>

                <!-- Initial Complaint -->
                <div class="bg-white p-5 border border-slate-200 shadow-sm">
                    <h4 class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 flex items-center gap-1.5 border-b border-slate-100 pb-2">
                        <AlertCircle class="h-3.5 w-3.5" /> Keluhan Awal Saat Antrian
                    </h4>
                    <p class="text-sm text-slate-700 font-medium">{{ detailModal.consultation.complaint || 'Tidak ada keluhan yang dicatat petugas.' }}</p>
                </div>

                <!-- Medical Record (EMR) Details -->
                <div v-if="detailModal.consultation.medical_record" class="space-y-6">
                    <div class="bg-white border-l-4 border-l-teal-500 p-5 shadow-sm">
                        <h4 class="text-xs font-black text-teal-700 uppercase tracking-widest mb-4 flex items-center gap-1.5">
                            <FileText class="h-4 w-4" /> Catatan Medis Dokter (SOAP)
                        </h4>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4">
                            <div>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Subjective (S)</p>
                                <p class="text-sm text-slate-700 bg-slate-50 p-3 border border-slate-100 min-h-[80px]">{{ detailModal.consultation.medical_record.subjective || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Objective (O)</p>
                                <p class="text-sm text-slate-700 bg-slate-50 p-3 border border-slate-100 min-h-[80px]">{{ detailModal.consultation.medical_record.objective || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Assessment (A)</p>
                                <p class="text-sm text-slate-700 bg-slate-50 p-3 border border-slate-100 min-h-[80px]">{{ detailModal.consultation.medical_record.assessment || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Plan (P)</p>
                                <p class="text-sm text-slate-700 bg-slate-50 p-3 border border-slate-100 min-h-[80px]">{{ detailModal.consultation.medical_record.plan || '-' }}</p>
                            </div>
                        </div>

                        <div class="mt-6 pt-4 border-t border-slate-100">
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Diagnosis Utama</p>
                            <div class="flex items-start gap-2">
                                <span class="inline-block px-2 py-0.5 bg-rose-50 text-rose-700 font-black text-xs border border-rose-100">{{ detailModal.consultation.medical_record.icd10_code || 'ICD-10 N/A' }}</span>
                                <p class="text-base font-black text-slate-800 uppercase">{{ detailModal.consultation.medical_record.diagnosis || 'Diagnosis belum diisi' }}</p>
                            </div>
                        </div>
                        
                        <div class="mt-4 pt-4 border-t border-slate-100">
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Tindakan / Terapi</p>
                            <p class="text-sm text-slate-700">{{ detailModal.consultation.medical_record.action_taken || 'Tidak ada tindakan khusus yang dicatat.' }}</p>
                        </div>
                    </div>

                    <!-- E-Prescription -->
                    <div v-if="detailModal.consultation.medical_record.prescription" class="bg-white border-l-4 border-l-indigo-500 p-5 shadow-sm">
                        <h4 class="text-xs font-black text-indigo-700 uppercase tracking-widest mb-4 flex items-center gap-1.5 border-b border-slate-100 pb-2">
                            Obat yang Diresepkan (R/)
                        </h4>
                        
                        <div class="space-y-3 mt-4">
                            <div v-for="item in detailModal.consultation.medical_record.prescription.items" :key="item.id" class="flex justify-between items-center p-3 bg-slate-50 border border-slate-200">
                                <div>
                                    <p class="text-sm font-black text-slate-800">{{ item.medicine?.name }}</p>
                                    <p class="text-xs font-bold text-indigo-600 mt-0.5">{{ item.dosage }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-0.5">Jumlah</p>
                                    <p class="text-lg font-black text-slate-700">{{ item.quantity }}</p>
                                </div>
                            </div>
                        </div>
                        <div v-if="detailModal.consultation.medical_record.prescription.notes" class="mt-4 p-3 bg-amber-50 border border-amber-200">
                            <p class="text-[10px] font-bold text-amber-800 uppercase tracking-widest mb-1">Catatan Resep:</p>
                            <p class="text-xs text-amber-900 font-medium">{{ detailModal.consultation.medical_record.prescription.notes }}</p>
                        </div>
                    </div>

                    <!-- Attachments -->
                    <div v-if="detailModal.consultation.medical_record.attachments && detailModal.consultation.medical_record.attachments.length > 0" class="bg-white p-5 border border-slate-200 shadow-sm">
                        <h4 class="text-xs font-black text-slate-700 uppercase tracking-widest mb-4 flex items-center gap-1.5 border-b border-slate-100 pb-2">
                            <File class="h-4 w-4" /> Lampiran File
                        </h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-4">
                            <a v-for="att in detailModal.consultation.medical_record.attachments" :key="att.id" :href="'/storage/' + att.file_path" target="_blank" class="flex items-center gap-2 p-3 bg-slate-50 border border-slate-200 hover:bg-teal-50 hover:border-teal-300 transition-colors">
                                <FileText class="h-4 w-4 text-slate-400 shrink-0" />
                                <span class="text-xs font-bold text-slate-700 truncate" :title="att.file_name">
                                    {{ att.file_name }}
                                </span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Missing EMR Alert -->
                <div v-else class="bg-rose-50 border border-rose-200 p-8 text-center shadow-sm">
                    <AlertCircle class="h-10 w-10 text-rose-300 mx-auto mb-3" />
                    <h3 class="text-lg font-black text-rose-800 uppercase tracking-tight">Belum Ada Rekam Medis</h3>
                    <p class="text-sm text-rose-600 font-medium mt-1">Pasien telah selesai diperiksa, namun Anda belum mengisi catatan EMR / SOAP untuk pasien ini.</p>
                </div>
                
            </div>
        </div>
        
        <DialogFooter class="p-4 bg-white border-t border-slate-200 z-20 relative">
            <Button @click="detailModal.show = false" class="w-full sm:w-auto rounded-none font-bold uppercase tracking-widest text-xs bg-slate-800 hover:bg-slate-900 text-white">
                Tutup Detail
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
