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
  <section id="features" class="py-24 bg-slate-50 relative overflow-hidden">
    <!-- Decorative background elements -->
    <div class="absolute top-0 right-0 w-[500px] h-[500px] bg-teal-100/50 rounded-full blur-3xl opacity-50 -translate-y-1/2 translate-x-1/4 pointer-events-none"></div>
    <div class="absolute bottom-0 left-0 w-[500px] h-[500px] bg-cyan-100/50 rounded-full blur-3xl opacity-50 translate-y-1/2 -translate-x-1/4 pointer-events-none"></div>
    
    <div class="container mx-auto px-4 max-w-7xl relative z-10">
      <div class="text-center mb-20 max-w-3xl mx-auto">
        <h2 class="text-3xl md:text-5xl lg:text-6xl font-extrabold text-slate-900 mb-8 tracking-tighter italic uppercase drop-shadow-sm">
          Satu Platform,<br/>
          <span class="text-transparent bg-clip-text bg-gradient-to-r from-teal-600 to-cyan-500">Solusi Menyeluruh</span>
        </h2>
        <div class="w-24 h-1.5 bg-teal-500 mx-auto mb-8"></div>
        <p class="text-lg md:text-xl text-slate-600 font-medium">
          Sistem manajemen Rumah Sakit modern yang didesain memprioritaskan efisiensi operasional dan kualitas pelayanan perawat maupun dokter Anda.
        </p>
      </div>
      
      <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8 md:gap-10">
        <div v-for="feat in features" :key="feat.title" 
             class="group relative bg-white border-2 border-slate-100 p-10 rounded-none hover:border-teal-500 hover:shadow-[0_20px_50px_-12px_rgba(0,0,0,0.1)] transition-all duration-300 hover:-translate-y-2 overflow-hidden flex flex-col h-full cursor-default">
            
            <!-- Hover Top Accent Line -->
            <div class="absolute top-0 left-0 w-full h-1.5 bg-gradient-to-r from-teal-500 to-cyan-400 transform scale-x-0 group-hover:scale-x-100 transition-transform duration-500 origin-left"></div>
            
            <div class="relative z-10 flex-grow">
              <div :class="['w-16 h-16 rounded-none flex items-center justify-center mb-8 shadow-sm transition-transform duration-300 group-hover:scale-110 border border-slate-100', feat.bg, feat.color]">
                <component :is="feat.icon" class="w-8 h-8" />
              </div>
              <h3 class="text-xl md:text-2xl font-bold text-slate-900 mb-4 tracking-tight group-hover:text-teal-700 transition-colors uppercase">{{ feat.title }}</h3>
              <p class="text-slate-600 leading-relaxed font-medium text-base">{{ feat.desc }}</p>
            </div>
            
            <!-- Restyled bottom accent link -->
            <div class="mt-8 pt-6 border-t border-slate-100 text-teal-600 font-bold text-sm tracking-wider uppercase flex items-center gap-2 opacity-50 group-hover:opacity-100 transition-opacity duration-300">
              Pelajari Modul <span class="group-hover:translate-x-2 transition-transform duration-300">→</span>
            </div>
        </div>
      </div>
    </div>
  </section>
</template>
