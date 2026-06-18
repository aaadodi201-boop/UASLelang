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
  if (!email.value || !password.value) { errorMsg.value = 'Email dan password harus diisi.'; return }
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
    }
  }
}
</script>

<template>
  <div class="flex items-center justify-center py-10 px-4">
    <div class="w-full max-w-sm">

      <div class="text-center mb-6">
        <div class="inline-flex h-12 w-12 rounded-xl items-center justify-center mb-4"
          style="background:var(--dark);">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="white" style="width:20px;height:20px;">
            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
          </svg>
        </div>
        <h2 class="text-xl font-extrabold" style="color:var(--text);">Selamat Datang Kembali</h2>
        <p class="mt-1.5 text-sm" style="color:var(--text-3);">
          Belum punya akun?
          <router-link to="/register" class="font-semibold ml-0.5" style="color:var(--text);">Daftar sekarang</router-link>
        </p>
      </div>

      <div class="card rounded-xl p-6">
        <div v-if="errorMsg" class="mb-4 p-3 rounded-lg text-sm" style="background:var(--fill); border:1px solid var(--border-2); color:var(--text-2);">
          {{ errorMsg }}
        </div>

        <form @submit.prevent="handleSubmit" class="space-y-4">
          <div>
            <label for="email" class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color:var(--text-3);">Email</label>
            <input id="email" v-model="email" type="email" autocomplete="email" required
              placeholder="nama@email.com" class="form-input"
              :style="errors.email ? 'border-color:var(--dark);' : ''" />
            <p v-if="errors.email" class="text-xs mt-1" style="color:var(--text-2);">{{ errors.email[0] }}</p>
          </div>

          <div>
            <label for="password" class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color:var(--text-3);">Kata Sandi</label>
            <input id="password" v-model="password" type="password" autocomplete="current-password" required
              placeholder="••••••••" class="form-input"
              :style="errors.password ? 'border-color:var(--dark);' : ''" />
            <p v-if="errors.password" class="text-xs mt-1" style="color:var(--text-2);">{{ errors.password[0] }}</p>
          </div>

          <button type="submit" :disabled="authStore.loading" class="btn-primary w-full py-2.5 mt-1">
            <span v-if="authStore.loading" class="flex items-center gap-2 justify-center">
              <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
              </svg>
              Memproses...
            </span>
            <span v-else>Masuk ke Akun</span>
          </button>
        </form>
      </div>

    </div>
  </div>
</template>
