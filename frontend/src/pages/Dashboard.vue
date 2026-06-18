<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import api from '@/api/axios'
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

const toast = useToast()
const auctions = ref<Auction[]>([])
const loading = ref(true)
const searchQuery = ref('')
const activeTab = ref<'all' | 'active' | 'ended'>('all')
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

const isAuctionExpired = (endTimeStr: string) =>
  new Date(endTimeStr).getTime() <= now.value.getTime()

const formatCountdown = (endTimeStr: string, startTimeStr: string | null, status: string) => {
  if (status === 'ended') return 'Telah Selesai'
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
  const days    = Math.floor(diff / 86400000)
  const hours   = Math.floor((diff % 86400000) / 3600000)
  const minutes = Math.floor((diff % 3600000) / 60000)
  const seconds = Math.floor((diff % 60000) / 1000)
  if (days > 0)  return `${days}h ${hours}j ${minutes}m`
  if (hours > 0) return `${hours}j ${minutes}m ${seconds}d`
  return `${minutes}m ${seconds}d`
}

const formatPrice = (value: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value)

const filteredAuctions = computed(() => {
  return auctions.value.filter((auction) => {
    const matchesSearch =
      auction.title.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
      auction.description.toLowerCase().includes(searchQuery.value.toLowerCase())
    const expired = isAuctionExpired(auction.end_time)
    const matchesTab =
      activeTab.value === 'all' ||
      (activeTab.value === 'active' && auction.status === 'active' && !expired) ||
      (activeTab.value === 'ended' && (auction.status === 'ended' || expired))
    return matchesSearch && matchesTab
  })
})
</script>

<template>
  <div>
    <!-- Hero Banner -->
    <div class="relative overflow-hidden rounded-3xl bg-slate-900 border border-slate-800 p-8 sm:p-12 mb-12 shadow-2xl">
      <div class="absolute inset-0 bg-gradient-to-r from-violet-600/10 to-indigo-500/10 z-0"></div>
      <div class="absolute -top-32 -right-32 w-96 h-96 bg-violet-500/10 rounded-full blur-3xl"></div>
      <div class="absolute -bottom-32 -left-32 w-96 h-96 bg-indigo-500/10 rounded-full blur-3xl"></div>
      <div class="relative z-10 max-w-2xl">
        <h1 class="text-3xl sm:text-5xl font-extrabold bg-gradient-to-r from-violet-200 via-indigo-200 to-white bg-clip-text text-transparent leading-tight tracking-wide">
          Temukan &amp; Tawar Barang Impian Anda
        </h1>
        <p class="mt-4 text-slate-400 sm:text-lg">
          Platform lelang daring real-time. Ajukan penawaran terbaik Anda dan jadilah pemenang dalam hitungan detik.
        </p>
        <div class="mt-8 flex flex-wrap gap-4">
          <router-link to="/create"
            class="px-6 py-3 rounded-xl bg-gradient-to-r from-violet-600 to-indigo-600 font-medium text-white hover:from-violet-500 hover:to-indigo-500 transition-all shadow-lg shadow-violet-600/30 active:scale-95">
            Mulai Jual Barang
          </router-link>
          <a href="#explore"
            class="px-6 py-3 rounded-xl bg-slate-800 hover:bg-slate-700 font-medium text-slate-200 border border-slate-700 transition-all active:scale-95">
            Jelajahi Lelang
          </a>
        </div>
      </div>
    </div>

    <!-- Search & Filter -->
    <div id="explore" class="mb-8 space-y-4 sm:space-y-0 sm:flex sm:items-center sm:justify-between gap-4">
      <div class="flex bg-slate-900 border border-slate-800 p-1 rounded-xl w-fit">
        <button @click="activeTab = 'all'"
          class="px-4 py-2 rounded-lg text-sm font-medium transition-all"
          :class="activeTab === 'all' ? 'bg-violet-600 text-white shadow-md' : 'text-slate-400 hover:text-slate-200'">
          Semua
        </button>
        <button @click="activeTab = 'active'"
          class="px-4 py-2 rounded-lg text-sm font-medium transition-all"
          :class="activeTab === 'active' ? 'bg-violet-600 text-white shadow-md' : 'text-slate-400 hover:text-slate-200'">
          Aktif
        </button>
        <button @click="activeTab = 'ended'"
          class="px-4 py-2 rounded-lg text-sm font-medium transition-all"
          :class="activeTab === 'ended' ? 'bg-violet-600 text-white shadow-md' : 'text-slate-400 hover:text-slate-200'">
          Selesai
        </button>
      </div>
      <div class="relative max-w-md w-full">
        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
          <svg class="h-5 w-5 text-slate-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
        </div>
        <input v-model="searchQuery" type="text" placeholder="Cari lelang berdasarkan judul..."
          class="block w-full pl-10 pr-3 py-2.5 border border-slate-800 rounded-xl bg-slate-900 text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-violet-500/50 focus:border-violet-500 transition-all text-sm" />
      </div>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="flex justify-center py-20">
      <div class="flex flex-col items-center gap-4">
        <svg class="animate-spin h-10 w-10 text-violet-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        <span class="text-slate-400 text-sm">Memuat daftar lelang...</span>
      </div>
    </div>

    <template v-else>
      <div v-if="filteredAuctions.length === 0" class="text-center py-20 border border-slate-800 rounded-3xl bg-slate-900/30">
        <svg class="mx-auto h-12 w-12 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
        </svg>
        <h3 class="mt-4 text-lg font-medium text-slate-300">Tidak ada lelang ditemukan</h3>
        <p class="mt-2 text-sm text-slate-500">Coba ganti kata kunci atau buat lelang baru.</p>
        <div class="mt-6">
          <router-link to="/create"
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-violet-600 text-sm font-medium text-white hover:bg-violet-500 transition-all shadow-md active:scale-95">
            Buat Lelang Baru
          </router-link>
        </div>
      </div>

      <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <div v-for="auction in filteredAuctions" :key="auction.id"
          class="group glass-panel rounded-2xl glow-card overflow-hidden flex flex-col justify-between">
          <div class="relative h-36 bg-gradient-to-tr from-indigo-950 to-violet-900 border-b border-slate-800 flex items-center justify-center overflow-hidden">
            <div class="absolute inset-0 bg-[linear-gradient(to_right,#80808012_1px,transparent_1px),linear-gradient(to_bottom,#80808012_1px,transparent_1px)] bg-[size:14px_24px]"></div>
            <div class="absolute top-4 left-4">
              <span v-if="auction.status === 'active' && !isAuctionExpired(auction.end_time)"
                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span> Aktif
              </span>
              <span v-else-if="auction.status === 'scheduled'"
                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-blue-500/10 text-blue-400 border border-blue-500/20">
                <span class="w-1.5 h-1.5 rounded-full bg-blue-400 animate-pulse"></span> Terjadwal
              </span>
              <span v-else
                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-rose-500/10 text-rose-400 border border-rose-500/20">
                Selesai
              </span>
            </div>
            <div class="text-center p-4">
              <h3 class="text-xl font-bold text-white line-clamp-1 group-hover:text-violet-300 transition-colors">{{ auction.title }}</h3>
              <p class="text-xs text-slate-400 mt-1">Oleh: <span class="text-slate-300 font-medium">{{ auction.user?.name || 'Anonim' }}</span></p>
            </div>
          </div>
          <div class="p-6 flex-grow flex flex-col justify-between">
            <p class="text-slate-400 text-sm line-clamp-2 mb-6">{{ auction.description }}</p>
            <div class="space-y-4">
              <div class="grid grid-cols-2 gap-4 py-3 border-y border-slate-800/80">
                <div>
                  <span class="block text-[10px] text-slate-500 uppercase tracking-wider font-semibold">Harga Awal</span>
                  <span class="text-sm font-semibold text-slate-300">{{ formatPrice(auction.starting_price) }}</span>
                </div>
                <div class="text-right">
                  <span class="block text-[10px] text-slate-500 uppercase tracking-wider font-semibold">Tawaran Tertinggi</span>
                  <span class="text-base font-extrabold text-violet-400">{{ formatPrice(auction.current_price) }}</span>
                </div>
              </div>
              <div class="flex items-center justify-between">
                <span class="text-xs text-slate-500 flex items-center gap-1">
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 text-violet-500">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                  </svg>
                  Waktu Tersisa:
                </span>
                <span class="text-xs font-bold font-mono px-2 py-1 rounded bg-slate-900 border border-slate-800"
                  :class="isAuctionExpired(auction.end_time) || auction.status === 'ended' ? 'text-rose-400' : 'text-indigo-300'">
                  {{ formatCountdown(auction.end_time, auction.start_time, auction.status) }}
                </span>
              </div>
              <router-link :to="`/auction/${auction.id}`"
                class="block w-full text-center py-2.5 rounded-xl bg-slate-800 hover:bg-violet-600 text-slate-200 hover:text-white font-medium text-sm border border-slate-700 hover:border-transparent transition-all active:scale-95">
                Detail &amp; Tawar
              </router-link>
            </div>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>
