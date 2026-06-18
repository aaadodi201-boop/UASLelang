<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import api from '@/api/axios'
import echo from '@/api/echo'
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
  image_url?: string | null
  user?: { id: number; name: string }
}

const toast = useToast()
const auctions = ref<Auction[]>([])
const loading = ref(true)
const searchQuery = ref('')
const activeTab = ref<'all' | 'active' | 'scheduled' | 'ended'>('all')
const minPrice = ref<number | ''>('')
const maxPrice = ref<number | ''>('')
const sortBy = ref<'newest' | 'price_asc' | 'price_desc' | 'ending_soon'>('newest')
const now = ref(new Date())
let countdownInterval: any = null

const fetchAuctions = async () => {
  loading.value = true
  try {
    const response = await api.get('/auctions')
    auctions.value = Array.isArray(response.data) ? response.data : []
  } catch {
    toast.error('Gagal mengambil data lelang.')
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchAuctions()
  countdownInterval = setInterval(() => { now.value = new Date() }, 1000)
  try {
    echo.channel('auctions').listen('.auction.created', () => { fetchAuctions() })
  } catch { /* WebSocket not available */ }
})
onUnmounted(() => {
  if (countdownInterval) clearInterval(countdownInterval)
  try { echo.leave('auctions') } catch { /* */ }
})

const isAuctionExpired = (endTimeStr: string) =>
  new Date(endTimeStr).getTime() <= now.value.getTime()

const formatCountdown = (endTimeStr: string, startTimeStr: string | null, status: string) => {
  if (status === 'ended') return 'Selesai'
  if (status === 'scheduled' && startTimeStr) {
    const diff = new Date(startTimeStr).getTime() - now.value.getTime()
    if (diff > 0) {
      const h = Math.floor(diff / 3600000)
      const m = Math.floor((diff % 3600000) / 60000)
      return `Mulai ${h}j ${m}m lagi`
    }
  }
  const diff = new Date(endTimeStr).getTime() - now.value.getTime()
  if (diff <= 0) return 'Menunggu penutupan'
  const days    = Math.floor(diff / 86400000)
  const hours   = Math.floor((diff % 86400000) / 3600000)
  const minutes = Math.floor((diff % 3600000) / 60000)
  const seconds = Math.floor((diff % 60000) / 1000)
  if (days > 0)  return `${days}h ${hours}j ${minutes}m`
  if (hours > 0) return `${hours}j ${minutes}m ${seconds}d`
  return `${minutes}m ${seconds}d`
}

const getCountdownTime = (endTimeStr: string, startTimeStr: string | null, status: string) => {
  const expired = isAuctionExpired(endTimeStr)
  if (status === 'ended' || expired) {
    return {
      label: 'Selesai',
      time: ['00', '00', '00', '00']
    }
  }
  let diff = 0
  let label = 'Sisa Waktu'
  if (status === 'scheduled' && startTimeStr) {
    diff = new Date(startTimeStr).getTime() - now.value.getTime()
    label = 'Mulai Dalam'
  } else {
    diff = new Date(endTimeStr).getTime() - now.value.getTime()
  }
  if (diff <= 0) {
    return {
      label: 'Selesai',
      time: ['00', '00', '00', '00']
    }
  }
  const d = Math.floor(diff / 86400000)
  const h = Math.floor((diff % 86400000) / 3600000)
  const m = Math.floor((diff % 3600000) / 60000)
  const s = Math.floor((diff % 60000) / 1000)
  return {
    label,
    time: [
      String(d).padStart(2, '0'),
      String(h).padStart(2, '0'),
      String(m).padStart(2, '0'),
      String(s).padStart(2, '0')
    ]
  }
}

const formatPrice = (value: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value)

const scheduledCount = computed(() => auctions.value.filter(a => a.status === 'scheduled' && !isAuctionExpired(a.end_time)).length)
const activeCount = computed(() => auctions.value.filter(a => a.status === 'active' && !isAuctionExpired(a.end_time)).length)
const endedCount  = computed(() => auctions.value.filter(a => a.status === 'ended' || isAuctionExpired(a.end_time)).length)

const filteredAuctions = computed(() => {
  // 1. Filter
  const list = auctions.value.filter(auction => {
    const q = searchQuery.value.toLowerCase()
    const matchesSearch = auction.title.toLowerCase().includes(q) || auction.description.toLowerCase().includes(q)
    const expired = isAuctionExpired(auction.end_time)
    
    // Price filter (checks current bid price, or starting price if no bids exist)
    const price = auction.current_price || auction.starting_price
    const matchesMinPrice = minPrice.value === '' || price >= Number(minPrice.value)
    const matchesMaxPrice = maxPrice.value === '' || price <= Number(maxPrice.value)

    const matchesTab =
      activeTab.value === 'all' ||
      (activeTab.value === 'active' && auction.status === 'active' && !expired) ||
      (activeTab.value === 'scheduled' && auction.status === 'scheduled' && !expired) ||
      (activeTab.value === 'ended' && (auction.status === 'ended' || expired))

    return matchesSearch && matchesTab && matchesMinPrice && matchesMaxPrice
  })

  // 2. Sort
  return list.sort((a, b) => {
    if (sortBy.value === 'newest') {
      return new Date(b.created_at).getTime() - new Date(a.created_at).getTime()
    }
    if (sortBy.value === 'price_asc') {
      return (a.current_price || a.starting_price) - (b.current_price || b.starting_price)
    }
    if (sortBy.value === 'price_desc') {
      return (b.current_price || b.starting_price) - (a.current_price || a.starting_price)
    }
    if (sortBy.value === 'ending_soon') {
      return new Date(a.end_time).getTime() - new Date(b.end_time).getTime()
    }
    return 0
  })
})
</script>

<template>
  <div>

    <!-- ── Bento Hero ──────────────────────── -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">

      <!-- Text panel -->
      <div class="lg:col-span-2 card rounded-xl p-6 flex flex-col justify-between" style="min-height:190px;">
        <div>
          <h1 class="text-3xl sm:text-4xl font-extrabold leading-tight" style="color:var(--text);">
            Temukan &amp; Menangkan<br>Barang Impian Anda
          </h1>
          <p class="mt-2.5 text-sm" style="color:var(--text-2); max-width:400px;">
            Ajukan penawaran terbaik dan jadilah pemenang dalam hitungan detik — realtime.
          </p>
        </div>
        <div class="mt-5 flex flex-wrap gap-2.5">
          <router-link to="/create" class="btn-primary">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" style="width:14px;height:14px;">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            Mulai Jual Barang
          </router-link>
          <router-link to="/my-auction" class="btn-outline">Lelang Saya</router-link>
        </div>
      </div>

      <!-- Stats panel -->
      <div class="card dark-glass rounded-xl p-5 flex flex-col justify-between">
        <p class="text-xs font-bold uppercase tracking-widest mb-4" style="color:rgba(255,255,255,0.5);">Statistik Lelang</p>
        <div class="space-y-2.5">
          <div class="flex items-center justify-between py-3 px-3.5 rounded-lg" style="background:rgba(255,255,255,0.07);">
            <span class="text-sm font-medium text-white">Total Lelang</span>
            <span class="text-2xl font-extrabold text-white">{{ auctions.length }}</span>
          </div>
          <div class="flex items-center justify-between py-3 px-3.5 rounded-lg" style="background:rgba(255,255,255,0.07);">
            <span class="text-sm font-medium text-white">Sedang Aktif</span>
            <span class="text-2xl font-extrabold text-white">{{ activeCount }}</span>
          </div>
          <div class="flex items-center justify-between py-3 px-3.5 rounded-lg" style="background:rgba(255,255,255,0.07);">
            <span class="text-sm font-medium text-white">Telah Selesai</span>
            <span class="text-2xl font-extrabold text-white">{{ endedCount }}</span>
          </div>
        </div>
      </div>

    </div>

    <!-- ── Main Content Area: Sidebar Filter + Grid ──────────────── -->
    <div id="explore" class="flex flex-col md:flex-row gap-6 items-start">

      <!-- Left Sidebar: Filter Memanjang -->
      <div class="w-full md:w-64 shrink-0 space-y-5 card rounded-xl p-4 sticky top-20">
        <!-- Search Bar -->
        <div class="space-y-1.5">
          <div class="relative w-full">
            <svg class="absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" style="color:var(--text-3); width:14px; height:14px;"
              xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
            <input v-model="searchQuery" type="text" placeholder="Masukkan kata kunci..."
              class="form-input text-sm" style="padding-left: 2rem;" />
          </div>
        </div>

        <!-- Status Filter Tabs -->
        <div class="space-y-2">
          <div class="flex flex-col gap-1.5">
            <button v-for="tab in [
                { key:'all', label:'Semua Lelang' },
                { key:'active', label:'Sedang Aktif' },
                { key:'scheduled', label:'Terjadwal' },
                { key:'ended', label:'Telah Selesai' }
              ]"
              :key="tab.key"
              @click="activeTab = tab.key as any"
              class="w-full text-left px-3 py-2 rounded-lg text-sm font-semibold transition-all flex items-center justify-between cursor-pointer"
              :style="activeTab === tab.key
                ? 'background:var(--dark); color:#fff;'
                : 'color:var(--text-2); background:rgba(0,0,0,0.02);'">
              <span>{{ tab.label }}</span>
              <span class="text-[10px] px-1.5 py-0.5 rounded font-bold" 
                :style="activeTab === tab.key ? 'background:rgba(255,255,255,0.25); color:#fff;' : 'background:var(--fill-2); color:var(--text-3);'">
                {{ tab.key === 'all' ? auctions.length : tab.key === 'active' ? activeCount : tab.key === 'scheduled' ? scheduledCount : endedCount }}
              </span>
            </button>
          </div>
        </div>

        <!-- Sort Filter as Tabs -->
        <div class="space-y-2 pt-3 border-t" style="border-color:var(--border);">
          <div class="flex flex-col gap-1.5">
            <button v-for="sort in [
                { key:'newest', label:'Terbaru' },
                { key:'price_asc', label:'Harga Terendah' },
                { key:'price_desc', label:'Harga Tertinggi' },
                { key:'ending_soon', label:'Segera Berakhir' }
              ]"
              :key="sort.key"
              @click="sortBy = sort.key as any"
              class="w-full text-left px-3 py-2 rounded-lg text-sm font-semibold transition-all cursor-pointer"
              :style="sortBy === sort.key
                ? 'background:var(--dark); color:#fff;'
                : 'color:var(--text-2); background:rgba(0,0,0,0.02);'">
              {{ sort.label }}
            </button>
          </div>
        </div>

        <!-- Price Range Filter (no label) -->
        <div class="pt-3 border-t" style="border-color:var(--border);">
          <div class="grid grid-cols-2 gap-2">
            <input v-model="minPrice" type="number" placeholder="Min" class="form-input text-xs px-2.5 py-1.5" />
            <input v-model="maxPrice" type="number" placeholder="Max" class="form-input text-xs px-2.5 py-1.5" />
          </div>
        </div>
      </div>

      <!-- Right Content Area (Grid & Loading/Empty states) -->
      <div class="flex-1 w-full">
        <!-- Loading -->
        <div v-if="loading" class="flex flex-col items-center justify-center py-16 gap-3 card rounded-xl w-full">
          <div class="w-8 h-8 rounded-full border-2 border-t-transparent animate-spin"
            style="border-color:var(--border-2); border-top-color:var(--dark);"></div>
          <p class="text-sm" style="color:var(--text-3);">Memuat daftar lelang...</p>
        </div>

        <template v-else>
          <!-- Empty state -->
          <div v-if="filteredAuctions.length === 0"
            class="flex flex-col items-center justify-center py-16 rounded-xl card text-center px-6">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center mb-3" style="background:var(--fill);">
              <svg class="w-6 h-6" style="color:var(--text-3);" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
              </svg>
            </div>
            <p class="text-sm font-semibold mb-1" style="color:var(--text);">Tidak ada lelang ditemukan</p>
            <p class="text-xs mb-4" style="color:var(--text-3);">Coba ganti kata kunci atau buat lelang baru.</p>
            <router-link to="/create" class="btn-primary text-sm">Buat Lelang Baru</router-link>
          </div>

          <!-- Auction Grid -->
          <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <router-link
              v-for="auction in filteredAuctions"
              :key="auction.id"
              :to="`/auction/${auction.id}`"
              class="card card-lift rounded-xl overflow-hidden flex flex-col no-underline text-left cursor-pointer"
              style="color: inherit;">

              <!-- Image -->
              <div class="relative shrink-0 bg-(--fill)" style="height:160px;">
                <img v-if="auction.image_url" :src="auction.image_url" :alt="auction.title"
                  class="w-full h-full object-cover" />
                <div v-else class="w-full h-full flex items-center justify-center">
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1" class="w-12 h-12"
                    style="stroke:var(--border-2);">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
                  </svg>
                </div>

                <!-- Badge -->
                <div class="absolute top-2.5 left-2.5">
                  <span v-if="auction.status === 'active' && !isAuctionExpired(auction.end_time)" class="badge-active">
                    Aktif
                  </span>
                  <span v-else-if="auction.status === 'scheduled'" class="badge-scheduled">Terjadwal</span>
                  <span v-else class="badge-ended">Selesai</span>
                </div>
              </div>

              <!-- Body -->
              <div class="p-4 flex flex-col grow">
                <h3 class="text-sm font-bold leading-snug line-clamp-1 mb-0.5" style="color:var(--text);">
                  {{ auction.title }}
                </h3>
                <p class="text-xs mb-1" style="color:var(--text-3);">oleh {{ auction.user?.name || 'Anonim' }}</p>
                <p class="text-sm line-clamp-2 grow mb-4" style="color:var(--text-2);">{{ auction.description }}</p>

                <div class="space-y-2.5">
                  <!-- Prices -->
                  <div class="grid grid-cols-2 gap-2">
                    <div class="p-2.5 rounded-lg" style="background:var(--fill); border:1px solid var(--border);">
                      <p class="text-[10px] font-bold uppercase tracking-wider mb-0.5" style="color:var(--text-3);">Harga Awal</p>
                      <p class="text-sm font-bold" style="color:var(--text-2);">{{ formatPrice(auction.starting_price) }}</p>
                    </div>
                    <div class="p-2.5 rounded-lg" style="background:var(--dark);">
                      <p class="text-[9px] font-bold uppercase tracking-wide whitespace-nowrap mb-0.5" style="color:rgba(255,255,255,0.55);">Tawaran Tertinggi</p>
                      <p class="text-sm font-extrabold text-white">{{ formatPrice(auction.current_price) }}</p>
                    </div>
                  </div>

                  <!-- Countdown -->
                  <div class="flex items-center justify-between">
                    <span class="text-xs font-medium" style="color:var(--text-3);">
                      {{ getCountdownTime(auction.end_time, auction.start_time, auction.status).label }}
                    </span>
                    <div class="flex gap-1 select-none">
                      <div v-for="(val, index) in getCountdownTime(auction.end_time, auction.start_time, auction.status).time" :key="index"
                        class="w-6 h-6 flex items-center justify-center rounded font-bold text-[11px]"
                        :style="auction.status === 'ended' || isAuctionExpired(auction.end_time)
                          ? 'background:var(--fill-2); color:var(--text-3); border:1px solid var(--border);'
                          : 'background:var(--dark); color:#fff;'">
                        {{ val }}
                      </div>
                    </div>
                  </div>

                  <!-- CTA -->
                  <div
                    class="block w-full text-center py-2 rounded-lg text-sm font-semibold transition-colors"
                    :style="auction.status === 'active' && !isAuctionExpired(auction.end_time)
                      ? 'background:var(--dark); color:#fff;'
                      : 'background:var(--fill); color:var(--text-2); border:1px solid var(--border);'">
                    {{ auction.status === 'active' && !isAuctionExpired(auction.end_time) ? 'Ikut Lelang' : 'Lihat Detail' }}
                  </div>
                </div>
              </div>
            </router-link>
          </div>
        </template>
      </div>

    </div>

  </div>
</template>
