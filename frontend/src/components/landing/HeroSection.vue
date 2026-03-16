<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Button } from '@/components/ui/button';
import { ShieldCheck, Activity, Users } from 'lucide-vue-next';

const images = [
  '/asset/hero/bg_1.png',
  '/asset/hero/bg_2.png',
  '/asset/hero/bg_3.png',
  '/asset/hero/bg_4.png',
  '/asset/hero/bg_5.png',
];

const currentImageIndex = ref(0);
let intervalId = null;

onMounted(() => {
  intervalId = setInterval(() => {
    currentImageIndex.value = (currentImageIndex.value + 1) % images.length;
  }, 5000); // Ganti gambar setiap 5 detik
});

onUnmounted(() => {
  if (intervalId) clearInterval(intervalId);
});
</script>

<template>
  <section id="home" class="relative pt-32 pb-40 md:pt-48 md:pb-56 px-4 overflow-hidden flex items-center justify-center min-h-[90vh]">
    <!-- Background Image Carousel -->
    <div class="absolute inset-0 z-0">
      <transition-group name="fade">
        <div 
          v-for="(img, index) in images" 
          :key="img"
          v-show="currentImageIndex === index"
          class="absolute inset-0 w-full h-full"
        >
          <img :src="img" class="w-full h-full object-cover object-center scale-105" alt="Hospital Background" />
        </div>
      </transition-group>
      <!-- Dark overlay for text readability -->
      <div class="absolute inset-0 bg-slate-950/75 mix-blend-multiply transition-opacity duration-1000"></div>
      <div class="absolute inset-0 bg-gradient-to-t from-slate-900 via-slate-900/60 to-transparent"></div>
    </div>
    
    <div class="container relative z-10 mx-auto max-w-5xl text-center">
      <!-- Text Content -->
      <div class="flex flex-col items-center">
        <div class="inline-flex items-center border border-teal-500/30 bg-teal-900/30 backdrop-blur-md px-5 py-2 text-sm text-teal-300 mb-8 font-bold shadow-lg uppercase tracking-widest rounded-none">
          <span class="flex h-2.5 w-2.5 bg-teal-400 mr-3 animate-pulse shadow-[0_0_8px_rgba(45,212,191,0.8)]"></span>
          Sistem Manajemen Klinik & Rumah Sakit #1
        </div>
        
        <h1 class="text-4xl md:text-6xl lg:text-[4.75rem] font-extrabold tracking-tight text-white mb-8 leading-[1.15] drop-shadow-2xl">
          <span class="italic">MODERNISASI <span class="text-transparent bg-clip-text bg-gradient-to-r from-teal-400 to-cyan-300">PELAYANAN KESEHATAN </span> ANDA</span>
        </h1>
        
        <p class="text-lg md:text-2xl text-slate-300 mb-12 leading-relaxed font-medium max-w-3xl drop-shadow-lg mx-auto">
          Tingkatkan efisiensi dan kualitas layanan rumah sakit Anda dengan Medicore. Kelola pasien, dokter, rekam medis, hingga tagihan dalam satu platform awan yang aman dan terintegrasi.
        </p>
        
        <div class="flex flex-col sm:flex-row items-center gap-6 w-full sm:w-auto">
          <Button size="lg" class="w-full sm:w-auto bg-teal-600 hover:bg-teal-700 text-white text-base md:text-lg px-8 md:px-10 py-6 md:py-7 rounded-none font-bold uppercase tracking-wider shadow-[0_0_20px_rgba(13,148,136,0.3)] transition-all hover:shadow-[0_0_30px_rgba(13,148,136,0.5)] border border-teal-500">
            Klaim Demo Gratis
          </Button>
          <Button size="lg" variant="outline" class="w-full sm:w-auto bg-transparent text-white hover:bg-white hover:text-slate-900 border-2 border-white text-base md:text-lg px-8 md:px-10 py-6 md:py-7 rounded-none font-bold uppercase tracking-wider transition-all">
            Pelajari Lebih Lanjut
          </Button>
        </div>
        
        <!-- Trust Indicators -->
        <div class="mt-16 flex flex-wrap items-center justify-center gap-6 md:gap-12 text-xs md:text-sm font-bold text-slate-300 uppercase tracking-widest">
          <div class="flex items-center gap-3 bg-slate-900/40 backdrop-blur-sm px-5 py-3 border border-slate-700/50 rounded-none">
            <ShieldCheck class="w-5 h-5 text-teal-400" />
            Keamanan Data Enkripsi
          </div>
          <div class="flex items-center gap-3 bg-slate-900/40 backdrop-blur-sm px-5 py-3 border border-slate-700/50 rounded-none">
            <Activity class="w-5 h-5 text-teal-400" />
            Akses Real-time 24/7
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 1.5s ease;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
