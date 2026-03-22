<script setup>
import { ref, onMounted, computed, h, watch } from 'vue';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import Breadcrumb from "@/components/layout/Breadcrumb.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { Plus, Edit, Trash2, Eye, User, CalendarDays, CheckCircle2, XCircle, Loader2, Activity, FileText, Stethoscope, Paperclip, Clock } from "lucide-vue-next";
import api from '@/services/api';

const records = ref([]);
const patients = ref([]);
const doctors = ref([]);
const appointments = ref([]);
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
};

// Modals State
const showCreateModal = ref(false);
const showEditModal = ref(false);
const showDeleteModal = ref(false);
const showDetailModal = ref(false);

const currentRecord = ref(null);

const form = ref({
    patient_id: '',
    doctor_id: '',
    appointment_id: '',
    initial_complaint: '',
    subjective: '',
    objective: '',
    assessment: '',
    plan: '',
    diagnosis: '',
    icd10_code: '',
    action_taken: '',
    icd9_code: '',
    attachments: null
});

const resetForm = () => {
    form.value = {
        patient_id: '',
        doctor_id: '',
        appointment_id: '',
        initial_complaint: '',
        subjective: '',
        objective: '',
        assessment: '',
        plan: '',
        diagnosis: '',
        icd10_code: '',
        action_taken: '',
        icd9_code: '',
        attachments: null
    };
    // Clear file input visually
    const fileInput = document.getElementById('attachments_input');
    if (fileInput) fileInput.value = '';
};

const handleFileChange = (event) => {
    form.value.attachments = Array.from(event.target.files);
};

const fetchDependencies = async () => {
    try {
        const [patientsRes, doctorsRes, apptRes] = await Promise.all([
            api.get('/admin-hospital/patients?per_page=100'),
            api.get('/admin-hospital/doctors?per_page=100'),
            api.get('/admin-hospital/appointments?per_page=100&status=scheduled') // Assuming we only link to open appts when creating
        ]);
        patients.value = patientsRes.data.data;
        doctors.value = doctorsRes.data.data;
        appointments.value = apptRes.data.data;
    } catch (error) {
        console.error("Gagal memuat data referensi:", error);
    }
};

const fetchRecords = async (page = 1) => {
    isLoading.value = true;
    try {
        const response = await api.get(`/admin-hospital/medical-records?page=${page}&search=${searchQuery.value}`);
        records.value = response.data.data;
        pagination.value = {
            currentPage: response.data.current_page,
            lastPage: response.data.last_page,
            total: response.data.total,
            perPage: response.data.per_page
        };
    } catch (error) {
        console.error("Gagal memuat EMR:", error);
        showNotification('error', 'Gagal', 'Gagal memuat daftar rekam medis.');
    } finally {
        isLoading.value = false;
    }
};

onMounted(() => {
    fetchDependencies();
    fetchRecords();
});

const handleSearch = () => {
    fetchRecords(1);
};

// Helper: Auto-select patient and doctor if appointment is selected
watch(() => form.value.appointment_id, (newVal) => {
    if (newVal) {
        const appt = appointments.value.find(a => a.id.toString() === newVal.toString());
        if (appt) {
            form.value.patient_id = appt.patient_id.toString();
            form.value.doctor_id = appt.doctor_id.toString();
        }
    }
});

const openCreateModal = () => {
    resetForm();
    showCreateModal.value = true;
};

const openEditModal = (record) => {
    currentRecord.value = record;
    form.value = { 
        patient_id: record.patient_id?.toString() || '',
        doctor_id: record.doctor_id?.toString() || '',
        appointment_id: record.appointment_id?.toString() || '',
        initial_complaint: record.initial_complaint || '',
        subjective: record.subjective || '',
        objective: record.objective || '',
        assessment: record.assessment || '',
        plan: record.plan || '',
        diagnosis: record.diagnosis || '',
        icd10_code: record.icd10_code || '',
        action_taken: record.action_taken || '',
        icd9_code: record.icd9_code || '',
        attachments: null
    };
    showEditModal.value = true;
};

const openDeleteModal = (record) => {
    currentRecord.value = record;
    showDeleteModal.value = true;
};

const openDetailModal = (record) => {
    currentRecord.value = record;
    showDetailModal.value = true;
};

const createFormData = () => {
    const formData = new FormData();
    Object.keys(form.value).forEach(key => {
        if (key === 'attachments') {
            if (form.value.attachments) {
                form.value.attachments.forEach(file => {
                    formData.append('attachments[]', file);
                });
            }
        } else {
            formData.append(key, form.value[key] || '');
        }
    });
    return formData;
};

const submitCreate = async () => {
    isSubmitting.value = true;
    try {
        await api.post('/admin-hospital/medical-records', createFormData(), {
            headers: { 'Content-Type': 'multipart/form-data' }
        });
        showCreateModal.value = false;
        showNotification('success', 'Berhasil', 'Rekam Medis (EMR) berhasil disimpan.');
        fetchRecords(1);
    } catch (error) {
        showNotification('error', 'Gagal Simpan', error.response?.data?.message || 'Mohon periksa isian formulir.');
    } finally {
        isSubmitting.value = false;
    }
};

const submitEdit = async () => {
    isSubmitting.value = true;
    try {
        const formData = createFormData();
        // Spoffing PUT method for multipart/form-data in Laravel
        formData.append('_method', 'PUT'); 

        await api.post(`/admin-hospital/medical-records/${currentRecord.value.id}`, formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        });
        showEditModal.value = false;
        showNotification('success', 'Berhasil', 'Data EMR berhasil diperbarui.');
        fetchRecords(pagination.value.currentPage);
    } catch (error) {
        showNotification('error', 'Gagal Edit', error.response?.data?.message || 'Ada masalah saat menghubungi server.');
    } finally {
        isSubmitting.value = false;
    }
};

const submitDelete = async () => {
    isSubmitting.value = true;
    try {
        await api.delete(`/admin-hospital/medical-records/${currentRecord.value.id}`);
        showDeleteModal.value = false;
        showNotification('success', 'Berhasil', 'Rekam medis telah dihapus dari sistem.');
        fetchRecords(pagination.value.currentPage);
    } catch (error) {
        showNotification('error', 'Gagal Hapus', error.response?.data?.message || 'Terjadi kesalahan sistem.');
    } finally {
        isSubmitting.value = false;
    }
};

// DataTable Columns
const columns = [
    {
        accessorKey: 'created_at',
        header: 'Tgl Periksa',
        cell: ({ row }) => {
            const dateStr = new Date(row.original.created_at).toLocaleDateString('id-ID', { year: 'numeric', month: 'short', day: 'numeric' });
            return h('div', { class: 'flex items-center gap-2' }, [
                h(CalendarDays, { class: 'h-4 w-4 text-slate-400' }),
                h('span', { class: 'text-sm font-black text-slate-700' }, dateStr)
            ]);
        }
    },
    {
        accessorKey: 'patient.name',
        header: 'Pasien & RM',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-3' }, [
            h('div', { class: 'h-10 w-10 bg-indigo-50 border border-indigo-100 flex items-center justify-center shrink-0' }, [
                h(User, { class: 'h-5 w-5 text-indigo-600' })
            ]),
            h('div', {}, [
                h('p', { class: 'text-sm font-black text-slate-800 uppercase' }, row.original.patient?.name || 'Unknown'),
                h('p', { class: 'text-[11px] font-bold text-slate-500 tracking-wider' }, `RM: ${row.original.patient?.medical_record_number || '-'}`)
            ])
        ])
    },
    {
        accessorKey: 'doctor.name',
        header: 'Dokter Pemeriksa',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-1.5' }, [
            h(Stethoscope, { class: 'h-3.5 w-3.5 text-slate-400' }),
            h('span', { class: 'text-sm font-bold text-slate-700' }, row.original.doctor?.name || '-')
        ])
    },
    {
        accessorKey: 'diagnosis',
        header: 'Diagnosa (ICD-10)',
        cell: ({ row }) => h('div', {}, [
            h('p', { class: 'text-xs font-bold text-slate-800 line-clamp-1' }, row.original.diagnosis || 'Belum ada diagnosa'),
            row.original.icd10_code 
                ? h('span', { class: 'inline-flex items-center px-1.5 py-0.5 mt-1 text-[9px] font-black uppercase bg-slate-100 text-slate-600 border border-slate-200' }, row.original.icd10_code) 
                : null
        ])
    },
    {
        accessorKey: 'attachments',
        header: 'Lampiran',
        cell: ({ row }) => {
            const count = row.original.attachments ? row.original.attachments.length : 0;
            if(count === 0) return h('span', { class: 'text-xs text-slate-400 italic' }, 'Tidak ada');
            return h('span', { class: 'inline-flex items-center gap-1 px-2 py-1 text-[10px] font-black bg-indigo-50 text-indigo-600 rounded-full border border-indigo-100' }, [
                h(Paperclip, { class: 'h-3 w-3' }), `${count} File`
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
        { label: 'Rekam Medis (EMR)' },
        { label: 'Data Rekam Medis' }
      ]" />

      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Rekam Medis (EMR)</h1>
          <p class="text-slate-500 font-medium mt-1">Kelola data SOAP, diagnosa ICD, tindakan, dan lampiran pasien.</p>
        </div>
        <div class="flex flex-wrap gap-3">
          <div class="relative">
             <Input 
                v-model="searchQuery" 
                @keyup.enter="handleSearch"
                placeholder="Cari Pasien, RM, Dokter..." 
                class="w-64 bg-white rounded-none border-slate-300"
             />
          </div>
          <Button @click="openCreateModal" class="bg-indigo-600 hover:bg-indigo-700 text-white rounded-none font-bold shadow-sm uppercase tracking-widest text-xs flex items-center gap-2">
            <Plus class="h-4 w-4" /> Input EMR Baru
          </Button>
        </div>
      </div>

      <!-- Main Content -->
      <div class="bg-white border border-slate-200 shadow-sm rounded-none">
        <DataTable 
          :data="records"
          :columns="columns"
          :loading="isLoading"
          :pagination="{
            currentPage: pagination.currentPage,
            totalPages: pagination.lastPage
          }"
          @page-change="fetchRecords"
        />
      </div>
    </div>

    <!-- Create Modal -->
    <Dialog :open="showCreateModal" @update:open="showCreateModal = $event">
      <DialogContent class="sm:max-w-[900px] rounded-none p-0 overflow-hidden border-t-4 border-t-indigo-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100">
            <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800 flex items-center gap-2">
                <Activity class="h-5 w-5 text-indigo-600" /> Input Rekam Medis (EMR)
            </DialogTitle>
            <DialogDescription class="text-slate-500 mt-1 font-medium">Catat hasil pemeriksaan pasien secara lengkap (SOAP & ICD).</DialogDescription>
        </div>
        
        <div class="p-6 max-h-[70vh] overflow-y-auto custom-scrollbar">
            <div class="space-y-8">
                <!-- Referensi Info -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 p-4 bg-slate-50 border border-slate-200">
                    <div class="space-y-2 col-span-3">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Pilih Appointment (Antrian Aktif)</Label>
                        <Select :model-value="form.appointment_id" @update:model-value="val => form.appointment_id = val">
                            <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-indigo-500">
                                <SelectValue placeholder="Pilih berdasarkan nomor antrian/jadwal..." />
                            </SelectTrigger>
                            <SelectContent class="rounded-none">
                                <SelectItem v-for="apt in appointments" :key="appt?.id || Math.random()" :value="apt.id.toString()">
                                    {{ new Date(apt.appointment_date).toLocaleDateString('id-ID') }} - Antrian {{ apt.queue_number }} - {{ apt.patient?.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <p class="text-[10px] text-slate-500">*Memilih appointment akan otomatis mengisi pasien dan dokter.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Pasien</Label>
                        <Select :model-value="form.patient_id" @update:model-value="val => form.patient_id = val" :disabled="!!form.appointment_id">
                            <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-indigo-500">
                                <SelectValue placeholder="Pilih Pasien..." />
                            </SelectTrigger>
                            <SelectContent class="rounded-none max-h-[200px]">
                                <SelectItem v-for="pt in patients" :key="pt.id" :value="pt.id.toString()">
                                    {{ pt.name }} (RM: {{ pt.medical_record_number }})
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Dokter Pemeriksa</Label>
                        <Select :model-value="form.doctor_id" @update:model-value="val => form.doctor_id = val" :disabled="!!form.appointment_id">
                            <SelectTrigger class="rounded-none border-slate-300 focus-visible:ring-indigo-500">
                                <SelectValue placeholder="Pilih Dokter..." />
                            </SelectTrigger>
                            <SelectContent class="rounded-none">
                                <SelectItem v-for="doc in doctors" :key="doc.id" :value="doc.id.toString()">
                                    {{ doc.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                <!-- SOAP -->
                <div class="space-y-4">
                    <h3 class="text-xs font-black uppercase tracking-widest text-indigo-600 border-b border-indigo-100 pb-2 mb-4 flex items-center gap-2">
                        <FileText class="h-4 w-4" /> Pemeriksaan Klinis (SOAP)
                    </h3>
                    
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Keluhan Utama (Initial Complaint)</Label>
                        <Input v-model="form.initial_complaint" class="rounded-none border-slate-300 focus-visible:ring-indigo-500" placeholder="Contoh: Demam tinggi 3 hari..." />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Subjective (S)</Label>
                            <textarea v-model="form.subjective" rows="3" class="w-full flex min-h-[80px] rounded-none border border-slate-300 bg-transparent px-3 py-2 text-sm placeholder:text-slate-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500" placeholder="Anamnesis detail..."></textarea>
                        </div>
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Objective (O)</Label>
                            <textarea v-model="form.objective" rows="3" class="w-full flex min-h-[80px] rounded-none border border-slate-300 bg-transparent px-3 py-2 text-sm placeholder:text-slate-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500" placeholder="Pemeriksaan fisik (TTV dll)..."></textarea>
                        </div>
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Assessment (A)</Label>
                            <textarea v-model="form.assessment" rows="3" class="w-full flex min-h-[80px] rounded-none border border-slate-300 bg-transparent px-3 py-2 text-sm placeholder:text-slate-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500" placeholder="Diagnosis banding..."></textarea>
                        </div>
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Plan (P)</Label>
                            <textarea v-model="form.plan" rows="3" class="w-full flex min-h-[80px] rounded-none border border-slate-300 bg-transparent px-3 py-2 text-sm placeholder:text-slate-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500" placeholder="Tatalaksana & Resep..."></textarea>
                        </div>
                    </div>
                </div>

                <!-- ICD Codes -->
                <div class="space-y-4">
                    <h3 class="text-xs font-black uppercase tracking-widest text-indigo-600 border-b border-indigo-100 pb-2 mb-4">Diagnosis & Tindakan (ICD)</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-3 bg-slate-50 p-4 border border-slate-200">
                            <div class="space-y-2">
                                <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Diagnosis Final</Label>
                                <Input v-model="form.diagnosis" class="rounded-none border-slate-300 focus-visible:ring-indigo-500" />
                            </div>
                            <div class="space-y-2">
                                <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Kode ICD-10</Label>
                                <Input v-model="form.icd10_code" placeholder="Misal: A01.0" class="rounded-none border-slate-300 focus-visible:ring-indigo-500 font-mono text-sm" />
                            </div>
                        </div>
                        <div class="space-y-3 bg-slate-50 p-4 border border-slate-200">
                            <div class="space-y-2">
                                <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Tindakan Medis</Label>
                                <Input v-model="form.action_taken" class="rounded-none border-slate-300 focus-visible:ring-indigo-500" />
                            </div>
                            <div class="space-y-2">
                                <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Kode ICD-9</Label>
                                <Input v-model="form.icd9_code" placeholder="Misal: 89.52" class="rounded-none border-slate-300 focus-visible:ring-indigo-500 font-mono text-sm" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Attachments -->
                <div class="space-y-4">
                    <h3 class="text-xs font-black uppercase tracking-widest text-indigo-600 border-b border-indigo-100 pb-2 mb-4">Lampiran Pendukung</h3>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Upload Hasil Lab / Scan / Foto</Label>
                        <Input id="attachments_input" type="file" multiple @change="handleFileChange" accept=".jpg,.jpeg,.png,.pdf" class="rounded-none border-slate-300 file:bg-slate-100 file:border-0 file:mr-4 file:px-4 file:py-2 hover:file:bg-slate-200 cursor-pointer text-sm" />
                        <p class="text-[10px] text-slate-500 font-medium">Bisa memilih banyak file. Format: JPG, PNG, PDF. Max 5MB per file.</p>
                    </div>
                </div>
            </div>
        </div>

        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
            <Button variant="outline" @click="showCreateModal = false" :disabled="isSubmitting" class="rounded-none uppercase tracking-widest text-xs font-bold">Batal</Button>
            <Button @click="submitCreate" :disabled="isSubmitting" class="bg-indigo-600 hover:bg-indigo-700 text-white rounded-none uppercase tracking-widest text-xs font-bold min-w-[120px]">
                <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin mr-2" />
                <span v-else>Simpan EMR</span>
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Edit Modal -->
    <Dialog :open="showEditModal" @update:open="showEditModal = $event">
      <DialogContent class="sm:max-w-[900px] rounded-none p-0 overflow-hidden border-t-4 border-t-amber-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100">
            <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800 flex items-center gap-2">
                <Edit class="h-5 w-5 text-amber-600" /> Edit Rekam Medis (EMR)
            </DialogTitle>
        </div>
        
        <div class="p-6 max-h-[70vh] overflow-y-auto custom-scrollbar">
            <!-- (Sama dengan form Create tapi tanpa pilih pasien/dokter) -->
            <div class="space-y-8">
                <!-- Info Pasien Readonly -->
                <div class="bg-amber-50 border border-amber-200 p-4">
                    <p class="text-xs font-black text-amber-800 uppercase tracking-widest">Pasien: {{ currentRecord?.patient?.name }} (RM: {{ currentRecord?.patient?.medical_record_number }})</p>
                    <p class="text-xs font-bold text-amber-700 mt-1">Diperiksa oleh: {{ currentRecord?.doctor?.name }}</p>
                </div>

                <!-- SOAP -->
                <div class="space-y-4">
                    <h3 class="text-xs font-black uppercase tracking-widest text-amber-600 border-b border-amber-100 pb-2 mb-4">Pemeriksaan Klinis (SOAP)</h3>
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Keluhan Utama</Label>
                        <Input v-model="form.initial_complaint" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Subjective (S)</Label>
                            <textarea v-model="form.subjective" rows="3" class="w-full flex min-h-[80px] rounded-none border border-slate-300 bg-transparent px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500"></textarea>
                        </div>
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Objective (O)</Label>
                            <textarea v-model="form.objective" rows="3" class="w-full flex min-h-[80px] rounded-none border border-slate-300 bg-transparent px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500"></textarea>
                        </div>
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Assessment (A)</Label>
                            <textarea v-model="form.assessment" rows="3" class="w-full flex min-h-[80px] rounded-none border border-slate-300 bg-transparent px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500"></textarea>
                        </div>
                        <div class="space-y-2">
                            <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Plan (P)</Label>
                            <textarea v-model="form.plan" rows="3" class="w-full flex min-h-[80px] rounded-none border border-slate-300 bg-transparent px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500"></textarea>
                        </div>
                    </div>
                </div>

                <!-- ICD Codes -->
                <div class="space-y-4">
                    <h3 class="text-xs font-black uppercase tracking-widest text-amber-600 border-b border-amber-100 pb-2 mb-4">Diagnosis & Tindakan</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-3">
                            <div class="space-y-2">
                                <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Diagnosis Final</Label>
                                <Input v-model="form.diagnosis" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                            </div>
                            <div class="space-y-2">
                                <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Kode ICD-10</Label>
                                <Input v-model="form.icd10_code" class="rounded-none border-slate-300 focus-visible:ring-amber-500 font-mono text-sm" />
                            </div>
                        </div>
                        <div class="space-y-3">
                            <div class="space-y-2">
                                <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Tindakan Medis</Label>
                                <Input v-model="form.action_taken" class="rounded-none border-slate-300 focus-visible:ring-amber-500" />
                            </div>
                            <div class="space-y-2">
                                <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Kode ICD-9</Label>
                                <Input v-model="form.icd9_code" class="rounded-none border-slate-300 focus-visible:ring-amber-500 font-mono text-sm" />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="space-y-4">
                    <h3 class="text-xs font-black uppercase tracking-widest text-amber-600 border-b border-amber-100 pb-2 mb-4">Tambah Lampiran Baru</h3>
                    <Input type="file" multiple @change="handleFileChange" accept=".jpg,.jpeg,.png,.pdf" class="rounded-none border-slate-300 cursor-pointer text-sm" />
                </div>
            </div>
        </div>

        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
            <Button variant="outline" @click="showEditModal = false" :disabled="isSubmitting" class="rounded-none uppercase tracking-widest text-xs font-bold">Batal</Button>
            <Button @click="submitEdit" :disabled="isSubmitting" class="bg-amber-500 hover:bg-amber-600 text-white rounded-none uppercase tracking-widest text-xs font-bold min-w-[120px]">
                <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin mr-2" />
                <span v-else>Update EMR</span>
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
            <DialogTitle class="text-2xl font-black uppercase tracking-tight text-slate-800">Hapus Rekam Medis?</DialogTitle>
            <DialogDescription class="text-slate-500 font-medium">
                Tindakan ini akan menghapus data EMR secara permanen beserta file lampirannya. Lanjutkan?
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
      <DialogContent class="sm:max-w-[800px] rounded-none p-0 overflow-hidden border-t-4 border-t-indigo-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100 flex items-start gap-4">
            <div class="flex-1">
                <div class="flex items-center justify-between">
                    <DialogTitle class="text-2xl font-black uppercase tracking-tight text-slate-800">{{ currentRecord?.patient?.name }}</DialogTitle>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-black uppercase tracking-widest bg-slate-800 text-white">
                        <FileText class="h-4 w-4" /> NO RM: {{ currentRecord?.patient?.medical_record_number }}
                    </span>
                </div>
                <div class="flex flex-wrap gap-4 mt-3">
                    <span class="inline-flex items-center text-xs font-bold text-slate-600">
                        <CalendarDays class="h-4 w-4 mr-1.5 text-slate-400" />
                        {{ currentRecord?.created_at ? new Date(currentRecord.created_at).toLocaleDateString('id-ID', { year:'numeric', month:'long', day:'numeric' }) : '-' }}
                    </span>
                    <span class="inline-flex items-center text-xs font-bold text-slate-600">
                        <Stethoscope class="h-4 w-4 mr-1.5 text-slate-400" />
                        Dr. {{ currentRecord?.doctor?.name }}
                    </span>
                </div>
            </div>
        </div>
        
        <div class="p-6 max-h-[60vh] overflow-y-auto custom-scrollbar space-y-6">
            <!-- Keluhan Utama -->
            <div>
                <h4 class="text-xs font-black text-slate-400 uppercase tracking-widest mb-1">Keluhan Utama</h4>
                <p class="text-sm font-medium text-slate-800 bg-slate-50 p-3 border border-slate-200">{{ currentRecord?.initial_complaint || '-' }}</p>
            </div>

            <!-- SOAP -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <h4 class="text-[10px] font-black text-indigo-500 uppercase tracking-widest bg-indigo-50 px-2 py-1 inline-block mb-2">Subjective (S)</h4>
                    <p class="text-sm text-slate-700 whitespace-pre-wrap">{{ currentRecord?.subjective || '-' }}</p>
                </div>
                <div>
                    <h4 class="text-[10px] font-black text-indigo-500 uppercase tracking-widest bg-indigo-50 px-2 py-1 inline-block mb-2">Objective (O)</h4>
                    <p class="text-sm text-slate-700 whitespace-pre-wrap">{{ currentRecord?.objective || '-' }}</p>
                </div>
                <div>
                    <h4 class="text-[10px] font-black text-indigo-500 uppercase tracking-widest bg-indigo-50 px-2 py-1 inline-block mb-2">Assessment (A)</h4>
                    <p class="text-sm text-slate-700 whitespace-pre-wrap">{{ currentRecord?.assessment || '-' }}</p>
                </div>
                <div>
                    <h4 class="text-[10px] font-black text-indigo-500 uppercase tracking-widest bg-indigo-50 px-2 py-1 inline-block mb-2">Plan (P)</h4>
                    <p class="text-sm text-slate-700 whitespace-pre-wrap">{{ currentRecord?.plan || '-' }}</p>
                </div>
            </div>

            <!-- ICD -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 border-t border-slate-100 pt-6">
                <div>
                    <h4 class="text-xs font-black text-slate-400 uppercase tracking-widest mb-1">Diagnosis Final</h4>
                    <p class="text-sm font-bold text-slate-800 mb-1">{{ currentRecord?.diagnosis || '-' }}</p>
                    <span v-if="currentRecord?.icd10_code" class="inline-block px-2 py-0.5 bg-slate-800 text-white text-[10px] font-mono tracking-widest">ICD-10: {{ currentRecord.icd10_code }}</span>
                </div>
                <div>
                    <h4 class="text-xs font-black text-slate-400 uppercase tracking-widest mb-1">Tindakan Medis</h4>
                    <p class="text-sm font-bold text-slate-800 mb-1">{{ currentRecord?.action_taken || '-' }}</p>
                    <span v-if="currentRecord?.icd9_code" class="inline-block px-2 py-0.5 bg-slate-800 text-white text-[10px] font-mono tracking-widest">ICD-9: {{ currentRecord.icd9_code }}</span>
                </div>
            </div>

            <!-- Attachments -->
            <div class="border-t border-slate-100 pt-6">
                <h4 class="text-xs font-black text-slate-400 uppercase tracking-widest mb-3 flex items-center gap-2">
                    <Paperclip class="h-4 w-4" /> Lampiran / Berkas Medis
                </h4>
                <div v-if="currentRecord?.attachments?.length > 0" class="flex flex-wrap gap-3">
                    <a v-for="att in currentRecord.attachments" :key="att.id" :href="`/storage/${att.file_path}`" target="_blank" 
                       class="flex items-center gap-2 px-3 py-2 border border-slate-200 hover:bg-indigo-50 hover:border-indigo-200 transition-colors group text-sm font-medium text-slate-600">
                        <FileText class="h-4 w-4 text-indigo-400 group-hover:text-indigo-600" />
                        {{ att.file_name }}
                    </a>
                </div>
                <p v-else class="text-sm text-slate-500 italic">Tidak ada lampiran medis.</p>
            </div>

            <!-- Audit Log (Di Siapa yg input) -->
            <div class="bg-slate-50 p-3 flex items-center gap-2 text-[10px] font-bold text-slate-500 uppercase tracking-widest mt-6">
                <Clock class="h-3 w-3" />
                <span>Diinput oleh: {{ currentRecord?.creator?.name || 'Sistem' }}</span>
                <span v-if="currentRecord?.updater?.name" class="ml-4 border-l border-slate-300 pl-4">Terakhir diupdate: {{ currentRecord.updater.name }}</span>
            </div>
        </div>

        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
            <Button @click="showDetailModal = false" class="bg-slate-800 hover:bg-slate-900 text-white rounded-none uppercase tracking-widest text-xs font-bold">Tutup Dokumen</Button>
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
