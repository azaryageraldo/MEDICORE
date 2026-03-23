<script setup>
import { ref, onMounted, computed, onUnmounted } from 'vue';
import DashboardLayout from '@/layouts/DashboardLayout.vue';
import Breadcrumb from "@/components/layout/Breadcrumb.vue";
import { Button } from "@/components/ui/button";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogTitle } from "@/components/ui/dialog";
import { Users, User, CheckCircle2, UserCheck, Megaphone, Loader2, Clock, AlertCircle } from "lucide-vue-next";
import api from '@/services/api';

const queueList = ref([]);
const loading = ref(false);
const autoRefreshInterval = ref(null);

// Notifications
const notification = ref({ show: false, type: 'success', title: '', message: '' });
const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
};

// Modals
const confirmModal = ref({ show: false, appointment: null, action: '' });
const isSubmitting = ref(false);

const fetchQueue = async () => {
    loading.value = true;
    try {
        const response = await api.get('/doctor/queue');
        queueList.value = response.data;
    } catch (error) {
        showNotification('error', 'Gagal', 'Gagal memuat daftar antrian pasien hari ini.');
    } finally {
        loading.value = false;
    }
};

// Start Auto Refresh every 30 seconds
const startAutoRefresh = () => {
    autoRefreshInterval.value = setInterval(() => {
        fetchQueue();
    }, 30000);
};

const stopAutoRefresh = () => {
    if (autoRefreshInterval.value) {
        clearInterval(autoRefreshInterval.value);
    }
};

onMounted(() => {
    fetchQueue();
    startAutoRefresh();
});

onUnmounted(() => {
    stopAutoRefresh();
});

const currentPatient = computed(() => {
    return queueList.value.find(q => q.status === 'in_progress') || null;
});

const waitingPatients = computed(() => {
    return queueList.value.filter(q => q.status === 'scheduled' || q.status === 'pending');
});

const openConfirmModal = (appointment, action) => {
    confirmModal.value = { show: true, appointment, action };
};

const executeAction = async () => {
    isSubmitting.value = true;
    const { appointment, action } = confirmModal.value;
    
    try {
        if (action === 'call') {
            await api.post(`/doctor/queue/${appointment.id}/call`);
            showNotification('success', 'Berhasil', `Pasien ${appointment.patient?.name} berhasil dipanggil.`);
        } else if (action === 'complete') {
            await api.patch(`/doctor/queue/${appointment.id}/status`, { status: 'completed' });
            showNotification('success', 'Selesai', `Pemeriksaan pasien ${appointment.patient?.name} selesai.`);
        }
        
        confirmModal.value.show = false;
        fetchQueue(); // Refresh queue list
    } catch (error) {
        showNotification('error', 'Gagal', error.response?.data?.message || 'Terjadi kesalahan sistem.');
    } finally {
        isSubmitting.value = false;
    }
};
</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 rounded-none min-h-screen">
      <!-- Breadcrumb -->
      <Breadcrumb :items="[
        { label: 'Antrian Pasien' }
      ]" />

      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Antrian Hari Ini</h1>
          <p class="text-slate-500 font-medium mt-1">Pantau dan panggil pasien Anda secara real-time.</p>
        </div>
        <Button @click="fetchQueue" variant="outline" class="rounded-none border-slate-300 text-slate-600 font-bold uppercase tracking-widest text-xs h-10 flex items-center gap-2">
            <Loader2 v-if="loading" class="h-4 w-4 animate-spin" />
            <Clock v-else class="h-4 w-4" />
            Muat Ulang
        </Button>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mt-6">
        
        <!-- Kolom Kiri: Pasien Saat Ini -->
        <div class="lg:col-span-1 space-y-6">
            <div class="bg-white border-t-4 border-teal-500 shadow-sm p-6 relative overflow-hidden">
                <div class="absolute -right-6 -top-6 text-slate-50 opacity-50 pointer-events-none">
                    <UserCheck class="w-32 h-32" />
                </div>
                
                <h2 class="text-xs font-black text-slate-500 uppercase tracking-widest mb-4 flex items-center gap-2">
                    <span class="relative flex h-3 w-3">
                      <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-teal-400 opacity-75"></span>
                      <span class="relative inline-flex rounded-full h-3 w-3 bg-teal-500"></span>
                    </span>
                    Sedang Diperiksa
                </h2>
                
                <div v-if="currentPatient" class="text-center space-y-6 relative z-10">
                    <div class="inline-flex items-center justify-center w-24 h-24 bg-teal-50 border-2 border-teal-100 rounded-full shadow-inner">
                        <span class="text-4xl font-black text-teal-700">{{ currentPatient.queue_number }}</span>
                    </div>
                    
                    <div>
                        <h3 class="text-2xl font-black text-slate-800 uppercase tracking-tight">{{ currentPatient.patient?.name }}</h3>
                        <p class="text-sm font-bold text-slate-500 mt-1">No. RM: <span class="text-slate-700">{{ currentPatient.patient?.medical_record_number }}</span></p>
                    </div>

                    <div class="pt-4 border-t border-slate-100">
                         <Button @click="openConfirmModal(currentPatient, 'complete')" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white rounded-none font-bold uppercase tracking-widest h-12 shadow-md">
                             <CheckCircle2 class="mr-2 h-5 w-5" /> Selesaikan Pemeriksaan
                         </Button>
                    </div>
                </div>
                <div v-else class="text-center py-10 relative z-10">
                    <div class="inline-flex items-center justify-center w-20 h-20 bg-slate-100 rounded-full mb-4">
                        <AlertCircle class="h-8 w-8 text-slate-400" />
                    </div>
                    <p class="text-sm font-bold text-slate-500 uppercase tracking-widest">Belum ada pasien</p>
                    <p class="text-xs text-slate-400 mt-1">Silakan panggil pasien berikutnya dari daftar antrian.</p>
                </div>
            </div>
            
            <!-- Summary Stats -->
            <div class="grid grid-cols-2 gap-4">
                <div class="bg-white p-4 border border-slate-200 text-center shadow-sm">
                    <p class="text-2xl font-black text-teal-600">{{ waitingPatients.length }}</p>
                    <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mt-1">Sisa Antrian</p>
                </div>
                <div class="bg-white p-4 border border-slate-200 text-center shadow-sm">
                    <p class="text-2xl font-black text-slate-700">{{ queueList.length }}</p>
                    <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mt-1">Total Hari Ini</p>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Daftar Antrian -->
        <div class="lg:col-span-2">
            <div class="bg-white border border-slate-200 shadow-sm rounded-none">
                <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                    <h2 class="text-lg font-black text-slate-800 uppercase tracking-tight flex items-center gap-2">
                        <Users class="h-5 w-5 text-slate-500" />
                        Daftar Antrian Menunggu
                    </h2>
                </div>
                
                <div v-if="loading && queueList.length === 0" class="py-20 text-center">
                    <Loader2 class="h-8 w-8 animate-spin text-teal-600 mx-auto mb-4" />
                    <p class="text-sm font-bold text-slate-500 uppercase tracking-widest">Memuat Antrian...</p>
                </div>

                <div v-else-if="waitingPatients.length === 0" class="py-20 text-center">
                    <User class="h-12 w-12 text-slate-300 mx-auto mb-3" />
                    <h3 class="text-lg font-black text-slate-700 uppercase tracking-tight">Antrian Kosong</h3>
                    <p class="text-sm text-slate-500 font-medium mt-1">Semua pasien telah ditangani atau belum ada antrian masuk.</p>
                </div>

                <div v-else class="divide-y divide-slate-100 max-h-[600px] overflow-y-auto">
                    <div v-for="(item, index) in waitingPatients" :key="item.id" 
                         class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:bg-slate-50 transition-colors"
                         :class="index === 0 ? 'bg-amber-50/30' : ''">
                        
                        <div class="flex items-center gap-4">
                            <div class="w-14 h-14 flex flex-col items-center justify-center bg-slate-100 border border-slate-200 shrink-0"
                                 :class="index === 0 ? 'bg-amber-100 border-amber-200' : ''">
                                <span class="text-[10px] font-bold text-slate-500 uppercase tracking-widest leading-none mb-1">No</span>
                                <span class="text-xl font-black text-slate-800 leading-none" :class="index === 0 ? 'text-amber-700' : ''">{{ item.queue_number }}</span>
                            </div>
                            
                            <div>
                                <h4 class="text-base font-black text-slate-800 uppercase tracking-tight">{{ item.patient?.name }}</h4>
                                <div class="flex items-center gap-3 mt-1 text-xs">
                                    <span class="font-bold text-slate-500">RM: {{ item.patient?.medical_record_number }}</span>
                                    <span class="text-slate-300">•</span>
                                    <span class="text-slate-600 truncate max-w-[200px]">{{ item.complaint || 'Tidak ada keluhan tercatat' }}</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="flex items-center justify-end shrink-0">
                            <!-- Hanya tampilkan tombol panggil jika tidak ada pasien yang sedang ditangani, atau antrian ini adalah urutan pertama -->
                            <Button @click="openConfirmModal(item, 'call')" 
                                    :disabled="currentPatient !== null"
                                    :title="currentPatient ? 'Selesaikan pasien saat ini terlebih dahulu' : 'Panggil Pasien'"
                                    class="rounded-none font-bold uppercase tracking-widest text-xs h-10 shadow-sm"
                                    :class="currentPatient ? 'bg-slate-200 text-slate-400 cursor-not-allowed hover:bg-slate-200' : 'bg-teal-600 hover:bg-teal-700 text-white'">
                                <Megaphone class="mr-2 h-4 w-4" /> Panggil
                            </Button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
      </div>
    </div>

    <!-- Confirm Action Modal -->
    <Dialog :open="confirmModal.show" @update:open="confirmModal.show = $event">
      <DialogContent class="sm:max-w-[400px] rounded-none p-0 border-t-4" :class="confirmModal.action === 'complete' ? 'border-t-emerald-500' : 'border-t-teal-500'">
        <div class="p-6 text-center space-y-4">
            <div class="h-16 w-16 rounded-full flex items-center justify-center mx-auto border" :class="confirmModal.action === 'complete' ? 'bg-emerald-50 text-emerald-500 border-emerald-100' : 'bg-teal-50 text-teal-500 border-teal-100'">
                <CheckCircle2 v-if="confirmModal.action === 'complete'" class="h-8 w-8" />
                <Megaphone v-else class="h-8 w-8" />
            </div>
            <DialogTitle class="text-xl font-black uppercase tracking-tight text-slate-800">
                {{ confirmModal.action === 'complete' ? 'Selesaikan Pemeriksaan?' : 'Panggil Pasien?' }}
            </DialogTitle>
            <DialogDescription class="text-slate-600 font-medium">
                {{ confirmModal.action === 'complete' 
                    ? `Selesaikan pemeriksaan untuk pasien ${confirmModal.appointment?.patient?.name}?` 
                    : `Panggil pasien ${confirmModal.appointment?.patient?.name} dengan no antrian ${confirmModal.appointment?.queue_number}?` 
                }}
            </DialogDescription>
        </div>
        <DialogFooter class="p-4 bg-slate-50 border-t border-slate-200 grid grid-cols-2 gap-2">
            <Button variant="outline" @click="confirmModal.show = false" :disabled="isSubmitting" class="rounded-none uppercase tracking-widest text-xs font-bold w-full">Batal</Button>
            <Button @click="executeAction" :disabled="isSubmitting" class="text-white rounded-none uppercase tracking-widest text-xs font-bold w-full" :class="confirmModal.action === 'complete' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-teal-600 hover:bg-teal-700'">
                <Loader2 v-if="isSubmitting" class="h-4 w-4 animate-spin mr-2" />
                <span v-else>Ya, Lanjutkan</span>
            </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>

    <!-- Global Notification Form -->
    <Dialog :open="notification.show" @update:open="notification.show = $event">
      <DialogContent class="sm:max-w-[400px] rounded-none p-0 overflow-hidden" :class="notification.type === 'success' ? 'border-t-4 border-t-teal-500' : 'border-t-4 border-t-red-500'">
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
