<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '@/api/axios'
import echo from '@/api/echo'
import { useAuthStore } from '@/stores/auth'
import { useToast } from 'vue-toastification'

interface Bid {
  id: number
  auction_id: number
  user_id: number
  amount: number
  created_at: string
  user: { id: number; name: string }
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
  user?: { id: number; name: string }
  bids?: Bid[]
  winner?: { id: number; name: string }
}

const route     = useRoute()
const router    = useRouter()
const authStore = useAuthStore()
const toast     = useToast()

const auctionId      = Number(route.params.id)
const auction        = ref<Auction | null>(null)
const loading        = ref(true)
const fetchError     = ref(false)
const biddingLoading = ref(false)
const bidAmount      = ref<number | null>(null)
const now            = ref(new Date())
let countdownInterval: ReturnType<typeof setInterval> | null = null

const fetchAuctionDetail = async () => {
  loading.value = true
  fetchError.value = false
  try {
    const response = await api.get(`/auctions/${auctionId}`)
    auction.value = response.data
    updateSuggestedBid()
    loading.value = false
  } catch (error: any) {
    loading.value = false
    fetchError.value = true
    toast.error(error.response?.status === 404 ? 'Lelang tidak ditemukan.' : 'Gagal memuat detail lelang.')
  }
}

const updateSuggestedBid = () => {
  if (auction.value) {
    bidAmount.value = Number(auction.value.current_price) + Number(auction.value.bid_increment)
  }
}

const setupSockets = () => {
  try {
    const freshToken = localStorage.getItem('token')
    if (freshToken && echo.options?.auth?.headers) {
      echo.options.auth.headers.Authorization = `Bearer ${freshToken}`
    }
  } catch { /* best-effort */ }

  try {
    echo.private(`auction.${auctionId}`)
      .listen('.bid.placed', (e: any) => {
        if (!auction.value) return
        auction.value.current_price = e.highest_bid
        const bidsList = auction.value.bids || []
        if (!bidsList.some(b => b.id === e.bid.id)) {
          bidsList.unshift({
            id: e.bid.id || Date.now(),
            auction_id: auctionId,
            user_id: 0,
            amount: e.bid.amount,
            created_at: e.bid.time || new Date().toISOString(),
            user: { id: 0, name: e.bid.user }
          })
          auction.value.bids = bidsList
        }
        updateSuggestedBid()
        if (authStore.user && e.bid.user !== authStore.user.name) {
          toast.info(`Penawaran baru: ${formatPrice(e.bid.amount)} oleh ${e.bid.user}`)
        }
      })
      .listen('.auction.ended', (e: any) => {
        if (!auction.value) return
        auction.value.status    = 'ended'
        auction.value.winner_id = e.winner_id
        if (e.winner_name) {
          toast.warning(`Lelang berakhir! Pemenang: ${e.winner_name} — ${formatPrice(e.final_price)}`)
        } else {
          toast.warning('Lelang berakhir tanpa pemenang.')
        }
        fetchAuctionDetail()
      })

    if (authStore.isAuthenticated && authStore.user) {
      echo.private(`App.Models.User.${authStore.user.id}`)
        .listen('.outbid.notification', (e: any) => {
          if (Number(e.auction_id) === auctionId) {
            toast.warning('Tawaran Anda dikalahkan! Ajukan tawaran lebih tinggi.')
          }
        })
        .listen('.winner.declared', (e: any) => {
          if (Number(e.auction_id) === auctionId) {
            toast.success(`Selamat! Anda memenangkan lelang dengan ${formatPrice(e.final_price)}!`)
          }
        })
    }
  } catch { /* WebSocket not available — realtime disabled */ }
}

const leaveSockets = () => {
  echo.leave(`auction.${auctionId}`)
  if (authStore.user) {
    echo.leave(`App.Models.User.${authStore.user.id}`)
  }
}

onMounted(() => {
  fetchAuctionDetail()
  setupSockets()
  countdownInterval = setInterval(() => { now.value = new Date() }, 1000)
})
onUnmounted(() => {
  leaveSockets()
  if (countdownInterval) clearInterval(countdownInterval)
})

const isAuctionExpired = computed(() =>
  !auction.value || new Date(auction.value.end_time).getTime() <= now.value.getTime()
)
const isClosed = computed(() =>
  !auction.value || auction.value.status === 'ended' || isAuctionExpired.value
)
const isScheduled = computed(() => auction.value?.status === 'scheduled')
const isOwner = computed(() =>
  !!(auction.value && authStore.user && auction.value.user_id === authStore.user.id)
)

const formatCountdown = computed(() => {
  if (!auction.value) return ''
  if (auction.value.status === 'ended') return 'Selesai'
  if (isScheduled.value && auction.value.start_time) {
    const diff = new Date(auction.value.start_time).getTime() - now.value.getTime()
    if (diff > 0) {
      const h = Math.floor(diff / 3600000)
      const m = Math.floor((diff % 3600000) / 60000)
      const s = Math.floor((diff % 60000) / 1000)
      return `Mulai dalam ${h}j ${m}m ${s}d`
    }
  }
  const diff = new Date(auction.value.end_time).getTime() - now.value.getTime()
  if (diff <= 0) return 'Menunggu Penutupan...'
  const d = Math.floor(diff / 86400000)
  const h = Math.floor((diff % 86400000) / 3600000)
  const m = Math.floor((diff % 3600000) / 60000)
  const s = Math.floor((diff % 60000) / 1000)
  if (d > 0) return `${d}h ${h}j ${m}m`
  if (h > 0) return `${h}j ${m}m ${s}d`
  return `${m}m ${s}d`
})

const formatPrice = (value: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value)

const formatDate = (dateStr: string) =>
  new Date(dateStr).toLocaleString('id-ID', { dateStyle: 'long', timeStyle: 'short' })

const sortedBids = computed(() =>
  auction.value?.bids ? [...auction.value.bids].sort((a, b) => Number(b.amount) - Number(a.amount)) : []
)

const minNextBid = computed(() =>
  auction.value ? Number(auction.value.current_price) + Number(auction.value.bid_increment) : 0
)

const handleBidSubmit = async () => {
  if (!authStore.isAuthenticated) {
    toast.error('Silakan login terlebih dahulu.')
    router.push('/login')
    return
  }
  if (!auction.value || !bidAmount.value) return
  if (bidAmount.value < minNextBid.value) {
    toast.error(`Penawaran minimal ${formatPrice(minNextBid.value)}`)
    return
  }
  biddingLoading.value = true
  try {
    const response = await api.post(`/auctions/${auctionId}/bid`, { amount: bidAmount.value })
    toast.success('Penawaran berhasil diajukan!')
    const newBid = response.data.data
    if (auction.value) {
      auction.value.current_price = newBid.amount
      if (!auction.value.bids) auction.value.bids = []
      if (!auction.value.bids.some(b => b.id === newBid.id)) {
        auction.value.bids.unshift(newBid)
      }
      updateSuggestedBid()
    }
  } catch (error: any) {
    if (error.response?.status === 422) {
      toast.error(error.response.data.message || 'Gagal mengajukan penawaran.')
      fetchAuctionDetail()
    } else {
      toast.error('Gagal mengajukan penawaran.')
    }
  } finally {
    biddingLoading.value = false
  }
}
</script>

<template>
  <!-- Loading -->
  <div v-if="loading" class="flex justify-center py-24">
    <div class="flex flex-col items-center gap-3">
      <div class="h-10 w-10 rounded-full border-4 border-t-transparent animate-spin" style="border-color:#E5E7EB; border-top-color:#0F172A;"></div>
      <span class="text-sm text-gray-500">Memuat detail lelang...</span>
    </div>
  </div>

  <!-- Error state -->
  <div v-else-if="fetchError" class="flex flex-col items-center justify-center py-24 gap-4">
    <svg class="h-16 w-16 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
    </svg>
    <h3 class="text-lg font-semibold text-gray-700">Lelang tidak dapat dimuat</h3>
    <p class="text-sm text-gray-500">Pastikan server backend berjalan dan coba lagi.</p>
    <router-link to="/" class="btn-primary text-sm">Kembali ke Dashboard</router-link>
  </div>

  <div v-else-if="auction" class="space-y-8">
    <!-- Back Link -->
    <div class="flex items-center gap-2">
      <router-link to="/" class="flex items-center gap-2 text-sm text-gray-500 hover:text-gray-900 transition-colors">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
          <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
        </svg>
        Kembali ke Dashboard
      </router-link>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

      <!-- Left Column: Info + Bid History -->
      <div class="lg:col-span-2 space-y-6">

        <!-- Foto Barang + Info Card -->
        <div class="card rounded-2xl overflow-hidden">
          <!-- Foto Barang (placeholder) -->
          <div class="h-48 flex items-center justify-center relative" style="background: linear-gradient(135deg, #0F172A 0%, #1E3A5F 100%);">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="0.75" stroke="rgba(255,255,255,0.1)" class="absolute w-40 h-40">
              <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
            </svg>
            <div class="absolute top-4 left-4">
              <span v-if="isScheduled" class="badge-scheduled">Terjadwal</span>
              <span v-else-if="auction.status === 'active' && !isAuctionExpired" class="badge-active">
                <span class="w-1.5 h-1.5 rounded-full bg-green-500 animate-pulse"></span>
                Bidding Aktif
              </span>
              <span v-else class="badge-ended">Selesai</span>
            </div>
            <p class="relative z-10 text-center px-6 text-white font-extrabold text-2xl drop-shadow">{{ auction.title }}</p>
          </div>

          <!-- Detail Info -->
          <div class="p-8 space-y-6">
            <div>
              <p class="text-sm text-gray-500">
                Dilelang oleh: <span class="font-semibold text-gray-800">{{ auction.user?.name }}</span>
                &nbsp;·&nbsp; Diterbitkan: {{ formatDate(auction.created_at) }}
              </p>
            </div>

            <div>
              <h3 class="text-base font-bold text-gray-900 mb-2">Deskripsi Barang</h3>
              <p class="text-sm text-gray-600 whitespace-pre-line leading-relaxed">{{ auction.description }}</p>
            </div>

            <div class="grid grid-cols-3 gap-4 pt-4 border-t border-gray-100">
              <div class="p-4 rounded-xl bg-gray-50 border border-gray-100">
                <span class="block text-xs text-gray-400 uppercase tracking-wide font-semibold mb-1">Harga Awal</span>
                <span class="text-sm font-bold text-gray-700">{{ formatPrice(auction.starting_price) }}</span>
              </div>
              <div class="p-4 rounded-xl bg-gray-50 border border-gray-100">
                <span class="block text-xs text-gray-400 uppercase tracking-wide font-semibold mb-1">Kelipatan Bid</span>
                <span class="text-sm font-bold text-gray-700">{{ formatPrice(auction.bid_increment) }}</span>
              </div>
              <div class="p-4 rounded-xl bg-gray-50 border border-gray-100">
                <span class="block text-xs text-gray-400 uppercase tracking-wide font-semibold mb-1">Waktu Selesai</span>
                <span class="text-xs font-bold text-gray-700">{{ formatDate(auction.end_time) }}</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Riwayat Penawaran -->
        <div class="card p-8 rounded-2xl">
          <h3 class="text-base font-bold text-gray-900 mb-6 flex items-center justify-between">
            <span>Riwayat Penawaran</span>
            <span class="text-xs font-medium text-gray-400">{{ sortedBids.length }} tawaran</span>
          </h3>

          <div v-if="sortedBids.length === 0" class="text-center py-10 text-gray-400 text-sm">
            Belum ada penawaran. Jadilah yang pertama!
          </div>

          <div v-else class="overflow-hidden rounded-xl border border-gray-100">
            <div class="max-h-80 overflow-y-auto">
              <table class="min-w-full">
                <thead class="bg-gray-50 sticky top-0">
                  <tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Penawar</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Jumlah</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Waktu</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                  <tr
                    v-for="(bid, index) in sortedBids"
                    :key="bid.id"
                    :class="index === 0 ? 'bg-amber-50' : 'bg-white'"
                  >
                    <td class="px-5 py-3.5 text-sm flex items-center gap-2">
                      <div class="h-7 w-7 rounded-full flex items-center justify-center text-xs font-bold text-white"
                        :class="index === 0 ? 'bg-amber-500' : 'bg-gray-300'">
                        {{ bid.user.name.charAt(0).toUpperCase() }}
                      </div>
                      <span class="font-medium" :class="index === 0 ? 'text-amber-900' : 'text-gray-700'">
                        {{ bid.user.name }}
                        <span v-if="index === 0" class="ml-1.5 text-[10px] bg-amber-100 text-amber-700 px-1.5 py-0.5 rounded font-semibold">Tertinggi</span>
                      </span>
                    </td>
                    <td class="px-5 py-3.5 text-sm font-semibold" :class="index === 0 ? 'text-amber-700' : 'text-gray-700'">
                      {{ formatPrice(bid.amount) }}
                    </td>
                    <td class="px-5 py-3.5 text-xs text-gray-400 text-right">{{ formatDate(bid.created_at) }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Column: Bidding Console -->
      <div class="space-y-5">
        <div class="card p-6 rounded-2xl sticky top-24 space-y-5">

          <!-- Harga Saat Ini -->
          <div class="text-center p-5 rounded-xl bg-gray-50 border border-gray-100">
            <span class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Tawaran Saat Ini</span>
            <span class="text-3xl font-extrabold" style="color:#F59E0B;">
              {{ formatPrice(auction.current_price) }}
            </span>
          </div>

          <!-- Countdown Timer -->
          <div class="flex items-center justify-between text-sm">
            <span class="text-gray-500 flex items-center gap-1.5 font-medium">
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4 text-gray-400">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
              Hitung Mundur
            </span>
            <span
              class="font-bold font-mono text-sm px-3 py-1.5 rounded-lg"
              :class="{
                'bg-red-50 text-red-600': isClosed,
                'bg-gray-100 text-gray-600': !isClosed && isScheduled,
                'bg-green-50 text-green-700': !isClosed && !isScheduled
              }"
            >
              {{ formatCountdown }}
            </span>
          </div>

          <!-- Informasi Pemenang (jika selesai) -->
          <div v-if="isClosed" class="p-4 rounded-xl border" style="background-color:#FFFBEB; border-color:#FDE68A;">
            <div v-if="auction.winner_id && sortedBids.length > 0">
              <span class="block text-xs font-bold uppercase tracking-widest text-amber-600 mb-2">Pemenang Lelang</span>
              <div class="flex items-center gap-3">
                <div class="h-10 w-10 rounded-full flex items-center justify-center text-white font-bold text-sm" style="background-color:#F59E0B;">
                  {{ (auction.winner?.name || sortedBids[0]?.user?.name || '?').charAt(0).toUpperCase() }}
                </div>
                <div>
                  <p class="font-bold text-gray-900 text-base">{{ auction.winner?.name || sortedBids[0]?.user?.name }}</p>
                  <p class="text-xs text-gray-500">{{ formatPrice(auction.current_price) }}</p>
                </div>
              </div>
            </div>
            <div v-else class="text-sm text-gray-500 text-center">Lelang ditutup tanpa pemenang.</div>
          </div>

          <!-- Terjadwal -->
          <div v-else-if="isScheduled" class="p-4 rounded-xl border bg-gray-50 border-gray-200 text-center text-sm text-gray-600">
            Lelang belum dimulai.<br/>
            <span class="font-semibold block mt-1">{{ auction.start_time ? formatDate(auction.start_time) : '' }}</span>
          </div>

          <!-- Form Penawaran -->
          <div v-else>
            <div v-if="isOwner" class="p-4 rounded-xl bg-blue-50 border border-blue-100 text-sm text-blue-700 text-center">
              Anda tidak dapat menawar barang lelang milik Anda sendiri.
            </div>
            <div v-else-if="!authStore.isAuthenticated" class="p-4 rounded-xl bg-gray-50 border border-gray-200 text-center text-sm text-gray-600">
              <router-link to="/login" class="font-semibold hover:underline" style="color:#0F172A;">
                Login
              </router-link> untuk mengajukan penawaran.
            </div>
            <form v-else @submit.prevent="handleBidSubmit" class="space-y-4">
              <div>
                <label for="bid-input" class="block text-sm font-semibold text-gray-700 mb-1.5">
                  Jumlah Penawaran
                </label>
                <div class="relative">
                  <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400 text-sm font-semibold">Rp</span>
                  <input
                    id="bid-input"
                    type="number"
                    required
                    v-model="bidAmount"
                    :min="minNextBid"
                    :placeholder="String(minNextBid)"
                    class="form-input pl-10"
                  />
                </div>
                <p class="text-xs text-gray-400 mt-1">
                  Minimal: <strong>{{ formatPrice(minNextBid) }}</strong>
                  (harga + kelipatan {{ formatPrice(auction.bid_increment) }})
                </p>
              </div>

              <button
                type="submit"
                :disabled="biddingLoading"
                class="btn-primary w-full flex justify-center text-sm"
              >
                <span v-if="biddingLoading" class="flex items-center gap-2">
                  <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                  </svg>
                  Mengirim...
                </span>
                <span v-else>Ajukan Penawaran</span>
              </button>
            </form>
          </div>

        </div>
      </div>

    </div>
  </div>
</template>
