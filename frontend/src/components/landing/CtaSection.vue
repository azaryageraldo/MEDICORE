<script setup>
import { ArrowRight, CalendarDays } from 'lucide-vue-next';
</script>

<template>
  <section class="py-24 bg-teal-800 text-white text-center relative overflow-hidden">
      <!-- Subtle dot pattern for modern minimal feel -->
      <div class="absolute inset-0 opacity-10 bg-[radial-gradient(#ffffff_1px,transparent_1px)] [background-size:24px_24px]"></div>

      <div class="container mx-auto px-4 max-w-4xl relative z-10">
        <h2 class="text-3xl md:text-5xl font-extrabold mb-6 tracking-tight">Siap Memulai Transformasi Fasilitas Kesehatan Anda?</h2>
        <p class="text-teal-100 text-lg md:text-xl mb-12 max-w-2xl mx-auto leading-relaxed">
          Tingkatkan efisiensi kerja staf, akurasi pendataan medis, dan kepuasan pasien dengan ekosistem manajemen terintegrasi dari Medicore.
        </p>
        
        <div class="flex flex-col sm:flex-row justify-center items-center gap-4">
          <button class="w-full sm:w-auto flex items-center justify-center gap-3 bg-white text-teal-900 hover:bg-slate-100 text-[17px] px-8 py-4 rounded-xl font-bold shadow-lg transition-transform hover:-translate-y-0.5">
            <span>Mulai Berlangganan</span>
            <ArrowRight class="w-5 h-5" />
          </button>
          <button class="w-full sm:w-auto flex items-center justify-center gap-3 bg-teal-700/50 text-white border border-teal-600 hover:bg-teal-700 text-[17px] px-8 py-4 rounded-xl font-semibold transition-transform hover:-translate-y-0.5">
            <CalendarDays class="w-5 h-5" />
            <span>Jadwalkan Demo Gratis</span>
          </button>
        </div>
      </div>
  </section>
</template>
