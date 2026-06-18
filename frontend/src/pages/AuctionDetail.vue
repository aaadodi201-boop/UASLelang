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
  image_url?: string | null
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
  } catch { /* WebSocket not available */ }
}

const leaveSockets = () => {
  echo.leave(`auction.${auctionId}`)
  if (authStore.user) echo.leave(`App.Models.User.${authStore.user.id}`)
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
const isClosed    = computed(() => !auction.value || auction.value.status === 'ended' || isAuctionExpired.value)
const isScheduled = computed(() => auction.value?.status === 'scheduled')
const isOwner     = computed(() => !!(auction.value && authStore.user && auction.value.user_id === authStore.user.id))

const formatCountdown = computed(() => {
  if (!auction.value) return ''
  if (auction.value.status === 'ended') return 'Selesai'
  if (isScheduled.value && auction.value.start_time) {
    const diff = new Date(auction.value.start_time).getTime() - now.value.getTime()
    if (diff > 0) {
      const h = Math.floor(diff / 3600000)
      const m = Math.floor((diff % 3600000) / 60000)
      const s = Math.floor((diff % 60000) / 1000)
      return `Mulai ${h}j ${m}m ${s}d lagi`
    }
  }
  const diff = new Date(auction.value.end_time).getTime() - now.value.getTime()
  if (diff <= 0) return 'Menunggu penutupan'
  const d = Math.floor(diff / 86400000)
  const h = Math.floor((diff % 86400000) / 3600000)
  const m = Math.floor((diff % 3600000) / 60000)
  const s = Math.floor((diff % 60000) / 1000)
  if (d > 0) return `${d}h ${h}j ${m}m`
  if (h > 0) return `${h}j ${m}m ${s}d`
  return `${m}m ${s}d`
})

const countdownTime = computed(() => {
  if (!auction.value) {
    return { label: 'Memuat...', time: ['00', '00', '00', '00'] }
  }
  if (auction.value.status === 'ended') {
    return { label: 'Lelang Selesai', time: ['00', '00', '00', '00'] }
  }
  let diff = 0
  let isScheduledVal = false
  if (isScheduled.value && auction.value.start_time) {
    diff = new Date(auction.value.start_time).getTime() - now.value.getTime()
    isScheduledVal = true
  } else {
    diff = new Date(auction.value.end_time).getTime() - now.value.getTime()
  }
  if (diff <= 0) {
    return { 
      label: isScheduledVal ? 'Lelang Dimulai' : 'Menunggu Penutupan',
      time: ['00', '00', '00', '00']
    }
  }
  const d = Math.floor(diff / 86400000)
  const h = Math.floor((diff % 86400000) / 3600000)
  const m = Math.floor((diff % 3600000) / 60000)
  const s = Math.floor((diff % 60000) / 1000)
  return {
    label: isScheduledVal ? 'Mulai Dalam' : 'Sisa Waktu',
    time: [
      String(d).padStart(2, '0'),
      String(h).padStart(2, '0'),
      String(m).padStart(2, '0'),
      String(s).padStart(2, '0')
    ]
  }
})

const formatPrice = (value: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value)

const formatDate = (dateStr: string) =>
  new Date(dateStr).toLocaleString('id-ID', { dateStyle: 'long', timeStyle: 'short' })

const sortedBids = computed(() =>
  auction.value?.bids ? [...auction.value.bids].sort((a, b) => Number(b.amount) - Number(a.amount)) : []
)

const showAllBids = ref(false)
const displayedBids = computed(() => showAllBids.value ? sortedBids.value : sortedBids.value.slice(0, 3))

const minNextBid = computed(() =>
  auction.value ? Number(auction.value.current_price) + Number(auction.value.bid_increment) : 0
)

const incrementBid = () => {
  const increment = Number(auction.value?.bid_increment || 0)
  if (bidAmount.value === null) {
    bidAmount.value = minNextBid.value
  } else {
    bidAmount.value = Number(bidAmount.value) + increment
  }
}

const decrementBid = () => {
  const increment = Number(auction.value?.bid_increment || 0)
  if (bidAmount.value === null) {
    bidAmount.value = minNextBid.value
  } else {
    const newVal = Number(bidAmount.value) - increment
    bidAmount.value = newVal < minNextBid.value ? minNextBid.value : newVal
  }
}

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
      if (!auction.value.bids.some(b => b.id === newBid.id)) auction.value.bids.unshift(newBid)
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
  <div>

    <!-- Loading -->
    <div v-if="loading" class="flex flex-col items-center justify-center py-20 gap-3">
      <div class="w-8 h-8 rounded-full border-2 border-t-transparent animate-spin"
        style="border-color:var(--border-2); border-top-color:var(--dark);"></div>
      <p class="text-sm" style="color:var(--text-3);">Memuat detail lelang...</p>
    </div>

    <!-- Error -->
    <div v-else-if="fetchError" class="flex flex-col items-center justify-center py-20 gap-3 text-center">
      <p class="text-base font-bold" style="color:var(--text);">Lelang tidak dapat dimuat</p>
      <p class="text-sm" style="color:var(--text-3);">Pastikan server backend berjalan dan coba lagi.</p>
      <router-link to="/" class="btn-primary text-sm">Kembali ke Beranda</router-link>
    </div>

    <!-- Content -->
    <div v-else-if="auction" class="space-y-5">

      <!-- Back -->
      <router-link to="/" class="inline-flex items-center gap-1.5 text-sm"
        style="color:var(--text-3);">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:14px;height:14px;">
          <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
        </svg>
        Kembali ke Beranda
      </router-link>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        <!-- Left: detail + history -->
        <div class="lg:col-span-2 space-y-4">

          <!-- Info card -->
          <div class="card rounded-xl overflow-hidden">
            <!-- Image -->
            <div class="relative h-56" style="background:var(--fill);">
              <img v-if="auction.image_url" :src="auction.image_url" :alt="auction.title"
                class="w-full h-full object-cover" />
              <div v-else class="w-full h-full flex items-center justify-center">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1" class="w-20 h-20"
                  style="stroke:var(--border-2);">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
                </svg>
              </div>
              <div class="absolute top-3 left-3">
                <span v-if="isScheduled" class="badge-scheduled">Terjadwal</span>
                <span v-else-if="auction.status === 'active' && !isAuctionExpired" class="badge-active">Bidding Aktif</span>
                <span v-else class="badge-ended">Selesai</span>
              </div>
            </div>

            <!-- Detail body -->
            <div class="p-5 space-y-4">
              <div>
                <h1 class="text-xl font-extrabold mb-1" style="color:var(--text);">{{ auction.title }}</h1>
                <p class="text-xs" style="color:var(--text-3);">
                  Dilelang oleh <strong style="color:var(--text-2);">{{ auction.user?.name }}</strong>
                  &nbsp;&middot;&nbsp; {{ formatDate(auction.created_at) }}
                </p>
              </div>

              <div>
                <p class="text-xs font-bold uppercase tracking-wider mb-1.5" style="color:var(--text-3);">Deskripsi Barang</p>
                <p class="text-sm leading-relaxed whitespace-pre-line" style="color:var(--text-2);">{{ auction.description }}</p>
              </div>

              <div class="grid grid-cols-3 gap-2.5 pt-3 border-t" style="border-color:var(--border);">
                <div class="p-3 rounded-lg" style="background:var(--fill); border:1px solid var(--border);">
                  <p class="text-[10px] font-bold uppercase tracking-wider mb-1" style="color:var(--text-3);">Harga Awal</p>
                  <p class="text-sm font-bold" style="color:var(--text-2);">{{ formatPrice(auction.starting_price) }}</p>
                </div>
                <div class="p-3 rounded-lg" style="background:var(--fill); border:1px solid var(--border);">
                  <p class="text-[10px] font-bold uppercase tracking-wider mb-1" style="color:var(--text-3);">Kelipatan Bid</p>
                  <p class="text-sm font-bold" style="color:var(--text-2);">{{ formatPrice(auction.bid_increment) }}</p>
                </div>
                <div class="p-3 rounded-lg" style="background:var(--fill); border:1px solid var(--border);">
                  <p class="text-[10px] font-bold uppercase tracking-wider mb-1" style="color:var(--text-3);">Waktu Selesai</p>
                  <p class="text-xs font-bold" style="color:var(--text-2);">{{ formatDate(auction.end_time) }}</p>
                </div>
              </div>
            </div>
          </div>

          <!-- Bid History -->
          <div class="card rounded-xl p-5">
            <div class="flex items-center justify-between mb-4">
              <p class="text-sm font-bold" style="color:var(--text);">Riwayat Penawaran</p>
              <span class="text-xs px-2 py-0.5 rounded-md font-semibold"
                style="background:var(--fill); color:var(--text-2);">
                {{ auction?.bids?.length || 0 }} tawaran
              </span>
            </div>

            <div v-if="sortedBids.length === 0" class="text-center py-8 text-sm" style="color:var(--text-3);">
              Belum ada penawaran. Jadilah yang pertama!
            </div>

            <div v-else class="rounded-lg overflow-hidden border" style="border-color:var(--border);">
              <div class="overflow-x-auto">
                <table class="min-w-full">
                  <thead style="background:var(--fill);">
                    <tr>
                      <th class="px-4 py-2.5 text-left text-xs font-bold uppercase tracking-wider" style="color:var(--text-3);">Penawar</th>
                      <th class="px-4 py-2.5 text-left text-xs font-bold uppercase tracking-wider" style="color:var(--text-3);">Jumlah</th>
                      <th class="px-4 py-2.5 text-right text-xs font-bold uppercase tracking-wider" style="color:var(--text-3);">Waktu</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(bid, index) in displayedBids" :key="bid.id"
                      class="border-t" style="border-color:var(--border);"
                      :style="index === 0 ? 'background:var(--fill);' : 'background:var(--surface);'">
                      <td class="px-4 py-3 text-sm">
                        <div class="flex items-center gap-2">
                          <div class="h-7 w-7 rounded-full flex items-center justify-center text-xs font-bold shrink-0"
                            :style="index === 0 ? 'background:var(--dark); color:#fff;' : 'background:var(--fill-2); color:var(--text-2);'">
                            {{ bid.user.name.charAt(0).toUpperCase() }}
                          </div>
                          <span class="font-medium" style="color:var(--text);">
                            {{ bid.user.name }}
                            <span v-if="index === 0" class="ml-1.5 text-[10px] px-1.5 py-0.5 rounded font-bold"
                              style="background:var(--dark); color:#fff;">TOP</span>
                          </span>
                        </div>
                      </td>
                      <td class="px-4 py-3 text-sm font-bold" style="color:var(--text);">
                        {{ formatPrice(bid.amount) }}
                      </td>
                      <td class="px-4 py-3 text-xs text-right" style="color:var(--text-3);">{{ formatDate(bid.created_at) }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <!-- Show more / less -->
              <div v-if="sortedBids.length > 3" class="border-t" style="border-color:var(--border);">
                <button @click="showAllBids = !showAllBids"
                  class="w-full py-2.5 text-xs font-semibold transition-colors"
                  style="color:var(--text-3); background:var(--fill);">
                  {{ showAllBids ? 'Sembunyikan ↑' : `Lihat Semua ${sortedBids.length} Tawaran ↓` }}
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Right: Bid Console -->
        <div>
          <div class="card rounded-xl p-5 sticky top-20 space-y-4">

            <!-- Current price — key highlight -->
            <div class="dark-glass rounded-xl p-4 text-center">
              <p class="text-xs font-bold uppercase tracking-widest mb-1" style="color:rgba(255,255,255,0.5);">Tawaran Saat Ini</p>
              <p class="text-3xl font-extrabold text-white">{{ formatPrice(auction.current_price) }}</p>
            </div>

            <!-- Countdown -->
            <div class="space-y-2.5">
              <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider" style="color:var(--text-3);">
                  {{ countdownTime.label }}
                </span>
                <span v-if="isClosed || isAuctionExpired" class="text-xs px-2 py-0.5 rounded font-semibold" style="background:var(--fill-2); color:var(--text-3);">
                  Selesai
                </span>
                <span v-else-if="isScheduled" class="text-xs px-2 py-0.5 rounded font-semibold" style="background:var(--fill); color:var(--text-2); border:1px solid var(--border);">
                  Terjadwal
                </span>
              </div>

              <!-- Flat Countdown Grid (No Labels) -->
              <div class="grid grid-cols-4 gap-2 text-center">
                <div v-for="(val, index) in countdownTime.time" :key="index"
                  class="w-full aspect-[3/4] flex items-center justify-center rounded-lg font-bold text-2xl sm:text-3xl select-none"
                  :style="isClosed || isAuctionExpired
                    ? 'background:var(--fill-2); color:var(--text-3); border:1px solid var(--border);'
                    : 'background:var(--dark); color:#fff;'">
                  {{ val }}
                </div>
              </div>
            </div>

            <div style="border-top:1px solid var(--border);"></div>

            <!-- Winner (closed) -->
            <div v-if="isClosed">
              <div v-if="auction.winner_id && sortedBids.length > 0" class="p-3.5 rounded-lg" style="background:var(--fill); border:1px solid var(--border);">
                <p class="text-xs font-bold uppercase tracking-widest mb-2.5" style="color:var(--text-3);">Pemenang Lelang</p>
                <div class="flex items-center gap-2.5">
                  <div class="h-9 w-9 rounded-full flex items-center justify-center font-bold text-white shrink-0"
                    style="background:var(--dark);">
                    {{ (auction.winner?.name || sortedBids[0]?.user?.name || '?').charAt(0).toUpperCase() }}
                  </div>
                  <div>
                    <p class="font-bold text-sm" style="color:var(--text);">{{ auction.winner?.name || sortedBids[0]?.user?.name }}</p>
                    <p class="text-xs" style="color:var(--text-3);">{{ formatPrice(auction.current_price) }}</p>
                  </div>
                </div>
              </div>
              <div v-else class="text-sm text-center py-3" style="color:var(--text-3);">
                Lelang ditutup tanpa pemenang.
              </div>
            </div>

            <!-- Scheduled -->
            <div v-else-if="isScheduled" class="p-3.5 rounded-lg text-sm text-center"
              style="background:var(--fill); border:1px solid var(--border); color:var(--text-2);">
              Lelang belum dimulai.<br/>
              <span class="font-semibold block mt-0.5">{{ auction.start_time ? formatDate(auction.start_time) : '' }}</span>
            </div>

            <!-- Bid form -->
            <div v-else>
              <div v-if="isOwner" class="p-3.5 rounded-lg text-sm text-center"
                style="background:var(--fill); border:1px solid var(--border); color:var(--text-2);">
                Anda tidak bisa menawar barang milik sendiri.
              </div>
              <div v-else-if="!authStore.isAuthenticated" class="p-3.5 rounded-lg text-sm text-center"
                style="background:var(--fill); border:1px solid var(--border); color:var(--text-2);">
                <router-link to="/login" class="font-bold" style="color:var(--text);">Login</router-link>
                untuk mengajukan penawaran.
              </div>
              <form v-else @submit.prevent="handleBidSubmit" class="space-y-3">
                <div>
                  <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-xs font-bold uppercase tracking-wider" style="color:var(--text-3);">
                      Jumlah Penawaran (Rp)
                    </label>
                    <span class="text-xs font-semibold" style="color:var(--text-3);">
                      Minimal: <strong style="color:var(--text); font-weight:700;">{{ formatPrice(minNextBid) }}</strong>
                    </span>
                  </div>
                  <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-sm font-semibold pointer-events-none"
                      style="color:var(--text-3);">Rp</span>
                    <input id="bid-input" type="number" required v-model="bidAmount"
                      :min="minNextBid" :placeholder="String(minNextBid)"
                      class="form-input" style="padding-left: 2.25rem; padding-right: 5.5rem;" />
                    <div class="absolute inset-y-0 right-0 flex items-center pr-1.5 gap-1">
                      <!-- Minus button -->
                      <button type="button" @click="decrementBid"
                        class="h-7 w-7 rounded bg-neutral-200 hover:bg-neutral-300 dark:bg-neutral-700 dark:hover:bg-neutral-600 flex items-center justify-center font-bold text-base text-neutral-800 dark:text-neutral-100 transition-colors">
                        &minus;
                      </button>
                      <!-- Plus button -->
                      <button type="button" @click="incrementBid"
                        class="h-7 w-7 rounded bg-neutral-200 hover:bg-neutral-300 dark:bg-neutral-700 dark:hover:bg-neutral-600 flex items-center justify-center font-bold text-base text-neutral-800 dark:text-neutral-100 transition-colors">
                        +
                      </button>
                    </div>
                  </div>
                </div>

                <button type="submit" :disabled="biddingLoading" class="btn-primary w-full py-3">
                  <span v-if="biddingLoading" class="flex items-center gap-2 justify-center">
                    <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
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

  </div>
</template>

<style scoped>
/* Hide Chrome, Safari, Edge, Opera spin buttons */
input::-webkit-outer-spin-button,
input::-webkit-inner-spin-button {
  -webkit-appearance: none;
  margin: 0;
}

/* Hide Firefox spin buttons */
input[type=number] {
  -moz-appearance: textfield;
}
</style>
