<template>
  <div class="max-w-[760px] mx-auto space-y-5">
    <div>
      <h1 class="text-xl font-bold text-gray-900">Pengaturan Akun</h1>
      <p class="text-[13px] text-gray-500 mt-0.5">
        Kelola informasi profil dan keamanan kata sandi akun Anda
      </p>
    </div>

    <!-- Profile Details -->
    <Card class="border-gray-200">
      <CardHeader class="px-6 pt-6 pb-3">
        <CardTitle class="text-[15px] font-bold text-gray-900">Informasi Profil</CardTitle>
        <CardDescription class="text-xs text-gray-400">
          Email dan role akun dikelola oleh administrator sistem.
        </CardDescription>
      </CardHeader>
      <CardContent class="px-6 pb-6">
        <form @submit.prevent="handleSaveProfile" class="space-y-4">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-1.5">
              <label class="text-xs font-semibold text-gray-700">Email</label>
              <Input :model-value="authStore.user?.email ?? ''" disabled class="bg-gray-50 text-sm" />
            </div>
            <div class="space-y-1.5">
              <label class="text-xs font-semibold text-gray-700">Role</label>
              <Input
                :model-value="(authStore.userRole ?? '-').toUpperCase()"
                disabled
                class="bg-gray-50 text-sm font-semibold"
              />
            </div>
          </div>

          <div class="space-y-1.5">
            <label for="profile-name" class="text-xs font-semibold text-gray-700">Nama Lengkap</label>
            <Input
              id="profile-name"
              v-model="profileName"
              required
              placeholder="Masukkan nama lengkap"
              class="text-sm"
            />
          </div>

          <div class="flex justify-end pt-2">
            <Button
              type="submit"
              size="sm"
              :disabled="savingProfile || !profileName.trim()"
              class="bg-[#ff6565] hover:bg-[#fa5252] text-white gap-1.5"
            >
              <Loader2 v-if="savingProfile" class="w-4 h-4 animate-spin" />
              <Save v-else class="w-4 h-4" />
              <span>Simpan Profil</span>
            </Button>
          </div>
        </form>
      </CardContent>
    </Card>

    <!-- Password Change -->
    <Card class="border-gray-200">
      <CardHeader class="px-6 pt-6 pb-3">
        <CardTitle class="text-[15px] font-bold text-gray-900">Ubah Kata Sandi</CardTitle>
        <CardDescription class="text-xs text-gray-400">
          Gunakan minimal 8 karakter dengan kombinasi huruf besar, huruf kecil, dan angka.
        </CardDescription>
      </CardHeader>
      <CardContent class="px-6 pb-6">
        <Alert v-if="passwordError" variant="destructive" class="mb-4 py-2.5">
          <AlertDescription class="text-xs">{{ passwordError }}</AlertDescription>
        </Alert>

        <form @submit.prevent="handleChangePassword" class="space-y-4">
          <div class="space-y-1.5">
            <label for="current-pw" class="text-xs font-semibold text-gray-700">Kata Sandi Saat Ini</label>
            <Input
              id="current-pw"
              v-model="pwForm.current_password"
              type="password"
              required
              autocomplete="current-password"
              class="text-sm"
            />
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-1.5">
              <label for="new-pw" class="text-xs font-semibold text-gray-700">Kata Sandi Baru</label>
              <Input
                id="new-pw"
                v-model="pwForm.password"
                type="password"
                required
                autocomplete="new-password"
                class="text-sm"
              />
            </div>

            <div class="space-y-1.5">
              <label for="confirm-pw" class="text-xs font-semibold text-gray-700">Konfirmasi Kata Sandi Baru</label>
              <Input
                id="confirm-pw"
                v-model="pwForm.password_confirmation"
                type="password"
                required
                autocomplete="new-password"
                class="text-sm"
              />
            </div>
          </div>

          <div class="flex justify-end pt-2">
            <Button
              type="submit"
              size="sm"
              :disabled="savingPassword"
              class="bg-[#ff6565] hover:bg-[#fa5252] text-white gap-1.5"
            >
              <Loader2 v-if="savingPassword" class="w-4 h-4 animate-spin" />
              <KeyRound v-else class="w-4 h-4" />
              <span>Perbarui Kata Sandi</span>
            </Button>
          </div>
        </form>
      </CardContent>
    </Card>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive } from 'vue'
import { toast } from 'vue-sonner'
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Save, KeyRound, Loader2 } from 'lucide-vue-next'
import { useAuthStore } from '@/stores/auth'

const authStore = useAuthStore()

const profileName = ref(authStore.userName)
const savingProfile = ref(false)

const pwForm = reactive({
  current_password: '',
  password: '',
  password_confirmation: '',
})
const savingPassword = ref(false)
const passwordError = ref('')

async function handleSaveProfile() {
  if (!profileName.value.trim()) return
  savingProfile.value = true
  try {
    await authStore.updateProfile(profileName.value.trim())
    toast.success('Profil berhasil diperbarui.')
  } catch (err: any) {
    toast.error(err.response?.data?.message ?? 'Gagal memperbarui profil.')
  } finally {
    savingProfile.value = false
  }
}

async function handleChangePassword() {
  passwordError.value = ''
  if (pwForm.password !== pwForm.password_confirmation) {
    passwordError.value = 'Konfirmasi kata sandi baru tidak cocok.'
    return
  }

  savingPassword.value = true
  try {
    await authStore.updatePassword(pwForm)
    pwForm.current_password = ''
    pwForm.password = ''
    pwForm.password_confirmation = ''
    toast.success('Kata sandi berhasil diperbarui.')
  } catch (err: any) {
    const errors = err.response?.data?.errors
    const firstErr = errors ? (Object.values(errors).flat()[0] as string | undefined) : undefined
    passwordError.value = firstErr ?? err.response?.data?.message ?? 'Gagal memperbarui kata sandi.'
  } finally {
    savingPassword.value = false
  }
}
</script>

