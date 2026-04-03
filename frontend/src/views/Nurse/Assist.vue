<script setup>
import { ref, onMounted, h } from 'vue';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import Breadcrumb from "@/components/layout/Breadcrumb.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { User, CheckCircle2, Clock, Stethoscope, AlertCircle, Loader2, XCircle, ClipboardEdit, Syringe, MessageSquare } from "lucide-vue-next";
import api from '@/services/api';

const appointments = ref([]);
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
const doctorFilter = ref('all');

// Notification Modal State
const notification = ref({ show: false, type: 'success', title: '', message: '' });
const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
    setTimeout(() => { notification.value.show = false; }, 3000);
};

// Modals State
const showAssistModal = ref(false);
const currentAppointment = ref(null);

const form = ref({
    status: '',
    subjective: '',
    objective: '',
    action_taken: ''
});

const fetchAppointments = async (page = 1) => {
    isLoading.value = true;
    try {
        let url = `/nurse/assist?page=${page}&search=${searchQuery.value}&doctor_id=${doctorFilter.value}`;
        const response = await api.get(url);
        appointments.value = response.data.appointments.data;
        doctors.value = response.data.doctors;
        
        pagination.value = {
            currentPage: response.data.appointments.current_page,
            lastPage: response.data.appointments.last_page,
            total: response.data.appointments.total,
            perPage: response.data.appointments.per_page
        };
    } catch (error) {
        console.error("Gagal memuat data:", error);
        showNotification('error', 'Gagal', 'Tidak dapat mengambil data dari server.');
    } finally {
        isLoading.value = false;
    }
};

onMounted(() => fetchAppointments());

const handleFilterChange = () => {
    fetchAppointments(1);
};

const openAssistModal = (appointment) => {
    currentAppointment.value = appointment;
    const record = appointment.medical_record;
    
    form.value = {
        status: appointment.status,
        subjective: record?.subjective || '',
        objective: record?.objective || '',
        action_taken: record?.action_taken || ''
    };
    
    showAssistModal.value = true;
};

const submitAssist = async () => {
    isSubmitting.value = true;
    try {
        await api.post(`/nurse/assist/${currentAppointment.value.id}`, form.value);
        showAssistModal.value = false;
        showNotification('success', 'Berhasil', 'Status dan tindakan berhasil diperbarui.');
        fetchAppointments(pagination.value.currentPage);
    } catch (error) {
        showNotification('error', 'Gagal Menyimpan', error.response?.data?.message || 'Mohon periksa kembali form.');
    } finally {
        isSubmitting.value = false;
    }
};

const getStatusBadge = (status) => {
    switch (status) {
        case 'scheduled':
        case 'pending': return 'bg-amber-100 text-amber-700 border-amber-200';
        case 'in_progress': return 'bg-blue-100 text-blue-700 border-blue-200';
        case 'completed': return 'bg-emerald-100 text-emerald-700 border-emerald-200';
        case 'cancelled': return 'bg-rose-100 text-rose-700 border-rose-200';
        default: return 'bg-slate-100 text-slate-700 border-slate-200';
    }
};

const getStatusIcon = (status) => {
    switch (status) {
        case 'scheduled':
        case 'pending': return Clock;
        case 'in_progress': return Stethoscope;
        case 'completed': return CheckCircle2;
        case 'cancelled': return XCircle;
        default: return AlertCircle;
    }
};

const columns = [
    {
        accessorKey: 'queue_number',
        header: 'Antrian',
        cell: ({ row }) => h('div', { class: 'text-lg font-black text-indigo-700 bg-indigo-50/50 px-3 py-1 inline-block border border-indigo-100' }, row.original.queue_number)
    },
    {
        accessorKey: 'patient',
        header: 'Biodata Pasien',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-3' }, [
            h('div', { class: 'h-10 w-10 bg-blue-50 border border-blue-100 flex items-center justify-center shrink-0' }, [
                h(User, { class: 'h-5 w-5 text-blue-600' })
            ]),
            h('div', {}, [
                h('p', { class: 'text-sm font-black text-slate-800 uppercase' }, row.original.patient?.name || '-'),
                h('p', { class: 'text-[11px] font-bold text-slate-500 tracking-wider' }, `RM: ${row.original.patient?.medical_record_number || '-'}`)
            ])
        ])
    },
    {
        accessorKey: 'doctor',
        header: 'Dokter',
        cell: ({ row }) => h('span', { class: 'text-sm font-bold text-slate-600' }, row.original.doctor?.name || '-')
    },
    {
        accessorKey: 'status',
        header: 'Status Terkini',
        cell: ({ row }) => h('span', { class: `inline-flex items-center gap-1.5 px-2.5 py-1 text-[10px] font-black uppercase tracking-widest border shadow-sm ${getStatusBadge(row.original.status)}` }, [
            h(getStatusIcon(row.original.status), { class: 'h-3 w-3' }),
            ` ${['pending', 'scheduled'].includes(row.original.status) ? 'Menunggu' : row.original.status === 'in_progress' ? 'Diperiksa' : row.original.status === 'completed' ? 'Selesai' : 'Dibatalkan'}`
        ])
    },
    {
        id: 'actions',
        header: () => h('div', { class: 'text-right' }, 'Asistensi'),
        cell: ({ row }) => h('div', { class: 'flex items-center justify-end gap-2' }, [
            h(Button, { 
                size: 'sm', 
                onClick: () => openAssistModal(row.original), 
                class: 'bg-emerald-600 hover:bg-emerald-700 text-white rounded-none h-8 px-3 text-xs font-bold uppercase tracking-widest shadow-sm'
            }, () => [
                h(ClipboardEdit, { class: 'h-3.5 w-3.5 mr-1.5' }),
                'Input Tindakan'
            ])
        ])
    }
];
</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 rounded-none min-h-screen relative">
      
      <!-- Toast Notification (Floating) -->
      <div v-if="notification.show" class="fixed top-4 right-4 z-50 animate-in slide-in-from-top-5 fade-in duration-300">
        <div :class="[
            'px-6 py-4 shadow-lg border-l-4 flex items-start gap-3',
            notification.type === 'success' ? 'bg-white border-emerald-500' : 'bg-white border-red-500'
        ]">
            <CheckCircle2 v-if="notification.type === 'success'" class="h-6 w-6 text-emerald-500 shrink-0" />
            <AlertCircle v-else class="h-6 w-6 text-red-500 shrink-0" />
            <div>
                <h4 class="text-sm font-black text-slate-800 uppercase tracking-wide">{{ notification.title }}</h4>
                <p class="text-xs font-medium text-slate-500 mt-0.5">{{ notification.message }}</p>
            </div>
        </div>
      </div>

      <!-- Breadcrumb -->
      <Breadcrumb :items="[
        { label: 'Assist Dokter' }
      ]" />

      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Asistensi Dokter</h1>
          <p class="text-slate-500 font-medium mt-1">Ubah status antrian dan input tindakan awal pada rekam medis pasien.</p>
        </div>
        <div class="flex flex-wrap gap-3">
          <div class="relative">
             <Input 
                v-model="searchQuery" 
                @keyup.enter="handleFilterChange"
                placeholder="Cari Nama / No. RM..." 
                class="w-56 bg-white rounded-none border-slate-300 focus-visible:ring-emerald-500 h-10"
             />
          </div>
          
          <Select :model-value="doctorFilter" @update:model-value="val => { doctorFilter = val; handleFilterChange(); }">
            <SelectTrigger class="w-[200px] bg-white rounded-none border-slate-300 focus-visible:ring-emerald-500 h-10">
              <SelectValue placeholder="Pilih Dokter" />
            </SelectTrigger>
            <SelectContent class="rounded-none">
              <SelectItem value="all">Semua Dokter</SelectItem>
              <SelectItem v-for="doc in doctors" :key="doc.id" :value="doc.id.toString()">
                Dr. {{ doc.name }}
              </SelectItem>
            </SelectContent>
          </Select>
        </div>
      </div>

      <!-- Main Content -->
      <div class="bg-white border border-slate-200 shadow-sm">
        <DataTable 
          :data="appointments"
          :columns="columns"
          :loading="isLoading"
          :pagination="{
            currentPage: pagination.currentPage,
            totalPages: pagination.lastPage
          }"
          @page-change="fetchAppointments"
        />
      </div>
    </div>

    <!-- Assist Form Modal -->
    <Dialog :open="showAssistModal" @update:open="showAssistModal = $event">
      <DialogContent class="sm:max-w-[700px] rounded-none p-0 overflow-hidden border-t-4 border-t-emerald-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100 flex items-start gap-4">
            <div class="h-16 w-16 bg-emerald-100 flex items-center justify-center shrink-0 border border-emerald-200">
                <Stethoscope class="h-8 w-8 text-emerald-600" />
            </div>
            <div class="flex-1">
                <div class="flex justify-between items-start">
                    <div>
                        <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800">Tindakan Awal & Status</DialogTitle>
                        <DialogDescription class="text-slate-500 font-bold mt-1 text-sm">
                            Pasien: <span class="text-slate-800">{{ currentAppointment?.patient?.name }}</span>
                        </DialogDescription>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="p-6 max-h-[60vh] overflow-y-auto">
            <div class="grid grid-cols-1 gap-6">
                <!-- Ubah Status -->
                <div class="space-y-2">
                    <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Status Pasien Saat Ini</Label>
                    <Select :model-value="form.status" @update:model-value="val => form.status = val">
                        <SelectTrigger class="w-full bg-white rounded-none border-slate-300 focus-visible:ring-emerald-500 font-bold h-12">
                            <SelectValue placeholder="Pilih Status" />
                        </SelectTrigger>
                        <SelectContent class="rounded-none">
                            <SelectItem value="pending">Menunggu / Pending</SelectItem>
                            <SelectItem value="scheduled">Terjadwal</SelectItem>
                            <SelectItem value="in_progress">Sedang Diperiksa</SelectItem>
                            <SelectItem value="completed">Selesai</SelectItem>
                            <SelectItem value="cancelled">Dibatalkan</SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-2 h-full flex flex-col">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide flex items-center gap-2">
                            <MessageSquare class="w-4 h-4 text-blue-500" /> Subjective (S)
                        </Label>
                        <Textarea 
                            v-model="form.subjective" 
                            placeholder="Keluhan subjektif pasien / Anamnesis lanjutan..." 
                            class="flex-1 min-h-[120px] rounded-none border-slate-300 focus-visible:ring-emerald-500 resize-none" 
                        />
                    </div>
                    <div class="space-y-2 h-full flex flex-col">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide flex items-center gap-2">
                            <Stethoscope class="w-4 h-4 text-amber-500" /> Objective (O)
                        </Label>
                        <Textarea 
                            v-model="form.objective" 
                            placeholder="Observasi objektif / Pemeriksaan fisik awal..." 
                            class="flex-1 min-h-[120px] rounded-none border-slate-300 focus-visible:ring-emerald-500 resize-none" 
                        />
                    </div>
                </div>

                <div class="space-y-2">
                    <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide flex items-center gap-2">
                        <Syringe class="w-4 h-4 text-emerald-500" /> Tindakan Awal Perawat
                    </Label>
                    <Textarea 
                        v-model="form.action_taken" 
                        placeholder="Contoh: Pembersihan luka, Pemberian oksigen, dll..." 
                        class="min-h-[100px] rounded-none border-slate-300 focus-visible:ring-emerald-500 resize-none" 
                    />
                </div>
            </div>
        </div>

        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
            <Button variant="outline" @click="showAssistModal = false" :disabled="isSubmitting" class="rounded-none uppercase tracking-widest text-xs font-bold">Batal</Button>
            <Button @click="submitAssist" :disabled="isSubmitting" class="bg-emerald-600 hover:bg-emerald-700 text-white rounded-none uppercase tracking-widest text-xs font-bold min-w-[160px]">
                <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin mr-2" />
                <span v-else>Simpan Perubahan</span>
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  </DashboardLayout>
</template>
