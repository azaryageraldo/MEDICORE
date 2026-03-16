<script setup>
import { computed } from 'vue';

const props = defineProps({
  isLoading: {
    type: Boolean,
    default: true
  },
  stats: {
    type: Object,
    default: () => ({ hospitals: 0, doctors: 0, patients: 0 })
  }
});

// Using the provided local public asset paths instead of web URLs!
const dummyLogos = [
  { id: 'd1', name: 'Eka Hospital', logo: '/asset/hospital/Eka_Hospital_logo.png' },
  { id: 'd2', name: 'Hermina', logo: '/asset/hospital/Logo_hermina_padang_baru.png' },
  { id: 'd3', name: 'EMC Healthcare', logo: '/asset/hospital/Logo-Emc-Healthcare-1.png' },
  { id: 'd4', name: 'Mitra Keluarga', logo: '/asset/hospital/Mitra_Keluarga_2014.svg' },
  { id: 'd5', name: 'Siloam Hospitals', logo: '/asset/hospital/Siloam_Hospitals.svg' },
  { id: 'd6', name: 'Kemenkes', logo: '/asset/hospital/logo-new.svg' },
];

const allClients = computed(() => {
  return [...dummyLogos, ...dummyLogos, ...dummyLogos]; // Duplicate thrice for flawless long-scrolling
});
</script>

<template>
  <section class="py-20 bg-white overflow-hidden relative border-t border-slate-100">
    <div class="container mx-auto px-4 text-center mb-16">
      <h2 class="text-sm md:text-base font-bold text-slate-500 uppercase tracking-[0.25em]">
        Dipercaya Oleh Rumah Sakit & Klinik Terkemuka di Indonesia
      </h2>
      <div class="w-16 h-1 bg-teal-500 mx-auto mt-6"></div>
    </div>
    
    <div class="relative w-full overflow-hidden flex whitespace-nowrap group">
      <!-- Gradient masks for smooth fading edges -->
      <div class="absolute left-0 top-0 w-32 md:w-64 h-full bg-gradient-to-r from-white to-transparent z-10 pointer-events-none"></div>
      <div class="absolute right-0 top-0 w-32 md:w-64 h-full bg-gradient-to-l from-white to-transparent z-10 pointer-events-none"></div>
      
      <!-- Track animated RIGHT -->
      <div class="flex marquee-track hover:[animation-play-state:paused] items-center gap-16 md:gap-32 px-8 w-[200%] md:w-[300%]">
        <div v-for="(client, index) in allClients" :key="`${client.id}-${index}`" 
             class="flex-none opacity-40 grayscale hover:opacity-100 hover:grayscale-0 transition-all duration-500 hover:-translate-y-2 cursor-pointer">
          <img :src="client.logo" :alt="client.name" class="h-12 md:h-16 w-auto object-contain max-w-[180px] mix-blend-multiply" />
        </div>
      </div>
    </div>
    
    <div v-if="!isLoading" class="mt-24 container mx-auto px-4">
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6 max-w-6xl mx-auto text-center">
          <div class="bg-white border-2 border-slate-100 p-12 shadow-sm hover:shadow-2xl hover:border-teal-500 transition-all duration-300 group rounded-none">
            <h4 class="text-5xl md:text-7xl font-extrabold text-slate-800 transition-colors">{{ stats.hospitals }}+</h4>
            <p class="text-slate-500 mt-6 font-bold uppercase tracking-wider text-sm group-hover:text-teal-600 transition-colors">Rumah Sakit & Klinik</p>
          </div>
          <div class="bg-white border-2 border-slate-100 p-12 shadow-sm hover:shadow-2xl hover:border-cyan-500 transition-all duration-300 group rounded-none">
            <h4 class="text-5xl md:text-7xl font-extrabold text-slate-800 transition-colors">{{ stats.doctors }}+</h4>
            <p class="text-slate-500 mt-6 font-bold uppercase tracking-wider text-sm group-hover:text-cyan-600 transition-colors">Tenaga Medis Aktif</p>
          </div>
          <div class="bg-white border-2 border-slate-100 p-12 shadow-sm hover:shadow-2xl hover:border-blue-500 transition-all duration-300 group rounded-none">
            <h4 class="text-5xl md:text-7xl font-extrabold text-slate-800 transition-colors">{{ stats.patients.toLocaleString('id-ID') }}+</h4>
            <p class="text-slate-500 mt-6 font-bold uppercase tracking-wider text-sm group-hover:text-blue-600 transition-colors">Pasien Terlayani</p>
          </div>
      </div>
    </div>
  </section>
</template>

<style scoped>
/* Inline styling specific to this component to guarantee robust rendering */
.marquee-track {
  animation: scrollRight 30s linear infinite;
  /* To scroll RIGHT smoothly in infinite loop, we start far left and end at original 0 coordinate */
  transform: translateX(-50%);
}

@keyframes scrollRight {
  0% { transform: translateX(-50%); }
  100% { transform: translateX(0); }
}
</style>
