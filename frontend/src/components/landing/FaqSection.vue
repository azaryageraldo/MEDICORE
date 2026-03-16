<script setup>
import { ref } from 'vue';
import { ChevronDown } from 'lucide-vue-next';

// Data FAQ
const faqs = [
  {
    q: 'Berapa lama proses implementasi sistem di Rumah Sakit?',
    a: 'Waktu implementasi bervariasi tergantung skala rumah sakit Anda. Secara rata-rata, instalasi standar membutuhkan waktu 2-4 minggu termasuk migrasi data, setup jaringan, dan pelatihan ke seluruh tenaga medis/operasional.'
  },
  {
    q: 'Apakah modul bisa ditambahkan secara terpisah?',
    a: 'Tidak, kami menyediakan solusi All-In-One di mana Anda mendapatkan akses penuh ke seluruh ekosistem modul (termasuk SIMRS, EMR, Farmasi, dan Kasir). Tidak ada biaya tambahan per modul layaknya sistem manajemen lawas.'
  },
  {
    q: 'Apakah data medis rekam pasien tersimpan dengan aman?',
    a: 'Sangat aman. Sistem Medicore telah mematuhi protokol regulasi kesehatan dan enkripsi lapis ganda berlapis standar bank. Kami melakukan penyandian agar data riwayat tidak bisa diintip dan memberikan fasilitas pencadangan (backup) rutin di server.'
  },
  {
    q: 'Bisakah sistem diintegrasikan dengan asuransi swasta atau BPJS?',
    a: 'Tentu saja! Keunggulan dari software kami adalah kemampuannya menampung API Bridging untuk sinkronisasi klaim tagihan terpusat dengan server V-Claim BPJS Kesehatan RI dan berbagai mitra perusahaan asuransi lainnya di Indonesia.'
  },
  {
    q: 'Bagaimana dukungan pemeliharaan dan IT Support setelah instalasi?',
    a: 'Sistem langganan "All-in-One" sudah mencakup pendampingan teknis gratis jarak jauh tanpa batas dan juga update server maupun perbaikan software otomatis sehingga sistem Rumah Sakit Anda tidak pernah ketinggalan zaman.'
  }
];

const openIndex = ref(0); // Buka Tab Pertama secara default

const toggleFaq = (index) => {
  openIndex.value = openIndex.value === index ? null : index;
};
</script>

<template>
  <section id="faq" class="py-24 bg-white relative border-t border-slate-100">
    <div class="container mx-auto px-4 max-w-4xl relative z-10">
      <div class="text-center mb-20">
        <h2 class="text-3xl md:text-5xl lg:text-6xl font-extrabold text-slate-900 mb-8 tracking-tighter italic uppercase drop-shadow-sm">
          Pertanyaan <span class="text-transparent bg-clip-text bg-gradient-to-r from-teal-600 to-cyan-500">Populer</span>
        </h2>
        <div class="w-24 h-1.5 bg-teal-500 mx-auto mb-8"></div>
        <p class="text-lg md:text-xl text-slate-600 max-w-2xl mx-auto font-medium">Kami mengumpulkan keraguan populer calon pimpinan klien rumah sakit sebelum mereka beralih dan mencoba sistem kami.</p>
      </div>

      <div class="space-y-6">
        <div v-for="(faq, index) in faqs" :key="index" 
             class="border-2 border-slate-100 rounded-none bg-white overflow-hidden transition-all duration-300 shadow-sm"
             :class="openIndex === index ? 'border-teal-500 shadow-md' : 'hover:border-teal-300 hover:shadow-md'">
          
          <button @click="toggleFaq(index)" 
                  class="w-full flex items-center justify-between p-6 text-left focus:outline-none transition-colors"
                  :class="openIndex === index ? 'bg-teal-50/50' : 'bg-white'">
             <h3 :class="['text-lg md:text-xl font-extrabold tracking-tight pr-6 transition-colors duration-300 uppercase', openIndex === index ? 'text-teal-700' : 'text-slate-800']">
               {{ faq.q }}
             </h3>
             <div :class="['w-10 h-10 shrink-0 flex items-center justify-center border-2 transition-colors duration-300', openIndex === index ? 'border-teal-500 bg-teal-500 text-white' : 'border-slate-200 text-slate-400']">
               <ChevronDown :class="['w-6 h-6 transition-transform duration-300', openIndex === index ? 'rotate-180' : '']" />
             </div>
          </button>
          
          <div v-show="openIndex === index" 
               class="px-6 pb-8 text-slate-600 leading-relaxed font-medium text-[16px] md:text-[17px] border-t-2 border-slate-100 pt-6 bg-white">
            {{ faq.a }}
          </div>
        </div>
      </div>
    </div>
  </section>
</template>
