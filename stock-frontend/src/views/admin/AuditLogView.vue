<template>
  <div class="audit-wrapper">
    <!-- Header -->
    <div class="audit-header">
      <div class="header-left">
        <div class="header-icon">
          <ClockIcon />
        </div>
        <div>
          <h1 class="header-title">Journal d'audit</h1>
          <p class="header-sub">Historique complet de toutes les modifications</p>
        </div>
      </div>

      <button class="refresh-btn" @click="load" :disabled="loading">
        <RefreshIcon :class="{ spinning: loading }" />
        Actualiser
      </button>
    </div>

    <!-- Filters -->
    <div class="filters-bar">
      <div class="search-wrap">
        <SearchIcon class="search-icon" />
        <input
          v-model="search"
          type="text"
          placeholder="Rechercher par utilisateur ou produit…"
          class="filter-input search-input"
          @input="debouncedLoad"
        />
      </div>

      <select v-model="filterAction" class="filter-input filter-select" @change="load">
        <option value="">Toutes les actions</option>
        <option value="created">Ajout</option>
        <option value="updated">Modification</option>
        <option value="deleted">Suppression</option>
      </select>

      <select v-model="filterType" class="filter-input filter-select" @change="load">
        <option value="">Tous les éléments</option>
        <option value="product">Produits</option>
        <option value="category">Catégories</option>
      </select>
    </div>

    <!-- Stats row -->
    <div class="stats-row">
      <div class="stat-pill stat-created">
        <span class="stat-dot"></span>
        <span class="stat-num">{{ stats.created }}</span> ajout{{ stats.created !== 1 ? 's' : '' }}
      </div>
      <div class="stat-pill stat-updated">
        <span class="stat-dot"></span>
        <span class="stat-num">{{ stats.updated }}</span> modification{{ stats.updated !== 1 ? 's' : '' }}
      </div>
      <div class="stat-pill stat-deleted">
        <span class="stat-dot"></span>
        <span class="stat-num">{{ stats.deleted }}</span> suppression{{ stats.deleted !== 1 ? 's' : '' }}
      </div>
      <div class="stat-pill stat-total">
        <span class="stat-num">{{ totalItems }}</span> total
      </div>
    </div>

    <!-- Loading -->
    <div v-if="loading && !logs.length" class="loading-state">
      <div class="loader-ring"></div>
      <p>Chargement du journal…</p>
    </div>

    <!-- Empty state -->
    <div v-else-if="!loading && !logs.length" class="empty-state">
      <div class="empty-icon"><ClockIcon /></div>
      <p class="empty-title">Aucune entrée trouvée</p>
      <p class="empty-sub">Les modifications apparaîtront ici en temps réel.</p>
    </div>

    <!-- Log entries -->
    <div v-else class="log-list">
      <TransitionGroup name="log-item">
        <div
          v-for="log in logs"
          :key="log.id"
          class="log-entry"
          :class="`entry-${log.action}`"
        >
          <!-- Left: action badge + timeline dot -->
          <div class="entry-left">
            <div class="action-badge" :class="`badge-${log.action}`">
              <component :is="actionIcon(log.action)" class="badge-icon" />
            </div>
            <div class="timeline-line"></div>
          </div>

          <!-- Main content -->
          <div class="entry-body">
            <div class="entry-top">
              <!-- Who + what -->
              <div class="entry-headline">
                <span class="user-name">{{ log.user_name }}</span>
                <span class="user-role-tag" :class="`role-${log.user_role}`">
                  {{ log.user_role }}
                </span>
                <span class="action-verb">{{ actionVerb(log.action) }}</span>
                <span class="entity-type-tag" :class="`type-${log.entity_type}`">
                  {{ log.entity_type === 'product' ? 'produit' : 'catégorie' }}
                </span>
                <span class="entity-name">« {{ log.entity_name }} »</span>
              </div>

              <!-- When -->
              <div class="entry-meta">
                <CalendarIcon class="meta-icon" />
                <time :datetime="log.created_at" :title="formatFull(log.created_at)">
                  {{ formatRelative(log.created_at) }}
                </time>
              </div>
            </div>

            <!-- Changes detail -->
            <div v-if="log.changes && log.changes.length" class="changes-list">
              <div
                v-for="change in log.changes"
                :key="change.field"
                class="change-row"
              >
                <span class="change-field">{{ change.label }}</span>
                <span class="change-arrow">
                  <span class="old-val">{{ formatVal(change.old_value) }}</span>
                  <ArrowIcon class="arrow-icon" />
                  <span class="new-val">{{ formatVal(change.new_value) }}</span>
                </span>
              </div>
            </div>

            <!-- Created / Deleted summary -->
            <div v-else-if="log.action === 'created'" class="action-summary summary-created">
              Nouvel élément ajouté au système
            </div>
            <div v-else-if="log.action === 'deleted'" class="action-summary summary-deleted">
              Élément supprimé définitivement
            </div>
          </div>
        </div>
      </TransitionGroup>
    </div>

    <!-- Pagination -->
    <div v-if="totalPages > 1" class="pagination">
      <button
        class="page-btn"
        :disabled="currentPage <= 1"
        @click="changePage(currentPage - 1)"
      >
        <ChevronLeftIcon />
      </button>

      <div class="page-numbers">
        <button
          v-for="p in visiblePages"
          :key="p"
          class="page-num"
          :class="{ active: p === currentPage, ellipsis: p === '…' }"
          :disabled="p === '…'"
          @click="p !== '…' && changePage(p)"
        >
          {{ p }}
        </button>
      </div>

      <button
        class="page-btn"
        :disabled="currentPage >= totalPages"
        @click="changePage(currentPage + 1)"
      >
        <ChevronRightIcon />
      </button>

      <span class="page-info">Page {{ currentPage }} / {{ totalPages }}</span>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, defineComponent, h } from 'vue'
import api from '../../services/api'

// ── Inline SVG icons ────────────────────────────────────────────────────────
const mkIcon = (paths, vb = '0 0 24 24') => defineComponent({
  render: () => h('svg', {
    xmlns: 'http://www.w3.org/2000/svg', viewBox: vb,
    fill: 'none', stroke: 'currentColor',
    'stroke-width': 2, 'stroke-linecap': 'round', 'stroke-linejoin': 'round'
  }, paths.map(([tag, attrs]) => h(tag, attrs)))
})

const ClockIcon       = mkIcon([['circle', { cx: 12, cy: 12, r: 10 }], ['polyline', { points: '12 6 12 12 16 14' }]])
const RefreshIcon     = mkIcon([['polyline', { points: '23 4 23 10 17 10' }], ['polyline', { points: '1 20 1 14 7 14' }], ['path', { d: 'M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15' }]])
const SearchIcon      = mkIcon([['circle', { cx: 11, cy: 11, r: 8 }], ['line', { x1: 21, y1: 21, x2: 16.65, y2: 16.65 }]])
const PlusIcon        = mkIcon([['line', { x1: 12, y1: 5, x2: 12, y2: 19 }], ['line', { x1: 5, y1: 12, x2: 19, y2: 12 }]])
const EditIcon        = mkIcon([['path', { d: 'M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7' }], ['path', { d: 'M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z' }]])
const TrashIcon       = mkIcon([['polyline', { points: '3 6 5 6 21 6' }], ['path', { d: 'M19 6l-1 14H6L5 6' }], ['path', { d: 'M10 11v6' }], ['path', { d: 'M14 11v6' }], ['path', { d: 'M9 6V4h6v2' }]])
const CalendarIcon    = mkIcon([['rect', { x: 3, y: 4, width: 18, height: 18, rx: 2, ry: 2 }], ['line', { x1: 16, y1: 2, x2: 16, y2: 6 }], ['line', { x1: 8, y1: 2, x2: 8, y2: 6 }], ['line', { x1: 3, y1: 10, x2: 21, y2: 10 }]])
const ArrowIcon       = mkIcon([['line', { x1: 5, y1: 12, x2: 19, y2: 12 }], ['polyline', { points: '12 5 19 12 12 19' }]])
const ChevronLeftIcon = mkIcon([['polyline', { points: '15 18 9 12 15 6' }]])
const ChevronRightIcon= mkIcon([['polyline', { points: '9 18 15 12 9 6' }]])

// ── State ───────────────────────────────────────────────────────────────────
const logs        = ref([])
const loading     = ref(false)
const search      = ref('')
const filterAction= ref('')
const filterType  = ref('')
const currentPage = ref(1)
const totalItems  = ref(0)
const totalPages  = ref(1)
const perPage     = 25

// ── Stats computed from paginator meta ──────────────────────────────────────
const stats = ref({ created: 0, updated: 0, deleted: 0 })

// ── Helpers ─────────────────────────────────────────────────────────────────
function actionIcon(action) {
  return action === 'created' ? PlusIcon : action === 'updated' ? EditIcon : TrashIcon
}

function actionVerb(action) {
  return action === 'created' ? 'a ajouté le'
       : action === 'updated' ? 'a modifié le'
       : 'a supprimé le'
}

function formatVal(v) {
  if (v === null || v === undefined || v === '') return '—'
  return String(v)
}

function formatRelative(iso) {
  const d = new Date(iso)
  const now = new Date()
  const diff = (now - d) / 1000           // secondes

  if (diff < 60)           return 'À l\'instant'
  if (diff < 3600)         return `Il y a ${Math.floor(diff / 60)} min`
  if (diff < 86400)        return `Il y a ${Math.floor(diff / 3600)} h`
  if (diff < 604800)       return `Il y a ${Math.floor(diff / 86400)} j`

  return d.toLocaleDateString('fr-FR', {
    day: '2-digit', month: '2-digit', year: 'numeric',
    hour: '2-digit', minute: '2-digit'
  })
}

function formatFull(iso) {
  return new Date(iso).toLocaleString('fr-FR', {
    day: '2-digit', month: '2-digit', year: 'numeric',
    hour: '2-digit', minute: '2-digit', second: '2-digit'
  })
}

const visiblePages = computed(() => {
  const pages = []
  const total = totalPages.value
  const cur   = currentPage.value

  if (total <= 7) {
    for (let i = 1; i <= total; i++) pages.push(i)
  } else {
    pages.push(1)
    if (cur > 3)     pages.push('…')
    for (let i = Math.max(2, cur - 1); i <= Math.min(total - 1, cur + 1); i++) pages.push(i)
    if (cur < total - 2) pages.push('…')
    pages.push(total)
  }

  return pages
})

// ── Data fetch ───────────────────────────────────────────────────────────────
async function load() {
  loading.value = true
  try {
    const params = {
      page: currentPage.value,
      per_page: perPage,
    }
    if (search.value)       params.search      = search.value
    if (filterAction.value) params.action      = filterAction.value
    if (filterType.value)   params.entity_type = filterType.value

    const res = await api.get('/audit-logs', { params })
    const data = res.data

    logs.value       = data.data
    totalItems.value = data.total
    totalPages.value = data.last_page

    // Recompute stats from current page (lightweight)
    stats.value = { created: 0, updated: 0, deleted: 0 }
    logs.value.forEach(l => {
      if (l.action in stats.value) stats.value[l.action]++
    })
  } catch (err) {
    console.error('Erreur journal d\'audit', err)
  } finally {
    loading.value = false
  }
}

function changePage(p) {
  if (p < 1 || p > totalPages.value) return
  currentPage.value = p
  load()
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

// Debounce search
let _timer
function debouncedLoad() {
  clearTimeout(_timer)
  _timer = setTimeout(() => {
    currentPage.value = 1
    load()
  }, 350)
}

onMounted(load)
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:wght@300;400;500&display=swap');

/* ── Root ───────────────────────────────────────────── */
.audit-wrapper {
  padding: 1.5rem 2rem;
  max-width: 1000px;
  margin: 0 auto;
  font-family: 'DM Sans', sans-serif;
  color: #e2e8f0;
}

/* ── Header ─────────────────────────────────────────── */
.audit-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 1.5rem;
  flex-wrap: wrap;
  gap: 1rem;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.header-icon {
  width: 44px; height: 44px;
  border-radius: 12px;
  background: linear-gradient(135deg, #6366f1, #818cf8);
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  flex-shrink: 0;
  box-shadow: 0 4px 16px rgba(99, 102, 241, 0.3);
}

.header-icon svg { width: 20px; height: 20px; }

.header-title {
  font-family: 'Syne', sans-serif;
  font-size: 1.4rem;
  font-weight: 700;
  color: #f1f5f9;
  margin: 0 0 0.15rem;
}

.header-sub {
  font-size: 0.78rem;
  color: #4b5563;
  margin: 0;
}

.refresh-btn {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  background: rgba(255,255,255,0.05);
  border: 1px solid rgba(255,255,255,0.1);
  color: #9ca3af;
  border-radius: 8px;
  padding: 0.5rem 1rem;
  font-size: 0.82rem;
  cursor: pointer;
  font-family: 'DM Sans', sans-serif;
  transition: background 0.2s, color 0.2s;
}

.refresh-btn:hover:not(:disabled) {
  background: rgba(255,255,255,0.1);
  color: #e2e8f0;
}

.refresh-btn svg { width: 14px; height: 14px; }

@keyframes spin {
  from { transform: rotate(0deg); }
  to   { transform: rotate(360deg); }
}
.spinning { animation: spin 0.7s linear infinite; }

/* ── Filters ─────────────────────────────────────────── */
.filters-bar {
  display: flex;
  gap: 0.75rem;
  margin-bottom: 1rem;
  flex-wrap: wrap;
}

.search-wrap {
  position: relative;
  flex: 1;
  min-width: 200px;
}

.search-icon {
  position: absolute;
  left: 0.75rem;
  top: 50%;
  transform: translateY(-50%);
  width: 14px; height: 14px;
  color: #4b5563;
  pointer-events: none;
}

.filter-input {
  background: rgba(255,255,255,0.05);
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 8px;
  color: #e2e8f0;
  font-size: 0.82rem;
  font-family: 'DM Sans', sans-serif;
  outline: none;
  transition: border-color 0.2s;
}

.filter-input:focus {
  border-color: rgba(99,102,241,0.5);
}

.search-input {
  width: 100%;
  padding: 0.55rem 0.9rem 0.55rem 2.25rem;
  box-sizing: border-box;
}

.filter-select {
  padding: 0.55rem 0.9rem;
  cursor: pointer;
  appearance: none;
  -webkit-appearance: none;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%236b7280' stroke-width='2'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
  background-repeat: no-repeat;
  background-position: right 0.75rem center;
  padding-right: 2rem;
}

.filter-select option { background: #1a1f2e; }

/* ── Stats ───────────────────────────────────────────── */
.stats-row {
  display: flex;
  gap: 0.5rem;
  margin-bottom: 1.25rem;
  flex-wrap: wrap;
}

.stat-pill {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  font-size: 0.75rem;
  padding: 0.3rem 0.75rem;
  border-radius: 20px;
  font-weight: 500;
}

.stat-dot { width: 6px; height: 6px; border-radius: 50%; flex-shrink: 0; }
.stat-num { font-weight: 700; }

.stat-created  { background: rgba(16,185,129,0.12); color: #34d399; }
.stat-created .stat-dot { background: #10b981; }

.stat-updated  { background: rgba(251,191,36,0.12); color: #fbbf24; }
.stat-updated .stat-dot { background: #f59e0b; }

.stat-deleted  { background: rgba(239,68,68,0.12); color: #f87171; }
.stat-deleted .stat-dot { background: #ef4444; }

.stat-total    { background: rgba(255,255,255,0.06); color: #9ca3af; margin-left: auto; }

/* ── Loading ─────────────────────────────────────────── */
.loading-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 4rem;
  gap: 1rem;
  color: #4b5563;
  font-size: 0.85rem;
}

.loader-ring {
  width: 36px; height: 36px;
  border-radius: 50%;
  border: 3px solid rgba(99,102,241,0.2);
  border-top-color: #6366f1;
  animation: spin 0.8s linear infinite;
}

/* ── Empty ───────────────────────────────────────────── */
.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 4rem;
  gap: 0.5rem;
  text-align: center;
}

.empty-icon {
  width: 56px; height: 56px;
  border-radius: 14px;
  background: rgba(255,255,255,0.04);
  display: flex;
  align-items: center;
  justify-content: center;
  color: #374151;
  margin-bottom: 0.5rem;
}

.empty-icon svg { width: 24px; height: 24px; }
.empty-title { font-size: 0.95rem; color: #6b7280; font-weight: 500; margin: 0; }
.empty-sub   { font-size: 0.8rem; color: #374151; margin: 0; }

/* ── Log list ───────────────────────────────────────── */
.log-list {
  display: flex;
  flex-direction: column;
  gap: 0;
}

/* ── Log entry ──────────────────────────────────────── */
.log-entry {
  display: flex;
  gap: 0;
  position: relative;
}

.entry-left {
  display: flex;
  flex-direction: column;
  align-items: center;
  width: 44px;
  flex-shrink: 0;
  padding-top: 0.5rem;
}

.action-badge {
  width: 32px; height: 32px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  z-index: 1;
}

.badge-icon { width: 14px; height: 14px; }

.badge-created { background: rgba(16,185,129,0.2);  color: #10b981; border: 1px solid rgba(16,185,129,0.3); }
.badge-updated { background: rgba(251,191,36,0.15); color: #f59e0b; border: 1px solid rgba(251,191,36,0.25); }
.badge-deleted { background: rgba(239,68,68,0.15);  color: #ef4444; border: 1px solid rgba(239,68,68,0.25); }

.timeline-line {
  width: 1px;
  flex: 1;
  min-height: 12px;
  background: rgba(255,255,255,0.07);
  margin-top: 4px;
}

.log-entry:last-child .timeline-line { display: none; }

/* ── Entry body ─────────────────────────────────────── */
.entry-body {
  flex: 1;
  padding: 0.6rem 0 1rem 0.75rem;
  border-bottom: 1px solid rgba(255,255,255,0.04);
}

.log-entry:last-child .entry-body { border-bottom: none; }

.entry-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
  flex-wrap: wrap;
  margin-bottom: 0.5rem;
}

.entry-headline {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.4rem;
  font-size: 0.85rem;
  line-height: 1.5;
}

.user-name {
  font-weight: 600;
  color: #f1f5f9;
}

.user-role-tag {
  font-size: 0.68rem;
  padding: 0.1rem 0.45rem;
  border-radius: 4px;
  font-weight: 500;
  text-transform: capitalize;
}

.role-admin        { background: rgba(99,102,241,0.18); color: #818cf8; }
.role-gestionnaire { background: rgba(16,185,129,0.15); color: #34d399; }
.role-user         { background: rgba(255,255,255,0.07); color: #9ca3af; }

.action-verb { color: #6b7280; }

.entity-type-tag {
  font-size: 0.7rem;
  padding: 0.1rem 0.45rem;
  border-radius: 4px;
  font-weight: 500;
}

.type-product  { background: rgba(99,102,241,0.12); color: #a5b4fc; }
.type-category { background: rgba(251,191,36,0.1);  color: #fcd34d; }

.entity-name {
  color: #e2e8f0;
  font-style: italic;
  font-size: 0.83rem;
}

/* ── Timestamp ───────────────────────────────────────── */
.entry-meta {
  display: flex;
  align-items: center;
  gap: 0.3rem;
  color: #374151;
  font-size: 0.73rem;
  white-space: nowrap;
  flex-shrink: 0;
}

.meta-icon { width: 11px; height: 11px; }

/* ── Changes ─────────────────────────────────────────── */
.changes-list {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
  background: rgba(255,255,255,0.03);
  border: 1px solid rgba(255,255,255,0.06);
  border-radius: 8px;
  padding: 0.6rem 0.85rem;
  margin-top: 0.25rem;
}

.change-row {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  font-size: 0.78rem;
  flex-wrap: wrap;
}

.change-field {
  color: #6b7280;
  font-weight: 500;
  min-width: 80px;
  font-size: 0.73rem;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

.change-arrow {
  display: flex;
  align-items: center;
  gap: 0.4rem;
}

.old-val {
  color: #9ca3af;
  background: rgba(239,68,68,0.08);
  padding: 0.1rem 0.4rem;
  border-radius: 4px;
  font-family: 'DM Mono', 'Fira Code', monospace;
  font-size: 0.78rem;
  text-decoration: line-through;
  text-decoration-color: rgba(239,68,68,0.5);
}

.new-val {
  color: #34d399;
  background: rgba(16,185,129,0.1);
  padding: 0.1rem 0.4rem;
  border-radius: 4px;
  font-family: 'DM Mono', 'Fira Code', monospace;
  font-size: 0.78rem;
  font-weight: 600;
}

.arrow-icon { width: 12px; height: 12px; color: #374151; }

/* ── Action summary ──────────────────────────────────── */
.action-summary {
  font-size: 0.75rem;
  padding: 0.35rem 0.7rem;
  border-radius: 6px;
  display: inline-block;
  margin-top: 0.2rem;
}

.summary-created { background: rgba(16,185,129,0.08); color: #6ee7b7; border: 1px solid rgba(16,185,129,0.15); }
.summary-deleted { background: rgba(239,68,68,0.08);  color: #fca5a5; border: 1px solid rgba(239,68,68,0.15); }

/* ── Pagination ──────────────────────────────────────── */
.pagination {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  margin-top: 1.5rem;
  justify-content: center;
  flex-wrap: wrap;
}

.page-btn {
  width: 32px; height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(255,255,255,0.05);
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 7px;
  color: #6b7280;
  cursor: pointer;
  transition: background 0.2s, color 0.2s;
}

.page-btn svg { width: 14px; height: 14px; }
.page-btn:hover:not(:disabled) { background: rgba(255,255,255,0.1); color: #e2e8f0; }
.page-btn:disabled { opacity: 0.35; cursor: not-allowed; }

.page-numbers { display: flex; gap: 0.3rem; }

.page-num {
  min-width: 32px; height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: transparent;
  border: 1px solid transparent;
  border-radius: 7px;
  color: #6b7280;
  font-size: 0.82rem;
  cursor: pointer;
  transition: background 0.15s, color 0.15s;
  font-family: 'DM Sans', sans-serif;
  padding: 0 0.5rem;
}

.page-num:hover:not(.active):not(.ellipsis) {
  background: rgba(255,255,255,0.07);
  color: #e2e8f0;
}

.page-num.active {
  background: linear-gradient(135deg, #6366f1, #818cf8);
  color: #fff;
  border-color: transparent;
  font-weight: 600;
}

.page-num.ellipsis { cursor: default; color: #374151; }

.page-info {
  font-size: 0.75rem;
  color: #374151;
  margin-left: 0.25rem;
}

/* ── Transition ──────────────────────────────────────── */
.log-item-enter-active { transition: opacity 0.25s, transform 0.25s; }
.log-item-enter-from   { opacity: 0; transform: translateY(-8px); }
</style>
