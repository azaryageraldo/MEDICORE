<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';

// 5 Data statis testimoni sesuai permintaan
const testimonials = [
  {
    id: 1,
    quote: "Aplikasi Medicore sangat membantu mempermudah proses pendaftaran dan verifikasi keuangan kasir di Klinik kami.",
    name: "dr. Ni Made Rina Adriani",
    position: "PLT. Manager Ops. Niki Diagnostic Center Bali",
    photo: "https://images.unsplash.com/photo-1559839734-2b71ea197ec2?q=80&w=400&h=400&auto=format&fit=crop" // Female Doctor Asian
  },
  {
    id: 2,
    quote: "Transisi sistem rumah sakit ke digital yang paling mulus yang pernah saya alami. Modul rawat jalan dan rekam medis elektronik berjalan sangat lancar tanpa beban.",
    name: "Dr. Budi Santoso, Sp.PD",
    position: "Direktur Utama RSUD Harapan Sehat",
    photo: "https://images.unsplash.com/photo-1612349317150-e413f6a5b16d?q=80&w=400&h=400&auto=format&fit=crop" // Male Doctor Asian
  },
  {
    id: 3,
    quote: "Fitur manajemen farmasi terintegrasi langsung dengan resep dokter membuat stok obat kami lebih presisi. Angka kesalahan input obat menurun drastis hingga 95%.",
    name: "Apt. Clara Widjaya, S.Farm",
    position: "Kepala Instalasi Farmasi EMC Healthcare",
    photo: "https://d1vbn70lmn1nqe.cloudfront.net/prod/wp-content/uploads/2023/02/10043513/menginspirasi-ini-wanita-indonesia-yang-berjasa-di-bidang-kesehatan-halodoc.jpg.webp" // Female Asian professional
  },
  {
    id: 4,
    quote: "Sistem penjadwalan mandiri memudahkan pasien-pasien kami mengatur kunjungannya, yang berdampak pada pelenyapan antrean panjang di ruang lobi.",
    name: "Siska Prameswari",
    position: "Manajer Pelayanan Medis Mitra Keluarga",
    photo: "https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?q=80&w=400&h=400&auto=format&fit=crop" // Female Asian Manager
  },
  {
    id: 5,
    quote: "Dukungan tim instalasi yang sangat kooperatif. Desain responsif ini mampu menangani ribuan transaksi tagihan harian tanpa ada lag sedikit pun. Sungguh luar biasa.",
    name: "drg. Andi Gunawan",
    position: "Kepala Klinik Gigi Sejahtera Utama",
    photo: "https://images.unsplash.com/photo-1622253692010-333f2da6031d?q=80&w=400&h=400&auto=format&fit=crop" // Male Asian Doctor
  }
];

const currentIndex = ref(0);
let intervalId = null;

const nextTestimonial = () => {
  currentIndex.value = (currentIndex.value + 1) % testimonials.length;
};

const prevTestimonial = () => {
  currentIndex.value = (currentIndex.value - 1 + testimonials.length) % testimonials.length;
};

const goTo = (index) => {
  currentIndex.value = index;
};

// Auto slide every 8 seconds
onMounted(() => {
  intervalId = setInterval(nextTestimonial, 8000);
});
onUnmounted(() => {
  clearInterval(intervalId);
});
</script>

<template>
  <section id="testimonials" class="py-24 bg-white relative overflow-hidden border-t border-slate-100">
    <div class="container mx-auto px-4 max-w-7xl">
      <div class="text-center mb-20">
        <h2 class="text-3xl md:text-5xl lg:text-6xl font-extrabold text-slate-900 mb-8 tracking-tighter italic uppercase drop-shadow-sm">
          Kisah Sukses <span class="text-transparent bg-clip-text bg-gradient-to-r from-teal-600 to-cyan-500">Mitra Kami</span>
        </h2>
        <div class="w-24 h-1.5 bg-teal-500 mx-auto mb-8"></div>
        <p class="text-lg md:text-xl text-slate-600 max-w-2xl mx-auto font-medium">
          Mendengarkan pengalaman terbaik dari pimpinan fasilitas layanan kesehatan terkemuka yang telah menggunakan layanan kami.
        </p>
      </div>

      <!-- Main Slider Wrapper -->
      <div class="relative bg-transparent max-w-6xl mx-auto flex items-center group">
        
        <!-- Left Button (Chevron) -->
        <button @click="prevTestimonial" 
                class="absolute left-0 z-20 w-14 h-14 bg-white border-2 border-slate-100 hover:border-teal-500 hover:bg-teal-50 text-slate-600 hover:text-teal-600 rounded-none flex items-center justify-center transition-all shadow-lg -ml-4 md:-ml-7 focus:outline-none">
          <ChevronLeft class="w-8 h-8" />
        </button>

        <!-- Right Button (Chevron) -->
        <button @click="nextTestimonial" 
                class="absolute right-0 z-20 w-14 h-14 bg-white border-2 border-slate-100 hover:border-teal-500 hover:bg-teal-50 text-slate-600 hover:text-teal-600 rounded-none flex items-center justify-center transition-all shadow-lg -mr-4 md:-mr-7 focus:outline-none">
          <ChevronRight class="w-8 h-8" />
        </button>

        <!-- Dynamic Slide Content mimicking reference -->
        <div class="flex-1 px-8 md:px-20 flex flex-col md:flex-row items-center gap-10 md:gap-16 animate-fade-in transition-all duration-300 min-h-[250px] md:min-h-[300px]">
          
          <!-- Image Section (Square Wrapping) -->
          <div class="shrink-0 relative">
             <div class="w-48 h-48 md:w-64 md:h-64 bg-slate-900 rounded-none overflow-hidden shadow-2xl border-4 border-white flex items-center justify-center relative group-hover:-translate-y-2 transition-transform duration-500 z-10">
                 <img :src="testimonials[currentIndex].photo" :alt="testimonials[currentIndex].name" 
                      class="w-full h-full object-cover opacity-90 transition-all duration-500 group-hover:opacity-100 grayscale group-hover:grayscale-0 group-hover:scale-105" />
             </div>
             
             <!-- Decorative Border Accents -->
             <div class="absolute -bottom-4 -right-4 w-24 h-24 border-b-4 border-r-4 border-teal-500 z-0 pointer-events-none transition-transform duration-500 group-hover:translate-x-2 group-hover:translate-y-2"></div>
             <div class="absolute -top-4 -left-4 w-24 h-24 border-t-4 border-l-4 border-teal-500 z-0 pointer-events-none transition-transform duration-500 group-hover:-translate-x-2 group-hover:-translate-y-2"></div>
          </div>

          <!-- Text/Quote Section -->
          <div class="flex-1 text-center md:text-left flex flex-col justify-center gap-8 relative mt-8 md:mt-0">
              <div class="absolute -top-12 -left-8 text-9xl text-slate-100 font-serif opacity-50 z-0 select-none">"</div>
              
              <h3 class="text-2xl md:text-3xl lg:text-4xl font-extrabold text-slate-800 leading-tight relative z-10 italic">
                "{{ testimonials[currentIndex].quote }}"
              </h3>
              
              <div class="space-y-2 relative z-10">
                <p class="text-xl md:text-2xl font-bold text-slate-900 tracking-wider uppercase">{{ testimonials[currentIndex].name }}</p>
                <p class="text-teal-600 font-extrabold text-xs md:text-sm uppercase tracking-[0.2em]">{{ testimonials[currentIndex].position }}</p>
              </div>
          </div>
          
        </div>
      </div>

      <!-- Navigation Dots -->
      <div class="flex items-center justify-center gap-4 mt-20">
        <button 
          v-for="(_, index) in testimonials" 
          :key="index"
          @click="goTo(index)"
          :class="[
            'rounded-none transition-all duration-300',
            currentIndex === index ? 'bg-teal-500 w-12 h-2.5 shadow-md border-b-2 border-teal-700' : 'bg-slate-200 w-6 h-2 hover:bg-slate-300 hover:w-8 border-b-2 border-transparent'
          ]"
          aria-label="View testimonial"
        ></button>
      </div>

    </div>
  </section>
</template>

<style scoped>
.animate-fade-in {
  animation: fadeIn 0.4s ease-out;
}

@keyframes fadeIn {
  0% { opacity: 0; transform: translateY(10px) scale(0.99); }
  100% { opacity: 1; transform: translateY(0) scale(1); }
}
</style>
