import { defineStore } from 'pinia'
import api from '../services/api'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    token: localStorage.getItem('token') || null
  }),

  getters: {
    isLoggedIn: (state) => !!state.token
  },

  actions: {
    async login(email, password) {
      const response = await api.post('/login', { email: email, 
    mot_de_passe: password })
      this.token = response.data.token
      this.user = response.data.user
      localStorage.setItem('token', response.data.token)
    },

    async logout() {
      await api.post('/logout')
      this.token = null
      this.user = null
      localStorage.removeItem('token')
    },

    async fetchUser() {
      const response = await api.get('/me')
      this.user = response.data
    }
  }
})