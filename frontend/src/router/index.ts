import { createRouter, createWebHistory } from 'vue-router'
import Dashboard from '@/pages/Dashboard.vue'
import Login from '@/pages/Login.vue'
import Register from '@/pages/Register.vue'
import CreateAuction from '@/pages/CreateAuction.vue'
import AuctionDetail from '@/pages/AuctionDetail.vue'
import MyAuction from '@/pages/MyAuction.vue'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/',             component: Dashboard },
    { path: '/login',        component: Login },
    { path: '/register',     component: Register },
    { path: '/auction/:id',  component: AuctionDetail },
    { path: '/create',       component: CreateAuction,  meta: { requiresAuth: true } },
    { path: '/my-auction',   component: MyAuction,      meta: { requiresAuth: true } },
  ],
})

router.beforeEach((to) => {
  const token = localStorage.getItem('token')

  // Redirect unauthenticated users away from protected pages
  if (to.meta.requiresAuth && !token) {
    return '/login'
  }

  // Redirect logged-in users away from login/register
  if ((to.path === '/login' || to.path === '/register') && token) {
    return '/'
  }
})

export default router
