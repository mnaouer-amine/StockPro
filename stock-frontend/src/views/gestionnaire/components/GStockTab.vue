<template>
  <div class="tab-content">
    <div class="g-card">

      <!-- En-tête : titre + barre de recherche + filtre catégorie -->
      <div class="g-card-header">
        <h2 class="g-card-title">
          Gestion du stock
          <span class="count-badge">{{ filteredProducts.length }}</span>
        </h2>
        <div class="card-actions">
          <div class="search-wrap">
            <SearchIcon class="search-icon" />
            <input
              v-model="search"
              type="text"
              placeholder="Rechercher un produit…"
              class="search-input"
            />
          </div>
          <select v-model="filterCat" class="g-select">
            <option value="">Toutes les catégories</option>
            <option
              v-for="c in inventoryStore.categories"
              :key="c.id"
              :value="c.id"
            >
              {{ c.name }}
            </option>
          </select>
        </div>
      </div>

      <!-- Tableau produits -->
      <div class="table-wrap">
        <table class="g-table">
          <thead>
            <tr>
              <th>Produit</th>
              <th>Catégorie</th>
              <th>Prix</th>
              <th>
                <button class="sort-btn" @click="toggleSort">
                  Quantité <SortIcon :asc="sortAsc" />
                </button>
              </th>
              <th>Seuil min.</th>
              <th>État</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="p in sortedProducts"
              :key="p.id"
              :class="{ 'row-alert': isLow(p) }"
            >
              <!-- Produit -->
              <td>
                <div class="prod-cell">
                  <ProductThumb :product="p" />
                  <div>
                    <p class="prod-name">{{ p.name }}</p>
                    <p class="prod-desc">{{ p.description || '—' }}</p>
                  </div>
                </div>
              </td>

              <!-- Catégorie -->
              <td><span class="cat-chip">{{ p.category?.name ?? '—' }}</span></td>

              <!-- Prix -->
              <td class="price-cell">{{ formatMoney(p.price) }}</td>

              <!-- Quantité -->
              <td>
                <div class="qty-wrap">
                  <span class="qty-val" :class="{ 'qty-danger': isLow(p) }">
                    {{ p.quantity }}
                  </span>
                  <!-- Barre de stock mini -->
                  <div class="mini-bar">
                    <div
                      class="mini-bar-fill"
                      :class="barClass(p)"
                      :style="{ width: barPct(p) + '%' }"
                    ></div>
                  </div>
                </div>
              </td>

              <!-- Seuil -->
              <td class="num-cell muted">{{ p.min_stock ?? p.minStock }}</td>

              <!-- État -->
              <td><StatusBadge :product="p" /></td>

              <!-- Action -->
              <td>
                <button
                  class="icon-btn"
                  @click="$emit('open-modal', p)"
                  title="Mettre à jour la quantité"
                >
                  <EditIcon />
                </button>
              </td>
            </tr>

            <!-- Aucun résultat -->
            <tr v-if="sortedProducts.length === 0">
              <td colspan="7" class="empty-row">
                Aucun produit trouvé pour cette recherche.
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Footer : résumé rapide -->
      <div class="card-footer" v-if="filteredProducts.length">
        <span>
          <strong class="text-green">{{ okCount }}</strong> OK
        </span>
        <span class="sep">·</span>
        <span>
          <strong class="text-yellow">{{ warnCount }}</strong> Faibles
        </span>
        <span class="sep">·</span>
        <span>
          <strong class="text-red">{{ critCount }}</strong> Critiques
        </span>
        <span class="sep">·</span>
        <span>
          <strong class="text-gray">{{ emptyCount }}</strong> Ruptures
        </span>
      </div>

    </div>
  </div>
</template>

<script setup>
import { ref, computed, defineComponent, h } from 'vue'
import { useInventoryStore } from '../../../stores/inventoryStore'
import ProductThumb from './shared/ProductThumb.vue'
import StatusBadge  from './shared/StatusBadge.vue'

// ── Icônes ──────────────────────────────────────────────────────────────────
const SearchIcon = defineComponent({ render: () => h('svg',{xmlns:'http://www.w3.org/2000/svg',width:16,height:16,viewBox:'0 0 24 24',fill:'none',stroke:'currentColor','stroke-width':2,'stroke-linecap':'round','stroke-linejoin':'round'},[h('circle',{cx:11,cy:11,r:8}),h('line',{x1:21,y1:21,x2:'16.65',y2:'16.65'})]) })
const EditIcon   = defineComponent({ render: () => h('svg',{xmlns:'http://www.w3.org/2000/svg',width:15,height:15,viewBox:'0 0 24 24',fill:'none',stroke:'currentColor','stroke-width':2,'stroke-linecap':'round','stroke-linejoin':'round'},[h('path',{d:'M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7'}),h('path',{d:'M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z'})]) })

// Icône de tri inline
const SortIcon = defineComponent({
  props: { asc: Boolean },
  render(props) {
    return h('svg',{xmlns:'http://www.w3.org/2000/svg',width:12,height:12,viewBox:'0 0 24 24',fill:'none',stroke:'currentColor','stroke-width':2.5,'stroke-linecap':'round','stroke-linejoin':'round',style:'margin-left:4px;display:inline-block;vertical-align:middle'},[
      props.asc
        ? h('polyline',{points:'18 15 12 9 6 15'})
        : h('polyline',{points:'6 9 12 15 18 9'}),
    ])
  },
})

// ── Emits ────────────────────────────────────────────────────────────────────
defineEmits(['open-modal'])

// ── Store & state ────────────────────────────────────────────────────────────
const inventoryStore = useInventoryStore()
const search    = ref('')
const filterCat = ref('')
const sortAsc   = ref(false)   // tri quantité desc par défaut

// ── Computed ─────────────────────────────────────────────────────────────────
const filteredProducts = computed(() => {
  let list = inventoryStore.products
  if (search.value) {
    const q = search.value.toLowerCase()
    list = list.filter(p =>
      p.name.toLowerCase().includes(q) ||
      (p.description ?? '').toLowerCase().includes(q)
    )
  }
  if (filterCat.value) {
    list = list.filter(p =>
      (p.category_id ?? p.categoryId) == filterCat.value
    )
  }
  return list
})

const sortedProducts = computed(() => {
  return [...filteredProducts.value].sort((a, b) =>
    sortAsc.value ? a.quantity - b.quantity : b.quantity - a.quantity
  )
})

// Compteurs état
const okCount    = computed(() => filteredProducts.value.filter(p => status(p) === 'ok').length)
const warnCount  = computed(() => filteredProducts.value.filter(p => status(p) === 'warn').length)
const critCount  = computed(() => filteredProducts.value.filter(p => status(p) === 'crit').length)
const emptyCount = computed(() => filteredProducts.value.filter(p => status(p) === 'empty').length)

// ── Helpers ──────────────────────────────────────────────────────────────────
function toggleSort() { sortAsc.value = !sortAsc.value }

function isLow(p) {
  return p.quantity <= (p.min_stock ?? p.minStock ?? 0)
}

function status(p) {
  const qty = p.quantity
  const min = p.min_stock ?? p.minStock ?? 0
  if (qty === 0)        return 'empty'
  if (qty <= min)       return 'crit'
  if (qty <= min * 1.5) return 'warn'
  return 'ok'
}

function barPct(p) {
  const min = (p.min_stock ?? p.minStock ?? 1) * 2
  return Math.min(100, Math.round((p.quantity / min) * 100))
}

function barClass(p) {
  const pct = barPct(p)
  if (pct <= 25) return 'bar-red'
  if (pct <= 50) return 'bar-orange'
  if (pct <= 75) return 'bar-yellow'
  return 'bar-green'
}

function formatMoney(v) {
  return new Intl.NumberFormat('fr-MA', {
    style: 'currency', currency: 'MAD', maximumFractionDigits: 2,
  }).format(v)
}
</script>

<style scoped>
.tab-content { padding: 2rem; }

/* ── Card ────────────────────────────────────────────── */
.g-card {
  background: rgba(255,255,255,0.04);
  border: 1px solid rgba(255,255,255,0.08);
  border-radius: 18px; overflow: hidden;
}
.g-card-header {
  display: flex; align-items: center;
  justify-content: space-between;
  padding: 1.25rem 1.5rem;
  border-bottom: 1px solid rgba(255,255,255,0.06);
  gap: 1rem; flex-wrap: wrap;
}
.g-card-title {
  font-family: 'Syne', sans-serif;
  font-size: 1rem; font-weight: 700; color: #f1f5f9;
  margin: 0; display: flex; align-items: center; gap: 0.6rem;
}
.count-badge {
  background: rgba(16,185,129,0.15); color: #34d399;
  font-size: 0.75rem; font-family: 'DM Sans', sans-serif;
  border-radius: 6px; padding: 0.1rem 0.55rem; font-weight: 600;
}

.card-actions { display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; }

/* Recherche */
.search-wrap { position: relative; display: flex; align-items: center; }
.search-icon { position: absolute; left: 0.75rem; color: #4b5563; pointer-events: none; }
.search-input {
  background: rgba(255,255,255,0.05);
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 10px;
  padding: 0.55rem 0.75rem 0.55rem 2.25rem;
  color: #f1f5f9; font-size: 0.85rem;
  font-family: 'DM Sans', sans-serif;
  outline: none; width: 220px; transition: border-color 0.2s;
}
.search-input:focus { border-color: rgba(16,185,129,0.4); }
.search-input::placeholder { color: #374151; }

/* Select */
.g-select {
  background: rgba(255,255,255,0.05);
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 10px;
  padding: 0.55rem 0.75rem;
  color: #9ca3af; font-size: 0.85rem;
  font-family: 'DM Sans', sans-serif;
  outline: none; cursor: pointer; transition: border-color 0.2s;
}
.g-select:focus { border-color: rgba(16,185,129,0.4); }
.g-select option { background: #0a0d14; }

/* ── Table ───────────────────────────────────────────── */
.table-wrap { overflow-x: auto; }
.g-table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
.g-table th {
  text-align: left; padding: 0.75rem 1rem;
  font-size: 0.72rem; font-weight: 600;
  text-transform: uppercase; letter-spacing: 0.06em;
  color: #4b5563;
  border-bottom: 1px solid rgba(255,255,255,0.06);
  white-space: nowrap;
}
.g-table td {
  padding: 0.85rem 1rem;
  border-bottom: 1px solid rgba(255,255,255,0.04);
  color: #d1d5db; vertical-align: middle;
}
.g-table tr:last-child td { border-bottom: none; }
.g-table tr:hover td { background: rgba(255,255,255,0.02); }
.row-alert td { background: rgba(239,68,68,0.025); }

/* Bouton tri */
.sort-btn {
  background: none; border: none;
  color: #4b5563; cursor: pointer;
  font-size: 0.72rem; font-weight: 600;
  text-transform: uppercase; letter-spacing: 0.06em;
  display: flex; align-items: center;
  font-family: inherit; padding: 0;
  transition: color 0.2s;
}
.sort-btn:hover { color: #10b981; }

/* Cellules */
.prod-cell { display: flex; align-items: center; gap: 0.75rem; }
.prod-name { font-weight: 500; color: #f1f5f9; margin: 0; font-size: 0.88rem; }
.prod-desc {
  font-size: 0.75rem; color: #6b7280; margin: 0;
  white-space: nowrap; overflow: hidden;
  text-overflow: ellipsis; max-width: 160px;
}
.cat-chip {
  display: inline-block;
  background: rgba(255,255,255,0.06);
  border-radius: 6px; padding: 0.2rem 0.6rem;
  font-size: 0.75rem; color: #9ca3af; white-space: nowrap;
}
.price-cell { font-size: 0.82rem; color: #9ca3af; }
.num-cell { font-variant-numeric: tabular-nums; font-weight: 500; }
.muted { color: #6b7280 !important; }

/* Quantité + mini barre */
.qty-wrap { display: flex; flex-direction: column; gap: 4px; }
.qty-val { font-variant-numeric: tabular-nums; font-weight: 600; color: #f1f5f9; }
.qty-danger { color: #f87171; }
.mini-bar {
  width: 60px; height: 4px;
  background: rgba(255,255,255,0.08);
  border-radius: 999px; overflow: hidden;
}
.mini-bar-fill { height: 100%; border-radius: 999px; transition: width 0.4s; }
.bar-red    { background: #ef4444; }
.bar-orange { background: #f59e0b; }
.bar-yellow { background: #eab308; }
.bar-green  { background: #10b981; }

/* Bouton action */
.icon-btn {
  background: rgba(255,255,255,0.05);
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 8px; color: #9ca3af;
  padding: 0.45rem; cursor: pointer; display: flex;
  transition: background 0.2s, color 0.2s;
}
.icon-btn:hover {
  background: rgba(16,185,129,0.1);
  color: #34d399; border-color: rgba(16,185,129,0.3);
}

/* Footer */
.card-footer {
  padding: 0.9rem 1.5rem;
  border-top: 1px solid rgba(255,255,255,0.06);
  display: flex; align-items: center; gap: 0.5rem;
  font-size: 0.8rem; color: #6b7280;
}
.sep { color: rgba(255,255,255,0.1); }
.text-green  { color: #34d399; }
.text-yellow { color: #fbbf24; }
.text-red    { color: #f87171; }
.text-gray   { color: #9ca3af; }

.empty-row { text-align: center; color: #4b5563; padding: 2rem; }

@media (max-width: 768px) { .tab-content { padding: 1rem; } }
@media (max-width: 520px) {
  .g-card-header { flex-direction: column; align-items: flex-start; }
  .search-input  { width: 100%; }
}
</style>
