<template>
  <div class="view">
    <!-- Header -->
    <div class="view-header">
      <div>
        <h2 class="view-title">Rapports de stock</h2>
        <p class="view-subtitle">Analyse et export des données</p>
      </div>
      <button class="btn btn-primary" @click="exportCSV">
        <DownloadIcon class="btn-icon" /> Exporter CSV
      </button>
    </div>

    <!-- Filter -->
    <div class="card filter-bar">
      <span class="filter-label">Filtrer par catégorie :</span>
      <select v-model="filterCategory" class="select">
        <option value="all">Toutes les catégories</option>
        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
      </select>
    </div>

    <!-- KPI cards -->
    <div class="kpi-grid">
      <div class="kpi-card">
        <div class="kpi-icon icon-indigo"><PackageIcon /></div>
        <div>
          <p class="kpi-value">{{ filtered.length }}</p>
          <p class="kpi-label">Produits</p>
        </div>
      </div>
      <div class="kpi-card">
        <div class="kpi-icon icon-teal"><TrendingUpIcon /></div>
        <div>
          <p class="kpi-value">{{ fmt(filteredValue) }} €</p>
          <p class="kpi-label">Valeur totale</p>
        </div>
      </div>
      <div class="kpi-card">
        <div class="kpi-icon icon-amber"><AlertIcon /></div>
        <div>
          <p class="kpi-value">{{ lowStock.length }}</p>
          <p class="kpi-label">Stock faible</p>
        </div>
      </div>
      <div class="kpi-card">
        <div class="kpi-icon icon-green"><TagsIcon /></div>
        <div>
          <p class="kpi-value">{{ categories.length }}</p>
          <p class="kpi-label">Catégories</p>
        </div>
      </div>
    </div>

    <!-- Table -->
    <div class="card table-card">
      <div class="table-header">
        <FileTextIcon class="table-header-icon" />
        <span>Détail du stock</span>
      </div>
      <div class="table-wrapper">
        <table class="table">
          <thead>
            <tr>
              <th>Produit</th>
              <th>Catégorie</th>
              <th class="right">Quantité</th>
              <th class="right">Seuil min.</th>
              <th class="right">Prix unit.</th>
              <th class="right">Valeur</th>
              <th class="right">Statut</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in filtered" :key="p.id">
              <td class="bold">{{ p.name }}</td>
              <td class="muted">{{ getCategoryName(p.categoryId) }}</td>
              <td class="right bold">{{ p.quantity }}</td>
              <td class="right muted">{{ p.minStock }}</td>
              <td class="right">{{ p.price.toFixed(2) }} €</td>
              <td class="right bold">{{ (p.quantity * p.price).toFixed(2) }} €</td>
              <td class="right">
                <span class="badge" :class="statusClass(p)">{{ statusLabel(p) }}</span>
              </td>
            </tr>
            <tr v-if="filtered.length === 0">
              <td colspan="7" class="empty">Aucun produit trouvé.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, defineComponent, h } from 'vue'

const props = defineProps({
  products:        { type: Array, default: () => [] },
  categories:      { type: Array, default: () => [] },
  getCategoryName: { type: Function, required: true },
  totalStockValue: { type: Number,   default: 0 },
})

// ── Icons ─────────────────────────────────────────────
const ic = (paths) => defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:20, height:20, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, paths.map(([t,a]) => h(t,a))) })

const DownloadIcon   = ic([['path',{d:'M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4'}],['polyline',{points:'7 10 12 15 17 10'}],['line',{x1:12,y1:15,x2:12,y2:3}]])
const PackageIcon    = ic([['path',{d:'M16.5 9.4 7.55 4.24'}],['path',{d:'M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z'}],['polyline',{points:'3.29 7 12 12 20.71 7'}],['line',{x1:12,y1:22,x2:12,y2:12}]])
const TrendingUpIcon = ic([['polyline',{points:'23 6 13.5 15.5 8.5 10.5 1 18'}],['polyline',{points:'17 6 23 6 23 12'}]])
const AlertIcon      = ic([['path',{d:'M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z'}],['line',{x1:12,y1:9,x2:12,y2:13}],['line',{x1:12,y1:17,x2:'12.01',y2:17}]])
const TagsIcon       = ic([['path',{d:'M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z'}],['line',{x1:7,y1:7,x2:'7.01',y2:7}]])
const FileTextIcon   = ic([['path',{d:'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z'}],['polyline',{points:'14 2 14 8 20 8'}],['line',{x1:16,y1:13,x2:8,y2:13}],['line',{x1:16,y1:17,x2:8,y2:17}],['polyline',{points:'10 9 9 9 8 9'}]])

// ── State ─────────────────────────────────────────────
const filterCategory = ref('all')

const filtered = computed(() =>
  filterCategory.value === 'all'
    ? props.products
    : props.products.filter(p => p.categoryId === filterCategory.value)
)

const lowStock     = computed(() => filtered.value.filter(p => p.quantity <= p.minStock))
const filteredValue = computed(() => filtered.value.reduce((s, p) => s + p.quantity * p.price, 0))

// ── Helpers ───────────────────────────────────────────
const fmt = (n) => n.toLocaleString('fr-FR', { minimumFractionDigits: 2 })

function statusClass(p) {
  if (p.quantity <= p.minStock * 0.5) return 'badge-danger'
  if (p.quantity <= p.minStock)       return 'badge-warning'
  return 'badge-success'
}
function statusLabel(p) {
  if (p.quantity <= p.minStock * 0.5) return 'Critique'
  if (p.quantity <= p.minStock)       return 'Faible'
  return 'Normal'
}

// ── CSV export ────────────────────────────────────────
function exportCSV() {
  const headers = ['Nom','Catégorie','Quantité','Seuil min.','Prix unitaire','Valeur totale','Statut']
  const rows = filtered.value.map(p => [
    p.name,
    props.getCategoryName(p.categoryId),
    p.quantity,
    p.minStock,
    p.price.toFixed(2),
    (p.quantity * p.price).toFixed(2),
    statusLabel(p),
  ])
  const csv  = [headers, ...rows].map(r => r.join(';')).join('\n')
  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' })
  const url  = URL.createObjectURL(blob)
  const a    = document.createElement('a')
  a.href     = url
  a.download = `rapport-stock-${new Date().toISOString().split('T')[0]}.csv`
  a.click()
  URL.revokeObjectURL(url)
}
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap');

.view { display: flex; flex-direction: column; gap: 1.5rem; font-family: 'DM Sans', sans-serif; }

/* Header */
.view-header { display:flex; align-items:flex-start; justify-content:space-between; gap:1rem; flex-wrap:wrap; }
.view-title   { font-family:'Syne',sans-serif; font-size:1.6rem; font-weight:800; color:#f1f5f9; margin:0; letter-spacing:-0.02em; }
.view-subtitle { font-size:0.85rem; color:#4b5563; margin:0.25rem 0 0; }

/* Button */
.btn { display:flex; align-items:center; gap:0.5rem; border:none; border-radius:10px; padding:0.65rem 1.1rem; font-size:0.85rem; font-weight:500; font-family:'DM Sans',sans-serif; cursor:pointer; transition:opacity .2s; }
.btn:hover { opacity:0.88; }
.btn-primary { background:linear-gradient(135deg,#6366f1,#818cf8); color:#fff; box-shadow:0 4px 14px rgba(99,102,241,.3); }
.btn-icon { width:16px; height:16px; }

/* Card */
.card { background:rgba(255,255,255,.04); border:1px solid rgba(255,255,255,.07); border-radius:14px; }
.filter-bar { padding:.9rem 1.25rem; display:flex; align-items:center; gap:1rem; flex-wrap:wrap; }
.filter-label { font-size:.82rem; color:#6b7280; font-weight:500; }
.select { background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.1); border-radius:8px; color:#e2e8f0; padding:.45rem .75rem; font-size:.85rem; font-family:'DM Sans',sans-serif; outline:none; cursor:pointer; }
.select:focus { border-color:rgba(99,102,241,.5); }

/* KPIs */
.kpi-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:1rem; }
.kpi-card { background:rgba(255,255,255,.04); border:1px solid rgba(255,255,255,.07); border-radius:14px; padding:1rem 1.25rem; display:flex; align-items:center; gap:1rem; }
.kpi-icon { width:40px; height:40px; border-radius:10px; display:flex; align-items:center; justify-content:center; flex-shrink:0; color:#fff; }
.icon-indigo { background:linear-gradient(135deg,#6366f1,#818cf8); }
.icon-teal   { background:linear-gradient(135deg,#0d9488,#2dd4bf); }
.icon-amber  { background:linear-gradient(135deg,#d97706,#fbbf24); }
.icon-green  { background:linear-gradient(135deg,#16a34a,#4ade80); }
.kpi-value { font-family:'Syne',sans-serif; font-size:1.4rem; font-weight:700; color:#f1f5f9; margin:0; }
.kpi-label { font-size:.72rem; color:#4b5563; margin:0; text-transform:uppercase; letter-spacing:.05em; }

/* Table */
.table-card { overflow:hidden; }
.table-header { display:flex; align-items:center; gap:.6rem; padding:1rem 1.25rem; border-bottom:1px solid rgba(255,255,255,.06); font-size:.9rem; font-weight:500; color:#e2e8f0; }
.table-header-icon { width:16px; height:16px; color:#6366f1; }
.table-wrapper { overflow-x:auto; }
.table { width:100%; border-collapse:collapse; }
.table thead tr { border-bottom:1px solid rgba(255,255,255,.06); background:rgba(255,255,255,.02); }
.table th { padding:.8rem 1rem; font-size:.75rem; font-weight:500; color:#4b5563; text-align:left; white-space:nowrap; letter-spacing:.04em; text-transform:uppercase; }
.table th.right { text-align:right; }
.table tbody tr { border-bottom:1px solid rgba(255,255,255,.04); transition:background .15s; }
.table tbody tr:hover { background:rgba(255,255,255,.03); }
.table td { padding:.8rem 1rem; font-size:.85rem; color:#9ca3af; white-space:nowrap; }
.table td.bold { color:#e2e8f0; font-weight:500; }
.table td.muted { color:#4b5563; }
.table td.right { text-align:right; }
.table td.empty { text-align:center; color:#374151; padding:2rem; }

/* Badges */
.badge { display:inline-flex; align-items:center; padding:.25rem .65rem; border-radius:99px; font-size:.72rem; font-weight:600; letter-spacing:.03em; }
.badge-success { background:rgba(22,163,74,.12); color:#4ade80; }
.badge-warning { background:rgba(217,119,6,.12); color:#fbbf24; }
.badge-danger  { background:rgba(239,68,68,.12); color:#f87171; }
</style>
