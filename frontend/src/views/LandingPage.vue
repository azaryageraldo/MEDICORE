<script setup>
import { ref, onMounted } from 'vue';
import AOS from 'aos';
import 'aos/dist/aos.css';
import Navbar from '@/components/landing/Navbar.vue';
import HeroSection from '@/components/landing/HeroSection.vue';
import DashboardPreview from '@/components/landing/DashboardPreview.vue';
import TrustSection from '@/components/landing/TrustSection.vue';
import FeaturesSection from '@/components/landing/FeaturesSection.vue';
import HowItWorksSection from '@/components/landing/HowItWorksSection.vue';
import PricingSection from '@/components/landing/PricingSection.vue';
import TestimonialSection from '@/components/landing/TestimonialSection.vue';
import FaqSection from '@/components/landing/FaqSection.vue';
import CtaSection from '@/components/landing/CtaSection.vue';
import Footer from '@/components/landing/Footer.vue';

// State for fetched data
const stats = ref({ hospitals: 0, doctors: 0, patients: 0 });
const pricing = ref({});
const trustedClients = ref([]);
const isLoading = ref(true);

// Fetch Data from API
const fetchLandingData = async () => {
  try {
    const response = await fetch('http://localhost:8000/api/landing');
    if (response.ok) {
      const result = await response.json();
      stats.value = result.data.stats;
      pricing.value = result.data.pricing;
      trustedClients.value = result.data.clients;
    }
  } catch (error) {
    console.error('Failed to fetch landing data:', error);
  } finally {
    isLoading.value = false;
  }
};

onMounted(() => {
  fetchLandingData();
  
  // Initialize AOS (Animate on Scroll)
  AOS.init({
    duration: 800,
    easing: 'ease-out-cubic',
    once: true,
    offset: 50,
  });
});
</script>

<template>
  <div class="min-h-screen bg-slate-50 font-sans text-slate-900 scroll-smooth">
    
    <Navbar />

    <div data-aos="fade-up" data-aos-duration="1200">
      <HeroSection />
    </div>

    <div data-aos="fade-up" data-aos-delay="200" data-aos-duration="1200">
      <DashboardPreview />
    </div>

    <div data-aos="fade-up">
      <TrustSection :is-loading="isLoading" :stats="stats" :trusted-clients="trustedClients" />
    </div>

    <div data-aos="fade-up" data-aos-delay="100">
      <FeaturesSection />
    </div>

    <div data-aos="fade-right" data-aos-delay="100">
      <HowItWorksSection />
    </div>

    <div data-aos="fade-left" data-aos-delay="100">
      <PricingSection :is-loading="isLoading" :pricing="pricing" />
    </div>

    <div data-aos="zoom-in" data-aos-delay="100">
      <TestimonialSection />
    </div>

    <div data-aos="fade-up" data-aos-delay="100">
      <FaqSection />
    </div>

    <div data-aos="zoom-in-up" data-aos-delay="100">
      <CtaSection />
    </div>

    <Footer />

  </div>
</template>
