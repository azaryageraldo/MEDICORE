<script setup>
import { ArrowRight, CalendarDays } from 'lucide-vue-next';
</script>

<template>
  <section class="py-24 bg-slate-900 text-white text-center relative overflow-hidden border-t-8 border-teal-500">
      <!-- Subtle dot pattern for modern minimal feel -->
      <div class="absolute inset-0 opacity-10 bg-[radial-gradient(#ffffff_2px,transparent_2px)] [background-size:32px_32px]"></div>
      <!-- Teal Glow -->
      <div class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 w-[800px] h-[300px] bg-teal-600/20 blur-[120px] rounded-full pointer-events-none"></div>

      <div class="container mx-auto px-4 max-w-4xl relative z-10">
        <h2 class="text-3xl md:text-5xl lg:text-6xl font-extrabold mb-8 tracking-tighter italic uppercase drop-shadow-lg text-white">
          Siap Memulai <br/> <span class="text-transparent bg-clip-text bg-gradient-to-r from-teal-400 to-cyan-300">Transformasi Digital?</span>
        </h2>
        <div class="w-24 h-1.5 bg-teal-500 mx-auto mb-10"></div>
        <p class="text-teal-100/80 text-lg md:text-xl mb-14 max-w-2xl mx-auto leading-relaxed font-medium">
          Tingkatkan efisiensi kerja staf, akurasi pendataan medis, dan kepuasan pasien dengan ekosistem manajemen terintegrasi dari Medicore.
        </p>
        
        <div class="flex justify-center">
          <router-link to="/register" class="group flex items-center justify-center gap-4 bg-teal-500 hover:bg-teal-400 text-slate-900 text-lg md:text-xl px-12 py-6 rounded-none font-extrabold uppercase tracking-[0.15em] shadow-[0_0_40px_rgba(20,184,166,0.3)] transition-all duration-300 hover:shadow-[0_0_60px_rgba(20,184,166,0.5)] border-4 border-teal-500 hover:border-teal-400 hover:-translate-y-2 w-full sm:w-auto">
            <span>Mulai Coba Gratis</span>
            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 transition-transform duration-300 group-hover:translate-x-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
          </router-link>
        </div>
      </div>
  </section>
</template>
