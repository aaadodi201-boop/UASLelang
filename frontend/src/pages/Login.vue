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
      errorMsg.value = err.response.data.message || 'Validasi gagal'
    } else {
      errorMsg.value = err.response?.data?.message || 'Email atau password salah.'
      toast.error('Login gagal. Silakan periksa kembali kredensial Anda.')
    }
  }
}
</script>

<template>
  <div class="flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full space-y-8 glass-panel p-8 rounded-2xl glow-card">
      <div class="text-center">
        <div class="mx-auto h-12 w-12 rounded-xl bg-gradient-to-tr from-violet-600 to-indigo-500 flex items-center justify-center shadow-lg shadow-violet-500/30">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6 text-white">
            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
          </svg>
        </div>
        <h2 class="mt-6 text-3xl font-extrabold text-white">Selamat Datang</h2>
        <p class="mt-2 text-sm text-slate-400">
          Atau
          <router-link to="/register" class="font-medium text-violet-400 hover:text-violet-300">
            daftar akun baru sekarang
          </router-link>
        </p>
      </div>

      <form class="mt-8 space-y-6" @submit.prevent="handleSubmit">
        <div class="rounded-md space-y-4">
          <div v-if="errorMsg" class="p-3 text-sm rounded-lg bg-rose-500/10 border border-rose-500/20 text-rose-400">
            {{ errorMsg }}
          </div>
          <div>
            <label for="email-address" class="block text-sm font-medium text-slate-300 mb-1">Alamat Email</label>
            <input id="email-address" name="email" type="email" autocomplete="email" required v-model="email"
              class="appearance-none block w-full px-3 py-2.5 border border-slate-700 rounded-lg bg-slate-900/50 text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-violet-500/50 focus:border-violet-500 transition-all text-sm"
              placeholder="nama@email.com" />
            <span v-if="errors.email" class="text-xs text-rose-400 mt-1 block">{{ errors.email[0] }}</span>
          </div>
          <div>
            <label for="password" class="block text-sm font-medium text-slate-300 mb-1">Kata Sandi</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required v-model="password"
              class="appearance-none block w-full px-3 py-2.5 border border-slate-700 rounded-lg bg-slate-900/50 text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-violet-500/50 focus:border-violet-500 transition-all text-sm"
              placeholder="••••••••" />
            <span v-if="errors.password" class="text-xs text-rose-400 mt-1 block">{{ errors.password[0] }}</span>
          </div>
        </div>
        <div>
          <button type="submit" :disabled="authStore.loading"
            class="group relative w-full flex justify-center py-2.5 px-4 border border-transparent text-sm font-medium rounded-lg text-white bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-500 hover:to-indigo-500 focus:outline-none disabled:opacity-50 disabled:cursor-not-allowed transition-all shadow-md shadow-violet-600/20 active:scale-95">
            <span v-if="authStore.loading" class="flex items-center gap-2">
              <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
              </svg>
              Sedang memproses...
            </span>
            <span v-else>Masuk ke Akun</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</template>
