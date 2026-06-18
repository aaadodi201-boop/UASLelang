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
  <div class="min-h-screen bg-slate-950 text-slate-100 flex flex-col antialiased">
    <!-- Navbar Header -->
    <header class="sticky top-0 z-50 bg-slate-900/80 backdrop-blur-md border-b border-slate-800">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
          <!-- Logo & Brand -->
          <div class="flex items-center gap-8">
            <router-link to="/" class="flex items-center gap-2 group">
              <div class="h-10 w-10 rounded-xl bg-gradient-to-tr from-violet-600 to-indigo-500 flex items-center justify-center shadow-lg shadow-violet-500/30 group-hover:scale-105 transition-transform">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6 text-white">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M14.25 9.75L16.5 12l-2.25 2.25m-4.5 0L7.5 12l2.25-2.25M6 20.25h12A2.25 2.25 0 0020.25 18V6A2.25 2.25 0 0018 3.75H6A2.25 2.25 0 003.75 6v12A2.25 2.25 0 006 20.25z" />
                </svg>
              </div>
              <span class="text-xl font-bold bg-gradient-to-r from-violet-400 to-indigo-300 bg-clip-text text-transparent tracking-wide">
                Ngelelang
              </span>
            </router-link>

            <!-- Navigation Links -->
            <nav class="hidden md:flex items-center gap-1">
              <router-link
                to="/"
                class="px-4 py-2 rounded-lg text-sm font-medium transition-all"
                :class="route.path === '/' ? 'bg-slate-800 text-violet-400' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50'"
              >
                Dashboard
              </router-link>
              <router-link
                v-if="authStore.isAuthenticated"
                to="/my-auction"
                class="px-4 py-2 rounded-lg text-sm font-medium transition-all"
                :class="route.path === '/my-auction' ? 'bg-slate-800 text-violet-400' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/50'"
              >
                Lelang Saya
              </router-link>
            </nav>
          </div>

          <!-- Auth Actions -->
          <div class="flex items-center gap-4">
            <template v-if="authStore.isAuthenticated">
              <router-link
                to="/create"
                class="hidden sm:inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-gradient-to-r from-violet-600 to-indigo-600 text-sm font-medium text-white hover:from-violet-500 hover:to-indigo-500 transition-all shadow-md shadow-violet-600/20 active:scale-95"
              >
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Buat Lelang
              </router-link>

              <div class="flex items-center gap-3 pl-4 border-l border-slate-800">
                <div class="hidden sm:flex flex-col text-right">
                  <span class="text-sm font-medium text-slate-200">{{ authStore.user?.name }}</span>
                  <span class="text-xs text-slate-500">{{ authStore.user?.email }}</span>
                </div>
                <button
                  @click="handleLogout"
                  class="p-2 text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 rounded-lg transition-all active:scale-95"
                  title="Logout"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                  </svg>
                </button>
              </div>
            </template>
            <template v-else>
              <div class="flex items-center gap-2">
                <router-link
                  to="/login"
                  class="px-4 py-2 text-sm font-medium text-slate-300 hover:text-white rounded-lg transition-all"
                >
                  Masuk
                </router-link>
                <router-link
                  to="/register"
                  class="px-4 py-2 text-sm font-medium text-white bg-slate-800 hover:bg-slate-700 rounded-lg border border-slate-700 transition-all active:scale-95"
                >
                  Daftar
                </router-link>
              </div>
            </template>
          </div>
        </div>
      </div>
    </header>

    <!-- Main Content Area -->
    <main class="flex-grow max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
      <router-view v-slot="{ Component }">
        <transition name="fade" mode="out-in">
          <component :is="Component" />
        </transition>
      </router-view>
    </main>

    <!-- Footer -->
    <footer class="bg-slate-900 border-t border-slate-800 py-6 text-center text-xs text-slate-500">
      <div class="max-w-7xl mx-auto px-4">
        <p>&copy; 2026 Ngelelang. Dibuat dengan &hearts; untuk UAS Pemrograman Berbasis Web.</p>
      </div>
    </footer>
  </div>
</template>
