<template>
  <div class="flex min-h-screen bg-[#f8f9fb] font-['Plus_Jakarta_Sans',sans-serif]">
    <!-- Sidebar -->
    <aside
      class="fixed top-0 left-0 bottom-0 z-40 w-[240px] bg-white flex flex-col transition-transform duration-300 border-r border-gray-200"
      :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
    >
      <!-- Brand Header -->
      <div class="flex items-center gap-2.5 px-5 h-[60px] border-b border-gray-100">
        <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-[#ff6565] to-[#f43f5e] text-white flex items-center justify-center shrink-0">
          <FileCheck class="w-4 h-4" />
        </div>
        <span class="text-[14px] font-extrabold text-gray-900 tracking-tight leading-tight">DocuFlow</span>
        <Button
          variant="ghost"
          size="icon"
          class="lg:hidden ml-auto text-gray-400 hover:text-gray-700 hover:bg-gray-100 w-7 h-7"
          @click="sidebarOpen = false"
        >
          <X class="w-4 h-4" />
        </Button>
      </div>

      <!-- Navigation Links -->
      <nav class="flex-1 px-3 py-4 flex flex-col gap-0.5 overflow-y-auto">
        <router-link
          v-for="item in navItems"
          :key="item.path"
          :to="item.path"
          class="group flex items-center gap-3 px-3 py-2.5 rounded-lg text-[13px] font-medium text-gray-600 no-underline transition-all duration-150 hover:bg-gray-50 hover:text-gray-900"
          active-class="!bg-rose-50 !text-[#ff6565] !font-semibold"
          @click="sidebarOpen = false"
        >
          <component
            :is="item.icon"
            class="w-[18px] h-[18px] shrink-0 text-gray-400 group-hover:text-gray-600 group-[.router-link-active]:text-[#ff6565]"
          />
          <span class="flex-1">{{ item.label }}</span>
          <span
            v-if="item.badge"
            class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-[10px] font-bold bg-red-500 text-white"
          >
            {{ item.badge }}
          </span>
        </router-link>
      </nav>

      <!-- Sidebar Footer -->
      <div class="px-4 py-3 border-t border-gray-100">
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-[#ff6565] to-[#f43f5e] text-white flex items-center justify-center text-[11px] font-bold shrink-0">
            {{ authStore.userInitials }}
          </div>
          <div class="flex flex-col min-w-0 flex-1">
            <span class="text-[13px] font-semibold text-gray-900 truncate">{{ authStore.userName }}</span>
            <span class="text-[11px] text-gray-400 truncate capitalize">{{ authStore.userRole }}</span>
          </div>
          <Button
            variant="ghost"
            size="icon"
            class="text-gray-400 hover:text-red-500 hover:bg-red-50 w-7 h-7 shrink-0"
            title="Keluar"
            @click="handleLogout"
          >
            <LogOut class="w-4 h-4" />
          </Button>
        </div>
      </div>
    </aside>

    <!-- Mobile overlay -->
    <div
      v-if="sidebarOpen"
      class="fixed inset-0 bg-black/40 z-35 lg:hidden animate-fade-in backdrop-blur-[2px]"
      @click="sidebarOpen = false"
    ></div>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-h-screen ml-0 lg:ml-[240px] transition-[margin] duration-300">
      <!-- Topbar Header -->
      <header class="sticky top-0 z-30 flex items-center justify-between h-[60px] px-5 sm:px-6 bg-white border-b border-gray-200">
        <div class="flex items-center gap-3">
          <Button
            variant="ghost"
            size="icon"
            class="lg:hidden w-8 h-8 text-gray-500 hover:text-gray-700 hover:bg-gray-100"
            @click="sidebarOpen = true"
          >
            <Menu class="w-5 h-5" />
          </Button>
          <div class="hidden lg:block">
            <h1 class="text-[15px] font-bold text-gray-900 leading-tight">{{ currentPageTitle }}</h1>
            <p class="text-[11px] text-gray-400 font-medium mt-0.5">{{ currentPageDescription }}</p>
          </div>
        </div>

        <div class="flex items-center gap-2">
          <!-- Notification Bell Dropdown -->
          <DropdownMenu @update:open="handleNotificationMenuOpen">
            <DropdownMenuTrigger as-child>
              <Button
                variant="ghost"
                size="icon"
                class="relative w-9 h-9 text-gray-500 hover:text-gray-800 hover:bg-gray-100 rounded-lg"
                title="Notifikasi"
              >
                <Bell class="w-[18px] h-[18px]" />
                <span
                  v-if="notificationStore.unreadCount > 0"
                  class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center leading-none"
                >
                  {{ notificationStore.unreadCount > 99 ? '99+' : notificationStore.unreadCount }}
                </span>
              </Button>
            </DropdownMenuTrigger>

            <DropdownMenuContent align="end" class="w-80 p-0 overflow-hidden">
              <div class="flex items-center justify-between px-3.5 py-2.5 border-b border-gray-100 bg-gray-50/70">
                <div class="flex items-center gap-2">
                  <span class="text-xs font-bold text-gray-900">Notifikasi</span>
                  <span
                    v-if="notificationStore.unreadCount > 0"
                    class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-[#ff6565]"
                  >
                    {{ notificationStore.unreadCount }} baru
                  </span>
                </div>
                <button
                  v-if="notificationStore.unreadCount > 0"
                  type="button"
                  class="text-[11px] font-semibold text-[#ff6565] hover:underline flex items-center gap-1 cursor-pointer"
                  @click.stop="notificationStore.markAllAsRead()"
                >
                  <CheckCheck class="w-3.5 h-3.5" />
                  <span>Tandai dibaca</span>
                </button>
              </div>

              <div class="max-h-80 overflow-y-auto divide-y divide-gray-100">
                <template v-if="notificationStore.items.length">
                  <DropdownMenuItem
                    v-for="item in notificationStore.items"
                    :key="item.id"
                    class="flex items-start gap-2.5 px-3.5 py-2.5 cursor-pointer rounded-none focus:bg-gray-50"
                    :class="item.read_at ? 'opacity-75' : 'bg-rose-50/30'"
                    @click="handleNotificationClick(item)"
                  >
                    <span
                      class="mt-1.5 w-2 h-2 rounded-full shrink-0"
                      :class="item.read_at ? 'bg-gray-300' : 'bg-[#ff6565]'"
                    ></span>
                    <div class="flex flex-col min-w-0 flex-1 gap-0.5">
                      <span class="text-xs font-semibold text-gray-900 leading-snug">
                        {{ item.data.title }}
                      </span>
                      <span class="text-[11px] text-gray-600 line-clamp-2 leading-relaxed">
                        {{ item.data.message }}
                      </span>
                      <span class="text-[10px] text-gray-400">
                        {{ item.data.actor_name }} · {{ formatRelativeTime(item.created_at) }}
                      </span>
                    </div>
                  </DropdownMenuItem>
                </template>
                <div v-else class="py-8 px-4 text-center text-xs text-gray-400">
                  Belum ada notifikasi saat ini.
                </div>
              </div>
            </DropdownMenuContent>
          </DropdownMenu>

          <!-- User Profile Dropdown -->
          <DropdownMenu>
            <DropdownMenuTrigger as-child>
              <Button
                variant="ghost"
                size="sm"
                class="flex items-center gap-2 px-2 py-1.5 h-auto rounded-lg hover:bg-gray-50"
              >
                <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-[#ff6565] to-[#f43f5e] text-white flex items-center justify-center text-[11px] font-bold">
                  {{ authStore.userInitials }}
                </div>
                <div class="hidden sm:flex flex-col items-start">
                  <span class="text-[13px] font-semibold text-gray-900 leading-tight">
                    {{ authStore.userName }}
                  </span>
                  <span class="text-[11px] text-gray-400 capitalize leading-tight">
                    {{ authStore.userRole }}
                  </span>
                </div>
                <ChevronDown class="w-3.5 h-3.5 text-gray-400 hidden sm:block" />
              </Button>
            </DropdownMenuTrigger>

            <DropdownMenuContent align="end" class="w-56">
              <DropdownMenuLabel class="font-normal p-3">
                <div class="text-sm font-semibold text-gray-900">{{ authStore.userName }}</div>
                <div class="text-xs text-gray-500 truncate mt-0.5">{{ authStore.user?.email }}</div>
              </DropdownMenuLabel>
              <DropdownMenuSeparator />
              <DropdownMenuItem
                class="text-xs font-medium text-gray-700 cursor-pointer focus:bg-gray-50"
                @click="router.push('/profile')"
              >
                <UserCog class="w-4 h-4 mr-2 text-gray-500" />
                <span>Pengaturan Akun</span>
              </DropdownMenuItem>
              <DropdownMenuSeparator />
              <DropdownMenuItem
                class="text-xs font-medium text-red-600 cursor-pointer focus:text-red-600 focus:bg-red-50"
                @click="handleLogout"
              >
                <LogOut class="w-4 h-4 mr-2" />
                <span>Keluar dari Akun</span>
              </DropdownMenuItem>
            </DropdownMenuContent>
          </DropdownMenu>
        </div>
      </header>

      <!-- Main View Content -->
      <main class="flex-1 p-4 sm:p-6">
        <router-view v-slot="{ Component }">
          <transition name="page" mode="out-in">
            <component :is="Component" />
          </transition>
        </router-view>
      </main>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Button } from '@/components/ui/button'
import {
  DropdownMenu,
  DropdownMenuTrigger,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu'
import {
  FileCheck,
  X,
  Menu,
  ChevronDown,
  LogOut,
  LayoutDashboard,
  Inbox,
  History,
  PlusCircle,
  Bell,
  Users,
  UserCog,
  CheckCheck,
} from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useDocumentStore } from '@/stores/document'
import { useNotificationStore } from '@/stores/notification'
import { formatRelativeTime } from '@/utils/formatters'
import type { AppNotification } from '@/types'

const authStore = useAuthStore()
const docStore = useDocumentStore()
const notificationStore = useNotificationStore()
const route = useRoute()
const router = useRouter()

const sidebarOpen = ref(false)
let pollTimer: ReturnType<typeof setInterval> | null = null

const currentPageTitle = computed(() => {
  const map: Record<string, string> = {
    DashboardPemohon: 'Dashboard',
    SubmitDocument: 'Pengajuan Dokumen',
    DashboardPenilai: 'Dashboard',
    ReviewQueue: 'Antrean Penilaian',
    ReviewHistory: 'Riwayat Penilaian',
    DashboardAdmin: 'Dashboard Admin',
    AdminUsers: 'Manajemen Pengguna',
    AccountProfile: 'Pengaturan Akun',
  }
  return map[route.name?.toString() ?? ''] ?? 'DocuFlow'
})

const currentPageDescription = computed(() => {
  const map: Record<string, string> = {
    DashboardPemohon: 'Pantau dan kelola permohonan dokumen Anda',
    SubmitDocument: 'Buat permohonan dokumen baru',
    DashboardPenilai: 'Tinjau dan verifikasi permohonan dari semua pemohon',
    ReviewQueue: 'Daftar permohonan yang menunggu penilaian',
    ReviewHistory: 'Riwayat penilaian yang telah diselesaikan',
    DashboardAdmin: 'Ringkasan pengguna dan tata kelola akses sistem',
    AdminUsers: 'Kelola akun pemohon, penilai, dan administrator',
    AccountProfile: 'Perbarui informasi profil dan kata sandi akun Anda',
  }
  return map[route.name?.toString() ?? ''] ?? ''
})

const navItems = computed(() => {
  if (authStore.isAdmin) {
    return [
      { path: '/admin/dashboard', label: 'Dashboard', icon: LayoutDashboard, badge: null },
      { path: '/admin/users', label: 'Manajemen Pengguna', icon: Users, badge: null },
    ]
  }
  if (authStore.isPenilai) {
    return [
      { path: '/penilai/dashboard', label: 'Dashboard', icon: LayoutDashboard, badge: null },
      {
        path: '/penilai/review',
        label: 'Antrean Penilaian',
        icon: Inbox,
        badge: docStore.pendingApplications.length || null,
      },
      { path: '/penilai/history', label: 'Riwayat Penilaian', icon: History, badge: null },
    ]
  }
  return [
    { path: '/pemohon/dashboard', label: 'Dashboard', icon: LayoutDashboard, badge: null },
    { path: '/pemohon/submit', label: 'Buat Permohonan', icon: PlusCircle, badge: null },
  ]
})

function handleNotificationMenuOpen(isOpen: boolean) {
  if (isOpen) {
    notificationStore.fetchNotifications()
  }
}

async function handleNotificationClick(item: AppNotification) {
  if (!item.read_at) {
    await notificationStore.markAsRead(item.id)
  }
  if (item.data.action_url && item.data.action_url.startsWith('/')) {
    await router.push(item.data.action_url)
  }
}

function handleLogout() {
  authStore.logout()
}

onMounted(() => {
  if (authStore.isPemohon || authStore.isPenilai) {
    docStore.fetchDashboard()
    docStore.fetchApplications()
  }
  notificationStore.fetchNotifications()
  pollTimer = setInterval(() => {
    notificationStore.fetchNotifications()
  }, 60000)
})

onUnmounted(() => {
  if (pollTimer) {
    clearInterval(pollTimer)
    pollTimer = null
  }
})

watch(
  () => route.path,
  () => {
    sidebarOpen.value = false
  }
)
</script>
