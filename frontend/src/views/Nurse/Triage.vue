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
import { Edit, HeartPulse, Thermometer, User, ClipboardList, CheckCircle2, AlertCircle, Loader2, ThermometerSun, Heart } from "lucide-vue-next";
import api from '@/services/api';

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
const statusFilter = ref('all');

// Notification Modal State
const notification = ref({ show: false, type: 'success', title: '', message: '' });
const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
};

// Modals State
const showTriageModal = ref(false);
const currentAppointment = ref(null);

const form = ref({
    appointment_id: '',
    blood_pressure: '',
    temperature: '',
    heart_rate: '',
    complaint: ''
});

const fetchAppointments = async (page = 1) => {
    isLoading.value = true;
    try {
        let url = `/nurse/triages?page=${page}&search=${searchQuery.value}`;
        if (statusFilter.value !== 'all') {
            url += `&status=${statusFilter.value}`;
        }
        const response = await api.get(url);
        appointments.value = response.data.data;
        pagination.value = {
            currentPage: response.data.current_page,
            lastPage: response.data.last_page,
            total: response.data.total,
            perPage: response.data.per_page
        };
    } catch (error) {
        console.error("Gagal memuat data triage:", error);
        showNotification('error', 'Gagal', 'Gagal memuat data dari server.');
    } finally {
        isLoading.value = false;
    }
};

onMounted(() => fetchAppointments());

const handleSearch = () => {
    fetchAppointments(1);
};

const openTriageModal = (appointment) => {
    currentAppointment.value = appointment;
    const triage = appointment.triage;
    
    form.value = {
        appointment_id: appointment.id,
        blood_pressure: triage?.blood_pressure || '',
        temperature: triage?.temperature || '',
        heart_rate: triage?.heart_rate || '',
        complaint: triage?.complaint || appointment.complaint || ''
    };
    
    showTriageModal.value = true;
};

const submitTriage = async () => {
    isSubmitting.value = true;
    try {
        await api.post('/nurse/triages', form.value);
        showTriageModal.value = false;
        showNotification('success', 'Berhasil', 'Data Triage berhasil disimpan.');
        fetchAppointments(pagination.value.currentPage);
    } catch (error) {
        showNotification('error', 'Gagal Menyimpan', error.response?.data?.message || 'Mohon periksa kembali form.');
    } finally {
        isSubmitting.value = false;
    }
};

const columns = [
    {
        accessorKey: 'queue_number',
        header: 'No. Antrian',
        cell: ({ row }) => h('div', { class: 'font-black text-indigo-700 bg-indigo-50/50 px-3 py-2 inline-block' }, row.original.queue_number)
    },
    {
        accessorKey: 'patient',
        header: 'Pasien',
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
        header: 'Dokter Tujuan',
        cell: ({ row }) => h('span', { class: 'text-sm font-bold text-slate-600' }, row.original.doctor?.name || '-')
    },
    {
        accessorKey: 'status',
        header: 'Status Triage',
        cell: ({ row }) => {
            const isDone = !!row.original.triage;
            return h('span', { 
                class: `inline-flex items-center gap-1.5 px-2.5 py-1 text-[10px] font-black uppercase tracking-widest ${
                    isDone ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'
                }` 
            }, [
                h(isDone ? CheckCircle2 : AlertCircle, { class: 'h-3 w-3' }),
                isDone ? 'Selesai' : 'Belum'
            ])
        }
    },
    {
        id: 'actions',
        header: () => h('div', { class: 'text-right' }, 'Aksi'),
        cell: ({ row }) => {
            const isDone = !!row.original.triage;
            return h('div', { class: 'flex items-center justify-end gap-2' }, [
                h(Button, { 
                    variant: isDone ? 'outline' : 'default', 
                    size: 'sm', 
                    onClick: () => openTriageModal(row.original), 
                    class: `rounded-none h-8 px-3 text-xs font-bold uppercase tracking-widest ${
                        isDone 
                            ? 'border-slate-200 text-slate-600 hover:text-blue-600 hover:bg-blue-50' 
                            : 'bg-blue-600 hover:bg-blue-700 text-white shadow-sm'
                    }` 
                }, () => [
                    h(isDone ? Edit : ClipboardList, { class: 'h-3.5 w-3.5 mr-1.5' }),
                    isDone ? 'Edit Triage' : 'Input Triage'
                ])
            ]);
        }
    }
];
</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 rounded-none min-h-screen">
      <!-- Breadcrumb -->
      <Breadcrumb :items="[
        { label: 'Triage / Data Awal' }
      ]" />

      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Triage & Data Awal</h1>
          <p class="text-slate-500 font-medium mt-1">Pemeriksaan tanda vital dan keluhan utama pasien sebelum konsultasi dokter.</p>
        </div>
        <div class="flex flex-wrap gap-3">
          <div class="relative">
             <Input 
                v-model="searchQuery" 
                @keyup.enter="handleSearch"
                placeholder="Cari Nama atau No. RM..." 
                class="w-64 bg-white rounded-none border-slate-300 focus-visible:ring-blue-500"
             />
          </div>
          <Select :model-value="statusFilter" @update:model-value="val => { statusFilter = val; handleSearch(); }">
            <SelectTrigger class="w-[180px] bg-white rounded-none border-slate-300 focus-visible:ring-blue-500">
              <SelectValue placeholder="Semua Status" />
            </SelectTrigger>
            <SelectContent class="rounded-none">
              <SelectItem value="all">Semua Pasien</SelectItem>
              <SelectItem value="pending">Belum Triage</SelectItem>
              <SelectItem value="done">Selesai Triage</SelectItem>
            </SelectContent>
          </Select>
        </div>
      </div>

      <!-- Main Content -->
      <div class="bg-white border border-slate-200 shadow-sm rounded-none">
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

    <!-- Triage Form Modal -->
    <Dialog :open="showTriageModal" @update:open="showTriageModal = $event">
      <DialogContent class="sm:max-w-[700px] rounded-none p-0 overflow-hidden border-t-4 border-t-blue-500">
        <div class="p-6 bg-slate-50 border-b border-slate-100 flex items-start gap-4">
            <div class="h-16 w-16 bg-blue-100 flex items-center justify-center shrink-0 border border-blue-200">
                <ClipboardList class="h-8 w-8 text-blue-600" />
            </div>
            <div>
                <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800">Input Data Triage</DialogTitle>
                <DialogDescription class="text-slate-500 font-bold mt-1 text-sm">
                    Pasien: <span class="text-slate-800">{{ currentAppointment?.patient?.name }}</span>
                    (RM: {{ currentAppointment?.patient?.medical_record_number }})
                </DialogDescription>
            </div>
        </div>
        
        <div class="p-6 max-h-[60vh] overflow-y-auto">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Tanda Vital -->
                <div class="space-y-4">
                    <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-200 pb-2 mb-4">Tanda Vital</h3>
                    
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide flex items-center gap-2">
                            <HeartPulse class="w-4 h-4 text-rose-500" /> Tekanan Darah (mmHg)
                        </Label>
                        <Input v-model="form.blood_pressure" placeholder="Contoh: 120/80" class="rounded-none border-slate-300 focus-visible:ring-blue-500 font-bold text-lg h-12" />
                    </div>
                    
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide flex items-center gap-2">
                            <ThermometerSun class="w-4 h-4 text-amber-500" /> Suhu Tubuh (°C)
                        </Label>
                        <Input v-model="form.temperature" placeholder="Contoh: 36.5" class="rounded-none border-slate-300 focus-visible:ring-blue-500 font-bold text-lg h-12" />
                    </div>
                    
                    <div class="space-y-2">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide flex items-center gap-2">
                            <Heart class="w-4 h-4 text-red-500" /> Nadi / Detak Jantung (bpm)
                        </Label>
                        <Input v-model="form.heart_rate" placeholder="Contoh: 80" class="rounded-none border-slate-300 focus-visible:ring-blue-500 font-bold text-lg h-12" />
                    </div>
                </div>

                <!-- Anamnesis / Keluhan -->
                <div class="space-y-4">
                    <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 border-b border-slate-200 pb-2 mb-4">Anamnesis Dasar</h3>
                    
                    <div class="space-y-2 h-full flex flex-col">
                        <Label class="text-xs font-bold text-slate-700 uppercase tracking-wide">Keluhan Utama</Label>
                        <Textarea 
                            v-model="form.complaint" 
                            placeholder="Tuliskan keluhan utama pasien secara detail..." 
                            class="flex-1 min-h-[220px] rounded-none border-slate-300 focus-visible:ring-blue-500 resize-none p-4" 
                        />
                    </div>
                </div>
            </div>
        </div>

        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200">
            <Button variant="outline" @click="showTriageModal = false" :disabled="isSubmitting" class="rounded-none uppercase tracking-widest text-xs font-bold">Batal</Button>
            <Button @click="submitTriage" :disabled="isSubmitting" class="bg-blue-600 hover:bg-blue-700 text-white rounded-none uppercase tracking-widest text-xs font-bold min-w-[140px]">
                <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin mr-2" />
                <span v-else>Simpan Triage</span>
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  </DashboardLayout>
</template>
