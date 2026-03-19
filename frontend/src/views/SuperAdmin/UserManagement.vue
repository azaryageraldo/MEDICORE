<script setup>
import { ref, onMounted, computed, h } from 'vue';
import DashboardLayout from "@/layouts/DashboardLayout.vue";
import DataTable from "@/components/data-display/DataTable.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from "@/components/ui/dialog";
import { 
    Users, 
    Search, 
    Shield, 
    Building2, 
    Mail, 
    Key, 
    UserX, 
    UserCheck, 
    Trash2, 
    Loader2, 
    CheckCircle2, 
    AlertCircle,
    XCircle
} from "lucide-vue-next";
import api from '@/services/api';

const users = ref([]);
const isLoading = ref(true);
const isSubmitting = ref(false);

// Notification State
const notification = ref({ show: false, type: 'success', title: '', message: '' });
const showNotification = (type, title, message) => {
    notification.value = { show: true, type, title, message };
    if(type === 'success') {
        setTimeout(() => {
            notification.value.show = false;
        }, 3000);
    }
};

// Modal States
const showStatusModal = ref(false);
const showResetPasswordModal = ref(false);
const showDeleteModal = ref(false);
const currentUser = ref(null);

const resetPasswordForm = ref({
    password: '',
    confirm_password: ''
});

// Fetch Data
const fetchUsers = async () => {
    isLoading.value = true;
    try {
        const response = await api.get('/superadmin/users');
        users.value = response.data.data;
    } catch (error) {
        console.error("Gagal memuat data user:", error);
        showNotification('error', 'Gagal', 'Gagal memuat daftar user dari server.');
    } finally {
        isLoading.value = false;
    }
};

onMounted(fetchUsers);

// Actions
const openStatusModal = (user) => {
    currentUser.value = user;
    showStatusModal.value = true;
};

const openResetPasswordModal = (user) => {
    currentUser.value = user;
    resetPasswordForm.value = { password: '', confirm_password: '' };
    showResetPasswordModal.value = true;
};

const openDeleteModal = (user) => {
    currentUser.value = user;
    showDeleteModal.value = true;
};

const handleUpdateStatus = async () => {
    isSubmitting.value = true;
    try {
        const newStatus = !currentUser.value.is_active;
        await api.patch(`/superadmin/users/${currentUser.value.id}/status`, {
            is_active: newStatus
        });
        
        showNotification('success', 'Berhasil', `Status user berhasil ${newStatus ? 'diaktifkan' : 'dinonaktifkan'}`);
        showStatusModal.value = false;
        fetchUsers();
    } catch (error) {
        const message = error.response?.data?.message || 'Gagal mengubah status user';
        showNotification('error', 'Gagal', message);
    } finally {
        isSubmitting.value = false;
    }
};

const handleResetPassword = async () => {
    if (resetPasswordForm.value.password !== resetPasswordForm.value.confirm_password) {
        showNotification('error', 'Gagal', 'Konfirmasi password tidak cocok');
        return;
    }

    if (resetPasswordForm.value.password.length < 8) {
        showNotification('error', 'Gagal', 'Password minimal 8 karakter');
        return;
    }

    isSubmitting.value = true;
    try {
        await api.patch(`/superadmin/users/${currentUser.value.id}/reset-password`, {
            password: resetPasswordForm.value.password
        });
        
        showNotification('success', 'Berhasil', 'Password user berhasil direset');
        showResetPasswordModal.value = false;
    } catch (error) {
        const message = error.response?.data?.message || 'Gagal mereset password user';
        showNotification('error', 'Gagal', message);
    } finally {
        isSubmitting.value = false;
    }
};

const handleDeleteUser = async () => {
    isSubmitting.value = true;
    try {
        await api.delete(`/superadmin/users/${currentUser.value.id}`);
        showNotification('success', 'Berhasil', 'User berhasil dihapus');
        showDeleteModal.value = false;
        fetchUsers();
    } catch (error) {
        const message = error.response?.data?.message || 'Gagal menghapus user';
        showNotification('error', 'Gagal', message);
    } finally {
        isSubmitting.value = false;
    }
};

const getRoleBadgeClass = (role) => {
    switch (role) {
        case 'super_admin': return 'bg-purple-50 text-purple-700 border-purple-200';
        case 'admin_rs': return 'bg-blue-50 text-blue-700 border-blue-200';
        case 'doctor': return 'bg-teal-50 text-teal-700 border-teal-200';
        case 'nurse': return 'bg-orange-50 text-orange-700 border-orange-200';
        case 'cashier': return 'bg-pink-50 text-pink-700 border-pink-200';
        default: return 'bg-slate-50 text-slate-700 border-slate-200';
    }
};

const formatRole = (role) => {
    if (!role) return '-';
    return role.split('_').map(word => word.charAt(0).toUpperCase() + word.slice(1)).join(' ');
};

const columns = [
    {
        accessorKey: 'name',
        header: 'Nama & Email',
        cell: ({ row }) => h('div', { class: 'flex flex-col' }, [
            h('span', { class: 'font-bold text-slate-800 text-sm' }, row.original.name),
            h('span', { class: 'text-xs text-slate-500 flex items-center gap-1' }, [
                h(Mail, { class: 'w-3 h-3' }),
                row.original.email
            ])
        ])
    },
    {
        accessorKey: 'role',
        header: 'Role Pengguna',
        cell: ({ row }) => h('span', {
            class: `px-2.5 py-1 rounded-sm text-[10px] font-black border uppercase tracking-wider ${getRoleBadgeClass(row.original.role)}`
        }, formatRole(row.original.role))
    },
    {
        id: 'hospital',
        header: 'Rumah Sakit',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-2 text-slate-700' }, [
            h(row.original.hospital ? Building2 : Shield, { 
                class: `w-4 h-4 ${row.original.hospital ? 'text-teal-500' : 'text-purple-500'}` 
            }),
            h('span', { class: 'text-sm font-medium' }, row.original.hospital?.name || 'Platform (Super Admin)')
        ])
    },
    {
        accessorKey: 'is_active',
        header: 'Status Akun',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-2' }, [
            h('div', { 
                class: `w-2 h-2 rounded-full ${row.original.is_active ? 'bg-teal-500' : 'bg-rose-500'}` 
            }),
            h('span', { 
                class: `text-xs font-bold ${row.original.is_active ? 'text-teal-700' : 'text-rose-700'}` 
            }, row.original.is_active ? 'AKTIF' : 'NONAKTIF')
        ])
    },
    {
        id: 'actions',
        header: 'Aksi',
        cell: ({ row }) => h('div', { class: 'flex items-center gap-2' }, [
            h(Button, { 
                variant: 'ghost', size: 'icon', class: 'h-8 w-8 rounded-sm text-blue-600 hover:bg-blue-50',
                onClick: () => openResetPasswordModal(row.original), title: 'Reset Password' 
            }, () => h(Key, { class: 'w-4 h-4' })),
            
            h(Button, { 
                variant: 'ghost', size: 'icon', 
                class: `h-8 w-8 rounded-sm ${row.original.is_active ? 'text-rose-600 hover:bg-rose-50' : 'text-teal-600 hover:bg-teal-50'}`,
                onClick: () => openStatusModal(row.original),
                title: row.original.is_active ? 'Nonaktifkan' : 'Aktifkan'
            }, () => h(row.original.is_active ? UserX : UserCheck, { class: 'w-4 h-4' })),

            h(Button, { 
                variant: 'ghost', size: 'icon', class: 'h-8 w-8 rounded-sm text-slate-400 hover:text-rose-600 hover:bg-rose-50',
                onClick: () => openDeleteModal(row.original), title: 'Hapus User' 
            }, () => h(Trash2, { class: 'w-4 h-4' }))
        ])
    }
];

// Optional: Filter by Search feature is handled by DataTable internally via searchPlaceholder
</script>

<template>
    <DashboardLayout>
        <div class="flex flex-col gap-6 w-full p-2">
            <!-- Header Section -->
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 bg-white p-6 rounded-sm border border-slate-200 shadow-sm">
                <div>
                    <div class="flex items-center gap-2 text-xs text-slate-500 mb-2 font-bold uppercase tracking-widest">
                        <span class="text-teal-600">Super Admin</span>
                        <span>/</span>
                        <span class="text-slate-800">Manajemen User</span>
                    </div>
                    <h1 class="text-2xl font-black tracking-tight text-slate-900 flex items-center gap-3 uppercase">
                        <Users class="h-7 w-7 text-teal-600" />
                        MANAJEMEN USER PLATFORM
                    </h1>
                    <p class="text-slate-500 mt-1 text-sm font-medium">
                        Kelola hak akses, status pengguna, dan pengaturan keamanan akun sistem.
                    </p>
                </div>
            </div>

            <!-- Stats/Info Section -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white p-4 rounded-sm border border-slate-200 shadow-sm flex items-center gap-4 transition-all hover:border-teal-200">
                    <div class="bg-teal-50 p-3 rounded-sm text-teal-600">
                        <Users class="w-6 h-6" />
                    </div>
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Total Pengguna</p>
                        <p class="text-xl font-black text-slate-800">{{ users.length }}</p>
                    </div>
                </div>
            </div>

            <!-- Table Card -->
            <div class="bg-white rounded-sm border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-4 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
                    <div class="text-xs font-bold text-slate-500 uppercase tracking-widest flex items-center gap-2">
                        <div class="w-2 h-2 bg-teal-500 rounded-full animate-pulse"></div>
                        Daftar Seluruh Pengguna Sistem
                    </div>
                    <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">
                        {{ users.length }} User Terdaftar
                    </div>
                </div>

                <div v-if="isLoading" class="flex flex-col items-center justify-center py-20">
                    <Loader2 class="h-10 w-10 text-teal-600 animate-spin mb-4" />
                    <p class="text-slate-500 font-medium text-sm uppercase tracking-widest text-center">Memuat Data User...</p>
                </div>
                
                <div v-else class="p-4">
                    <DataTable :data="users" :columns="columns" searchPlaceholder="Cari user, email, atau RS..." />
                </div>
            </div>
        </div>

        <!-- Status Toggle Modal -->
        <Dialog :open="showStatusModal" @update:open="showStatusModal = $event">
            <DialogContent class="sm:max-w-[425px] p-0 overflow-hidden rounded-sm border border-slate-200 shadow-xl">
                <DialogHeader class="p-6 bg-white border-b border-slate-100">
                    <div class="mx-auto w-16 h-16 rounded-full flex items-center justify-center mb-4" 
                         :class="currentUser?.is_active ? 'bg-amber-100 text-amber-600' : 'bg-teal-100 text-teal-600'">
                        <component :is="currentUser?.is_active ? UserX : UserCheck" class="w-8 h-8" stroke-width="1.5" />
                    </div>
                    <DialogTitle class="text-center text-lg font-black uppercase tracking-wide">
                        {{ currentUser?.is_active ? 'Nonaktifkan' : 'Aktifkan' }} User?
                    </DialogTitle>
                    <DialogDescription class="text-center text-xs font-medium text-slate-500 uppercase tracking-wider mt-2">
                        Anda akan mengubah status akses untuk <span class="text-slate-900 font-bold">{{ currentUser?.name }}</span>.
                    </DialogDescription>
                </DialogHeader>
                <div class="p-6 bg-slate-50/50 flex flex-col gap-4 text-center">
                    <p v-if="currentUser?.is_active" class="text-xs font-bold text-amber-600 uppercase tracking-widest italic">
                        * User yang dinonaktifkan tidak akan bisa login ke sistem.
                    </p>
                    <p v-else class="text-xs font-bold text-teal-600 uppercase tracking-widest italic">
                        * User akan mendapatkan kembali hak akses ke sistem.
                    </p>
                    <div class="flex flex-row gap-3 mt-4">
                        <Button variant="outline" class="flex-1 rounded-sm h-10 font-bold uppercase tracking-wider text-xs" @click="showStatusModal = false" :disabled="isSubmitting">Batal</Button>
                        <Button 
                            class="flex-1 rounded-sm h-10 font-bold uppercase tracking-wider text-xs shadow-md bg-slate-900 hover:bg-slate-800 text-white" 
                            @click="handleUpdateStatus" 
                            :disabled="isSubmitting"
                            :title="currentUser?.is_active ? 'Nonaktifkan User' : 'Aktifkan User'"
                            :name="currentUser?.is_active ? 'btn-confirm-deactivate' : 'btn-confirm-activate'"
                        >
                            <Loader2 v-if="isSubmitting" class="w-4 h-4 mr-2 animate-spin" />
                            {{ currentUser?.is_active ? 'Nonaktifkan User' : 'Aktifkan User' }}
                        </Button>
                    </div>
                </div>
            </DialogContent>
        </Dialog>

        <!-- Reset Password Modal -->
        <Dialog :open="showResetPasswordModal" @update:open="showResetPasswordModal = $event">
            <DialogContent class="sm:max-w-[425px] p-0 overflow-hidden rounded-sm border border-slate-200 shadow-xl">
                <DialogHeader class="p-6 bg-white border-b border-slate-100 text-center">
                    <div class="mx-auto w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mb-4 text-blue-600">
                        <Key class="w-8 h-8" stroke-width="1.5" />
                    </div>
                    <DialogTitle class="text-lg font-black uppercase tracking-wide">Reset Password</DialogTitle>
                    <DialogDescription class="text-xs font-medium text-slate-500 uppercase tracking-wider mt-2">
                        Masukkan password baru untuk user <br/><span class="font-bold text-slate-900">{{ currentUser?.name }}</span>
                    </DialogDescription>
                </DialogHeader>
                
                <div class="p-6 bg-slate-50/50 space-y-4">
                    <div class="space-y-1.5">
                        <Label class="text-[10px] font-black text-slate-700 uppercase tracking-widest">Password Baru</Label>
                        <Input 
                            v-model="resetPasswordForm.password" 
                            type="password" 
                            class="h-10 rounded-sm bg-white border-slate-200 focus:border-blue-500"
                            placeholder="Minimal 8 karakter"
                        />
                    </div>
                    <div class="space-y-1.5">
                        <Label class="text-[10px] font-black text-slate-700 uppercase tracking-widest">Konfirmasi Password</Label>
                        <Input 
                            v-model="resetPasswordForm.confirm_password" 
                            type="password" 
                            class="h-10 rounded-sm bg-white border-slate-200 focus:border-blue-500"
                            placeholder="Ulangi password baru"
                        />
                    </div>
                </div>

                <DialogFooter class="p-6 bg-white border-t border-slate-100 flex justify-end gap-3">
                    <Button variant="outline" class="rounded-sm h-10 font-bold uppercase tracking-wider text-xs" @click="showResetPasswordModal = false" :disabled="isSubmitting">Batal</Button>
                    <Button class="bg-blue-600 hover:bg-blue-700 text-white rounded-sm h-10 font-bold uppercase tracking-wider text-xs px-6" @click="handleResetPassword" :disabled="isSubmitting" title="Reset Password User">
                        <Loader2 v-if="isSubmitting" class="w-4 h-4 mr-2 animate-spin" />
                        Update Password
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Delete Modal -->
        <Dialog :open="showDeleteModal" @update:open="showDeleteModal = $event">
            <DialogContent class="sm:max-w-[400px] p-0 overflow-hidden rounded-sm border border-slate-200 shadow-xl text-center">
                <DialogHeader class="p-6 bg-white border-b border-slate-100">
                    <div class="mx-auto w-16 h-16 bg-rose-100 rounded-full flex items-center justify-center mb-4 text-rose-600">
                        <AlertCircle class="w-8 h-8" stroke-width="1.5" />
                    </div>
                    <DialogTitle class="text-lg font-black uppercase tracking-wide text-rose-600">Hapus Permanen?</DialogTitle>
                    <DialogDescription class="text-xs font-medium text-slate-500 uppercase tracking-wider mt-2">
                        Akun <span class="font-bold text-slate-900">{{ currentUser?.name }}</span> akan dihapus dari sistem secara permanen.
                    </DialogDescription>
                </DialogHeader>
                <div class="p-6 bg-slate-50/50 flex flex-col gap-3">
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-widest italic leading-relaxed">
                        Tindakan ini tidak dapat dibatalkan dan semua data terkait user ini mungkin akan terpengaruh.
                    </p>
                    <div class="flex flex-row gap-3 mt-4">
                        <Button variant="outline" class="flex-1 rounded-sm h-10 font-bold uppercase tracking-wider text-xs" @click="showDeleteModal = false" :disabled="isSubmitting">Batal</Button>
                        <Button 
                            class="flex-1 rounded-sm h-10 font-bold uppercase tracking-wider text-xs shadow-md bg-slate-900 hover:bg-slate-800 text-white" 
                            @click="handleDeleteUser" 
                            :disabled="isSubmitting"
                            title="Hapus User Permanen"
                            name="btn-confirm-delete"
                        >
                            <Loader2 v-if="isSubmitting" class="w-4 h-4 mr-2 animate-spin" />
                            Hapus User Permanen
                        </Button>
                    </div>
                </div>
            </DialogContent>
        </Dialog>

        <!-- Notification Modal (Consistency with Hospitals.vue) -->
        <Dialog :open="notification.show" @update:open="notification.show = $event">
            <DialogContent class="sm:max-w-[400px] p-6 rounded-none border-0 shadow-2xl items-center text-center bg-white">
                <div :class="`mx-auto flex items-center justify-center h-16 w-16 mb-4 ${notification.type === 'success' ? 'text-teal-600' : 'text-rose-600'}`">
                    <CheckCircle2 v-if="notification.type === 'success'" class="h-16 w-16" stroke-width="1.5" />
                    <XCircle v-else class="h-16 w-16" stroke-width="1.5" />
                </div>
                <DialogTitle class="text-lg font-black uppercase tracking-widest text-slate-800">{{ notification.title }}</DialogTitle>
                <DialogDescription class="text-sm font-bold text-slate-400 uppercase tracking-widest mt-2 leading-relaxed">
                    {{ notification.message }}
                </DialogDescription>
                <Button @click="notification.show = false" class="mt-8 w-full bg-slate-900 hover:bg-slate-800 text-white rounded-none h-12 font-black uppercase tracking-widest text-xs">Tutup</Button>
            </DialogContent>
        </Dialog>
    </DashboardLayout>
</template>