<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { useRouter } from 'vue-router';
import { Button } from '@/components/ui/button';
import { Menu, X } from 'lucide-vue-next';

const isMobileMenuOpen = ref(false);
const router = useRouter();
const isScrolled = ref(false);

const handleScroll = () => {
  isScrolled.value = window.scrollY > 20;
};

const scrollTo = (id, event) => {
  if (event) event.preventDefault();
  isMobileMenuOpen.value = false;
  const element = document.getElementById(id);
  if (element) {
    const y = element.getBoundingClientRect().top + window.scrollY - 80;
    window.scrollTo({ top: y, behavior: 'smooth' });
  }
};

onMounted(() => {
  window.addEventListener('scroll', handleScroll);
  handleScroll(); // Initialize value on mount
});

onUnmounted(() => {
  window.removeEventListener('scroll', handleScroll);
});
</script>

<template>
  <nav :class="[
    'fixed top-0 z-50 w-full transition-all duration-300',
    isScrolled 
      ? 'bg-white/95 backdrop-blur-xl border-b border-slate-200 shadow-[0_4px_30px_rgba(0,0,0,0.05)]' 
      : 'bg-white/10 backdrop-blur-md border-b border-white/20'
  ]">
    <div :class="['container mx-auto flex items-center justify-between px-4 md:px-8 max-w-7xl transition-all duration-300', isScrolled ? 'h-20' : 'h-24']">
      <!-- Logo Target (Always Colored) -->
      <div class="flex items-center cursor-pointer group" @click="(e) => scrollTo('home', e)">
        <img src="/asset/logo.png" alt="Medicore Logo" class="h-12 md:h-16 w-auto object-contain transition-transform duration-300 group-hover:scale-105" />
      </div>
      
      <!-- Desktop Navigation -->
      <div :class="[
        'hidden lg:flex gap-10 text-[15px] font-bold shrink-0 tracking-widest uppercase transition-colors duration-300',
        isScrolled ? 'text-slate-700' : 'text-white drop-shadow-md'
      ]">
        <a href="#home" @click="(e) => scrollTo('home', e)" :class="['relative transition-colors py-2 after:absolute after:bottom-0 after:left-0 after:h-0.5 after:w-0 after:transition-all hover:after:w-full', isScrolled ? 'hover:text-teal-600 after:bg-teal-600' : 'hover:text-teal-300 after:bg-teal-300']">Beranda</a>
        <a href="#features" @click="(e) => scrollTo('features', e)" :class="['relative transition-colors py-2 after:absolute after:bottom-0 after:left-0 after:h-0.5 after:w-0 after:transition-all hover:after:w-full', isScrolled ? 'hover:text-teal-600 after:bg-teal-600' : 'hover:text-teal-300 after:bg-teal-300']">Fitur</a>
        <a href="#how-it-works" @click="(e) => scrollTo('how-it-works', e)" :class="['relative transition-colors py-2 after:absolute after:bottom-0 after:left-0 after:h-0.5 after:w-0 after:transition-all hover:after:w-full', isScrolled ? 'hover:text-teal-600 after:bg-teal-600' : 'hover:text-teal-300 after:bg-teal-300']">Cara Kerja</a>
        <a href="#faq" @click="(e) => scrollTo('faq', e)" :class="['relative transition-colors py-2 after:absolute after:bottom-0 after:left-0 after:h-0.5 after:w-0 after:transition-all hover:after:w-full', isScrolled ? 'hover:text-teal-600 after:bg-teal-600' : 'hover:text-teal-300 after:bg-teal-300']">FAQ</a>
      </div>
      
      <!-- CTA Buttons & Mobile Toggle -->
      <div class="flex items-center gap-4">
        <router-link to="/login" :class="[
          'hidden sm:inline-flex items-center justify-center whitespace-nowrap text-[14px] font-extrabold transition-all focus-visible:outline-none focus-visible:ring-2 disabled:pointer-events-none disabled:opacity-50 h-11 px-6 border-2 rounded-none uppercase tracking-wider',
          isScrolled 
            ? 'text-slate-700 border-slate-300 hover:border-teal-600 hover:text-teal-700 focus-visible:ring-teal-500 hover:bg-slate-50 shadow-sm' 
            : 'text-white border-white/50 hover:border-white hover:bg-white/20 shadow-lg focus-visible:ring-white'
        ]">
          Masuk
        </router-link>
        <router-link to="/register" class="hidden md:inline-flex items-center justify-center bg-teal-600 hover:bg-teal-500 text-white rounded-none font-extrabold text-[14px] h-11 px-7 shadow-lg transition-all hover:-translate-y-0.5 border-2 border-teal-500 uppercase tracking-wider">Coba Gratis</router-link>
        
        <!-- Hamburger Icon -->
        <button @click="isMobileMenuOpen = !isMobileMenuOpen" :class="[
          'lg:hidden p-2 rounded-none border transition-all',
          isScrolled 
            ? 'text-slate-800 hover:text-teal-600 hover:bg-slate-100 border-transparent hover:border-slate-200' 
            : 'text-white hover:bg-white/20 border-transparent hover:border-white/50'
        ]">
          <Menu v-if="!isMobileMenuOpen" class="w-7 h-7" />
          <X v-else class="w-7 h-7" />
        </button>
      </div>
    </div>

    <!-- Mobile Menu Overlay -->
    <div v-show="isMobileMenuOpen" class="lg:hidden absolute top-full left-0 w-full bg-white border-b border-slate-200 shadow-2xl py-6 px-6 flex flex-col gap-2 font-bold text-slate-700 uppercase tracking-wider">
        <a href="#home" @click="(e) => scrollTo('home', e)" class="block text-left text-[16px] py-4 hover:text-teal-600 hover:pl-2 transition-all border-b border-slate-100">Beranda</a>
        <a href="#features" @click="(e) => scrollTo('features', e)" class="block text-left text-[16px] py-4 hover:text-teal-600 hover:pl-2 transition-all border-b border-slate-100">Fitur</a>
        <a href="#how-it-works" @click="(e) => scrollTo('how-it-works', e)" class="block text-left text-[16px] py-4 hover:text-teal-600 hover:pl-2 transition-all border-b border-slate-100">Cara Kerja</a>
        <a href="#faq" @click="(e) => scrollTo('faq', e)" class="block text-left text-[16px] py-4 hover:text-teal-600 hover:pl-2 transition-all">FAQ</a>
        
        <div class="pt-6 flex flex-col gap-4 pb-2">
          <router-link to="/login" class="flex items-center justify-center w-full border-2 border-slate-300 text-slate-700 hover:border-teal-600 hover:text-teal-600 hover:bg-slate-50 h-14 text-[15px] font-extrabold rounded-none transition-all">
            Masuk Dashboard
          </router-link>
          <router-link to="/register" class="flex items-center justify-center w-full bg-teal-600 hover:bg-teal-500 text-white h-14 text-[15px] font-extrabold rounded-none shadow-lg border-2 border-teal-500 transition-all">Coba Gratis</router-link>
        </div>
    </div>
  </nav>
</template>
