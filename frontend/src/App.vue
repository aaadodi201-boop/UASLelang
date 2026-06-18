<script setup lang="ts">
import { onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useToast } from 'vue-toastification'

const authStore = useAuthStore()
const router = useRouter()
const route = useRoute()
const toast = useToast()

onMounted(async () => {
  authStore.initialize()
  if (authStore.token) {
    await authStore.fetchMe()
  }
})

const handleLogout = async () => {
  try {
    await authStore.logout()
    toast.success('Sampai jumpa kembali!')
    router.push('/login')
  } catch {
    toast.error('Gagal logout, silakan coba lagi.')
  }
}
</script>

<template>
  <div class="min-h-screen flex flex-col" style="background-color:#F8FAFC; color:#111827; font-family:'Inter',sans-serif;">

    <!-- Navbar -->
    <header class="sticky top-0 z-50 shadow-sm" style="background-color:#0F172A;">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">

          <!-- Logo & Brand -->
          <div class="flex items-center gap-8">
            <router-link to="/" class="flex items-center gap-2.5">
              <div class="h-9 w-9 rounded-lg flex items-center justify-center" style="background-color:#F59E0B;">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="#0F172A" class="w-5 h-5">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1.5M6.31 5.69l1.06 1.06M5.69 12H4.5m1.81 4.31-1.06 1.06M12 20.25V22m5.69-2.44-1.06-1.06M20.25 12H19.5m-1.19-6.31-1.06 1.06M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                </svg>
              </div>
              <span class="text-xl font-bold text-white tracking-wide">LelangKita</span>
            </router-link>

            <nav class="hidden md:flex items-center gap-1">
              <router-link
                to="/"
                class="px-4 py-2 rounded-lg text-sm font-medium transition-colors"
                :class="route.path === '/' ? 'bg-white/10 text-white' : 'text-white/60 hover:text-white hover:bg-white/10'"
              >
                Home
              </router-link>
              <router-link
                v-if="authStore.isAuthenticated"
                to="/my-auction"
                class="px-4 py-2 rounded-lg text-sm font-medium transition-colors"
                :class="route.path === '/my-auction' ? 'bg-white/10 text-white' : 'text-white/60 hover:text-white hover:bg-white/10'"
              >
                Lelang Saya
              </router-link>
            </nav>
          </div>

          <!-- Auth Actions -->
          <div class="flex items-center gap-3">
            <template v-if="authStore.isAuthenticated">
              <router-link
                to="/create"
                class="hidden sm:inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-semibold text-gray-900 transition-all active:scale-95"
                style="background-color:#F59E0B;"
              >
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="w-4 h-4">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Buat Lelang
              </router-link>

              <div class="flex items-center gap-3 pl-3 border-l border-white/20">
                <div class="hidden sm:flex flex-col text-right">
                  <span class="text-sm font-semibold text-white">{{ authStore.user?.name }}</span>
                  <span class="text-xs text-white/50">{{ authStore.user?.email }}</span>
                </div>
                <button
                  @click="handleLogout"
                  class="p-2 rounded-lg text-white/60 hover:text-red-400 hover:bg-white/10 transition-all"
                  title="Logout"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                  </svg>
                </button>
              </div>
            </template>

            <template v-else>
              <router-link
                to="/login"
                class="px-4 py-2 rounded-lg text-sm font-medium text-white/70 hover:text-white transition-colors"
              >
                Masuk
              </router-link>
              <router-link
                to="/register"
                class="px-4 py-2 rounded-lg text-sm font-semibold text-gray-900 transition-all active:scale-95"
                style="background-color:#F59E0B;"
              >
                Daftar
              </router-link>
            </template>
          </div>

        </div>
      </div>
    </header>

    <!-- Main Content -->
    <main class="flex-grow max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
      <router-view v-slot="{ Component }">
        <transition name="fade" mode="out-in">
          <component :is="Component" />
        </transition>
      </router-view>
    </main>

    <!-- Footer -->
    <footer class="border-t py-6 text-center text-sm" style="background-color:#0F172A; color:rgba(255,255,255,0.4); border-color:#1E293B;">
      <div class="max-w-7xl mx-auto px-4">
        <p>&copy; 2026 <strong class="text-white/70">LelangKita</strong> — Tempat Lelang Online yang Aman dan Transparan</p>
      </div>
    </footer>

  </div>
</template>
