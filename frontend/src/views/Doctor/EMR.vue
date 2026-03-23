<script setup>
import { ref, onMounted, h } from 'vue';
import DashboardLayout from '@/layouts/DashboardLayout.vue';
import Breadcrumb from "@/components/layout/Breadcrumb.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogFooter } from "@/components/ui/dialog";
import { FileText, Loader2, Calendar, User, Search, Stethoscope, FilePlus, ChevronRight, Activity, Trash2, X, Hash, Clock, File } from "lucide-vue-next";
import api from '@/services/api';

const activeTab = ref('history'); // 'history' or 'pending'
const records = ref({ data: [], current_page: 1, last_page: 1 });
const pendingAppointments = ref([]);

const loading = ref({
    history: false,
    pending: false,
    submit: false,
    detail: false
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
const emrModal = ref({
    show: false,
    isEdit: false,
    recordId: null,
    appointmentId: null,
    patientName: '',
    medicalRecordNumber: ''
});

const form = ref({
    subjective: '',
    objective: '',
    assessment: '',
    plan: '',
    diagnosis: '',
    icd10_code: '',
    action_taken: '',
    attachments: []
});

const existingAttachments = ref([]);
const fileInput = ref(null);

const resetForm = () => {
    form.value = {
        subjective: '',
        objective: '',
        assessment: '',
        plan: '',
        diagnosis: '',
        icd10_code: '',
        action_taken: '',
        attachments: []
    };
    existingAttachments.value = [];
    if (fileInput.value) {
        fileInput.value.value = '';
    }
};

const handleFileChange = (event) => {
    form.value.attachments = Array.from(event.target.files);
};

const removeFile = (index) => {
    form.value.attachments.splice(index, 1);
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
        header: 'Tanggal Periksa',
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
        accessorKey: 'diagnosis',
        header: 'Diagnosis & ICD-10',
        cell: ({ row }) => h('div', { class: 'max-w-[200px]' }, [
            h('span', { class: 'inline-block px-1.5 py-0.5 bg-rose-50 text-rose-700 text-[10px] font-black uppercase mb-1 border border-rose-100' }, row.original.icd10_code || 'N/A'),
            h('p', { class: 'text-xs font-bold text-slate-600 truncate' }, row.original.diagnosis)
        ])
    },
    {
        id: 'actions',
        header: () => h('div', { class: 'text-right' }, 'Aksi'),
        cell: ({ row }) => h('div', { class: 'flex items-center justify-end gap-2' }, [
            h(Button, { 
                variant: 'outline', 
                size: 'sm', 
                onClick: () => openEditEMR(row.original.id), 
                class: 'rounded-none border-teal-200 text-teal-700 hover:bg-teal-50 hover:text-teal-800 uppercase tracking-widest text-[10px] font-bold h-8'
            }, () => [h(FileText, { class: 'h-3.5 w-3.5 mr-1.5' }), 'Detail / Edit'])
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
            per_page: 10
        };
        const response = await api.get('/doctor/emr', { params });
        records.value = response.data;
    } catch (error) {
        showNotification('error', 'Gagal', 'Gagal memuat riwayat rekam medis.');
    } finally {
        loading.value.history = false;
    }
};

const fetchPendingAppointments = async () => {
    loading.value.pending = true;
    try {
        const response = await api.get('/doctor/emr/pending');
        pendingAppointments.value = response.data;
    } catch (error) {
        showNotification('error', 'Gagal', 'Gagal memuat daftar pasien menunggu EMR.');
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

// Modal Actions
const openNewEMR = (appointment) => {
    resetForm();
    emrModal.value = {
        show: true,
        isEdit: false,
        recordId: null,
        appointmentId: appointment.id,
        patientName: appointment.patient?.name,
        medicalRecordNumber: appointment.patient?.medical_record_number
    };
    
    // Auto-fill subjective with initial complaint if exists
    if (appointment.complaint) {
        form.value.subjective = appointment.complaint;
    }
};

const openEditEMR = async (id) => {
    loading.value.detail = true;
    resetForm();
    try {
        const response = await api.get(`/doctor/emr/${id}`);
        const record = response.data;
        
        form.value = {
            subjective: record.subjective || '',
            objective: record.objective || '',
            assessment: record.assessment || '',
            plan: record.plan || '',
            diagnosis: record.diagnosis || '',
            icd10_code: record.icd10_code || '',
            action_taken: record.action_taken || '',
            attachments: [] // New attachments
        };
        
        existingAttachments.value = record.attachments || [];
        
        emrModal.value = {
            show: true,
            isEdit: true,
            recordId: record.id,
            appointmentId: record.appointment_id,
            patientName: record.patient?.name,
            medicalRecordNumber: record.patient?.medical_record_number
        };
    } catch (error) {
        showNotification('error', 'Gagal', 'Gagal memuat detail rekam medis.');
    } finally {
        loading.value.detail = false;
    }
};

const deleteExistingAttachment = async (attachmentId, index) => {
    if(!confirm('Yakin ingin menghapus lampiran ini?')) return;
    
    try {
        await api.delete(`/doctor/emr/attachments/${attachmentId}`);
        existingAttachments.value.splice(index, 1);
        showNotification('success', 'Berhasil', 'Lampiran dihapus.');
    } catch (error) {
        showNotification('error', 'Gagal', 'Gagal menghapus lampiran.');
    }
};

const submitEMR = async () => {
    loading.value.submit = true;
    const formData = new FormData();
    
    if (!emrModal.value.isEdit) {
        formData.append('appointment_id', emrModal.value.appointmentId);
        // Patient ID must be determined from somewhere, but our backend finds it through the appointment or we send it? 
        // Wait, StoreMedicalRecordRequest needs patient_id. We need to fetch patient_id from the appointment.
        // Let's find the appointment in pendingAppointments to get patient_id
        const appt = pendingAppointments.value.find(a => a.id === emrModal.value.appointmentId);
        if (appt) {
            formData.append('patient_id', appt.patient_id);
        }
    }
    
    formData.append('subjective', form.value.subjective);
    formData.append('objective', form.value.objective);
    formData.append('assessment', form.value.assessment);
    formData.append('plan', form.value.plan);
    formData.append('diagnosis', form.value.diagnosis);
    formData.append('icd10_code', form.value.icd10_code);
    formData.append('action_taken', form.value.action_taken);
    
    if (emrModal.value.isEdit) {
        formData.append('_method', 'PUT'); // Laravel requirement for form-data PUT
    }

    form.value.attachments.forEach((file, index) => {
        formData.append(`attachments[${index}]`, file);
    });

    try {
        if (emrModal.value.isEdit) {
            await api.post(`/doctor/emr/${emrModal.value.recordId}`, formData, {
                headers: { 'Content-Type': 'multipart/form-data' }
            });
            showNotification('success', 'Berhasil', 'Rekam medis berhasil diperbarui.');
        } else {
            await api.post('/doctor/emr', formData, {
                headers: { 'Content-Type': 'multipart/form-data' }
            });
            showNotification('success', 'Berhasil', 'Rekam medis berhasil disimpan.');
        }
        
        emrModal.value.show = false;
        fetchHistory(records.value.current_page || 1);
        fetchPendingAppointments();
    } catch (error) {
        const msg = error.response?.data?.message || 'Gagal menyimpan rekam medis.';
        showNotification('error', 'Gagal', msg);
    } finally {
        loading.value.submit = false;
    }
};

onMounted(() => {
    fetchHistory();
    fetchPendingAppointments();
});
</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 rounded-none min-h-screen">
      <!-- Breadcrumb -->
      <Breadcrumb :items="[
        { label: 'Rekam Medis (EMR)' }
      ]" />

      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Rekam Medis (EMR)</h1>
          <p class="text-slate-500 font-medium mt-1">Kelola pencatatan medis (SOAP) pasien Anda.</p>
        </div>
      </div>

      <!-- Tab Buttons -->
      <div class="flex space-x-2 border-b border-slate-200">
        <button
          @click="activeTab = 'history'"
          :class="['px-6 py-3 text-sm font-bold uppercase tracking-widest border-b-2 transition-colors flex items-center gap-2', activeTab === 'history' ? 'border-teal-600 text-teal-700 bg-teal-50/50' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300']"
        >
          <Activity class="h-4 w-4" /> Riwayat EMR
        </button>
        <button
          @click="activeTab = 'pending'"
          :class="['px-6 py-3 text-sm font-bold uppercase tracking-widest border-b-2 transition-colors flex items-center gap-2', activeTab === 'pending' ? 'border-teal-600 text-teal-700 bg-teal-50/50' : 'border-transparent text-slate-500 hover:text-slate-700 hover:border-slate-300']"
        >
          <FilePlus class="h-4 w-4" /> Antrian Pengisian
          <span v-if="pendingAppointments.length > 0" class="ml-1 inline-flex items-center justify-center px-2 py-0.5 text-[10px] font-black text-white bg-rose-500 rounded-full">
            {{ pendingAppointments.length }}
          </span>
        </button>
      </div>

      <!-- Content: History EMR -->
      <div v-show="activeTab === 'history'" class="bg-white border border-slate-200 shadow-sm rounded-none mt-6">
        <div class="p-6 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="relative w-full md:w-96">
                <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                <Input 
                    v-model="filters.search" 
                    @keyup.enter="debounceSearch"
                    @input="debounceSearch"
                    placeholder="Cari pasien / diagnosis..." 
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

      <!-- Content: Pending EMR -->
      <div v-show="activeTab === 'pending'" class="mt-6">
        <div v-if="loading.pending" class="flex justify-center items-center py-20 bg-white border border-slate-200 shadow-sm">
            <Loader2 class="h-8 w-8 animate-spin text-teal-600" />
        </div>
        
        <div v-else-if="pendingAppointments.length === 0" class="bg-white border border-slate-200 p-16 text-center shadow-sm">
            <div class="h-16 w-16 bg-slate-50 border border-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <FileText class="h-8 w-8 text-slate-300" />
            </div>
            <h3 class="text-lg font-black text-slate-700 uppercase tracking-tight">Tidak Ada Antrian Pengisian</h3>
            <p class="text-sm text-slate-500 font-medium mt-1">Semua rekam medis untuk pasien yang telah diperiksa sudah terisi.</p>
        </div>
        
        <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div v-for="appt in pendingAppointments" :key="appt.id" class="bg-white p-6 border-t-4 border-amber-400 shadow-sm hover:shadow-md transition-all">
                <div class="flex items-center justify-between mb-4">
                    <span class="px-2 py-1 bg-amber-50 text-amber-700 text-[10px] font-black uppercase tracking-widest border border-amber-200">
                        Belum Diisi
                    </span>
                    <span class="text-xs font-bold text-slate-500 flex items-center gap-1">
                        <Clock class="h-3.5 w-3.5" /> {{ appt.status === 'completed' ? 'Selesai Diperiksa' : 'Sedang Diperiksa' }}
                    </span>
                </div>
                
                <h4 class="text-xl font-black text-slate-800 uppercase tracking-tight line-clamp-1">{{ appt.patient?.name }}</h4>
                <div class="flex items-center gap-2 mt-1 text-xs">
                    <span class="font-bold text-slate-500"><Hash class="inline h-3 w-3 -mt-0.5" /> {{ appt.patient?.medical_record_number }}</span>
                </div>
                
                <div class="mt-4 pt-4 border-t border-slate-100">
                    <Button @click="openNewEMR(appt)" class="w-full bg-teal-600 hover:bg-teal-700 text-white rounded-none font-bold uppercase tracking-widest text-xs h-10">
                        <FilePlus class="mr-2 h-4 w-4" /> Isi Rekam Medis
                    </Button>
                </div>
            </div>
        </div>
      </div>
    </div>

    <!-- EMR Form Modal -->
    <Dialog :open="emrModal.show" @update:open="emrModal.show = $event">
      <DialogContent class="sm:max-w-[900px] max-h-[90vh] overflow-y-auto rounded-none p-0 border-t-4 border-t-teal-500 flex flex-col">
        <DialogHeader class="p-6 border-b border-slate-100 bg-white sticky top-0 z-10 flex flex-row items-start justify-between">
            <div>
                <DialogTitle class="text-2xl font-black uppercase tracking-tight text-slate-800">
                    {{ emrModal.isEdit ? 'Detail / Edit Rekam Medis' : 'Input Rekam Medis Baru' }}
                </DialogTitle>
                <DialogDescription class="text-slate-500 font-medium mt-1">
                    Pasien: <span class="font-bold text-slate-700">{{ emrModal.patientName }}</span> | RM: {{ emrModal.medicalRecordNumber }}
                </DialogDescription>
            </div>
        </DialogHeader>

        <div class="p-6 bg-slate-50 flex-1 relative">
            <div v-if="loading.detail" class="absolute inset-0 bg-white/80 z-20 flex items-center justify-center">
                <Loader2 class="h-10 w-10 animate-spin text-teal-600" />
            </div>

            <form @submit.prevent="submitEMR" class="space-y-8" id="emrForm">
                <!-- SOAP Section -->
                <div class="bg-white p-6 border border-slate-200 shadow-sm space-y-6">
                    <div class="flex items-center gap-2 border-b border-slate-100 pb-3 mb-4">
                        <Stethoscope class="h-5 w-5 text-teal-600" />
                        <h3 class="text-lg font-black text-slate-800 uppercase tracking-widest">Catatan SOAP</h3>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <Label for="subjective" class="text-xs font-bold uppercase tracking-widest text-slate-500">Subjective (S)</Label>
                            <Textarea id="subjective" v-model="form.subjective" placeholder="Keluhan utama pasien..." class="rounded-none border-slate-300 resize-none h-24 focus-visible:ring-teal-500" />
                        </div>
                        <div class="space-y-2">
                            <Label for="objective" class="text-xs font-bold uppercase tracking-widest text-slate-500">Objective (O)</Label>
                            <Textarea id="objective" v-model="form.objective" placeholder="Hasil pemeriksaan fisik/laboratorium..." class="rounded-none border-slate-300 resize-none h-24 focus-visible:ring-teal-500" />
                        </div>
                        <div class="space-y-2">
                            <Label for="assessment" class="text-xs font-bold uppercase tracking-widest text-slate-500">Assessment (A)</Label>
                            <Textarea id="assessment" v-model="form.assessment" placeholder="Penilaian/Analisa klinis..." class="rounded-none border-slate-300 resize-none h-24 focus-visible:ring-teal-500" />
                        </div>
                        <div class="space-y-2">
                            <Label for="plan" class="text-xs font-bold uppercase tracking-widest text-slate-500">Plan (P)</Label>
                            <Textarea id="plan" v-model="form.plan" placeholder="Rencana tindak lanjut..." class="rounded-none border-slate-300 resize-none h-24 focus-visible:ring-teal-500" />
                        </div>
                    </div>
                </div>

                <!-- Diagnosis & Action Section -->
                <div class="bg-white p-6 border border-slate-200 shadow-sm space-y-6">
                    <div class="flex items-center gap-2 border-b border-slate-100 pb-3 mb-4">
                        <Activity class="h-5 w-5 text-teal-600" />
                        <h3 class="text-lg font-black text-slate-800 uppercase tracking-widest">Diagnosis & Tindakan</h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-12 gap-6">
                        <div class="md:col-span-4 space-y-2">
                            <Label for="icd10" class="text-xs font-bold uppercase tracking-widest text-slate-500">Kode ICD-10 <span class="text-slate-300 font-normal">(Opsional)</span></Label>
                            <Input id="icd10" v-model="form.icd10_code" placeholder="Mis: J00" class="rounded-none border-slate-300 focus-visible:ring-teal-500" />
                        </div>
                        <div class="md:col-span-8 space-y-2">
                            <Label for="diagnosis" class="text-xs font-bold uppercase tracking-widest text-slate-500">Diagnosis Utama <span class="text-rose-500">*</span></Label>
                            <Input id="diagnosis" v-model="form.diagnosis" required placeholder="Diagnosis lengkap..." class="rounded-none border-slate-300 focus-visible:ring-teal-500 font-bold" />
                        </div>
                        <div class="md:col-span-12 space-y-2">
                            <Label for="action_taken" class="text-xs font-bold uppercase tracking-widest text-slate-500">Tindakan Medis / Terapi</Label>
                            <Textarea id="action_taken" v-model="form.action_taken" placeholder="Tindakan yang diberikan selama kunjungan..." class="rounded-none border-slate-300 resize-none h-20 focus-visible:ring-teal-500" />
                        </div>
                    </div>
                </div>

                <!-- Attachments Section -->
                <div class="bg-white p-6 border border-slate-200 shadow-sm space-y-4">
                    <div class="flex items-center gap-2 border-b border-slate-100 pb-3 mb-4">
                        <File class="h-5 w-5 text-teal-600" />
                        <h3 class="text-lg font-black text-slate-800 uppercase tracking-widest">Lampiran File</h3>
                    </div>
                    
                    <!-- Existing Attachments -->
                    <div v-if="existingAttachments.length > 0" class="mb-4">
                        <Label class="text-[10px] font-bold uppercase tracking-widest text-slate-500 mb-2 block">File Tersimpan</Label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div v-for="(att, idx) in existingAttachments" :key="att.id" class="flex items-center justify-between p-3 bg-slate-50 border border-slate-200">
                                <div class="flex items-center gap-2 overflow-hidden">
                                    <FileText class="h-4 w-4 text-slate-400 shrink-0" />
                                    <a :href="'/storage/' + att.file_path" target="_blank" class="text-sm font-bold text-teal-700 hover:underline truncate" :title="att.file_name">
                                        {{ att.file_name }}
                                    </a>
                                </div>
                                <Button type="button" variant="ghost" size="icon" @click="deleteExistingAttachment(att.id, idx)" class="h-8 w-8 text-rose-500 hover:bg-rose-50 hover:text-rose-700 shrink-0">
                                    <Trash2 class="h-4 w-4" />
                                </Button>
                            </div>
                        </div>
                    </div>

                    <!-- New Attachments -->
                    <div>
                        <Label for="files" class="text-xs font-bold uppercase tracking-widest text-slate-500">Upload File Tambahan (Maks 5MB/file)</Label>
                        <Input id="files" type="file" ref="fileInput" multiple @change="handleFileChange" class="mt-2 rounded-none border-slate-300 file:bg-teal-50 file:text-teal-700 file:border-0 file:mr-4 file:px-4 file:py-2 file:font-bold file:uppercase file:tracking-widest cursor-pointer" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx" />
                        
                        <div v-if="form.attachments.length > 0" class="mt-4 space-y-2">
                            <div v-for="(file, idx) in form.attachments" :key="idx" class="flex items-center justify-between p-2 bg-amber-50 border border-amber-200 text-amber-800 text-sm">
                                <span class="font-medium truncate pr-4">{{ file.name }}</span>
                                <button type="button" @click="removeFile(idx)" class="text-amber-600 hover:text-amber-900 shrink-0">
                                    <X class="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
        
        <DialogFooter class="p-4 bg-white border-t border-slate-200 grid grid-cols-2 gap-2">
            <Button type="button" variant="outline" @click="emrModal.show = false" :disabled="loading.submit" class="rounded-none uppercase tracking-widest text-xs font-bold w-full">
                Batal
            </Button>
            <Button type="submit" form="emrForm" :disabled="loading.submit" class="w-full rounded-none font-bold uppercase tracking-widest text-xs bg-teal-600 hover:bg-teal-700 text-white">
                <Loader2 v-if="loading.submit" class="h-4 w-4 animate-spin mr-2" />
                <span v-else>Simpan EMR</span>
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Global Notification -->
    <Dialog :open="notification.show" @update:open="notification.show = $event">
      <DialogContent class="sm:max-w-[400px] rounded-none p-0 overflow-hidden border-t-4" :class="notification.type === 'success' ? 'border-t-teal-500' : 'border-t-red-500'">
        <div class="p-6 text-center space-y-4">
            <div class="h-16 w-16 rounded-full flex items-center justify-center mx-auto border" :class="notification.type === 'success' ? 'bg-teal-50 text-teal-500 border-teal-100' : 'bg-red-50 text-red-500 border-red-100'">
                <Stethoscope v-if="notification.type === 'success'" class="h-8 w-8" />
                <X v-else class="h-8 w-8" />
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
