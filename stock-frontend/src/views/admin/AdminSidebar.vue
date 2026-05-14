<template>
  <aside class="sidebar">
    <!-- Brand -->
    <div class="sidebar-brand">
      <div class="brand-icon">
        <PackageIcon />
      </div>
      <div>
        <h1 class="brand-title">StockPro</h1>
        <p class="brand-role">Administrateur</p>
      </div>
    </div>

    <!-- Nav -->
    <nav class="sidebar-nav">
      <button
        v-for="item in navItems"
        :key="item.id"
        class="nav-item"
        :class="{ active: activeView === item.id }"
        @click="$emit('view-change', item.id)"
      >
        <component :is="item.icon" class="nav-icon" />
        {{ item.label }}
        <!-- Badge pour les demandes de reset -->
        <span v-if="item.id === 'users' && resetCount > 0" class="nav-badge">
          {{ resetCount }}
        </span>
      </button>
    </nav>

    <!-- Footer -->
    <div class="sidebar-footer">
      <div class="user-left">
        <!-- Avatar de l'utilisateur connecté -->
            <div class="user-avatar" :style="!auth.user?.avatar_url ? currentUserAvatarStyle : {}">
                  <img
                    v-if="auth.user?.avatar_url"
                    :src="auth.user.avatar_url"
                    :alt="auth.user.nom"/>
                  <span v-else>
                    {{ currentUserInitials }}
                  </span>
            </div>
        <div class="user-info">
          <p class="user-name">{{ auth.user?.nom || 'Admin' }}</p>
          <p class="user-role">Administrateur</p>
        </div>
      </div>
      <button class="logout-btn" @click="$emit('logout')" title="Déconnexion">
        <LogOutIcon />
      </button>
    </div>
  </aside>
</template>

<script setup>
import { ref, computed, onMounted, defineComponent, h } from 'vue'
import { useAuthStore } from '../../stores/auth'
import api from '../../services/api'

defineProps({ activeView: String })
defineEmits(['view-change', 'logout'])

const auth = useAuthStore()

// Nombre de demandes de reset en attente
const resetCount = ref(0)

async function loadResetCount() {
  try {
    const res = await api.get('/password-reset-requests/count')
    resetCount.value = res.data.count
  } catch {
    // silently fail
  }
}

onMounted(loadResetCount)

// Rafraîchir toutes les 30 secondes
setInterval(loadResetCount, 30000)

// Avatar de l'utilisateur connecté
const currentUserInitials = computed(() => {
  const nom = auth.user?.nom || 'A'
  return nom.split(' ').map(w => w[0]).join('').toUpperCase().slice(0, 2)
})

const currentUserAvatarStyle = computed(() => {
  if (auth.user?.avatar_url) return {}
  const colors = ['#6366f1','#8b5cf6','#10b981','#3b82f6']
  const nom = auth.user?.nom || ''
  let hash = 0
  for (const c of nom) hash = (hash * 31 + c.charCodeAt(0)) & 0xffffffff
  return { background: colors[Math.abs(hash) % colors.length] }
})

// ── Icons ────────────────────────────────────────────────────
const PackageIcon  = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:20, height:20, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [h('path',{d:'M16.5 9.4 7.55 4.24'}),h('path',{d:'M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z'}),h('polyline',{points:'3.29 7 12 12 20.71 7'}),h('line',{x1:12,y1:22,x2:12,y2:12})]) })
const TagsIcon     = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:20, height:20, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [h('path',{d:'M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z'}),h('line',{x1:7,y1:7,x2:'7.01',y2:7})]) })
const FileTextIcon = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:20, height:20, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [h('path',{d:'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z'}),h('polyline',{points:'14 2 14 8 20 8'}),h('line',{x1:16,y1:13,x2:8,y2:13}),h('line',{x1:16,y1:17,x2:8,y2:17})]) })
const SettingsIcon = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:20, height:20, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [h('circle',{cx:12,cy:12,r:3}),h('path',{d:'M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z'})]) })
const LogOutIcon   = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:20, height:20, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [h('path',{d:'M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4'}),h('polyline',{points:'16 17 21 12 16 7'}),h('line',{x1:21,y1:12,x2:9,y2:12})]) })
const ClockIcon    = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:20, height:20, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [h('circle',{cx:12,cy:12,r:10}),h('polyline',{points:'12 6 12 12 16 14'})]) })
const UsersIcon    = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:20, height:20, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [h('path',{d:'M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2'}),h('circle',{cx:9,cy:7,r:4}),h('path',{d:'M23 21v-2a4 4 0 0 0-3-3.87'}),h('path',{d:'M16 3.13a4 4 0 0 1 0 7.75'})]) })

const navItems = [
  { id: 'products',      label: 'Produits',          icon: PackageIcon  },
  { id: 'categories',   label: 'Catégories',          icon: TagsIcon     },
  { id: 'users',        label: 'Utilisateurs',        icon: UsersIcon    },
  { id: 'reports',      label: 'Rapports de stock',   icon: FileTextIcon },
  { id: 'alerts-config',label: "Seuils d'alerte",     icon: SettingsIcon },
  { id: 'audit-logs',   label: "Journal d'audit",     icon: ClockIcon    },
]
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap');

.sidebar {
  width: 240px;
  min-height: 100vh;
  background: #0d1017;
  border-right: 1px solid rgba(255,255,255,0.06);
  display: flex;
  flex-direction: column;
  flex-shrink: 0;
  font-family: 'DM Sans', sans-serif;
}

/* ── Brand ── */
.sidebar-brand {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 1.5rem 1.25rem;
  border-bottom: 1px solid rgba(255,255,255,0.06);
}
.brand-icon {
  width: 38px; height: 38px;
  border-radius: 10px;
  background: linear-gradient(135deg, #6366f1, #818cf8);
  display: flex; align-items: center; justify-content: center;
  color: #fff;
  flex-shrink: 0;
}
.brand-title {
  font-family: 'Syne', sans-serif;
  font-size: 1rem;
  font-weight: 800;
  color: #f1f5f9;
  margin: 0;
  letter-spacing: -0.02em;
}
.brand-role {
  font-size: 0.7rem;
  color: #6366f1;
  margin: 0;
  font-weight: 500;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

/* ── Nav ── */
.sidebar-nav {
  flex: 1;
  padding: 1rem 0.75rem;
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}
.nav-item {
  display: flex;
  align-items: center;
  gap: 0.7rem;
  width: 100%;
  padding: 0.65rem 0.9rem;
  border-radius: 10px;
  border: none;
  background: none;
  color: #4b5563;
  font-size: 0.85rem;
  font-weight: 400;
  font-family: 'DM Sans', sans-serif;
  cursor: pointer;
  transition: background 0.2s, color 0.2s;
  text-align: left;
  position: relative;
}
.nav-item:hover  { background: rgba(255,255,255,0.05); color: #9ca3af; }
.nav-item.active { background: rgba(99,102,241,0.15); color: #818cf8; font-weight: 500; }
.nav-icon { width: 17px; height: 17px; flex-shrink: 0; }

/* Badge rouge pour les demandes en attente */
.nav-badge {
  margin-left: auto;
  min-width: 20px; height: 20px;
  border-radius: 10px;
  background: #ef4444;
  color: #fff;
  font-size: 0.65rem;
  font-weight: 700;
  display: flex; align-items: center; justify-content: center;
  padding: 0 5px;
  animation: pulse 2s infinite;
}
@keyframes pulse {
  0%, 100% { opacity: 1; }
  50%       { opacity: 0.6; }
}

/* ── Footer ── */
.sidebar-footer {
  padding: 1rem 0.75rem;
  border-top: 1px solid rgba(255,255,255,0.06);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  margin-top: auto;
}
.user-left {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  min-width: 0;
}
.user-avatar {
  width: 38px;
  height: 38px;

  border-radius: 50%;

  display: flex;
  align-items: center;
  justify-content: center;

  font-weight: 700;
  font-size: 0.85rem;
  color: #fff;

  flex-shrink: 0;

  overflow: hidden;

  box-shadow: 0 0 12px rgba(99,102,241,0.2);

  background: linear-gradient(135deg, #6366f1, #8b5cf6);
}

.user-avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.user-info { display: flex; flex-direction: column; min-width: 0; }
.user-name {
  font-size: 0.82rem; font-weight: 500; color: #e5e7eb; margin: 0;
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.user-role { font-size: 0.72rem; color: #6b7280; margin: 0; }
.logout-btn {
  background: rgba(255,255,255,0.04);
  border: 1px solid rgba(255,255,255,0.06);
  color: #9ca3af;
  width: 36px; height: 36px;
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  cursor: pointer;
  transition: all 0.2s ease;
}
.logout-btn:hover {
  background: rgba(239,68,68,0.15);
  border-color: rgba(239,68,68,0.3);
  color: #ef4444;
  transform: translateY(-1px);
}
</style>