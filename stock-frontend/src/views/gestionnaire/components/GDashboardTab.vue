<template>
  <div class="tab-content">

    <!-- ── Cartes statistiques ───────────────────────── -->
    <div class="stats-grid">

      <div class="stat-card">
        <div class="stat-icon stat-icon--blue"><PackageIcon /></div>
        <div>
          <p class="stat-label">Total produits</p>
          <p class="stat-value">{{ inventoryStore.products.length }}</p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon stat-icon--green"><TrendingUpIcon /></div>
        <div>
          <p class="stat-label">Valeur du stock</p>
          <p class="stat-value">{{ formatMoney(inventoryStore.totalStockValue) }}</p>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-icon stat-icon--yellow"><GridIcon /></div>
        <div>
          <p class="stat-label">Catégories</p>
          <p class="stat-value">{{ inventoryStore.categories.length }}</p>
        </div>
      </div>

      <div class="stat-card" :class="{ 'stat-card--danger': lowCount > 0 }">
        <div class="stat-icon" :class="lowCount > 0 ? 'stat-icon--red' : 'stat-icon--gray'">
          <BellIcon />
        </div>
        <div>
          <p class="stat-label">Alertes stock</p>
          <p class="stat-value" :class="{ 'text-danger': lowCount > 0 }">{{ lowCount }}</p>
        </div>
      </div>

    </div>

    <!-- ── Bannière alerte ───────────────────────────── -->
    <div v-if="lowCount" class="alert-banner">
      <AlertIcon class="ab-icon" />
      <div class="ab-text">
        <strong>{{ lowCount }} produit(s) en stock critique</strong>
        <span>Certains produits ont atteint ou dépassé leur seuil minimum.</span>
      </div>
      <button class="ab-btn" @click="$emit('go-alerts')">
        Voir les alertes →
      </button>
    </div>

    <!-- ══════════════════════════════════════════════════
         GRAPHIQUES
    ═══════════════════════════════════════════════════ -->

    <!-- Row 1 : Bar chart + Donut -->
    <div class="charts-row">

      <!-- Chart 1 — Bar : stock par catégorie -->
      <div class="chart-card chart-card--wide">
        <div class="chart-header">
          <h3 class="chart-title">Stock par catégorie</h3>
          <span class="chart-sub">Quantité totale par catégorie</span>
        </div>
        <div class="chart-body">
          <svg
            v-if="barData.length"
            :viewBox="`0 0 ${BAR_W} ${BAR_H}`"
            class="chart-svg"
            preserveAspectRatio="xMidYMid meet"
          >
            <!-- Horizontal grid + Y labels -->
            <g v-for="tick in barTicks" :key="tick">
              <line
                :x1="PAD_L" :y1="barY(tick)"
                :x2="BAR_W - PAD_R" :y2="barY(tick)"
                stroke="rgba(255,255,255,0.05)" stroke-width="1"
              />
              <text
                :x="PAD_L - 6" :y="barY(tick) + 4"
                text-anchor="end" font-size="9" fill="#4b5563"
              >{{ tick }}</text>
            </g>

            <!-- Bars -->
            <g v-for="(d, i) in barData" :key="d.name">
              <rect
                :x="barX(i)" :y="PAD_T"
                :width="barBandW" :height="BAR_CHART_H"
                fill="rgba(255,255,255,0.015)" rx="6"
              />
              <rect
                :x="barX(i) + barGap / 2"
                :y="barY(d.qty)"
                :width="barBandW - barGap"
                :height="BAR_CHART_H - (barY(d.qty) - PAD_T)"
                :fill="COLORS[i % COLORS.length]"
                rx="5"
                class="bar-rect"
              >
                <title>{{ d.name }} : {{ d.qty }} unités</title>
              </rect>
              <text
                :x="barX(i) + barBandW / 2"
                :y="barY(d.qty) - 5"
                text-anchor="middle" font-size="9" font-weight="700"
                :fill="COLORS[i % COLORS.length]"
              >{{ d.qty }}</text>
              <text
                :x="barX(i) + barBandW / 2"
                :y="BAR_H - 6"
                text-anchor="middle" font-size="8.5" fill="#6b7280"
              >{{ cut(d.name, 10) }}</text>
            </g>

            <line
              :x1="PAD_L" :y1="BAR_H - PAD_B"
              :x2="BAR_W - PAD_R" :y2="BAR_H - PAD_B"
              stroke="rgba(255,255,255,0.07)" stroke-width="1"
            />
          </svg>
          <p v-else class="chart-empty">Aucune donnée</p>
        </div>
      </div>

      <!-- Chart 2 — Donut : valeur par catégorie -->
      <div class="chart-card">
        <div class="chart-header">
          <h3 class="chart-title">Valeur du stock</h3>
          <span class="chart-sub">Répartition par catégorie</span>
        </div>
        <div class="chart-body chart-body--donut">
          <template v-if="donutData.length">
            <svg viewBox="0 0 200 200" class="donut-svg">
              <g transform="translate(100,100)">
                <circle r="76" fill="rgba(255,255,255,0.02)" />
                <path
                  v-for="(seg, i) in donutSegments"
                  :key="i"
                  :d="seg.path"
                  :fill="COLORS[i % COLORS.length]"
                  class="donut-seg"
                  @mouseenter="hoveredSeg = i"
                  @mouseleave="hoveredSeg = null"
                  :opacity="hoveredSeg === null || hoveredSeg === i ? 1 : 0.35"
                >
                  <title>{{ seg.label }} : {{ formatMoney(seg.value) }} ({{ seg.pct }}%)</title>
                </path>
                <circle r="46" fill="#0a0d14" />
                <text text-anchor="middle" dy="-7" font-size="10" fill="#6b7280">Valeur</text>
                <text text-anchor="middle" dy="9" font-size="12" font-weight="700" fill="#f1f5f9">
                  {{ shortMoney(inventoryStore.totalStockValue) }}
                </text>
              </g>
            </svg>
            <div class="donut-legend">
              <div
                v-for="(d, i) in donutData"
                :key="d.name"
                class="legend-row"
                @mouseenter="hoveredSeg = i"
                @mouseleave="hoveredSeg = null"
                :class="{ 'legend-row--dim': hoveredSeg !== null && hoveredSeg !== i }"
              >
                <span class="legend-dot" :style="{ background: COLORS[i % COLORS.length] }"></span>
                <span class="legend-name">{{ cut(d.name, 16) }}</span>
                <span class="legend-pct">{{ d.pct }}%</span>
              </div>
            </div>
          </template>
          <p v-else class="chart-empty">Aucune donnée</p>
        </div>
      </div>
    </div>

    <!-- Chart 3 — Horizontal bars : top produits -->
    <div class="chart-card">
      <div class="chart-header">
        <h3 class="chart-title">Niveaux de stock — Top 8 produits</h3>
        <span class="chart-sub">
          <span class="leg-dot leg-dot--green"></span>OK &nbsp;
          <span class="leg-dot leg-dot--red"></span>Alerte &nbsp;
          <span class="leg-dot leg-dot--yellow"></span>Seuil min
        </span>
      </div>
      <div class="chart-body">
        <div v-if="hbarData.length" class="hbar-list">
          <div v-for="d in hbarData" :key="d.name" class="hbar-row">
            <div class="hbar-label" :title="d.name">{{ cut(d.name, 24) }}</div>
            <div class="hbar-track">
              <div
                class="hbar-fill"
                :class="d.isAlert ? 'hbar-fill--alert' : 'hbar-fill--ok'"
                :style="{ width: d.fillPct + '%' }"
              ></div>
              <div
                class="hbar-marker"
                :style="{ left: d.minPct + '%' }"
                :title="`Seuil min : ${d.min}`"
              ></div>
            </div>
            <div class="hbar-nums">
              <span :class="d.isAlert ? 'num-red' : 'num-green'">{{ d.qty }}</span>
              <span class="num-sep">/</span>
              <span class="num-min">min {{ d.min }}</span>
            </div>
          </div>
        </div>
        <p v-else class="chart-empty">Aucune donnée</p>
      </div>
    </div>

    <!-- ══════════════════════════════════════════════════
         TABLEAU APERÇU
    ═══════════════════════════════════════════════════ -->
    <div class="g-card">
      <div class="g-card-header">
        <h2 class="g-card-title">Aperçu du stock</h2>
        <button class="link-btn" @click="$emit('go-stock')">Voir tout →</button>
      </div>

      <div class="table-wrap">
        <table class="g-table">
          <thead>
            <tr>
              <th>Produit</th>
              <th>Catégorie</th>
              <th>Qté</th>
              <th>Seuil</th>
              <th>État</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="p in preview"
              :key="p.id"
              :class="{ 'row-alert': isLow(p) }"
            >
              <td>
                <div class="prod-cell">
                  <ProductThumb :product="p" />
                  <span class="prod-name">{{ p.name }}</span>
                </div>
              </td>
              <td><span class="cat-chip">{{ p.category?.name ?? '—' }}</span></td>
              <td class="num-cell" :class="{ 'num-danger': isLow(p) }">{{ p.quantity }}</td>
              <td class="num-cell muted">{{ p.min_stock ?? p.minStock }}</td>
              <td><StatusBadge :product="p" /></td>
              <td>
                <button class="icon-btn" @click="$emit('open-modal', p)" title="Modifier la quantité">
                  <EditIcon />
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</template>

<script setup>
import { computed, ref, defineComponent, h } from 'vue'
import { useInventoryStore } from '../../../stores/inventoryStore'
import ProductThumb from './shared/ProductThumb.vue'
import StatusBadge  from './shared/StatusBadge.vue'

// ── Icons ────────────────────────────────────────────────
const PackageIcon    = defineComponent({ render: () => h('svg',{xmlns:'http://www.w3.org/2000/svg',width:20,height:20,viewBox:'0 0 24 24',fill:'none',stroke:'currentColor','stroke-width':2,'stroke-linecap':'round','stroke-linejoin':'round'},[h('path',{d:'M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z'}),h('polyline',{points:'3.29 7 12 12 20.71 7'}),h('line',{x1:12,y1:22,x2:12,y2:12})]) })
const TrendingUpIcon = defineComponent({ render: () => h('svg',{xmlns:'http://www.w3.org/2000/svg',width:20,height:20,viewBox:'0 0 24 24',fill:'none',stroke:'currentColor','stroke-width':2,'stroke-linecap':'round','stroke-linejoin':'round'},[h('polyline',{points:'23 6 13.5 15.5 8.5 10.5 1 18'}),h('polyline',{points:'17 6 23 6 23 12'})]) })
const GridIcon       = defineComponent({ render: () => h('svg',{xmlns:'http://www.w3.org/2000/svg',width:20,height:20,viewBox:'0 0 24 24',fill:'none',stroke:'currentColor','stroke-width':2,'stroke-linecap':'round','stroke-linejoin':'round'},[h('rect',{x:3,y:3,width:7,height:7}),h('rect',{x:14,y:3,width:7,height:7}),h('rect',{x:14,y:14,width:7,height:7}),h('rect',{x:3,y:14,width:7,height:7})]) })
const BellIcon       = defineComponent({ render: () => h('svg',{xmlns:'http://www.w3.org/2000/svg',width:20,height:20,viewBox:'0 0 24 24',fill:'none',stroke:'currentColor','stroke-width':2,'stroke-linecap':'round','stroke-linejoin':'round'},[h('path',{d:'M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9'}),h('path',{d:'M13.73 21a2 2 0 0 1-3.46 0'})]) })
const AlertIcon      = defineComponent({ render: () => h('svg',{xmlns:'http://www.w3.org/2000/svg',width:20,height:20,viewBox:'0 0 24 24',fill:'none',stroke:'currentColor','stroke-width':2,'stroke-linecap':'round','stroke-linejoin':'round'},[h('path',{d:'M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z'}),h('line',{x1:12,y1:9,x2:12,y2:13}),h('line',{x1:12,y1:17,x2:'12.01',y2:17})]) })
const EditIcon       = defineComponent({ render: () => h('svg',{xmlns:'http://www.w3.org/2000/svg',width:15,height:15,viewBox:'0 0 24 24',fill:'none',stroke:'currentColor','stroke-width':2,'stroke-linecap':'round','stroke-linejoin':'round'},[h('path',{d:'M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7'}),h('path',{d:'M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z'})]) })

defineEmits(['go-alerts', 'go-stock', 'open-modal'])

const inventoryStore = useInventoryStore()
const hoveredSeg     = ref(null)

// ── Table helpers ────────────────────────────────────────
const lowCount = computed(() => inventoryStore.lowStockProducts.length)
const preview  = computed(() => inventoryStore.products.slice(0, 8))
function isLow(p) { return p.quantity <= (p.min_stock ?? p.minStock ?? 0) }
function formatMoney(v) {
  return new Intl.NumberFormat('fr-MA', { style:'currency', currency:'MAD', maximumFractionDigits:2 }).format(v)
}

// ── Shared ───────────────────────────────────────────────
const COLORS = ['#10b981','#6366f1','#f59e0b','#3b82f6','#ec4899','#14b8a6','#f97316','#8b5cf6']
function cut(s, n) { return s?.length > n ? s.slice(0, n) + '…' : s }
function shortMoney(v) {
  if (v >= 1_000_000) return (v/1_000_000).toFixed(1)+'M'
  if (v >= 1_000)     return (v/1_000).toFixed(0)+'k'
  return Math.round(v).toString()
}

// ══════════════════════════════════════════
// CHART 1 — Bar
// ══════════════════════════════════════════
const BAR_W = 560, BAR_H = 230
const PAD_T = 24, PAD_B = 30, PAD_L = 38, PAD_R = 10
const BAR_CHART_H = BAR_H - PAD_T - PAD_B

const barData = computed(() =>
  inventoryStore.categories
    .map(cat => ({
      name: cat.name,
      qty: inventoryStore.products
        .filter(p => (p.category_id ?? p.categoryId) === cat.id)
        .reduce((s, p) => s + p.quantity, 0),
    }))
    .filter(d => d.qty > 0)
    .sort((a, b) => b.qty - a.qty)
)
const barMax   = computed(() => Math.max(...barData.value.map(d => d.qty), 1))
const barTicks = computed(() => {
  const step = Math.ceil(barMax.value / 4 / 10) * 10 || 1
  return [0, step, step*2, step*3, step*4].filter(t => t <= barMax.value + step)
})
const barBandW = computed(() =>
  barData.value.length ? (BAR_W - PAD_L - PAD_R) / barData.value.length : 60
)
const barGap = computed(() => barBandW.value * 0.28)
function barX(i) { return PAD_L + i * barBandW.value }
function barY(v) { return PAD_T + BAR_CHART_H * (1 - v / barMax.value) }

// ══════════════════════════════════════════
// CHART 2 — Donut
// ══════════════════════════════════════════
const donutData = computed(() => {
  const total = inventoryStore.totalStockValue || 1
  return inventoryStore.categories
    .map(cat => {
      const value = inventoryStore.products
        .filter(p => (p.category_id ?? p.categoryId) === cat.id)
        .reduce((s, p) => s + p.quantity * p.price, 0)
      return { name: cat.name, value, pct: Math.round(value / total * 100) }
    })
    .filter(d => d.value > 0)
    .sort((a, b) => b.value - a.value)
})
const donutSegments = computed(() => {
  const R = 76, r = 46
  const total = donutData.value.reduce((s, d) => s + d.value, 0) || 1
  let angle = -Math.PI / 2
  return donutData.value.map(d => {
    const sweep = (d.value / total) * Math.PI * 2
    const c1 = [Math.cos(angle), Math.sin(angle)]
    const c2 = [Math.cos(angle + sweep), Math.sin(angle + sweep)]
    const large = sweep > Math.PI ? 1 : 0
    const path = `M ${c1[0]*R} ${c1[1]*R} A ${R} ${R} 0 ${large} 1 ${c2[0]*R} ${c2[1]*R} L ${c2[0]*r} ${c2[1]*r} A ${r} ${r} 0 ${large} 0 ${c1[0]*r} ${c1[1]*r} Z`
    angle += sweep
    return { path, label: d.name, value: d.value, pct: d.pct }
  })
})

// ══════════════════════════════════════════
// CHART 3 — Horizontal bars
// ══════════════════════════════════════════
const hbarData = computed(() => {
  const maxQty = Math.max(...inventoryStore.products.map(p => p.quantity), 1)
  return [...inventoryStore.products]
    .sort((a, b) => b.quantity - a.quantity)
    .slice(0, 8)
    .map(p => {
      const min = p.min_stock ?? p.minStock ?? 0
      return {
        name: p.name, qty: p.quantity, min,
        isAlert: p.quantity <= min,
        fillPct: Math.min((p.quantity / maxQty) * 100, 100),
        minPct:  Math.min((min / maxQty) * 100, 100),
      }
    })
})
</script>

<style scoped>
.tab-content { padding: 2rem; display: flex; flex-direction: column; gap: 1.5rem; }

/* ── Stats ───────────────────────────────────────────── */
.stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; }
.stat-card {
  background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08);
  border-radius: 16px; padding: 1.25rem 1.5rem;
  display: flex; align-items: center; gap: 1rem; transition: border-color 0.3s;
}
.stat-card:hover         { border-color: rgba(255,255,255,0.14); }
.stat-card--danger       { border-color: rgba(239,68,68,0.25); }
.stat-card--danger:hover { border-color: rgba(239,68,68,0.4); }
.stat-icon { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.stat-icon--blue   { background: rgba(99,102,241,0.15);  color: #818cf8; }
.stat-icon--green  { background: rgba(16,185,129,0.15);  color: #34d399; }
.stat-icon--yellow { background: rgba(245,158,11,0.15);  color: #fbbf24; }
.stat-icon--gray   { background: rgba(107,114,128,0.15); color: #9ca3af; }
.stat-icon--red    { background: rgba(239,68,68,0.15);   color: #f87171; }
.stat-label { font-size: 0.78rem; color: #6b7280; margin: 0 0 0.2rem; }
.stat-value { font-family: 'Syne', sans-serif; font-size: 1.35rem; font-weight: 700; color: #f1f5f9; margin: 0; }
.text-danger { color: #f87171; }

/* ── Alert banner ────────────────────────────────────── */
.alert-banner {
  background: rgba(245,158,11,0.07); border: 1px solid rgba(245,158,11,0.25);
  border-radius: 14px; padding: 1rem 1.25rem;
  display: flex; align-items: center; gap: 1rem;
}
.ab-icon { color: #fbbf24; flex-shrink: 0; width: 22px; height: 22px; }
.ab-text { flex: 1; display: flex; flex-direction: column; gap: 0.1rem; }
.ab-text strong { font-size: 0.9rem; color: #fbbf24; font-weight: 600; }
.ab-text span   { font-size: 0.8rem; color: #6b7280; }
.ab-btn {
  background: rgba(245,158,11,0.15); border: 1px solid rgba(245,158,11,0.3);
  color: #fbbf24; border-radius: 8px; padding: 0.45rem 1rem; font-size: 0.82rem;
  cursor: pointer; white-space: nowrap; font-family: 'DM Sans', sans-serif; transition: background 0.2s;
}
.ab-btn:hover { background: rgba(245,158,11,0.25); }

/* ══ CHARTS ══════════════════════════════════════════════ */
.charts-row { display: grid; grid-template-columns: 1fr 300px; gap: 1rem; }

.chart-card {
  background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.07);
  border-radius: 16px; padding: 1.25rem 1.5rem;
  display: flex; flex-direction: column; gap: 1rem;
}
.chart-header { display: flex; align-items: baseline; gap: 0.75rem; flex-wrap: wrap; }
.chart-title  { font-family: 'Syne', sans-serif; font-size: 0.92rem; font-weight: 700; color: #f1f5f9; margin: 0; }
.chart-sub    { font-size: 0.73rem; color: #4b5563; }
.chart-body   { flex: 1; display: flex; align-items: center; }
.chart-empty  { font-size: 0.82rem; color: #374151; padding: 1.5rem 0; }

/* Bar */
.chart-svg { width: 100%; height: 200px; overflow: visible; }
.bar-rect  { transition: opacity 0.15s; cursor: default; }
.bar-rect:hover { opacity: 0.75; }

/* Donut */
.chart-body--donut { flex-direction: column; gap: 0.75rem; }
.donut-svg { width: 150px; height: 150px; flex-shrink: 0; }
.donut-seg { cursor: pointer; transition: opacity 0.2s; }
.donut-legend { width: 100%; display: flex; flex-direction: column; gap: 0.35rem; max-height: 130px; overflow-y: auto; }
.legend-row {
  display: flex; align-items: center; gap: 0.5rem;
  padding: 0.2rem 0.35rem; border-radius: 6px; cursor: default; transition: background 0.15s, opacity 0.2s;
}
.legend-row:hover   { background: rgba(255,255,255,0.04); }
.legend-row--dim    { opacity: 0.3; }
.legend-dot  { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
.legend-name { font-size: 0.76rem; color: #9ca3af; flex: 1; }
.legend-pct  { font-size: 0.76rem; font-weight: 600; color: #d1d5db; }

/* Horizontal bars */
.hbar-list { width: 100%; display: flex; flex-direction: column; gap: 0.8rem; }
.hbar-row  { display: grid; grid-template-columns: 180px 1fr 110px; align-items: center; gap: 0.75rem; }
.hbar-label { font-size: 0.79rem; color: #9ca3af; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.hbar-track { height: 8px; background: rgba(255,255,255,0.05); border-radius: 99px; position: relative; overflow: visible; }
.hbar-fill  { height: 100%; border-radius: 99px; transition: width 0.55s cubic-bezier(.4,0,.2,1); }
.hbar-fill--ok    { background: linear-gradient(90deg, #10b981, #34d399); }
.hbar-fill--alert { background: linear-gradient(90deg, #ef4444, #f87171); }
.hbar-marker { position: absolute; top: -4px; width: 2px; height: 16px; background: #f59e0b; border-radius: 2px; transform: translateX(-50%); z-index: 2; }
.hbar-nums { display: flex; align-items: center; gap: 0.2rem; font-size: 0.78rem; }
.num-green { color: #34d399; font-weight: 600; }
.num-red   { color: #f87171; font-weight: 600; }
.num-sep   { color: #374151; }
.num-min   { color: #4b5563; font-size: 0.71rem; }

/* Subtitle legend dots */
.leg-dot { display: inline-block; width: 7px; height: 7px; border-radius: 50%; vertical-align: middle; margin-right: 2px; }
.leg-dot--green  { background: #10b981; }
.leg-dot--red    { background: #ef4444; }
.leg-dot--yellow { background: #f59e0b; }

/* ══ TABLE ═══════════════════════════════════════════════ */
.g-card { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 18px; overflow: hidden; }
.g-card-header { display: flex; align-items: center; justify-content: space-between; padding: 1.25rem 1.5rem; border-bottom: 1px solid rgba(255,255,255,0.06); }
.g-card-title { font-family: 'Syne', sans-serif; font-size: 1rem; font-weight: 700; color: #f1f5f9; margin: 0; }
.link-btn { background: none; border: none; color: #10b981; font-size: 0.82rem; cursor: pointer; font-family: 'DM Sans', sans-serif; transition: color 0.2s; }
.link-btn:hover { color: #34d399; }
.table-wrap { overflow-x: auto; }
.g-table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
.g-table th { text-align: left; padding: 0.75rem 1rem; font-size: 0.72rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.06em; color: #4b5563; border-bottom: 1px solid rgba(255,255,255,0.06); white-space: nowrap; }
.g-table td { padding: 0.85rem 1rem; border-bottom: 1px solid rgba(255,255,255,0.04); color: #d1d5db; vertical-align: middle; }
.g-table tr:last-child td { border-bottom: none; }
.g-table tr:hover td { background: rgba(255,255,255,0.02); }
.row-alert td { background: rgba(239,68,68,0.03); }
.prod-cell { display: flex; align-items: center; gap: 0.75rem; }
.prod-name { font-weight: 500; color: #f1f5f9; }
.cat-chip { display: inline-block; background: rgba(255,255,255,0.06); border-radius: 6px; padding: 0.2rem 0.6rem; font-size: 0.75rem; color: #9ca3af; white-space: nowrap; }
.num-cell { font-variant-numeric: tabular-nums; font-weight: 500; }
.num-danger { color: #f87171; }
.muted { color: #6b7280 !important; }
.icon-btn { background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; color: #9ca3af; padding: 0.45rem; cursor: pointer; display: flex; transition: background 0.2s, color 0.2s; }
.icon-btn:hover { background: rgba(16,185,129,0.1); color: #34d399; border-color: rgba(16,185,129,0.3); }

/* ── Responsive ──────────────────────────────────────── */
@media (max-width: 1024px) { .charts-row { grid-template-columns: 1fr; } }
@media (max-width: 900px)  { .stats-grid { grid-template-columns: repeat(2, 1fr); } .hbar-row { grid-template-columns: 110px 1fr 90px; } }
@media (max-width: 520px)  { .tab-content { padding: 1rem; } .hbar-row { grid-template-columns: 90px 1fr 80px; } }
</style>