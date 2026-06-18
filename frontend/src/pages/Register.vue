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
    errorMsg.value = 'Semua kolom harus diisi.'; return
  }
  if (password.value !== confirmPassword.value) {
    errorMsg.value = 'Konfirmasi kata sandi tidak cocok.'; return
  }
  if (password.value.length < 8) {
    errorMsg.value = 'Kata sandi minimal 8 karakter.'; return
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
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7.5v3m0 0v3m0-3h3m-3 0h-3m-9 0a9 9 0 1118 0 9 9 0 01-18 0z" />
          </svg>
        </div>
        <h2 class="text-xl font-extrabold" style="color:var(--text);">Buat Akun Baru</h2>
        <p class="mt-1.5 text-sm" style="color:var(--text-3);">
          Sudah punya akun?
          <router-link to="/login" class="font-semibold ml-0.5" style="color:var(--text);">Masuk di sini</router-link>
        </p>
      </div>

      <div class="card rounded-xl p-6">
        <div v-if="errorMsg" class="mb-4 p-3 rounded-lg text-sm" style="background:var(--fill); border:1px solid var(--border-2); color:var(--text-2);">
          {{ errorMsg }}
        </div>

        <form @submit.prevent="handleSubmit" class="space-y-3.5">
          <div>
            <label for="name" class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color:var(--text-3);">Nama Lengkap</label>
            <input id="name" v-model="name" type="text" required placeholder="Nama Anda"
              class="form-input" :style="errors.name ? 'border-color:var(--dark);' : ''" />
            <p v-if="errors.name" class="text-xs mt-1" style="color:var(--text-2);">{{ errors.name[0] }}</p>
          </div>

          <div>
            <label for="email" class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color:var(--text-3);">Email</label>
            <input id="email" v-model="email" type="email" autocomplete="email" required
              placeholder="nama@email.com" class="form-input"
              :style="errors.email ? 'border-color:var(--dark);' : ''" />
            <p v-if="errors.email" class="text-xs mt-1" style="color:var(--text-2);">{{ errors.email[0] }}</p>
          </div>

          <div>
            <label for="password" class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color:var(--text-3);">Kata Sandi</label>
            <input id="password" v-model="password" type="password" required
              placeholder="Minimal 8 karakter" class="form-input"
              :style="errors.password ? 'border-color:var(--dark);' : ''" />
            <p v-if="errors.password" class="text-xs mt-1" style="color:var(--text-2);">{{ errors.password[0] }}</p>
          </div>

          <div>
            <label for="confirm-password" class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color:var(--text-3);">Konfirmasi Kata Sandi</label>
            <input id="confirm-password" v-model="confirmPassword" type="password" required
              placeholder="Ulangi kata sandi" class="form-input" />
          </div>

          <button type="submit" :disabled="authStore.loading" class="btn-primary w-full py-2.5 mt-1">
            <span v-if="authStore.loading" class="flex items-center gap-2 justify-center">
              <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
              </svg>
              Mendaftar...
            </span>
            <span v-else>Daftar Sekarang</span>
          </button>
        </form>
      </div>

    </div>
  </div>
</template>
