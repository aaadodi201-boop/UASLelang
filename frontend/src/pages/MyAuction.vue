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
  image_url?: string | null
  bids?: Bid[]
}

const authStore = useAuthStore()
const router = useRouter()
const toast = useToast()

const myListings    = ref<Auction[]>([])
const myBidAuctions = ref<(Auction & { user_highest_bid: number; is_winning: boolean })[]>([])
const loading  = ref(true)
const subTab   = ref<'listings' | 'bids'>('listings')
const now      = ref(new Date())
let timer: ReturnType<typeof setInterval> | null = null

const fetchListings = async () => {
  const { data } = await api.get('/my-auctions')
  myListings.value = Array.isArray(data) ? data : []
}

const fetchBids = async () => {
  const userId = authStore.user?.id
  if (!userId) return
  const { data } = await api.get('/my-bids')
  const auctions: Auction[] = Array.isArray(data) ? data : []
  myBidAuctions.value = auctions.map(a => {
    const userBids = a.bids?.filter(b => b.user_id === userId) ?? []
    const maxBid   = userBids.length ? Math.max(...userBids.map(b => Number(b.amount))) : 0
    return { ...a, user_highest_bid: maxBid, is_winning: Number(a.current_price) === maxBid && maxBid > 0 }
  })
}

const fetchAll = async () => {
  loading.value = true
  try {
    await Promise.all([fetchListings(), fetchBids()])
  } catch (error: any) {
    if (error.response?.status === 401) {
      authStore.clearSession()
      router.push('/login')
    } else {
      toast.error('Gagal mengambil data.')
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
    myListings.value = myListings.value.filter(a => a.id !== auctionId)
  } catch (error: any) {
    toast.error(error.response?.data?.message || 'Gagal menghapus lelang.')
  }
}

onMounted(() => {
  fetchAll()
  timer = setInterval(() => { now.value = new Date() }, 1000)
})
onUnmounted(() => { if (timer) clearInterval(timer) })

const isExpired  = (end: string) => new Date(end).getTime() <= now.value.getTime()
const statusLabel = (a: Auction) => {
  if (a.status === 'ended' || isExpired(a.end_time)) return 'ended'
  if (a.status === 'scheduled') return 'scheduled'
  return 'active'
}
const canEdit = (a: Auction) => a.status === 'scheduled'

const formatPrice = (value: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value)

const formatDate = (dateStr: string) =>
  new Date(dateStr).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' })

const listingCount = computed(() => myListings.value.length)
const bidCount     = computed(() => myBidAuctions.value.length)
</script>

<template>
  <div class="space-y-5">

    <!-- Header -->
    <div class="flex items-start justify-between gap-4">
      <div>
        <h1 class="text-xl font-extrabold" style="color:var(--text);">Dashboard Saya</h1>
        <p class="mt-0.5 text-sm" style="color:var(--text-3);">Kelola lelang dan pantau penawaran Anda.</p>
      </div>
      <router-link to="/create" class="btn-primary hidden sm:inline-flex text-sm">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" style="width:14px;height:14px;">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
        </svg>
        Buat Lelang
      </router-link>
    </div>

    <!-- Tabs -->
    <div class="flex p-0.5 rounded-lg gap-0.5 w-fit" style="background:var(--fill); border:1px solid var(--border);">
      <button v-for="tab in [
          { key: 'listings', label: 'Lelang Saya',      count: listingCount },
          { key: 'bids',     label: 'Riwayat Penawaran', count: bidCount }
        ]"
        :key="tab.key"
        @click="subTab = tab.key as any"
        class="flex items-center gap-2 px-4 py-1.5 rounded-md text-sm font-semibold transition-colors"
        :style="subTab === tab.key ? 'background:var(--dark); color:#fff;' : 'color:var(--text-2);'">
        {{ tab.label }}
        <span v-if="tab.count > 0"
          class="px-1.5 py-0.5 text-xs rounded-md font-bold"
          :style="subTab === tab.key ? 'background:rgba(255,255,255,0.2); color:#fff;' : 'background:var(--fill-2); color:var(--text-3);'">
          {{ tab.count }}
        </span>
      </button>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="flex flex-col items-center justify-center py-14 gap-3">
      <div class="w-8 h-8 rounded-full border-2 border-t-transparent animate-spin"
        style="border-color:var(--border-2); border-top-color:var(--dark);"></div>
      <p class="text-sm" style="color:var(--text-3);">Memuat data Anda...</p>
    </div>

    <div v-else>

      <!-- LISTINGS TAB -->
      <div v-if="subTab === 'listings'" class="space-y-4">
        <div v-if="myListings.length === 0"
          class="flex flex-col items-center py-14 rounded-xl card text-center px-6">
          <div class="w-12 h-12 rounded-xl flex items-center justify-center mb-3" style="background:var(--fill);">
            <svg class="w-6 h-6" style="color:var(--text-3);" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
            </svg>
          </div>
          <p class="text-sm font-semibold mb-1" style="color:var(--text);">Belum ada lelang</p>
          <p class="text-xs mb-4" style="color:var(--text-3);">Mulai jual barang pertama Anda.</p>
          <router-link to="/create" class="btn-primary text-sm">Buat Lelang Baru</router-link>
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div v-for="item in myListings" :key="item.id"
            class="card card-lift rounded-xl overflow-hidden flex flex-col">
            <!-- Image -->
            <div class="h-32 relative" style="background:var(--fill);">
              <img v-if="item.image_url" :src="item.image_url" :alt="item.title" class="w-full h-full object-cover" />
              <div v-else class="w-full h-full flex items-center justify-center">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1" class="w-10 h-10"
                  style="stroke:var(--border-2);">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
                </svg>
              </div>
              <div class="absolute top-2 left-2">
                <span v-if="statusLabel(item) === 'active'" class="badge-active">Aktif</span>
                <span v-else-if="statusLabel(item) === 'scheduled'" class="badge-scheduled">Terjadwal</span>
                <span v-else class="badge-ended">Selesai</span>
              </div>
            </div>

            <!-- Body -->
            <div class="p-4 flex flex-col grow">
              <router-link :to="`/auction/${item.id}`"
                class="text-sm font-bold line-clamp-1 mb-0.5 hover:underline" style="color:var(--text);">
                {{ item.title }}
              </router-link>
              <p class="text-xs mb-1.5" style="color:var(--text-3);">{{ formatDate(item.created_at) }}</p>
              <p class="text-sm line-clamp-2 grow" style="color:var(--text-2);">{{ item.description }}</p>

              <div class="mt-3 pt-3 border-t space-y-2.5" style="border-color:var(--border);">
                <div class="grid grid-cols-2 gap-2">
                  <div class="p-2.5 rounded-lg" style="background:var(--fill); border:1px solid var(--border);">
                    <p class="text-[10px] font-bold uppercase tracking-wider" style="color:var(--text-3);">Harga Awal</p>
                    <p class="text-sm font-bold" style="color:var(--text-2);">{{ formatPrice(item.starting_price) }}</p>
                  </div>
                  <div class="p-2.5 rounded-lg" style="background:var(--dark);">
                    <p class="text-[9px] font-bold uppercase tracking-wide whitespace-nowrap" style="color:rgba(255,255,255,0.5);">Tawaran Tertinggi</p>
                    <p class="text-sm font-extrabold text-white">{{ formatPrice(item.current_price) }}</p>
                  </div>
                </div>

                <div class="flex items-center gap-2">
                  <router-link :to="`/auction/${item.id}`"
                    class="grow text-center py-1.5 rounded-lg text-sm font-semibold"
                    style="background:var(--fill); color:var(--text-2); border:1px solid var(--border);">
                    Lihat Detail
                  </router-link>
                  <router-link v-if="canEdit(item)" :to="`/auction/${item.id}/edit`"
                    class="p-1.5 rounded-lg" title="Edit"
                    style="border:1px solid var(--border); color:var(--text-2);">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:14px;height:14px;">
                      <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                    </svg>
                  </router-link>
                  <button @click="handleDelete(item.id)"
                    class="p-1.5 rounded-lg" title="Hapus"
                    style="border:1px solid var(--border); color:var(--text-3);">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:14px;height:14px;">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                    </svg>
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- BIDS TAB -->
      <div v-if="subTab === 'bids'" class="space-y-4">
        <div v-if="myBidAuctions.length === 0"
          class="flex flex-col items-center py-14 rounded-xl card text-center px-6">
          <div class="w-12 h-12 rounded-xl flex items-center justify-center mb-3" style="background:var(--fill);">
            <svg class="w-6 h-6" style="color:var(--text-3);" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
            </svg>
          </div>
          <p class="text-sm font-semibold mb-1" style="color:var(--text);">Belum ada penawaran</p>
          <p class="text-xs mb-4" style="color:var(--text-3);">Jelajahi lelang dan ajukan tawaran pertama Anda.</p>
          <router-link to="/" class="btn-primary text-sm">Jelajahi Lelang</router-link>
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div v-for="item in myBidAuctions" :key="item.id"
            class="card card-lift rounded-xl p-4 flex flex-col">
            <!-- Header -->
            <div class="flex items-start justify-between gap-2 mb-1.5">
              <router-link :to="`/auction/${item.id}`"
                class="text-sm font-bold line-clamp-2 hover:underline" style="color:var(--text);">
                {{ item.title }}
              </router-link>
              <span v-if="statusLabel(item) === 'active'" class="badge-active shrink-0">Aktif</span>
              <span v-else-if="statusLabel(item) === 'scheduled'" class="badge-scheduled shrink-0">Terjadwal</span>
              <span v-else class="badge-ended shrink-0">Selesai</span>
            </div>
            <p class="text-xs mb-3" style="color:var(--text-3);">Berakhir: {{ formatDate(item.end_time) }}</p>

            <!-- Status pill -->
            <div v-if="statusLabel(item) === 'active'"
              class="flex items-center gap-2 p-2.5 rounded-lg text-xs font-semibold mb-3"
              :style="item.is_winning
                ? 'background:var(--dark); color:#fff;'
                : 'background:var(--fill); color:var(--text-2); border:1px solid var(--border);'">
              {{ item.is_winning ? 'Tawaran Anda Tertinggi' : 'Tawaran Anda Dikalahkan' }}
            </div>
            <div v-else class="p-2.5 rounded-lg text-xs font-semibold text-center mb-3"
              :style="item.winner_id === authStore.user?.id
                ? 'background:var(--dark); color:#fff;'
                : 'background:var(--fill); color:var(--text-2); border:1px solid var(--border);'">
              {{ item.winner_id === authStore.user?.id ? 'Anda memenangkan lelang ini' : 'Lelang selesai' }}
            </div>

            <!-- Prices + CTA -->
            <div class="mt-auto pt-3 border-t space-y-2.5" style="border-color:var(--border);">
              <div class="grid grid-cols-2 gap-2">
                <div class="p-2.5 rounded-lg" style="background:var(--fill); border:1px solid var(--border);">
                  <p class="text-[10px] font-bold uppercase tracking-wider" style="color:var(--text-3);">Tawaran Anda</p>
                  <p class="text-sm font-bold" style="color:var(--text-2);">{{ formatPrice(item.user_highest_bid) }}</p>
                </div>
                <div class="p-2.5 rounded-lg" style="background:var(--dark);">
                  <p class="text-[9px] font-bold uppercase tracking-wide whitespace-nowrap" style="color:rgba(255,255,255,0.5);">Tawaran Tertinggi</p>
                  <p class="text-sm font-extrabold text-white">{{ formatPrice(item.current_price) }}</p>
                </div>
              </div>
              <router-link :to="`/auction/${item.id}`"
                class="block w-full text-center py-1.5 rounded-lg text-sm font-semibold transition-colors"
                :style="!item.is_winning && statusLabel(item) === 'active'
                  ? 'background:var(--dark); color:#fff;'
                  : 'background:var(--fill); color:var(--text-2); border:1px solid var(--border);'">
                {{ !item.is_winning && statusLabel(item) === 'active' ? 'Tawar Kembali' : 'Lihat Detail' }}
              </router-link>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</template>
