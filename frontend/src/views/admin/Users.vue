<template>
  <div class="max-w-[1200px] mx-auto flex flex-col gap-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h1 class="text-xl font-bold text-gray-900 leading-tight">Manajemen Pengguna</h1>
        <p class="text-[13px] text-gray-500 mt-0.5">
          Buat akun penilai/pemohon, ubah role, nonaktifkan akses, atau reset kata sandi
        </p>
      </div>
      <Button
        class="font-semibold gap-1.5 bg-[#ff6565] hover:bg-[#fa5252] text-white shadow-sm h-9 px-4 text-[13px]"
        @click="openCreateDialog"
      >
        <UserPlus class="w-4 h-4" />
        <span>Tambah Pengguna</span>
      </Button>
    </div>

    <Card class="border-gray-200">
      <CardHeader class="px-5 pt-5 pb-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div class="relative">
            <Search class="absolute left-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400 pointer-events-none" />
            <Input
              v-model="searchQuery"
              placeholder="Cari nama atau email..."
              class="w-64 h-8 text-xs pl-8 border-gray-200"
            />
          </div>

          <div class="flex items-center gap-2 flex-wrap">
            <Select v-model="roleFilter">
              <SelectTrigger class="w-36 h-8 text-xs border-gray-200">
                <SelectValue placeholder="Semua Role" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="all">Semua Role</SelectItem>
                <SelectItem value="pemohon">Pemohon</SelectItem>
                <SelectItem value="penilai">Penilai</SelectItem>
                <SelectItem value="admin">Admin</SelectItem>
              </SelectContent>
            </Select>

            <Select v-model="statusFilter">
              <SelectTrigger class="w-36 h-8 text-xs border-gray-200">
                <SelectValue placeholder="Semua Status" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="all">Semua Status</SelectItem>
                <SelectItem value="1">Aktif</SelectItem>
                <SelectItem value="0">Nonaktif</SelectItem>
              </SelectContent>
            </Select>
          </div>
        </div>
      </CardHeader>

      <CardContent class="px-5 pb-5 pt-0">
        <div class="rounded-lg border border-gray-200 overflow-hidden">
          <Table>
            <TableHeader>
              <TableRow class="bg-gray-50 hover:bg-gray-50">
                <TableHead class="text-xs font-semibold text-gray-500">Pengguna</TableHead>
                <TableHead class="text-xs font-semibold text-gray-500">Role</TableHead>
                <TableHead class="text-xs font-semibold text-gray-500">Status</TableHead>
                <TableHead class="text-xs font-semibold text-gray-500">Terdaftar</TableHead>
                <TableHead class="text-xs font-semibold text-gray-500 text-right">Aksi</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              <TableRow v-if="adminUsersStore.loading">
                <TableCell colspan="5" class="h-32 text-center">
                  <div class="flex flex-col items-center justify-center text-gray-400 text-xs gap-2">
                    <Loader2 class="w-6 h-6 animate-spin text-[#ff6565]" />
                    <span>Memuat data pengguna...</span>
                  </div>
                </TableCell>
              </TableRow>
              <template v-else-if="adminUsersStore.users.length">
                <TableRow v-for="u in adminUsersStore.users" :key="u.id" class="hover:bg-gray-50/50">
                  <TableCell>
                    <div class="flex flex-col">
                      <span class="text-[13px] font-semibold text-gray-900">
                        {{ u.name }}
                        <span v-if="u.id === authStore.user?.id" class="text-[10px] text-[#ff6565] font-bold ml-1">(Anda)</span>
                      </span>
                      <span class="text-[11px] text-gray-400">{{ u.email }}</span>
                    </div>
                  </TableCell>
                  <TableCell>
                    <Badge variant="outline" class="text-[10px] uppercase font-bold">
                      {{ u.role || '-' }}
                    </Badge>
                  </TableCell>
                  <TableCell>
                    <Badge
                      :class="u.is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-red-50 text-red-700 border-red-200'"
                      variant="outline"
                      class="text-[10px] font-semibold"
                    >
                      {{ u.is_active ? 'Aktif' : 'Nonaktif' }}
                    </Badge>
                  </TableCell>
                  <TableCell class="text-xs text-gray-500 whitespace-nowrap">
                    {{ formatDate(u.created_at) }}
                  </TableCell>
                  <TableCell class="text-right">
                    <div class="flex items-center justify-end gap-1.5">
                      <Button
                        variant="ghost"
                        size="sm"
                        class="h-7 px-2 text-xs text-gray-600 hover:text-gray-900"
                        @click="openEditDialog(u)"
                      >
                        <Pencil class="w-3.5 h-3.5 mr-1" />
                        Edit
                      </Button>
                      <Button
                        v-if="u.id !== authStore.user?.id"
                        variant="ghost"
                        size="sm"
                        class="h-7 px-2 text-xs text-amber-600 hover:text-amber-700 hover:bg-amber-50"
                        @click="openResetDialog(u)"
                      >
                        <KeyRound class="w-3.5 h-3.5 mr-1" />
                        Reset PW
                      </Button>
                    </div>
                  </TableCell>
                </TableRow>
              </template>
              <TableRow v-else>
                <TableCell colspan="5" class="h-28 text-center text-xs text-gray-400">
                  Tidak ada pengguna yang sesuai filter.
                </TableCell>
              </TableRow>
            </TableBody>
          </Table>
        </div>

        <!-- Pagination -->
        <div
          v-if="adminUsersStore.pagination.total > 0"
          class="flex items-center justify-between pt-4 text-xs text-gray-500"
        >
          <span>
            Halaman {{ adminUsersStore.pagination.current_page }} dari {{ adminUsersStore.pagination.last_page }}
            ({{ adminUsersStore.pagination.total }} pengguna)
          </span>
          <div class="flex items-center gap-1.5">
            <Button
              variant="outline"
              size="icon"
              class="h-7 w-7 border-gray-200"
              :disabled="adminUsersStore.pagination.current_page <= 1 || adminUsersStore.loading"
              @click="goToPage(adminUsersStore.pagination.current_page - 1)"
            >
              <ChevronLeft class="w-3.5 h-3.5" />
            </Button>
            <Button
              variant="outline"
              size="icon"
              class="h-7 w-7 border-gray-200"
              :disabled="adminUsersStore.pagination.current_page >= adminUsersStore.pagination.last_page || adminUsersStore.loading"
              @click="goToPage(adminUsersStore.pagination.current_page + 1)"
            >
              <ChevronRight class="w-3.5 h-3.5" />
            </Button>
          </div>
        </div>
      </CardContent>
    </Card>

    <!-- Create User Modal -->
    <Dialog v-model:open="showCreateModal">
      <DialogContent class="sm:max-w-[460px]">
        <DialogHeader>
          <DialogTitle class="text-base font-bold">Tambah Pengguna Baru</DialogTitle>
          <DialogDescription class="text-xs text-gray-500">
            Buat akun penilai, pemohon, atau administrator baru.
          </DialogDescription>
        </DialogHeader>

        <Alert v-if="formError" variant="destructive" class="py-2">
          <AlertDescription class="text-xs">{{ formError }}</AlertDescription>
        </Alert>

        <form @submit.prevent="submitCreate" class="space-y-3.5">
          <div class="space-y-1">
            <label class="text-xs font-semibold text-gray-700">Nama Lengkap</label>
            <Input v-model="createForm.name" required class="text-sm" />
          </div>
          <div class="space-y-1">
            <label class="text-xs font-semibold text-gray-700">Email</label>
            <Input v-model="createForm.email" type="email" required class="text-sm" />
          </div>
          <div class="space-y-1">
            <label class="text-xs font-semibold text-gray-700">Role</label>
            <Select v-model="createForm.role">
              <SelectTrigger class="text-sm"><SelectValue /></SelectTrigger>
              <SelectContent>
                <SelectItem value="penilai">Penilai</SelectItem>
                <SelectItem value="pemohon">Pemohon</SelectItem>
                <SelectItem value="admin">Admin</SelectItem>
              </SelectContent>
            </Select>
          </div>
          <div class="space-y-1">
            <label class="text-xs font-semibold text-gray-700">Kata Sandi Awal</label>
            <Input
              v-model="createForm.password"
              type="password"
              required
              placeholder="Min. 8 karakter, huruf besar & angka"
              class="text-sm"
            />
          </div>
          <label class="flex items-center gap-2 text-xs font-medium text-gray-700 cursor-pointer pt-1">
            <input v-model="createForm.is_active" type="checkbox" class="rounded border-gray-300" />
            <span>Akun langsung aktif</span>
          </label>

          <DialogFooter class="pt-2">
            <Button type="button" variant="outline" size="sm" @click="showCreateModal = false">Batal</Button>
            <Button type="submit" size="sm" :disabled="adminUsersStore.saving" class="bg-[#ff6565] hover:bg-[#fa5252] text-white">
              Simpan
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>

    <!-- Edit User Modal -->
    <Dialog v-model:open="showEditModal">
      <DialogContent class="sm:max-w-[460px]">
        <DialogHeader>
          <DialogTitle class="text-base font-bold">Edit Pengguna</DialogTitle>
          <DialogDescription class="text-xs text-gray-500">
            Ubah data, role, atau status aktif akun.
          </DialogDescription>
        </DialogHeader>

        <Alert v-if="formError" variant="destructive" class="py-2">
          <AlertDescription class="text-xs">{{ formError }}</AlertDescription>
        </Alert>

        <form @submit.prevent="submitEdit" class="space-y-3.5">
          <div class="space-y-1">
            <label class="text-xs font-semibold text-gray-700">Nama Lengkap</label>
            <Input v-model="editForm.name" required class="text-sm" />
          </div>
          <div class="space-y-1">
            <label class="text-xs font-semibold text-gray-700">Email</label>
            <Input v-model="editForm.email" type="email" required class="text-sm" />
          </div>
          <div class="space-y-1">
            <label class="text-xs font-semibold text-gray-700">Role</label>
            <Select v-model="editForm.role" :disabled="editingUser?.id === authStore.user?.id">
              <SelectTrigger class="text-sm"><SelectValue /></SelectTrigger>
              <SelectContent>
                <SelectItem value="penilai">Penilai</SelectItem>
                <SelectItem value="pemohon">Pemohon</SelectItem>
                <SelectItem value="admin">Admin</SelectItem>
              </SelectContent>
            </Select>
          </div>
          <label class="flex items-center gap-2 text-xs font-medium text-gray-700 cursor-pointer pt-1">
            <input
              v-model="editForm.is_active"
              type="checkbox"
              :disabled="editingUser?.id === authStore.user?.id"
              class="rounded border-gray-300"
            />
            <span>Akun aktif</span>
          </label>

          <DialogFooter class="pt-2">
            <Button type="button" variant="outline" size="sm" @click="showEditModal = false">Batal</Button>
            <Button type="submit" size="sm" :disabled="adminUsersStore.saving" class="bg-[#ff6565] hover:bg-[#fa5252] text-white">
              Perbarui
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>

    <!-- Reset Password Modal -->
    <Dialog v-model:open="showResetModal">
      <DialogContent class="sm:max-w-[440px]">
        <DialogHeader>
          <DialogTitle class="text-base font-bold">Reset Kata Sandi</DialogTitle>
          <DialogDescription class="text-xs text-gray-500">
            Tetapkan kata sandi baru untuk {{ resetTargetUser?.email }}. Sesi aktif pengguna akan dihentikan.
          </DialogDescription>
        </DialogHeader>

        <Alert v-if="formError" variant="destructive" class="py-2">
          <AlertDescription class="text-xs">{{ formError }}</AlertDescription>
        </Alert>

        <form @submit.prevent="submitResetPassword" class="space-y-3.5">
          <div class="space-y-1">
            <label class="text-xs font-semibold text-gray-700">Kata Sandi Baru</label>
            <Input v-model="resetForm.password" type="password" required class="text-sm" />
          </div>
          <div class="space-y-1">
            <label class="text-xs font-semibold text-gray-700">Konfirmasi Kata Sandi Baru</label>
            <Input v-model="resetForm.password_confirmation" type="password" required class="text-sm" />
          </div>

          <DialogFooter class="pt-2">
            <Button type="button" variant="outline" size="sm" @click="showResetModal = false">Batal</Button>
            <Button type="submit" size="sm" :disabled="adminUsersStore.saving" class="bg-[#ff6565] hover:bg-[#fa5252] text-white">
              Reset Kata Sandi
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, watch, onMounted } from 'vue'
import { toast } from 'vue-sonner'
import { Card, CardHeader, CardContent } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import { Input } from '@/components/ui/input'
import { Alert, AlertDescription } from '@/components/ui/alert'
import {
  Select,
  SelectTrigger,
  SelectValue,
  SelectContent,
  SelectItem,
} from '@/components/ui/select'
import { Table, TableHeader, TableBody, TableHead, TableRow, TableCell } from '@/components/ui/table'
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogDescription,
  DialogFooter,
} from '@/components/ui/dialog'
import { UserPlus, Search, Pencil, KeyRound, ChevronLeft, ChevronRight, Loader2 } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'
import { useAdminUsersStore } from '@/stores/adminUsers'
import { formatDate } from '@/utils/formatters'
import type { User, UserRole } from '@/types'

const authStore = useAuthStore()
const adminUsersStore = useAdminUsersStore()

const searchQuery = ref('')
const roleFilter = ref('all')
const statusFilter = ref('all')
const currentPage = ref(1)

const showCreateModal = ref(false)
const showEditModal = ref(false)
const showResetModal = ref(false)
const formError = ref('')

const createForm = reactive({
  name: '',
  email: '',
  password: '',
  role: 'penilai' as UserRole,
  is_active: true,
})

const editingUser = ref<User | null>(null)
const editForm = reactive({
  name: '',
  email: '',
  role: 'pemohon' as UserRole,
  is_active: true,
})

const resetTargetUser = ref<User | null>(null)
const resetForm = reactive({
  password: '',
  password_confirmation: '',
})

async function loadUsers(page = currentPage.value) {
  currentPage.value = page
  const params: Record<string, string | number> = { page, per_page: 15 }
  if (searchQuery.value.trim()) params.search = searchQuery.value.trim()
  if (roleFilter.value !== 'all') params.role = roleFilter.value
  if (statusFilter.value !== 'all') params.is_active = statusFilter.value
  await adminUsersStore.fetchUsers(params)
}

function goToPage(page: number) {
  if (page < 1 || page > adminUsersStore.pagination.last_page) return
  loadUsers(page)
}

let searchTimer: ReturnType<typeof setTimeout> | null = null
watch(searchQuery, () => {
  if (searchTimer) clearTimeout(searchTimer)
  searchTimer = setTimeout(() => loadUsers(1), 300)
})

watch([roleFilter, statusFilter], () => {
  loadUsers(1)
})

function extractErrorMessage(err: any, fallback: string): string {
  const errors = err.response?.data?.errors
  const firstErr = errors ? (Object.values(errors).flat()[0] as string | undefined) : undefined
  return firstErr ?? err.response?.data?.message ?? fallback
}

function openCreateDialog() {
  formError.value = ''
  createForm.name = ''
  createForm.email = ''
  createForm.password = ''
  createForm.role = 'penilai'
  createForm.is_active = true
  showCreateModal.value = true
}

async function submitCreate() {
  formError.value = ''
  try {
    await adminUsersStore.createUser({ ...createForm })
    showCreateModal.value = false
    toast.success('Pengguna baru berhasil ditambahkan.')
    await loadUsers(1)
  } catch (err: any) {
    formError.value = extractErrorMessage(err, 'Gagal menambahkan pengguna.')
  }
}

function openEditDialog(user: User) {
  formError.value = ''
  editingUser.value = user
  editForm.name = user.name
  editForm.email = user.email
  editForm.role = (user.role ?? 'pemohon') as UserRole
  editForm.is_active = user.is_active !== false
  showEditModal.value = true
}

async function submitEdit() {
  if (!editingUser.value) return
  formError.value = ''
  try {
    await adminUsersStore.updateUser(editingUser.value.id, { ...editForm })
    showEditModal.value = false
    toast.success('Data pengguna berhasil diperbarui.')
    await loadUsers()
  } catch (err: any) {
    formError.value = extractErrorMessage(err, 'Gagal memperbarui pengguna.')
  }
}

function openResetDialog(user: User) {
  formError.value = ''
  resetTargetUser.value = user
  resetForm.password = ''
  resetForm.password_confirmation = ''
  showResetModal.value = true
}

async function submitResetPassword() {
  if (!resetTargetUser.value) return
  formError.value = ''
  if (resetForm.password !== resetForm.password_confirmation) {
    formError.value = 'Konfirmasi kata sandi tidak cocok.'
    return
  }
  try {
    await adminUsersStore.resetPassword(resetTargetUser.value.id, { ...resetForm })
    showResetModal.value = false
    toast.success('Kata sandi pengguna berhasil direset.')
  } catch (err: any) {
    formError.value = extractErrorMessage(err, 'Gagal mereset kata sandi.')
  }
}

onMounted(() => {
  loadUsers(1)
})
</script>

