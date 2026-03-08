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
  <section class="py-16 bg-white border-y border-slate-200 overflow-hidden relative">
    <div class="container mx-auto px-4 text-center mb-10">
      <p class="text-xs md:text-sm font-bold text-slate-400 uppercase tracking-[0.2em]">Dipercaya Oleh Rumah Sakit & Klinik di Indonesia</p>
    </div>
    
    <div class="relative w-full overflow-hidden flex whitespace-nowrap group">
      <!-- Gradient masks for smooth fading edges -->
      <div class="absolute left-0 top-0 w-24 md:w-48 h-full bg-gradient-to-r from-white to-transparent z-10 pointer-events-none"></div>
      <div class="absolute right-0 top-0 w-24 md:w-48 h-full bg-gradient-to-l from-white to-transparent z-10 pointer-events-none"></div>
      
      <!-- Track animated RIGHT -->
      <div class="flex marquee-track hover:[animation-play-state:paused] items-center gap-12 md:gap-24 px-8 w-[200%] md:w-[300%]">
        <div v-for="(client, index) in allClients" :key="`${client.id}-${index}`" 
             class="flex-none opacity-50 grayscale hover:opacity-100 hover:grayscale-0 transition-all duration-300">
          <img :src="client.logo" :alt="client.name" class="h-10 md:h-12 w-auto object-contain max-w-[150px] mix-blend-multiply" />
        </div>
      </div>
    </div>
    
    <div v-if="!isLoading" class="mt-16 container mx-auto px-4">
      <div class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-4xl mx-auto text-center border-t border-slate-100 pt-12">
          <div class="p-4 rounded-2xl hover:bg-slate-50 transition-colors">
            <h4 class="text-4xl md:text-5xl font-extrabold text-transparent bg-clip-text bg-gradient-to-br from-teal-600 to-teal-400">{{ stats.hospitals }}+</h4>
            <p class="text-slate-500 mt-2 font-medium">Rumah Sakit & Klinik</p>
          </div>
          <div class="p-4 rounded-2xl hover:bg-slate-50 transition-colors md:border-x border-slate-100">
            <h4 class="text-4xl md:text-5xl font-extrabold text-transparent bg-clip-text bg-gradient-to-br from-cyan-600 to-cyan-400">{{ stats.doctors }}+</h4>
            <p class="text-slate-500 mt-2 font-medium">Tenaga Medis Aktif</p>
          </div>
          <div class="p-4 rounded-2xl hover:bg-slate-50 transition-colors">
            <h4 class="text-4xl md:text-5xl font-extrabold text-transparent bg-clip-text bg-gradient-to-br from-blue-600 to-blue-400">{{ stats.patients.toLocaleString('id-ID') }}+</h4>
            <p class="text-slate-500 mt-2 font-medium">Pasien Terlayani</p>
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
