<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useToast } from 'vue-toastification'

const authStore = useAuthStore()
const router = useRouter()
const toast = useToast()

const name = ref('')
const email = ref('')
const password = ref('')
const confirmPassword = ref('')
const errorMsg = ref('')
const errors = ref<Record<string, string[]>>({})

const handleSubmit = async () => {
  errorMsg.value = ''
  errors.value = {}
  if (!name.value || !email.value || !password.value || !confirmPassword.value) {
    errorMsg.value = 'Semua kolom harus diisi.'
    return
  }
  if (password.value !== confirmPassword.value) {
    errorMsg.value = 'Konfirmasi kata sandi tidak cocok.'
    return
  }
  if (password.value.length < 8) {
    errorMsg.value = 'Kata sandi minimal 8 karakter.'
    return
  }
  try {
    await authStore.register(name.value, email.value, password.value)
    toast.success('Registrasi berhasil! Selamat bergabung.')
    router.push('/')
  } catch (err: any) {
    if (err.response?.status === 422) {
      errors.value = err.response.data.errors || {}
      errorMsg.value = err.response.data.message || 'Validasi gagal.'
    } else {
      errorMsg.value = err.response?.data?.message || 'Registrasi gagal. Coba email lain.'
    }
  }
}
</script>

<template>
  <div class="flex items-center justify-center min-h-[70vh] px-4 py-8">
    <div class="w-full max-w-md">

      <div class="card p-8 rounded-2xl">
        <div class="text-center mb-8">
          <div class="mx-auto h-14 w-14 rounded-2xl flex items-center justify-center mb-4" style="background-color:#0F172A;">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="#F59E0B" class="w-7 h-7">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19 7.5v3m0 0v3m0-3h3m-3 0h-3m-9 0a9 9 0 1118 0 9 9 0 01-18 0z" />
            </svg>
          </div>
          <h2 class="text-2xl font-extrabold text-gray-900">Daftar Akun Baru</h2>
          <p class="mt-1 text-sm text-gray-500">
            Sudah punya akun?
            <router-link to="/login" class="font-semibold hover:underline" style="color:#0F172A;">
              Masuk di sini
            </router-link>
          </p>
        </div>

        <form @submit.prevent="handleSubmit" class="space-y-4">
          <div v-if="errorMsg" class="p-3 text-sm rounded-lg border" style="background-color:#FEE2E2; border-color:#FECACA; color:#B91C1C;">
            {{ errorMsg }}
          </div>

          <div>
            <label for="name" class="block text-sm font-semibold text-gray-700 mb-1.5">Nama Lengkap</label>
            <input id="name" type="text" required v-model="name" class="form-input" placeholder="Nama Anda" />
            <span v-if="errors.name" class="text-xs text-red-500 mt-1 block">{{ errors.name[0] }}</span>
          </div>

          <div>
            <label for="email" class="block text-sm font-semibold text-gray-700 mb-1.5">Alamat Email</label>
            <input id="email" type="email" autocomplete="email" required v-model="email"
              class="form-input" placeholder="nama@email.com" />
            <span v-if="errors.email" class="text-xs text-red-500 mt-1 block">{{ errors.email[0] }}</span>
          </div>

          <div>
            <label for="password" class="block text-sm font-semibold text-gray-700 mb-1.5">Kata Sandi</label>
            <input id="password" type="password" required v-model="password"
              class="form-input" placeholder="Minimal 8 karakter" />
            <span v-if="errors.password" class="text-xs text-red-500 mt-1 block">{{ errors.password[0] }}</span>
          </div>

          <div>
            <label for="confirm-password" class="block text-sm font-semibold text-gray-700 mb-1.5">Konfirmasi Kata Sandi</label>
            <input id="confirm-password" type="password" required v-model="confirmPassword"
              class="form-input" placeholder="Ulangi kata sandi" />
          </div>

          <div class="pt-2">
            <button type="submit" :disabled="authStore.loading" class="btn-primary w-full flex justify-center text-sm">
              <span v-if="authStore.loading" class="flex items-center gap-2">
                <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                Mendaftar...
              </span>
              <span v-else>Daftar Sekarang</span>
            </button>
          </div>
        </form>
      </div>

    </div>
  </div>
</template>
