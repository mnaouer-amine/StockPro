import { defineStore } from 'pinia'
import api from '../services/api'

export const useInventoryStore = defineStore('inventory', {
  state: () => ({
    products:   [],
    categories: [],
    loading:    false,
    error:      null,
  }),

  getters: {
    totalStockValue: (state) =>
      state.products.reduce((sum, p) => sum + p.quantity * p.price, 0),

    getCategoryName: (state) => (id) => {
      const numId = Number(id)
      return state.categories.find(c => c.id === numId)?.name ?? '—'
    },

    lowStockProducts: (state) =>
      state.products.filter(p => p.quantity <= p.min_stock),
  },

  actions: {
    async fetchAll() {
      this.loading = true
      this.error   = null
      try {
        const [catRes, prodRes] = await Promise.all([
          api.get('/categories'),
          api.get('/products'),
        ])
        this.categories = catRes.data
        this.products   = prodRes.data
      } catch (e) {
        this.error = 'Erreur lors du chargement des données.'
        console.error(e)
      } finally {
        this.loading = false
      }
    },

    async addCategory(data) {
      const res = await api.post('/categories', data)
      this.categories.push(res.data)
    },
    async updateCategory(id, data) {
      const res = await api.put(`/categories/${id}`, data)
      const idx = this.categories.findIndex(c => c.id === id)
      if (idx !== -1) this.categories[idx] = res.data
    },
    async deleteCategory(id) {
      await api.delete(`/categories/${id}`)
      this.categories = this.categories.filter(c => c.id !== id)
    },

    async addProduct(data) {
      const res = await api.post('/products', this._toPayload(data))
      this.products.push(res.data)
    },
    async updateProduct(id, data) {
      const res = await api.put(`/products/${id}`, this._toPayload(data))
      const idx = this.products.findIndex(p => p.id === id)
      if (idx !== -1) this.products[idx] = res.data
    },
    async deleteProduct(id) {
      await api.delete(`/products/${id}`)
      this.products = this.products.filter(p => p.id !== id)
    },

    _toPayload(data) {
      return {
        name:        data.name,
        description: data.description ?? null,
        category_id: data.categoryId ?? data.category_id,
        quantity:    Number(data.quantity),
        min_stock:   Number(data.minStock ?? data.min_stock),
        price:       Number(data.price),
      }
    },
  },
})