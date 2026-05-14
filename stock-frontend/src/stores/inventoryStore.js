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
        this.products = prodRes.data.map(p => ({
  ...p,
  categoryId: p.category_id,
  minStock: p.min_stock,
}))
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
      const payload = this._toFormData(data)
      const res = await api.post('/products', payload, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })
      this.products.push(res.data)
    },

async updateProduct(id, data) {
  const payload = this._toFormData(data)
  payload.append('_method', 'PUT')

  const res = await api.post(`/products/${id}`, payload, {
    headers: { 'Content-Type': 'multipart/form-data' },
  })

  const updated = res.data

  const idx = this.products.findIndex(p => p.id === id)
  if (idx !== -1) {
    this.products[idx] = {
      ...updated,
      categoryId: updated.category_id,
      minStock: updated.min_stock,
    }
  }
},

     async updateQuantityOnly(id, quantity) {
      const res = await api.patch(`/gestionnaire/products/${id}/quantity`, { quantity })
 
      const updated = res.data.product
      const idx = this.products.findIndex(p => p.id === id)
      if (idx !== -1) {
        this.products[idx] = {
          ...this.products[idx],
          quantity:  updated.quantity,

          min_stock: updated.min_stock ?? this.products[idx].min_stock,
          minStock:  updated.min_stock ?? this.products[idx].minStock,
        }
      }
 
      return res.data  // { message, product, ancienne_quantite, nouvelle_quantite, alerte }
    },

    async updateMinStock(id, minStock) {
      const product = this.products.find(p => p.id === id)
      if (!product) throw new Error('Produit introuvable')

      const fd = new FormData()
      fd.append('_method',     'PUT')
      fd.append('name',        product.name ?? '')
      fd.append('description', product.description ?? '')
      fd.append('category_id', product.category_id ?? product.categoryId ?? '')
      fd.append('quantity',    Number(product.quantity))
      fd.append('price',       Number(product.price))
      fd.append('min_stock',   Number(minStock))

      const res = await api.post(`/products/${id}`, fd, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })

      const updated = res.data
      const idx = this.products.findIndex(p => p.id === id)
      if (idx !== -1) {
        this.products[idx] = {
          ...updated,
          categoryId: updated.category_id,
          minStock:   updated.min_stock,
        }
      }
    },

    async deleteProduct(id) {
      await api.delete(`/products/${id}`)
      this.products = this.products.filter(p => p.id !== id)
    },

    _toFormData(data) {

      if (data instanceof FormData) {
        const fd = new FormData()
        for (const [key, value] of data.entries()) {
          if (key === '_method') continue 
          fd.append(key, value)
        }

        if (!fd.has('category_id') && fd.has('categoryId')) {
          fd.append('category_id', fd.get('categoryId'))
          fd.delete('categoryId')
        }
        if (!fd.has('min_stock') && fd.has('minStock')) {
          fd.append('min_stock', fd.get('minStock'))
          fd.delete('minStock')
        }
        return fd
      }


      const fd = new FormData()
      fd.append('name',        data.name ?? '')
      fd.append('description', data.description ?? '')
      fd.append('category_id', data.categoryId ?? data.category_id ?? '')
      fd.append('quantity',    Number(data.quantity))
      fd.append('min_stock',   Number(data.minStock ?? data.min_stock))
      fd.append('price',       Number(data.price))
      if (data.image instanceof File) {
        fd.append('image', data.image)
      }
      return fd
    },
  },
})