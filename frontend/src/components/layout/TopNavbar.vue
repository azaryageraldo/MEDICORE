<script setup>
import { Bell, Search, Menu } from "lucide-vue-next";
import { Button } from "@/components/ui/button";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar";
import { ref, onMounted, computed } from "vue";
import { useRouter } from "vue-router";
import api from "@/services/api";

const router = useRouter();
const user = ref({ name: 'Pengguna', email: '' });

onMounted(() => {
    const userData = localStorage.getItem('user');
    if (userData) {
        try {
            user.value = JSON.parse(userData);
        } catch(e) {}
    }
});

const getInitials = computed(() => {
    return user.value.name.substring(0, 2).toUpperCase();
});

const handleLogout = async () => {
    try {
        await api.post('/auth/logout');
    } catch (error) {
        console.error("Logout failed", error);
    } finally {
        localStorage.removeItem('auth_token');
        localStorage.removeItem('user');
        router.push('/login');
    }
};
</script>

<template>
  <header
    class="flex h-16 shrink-0 items-center gap-4 border-b bg-white px-4 md:px-6 shadow-sm z-10"
  >
    <!-- Mobile Menu Toggle -->
    <Button variant="ghost" size="icon" class="md:hidden">
      <Menu class="h-5 w-5" />
    </Button>

    <!-- Search Bar -->
    <div class="flex items-center gap-2 flex-1 md:max-w-md">
      <div class="relative w-full">
        <Search class="absolute left-2.5 top-2.5 h-4 w-4 text-slate-500" />
        <input
          type="search"
          placeholder="Cari pasien, obat, atau rekam medis..."
          class="flex h-9 w-full rounded-md border border-slate-200 bg-slate-50 px-3 py-1 text-sm shadow-sm transition-colors file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-slate-500 focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-teal-500 disabled:cursor-not-allowed disabled:opacity-50 pl-9"
        />
      </div>
    </div>

    <!-- Actions (Right aligned) -->
    <div class="ml-auto flex items-center gap-4">
      <!-- Notifications -->
      <Button variant="ghost" size="icon" class="relative">
        <Bell class="h-5 w-5 text-slate-600" />
        <span
          class="absolute top-1.5 right-1.5 h-2 w-2 rounded-full bg-red-500 border border-white"
        ></span>
      </Button>

      <!-- User Profile Dropdown -->
      <DropdownMenu>
        <DropdownMenuTrigger as-child>
          <Button
            variant="ghost"
            class="relative h-8 w-8 rounded-full border border-slate-200 bg-slate-50"
          >
            <Avatar class="h-8 w-8">
              <AvatarImage src="" alt="User" />
              <AvatarFallback
                class="bg-teal-100 text-teal-700 font-semibold font-sans"
                >{{ getInitials }}</AvatarFallback
              >
            </Avatar>
          </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-56">
          <DropdownMenuLabel>
            <div class="flex flex-col space-y-1">
              <p class="text-sm font-medium leading-none">
                {{ user.name }}
              </p>
              <p class="text-xs leading-none text-slate-500">
                {{ user.email }}
              </p>
            </div>
          </DropdownMenuLabel>
          <DropdownMenuSeparator />
          <DropdownMenuItem> Profil Saya </DropdownMenuItem>
          <DropdownMenuItem> Pengaturan Akun </DropdownMenuItem>
          <DropdownMenuSeparator />
          <DropdownMenuItem @click="handleLogout" class="text-red-600 cursor-pointer">
            Keluar
          </DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>
    </div>
  </header>
</template>
