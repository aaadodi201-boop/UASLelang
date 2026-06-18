<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useToast } from 'vue-toastification'

const authStore = useAuthStore()
const router = useRouter()
const route = useRoute()
const toast = useToast()

const showDropdown = ref(false)

onMounted(async () => {
  if (authStore.token) await authStore.fetchMe()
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
  <div class="min-h-screen flex flex-col" style="background:var(--bg); color:var(--text);">

    <!-- Navbar -->
    <header class="navbar-tahoe">
      <div class="max-w-7xl mx-auto px-5 sm:px-8">
        <div class="flex items-center justify-between h-14">

          <!-- Brand -->
          <div class="flex items-center gap-6">
            <router-link to="/" class="flex items-center">
              <span class="text-lg font-black tracking-tight" style="color:var(--text);">lelang.kita</span>
            </router-link>
          </div>

          <!-- Auth -->
          <div class="flex items-center gap-2">
            <template v-if="authStore.isAuthenticated">
              <div class="relative">
                <!-- Profile Trigger -->
                <button @click="showDropdown = !showDropdown" 
                  class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg hover:bg-black/5 dark:hover:bg-white/5 transition-colors cursor-pointer select-none">
                  <!-- Avatar circle -->
                  <div class="h-7 w-7 rounded-full bg-neutral-900 text-white flex items-center justify-center font-bold text-xs">
                    {{ authStore.user?.name ? authStore.user.name.charAt(0).toUpperCase() : 'U' }}
                  </div>
                  <div class="hidden sm:block text-left">
                    <p class="text-sm font-semibold leading-none" style="color:var(--text);">{{ authStore.user?.name }}</p>
                  </div>
                  <!-- Arrow icon -->
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" 
                    class="w-3 h-3 transition-transform duration-200" :class="{ 'rotate-180': showDropdown }">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                  </svg>
                </button>

                <!-- Backdrop overlay to close dropdown -->
                <div v-if="showDropdown" @click="showDropdown = false" class="fixed inset-0 z-40 bg-transparent"></div>

                <!-- Dropdown Card -->
                <div v-if="showDropdown" 
                  class="absolute right-0 mt-2 w-56 rounded-xl border p-3.5 space-y-3 shadow-xl z-50 text-left card"
                  style="box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1), 0 8px 16px -8px rgba(0,0,0,0.1);">
                  <div>
                    <p class="text-sm font-bold animate-fade-in" style="color:var(--text);">{{ authStore.user?.name }}</p>
                    <p class="text-xs" style="color:var(--text-3);">{{ authStore.user?.email }}</p>
                  </div>
                  <div class="border-t" style="border-color:var(--border);"></div>
                  <button @click="handleLogout(); showDropdown = false" 
                    class="w-full text-left py-2 px-3 rounded-lg text-sm font-semibold text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-500/10 flex items-center gap-2 transition-colors cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                    </svg>
                    Keluar / Logout
                  </button>
                </div>
              </div>
            </template>

            <template v-else>
              <router-link to="/login"
                class="px-3.5 py-1.5 text-sm font-medium rounded-md transition-colors"
                style="color:var(--text-2);">
                Masuk
              </router-link>
              <router-link to="/register" class="btn-primary text-sm" style="padding:0.4rem 0.875rem;">
                Daftar
              </router-link>
            </template>
          </div>

        </div>
      </div>
    </header>

    <!-- Content -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-5 sm:px-8 py-7">
      <router-view v-slot="{ Component }">
        <transition name="fade" mode="out-in">
          <component :is="Component" />
        </transition>
      </router-view>
    </main>

    <!-- Footer -->
    <footer class="border-t py-4 text-center text-xs" style="background:rgba(255,255,255,0.4); border-color:var(--border); color:var(--text-3); backdrop-filter:blur(10px);">
      <div class="max-w-7xl mx-auto px-5">
        &copy; 2026 lelang.kita — UAS Pemrograman Berbasis Web
      </div>
    </footer>

  </div>
</template>
