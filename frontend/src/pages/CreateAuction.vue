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
const imageFile = ref<File | null>(null)
const imagePreview = ref<string | null>(null)
const isSubmitting = ref(false)
const errors = ref<Record<string, string[]>>({})
const isDragging = ref(false)

const handleImageChange = (e: Event) => {
  const file = (e.target as HTMLInputElement).files?.[0] ?? null
  setImage(file)
}

const setImage = (file: File | null) => {
  imageFile.value = file
  imagePreview.value = file ? URL.createObjectURL(file) : null
}

const clearImage = () => {
  imageFile.value = null
  imagePreview.value = null
  const input = document.getElementById('image-upload') as HTMLInputElement
  if (input) input.value = ''
}

const onDragOver = (e: DragEvent) => {
  e.preventDefault()
  isDragging.value = true
}

const onDragLeave = () => {
  isDragging.value = false
}

const onDrop = (e: DragEvent) => {
  e.preventDefault()
  isDragging.value = false
  const file = e.dataTransfer?.files?.[0] ?? null
  if (file && file.type.startsWith('image/')) setImage(file)
}

const handleSubmit = async () => {
  if (isSubmitting.value) return
  errors.value = {}
  isSubmitting.value = true
  try {
    const formData = new FormData()
    formData.append('title', title.value)
    formData.append('description', description.value)
    formData.append('starting_price', String(Number(startingPrice.value)))
    formData.append('bid_increment', String(Number(bidIncrement.value)))
    formData.append('end_time', toUTC(endTime.value))
    if (startTime.value) formData.append('start_time', toUTC(startTime.value))
    if (imageFile.value) formData.append('image', imageFile.value)
    await api.post('/auctions', formData, { headers: { 'Content-Type': 'multipart/form-data' } })
    toast.success('Lelang berhasil dibuat!')
    router.push('/my-auction')
  } catch (err: any) {
    if (err.response?.status === 422) {
      errors.value = err.response.data.errors || {}
      const firstError = Object.values(errors.value)[0]?.[0]
      toast.error(firstError || 'Periksa kembali data yang Anda masukkan.')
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

const toUTC = (localDatetime: string) => new Date(localDatetime).toISOString()
</script>

<template>
  <div class="max-w-2xl mx-auto">

    <div class="mb-5">
      <h1 class="text-xl font-extrabold" style="color:var(--text);">Buat Lelang Baru</h1>
      <p class="mt-0.5 text-sm" style="color:var(--text-3);">Isi detail barang lelang Anda di bawah ini.</p>
    </div>

    <div class="card rounded-xl p-6">
      <form @submit.prevent="handleSubmit" class="space-y-5">

        <!-- Foto -->
        <div>
          <label class="block text-xs font-bold uppercase tracking-wider mb-2" style="color:var(--text-3);">Foto Barang</label>

          <!-- Drop Zone -->
          <label for="image-upload"
            class="relative flex flex-col items-center justify-center w-full rounded-xl cursor-pointer transition-all overflow-hidden"
            :style="`min-height:180px; border:2px dashed ${isDragging ? 'var(--dark)' : 'var(--border-2)'}; background:${isDragging ? 'rgba(0,0,0,0.04)' : 'var(--fill)'};`"
            @dragover="onDragOver" @dragleave="onDragLeave" @drop="onDrop">

            <!-- Preview state -->
            <template v-if="imagePreview">
              <img :src="imagePreview" alt="Preview" class="w-full h-full object-cover absolute inset-0" style="min-height:180px;" />
              <!-- Overlay -->
              <div class="absolute inset-0 flex items-center justify-center opacity-0 hover:opacity-100 transition-opacity"
                style="background:rgba(0,0,0,0.45);">
                <span class="text-white text-xs font-semibold px-3 py-1.5 rounded-lg" style="background:rgba(0,0,0,0.5);">Ganti Foto</span>
              </div>
              <!-- Clear button -->
              <button type="button" @click.prevent="clearImage"
                class="absolute top-2 right-2 w-7 h-7 rounded-full flex items-center justify-center z-10 transition-all"
                style="background:rgba(0,0,0,0.55); color:#fff;"
                title="Hapus foto">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" style="width:14px;height:14px;">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
              </button>
            </template>

            <!-- Empty state -->
            <template v-else>
              <div class="flex flex-col items-center gap-2 py-8 px-4 text-center pointer-events-none">
                <div class="w-12 h-12 rounded-xl flex items-center justify-center mb-1" style="background:var(--fill-2);">
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width:24px;height:24px;color:var(--text-3);">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                  </svg>
                </div>
                <p class="text-sm font-semibold" style="color:var(--text-2);">Klik atau seret foto ke sini</p>
                <p class="text-xs" style="color:var(--text-3);">JPEG, PNG, WebP · Maks 2MB</p>
              </div>
            </template>
          </label>

          <input id="image-upload" type="file" accept="image/jpeg,image/png,image/jpg,image/webp" class="hidden" @change="handleImageChange" />
          <p v-if="errors.image" class="text-xs mt-1.5" style="color:var(--text-2);">{{ errors.image[0] }}</p>
        </div>

        <!-- Judul -->
        <div>
          <label for="title" class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color:var(--text-3);">
            Judul Barang <span style="color:var(--text);">*</span>
          </label>
          <input id="title" v-model="title" type="text" required
            placeholder="Contoh: Lukisan Barong Bali Antik"
            class="form-input" :style="errors.title ? 'border-color:var(--dark);' : ''" />
          <p v-if="errors.title" class="text-xs mt-1" style="color:var(--text-2);">{{ errors.title[0] }}</p>
        </div>

        <!-- Deskripsi -->
        <div>
          <label for="description" class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color:var(--text-3);">
            Deskripsi <span style="color:var(--text);">*</span>
          </label>
          <textarea id="description" v-model="description" required rows="4"
            placeholder="Jelaskan kondisi, spesifikasi, dan informasi penting lainnya..."
            class="form-input resize-none"
            :style="errors.description ? 'border-color:var(--dark);' : ''"></textarea>
          <p v-if="errors.description" class="text-xs mt-1" style="color:var(--text-2);">{{ errors.description[0] }}</p>
        </div>

        <!-- Harga & Kelipatan -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label for="starting_price" class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color:var(--text-3);">
              Harga Awal (Rp) <span style="color:var(--text);">*</span>
            </label>
            <input id="starting_price" v-model.number="startingPrice" type="number" min="0" required placeholder="0"
              class="form-input" :style="errors.starting_price ? 'border-color:var(--dark);' : ''" />
            <p v-if="errors.starting_price" class="text-xs mt-1" style="color:var(--text-2);">{{ errors.starting_price[0] }}</p>
          </div>
          <div>
            <label for="bid_increment" class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color:var(--text-3);">
              Kelipatan Tawaran (Rp) <span style="color:var(--text);">*</span>
            </label>
            <input id="bid_increment" v-model.number="bidIncrement" type="number" min="1" required placeholder="10000"
              class="form-input" :style="errors.bid_increment ? 'border-color:var(--dark);' : ''" />
            <p v-if="errors.bid_increment" class="text-xs mt-1" style="color:var(--text-2);">{{ errors.bid_increment[0] }}</p>
          </div>
        </div>

        <!-- Waktu -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label for="start_time" class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color:var(--text-3);">
              Waktu Mulai <span class="font-normal normal-case" style="color:var(--text-3);">(opsional)</span>
            </label>
            <input id="start_time" v-model="startTime" type="datetime-local" :min="getLocalDateTimeMin()"
              class="form-input" :style="errors.start_time ? 'border-color:var(--dark);' : ''" />
            <p v-if="errors.start_time" class="text-xs mt-1" style="color:var(--text-2);">{{ errors.start_time[0] }}</p>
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
          <router-link to="/" class="btn-ghost">Batal</router-link>
          <button type="submit" :disabled="isSubmitting" class="btn-primary">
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
