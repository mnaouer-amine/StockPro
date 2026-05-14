<template>
  <div class="g-layout">


    <aside class="sidebar" :class="{ 'sidebar--open': sidebarOpen }">

      <!-- Logo -->
      <div class="sidebar-header">
        <div class="s-logo">
          <BoxIcon />
        </div>
        <span class="s-brand">StockPro</span>
        <button class="sidebar-close" @click="sidebarOpen = false">
          <XIcon />
        </button>
      </div>

      <!-- Navigation -->
      <nav class="s-nav">
        <button
          v-for="item in navItems"
          :key="item.id"
          class="s-nav-item"
          :class="{ active: activeTab === item.id }"
          @click="navigate(item.id)"
        >
          <component :is="item.icon" class="s-nav-icon" />
          <span>{{ item.label }}</span>
          <!-- Badge alerte -->
          <span
            v-if="item.id === 'alerts' && inventoryStore.lowStockProducts.length"
            class="s-badge"
          >
            {{ inventoryStore.lowStockProducts.length }}
          </span>
        </button>
      </nav>



      <!-- Utilisateur connecté -->

<div class="s-user">
  <div class="s-user-left">
    <div class="s-avatar">
  <img
    v-if="authStore.user?.avatar_url"
    :src="authStore.user.avatar_url"
    :alt="authStore.user.nom"
  />
  <span v-else>
    {{ userInitial }}
  </span>
</div>
    <div class="s-user-info">
      <p class="s-user-name">{{ authStore.user?.nom ?? 'Gestionnaire' }}</p>
      <p class="s-user-role">Gestionnaire de stock</p>
    </div>
  </div>

  <button class="s-logout" @click="handleLogout" title="Déconnexion">
    <LogOutIcon />
  </button>
</div>
    </aside>

    <!-- Overlay mobile (ferme la sidebar au clic) -->
    <div
      v-if="sidebarOpen"
      class="sidebar-overlay"
      @click="sidebarOpen = false"
    ></div>


    <main class="g-main">

      <!-- Topbar -->
      <header class="g-topbar">
        <button class="menu-btn" @click="sidebarOpen = true">
          <MenuIcon />
        </button>
        <h1 class="g-page-title">{{ currentPageTitle }}</h1>
        <div class="g-topbar-right">
          <!-- Indicateur alerte dans la topbar -->
          <button
            v-if="inventoryStore.lowStockProducts.length"
            class="topbar-alert-btn"
            @click="navigate('alerts')"
            :title="`${inventoryStore.lowStockProducts.length} produit(s) en alerte`"
          >
            <BellIcon />
            <span class="topbar-badge">{{ inventoryStore.lowStockProducts.length }}</span>
          </button>
          <span class="g-time">{{ currentTime }}</span>
        </div>
      </header>

      <div v-if="inventoryStore.loading" class="g-loading">
        <div class="spinner"></div>
        <p>Chargement des données…</p>
      </div>

      <div v-else-if="inventoryStore.error" class="g-error">
        <AlertIcon />
        <span>{{ inventoryStore.error }}</span>
        <button @click="inventoryStore.fetchAll()">Réessayer</button>
      </div>

      <template v-else>

        <GDashboardTab
          v-if="activeTab === 'dashboard'"
          @go-alerts="navigate('alerts')"
          @go-stock="navigate('stock')"
          @open-modal="openModal"
        />

        <GStockTab
          v-if="activeTab === 'stock'"
          @open-modal="openModal"
        />

        <GAlertsTab
          v-if="activeTab === 'alerts'"
          @open-modal="openModal"
        />

      </template>
    </main>


    <GQuantityModal
      :product="modalProduct"
      :open="modalOpen"
      @close="closeModal"
      @saved="onSaved"
    />

  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, defineComponent, h } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore }      from '../../stores/auth'
import { useInventoryStore } from '../../stores/inventoryStore'

import GDashboardTab  from './components/GDashboardTab.vue'
import GStockTab      from './components/GStockTab.vue'
import GAlertsTab     from './components/GAlertsTab.vue'
import GQuantityModal from './components/GQuantityModal.vue'

const BoxIcon = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:20, height:20, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round','stroke-linejoin':'round'}, [h('path',{d:'M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z'}), h('polyline',{points:'3.29 7 12 12 20.71 7'}), h('line',{x1:12,y1:22,x2:12,y2:12})]) })
const XIcon = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:18, height:18, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round','stroke-linejoin':'round'}, [h('line',{x1:18,y1:6,x2:6,y2:18}), h('line',{x1:6,y1:6,x2:18,y2:18})]) })
const MenuIcon = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:22, height:22, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round','stroke-linejoin':'round'}, [h('line',{x1:3,y1:12,x2:21,y2:12}),h('line',{x1:3,y1:6,x2:21,y2:6}),h('line',{x1:3,y1:18,x2:21,y2:18})]) })
const LogOutIcon = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:18, height:18, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round','stroke-linejoin':'round'}, [h('path',{d:'M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4'}),h('polyline',{points:'16 17 21 12 16 7'}),h('line',{x1:21,y1:12,x2:9,y2:12})]) })
const BellIcon = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:18, height:18, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round','stroke-linejoin':'round'}, [h('path',{d:'M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9'}),h('path',{d:'M13.73 21a2 2 0 0 1-3.46 0'})]) })
const AlertIcon = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:20, height:20, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round','stroke-linejoin':'round'}, [h('path',{d:'M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z'}),h('line',{x1:12,y1:9,x2:12,y2:13}),h('line',{x1:12,y1:17,x2:'12.01',y2:17})]) })

const GridIcon = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:18, height:18, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round','stroke-linejoin':'round'}, [h('rect',{x:3,y:3,width:7,height:7}),h('rect',{x:14,y:3,width:7,height:7}),h('rect',{x:14,y:14,width:7,height:7}),h('rect',{x:3,y:14,width:7,height:7})]) })
const PackageIcon = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:18, height:18, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round','stroke-linejoin':'round'}, [h('path',{d:'M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z'}),h('polyline',{points:'3.29 7 12 12 20.71 7'}),h('line',{x1:12,y1:22,x2:12,y2:12})]) })
const BellNavIcon = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:18, height:18, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round','stroke-linejoin':'round'}, [h('path',{d:'M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9'}),h('path',{d:'M13.73 21a2 2 0 0 1-3.46 0'})]) })

const router         = useRouter()
const authStore      = useAuthStore()
const inventoryStore = useInventoryStore()

const activeTab   = ref('dashboard')
const sidebarOpen = ref(false)
const currentTime = ref('')
const modalOpen    = ref(false)
const modalProduct = ref(null)

const navItems = [
  { id: 'dashboard', label: 'Tableau de bord',   icon: GridIcon    },
  { id: 'stock',     label: 'Gestion du stock',  icon: PackageIcon },
  { id: 'alerts',   label: 'Alertes de stock',   icon: BellNavIcon },
]

const currentPageTitle = computed(
  () => navItems.find(n => n.id === activeTab.value)?.label ?? ''
)

function navigate(tab) {
  activeTab.value  = tab
  sidebarOpen.value = false
}

const userInitial = computed(
  () => (authStore.user?.nom ?? 'G')[0].toUpperCase()
)

async function handleLogout() {
  await authStore.logout()
  router.push('/')
}

let timer
function tick() {
  currentTime.value = new Date().toLocaleTimeString('fr-FR', {
    hour: '2-digit', minute: '2-digit',
  })
}

onMounted(() => {
  inventoryStore.fetchAll()
  authStore.fetchUser()
  tick()
  timer = setInterval(tick, 60_000)
})
onUnmounted(() => clearInterval(timer))

function openModal(product) {
  modalProduct.value = product
  modalOpen.value    = true
}

function closeModal() {
  modalOpen.value    = false
  modalProduct.value = null
}

function onSaved() {
  closeModal()
}
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap');

.g-layout {
  display: flex;
  min-height: 100vh;
  background: #0a0d14;
  font-family: 'DM Sans', sans-serif;
  color: #f1f5f9;
}

/* ══════════════════════════════════════════════════════
   SIDEBAR
══════════════════════════════════════════════════════ */
.sidebar {
  width: 240px;
  height: 100vh;

  display: flex;
  flex-direction: column;

  background: rgba(255,255,255,0.03);
  border-right: 1px solid rgba(255,255,255,0.07);

  position: fixed;
  left: 0;
  top: 0;

  z-index: 200;

  padding: 1.5rem 1rem 1rem 1rem;

  overflow: hidden;
}

.sidebar-header {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  margin-bottom: 1.75rem;
}

.s-logo {
  width: 36px; height: 36px;
  border-radius: 10px;
  background: linear-gradient(135deg, #10b981, #34d399);
  display: flex; align-items: center; justify-content: center;
  color: #fff;
  box-shadow: 0 0 20px rgba(16,185,129,0.35);
  flex-shrink: 0;
}

.s-brand {
  font-family: 'Syne', sans-serif;
  font-weight: 800;
  font-size: 1.1rem;
  color: #f1f5f9;
  flex: 1;
}

.sidebar-close {
  display: none;
  background: none; border: none;
  color: #6b7280; cursor: pointer; padding: 0;
}

/* Nav items */
.s-nav { display: flex; flex-direction: column; gap: 0.25rem; flex: 1;overflow-y: auto; }

.s-nav-item {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  background: none; border: none;
  border-radius: 10px;
  padding: 0.65rem 0.85rem;
  color: #6b7280;
  font-size: 0.88rem;
  font-family: 'DM Sans', sans-serif;
  cursor: pointer;
  transition: background 0.2s, color 0.2s;
  text-align: left; width: 100%;
  position: relative;
}
.s-nav-item:hover  { background: rgba(255,255,255,0.05); color: #d1d5db; }
.s-nav-item.active { background: rgba(16,185,129,0.12);  color: #34d399; }

.s-nav-icon { width: 18px; height: 18px; flex-shrink: 0; }

.s-badge {
  margin-left: auto;
  background: #ef4444; color: #fff;
  border-radius: 999px; font-size: 0.7rem; font-weight: 700;
  padding: 1px 7px; min-width: 20px; text-align: center;
}

/* Utilisateur bas de sidebar */
/* ── User section ───────────────────────────── */
.s-user {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;

  border-top: 1px solid rgba(255,255,255,0.07);
  padding-top: 1rem;
  margin-top: auto;

  padding-bottom: 3rem; 
}

/* Bloc gauche (avatar + info) */
.s-user-left {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  min-width: 0; /* important pour ellipsis */
}

/* Avatar */
.s-avatar {
  width: 36px;
  height: 36px;
  border-radius: 50%;

  display: flex;
  align-items: center;
  justify-content: center;

  font-weight: 700;
  font-size: 0.9rem;
  color: #fff;

  flex-shrink: 0;

  overflow: hidden;

  background: linear-gradient(135deg, #10b981, #6366f1);

  box-shadow: 0 0 10px rgba(16,185,129,0.3);
}

.s-avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

/* Infos utilisateur */
.s-user-info {
  display: flex;
  flex-direction: column;
  justify-content: center;
  min-width: 0;
}

/* Nom */
.s-user-name {
  font-size: 0.85rem;
  font-weight: 500;
  color: #e5e7eb;
  margin: 0;

  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* Rôle */
.s-user-role {
  font-size: 0.72rem;
  color: #9ca3af;
  margin: 0;
}

/* Bouton logout */
.s-logout {
  background: transparent;
  border: none;
  color: #6b7280;

  cursor: pointer;
  padding: 0.4rem;
  border-radius: 8px;

  display: flex;
  align-items: center;
  justify-content: center;

  transition: all 0.2s ease;
}

/* Hover propre */
.s-logout:hover {
  color: #ef4444;
  background: rgba(239,68,68,0.12);
  transform: scale(1.05);
}

/* Click effect */
.s-logout:active {
  transform: scale(0.95);
}

/* ── Overlay mobile ───────────────────────── */
.sidebar-overlay {
  position: fixed;
  inset: 0;
  z-index: 190;
  background: rgba(0,0,0,0.55);
  backdrop-filter: blur(2px);
}

/* ══════════════════════════════════════════════════════
   MAIN
══════════════════════════════════════════════════════ */
.g-main {
  flex: 1;
  margin-left: 240px;
  display: flex;
  flex-direction: column;
  min-height: 100vh;
}

/* Topbar */
.g-topbar {
  display: flex; align-items: center; gap: 1rem;
  padding: 1rem 2rem;
  border-bottom: 1px solid rgba(255,255,255,0.06);
  background: rgba(10,13,20,0.95);
  position: sticky; top: 0; z-index: 100;
  backdrop-filter: blur(8px);
}

.menu-btn {
  display: none; background: none; border: none;
  color: #6b7280; cursor: pointer; padding: 0.25rem;
}

.g-page-title {
  font-family: 'Syne', sans-serif;
  font-size: 1.1rem; font-weight: 700; color: #f1f5f9;
  margin: 0; flex: 1;
}

.g-topbar-right {
  display: flex; align-items: center; gap: 0.75rem;
}

/* Bouton alerte topbar */
.topbar-alert-btn {
  position: relative;
  background: rgba(239,68,68,0.1);
  border: 1px solid rgba(239,68,68,0.25);
  border-radius: 8px; color: #f87171;
  padding: 0.4rem 0.5rem; cursor: pointer;
  display: flex; align-items: center;
  transition: background 0.2s;
  animation: pulse-border 2s ease-in-out infinite;
}
.topbar-alert-btn:hover { background: rgba(239,68,68,0.2); }

@keyframes pulse-border {
  0%, 100% { box-shadow: 0 0 0 0 rgba(239,68,68,0); }
  50%       { box-shadow: 0 0 0 4px rgba(239,68,68,0.15); }
}

.topbar-badge {
  position: absolute; top: -5px; right: -5px;
  background: #ef4444; color: #fff;
  border-radius: 999px; font-size: 0.65rem; font-weight: 700;
  padding: 1px 5px; min-width: 17px; text-align: center;
  border: 1px solid #0a0d14;
}

.g-time {
  font-size: 0.82rem; color: #4b5563;
  font-variant-numeric: tabular-nums;
}

/* ── Chargement ──────────────────────────────────────── */
.g-loading {
  display: flex; flex-direction: column;
  align-items: center; justify-content: center;
  flex: 1; gap: 1rem; color: #6b7280; padding: 4rem;
}

.spinner {
  width: 36px; height: 36px;
  border: 3px solid rgba(255,255,255,0.08);
  border-top-color: #10b981;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

/* ── Erreur ──────────────────────────────────────────── */
.g-error {
  display: flex; align-items: center; gap: 0.75rem;
  padding: 2rem; color: #fca5a5; font-size: 0.9rem;
}
.g-error button {
  background: rgba(239,68,68,0.1);
  border: 1px solid rgba(239,68,68,0.25);
  color: #fca5a5; border-radius: 8px;
  padding: 0.4rem 0.9rem; cursor: pointer; font-size: 0.8rem;
}

/* ══════════════════════════════════════════════════════
   RESPONSIVE
══════════════════════════════════════════════════════ */
@media (max-width: 768px) {
  .sidebar { transform: translateX(-100%); box-shadow: 4px 0 24px rgba(0,0,0,0.5); }
  .sidebar--open { transform: translateX(0); }
  .sidebar-close { display: flex; }
  .g-main { margin-left: 0; }
  .menu-btn { display: flex; }
  .g-topbar { padding: 1rem; }
}
</style>
