<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/api/axios'
import { useAuthStore } from '@/stores/auth'
import { useToast } from 'vue-toastification'

interface Bid {
  id: number
  auction_id: number
  user_id: number
  amount: number
}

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
  winner_id: number | null
  bids?: Bid[]
}

const authStore = useAuthStore()
const router = useRouter()
const toast = useToast()

const allAuctions = ref<Auction[]>([])
const loading = ref(true)
const subTab = ref<'listings' | 'bids'>('listings')
const now = ref(new Date())
let timer: any = null

const fetchAuctions = async () => {
  loading.value = true
  try {
    const response = await api.get('/auctions')
    allAuctions.value = response.data
  } catch (error: any) {
    if (error.response?.status === 401) {
      authStore.clearSession()
      router.push('/login')
    } else {
      toast.error('Gagal mengambil data lelang.')
    }
  } finally {
    loading.value = false
  }
}

const handleDelete = async (auctionId: number) => {
  if (!confirm('Yakin ingin menghapus lelang ini? Tindakan ini tidak dapat dibatalkan.')) return
  try {
    const response = await api.delete(`/auctions/${auctionId}`)
    toast.success(response.data.message || 'Lelang berhasil dihapus.')
    allAuctions.value = allAuctions.value.filter(a => a.id !== auctionId)
  } catch (error: any) {
    toast.error(error.response?.data?.message || 'Gagal menghapus lelang.')
  }
}

onMounted(() => {
  fetchAuctions()
  timer = setInterval(() => { now.value = new Date() }, 1000)
})
onUnmounted(() => { if (timer) clearInterval(timer) })

const isExpired = (endTimeStr: string) => new Date(endTimeStr).getTime() <= now.value.getTime()

const myListings = computed(() => {
  if (!authStore.user) return []
  return allAuctions.value.filter(a => a.user_id === authStore.user!.id)
})

const myBids = computed(() => {
  if (!authStore.user) return []
  return allAuctions.value
    .filter(a => a.bids?.some(b => b.user_id === authStore.user!.id))
    .map(a => {
      const userBids = a.bids!.filter(b => b.user_id === authStore.user!.id)
      const maxBid = Math.max(...userBids.map(b => Number(b.amount)), 0)
      return { ...a, user_highest_bid: maxBid, is_winning: Number(a.current_price) === maxBid }
    })
})

const formatPrice = (value: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value)

const formatDate = (dateStr: string) =>
  new Date(dateStr).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' })

const statusLabel = (a: Auction) => {
  if (a.status === 'ended' || isExpired(a.end_time)) return 'ended'
  if (a.status === 'scheduled') return 'scheduled'
  return 'active'
}
</script>

<template>
  <div class="space-y-8">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-3xl font-extrabold text-white">Dashboard Saya</h1>
        <p class="mt-1 text-slate-400 text-sm">Kelola barang yang Anda lelang dan pantau penawaran Anda.</p>
      </div>
      <router-link to="/create"
        class="hidden sm:inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-gradient-to-r from-violet-600 to-indigo-600 text-sm font-medium text-white hover:from-violet-500 hover:to-indigo-500 transition-all shadow-md active:scale-95">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
        </svg>
        Buat Lelang
      </router-link>
    </div>

    <!-- Tabs -->
    <div class="flex bg-slate-900 border border-slate-800 p-1 rounded-xl w-fit">
      <button @click="subTab = 'listings'"
        class="px-5 py-2 rounded-lg text-sm font-medium transition-all flex items-center gap-2"
        :class="subTab === 'listings' ? 'bg-violet-600 text-white shadow-md' : 'text-slate-400 hover:text-slate-200'">
        Lelang Saya
        <span v-if="myListings.length > 0" class="px-1.5 py-0.5 text-xs rounded-full"
          :class="subTab === 'listings' ? 'bg-violet-500 text-white' : 'bg-slate-800 text-slate-300'">
          {{ myListings.length }}
        </span>
      </button>
      <button @click="subTab = 'bids'"
        class="px-5 py-2 rounded-lg text-sm font-medium transition-all flex items-center gap-2"
        :class="subTab === 'bids' ? 'bg-violet-600 text-white shadow-md' : 'text-slate-400 hover:text-slate-200'">
        Riwayat Penawaran
        <span v-if="myBids.length > 0" class="px-1.5 py-0.5 text-xs rounded-full"
          :class="subTab === 'bids' ? 'bg-violet-500 text-white' : 'bg-slate-800 text-slate-300'">
          {{ myBids.length }}
        </span>
      </button>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="flex justify-center py-16">
      <div class="flex flex-col items-center gap-4">
        <svg class="animate-spin h-10 w-10 text-violet-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        <span class="text-slate-400 text-sm">Memuat data Anda...</span>
      </div>
    </div>

    <div v-else>
      <!-- LISTINGS TAB -->
      <div v-if="subTab === 'listings'" class="space-y-5">
        <div v-if="myListings.length === 0" class="text-center py-20 border border-slate-800 rounded-3xl bg-slate-900/30">
          <svg class="mx-auto h-12 w-12 text-slate-600 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
          </svg>
          <h3 class="text-lg font-medium text-slate-300">Belum ada lelang</h3>
          <p class="mt-2 text-sm text-slate-500">Mulai jual barang pertama Anda.</p>
          <div class="mt-6">
            <router-link to="/create" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-violet-600 text-sm font-medium text-white hover:bg-violet-500 transition-all active:scale-95">
              Buat Lelang Baru
            </router-link>
          </div>
        </div>
        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-5">
          <div v-for="item in myListings" :key="item.id" class="glass-panel glow-card rounded-2xl p-6 flex flex-col justify-between">
            <div>
              <div class="flex justify-between items-start gap-3 mb-2">
                <h3 class="text-base font-bold text-white line-clamp-1">
                  <router-link :to="`/auction/${item.id}`" class="hover:text-violet-300 transition-colors">{{ item.title }}</router-link>
                </h3>
                <span v-if="statusLabel(item) === 'active'" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 shrink-0">
                  <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span> Aktif
                </span>
                <span v-else-if="statusLabel(item) === 'scheduled'" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-500/10 text-blue-400 border border-blue-500/20 shrink-0">
                  <span class="w-1.5 h-1.5 rounded-full bg-blue-400 animate-pulse"></span> Terjadwal
                </span>
                <span v-else class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-500/10 text-rose-400 border border-rose-500/20 shrink-0">
                  Selesai
                </span>
              </div>
              <p class="text-xs text-slate-500 mb-3">Dibuat: {{ formatDate(item.created_at) }}</p>
              <p class="text-sm text-slate-400 line-clamp-2">{{ item.description }}</p>
            </div>
            <div class="mt-5 pt-4 border-t border-slate-800/80 space-y-4">
              <div class="flex justify-between items-center">
                <div>
                  <span class="block text-[10px] text-slate-500 uppercase tracking-wider font-semibold">Harga Awal</span>
                  <span class="text-sm font-semibold text-slate-300">{{ formatPrice(item.starting_price) }}</span>
                </div>
                <div class="text-right">
                  <span class="block text-[10px] text-slate-500 uppercase tracking-wider font-semibold">Tawaran Tertinggi</span>
                  <span class="text-base font-extrabold text-violet-400">{{ formatPrice(item.current_price) }}</span>
                </div>
              </div>
              <div class="flex items-center gap-2">
                <router-link :to="`/auction/${item.id}`"
                  class="flex-grow text-center py-2 rounded-lg text-sm font-medium bg-slate-800 hover:bg-violet-600 text-slate-200 hover:text-white border border-slate-700 hover:border-transparent transition-all active:scale-95">
                  Lihat Detail
                </router-link>
                <button @click="handleDelete(item.id)"
                  class="p-2 rounded-lg border border-rose-500/20 text-rose-400 hover:bg-rose-500 hover:text-white hover:border-rose-500 transition-all active:scale-95" title="Hapus Lelang">
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                  </svg>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- BIDS TAB -->
      <div v-if="subTab === 'bids'" class="space-y-5">
        <div v-if="myBids.length === 0" class="text-center py-20 border border-slate-800 rounded-3xl bg-slate-900/30">
          <svg class="mx-auto h-12 w-12 text-slate-600 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
          </svg>
          <h3 class="text-lg font-medium text-slate-300">Belum ada penawaran</h3>
          <p class="mt-2 text-sm text-slate-500">Jelajahi lelang dan ajukan tawaran pertama Anda.</p>
          <div class="mt-6">
            <router-link to="/" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-violet-600 text-sm font-medium text-white hover:bg-violet-500 transition-all active:scale-95">
              Jelajahi Lelang
            </router-link>
          </div>
        </div>
        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-5">
          <div v-for="item in myBids" :key="item.id" class="glass-panel glow-card rounded-2xl p-6 flex flex-col justify-between">
            <div>
              <div class="flex justify-between items-start gap-3 mb-2">
                <h3 class="text-base font-bold text-white line-clamp-1">
                  <router-link :to="`/auction/${item.id}`" class="hover:text-violet-300 transition-colors">{{ item.title }}</router-link>
                </h3>
                <span v-if="statusLabel(item) === 'active'" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 shrink-0">
                  <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span> Aktif
                </span>
                <span v-else-if="statusLabel(item) === 'scheduled'" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-500/10 text-blue-400 border border-blue-500/20 shrink-0">
                  <span class="w-1.5 h-1.5 rounded-full bg-blue-400 animate-pulse"></span> Terjadwal
                </span>
                <span v-else class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-500/10 text-rose-400 border border-rose-500/20 shrink-0">
                  Selesai
                </span>
              </div>
              <p class="text-xs text-slate-500 mb-3">Berakhir: {{ formatDate(item.end_time) }}</p>
              <div v-if="statusLabel(item) === 'active'"
                class="p-2.5 rounded-lg text-xs font-semibold flex items-center gap-2 border"
                :class="item.is_winning ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20' : 'bg-amber-500/10 text-amber-400 border-amber-500/20'">
                <span class="w-2 h-2 rounded-full animate-pulse" :class="item.is_winning ? 'bg-emerald-400' : 'bg-amber-400'"></span>
                {{ item.is_winning ? 'Tawaran Anda Tertinggi (Unggul)' : 'Tawaran Anda Dikalahkan' }}
              </div>
              <div v-else class="p-2.5 rounded-lg text-xs font-semibold text-center border"
                :class="item.winner_id === authStore.user?.id ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20' : 'bg-slate-800 text-slate-500 border-slate-700'">
                {{ item.winner_id === authStore.user?.id ? 'Selamat! Anda memenangkan lelang ini.' : 'Lelang selesai. Pemenang lain.' }}
              </div>
            </div>
            <div class="mt-5 pt-4 border-t border-slate-800/80 space-y-4">
              <div class="flex justify-between items-center">
                <div>
                  <span class="block text-[10px] text-slate-500 uppercase tracking-wider font-semibold">Tawaran Anda</span>
                  <span class="text-sm font-bold text-slate-300">{{ formatPrice(item.user_highest_bid) }}</span>
                </div>
                <div class="text-right">
                  <span class="block text-[10px] text-slate-500 uppercase tracking-wider font-semibold">Tawaran Tertinggi</span>
                  <span class="text-base font-extrabold text-violet-400">{{ formatPrice(item.current_price) }}</span>
                </div>
              </div>
              <router-link :to="`/auction/${item.id}`"
                class="block w-full text-center py-2.5 rounded-xl bg-slate-800 hover:bg-violet-600 text-slate-200 hover:text-white font-medium text-sm border border-slate-700 hover:border-transparent transition-all active:scale-95">
                {{ item.is_winning || statusLabel(item) === 'ended' ? 'Lihat Detail' : 'Tawar Kembali' }}
              </router-link>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
