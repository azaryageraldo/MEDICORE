<script setup>
import DashboardLayout from '@/layouts/DashboardLayout.vue';
import Breadcrumb from '@/components/layout/Breadcrumb.vue';
import { CreditCard, DollarSign, Activity, Users, ArrowUpRight, ArrowDownRight } from 'lucide-vue-next';
</script>

<template>
  <DashboardLayout>
    <div class="space-y-6 pb-12 bg-slate-50 p-6 min-h-screen">
      <!-- Breadcrumb -->
      <Breadcrumb :items="[{ label: 'Panel Kasir' }, { label: 'Dashboard' }]" />

      <!-- Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
        <div>
          <h1 class="text-3xl font-black text-slate-800 uppercase tracking-tight">Dashboard Kasir</h1>
          <p class="text-slate-500 font-medium mt-1">Ringkasan transaksi harian dan total pendapatan.</p>
        </div>
      </div>

      <!-- Stats Cards -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 border border-slate-200 shadow-sm flex flex-col gap-2">
            <div class="flex items-center gap-3">
                <div class="h-10 w-10 bg-teal-50 flex items-center justify-center text-teal-600 border border-teal-100">
                    <DollarSign class="h-5 w-5" />
                </div>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest leading-none">Pendapatan Hari Ini</p>
            </div>
            <p class="text-2xl font-black text-slate-800 mt-2">Rp 0</p>
            <div class="flex items-center gap-1 text-[10px] font-bold text-teal-600">
                <ArrowUpRight class="h-3 w-3" />
                <span>0% dari kemarin</span>
            </div>
        </div>

        <div class="bg-white p-5 border border-slate-200 shadow-sm flex flex-col gap-2">
            <div class="flex items-center gap-3">
                <div class="h-10 w-10 bg-blue-50 flex items-center justify-center text-blue-600 border border-blue-100">
                    <Activity class="h-5 w-5" />
                </div>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest leading-none">Total Transaksi</p>
            </div>
            <p class="text-2xl font-black text-slate-800 mt-2">0</p>
            <div class="flex items-center gap-1 text-[10px] font-bold text-slate-400">
                <span>Hari ini</span>
            </div>
        </div>

        <div class="bg-white p-5 border border-slate-200 shadow-sm flex flex-col gap-2">
            <div class="flex items-center gap-3">
                <div class="h-10 w-10 bg-amber-50 flex items-center justify-center text-amber-600 border border-amber-100">
                    <CreditCard class="h-5 w-5" />
                </div>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest leading-none">Menunggu Pembayaran</p>
            </div>
            <p class="text-2xl font-black text-slate-800 mt-2">0</p>
            <div class="flex items-center gap-1 text-[10px] font-bold text-amber-600">
                <span>Tagihan aktif</span>
            </div>
        </div>

        <div class="bg-white p-5 border border-slate-200 shadow-sm flex flex-col gap-2">
            <div class="flex items-center gap-3">
                <div class="h-10 w-10 bg-slate-900 flex items-center justify-center text-white">
                    <Users class="h-5 w-5" />
                </div>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest leading-none">Pasien Selesai</p>
            </div>
            <p class="text-2xl font-black text-slate-800 mt-2">0</p>
            <div class="flex items-center gap-1 text-[10px] font-bold text-slate-400">
                <span>Hari ini</span>
            </div>
        </div>
      </div>

      <!-- Main Content Area Placeholder -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mt-6">
        <!-- Transaksi Terbaru -->
        <div class="lg:col-span-2 bg-white border border-slate-200 shadow-sm">
            <div class="p-4 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                <h3 class="text-xs font-black text-slate-800 uppercase tracking-widest">Transaksi Terbaru</h3>
                <button class="text-[10px] font-bold text-teal-600 uppercase tracking-widest hover:underline">Lihat Semua</button>
            </div>
            <div class="p-10 flex flex-col items-center justify-center text-center">
                <Activity class="h-12 w-12 text-slate-200 mb-3" />
                <p class="text-slate-500 font-bold text-sm">Belum ada transaksi hari ini</p>
            </div>
        </div>

        <!-- Rekap Pendapatan -->
        <div class="bg-white border border-slate-200 shadow-sm">
            <div class="p-4 border-b border-slate-100 bg-slate-50">
                <h3 class="text-xs font-black text-slate-800 uppercase tracking-widest">Metode Pembayaran</h3>
            </div>
            <div class="p-10 flex flex-col items-center justify-center text-center">
                <CreditCard class="h-12 w-12 text-slate-200 mb-3" />
                <p class="text-slate-500 font-bold text-sm">Data tidak tersedia</p>
            </div>
        </div>
      </div>

    </div>
  </DashboardLayout>
</template>
