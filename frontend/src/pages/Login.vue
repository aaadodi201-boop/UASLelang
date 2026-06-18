<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useToast } from 'vue-toastification'

const authStore = useAuthStore()
const router = useRouter()
const toast = useToast()

const email = ref('')
const password = ref('')
const errorMsg = ref('')
const errors = ref<Record<string, string[]>>({})

const handleSubmit = async () => {
  errorMsg.value = ''
  errors.value = {}
  if (!email.value || !password.value) {
    errorMsg.value = 'Email dan password harus diisi.'
    return
  }
  try {
    await authStore.login(email.value, password.value)
    toast.success('Login berhasil! Selamat datang.')
    router.push('/')
  } catch (err: any) {
    if (err.response?.status === 422) {
      errors.value = err.response.data.errors || {}
      errorMsg.value = err.response.data.message || 'Validasi gagal.'
    } else {
      errorMsg.value = err.response?.data?.message || 'Email atau password salah.'
    }
  }
}
</script>

<template>
  <div class="flex items-center justify-center min-h-[70vh] px-4">
    <div class="w-full max-w-md">

      <!-- Card -->
      <div class="card p-8 rounded-2xl">
        <div class="text-center mb-8">
          <div class="mx-auto h-14 w-14 rounded-2xl flex items-center justify-center mb-4" style="background-color:#0F172A;">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="#F59E0B" class="w-7 h-7">
              <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
            </svg>
          </div>
          <h2 class="text-2xl font-extrabold text-gray-900">Selamat Datang</h2>
          <p class="mt-1 text-sm text-gray-500">
            Belum punya akun?
            <router-link to="/register" class="font-semibold hover:underline" style="color:#0F172A;">
              Daftar sekarang
            </router-link>
          </p>
        </div>

        <form @submit.prevent="handleSubmit" class="space-y-4">
          <div v-if="errorMsg" class="p-3 text-sm rounded-lg border" style="background-color:#FEE2E2; border-color:#FECACA; color:#B91C1C;">
            {{ errorMsg }}
          </div>

          <div>
            <label for="email" class="block text-sm font-semibold text-gray-700 mb-1.5">Alamat Email</label>
            <input id="email" type="email" autocomplete="email" required v-model="email"
              class="form-input" placeholder="nama@email.com" />
            <span v-if="errors.email" class="text-xs text-red-500 mt-1 block">{{ errors.email[0] }}</span>
          </div>

          <div>
            <label for="password" class="block text-sm font-semibold text-gray-700 mb-1.5">Kata Sandi</label>
            <input id="password" type="password" autocomplete="current-password" required v-model="password"
              class="form-input" placeholder="••••••••" />
            <span v-if="errors.password" class="text-xs text-red-500 mt-1 block">{{ errors.password[0] }}</span>
          </div>

          <div class="pt-2">
            <button type="submit" :disabled="authStore.loading" class="btn-primary w-full flex justify-center text-sm">
              <span v-if="authStore.loading" class="flex items-center gap-2">
                <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                Memproses...
              </span>
              <span v-else>Masuk ke Akun</span>
            </button>
          </div>
        </form>
      </div>

    </div>
  </div>
</template>
