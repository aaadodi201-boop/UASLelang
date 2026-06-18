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
    errorMsg.value = 'Kata sandi minimal harus 8 karakter.'
    return
  }
  try {
    await authStore.register(name.value, email.value, password.value)
    toast.success('Registrasi berhasil! Selamat bergabung.')
    router.push('/')
  } catch (err: any) {
    if (err.response?.status === 422) {
      errors.value = err.response.data.errors || {}
      errorMsg.value = err.response.data.message || 'Validasi gagal'
    } else {
      errorMsg.value = err.response?.data?.message || 'Registrasi gagal. Coba email lain.'
      toast.error('Registrasi gagal. Silakan coba kembali.')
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
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7.5v3m0 0v3m0-3h3m-3 0h-3m-9 0a9 9 0 1118 0 9 9 0 01-18 0z" />
          </svg>
        </div>
        <h2 class="mt-6 text-3xl font-extrabold text-white">Daftar Akun Baru</h2>
        <p class="mt-2 text-sm text-slate-400">
          Sudah punya akun?
          <router-link to="/login" class="font-medium text-violet-400 hover:text-violet-300">masuk di sini</router-link>
        </p>
      </div>

      <form class="mt-8 space-y-6" @submit.prevent="handleSubmit">
        <div class="rounded-md space-y-4">
          <div v-if="errorMsg" class="p-3 text-sm rounded-lg bg-rose-500/10 border border-rose-500/20 text-rose-400">
            {{ errorMsg }}
          </div>
          <div>
            <label for="name" class="block text-sm font-medium text-slate-300 mb-1">Nama Lengkap</label>
            <input id="name" name="name" type="text" required v-model="name"
              class="appearance-none block w-full px-3 py-2.5 border border-slate-700 rounded-lg bg-slate-900/50 text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-violet-500/50 focus:border-violet-500 transition-all text-sm"
              placeholder="Nama Anda" />
            <span v-if="errors.name" class="text-xs text-rose-400 mt-1 block">{{ errors.name[0] }}</span>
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
            <input id="password" name="password" type="password" required v-model="password"
              class="appearance-none block w-full px-3 py-2.5 border border-slate-700 rounded-lg bg-slate-900/50 text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-violet-500/50 focus:border-violet-500 transition-all text-sm"
              placeholder="Minimal 8 karakter" />
            <span v-if="errors.password" class="text-xs text-rose-400 mt-1 block">{{ errors.password[0] }}</span>
          </div>
          <div>
            <label for="confirm-password" class="block text-sm font-medium text-slate-300 mb-1">Konfirmasi Kata Sandi</label>
            <input id="confirm-password" name="confirm_password" type="password" required v-model="confirmPassword"
              class="appearance-none block w-full px-3 py-2.5 border border-slate-700 rounded-lg bg-slate-900/50 text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-violet-500/50 focus:border-violet-500 transition-all text-sm"
              placeholder="Ulangi kata sandi" />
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
              Sedang mendaftar...
            </span>
            <span v-else>Daftar Sekarang</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</template>
