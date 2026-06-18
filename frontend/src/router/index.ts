import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import Dashboard from '@/pages/Dashboard.vue'
import Login from '@/pages/Login.vue'
import Register from '@/pages/Register.vue'
import AuctionDetail from '@/pages/AuctionDetail.vue'
import CreateAuction from '@/pages/CreateAuction.vue'
import EditAuction from '@/pages/EditAuction.vue'
import MyAuction from '@/pages/MyAuction.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    { path: '/',                    component: Dashboard },
    { path: '/login',               component: Login },
    { path: '/register',            component: Register },
    { path: '/auction/:id',         component: AuctionDetail },
    { path: '/create',              component: CreateAuction, meta: { requiresAuth: true } },
    { path: '/auction/:id/edit',    component: EditAuction,   meta: { requiresAuth: true } },
    { path: '/my-auction',          component: MyAuction,     meta: { requiresAuth: true } },
  ],
})

router.beforeEach((to) => {
  const authStore = useAuthStore()
  const token = authStore.token
  if (to.meta.requiresAuth && !token) {
    return '/login'
  }
  if ((to.path === '/login' || to.path === '/register') && token) {
    return '/'
  }
})

export default router
