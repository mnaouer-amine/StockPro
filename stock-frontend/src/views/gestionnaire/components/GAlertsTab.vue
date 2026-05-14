<template>
  <div class="tab-content">

    <!-- ── Aucune alerte ──────────────────────────────── -->
    <div v-if="!lowStock.length" class="empty-state">
      <div class="empty-icon-wrap">
        <CheckCircleIcon />
      </div>
      <h3>Aucune alerte active</h3>
      <p>Tous vos produits sont au-dessus de leur seuil minimum de stock.</p>
    </div>

    <!-- ── Alertes ────────────────────────────────────── -->
    <template v-else>

      <!-- Résumé -->
      <div class="alerts-summary">
        <AlertIcon class="summary-icon" />
        <p>
          <strong>{{ lowStock.length }} produit(s)</strong>
          nécessitent une attention immédiate.
          <span v-if="emptyProducts.length" class="rupture-note">
            dont <strong>{{ emptyProducts.length }}</strong> en rupture totale.
          </span>
        </p>
      </div>

      <!-- Grille de cartes -->
      <div class="alerts-grid">
        <div
          v-for="p in lowStock"
          :key="p.id"
          class="alert-card"
          :class="{ 'alert-card--empty': p.quantity === 0 }"
        >
          <!-- Ligne du haut : image + nom + catégorie -->
          <div class="ac-top">
            <ProductThumb :product="p" size="lg" />
            <div class="ac-info">
              <p class="ac-name">{{ p.name }}</p>
              <span class="cat-chip">{{ p.category?.name ?? '—' }}</span>
            </div>
            <!-- Badge rupture -->
            <span v-if="p.quantity === 0" class="rupture-badge">Rupture</span>
          </div>

          <!-- Statistiques stock -->
          <div class="ac-stats">
            <div class="ac-stat">
              <p class="ac-stat-label">Quantité actuelle</p>
              <p class="ac-stat-value" :class="{ danger: p.quantity <= (p.min_stock ?? p.minStock) }">
                {{ p.quantity }}
              </p>
            </div>
            <div class="ac-divider"></div>
            <div class="ac-stat">
              <p class="ac-stat-label">Seuil minimum</p>
              <p class="ac-stat-value">{{ p.min_stock ?? p.minStock }}</p>
            </div>
            <div class="ac-divider"></div>
            <div class="ac-stat">
              <p class="ac-stat-label">Manquant</p>
              <p class="ac-stat-value warning">
                {{ Math.max(0, (p.min_stock ?? p.minStock ?? 0) - p.quantity) }}
              </p>
            </div>
          </div>

          <!-- Barre de progression -->
          <div class="ac-bar-row">
            <div class="ac-bar-track">
              <div
                class="ac-bar-fill"
                :class="barClass(p)"
                :style="{ width: barPct(p) + '%' }"
              ></div>
            </div>
            <span class="ac-pct">{{ barPct(p) }}%</span>
          </div>

          <!-- Bouton action -->
          <button class="ac-action-btn" @click="$emit('open-modal', p)">
            <EditIcon />
            Mettre à jour la quantité
          </button>
        </div>
      </div>

    </template>
  </div>
</template>

<script setup>
import { computed, defineComponent, h } from 'vue'
import { useInventoryStore } from '../../../stores/inventoryStore'
import ProductThumb from './shared/ProductThumb.vue'

// ── Icônes ──────────────────────────────────────────────────────────────────
const AlertIcon      = defineComponent({ render: () => h('svg',{xmlns:'http://www.w3.org/2000/svg',width:20,height:20,viewBox:'0 0 24 24',fill:'none',stroke:'currentColor','stroke-width':2,'stroke-linecap':'round','stroke-linejoin':'round'},[h('path',{d:'M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z'}),h('line',{x1:12,y1:9,x2:12,y2:13}),h('line',{x1:12,y1:17,x2:'12.01',y2:17})]) })
const CheckCircleIcon= defineComponent({ render: () => h('svg',{xmlns:'http://www.w3.org/2000/svg',width:52,height:52,viewBox:'0 0 24 24',fill:'none',stroke:'currentColor','stroke-width':1.5,'stroke-linecap':'round','stroke-linejoin':'round'},[h('path',{d:'M22 11.08V12a10 10 0 1 1-5.93-9.14'}),h('polyline',{points:'22 4 12 14.01 9 11.01'})]) })
const EditIcon       = defineComponent({ render: () => h('svg',{xmlns:'http://www.w3.org/2000/svg',width:15,height:15,viewBox:'0 0 24 24',fill:'none',stroke:'currentColor','stroke-width':2,'stroke-linecap':'round','stroke-linejoin':'round'},[h('path',{d:'M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7'}),h('path',{d:'M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z'})]) })

// ── Emits ────────────────────────────────────────────────────────────────────
defineEmits(['open-modal'])

// ── Store ────────────────────────────────────────────────────────────────────
const inventoryStore = useInventoryStore()

const lowStock     = computed(() => inventoryStore.lowStockProducts)
const emptyProducts= computed(() => lowStock.value.filter(p => p.quantity === 0))

// ── Helpers ──────────────────────────────────────────────────────────────────
function barPct(p) {
  const min = (p.min_stock ?? p.minStock ?? 1)
  return Math.min(100, Math.round((p.quantity / (min * 2)) * 100))
}

function barClass(p) {
  const pct = barPct(p)
  if (pct === 0)   return 'bar-empty'
  if (pct <= 25)   return 'bar-red'
  if (pct <= 50)   return 'bar-orange'
  return 'bar-yellow'
}
</script>

<style scoped>
.tab-content { padding: 2rem; display: flex; flex-direction: column; gap: 1.5rem; }

/* ── Empty state ─────────────────────────────────────── */
.empty-state {
  display: flex; flex-direction: column;
  align-items: center; justify-content: center;
  padding: 5rem 2rem; text-align: center; gap: 0.75rem;
}
.empty-icon-wrap { color: #10b981; margin-bottom: 0.5rem; }
.empty-state h3 {
  font-family: 'Syne', sans-serif;
  color: #d1d5db; margin: 0; font-size: 1.2rem;
}
.empty-state p { color: #6b7280; margin: 0; font-size: 0.88rem; }

/* ── Résumé ──────────────────────────────────────────── */
.alerts-summary {
  display: flex; align-items: center; gap: 0.75rem;
  background: rgba(245,158,11,0.07);
  border: 1px solid rgba(245,158,11,0.2);
  border-radius: 12px; padding: 0.9rem 1.25rem;
  font-size: 0.88rem; color: #d1d5db;
}
.summary-icon { color: #fbbf24; flex-shrink: 0; }
.alerts-summary strong { color: #fbbf24; }
.rupture-note { color: #9ca3af; margin-left: 0.25rem; }
.rupture-note strong { color: #f87171; }

/* ── Grille cards ────────────────────────────────────── */
.alerts-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(290px, 1fr));
  gap: 1rem;
}

.alert-card {
  background: rgba(255,255,255,0.04);
  border: 1px solid rgba(239,68,68,0.2);
  border-radius: 16px; padding: 1.25rem;
  display: flex; flex-direction: column; gap: 1rem;
  transition: border-color 0.3s, box-shadow 0.3s;
}
.alert-card:hover {
  border-color: rgba(239,68,68,0.4);
  box-shadow: 0 4px 20px rgba(239,68,68,0.08);
}
.alert-card--empty {
  border-color: rgba(107,114,128,0.35);
  background: rgba(107,114,128,0.04);
}

/* Top : image + nom */
.ac-top { display: flex; align-items: center; gap: 0.85rem; }
.ac-info { flex: 1; }
.ac-name { font-weight: 600; font-size: 0.9rem; color: #f1f5f9; margin: 0 0 0.3rem; }
.cat-chip {
  display: inline-block;
  background: rgba(255,255,255,0.06);
  border-radius: 6px; padding: 0.2rem 0.6rem;
  font-size: 0.72rem; color: #9ca3af;
}
.rupture-badge {
  background: rgba(107,114,128,0.2);
  color: #9ca3af; border-radius: 6px;
  font-size: 0.7rem; font-weight: 600;
  padding: 0.2rem 0.6rem; white-space: nowrap;
  letter-spacing: 0.03em;
}

/* Statistiques */
.ac-stats {
  display: flex; align-items: center; gap: 0;
  background: rgba(255,255,255,0.03);
  border-radius: 10px; padding: 0.75rem 0;
}
.ac-stat { flex: 1; text-align: center; }
.ac-stat-label { font-size: 0.68rem; color: #6b7280; margin: 0 0 0.25rem; text-transform: uppercase; letter-spacing: 0.04em; }
.ac-stat-value {
  font-family: 'Syne', sans-serif;
  font-size: 1.3rem; font-weight: 700; color: #f1f5f9; margin: 0;
}
.ac-stat-value.danger  { color: #f87171; }
.ac-stat-value.warning { color: #fbbf24; }
.ac-divider { width: 1px; height: 30px; background: rgba(255,255,255,0.07); }

/* Barre de progression */
.ac-bar-row { display: flex; align-items: center; gap: 0.75rem; }
.ac-bar-track {
  flex: 1; height: 6px;
  background: rgba(255,255,255,0.07);
  border-radius: 999px; overflow: hidden;
}
.ac-bar-fill { height: 100%; border-radius: 999px; transition: width 0.5s ease; }
.bar-empty  { background: rgba(107,114,128,0.4); width: 0 !important; }
.bar-red    { background: #ef4444; }
.bar-orange { background: #f59e0b; }
.bar-yellow { background: #eab308; }
.ac-pct { font-size: 0.72rem; color: #6b7280; white-space: nowrap; width: 32px; text-align: right; }

/* Bouton action */
.ac-action-btn {
  display: flex; align-items: center; justify-content: center; gap: 0.5rem;
  width: 100%;
  background: rgba(16,185,129,0.08);
  border: 1px solid rgba(16,185,129,0.22);
  border-radius: 10px; color: #34d399;
  padding: 0.65rem;
  font-size: 0.85rem; font-family: 'DM Sans', sans-serif;
  cursor: pointer; transition: background 0.2s, border-color 0.2s;
}
.ac-action-btn:hover {
  background: rgba(16,185,129,0.18);
  border-color: rgba(16,185,129,0.4);
}

@media (max-width: 768px) { .tab-content { padding: 1rem; } }
</style>
