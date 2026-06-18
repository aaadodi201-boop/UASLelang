import { defineStore } from 'pinia'
import api from '@/api/axios'
import echo from '@/api/echo'

interface User {
  id: number
  name: string
  email: string
  created_at?: string
  updated_at?: string
}

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null as User | null,
    token: null as string | null,
    loading: false,
  }),

  getters: {
    isAuthenticated: (state) => !!state.token && !!state.user,
  },

  actions: {
    initialize() {
      const savedToken = localStorage.getItem('token')
      const savedUser = localStorage.getItem('user')
      if (savedToken && savedUser) {
        this.token = savedToken
        try {
          this.user = JSON.parse(savedUser)
          // Set Echo header
          if (echo.connector && echo.connector.options) {
            echo.connector.options.auth = echo.connector.options.auth || { headers: {} }
            echo.connector.options.auth.headers = echo.connector.options.auth.headers || {}
            echo.connector.options.auth.headers.Authorization = `Bearer ${savedToken}`
          }
        } catch (e) {
          this.clearSession()
        }
      }
    },

    async register(name: string, email: string, password: string) {
      this.loading = true
      try {
        const response = await api.post('/register', { name, email, password })
        const { user, token } = response.data
        this.setSession(token, user)
        return user
      } finally {
        this.loading = false
      }
    },

    async login(email: string, password: string) {
      this.loading = true
      try {
        const response = await api.post('/login', { email, password })
        const { user, token } = response.data
        this.setSession(token, user)
        return user
      } finally {
        this.loading = false
      }
    },

    async logout() {
      this.loading = true
      try {
        await api.post('/logout')
      } catch (error) {
        console.error('Logout error on backend:', error)
      } finally {
        this.clearSession()
        this.loading = false
      }
    },

    async fetchMe() {
      if (!this.token) return
      try {
        const response = await api.get('/me')
        this.user = response.data.user
        localStorage.setItem('user', JSON.stringify(this.user))
      } catch (error) {
        console.error('Fetch me error:', error)
        this.clearSession()
      }
    },

    setSession(token: string, user: User) {
      this.token = token
      this.user = user
      localStorage.setItem('token', token)
      localStorage.setItem('user', JSON.stringify(user))

      // Update Echo header
      if (echo.connector && echo.connector.options) {
        echo.connector.options.auth = echo.connector.options.auth || { headers: {} }
        echo.connector.options.auth.headers = echo.connector.options.auth.headers || {}
        echo.connector.options.auth.headers.Authorization = `Bearer ${token}`
      }
    },

    clearSession() {
      this.token = null
      this.user = null
      localStorage.removeItem('token')
      localStorage.removeItem('user')

      // Clear Echo header
      if (echo.connector && echo.connector.options && echo.connector.options.auth) {
        echo.connector.options.auth.headers.Authorization = null
      }
    }
  }
})
