<template>
  <div class="dashboard">
    <AdminSidebar
      :active-view="activeView"
      @view-change="activeView = $event"
      @logout="handleLogout"
    />
    <main class="main-content">
      <div v-if="store.loading" class="state-center">
        <div class="spinner"></div>
        <p class="state-text">Chargement…</p>
      </div>
      <div v-else-if="store.error" class="state-center">
        <p class="state-error">{{ store.error }}</p>
        <button class="btn btn-primary" @click="store.fetchAll()">Réessayer</button>
      </div>
      <template v-else>
        <ProductsView
          v-if="activeView === 'products'"
          :products="normalizedProducts"
          :categories="store.categories"
          :get-category-name="store.getCategoryName"
          :on-add="store.addProduct"
          :on-update="store.updateProduct"
          :on-delete="store.deleteProduct"
        />
        <CategoriesView
          v-else-if="activeView === 'categories'"
          :categories="store.categories"
          :products="store.products"
          :on-add="store.addCategory"
          :on-update="store.updateCategory"
          :on-delete="store.deleteCategory"
        />
        <!-- ✦ Gestion des utilisateurs ✦ -->
        <UsersView
          v-else-if="activeView === 'users'"
        />
        <ReportsView
          v-else-if="activeView === 'reports'"
          :products="normalizedProducts"
          :categories="store.categories"
          :get-category-name="store.getCategoryName"
          :total-stock-value="store.totalStockValue"
        />
        <AlertsConfigView
          v-else-if="activeView === 'alerts-config'"
          :products="normalizedProducts"
          :get-category-name="store.getCategoryName"
          :on-update="store.updateProduct"
        />
        <AuditLogView
          v-else-if="activeView === 'audit-logs'"
        />
      </template>
    </main>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore }      from '../../stores/auth'
import { useInventoryStore } from '../../stores/inventoryStore'
import AdminSidebar     from './AdminSidebar.vue'
import ReportsView      from './ReportsView.vue'
import AlertsConfigView from './AlertsConfigView.vue'
import ProductsView     from '../ProductsView.vue'
import CategoriesView   from '../CategoriesView.vue'
import AuditLogView     from './AuditLogView.vue'
import UsersView        from './UsersView.vue'   // ← nouveau

const router    = useRouter()
const authStore = useAuthStore()
const store     = useInventoryStore()

const activeView = ref('products')

// Laravel snake_case → Vue camelCase
const normalizedProducts = computed(() =>
  store.products.map(p => ({
    ...p,
    categoryId: p.category_id ?? p.categoryId,
    minStock:   p.min_stock   ?? p.minStock,
  }))
)

onMounted(() => store.fetchAll())

async function handleLogout() {
  await authStore.logout()
  router.push('/')
}
</script>

<style scoped>
.dashboard      { display: flex; min-height: 100vh; background: #0a0d14; }
.main-content   { flex: 1; padding: 2rem 2.5rem; overflow-y: auto; min-width: 0; }
.state-center   { display: flex; flex-direction: column; align-items: center; justify-content: center; height: 60vh; gap: 1rem; }
.spinner        { width: 36px; height: 36px; border: 3px solid rgba(255,255,255,.08); border-top-color: #6366f1; border-radius: 50%; animation: spin .7s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
.state-text     { color: #4b5563; font-size: .9rem; }
.state-error    { color: #f87171; font-size: .9rem; }
.btn            { display: inline-flex; align-items: center; border: none; border-radius: 10px; padding: .65rem 1.25rem; font-size: .85rem; font-weight: 500; cursor: pointer; }
.btn-primary    { background: linear-gradient(135deg,#6366f1,#818cf8); color: #fff; }
@media (max-width: 768px) { .dashboard { flex-direction: column; } .main-content { padding: 1.25rem; } }
</style>