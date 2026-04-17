import { defineStore } from 'pinia'
import api from '../services/api'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user:         null,
    token:        localStorage.getItem('token')        || null,
    selectedRole: localStorage.getItem('selectedRole') || null,
  }),

  getters: {
    isLoggedIn:     (state) => !!state.token,
    isAdmin:        (state) => state.user?.role === 'admin',
    isGestionnaire: (state) => state.user?.role === 'gestionnaire',
  },

  actions: {
    setSelectedRole(role) {
      this.selectedRole = role
      localStorage.setItem('selectedRole', role)
    },

    async login(email, mot_de_passe) {
      const res = await api.post('/login', { email, mot_de_passe })
      this.token = res.data.token
      this.user  = res.data.user
      localStorage.setItem('token', this.token)
    },

    async register(nom, email, mot_de_passe) {
      const res = await api.post('/register', { nom, email, mot_de_passe })
      this.token = res.data.token
      this.user  = res.data.user
      localStorage.setItem('token', this.token)
    },

    async fetchUser() {
      try {
        const res = await api.get('/me')
        this.user = res.data
      } catch {
        this.logout()
      }
    },

    async logout() {
      try {
        await api.post('/logout')
      } catch {
        // token déjà expiré, on continue
      } finally {
        localStorage.removeItem('token')
        localStorage.removeItem('selectedRole')
        this.token        = null
        this.user         = null
        this.selectedRole = null
      }
    },
  },
})