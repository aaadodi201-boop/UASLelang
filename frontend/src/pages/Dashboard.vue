<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/api/axios'
import { useAuthStore } from '@/stores/auth'
import { useToast } from 'vue-toastification'

interface Auction {
  id: number
  user_id: number
  title: string
  description: string
  starting_price: number
  bid_increment: number
  current_price: number
  start_time: string | null
  end_time: string
  status: 'scheduled' | 'active' | 'ended'
  created_at: string
  user?: { id: number; name: string }
}

const authStore = useAuthStore()
const router = useRouter()
const toast = useToast()

const auctions = ref<Auction[]>([])
const loading = ref(true)
const searchQuery = ref('')
const now = ref(new Date())
let countdownInterval: any = null

const fetchAuctions = async () => {
  loading.value = true
  try {
    const response = await api.get('/auctions')
    auctions.value = response.data
  } catch {
    toast.error('Gagal mengambil data lelang.')
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchAuctions()
  countdownInterval = setInterval(() => { now.value = new Date() }, 1000)
})
onUnmounted(() => { if (countdownInterval) clearInterval(countdownInterval) })

const isExpired = (endTimeStr: string) => new Date(endTimeStr).getTime() <= now.value.getTime()

const formatCountdown = (endTimeStr: string, startTimeStr: string | null, status: string) => {
  if (status === 'ended') return 'Selesai'
  if (status === 'scheduled' && startTimeStr) {
    const diff = new Date(startTimeStr).getTime() - now.value.getTime()
    if (diff > 0) {
      const h = Math.floor(diff / 3600000)
      const m = Math.floor((diff % 3600000) / 60000)
      return `Mulai dalam ${h}j ${m}m`
    }
  }
  const diff = new Date(endTimeStr).getTime() - now.value.getTime()
  if (diff <= 0) return 'Menunggu Penutupan...'
  const d = Math.floor(diff / 86400000)
  const h = Math.floor((diff % 86400000) / 3600000)
  const m = Math.floor((diff % 3600000) / 60000)
  const s = Math.floor((diff % 60000) / 1000)
  if (d > 0) return `${d}h ${h}j ${m}m`
  if (h > 0) return `${h}j ${m}m ${s}d`
  return `${m}m ${s}d`
}

const formatPrice = (value: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value)

const filtered = computed(() => {
  if (!searchQuery.value) return auctions.value
  const q = searchQuery.value.toLowerCase()
  return auctions.value.filter(a =>
    a.title.toLowerCase().includes(q) || a.description.toLowerCase().includes(q)
  )
})

const activeAuctions = computed(() =>
  filtered.value.filter(a => a.status === 'active' && !isExpired(a.end_time))
)
const scheduledAuctions = computed(() =>
  filtered.value.filter(a => a.status === 'scheduled')
)
const endedAuctions = computed(() =>
  filtered.value.filter(a => a.status === 'ended' || isExpired(a.end_time))
)
</script>

<template>
  <div class="space-y-10">

    <!-- Hero Banner -->
    <div class="relative overflow-hidden rounded-2xl p-8 sm:p-12" style="background-color:#0F172A;">
      <div class="absolute -top-20 -right-20 w-72 h-72 rounded-full opacity-10" style="background-color:#F59E0B;"></div>
      <div class="absolute -bottom-20 -left-20 w-72 h-72 rounded-full opacity-5" style="background-color:#F59E0B;"></div>
      <div class="relative z-10 max-w-2xl">
        <p class="text-sm font-semibold mb-3 uppercase tracking-widest" style="color:#F59E0B;">Tempat Lelang Online yang Aman dan Transparan</p>
        <h1 class="text-3xl sm:text-5xl font-extrabold text-white leading-tight">
          Temukan &amp; Tawar<br/>Barang Impian Anda
        </h1>
        <p class="mt-4 text-base sm:text-lg" style="color:rgba(255,255,255,0.6);">
          Platform lelang daring real-time. Ajukan penawaran terbaik dan jadilah pemenang.
        </p>
        <div class="mt-8 flex flex-wrap gap-3">
          <router-link
            to="/create"
            class="px-6 py-3 rounded-lg font-semibold text-sm text-gray-900 transition-all active:scale-95"
            style="background-color:#F59E0B;"
          >
            Mulai Jual Barang
          </router-link>
          <a
            href="#lelang-aktif"
            class="px-6 py-3 rounded-lg font-semibold text-sm text-white border transition-all"
            style="border-color:rgba(255,255,255,0.2); background:rgba(255,255,255,0.05);"
          >
            Jelajahi Lelang
          </a>
        </div>
      </div>
    </div>

    <!-- Search Bar -->
    <div class="relative max-w-xl">
      <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
        <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
        </svg>
      </div>
      <input
        v-model="searchQuery"
        type="text"
        placeholder="Cari lelang berdasarkan judul atau deskripsi..."
        class="form-input pl-11"
        style="box-shadow:0 1px 3px rgba(0,0,0,0.07);"
      />
    </div>

    <!-- Loading -->
    <div v-if="loading" class="flex justify-center py-20">
      <div class="flex flex-col items-center gap-3">
        <div class="h-10 w-10 rounded-full border-4 border-t-transparent animate-spin" style="border-color:#E5E7EB; border-top-color:#0F172A;"></div>
        <span class="text-sm text-gray-500">Memuat daftar lelang...</span>
      </div>
    </div>

    <template v-else>
      <!-- Section: Lelang Aktif -->
      <section id="lelang-aktif">
        <div class="flex items-center gap-3 mb-5">
          <div class="h-6 w-1.5 rounded-full" style="background-color:#22C55E;"></div>
          <h2 class="text-xl font-bold text-gray-900">Lelang Aktif</h2>
          <span class="ml-1 text-sm font-medium px-2.5 py-0.5 rounded-full" style="background-color:#DCFCE7; color:#15803D;">
            {{ activeAuctions.length }}
          </span>
        </div>

        <div v-if="activeAuctions.length === 0" class="card p-8 text-center text-gray-400 text-sm">
          Tidak ada lelang aktif saat ini.
        </div>
        <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
          <div v-for="auction in activeAuctions" :key="auction.id" class="card overflow-hidden flex flex-col">
            <!-- Foto Barang -->
            <div class="h-36 flex items-center justify-center relative" style="background: linear-gradient(135deg, #0F172A 0%, #1E3A5F 100%);">
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="rgba(255,255,255,0.15)" class="w-20 h-20 absolute">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
              </svg>
              <div class="absolute top-3 left-3">
                <span class="badge-active">
                  <span class="w-1.5 h-1.5 rounded-full bg-green-500 animate-pulse"></span>
                  Aktif
                </span>
              </div>
              <p class="relative z-10 text-center px-4 text-white font-bold text-base line-clamp-2">{{ auction.title }}</p>
            </div>
            <!-- Card Body -->
            <div class="p-5 flex-grow flex flex-col justify-between">
              <div>
                <p class="text-xs text-gray-500 mb-1">Oleh: <span class="font-medium text-gray-700">{{ auction.user?.name || 'Anonim' }}</span></p>
                <p class="text-sm text-gray-600 line-clamp-2 mb-4">{{ auction.description }}</p>
              </div>
              <div class="space-y-3">
                <div class="flex justify-between items-end py-3 border-t border-b border-gray-100">
                  <div>
                    <span class="block text-xs text-gray-400 uppercase tracking-wide font-semibold">Harga Awal</span>
                    <span class="text-sm font-semibold text-gray-700">{{ formatPrice(auction.starting_price) }}</span>
                  </div>
                  <div class="text-right">
                    <span class="block text-xs text-gray-400 uppercase tracking-wide font-semibold">Harga Saat Ini</span>
                    <span class="text-lg font-extrabold" style="color:#F59E0B;">{{ formatPrice(auction.current_price) }}</span>
                  </div>
                </div>
                <div class="flex items-center justify-between">
                  <span class="text-xs text-gray-500 flex items-center gap-1">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3.5 h-3.5 text-gray-400">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Sisa Waktu:
                  </span>
                  <span class="text-xs font-bold font-mono px-2 py-1 rounded" style="background-color:#DCFCE7; color:#15803D;">
                    {{ formatCountdown(auction.end_time, auction.start_time, auction.status) }}
                  </span>
                </div>
                <router-link
                  :to="`/auction/${auction.id}`"
                  class="block w-full text-center py-2.5 rounded-lg text-sm font-semibold text-white transition-all active:scale-95"
                  style="background-color:#0F172A;"
                >
                  Detail &amp; Tawar
                </router-link>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Section: Lelang Terjadwal -->
      <section v-if="scheduledAuctions.length > 0">
        <div class="flex items-center gap-3 mb-5">
          <div class="h-6 w-1.5 rounded-full bg-gray-400"></div>
          <h2 class="text-xl font-bold text-gray-900">Lelang Terjadwal</h2>
          <span class="ml-1 text-sm font-medium px-2.5 py-0.5 rounded-full bg-gray-100 text-gray-600">
            {{ scheduledAuctions.length }}
          </span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
          <div v-for="auction in scheduledAuctions" :key="auction.id" class="card overflow-hidden flex flex-col">
            <div class="h-36 flex items-center justify-center relative" style="background: linear-gradient(135deg, #374151 0%, #4B5563 100%);">
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="rgba(255,255,255,0.12)" class="w-20 h-20 absolute">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
              <div class="absolute top-3 left-3">
                <span class="badge-scheduled">
                  <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                  Terjadwal
                </span>
              </div>
              <p class="relative z-10 text-center px-4 text-white font-bold text-base line-clamp-2">{{ auction.title }}</p>
            </div>
            <div class="p-5 flex-grow flex flex-col justify-between">
              <div>
                <p class="text-xs text-gray-500 mb-1">Oleh: <span class="font-medium text-gray-700">{{ auction.user?.name || 'Anonim' }}</span></p>
                <p class="text-sm text-gray-600 line-clamp-2 mb-4">{{ auction.description }}</p>
              </div>
              <div class="space-y-3">
                <div class="flex justify-between items-end py-3 border-t border-b border-gray-100">
                  <div>
                    <span class="block text-xs text-gray-400 uppercase tracking-wide font-semibold">Harga Awal</span>
                    <span class="text-sm font-semibold text-gray-700">{{ formatPrice(auction.starting_price) }}</span>
                  </div>
                  <div class="text-right">
                    <span class="block text-xs text-gray-400 uppercase tracking-wide font-semibold">Harga Saat Ini</span>
                    <span class="text-lg font-extrabold" style="color:#F59E0B;">{{ formatPrice(auction.current_price) }}</span>
                  </div>
                </div>
                <div class="flex items-center justify-between">
                  <span class="text-xs text-gray-500">Mulai:</span>
                  <span class="text-xs font-bold font-mono px-2 py-1 rounded bg-gray-100 text-gray-600">
                    {{ formatCountdown(auction.end_time, auction.start_time, auction.status) }}
                  </span>
                </div>
                <router-link
                  :to="`/auction/${auction.id}`"
                  class="block w-full text-center py-2.5 rounded-lg text-sm font-semibold transition-all active:scale-95 border"
                  style="border-color:#E5E7EB; color:#374151; background:#ffffff;"
                >
                  Lihat Detail
                </router-link>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Section: Lelang Berakhir -->
      <section v-if="endedAuctions.length > 0">
        <div class="flex items-center gap-3 mb-5">
          <div class="h-6 w-1.5 rounded-full" style="background-color:#EF4444;"></div>
          <h2 class="text-xl font-bold text-gray-900">Lelang Berakhir</h2>
          <span class="ml-1 text-sm font-medium px-2.5 py-0.5 rounded-full" style="background-color:#FEE2E2; color:#B91C1C;">
            {{ endedAuctions.length }}
          </span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
          <div v-for="auction in endedAuctions" :key="auction.id" class="card overflow-hidden flex flex-col opacity-80">
            <div class="h-36 flex items-center justify-center relative" style="background: linear-gradient(135deg, #7F1D1D 0%, #991B1B 100%);">
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="rgba(255,255,255,0.12)" class="w-20 h-20 absolute">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
              <div class="absolute top-3 left-3">
                <span class="badge-ended">Selesai</span>
              </div>
              <p class="relative z-10 text-center px-4 text-white font-bold text-base line-clamp-2">{{ auction.title }}</p>
            </div>
            <div class="p-5 flex-grow flex flex-col justify-between">
              <div>
                <p class="text-xs text-gray-500 mb-1">Oleh: <span class="font-medium text-gray-700">{{ auction.user?.name || 'Anonim' }}</span></p>
                <p class="text-sm text-gray-600 line-clamp-2 mb-4">{{ auction.description }}</p>
              </div>
              <div class="space-y-3">
                <div class="flex justify-between items-end py-3 border-t border-b border-gray-100">
                  <div>
                    <span class="block text-xs text-gray-400 uppercase tracking-wide font-semibold">Harga Awal</span>
                    <span class="text-sm font-semibold text-gray-700">{{ formatPrice(auction.starting_price) }}</span>
                  </div>
                  <div class="text-right">
                    <span class="block text-xs text-gray-400 uppercase tracking-wide font-semibold">Harga Final</span>
                    <span class="text-lg font-extrabold text-gray-700">{{ formatPrice(auction.current_price) }}</span>
                  </div>
                </div>
                <router-link
                  :to="`/auction/${auction.id}`"
                  class="block w-full text-center py-2.5 rounded-lg text-sm font-semibold transition-all border"
                  style="border-color:#E5E7EB; color:#6B7280; background:#F9FAFB;"
                >
                  Lihat Detail
                </router-link>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Empty state when search returns nothing -->
      <div v-if="!loading && filtered.length === 0" class="card p-16 text-center">
        <svg class="mx-auto h-12 w-12 text-gray-300 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
        </svg>
        <h3 class="text-lg font-semibold text-gray-700">Tidak ada lelang ditemukan</h3>
        <p class="mt-1 text-sm text-gray-500">Coba ubah kata kunci atau buat lelang baru.</p>
        <router-link
          to="/create"
          class="mt-6 inline-flex btn-primary text-sm"
        >
          Buat Lelang Baru
        </router-link>
      </div>
    </template>
  </div>
</template>
