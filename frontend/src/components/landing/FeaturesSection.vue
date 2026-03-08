<script setup>
import { HeartPulse, Stethoscope, Calendar, FileText, Pill, CreditCard } from 'lucide-vue-next';

const features = [
  { 
    title: 'Manajemen Pasien', 
    desc: 'Sentralisasi data pasien, riwayat alergi, dan rekam medis elektronik (EMR) dengan keamanan tingkat tinggi yang sesuai standar HIPAA.', 
    icon: HeartPulse,
    color: 'text-rose-500',
    bg: 'bg-rose-50'
  },
  { 
    title: 'Manajemen Dokter', 
    desc: 'Atur shift, jadwal praktek, dan pantau performa aktivitas harian seluruh tenaga medis secara terpusat dan tanpa miskomunikasi.', 
    icon: Stethoscope,
    color: 'text-indigo-500',
    bg: 'bg-indigo-50'
  },
  { 
    title: 'Sistem Janji Temu', 
    desc: 'Portal reservasi online terintegrasi agar pasien dapat memesan jadwal secara mandiri tanpa antrean panjang di fasilitas kesehatan.', 
    icon: Calendar,
    color: 'text-amber-500',
    bg: 'bg-amber-50'
  },
  { 
    title: 'Rekam Medis Cerdas', 
    desc: 'Pembuatan rekam medis elektronik real-time dengan asisten pelengkapan otomatis ICD-10 untuk diagnosis cepat & akurat.', 
    icon: FileText,
    color: 'text-emerald-500',
    bg: 'bg-emerald-50'
  },
  { 
    title: 'Manajemen Farmasi', 
    desc: 'Sistem inventaris obat waktu nyata. Pantau persediaan, notifikasi expiring date, dan integrasi langsung dengan peresepan dokter.', 
    icon: Pill,
    color: 'text-cyan-500',
    bg: 'bg-cyan-50'
  },
  { 
    title: 'Tagihan & Asuransi', 
    desc: 'Otomatisasi kalkulasi biaya berobat, dukungan multi-pembayaran langsung, serta sinkronisasi klaim asuransi (BPJS).', 
    icon: CreditCard,
    color: 'text-violet-500',
    bg: 'bg-violet-50'
  },
];
</script>

<template>
  <section id="features" class="py-24 bg-white relative overflow-hidden">
    <!-- Decorative background elements -->
    <div class="absolute top-0 right-0 w-96 h-96 bg-teal-50 rounded-full blur-3xl opacity-50 -translate-y-1/2 translate-x-1/2"></div>
    <div class="absolute bottom-0 left-0 w-96 h-96 bg-cyan-50 rounded-full blur-3xl opacity-50 translate-y-1/2 -translate-x-1/2"></div>
    
    <div class="container mx-auto px-4 max-w-7xl relative z-10">
      <div class="text-center mb-20 max-w-3xl mx-auto">
        <h2 class="text-3xl md:text-5xl font-extrabold text-slate-900 mb-6 tracking-tight">
          Satu Platform,<br/>
          <span class="text-transparent bg-clip-text bg-gradient-to-r from-teal-600 to-cyan-500">Solusi Menyeluruh</span>
        </h2>
        <p class="text-lg md:text-xl text-slate-600">Sistem manajemen Rumah Sakit modern yang didesain memprioritaskan efisiensi operasional dan kualitas pelayanan perawat maupun dokter Anda.</p>
      </div>
      
      <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-8 gap-y-12">
        <div v-for="feat in features" :key="feat.title" 
             class="group relative bg-white border border-slate-100 p-8 rounded-3xl hover:border-teal-100 hover:shadow-2xl hover:shadow-teal-900/5 transition-all duration-300 hover:-translate-y-1">
            
            <!-- Hover Gradient Background -->
            <div class="absolute inset-0 bg-gradient-to-b from-white to-slate-50/50 rounded-3xl z-0 pointer-events-none group-hover:to-teal-50/20 transition-colors"></div>
            
            <div class="relative z-10">
              <div :class="['w-14 h-14 rounded-2xl flex items-center justify-center mb-6 shadow-sm transition-transform duration-300 group-hover:scale-110', feat.bg, feat.color]">
                <component :is="feat.icon" class="w-7 h-7" />
              </div>
              <h3 class="text-xl font-bold text-slate-900 mb-3 tracking-tight">{{ feat.title }}</h3>
              <p class="text-slate-600 leading-relaxed font-medium text-[15px]">{{ feat.desc }}</p>
            </div>
            
            <!-- Decorative corner accent -->
            <div class="absolute top-0 right-0 w-24 h-24 bg-gradient-to-br from-transparent to-black opacity-0 group-hover:opacity-[0.02] rounded-bl-full transition-opacity pointer-events-none"></div>
        </div>
      </div>
    </div>
  </section>
</template>
