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

    <!-- Page Header -->
    <div>
      <h1 class="text-3xl font-extrabold text-gray-900">Dashboard Saya</h1>
      <p class="text-sm text-gray-500 mt-1">Kelola barang yang Anda lelang dan pantau penawaran Anda.</p>
    </div>

    <!-- Tabs -->
    <div class="border-b border-gray-200">
      <div class="flex gap-8">
        <button
          @click="subTab = 'listings'"
          class="pb-4 text-sm font-semibold border-b-2 transition-all"
          :class="subTab === 'listings' ? 'text-gray-900 border-gray-900' : 'border-transparent text-gray-400 hover:text-gray-600'"
        >
          Lelang Saya
          <span v-if="myListings.length > 0" class="ml-2 px-2 py-0.5 text-xs rounded-full bg-gray-100 text-gray-600">
            {{ myListings.length }}
          </span>
        </button>
        <button
          @click="subTab = 'bids'"
          class="pb-4 text-sm font-semibold border-b-2 transition-all"
          :class="subTab === 'bids' ? 'text-gray-900 border-gray-900' : 'border-transparent text-gray-400 hover:text-gray-600'"
        >
          Riwayat Penawaran
          <span v-if="myBids.length > 0" class="ml-2 px-2 py-0.5 text-xs rounded-full bg-gray-100 text-gray-600">
            {{ myBids.length }}
          </span>
        </button>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="flex justify-center py-16">
      <div class="h-10 w-10 rounded-full border-4 border-t-transparent animate-spin" style="border-color:#E5E7EB; border-top-color:#0F172A;"></div>
    </div>

    <div v-else-if="!loading">

      <!-- LISTINGS TAB -->
      <div v-if="subTab === 'listings'" class="space-y-5">
        <div class="flex items-center justify-between">
          <p class="text-sm text-gray-500">Barang lelang yang Anda terbitkan</p>
          <router-link to="/create" class="btn-primary text-sm">+ Buat Lelang</router-link>
        </div>

        <div v-if="myListings.length === 0" class="card p-16 text-center">
          <svg class="mx-auto h-12 w-12 text-gray-300 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
          </svg>
          <h3 class="text-lg font-semibold text-gray-700">Belum ada lelang</h3>
          <p class="mt-1 text-sm text-gray-500">Mulai jual barang pertama Anda.</p>
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-5">
          <div v-for="item in myListings" :key="item.id" class="card p-6 flex flex-col justify-between">
            <div>
              <div class="flex justify-between items-start gap-3 mb-2">
                <h3 class="text-base font-bold text-gray-900 line-clamp-1">
                  <router-link :to="`/auction/${item.id}`" class="hover:underline">{{ item.title }}</router-link>
                </h3>
                <span v-if="statusLabel(item) === 'active'" class="badge-active shrink-0">Aktif</span>
                <span v-else-if="statusLabel(item) === 'scheduled'" class="badge-scheduled shrink-0">Terjadwal</span>
                <span v-else class="badge-ended shrink-0">Selesai</span>
              </div>
              <p class="text-xs text-gray-400 mb-3">Dibuat: {{ formatDate(item.created_at) }}</p>
              <p class="text-sm text-gray-600 line-clamp-2">{{ item.description }}</p>
            </div>

            <div class="mt-5 pt-4 border-t border-gray-100 space-y-4">
              <div class="flex justify-between items-center">
                <div>
                  <span class="block text-xs text-gray-400 uppercase font-semibold">Harga Awal</span>
                  <span class="text-sm font-semibold text-gray-700">{{ formatPrice(item.starting_price) }}</span>
                </div>
                <div class="text-right">
                  <span class="block text-xs text-gray-400 uppercase font-semibold">Tawaran Tertinggi</span>
                  <span class="text-base font-extrabold" style="color:#F59E0B;">{{ formatPrice(item.current_price) }}</span>
                </div>
              </div>

              <div class="flex items-center gap-2">
                <router-link
                  :to="`/auction/${item.id}`"
                  class="flex-grow text-center py-2 rounded-lg text-sm font-semibold border border-gray-200 text-gray-700 hover:bg-gray-50 transition-all"
                >
                  Lihat Detail
                </router-link>
                <button
                  @click="handleDelete(item.id)"
                  class="p-2 rounded-lg border border-red-200 text-red-500 hover:bg-red-500 hover:text-white transition-all"
                  title="Hapus Lelang"
                >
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
        <p class="text-sm text-gray-500">Lelang yang pernah Anda ikuti</p>

        <div v-if="myBids.length === 0" class="card p-16 text-center">
          <svg class="mx-auto h-12 w-12 text-gray-300 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
          </svg>
          <h3 class="text-lg font-semibold text-gray-700">Belum ada penawaran</h3>
          <p class="mt-1 text-sm text-gray-500">Jelajahi lelang dan ajukan tawaran pertama Anda.</p>
          <router-link to="/" class="mt-5 inline-flex btn-primary text-sm">Jelajahi Lelang</router-link>
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-5">
          <div v-for="item in myBids" :key="item.id" class="card p-6 flex flex-col justify-between">
            <div>
              <div class="flex justify-between items-start gap-3 mb-2">
                <h3 class="text-base font-bold text-gray-900 line-clamp-1">
                  <router-link :to="`/auction/${item.id}`" class="hover:underline">{{ item.title }}</router-link>
                </h3>
                <span v-if="statusLabel(item) === 'active'" class="badge-active shrink-0">Aktif</span>
                <span v-else-if="statusLabel(item) === 'scheduled'" class="badge-scheduled shrink-0">Terjadwal</span>
                <span v-else class="badge-ended shrink-0">Selesai</span>
              </div>
              <p class="text-xs text-gray-400 mb-3">Berakhir: {{ formatDate(item.end_time) }}</p>

              <!-- Status Banner -->
              <div v-if="statusLabel(item) === 'active'"
                class="p-2.5 rounded-lg text-xs font-semibold flex items-center gap-2"
                :class="item.is_winning ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-amber-50 text-amber-700 border border-amber-200'"
              >
                <span class="w-2 h-2 rounded-full" :class="item.is_winning ? 'bg-green-500 animate-pulse' : 'bg-amber-500 animate-pulse'"></span>
                {{ item.is_winning ? 'Tawaran Tertinggi (Unggul)' : 'Tawaran Anda Dikalahkan' }}
              </div>
              <div v-else
                class="p-2.5 rounded-lg text-xs font-semibold text-center border"
                :class="item.winner_id === authStore.user?.id ? 'bg-green-50 text-green-700 border-green-200' : 'bg-gray-50 text-gray-500 border-gray-200'"
              >
                {{ item.winner_id === authStore.user?.id ? 'Selamat! Anda memenangkan lelang ini.' : 'Lelang selesai. Pemenang lain.' }}
              </div>
            </div>

            <div class="mt-5 pt-4 border-t border-gray-100 space-y-4">
              <div class="flex justify-between items-center">
                <div>
                  <span class="block text-xs text-gray-400 uppercase font-semibold">Tawaran Anda</span>
                  <span class="text-sm font-bold text-gray-700">{{ formatPrice(item.user_highest_bid) }}</span>
                </div>
                <div class="text-right">
                  <span class="block text-xs text-gray-400 uppercase font-semibold">Tawaran Tertinggi</span>
                  <span class="text-base font-extrabold" style="color:#F59E0B;">{{ formatPrice(item.current_price) }}</span>
                </div>
              </div>

              <router-link
                :to="`/auction/${item.id}`"
                class="block w-full text-center py-2.5 rounded-lg text-sm font-semibold transition-all"
                style="background-color:#0F172A; color:#ffffff;"
              >
                {{ item.is_winning || statusLabel(item) === 'ended' ? 'Lihat Detail' : 'Tawar Kembali' }}
              </router-link>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</template>
