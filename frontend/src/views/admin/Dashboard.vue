<template>
  <div class="max-w-[1200px] mx-auto flex flex-col gap-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h1 class="text-xl font-bold text-gray-900 leading-tight">Dashboard Administrator</h1>
        <p class="text-[13px] text-gray-500 mt-0.5">
          Ringkasan akun pengguna dan kontrol akses sistem DocuFlow
        </p>
      </div>
      <Button as-child class="font-semibold gap-1.5 bg-[#ff6565] hover:bg-[#fa5252] text-white shadow-sm h-9 px-4 text-[13px]">
        <router-link to="/admin/users">
          <Users class="w-4 h-4" />
          <span>Kelola Pengguna</span>
        </router-link>
      </Button>
    </div>

    <!-- Stat Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
      <StatCard label="Total Akun" :value="summary.total" icon="mdi:account-group-outline" variant="default" />
      <StatCard label="Aktif" :value="summary.active" icon="mdi:account-check-outline" variant="success" />
      <StatCard label="Nonaktif" :value="summary.inactive" icon="mdi:account-off-outline" variant="danger" />
      <StatCard label="Pemohon" :value="summary.by_role.pemohon" icon="mdi:account-outline" variant="primary" />
      <StatCard label="Penilai" :value="summary.by_role.penilai" icon="mdi:shield-account-outline" variant="warning" />
      <StatCard label="Admin" :value="summary.by_role.admin" icon="mdi:cog-outline" variant="default" />
    </div>

    <Card class="border-gray-200">
      <CardHeader class="px-5 pt-5 pb-3 flex flex-row items-center justify-between">
        <div>
          <CardTitle class="text-[15px] font-bold text-gray-900">Pengguna Terbaru</CardTitle>
          <CardDescription class="text-xs text-gray-400 mt-0.5">
            5 akun yang terakhir terdaftar atau ditambahkan ke sistem
          </CardDescription>
        </div>
        <Button as-child variant="outline" size="sm" class="text-xs h-8">
          <router-link to="/admin/users">Lihat Semua</router-link>
        </Button>
      </CardHeader>
      <CardContent class="px-5 pb-5">
        <div class="rounded-lg border border-gray-200 overflow-hidden">
          <Table>
            <TableHeader>
              <TableRow class="bg-gray-50 hover:bg-gray-50">
                <TableHead class="text-xs font-semibold text-gray-500">Nama</TableHead>
                <TableHead class="text-xs font-semibold text-gray-500">Email</TableHead>
                <TableHead class="text-xs font-semibold text-gray-500">Role</TableHead>
                <TableHead class="text-xs font-semibold text-gray-500">Status</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              <TableRow v-if="adminUsersStore.loading">
                <TableCell colspan="4" class="h-24 text-center text-xs text-gray-400">
                  Memuat data pengguna...
                </TableCell>
              </TableRow>
              <TableRow v-for="u in adminUsersStore.users.slice(0, 5)" :key="u.id" v-else>
                <TableCell class="text-[13px] font-semibold text-gray-900">{{ u.name }}</TableCell>
                <TableCell class="text-xs text-gray-500">{{ u.email }}</TableCell>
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
              </TableRow>
            </TableBody>
          </Table>
        </div>
      </CardContent>
    </Card>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import { Table, TableHeader, TableBody, TableHead, TableRow, TableCell } from '@/components/ui/table'
import { Users } from 'lucide-vue-next'
import StatCard from '@/components/StatCard.vue'
import { useAdminUsersStore } from '@/stores/adminUsers'

const adminUsersStore = useAdminUsersStore()
const summary = computed(() => adminUsersStore.summary)

onMounted(() => {
  adminUsersStore.fetchUsers({ per_page: 5 })
})
</script>

