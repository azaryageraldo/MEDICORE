<script setup>
import { Button } from '@/components/ui/button';
import { ShieldCheck, Activity, Users } from 'lucide-vue-next';
</script>

<template>
  <section id="home" class="relative pt-20 pb-32 md:pt-32 md:pb-40 px-4 overflow-visible bg-slate-50">
    <!-- Background elements -->
    <div class="absolute top-0 right-0 w-2/3 md:w-1/2 h-full bg-gradient-to-bl from-teal-100 to-transparent rounded-bl-[150px] -z-10 opacity-70"></div>
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_top_left,_var(--tw-gradient-stops))] from-teal-50 via-transparent to-transparent"></div>
    
    <div class="container mx-auto max-w-7xl">
      <div class="grid lg:grid-cols-2 gap-16 lg:gap-8 items-center">
        <!-- Text Content -->
        <div class="max-w-2xl">
          <div class="inline-flex items-center rounded-full border border-teal-200 bg-white px-4 py-1.5 text-sm text-teal-700 mb-8 font-semibold shadow-sm">
            <span class="flex h-2 w-2 rounded-full bg-teal-500 mr-3 animate-pulse"></span>
            Sistem Manajemen Klinik & Rumah Sakit #1
          </div>
          
          <h1 class="text-4xl md:text-5xl lg:text-[4rem] font-extrabold tracking-tight text-slate-900 mb-6 leading-[1.2] lg:leading-[1.15]">
            Modernisasi <span class="text-transparent bg-clip-text bg-gradient-to-r from-teal-600 to-cyan-500">Pelayanan Kesehatan</span> Anda
          </h1>
          
          <p class="text-lg md:text-xl text-slate-600 mb-10 leading-relaxed font-medium">
            Tingkatkan efisiensi dan kualitas layanan rumah sakit Anda dengan Medicore. Kelola pasien, dokter, rekam medis, hingga tagihan dalam satu platform awan yang aman dan terintegrasi.
          </p>
          
          <div class="flex flex-col sm:flex-row items-center gap-4">
            <Button size="lg" class="w-full sm:w-auto bg-teal-600 hover:bg-teal-700 text-white shadow-xl shadow-teal-500/30 text-base px-8 py-6 rounded-full font-bold">
              Klaim Demo Gratis
            </Button>
            <Button size="lg" variant="outline" class="w-full sm:w-auto text-slate-700 hover:bg-slate-100 border-slate-200 text-base px-8 py-6 rounded-full font-bold">
              Pelajari Lebih Lanjut
            </Button>
          </div>
          
          <!-- Trust Indicators -->
          <div class="mt-12 flex flex-wrap items-center gap-6 text-sm font-semibold text-slate-500">
            <div class="flex items-center gap-2">
              <ShieldCheck class="w-5 h-5 text-teal-600" />
              Keamanan Data Enkripsi
            </div>
            <div class="flex items-center gap-2">
              <Activity class="w-5 h-5 text-teal-600" />
              Akses Real-time 24/7
            </div>
          </div>
        </div>

        <!-- Animation / Image Side -->
        <div class="relative lg:ml-10 mt-10 lg:mt-0">
          <!-- Main Image wrapper with floating animation -->
          <div class="relative z-10 rounded-2xl md:rounded-[40px] overflow-hidden shadow-2xl shadow-teal-900/10 border-4 md:border-8 border-white animate-float">
            <img src="https://images.unsplash.com/photo-1559839734-2b71ea197ec2?q=80&w=2070&auto=format&fit=crop" alt="Dokter Profesional menggunakan sistem" class="w-full h-auto object-cover max-h-[600px]" />
            <div class="absolute inset-0 bg-gradient-to-t from-teal-900/60 via-transparent to-transparent"></div>
          </div>
          
          <!-- Floating UI Card 1 (Patients) -->
          <div class="absolute -left-4 md:-left-12 top-1/4 z-20 bg-white p-4 md:p-5 rounded-2xl shadow-xl shadow-slate-200/50 flex items-center gap-4 border border-slate-100 animate-float-delayed">
            <div class="w-12 h-12 rounded-full bg-teal-100 flex items-center justify-center text-teal-600">
              <Users class="w-6 h-6" />
            </div>
            <div>
              <p class="text-[10px] md:text-xs text-slate-500 font-bold uppercase tracking-wider">Pasien Baru</p>
              <p class="text-base md:text-xl font-extrabold text-slate-900">+124 Hari Ini</p>
            </div>
          </div>
          
          <!-- Floating UI Card 2 (Security) -->
          <div class="absolute -right-4 md:-right-8 bottom-1/4 z-20 bg-white p-4 md:p-5 rounded-2xl shadow-xl shadow-slate-200/50 flex items-center gap-4 border border-slate-100 animate-float">
            <div class="w-12 h-12 rounded-full bg-cyan-100 flex items-center justify-center text-cyan-600">
              <ShieldCheck class="w-6 h-6" />
            </div>
            <div>
              <p class="text-[10px] md:text-xs text-slate-500 font-bold uppercase tracking-wider">Status Sistem</p>
              <p class="text-base md:text-xl font-extrabold text-slate-900">100% Terlindungi</p>
            </div>
          </div>
          
          <!-- Background decorative circle -->
          <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[120%] h-[120%] bg-teal-600/5 rounded-full blur-3xl -z-10"></div>
        </div>
      </div>
    </div>
  </section>
</template>

<style scoped>
@keyframes float {
  0%, 100% {
    transform: translateY(0);
  }
  50% {
    transform: translateY(-20px);
  }
}

.animate-float {
  animation: float 6s ease-in-out infinite;
}

.animate-float-delayed {
  animation: float 5s ease-in-out infinite;
  animation-delay: 2.5s;
}
</style>
