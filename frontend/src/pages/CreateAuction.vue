<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/api/axios'
import { useToast } from 'vue-toastification'

const router = useRouter()
const toast = useToast()

const title = ref('')
const description = ref('')
const startingPrice = ref<number | ''>('')
const bidIncrement = ref<number | ''>('')
const startTime = ref('')
const endTime = ref('')
const isSubmitting = ref(false)
const errors = ref<Record<string, string[]>>({})

const handleSubmit = async () => {
  errors.value = {}
  isSubmitting.value = true
  try {
    const payload: Record<string, any> = {
      title: title.value,
      description: description.value,
      starting_price: Number(startingPrice.value),
      bid_increment: Number(bidIncrement.value),
      end_time: endTime.value,
    }
    if (startTime.value) payload.start_time = startTime.value
    await api.post('/auctions', payload)
    toast.success('Lelang berhasil dibuat!')
    router.push('/my-auction')
  } catch (err: any) {
    if (err.response?.status === 422) {
      errors.value = err.response.data.errors || {}
      toast.error('Periksa kembali data yang Anda masukkan.')
    } else {
      toast.error('Gagal membuat lelang. Silakan coba lagi.')
    }
  } finally {
    isSubmitting.value = false
  }
}

const getLocalDateTimeMin = () => {
  const now = new Date()
  now.setMinutes(now.getMinutes() - now.getTimezoneOffset())
  return now.toISOString().slice(0, 16)
}
</script>

<template>
  <div class="max-w-2xl mx-auto">
    <div class="mb-8">
      <h1 class="text-3xl font-extrabold text-white">Buat Lelang Baru</h1>
      <p class="mt-2 text-slate-400">Isi detail barang lelang Anda di bawah ini.</p>
    </div>

    <div class="glass-panel rounded-2xl glow-card p-8">
      <form @submit.prevent="handleSubmit" class="space-y-6">
        <div>
          <label for="title" class="block text-sm font-medium text-slate-300 mb-1.5">Judul Barang <span class="text-rose-400">*</span></label>
          <input id="title" v-model="title" type="text" required placeholder="Contoh: MacBook Pro 14-inch 2023"
            class="block w-full px-3 py-2.5 border rounded-lg bg-slate-900/50 text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-violet-500/50 focus:border-violet-500 transition-all text-sm"
            :class="errors.title ? 'border-rose-500' : 'border-slate-700'" />
          <span v-if="errors.title" class="text-xs text-rose-400 mt-1 block">{{ errors.title[0] }}</span>
        </div>

        <div>
          <label for="description" class="block text-sm font-medium text-slate-300 mb-1.5">Deskripsi <span class="text-rose-400">*</span></label>
          <textarea id="description" v-model="description" required rows="4" placeholder="Jelaskan kondisi, spesifikasi, dan informasi penting lainnya..."
            class="block w-full px-3 py-2.5 border rounded-lg bg-slate-900/50 text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-violet-500/50 focus:border-violet-500 transition-all text-sm resize-none"
            :class="errors.description ? 'border-rose-500' : 'border-slate-700'"></textarea>
          <span v-if="errors.description" class="text-xs text-rose-400 mt-1 block">{{ errors.description[0] }}</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
          <div>
            <label for="starting_price" class="block text-sm font-medium text-slate-300 mb-1.5">Harga Awal (Rp) <span class="text-rose-400">*</span></label>
            <input id="starting_price" v-model.number="startingPrice" type="number" min="0" required placeholder="0"
              class="block w-full px-3 py-2.5 border rounded-lg bg-slate-900/50 text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-violet-500/50 focus:border-violet-500 transition-all text-sm"
              :class="errors.starting_price ? 'border-rose-500' : 'border-slate-700'" />
            <span v-if="errors.starting_price" class="text-xs text-rose-400 mt-1 block">{{ errors.starting_price[0] }}</span>
          </div>
          <div>
            <label for="bid_increment" class="block text-sm font-medium text-slate-300 mb-1.5">Kelipatan Tawaran (Rp) <span class="text-rose-400">*</span></label>
            <input id="bid_increment" v-model.number="bidIncrement" type="number" min="1" required placeholder="10000"
              class="block w-full px-3 py-2.5 border rounded-lg bg-slate-900/50 text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-violet-500/50 focus:border-violet-500 transition-all text-sm"
              :class="errors.bid_increment ? 'border-rose-500' : 'border-slate-700'" />
            <span v-if="errors.bid_increment" class="text-xs text-rose-400 mt-1 block">{{ errors.bid_increment[0] }}</span>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
          <div>
            <label for="start_time" class="block text-sm font-medium text-slate-300 mb-1.5">Waktu Mulai <span class="text-slate-500 text-xs">(opsional)</span></label>
            <input id="start_time" v-model="startTime" type="datetime-local" :min="getLocalDateTimeMin()"
              class="block w-full px-3 py-2.5 border border-slate-700 rounded-lg bg-slate-900/50 text-white focus:outline-none focus:ring-2 focus:ring-violet-500/50 focus:border-violet-500 transition-all text-sm" />
            <span v-if="errors.start_time" class="text-xs text-rose-400 mt-1 block">{{ errors.start_time[0] }}</span>
          </div>
          <div>
            <label for="end_time" class="block text-sm font-medium text-slate-300 mb-1.5">Waktu Selesai <span class="text-rose-400">*</span></label>
            <input id="end_time" v-model="endTime" type="datetime-local" :min="getLocalDateTimeMin()" required
              class="block w-full px-3 py-2.5 border rounded-lg bg-slate-900/50 text-white focus:outline-none focus:ring-2 focus:ring-violet-500/50 focus:border-violet-500 transition-all text-sm"
              :class="errors.end_time ? 'border-rose-500' : 'border-slate-700'" />
            <span v-if="errors.end_time" class="text-xs text-rose-400 mt-1 block">{{ errors.end_time[0] }}</span>
          </div>
        </div>

        <div class="flex items-center justify-end gap-4 pt-2">
          <router-link to="/" class="px-5 py-2.5 text-sm font-medium text-slate-400 hover:text-slate-200 rounded-lg hover:bg-slate-800 transition-all">
            Batal
          </router-link>
          <button type="submit" :disabled="isSubmitting"
            class="px-6 py-2.5 rounded-lg bg-gradient-to-r from-violet-600 to-indigo-600 text-sm font-medium text-white hover:from-violet-500 hover:to-indigo-500 disabled:opacity-50 disabled:cursor-not-allowed transition-all shadow-md shadow-violet-600/20 active:scale-95 flex items-center gap-2">
            <svg v-if="isSubmitting" class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            {{ isSubmitting ? 'Menyimpan...' : 'Buat Lelang' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>
