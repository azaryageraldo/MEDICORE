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
  <section id="testimonials" class="py-24 bg-slate-50 relative overflow-hidden">
    <div class="container mx-auto px-4 max-w-6xl">
      <div class="text-center mb-16">
        <h2 class="text-3xl md:text-5xl font-extrabold text-slate-900 mb-6 tracking-tight">Kisah Sukses Mitra Kami</h2>
        <p class="text-lg md:text-xl text-slate-600 max-w-2xl mx-auto">Mendengarkan pengalaman terbaik dari pimpinan fasilitas layanan kesehatan terkemuka yang telah menggunakan layanan kami.</p>
      </div>

      <!-- Main Slider Wrapper -->
      <div class="relative bg-transparent max-w-5xl mx-auto flex items-center group">
        
        <!-- Left Button (Chevron) -->
        <button @click="prevTestimonial" 
                class="absolute left-0 z-20 w-12 h-12 bg-slate-200/50 hover:bg-teal-600 text-slate-600 hover:text-white rounded-full flex items-center justify-center transition-all shadow-sm -ml-4 md:-ml-12 focus:outline-none">
          <ChevronLeft class="w-6 h-6" />
        </button>

        <!-- Right Button (Chevron) -->
        <button @click="nextTestimonial" 
                class="absolute right-0 z-20 w-12 h-12 bg-slate-200/50 hover:bg-teal-600 text-slate-600 hover:text-white rounded-full flex items-center justify-center transition-all shadow-sm -mr-4 md:-mr-12 focus:outline-none">
          <ChevronRight class="w-6 h-6" />
        </button>

        <!-- Dynamic Slide Content mimicking reference -->
        <div class="flex-1 px-8 md:px-16 flex flex-col md:flex-row items-center gap-8 md:gap-14 animate-fade-in transition-all duration-300 min-h-[220px]">
          
          <!-- Image Section (Dark Blue Wrapping) -->
          <div class="shrink-0 relative">
             <div class="w-40 h-40 md:w-56 md:h-56 bg-[#0a386e] rounded-2xl md:rounded-3xl overflow-hidden shadow-lg border-2 border-slate-100 flex items-end justify-center">
                 <img :src="testimonials[currentIndex].photo" :alt="testimonials[currentIndex].name" 
                      class="w-full h-full object-cover opacity-90 transition-opacity hover:opacity-100 grayscale hover:grayscale-0" />
             </div>
          </div>

          <!-- Text/Quote Section -->
          <div class="flex-1 text-center md:text-left flex flex-col justify-center gap-6">
              <h3 class="text-2xl md:text-3xl font-medium text-slate-700 leading-snug">
                "{{ testimonials[currentIndex].quote }}"
              </h3>
              
              <div class="space-y-1">
                <p class="text-lg font-bold text-slate-900 tracking-wide">{{ testimonials[currentIndex].name }}</p>
                <p class="text-teal-500 font-bold text-sm uppercase tracking-wider">{{ testimonials[currentIndex].position }}</p>
              </div>
          </div>
          
        </div>
      </div>

      <!-- Navigation Dots -->
      <div class="flex items-center justify-center gap-3 mt-14">
        <button 
          v-for="(_, index) in testimonials" 
          :key="index"
          @click="goTo(index)"
          :class="[
            'rounded-full transition-all duration-300 border-2',
            currentIndex === index ? 'bg-slate-800 border-slate-800 w-3 h-3' : 'bg-transparent border-slate-400 w-3 h-3 hover:bg-slate-300'
          ]"
          aria-label="View testimonial"
        ></button>
      </div>

    </div>
  </section>
</template>

<style scoped>
.animate-fade-in {
  animation: fadeIn 0.5s ease-out;
}

@keyframes fadeIn {
  0% { opacity: 0; transform: scale(0.98); }
  100% { opacity: 1; transform: scale(1); }
}
</style>
