<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '@/api/axios'
import { useToast } from 'vue-toastification'

const route  = useRoute()
const router = useRouter()
const toast  = useToast()

const auctionId = Number(route.params.id)

const title        = ref('')
const description  = ref('')
const bidIncrement = ref<number | ''>('')
const startTime    = ref('')
const endTime      = ref('')
const imageFile    = ref<File | null>(null)
const imagePreview = ref<string | null>(null)
const existingImageUrl = ref<string | null>(null)

const loading      = ref(true)
const isSubmitting = ref(false)
const errors       = ref<Record<string, string[]>>({})

const toLocalDateTime = (iso: string | null) => {
  if (!iso) return ''
  const d = new Date(iso)
  d.setMinutes(d.getMinutes() - d.getTimezoneOffset())
  return d.toISOString().slice(0, 16)
}

onMounted(async () => {
  try {
    const { data } = await api.get(`/auctions/${auctionId}`)
    if (data.status !== 'scheduled') {
      toast.error('Lelang yang sudah dimulai tidak dapat diedit.')
      router.push('/my-auction')
      return
    }
    title.value        = data.title
    description.value  = data.description
    bidIncrement.value = Number(data.bid_increment)
    startTime.value    = toLocalDateTime(data.start_time)
    endTime.value      = toLocalDateTime(data.end_time)
    existingImageUrl.value = data.image_url ?? null
    imagePreview.value = existingImageUrl.value
  } catch {
    toast.error('Gagal memuat data lelang.')
    router.push('/my-auction')
  } finally {
    loading.value = false
  }
})

const handleImageChange = (e: Event) => {
  const file = (e.target as HTMLInputElement).files?.[0] ?? null
  imageFile.value = file
  imagePreview.value = file ? URL.createObjectURL(file) : existingImageUrl.value
}

const handleSubmit = async () => {
  if (isSubmitting.value) return
  errors.value = {}
  isSubmitting.value = true
  try {
    const formData = new FormData()
    formData.append('_method', 'PUT')
    formData.append('title', title.value)
    formData.append('description', description.value)
    formData.append('bid_increment', String(Number(bidIncrement.value)))
    formData.append('end_time', toUTC(endTime.value))
    if (startTime.value) formData.append('start_time', toUTC(startTime.value))
    if (imageFile.value) formData.append('image', imageFile.value)
    await api.post(`/auctions/${auctionId}`, formData, { headers: { 'Content-Type': 'multipart/form-data' } })
    toast.success('Lelang berhasil diperbarui!')
    router.push('/my-auction')
  } catch (err: any) {
    if (err.response?.status === 422) {
      errors.value = err.response.data.errors || {}
      const firstError = Object.values(errors.value)[0]?.[0]
      toast.error(firstError || 'Periksa kembali data yang Anda masukkan.')
    } else if (err.response?.status === 403) {
      toast.error('Anda tidak berhak mengedit lelang ini.')
      router.push('/my-auction')
    } else {
      toast.error('Gagal memperbarui lelang.')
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

const toUTC = (localDatetime: string) => new Date(localDatetime).toISOString()
</script>

<template>
  <div class="max-w-2xl mx-auto">

    <div class="mb-5 flex items-center gap-3">
      <router-link to="/my-auction"
        class="p-1.5 rounded-lg"
        style="border:1px solid var(--border); color:var(--text-3);">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:14px;height:14px;">
          <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
        </svg>
      </router-link>
      <div>
        <h1 class="text-xl font-extrabold" style="color:var(--text);">Edit Lelang</h1>
        <p class="text-sm" style="color:var(--text-3);">Hanya bisa diedit sebelum lelang dimulai.</p>
      </div>
    </div>

    <div v-if="loading" class="flex justify-center py-16">
      <div class="w-8 h-8 rounded-full border-2 border-t-transparent animate-spin"
        style="border-color:var(--border-2); border-top-color:var(--dark);"></div>
    </div>

    <div v-else class="card rounded-xl p-6">
      <form @submit.prevent="handleSubmit" class="space-y-5">

        <!-- Foto -->
        <div>
          <label class="block text-xs font-bold uppercase tracking-wider mb-2" style="color:var(--text-3);">Foto Barang</label>
          <div class="flex items-start gap-4">
            <div class="w-28 h-28 rounded-lg flex items-center justify-center overflow-hidden shrink-0"
              style="border:1px dashed var(--border-2); background:var(--fill);">
              <img v-if="imagePreview" :src="imagePreview" alt="Preview" class="w-full h-full object-cover" />
              <svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1" class="w-9 h-9"
                style="stroke:var(--border-2);">
                <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
              </svg>
            </div>
            <div class="flex-1 pt-1">
              <label for="image-upload-edit"
                class="cursor-pointer inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-sm font-medium"
                style="border:1px solid var(--border-2); color:var(--text-2); background:var(--surface);">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:14px;height:14px;">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                </svg>
                Ganti Foto
              </label>
              <input id="image-upload-edit" type="file" accept="image/jpeg,image/png,image/jpg,image/webp" class="hidden" @change="handleImageChange" />
              <p class="mt-1.5 text-xs" style="color:var(--text-3);">Kosongkan jika tidak ingin mengganti.</p>
              <p v-if="errors.image" class="text-xs mt-1" style="color:var(--text-2);">{{ errors.image[0] }}</p>
            </div>
          </div>
        </div>

        <!-- Judul -->
        <div>
          <label for="title" class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color:var(--text-3);">
            Judul Barang <span style="color:var(--text);">*</span>
          </label>
          <input id="title" v-model="title" type="text" required
            class="form-input" :style="errors.title ? 'border-color:var(--dark);' : ''" />
          <p v-if="errors.title" class="text-xs mt-1" style="color:var(--text-2);">{{ errors.title[0] }}</p>
        </div>

        <!-- Deskripsi -->
        <div>
          <label for="description" class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color:var(--text-3);">
            Deskripsi <span style="color:var(--text);">*</span>
          </label>
          <textarea id="description" v-model="description" required rows="4"
            class="form-input resize-none"
            :style="errors.description ? 'border-color:var(--dark);' : ''"></textarea>
          <p v-if="errors.description" class="text-xs mt-1" style="color:var(--text-2);">{{ errors.description[0] }}</p>
        </div>

        <!-- Kelipatan -->
        <div>
          <label for="bid_increment" class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color:var(--text-3);">
            Kelipatan Tawaran (Rp) <span style="color:var(--text);">*</span>
          </label>
          <input id="bid_increment" v-model.number="bidIncrement" type="number" min="1" required
            class="form-input" :style="errors.bid_increment ? 'border-color:var(--dark);' : ''" />
          <p v-if="errors.bid_increment" class="text-xs mt-1" style="color:var(--text-2);">{{ errors.bid_increment[0] }}</p>
        </div>

        <!-- Waktu -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label for="start_time" class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color:var(--text-3);">
              Waktu Mulai <span class="font-normal normal-case" style="color:var(--text-3);">(opsional)</span>
            </label>
            <input id="start_time" v-model="startTime" type="datetime-local" :min="getLocalDateTimeMin()" class="form-input" />
          </div>
          <div>
            <label for="end_time" class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color:var(--text-3);">
              Waktu Selesai <span style="color:var(--text);">*</span>
            </label>
            <input id="end_time" v-model="endTime" type="datetime-local" :min="getLocalDateTimeMin()" required
              class="form-input" :style="errors.end_time ? 'border-color:var(--dark);' : ''" />
            <p v-if="errors.end_time" class="text-xs mt-1" style="color:var(--text-2);">{{ errors.end_time[0] }}</p>
          </div>
        </div>

        <!-- Actions -->
        <div class="flex items-center justify-end gap-2.5 pt-3 border-t" style="border-color:var(--border);">
          <router-link to="/my-auction" class="btn-ghost">Batal</router-link>
          <button type="submit" :disabled="isSubmitting" class="btn-primary">
            <svg v-if="isSubmitting" class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            {{ isSubmitting ? 'Menyimpan...' : 'Simpan Perubahan' }}
          </button>
        </div>

      </form>
    </div>
  </div>
</template>
