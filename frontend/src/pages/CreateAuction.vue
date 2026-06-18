<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/api/axios'
import { useToast } from 'vue-toastification'

const router = useRouter()
const toast = useToast()

const title = ref('')
const description = ref('')
const startingPrice = ref<number | null>(null)
const bidIncrement = ref<number | null>(10000)
const startTime = ref('')
const endTime = ref('')
const errors = ref<Record<string, string[]>>({})
const loading = ref(false)

onMounted(() => {
  const tomorrow = new Date()
  tomorrow.setDate(tomorrow.getDate() + 1)
  tomorrow.setMinutes(tomorrow.getMinutes() - tomorrow.getTimezoneOffset())
  endTime.value = tomorrow.toISOString().slice(0, 16)
})

const handleSubmit = async () => {
  errors.value = {}
  if (!title.value || !description.value || !startingPrice.value || !bidIncrement.value || !endTime.value) {
    toast.error('Semua kolom wajib diisi.')
    return
  }
  loading.value = true
  try {
    const payload: Record<string, any> = {
      title: title.value,
      description: description.value,
      starting_price: startingPrice.value,
      bid_increment: bidIncrement.value,
      end_time: endTime.value.replace('T', ' ') + ':00',
    }
    if (startTime.value) {
      payload.start_time = startTime.value.replace('T', ' ') + ':00'
    }
    const response = await api.post('/auctions', payload)
    toast.success(response.data.message || 'Lelang berhasil dibuat!')
    router.push('/')
  } catch (error: any) {
    if (error.response?.status === 422) {
      errors.value = error.response.data.errors || {}
      toast.error(error.response.data.message || 'Gagal membuat lelang.')
    } else {
      toast.error('Gagal membuat lelang. Terjadi kesalahan pada server.')
    }
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="max-w-2xl mx-auto py-4">
    <div class="card p-8 rounded-2xl">

      <!-- Header -->
      <div class="flex items-center gap-3 mb-8">
        <router-link to="/" class="p-2 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 transition-all">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-5 h-5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
          </svg>
        </router-link>
        <div>
          <h2 class="text-2xl font-extrabold text-gray-900">Buat Lelang Baru</h2>
          <p class="text-xs text-gray-500 mt-0.5">Isi detail produk yang ingin Anda lelang.</p>
        </div>
      </div>

      <form @submit.prevent="handleSubmit" class="space-y-6">

        <!-- Title -->
        <div>
          <label for="title" class="block text-sm font-semibold text-gray-700 mb-1.5">Judul Lelang</label>
          <input id="title" type="text" required v-model="title"
            class="form-input" placeholder="Contoh: Lukisan Kolektor Bali Original" />
          <span v-if="errors.title" class="text-xs text-red-500 mt-1 block">{{ errors.title[0] }}</span>
        </div>

        <!-- Description -->
        <div>
          <label for="description" class="block text-sm font-semibold text-gray-700 mb-1.5">Deskripsi Barang</label>
          <textarea id="description" rows="4" required v-model="description"
            class="form-input" placeholder="Jelaskan kondisi barang, kelengkapan, dan informasi penting..."></textarea>
          <span v-if="errors.description" class="text-xs text-red-500 mt-1 block">{{ errors.description[0] }}</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
          <!-- Starting Price -->
          <div>
            <label for="starting-price" class="block text-sm font-semibold text-gray-700 mb-1.5">Harga Awal (IDR)</label>
            <div class="relative">
              <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400 text-sm font-semibold">Rp</span>
              <input id="starting-price" type="number" min="1" required v-model="startingPrice"
                class="form-input pl-10" placeholder="500000" />
            </div>
            <span v-if="errors.starting_price" class="text-xs text-red-500 mt-1 block">{{ errors.starting_price[0] }}</span>
          </div>

          <!-- Bid Increment -->
          <div>
            <label for="bid-increment" class="block text-sm font-semibold text-gray-700 mb-1.5">Kelipatan Minimum Bid (IDR)</label>
            <div class="relative">
              <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400 text-sm font-semibold">Rp</span>
              <input id="bid-increment" type="number" min="1" required v-model="bidIncrement"
                class="form-input pl-10" placeholder="10000" />
            </div>
            <span v-if="errors.bid_increment" class="text-xs text-red-500 mt-1 block">{{ errors.bid_increment[0] }}</span>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
          <!-- Start Time -->
          <div>
            <label for="start-time" class="block text-sm font-semibold text-gray-700 mb-1.5">
              Waktu Mulai
              <span class="font-normal text-gray-400">(opsional)</span>
            </label>
            <input id="start-time" type="datetime-local" v-model="startTime" class="form-input" />
            <p class="text-xs text-gray-400 mt-1">Kosong = langsung aktif</p>
            <span v-if="errors.start_time" class="text-xs text-red-500 mt-1 block">{{ errors.start_time[0] }}</span>
          </div>

          <!-- End Time -->
          <div>
            <label for="end-time" class="block text-sm font-semibold text-gray-700 mb-1.5">Waktu Selesai</label>
            <input id="end-time" type="datetime-local" required v-model="endTime" class="form-input" />
            <span v-if="errors.end_time" class="text-xs text-red-500 mt-1 block">{{ errors.end_time[0] }}</span>
          </div>
        </div>

        <!-- Actions -->
        <div class="pt-4 border-t border-gray-100 flex justify-end gap-3">
          <router-link to="/" class="btn-secondary text-sm">
            Batal
          </router-link>
          <button type="submit" :disabled="loading" class="btn-primary text-sm flex items-center gap-2">
            <svg v-if="loading" class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            {{ loading ? 'Membuat...' : 'Terbitkan Lelang' }}
          </button>
        </div>

      </form>
    </div>
  </div>
</template>
