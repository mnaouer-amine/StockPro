<template>
  <div class="view">
    <!-- Header -->
    <div class="view-header">
      <div>
        <h2 class="view-title">Seuils d'alerte</h2>
        <p class="view-subtitle">Définissez le stock minimum pour chaque produit</p>
      </div>
      <button class="btn btn-primary" :disabled="saving" @click="saveAll">
        <SaveIcon class="btn-icon" />
        {{ saving ? 'Enregistrement…' : 'Enregistrer tout' }}
      </button>
    </div>

    <!-- Toast succès -->
    <transition name="toast">
      <div v-if="toastVisible" class="toast toast--success">
        <CheckIcon class="toast-icon" /> Seuils mis à jour avec succès
      </div>
    </transition>

    <!-- Toast erreur -->
    <transition name="toast">
      <div v-if="errorMsg" class="toast toast--error">
        <AlertIcon class="toast-icon" /> {{ errorMsg }}
      </div>
    </transition>

    <!-- Table -->
    <div class="card table-card">
      <div class="table-wrapper">
        <table class="table">
          <thead>
            <tr>
              <th>Produit</th>
              <th>Catégorie</th>
              <th class="right">Stock actuel</th>
              <th class="center">Seuil minimum</th>
              <th class="right">Statut</th>
              <th class="right">Action</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="p in inventoryStore.products"
              :key="p.id"
              :class="{ 'row-dirty': isDirty(p.id) }"
            >
              <td class="bold">{{ p.name }}</td>
              <td class="muted">{{ inventoryStore.getCategoryName(p.categoryId ?? p.category_id) }}</td>
              <td class="right bold">{{ p.quantity }}</td>
              <td class="center">
                <input
                  type="number"
                  class="threshold-input"
                  :value="thresholds[p.id]"
                  min="0"
                  @input="thresholds[p.id] = Number($event.target.value)"
                />
              </td>
              <td class="right">
                <span class="badge" :class="statusClass(p)">{{ statusLabel(p) }}</span>
              </td>
              <td class="right">
                <button
                  class="btn-save"
                  :class="{ dirty: isDirty(p.id) }"
                  :disabled="savingId === p.id"
                  @click="saveSingle(p.id)"
                >
                  <SaveIcon class="btn-icon-sm" />
                  {{ savingId === p.id ? '…' : 'Sauver' }}
                </button>
              </td>
            </tr>
            <tr v-if="inventoryStore.products.length === 0">
              <td colspan="6" class="empty">Aucun produit.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, watch, defineComponent, h } from 'vue'
import { useInventoryStore } from '../../stores/inventoryStore.js'

const inventoryStore = useInventoryStore()

// ── Icons ──────────────────────────────────────────
const ic = (paths) => defineComponent({
  render: () => h('svg', {
    xmlns: 'http://www.w3.org/2000/svg', width: 16, height: 16,
    viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor',
    'stroke-width': 2, 'stroke-linecap': 'round', 'stroke-linejoin': 'round'
  }, paths.map(([t, a]) => h(t, a)))
})

const SaveIcon  = ic([['path',{d:'M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z'}],['polyline',{points:'17 21 17 13 7 13 7 21'}],['polyline',{points:'7 3 7 8 15 8'}]])
const CheckIcon = ic([['polyline',{points:'20 6 9 17 4 12'}]])
const AlertIcon = ic([['path',{d:'M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z'}],['line',{x1:12,y1:9,x2:12,y2:13}],['line',{x1:12,y1:17,x2:'12.01',y2:17}]])

// ── State ──────────────────────────────────────────
// thresholds : valeur locale affichée dans les inputs
const thresholds = reactive({})
// savedValues : dernière valeur confirmée en BDD (pour isDirty)
const savedValues = reactive({})

// Initialise à partir du store (et se resynchronise si le store change)
function syncFromStore() {
  for (const p of inventoryStore.products) {
    const val = p.min_stock ?? p.minStock ?? 0
    if (thresholds[p.id] === undefined) thresholds[p.id] = val
    savedValues[p.id] = val
  }
}
syncFromStore()
watch(() => inventoryStore.products, syncFromStore, { deep: true })

// ── Dirty check ────────────────────────────────────
const isDirty = (id) => thresholds[id] !== savedValues[id]

// ── Status helpers ─────────────────────────────────
function statusClass(p) {
  const t = thresholds[p.id] ?? 0
  if (p.quantity <= t * 0.5) return 'badge-danger'
  if (p.quantity <= t)       return 'badge-warning'
  return 'badge-success'
}
function statusLabel(p) {
  const t = thresholds[p.id] ?? 0
  if (p.quantity <= t * 0.5) return 'Critique'
  if (p.quantity <= t)       return 'Faible'
  return 'Normal'
}

// ── Toast ──────────────────────────────────────────
const toastVisible = ref(false)
const errorMsg     = ref('')
let toastTimer = null

function showSuccess() {
  toastVisible.value = true
  clearTimeout(toastTimer)
  toastTimer = setTimeout(() => { toastVisible.value = false }, 2500)
}
function showError(msg) {
  errorMsg.value = msg
  clearTimeout(toastTimer)
  toastTimer = setTimeout(() => { errorMsg.value = '' }, 3500)
}

// ── Save single ────────────────────────────────────
const savingId = ref(null)

async function saveSingle(id) {
  savingId.value = id
  try {
    // Utilise l'action dédiée du store → appel API PATCH avec uniquement min_stock
    await inventoryStore.updateMinStock(id, thresholds[id])
    // Le store a mis à jour products[] → savedValues se resynchronise via le watcher
    showSuccess()
  } catch (e) {
    showError(e?.response?.data?.message ?? 'Erreur lors de la sauvegarde.')
  } finally {
    savingId.value = null
  }
}

// ── Save all ───────────────────────────────────────
const saving = ref(false)

async function saveAll() {
  const dirty = inventoryStore.products.filter(p => isDirty(p.id))
  if (!dirty.length) return
  saving.value = true
  try {
    await Promise.all(dirty.map(p => inventoryStore.updateMinStock(p.id, thresholds[p.id])))
    showSuccess()
  } catch (e) {
    showError(e?.response?.data?.message ?? 'Erreur lors de la sauvegarde.')
  } finally {
    saving.value = false
  }
}
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap');

.view { display:flex; flex-direction:column; gap:1.5rem; font-family:'DM Sans',sans-serif; position:relative; }

/* Header */
.view-header   { display:flex; align-items:flex-start; justify-content:space-between; gap:1rem; flex-wrap:wrap; }
.view-title    { font-family:'Syne',sans-serif; font-size:1.6rem; font-weight:800; color:#f1f5f9; margin:0; letter-spacing:-0.02em; }
.view-subtitle { font-size:.85rem; color:#4b5563; margin:.25rem 0 0; }

/* Button */
.btn { display:flex; align-items:center; gap:.5rem; border:none; border-radius:10px; padding:.65rem 1.1rem; font-size:.85rem; font-weight:500; font-family:'DM Sans',sans-serif; cursor:pointer; transition:opacity .2s; }
.btn:hover:not(:disabled) { opacity:.88; }
.btn:disabled { opacity:.5; cursor:not-allowed; }
.btn-primary { background:linear-gradient(135deg,#6366f1,#818cf8); color:#fff; box-shadow:0 4px 14px rgba(99,102,241,.3); }
.btn-icon { width:16px; height:16px; }

/* Toast */
.toast { display:flex; align-items:center; gap:.6rem; font-size:.83rem; padding:.65rem 1rem; border-radius:10px; font-weight:500; }
.toast--success { background:rgba(22,163,74,.15); border:1px solid rgba(74,222,128,.2); color:#4ade80; }
.toast--error   { background:rgba(239,68,68,.12); border:1px solid rgba(239,68,68,.25); color:#f87171; }
.toast-icon { width:15px; height:15px; flex-shrink:0; }
.toast-enter-active, .toast-leave-active { transition:opacity .3s, transform .3s; }
.toast-enter-from, .toast-leave-to { opacity:0; transform:translateY(-6px); }

/* Card & Table */
.card { background:rgba(255,255,255,.04); border:1px solid rgba(255,255,255,.07); border-radius:14px; overflow:hidden; }
.table-wrapper { overflow-x:auto; }
.table { width:100%; border-collapse:collapse; }
.table thead tr { border-bottom:1px solid rgba(255,255,255,.06); background:rgba(255,255,255,.02); }
.table th { padding:.8rem 1rem; font-size:.72rem; font-weight:500; color:#4b5563; text-align:left; white-space:nowrap; text-transform:uppercase; letter-spacing:.04em; }
.table th.right  { text-align:right; }
.table th.center { text-align:center; }
.table tbody tr { border-bottom:1px solid rgba(255,255,255,.04); transition:background .15s; }
.table tbody tr:hover { background:rgba(255,255,255,.03); }
.table tbody tr.row-dirty { background:rgba(99,102,241,.04); }
.table td { padding:.8rem 1rem; font-size:.85rem; color:#9ca3af; white-space:nowrap; }
.table td.bold   { color:#e2e8f0; font-weight:500; }
.table td.muted  { color:#4b5563; }
.table td.right  { text-align:right; }
.table td.center { text-align:center; }
.table td.empty  { text-align:center; color:#374151; padding:2rem; }

/* Input seuil */
.threshold-input { width:72px; background:rgba(255,255,255,.07); border:1px solid rgba(255,255,255,.1); border-radius:8px; color:#f1f5f9; padding:.35rem .55rem; font-size:.85rem; font-family:'DM Sans',sans-serif; text-align:center; outline:none; transition:border-color .2s; }
.threshold-input:focus { border-color:rgba(99,102,241,.5); }

/* Bouton sauver par ligne */
.btn-save { display:inline-flex; align-items:center; gap:.35rem; background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.1); border-radius:8px; color:#6b7280; font-size:.78rem; font-weight:500; font-family:'DM Sans',sans-serif; padding:.35rem .65rem; cursor:pointer; transition:background .2s, color .2s, border-color .2s; }
.btn-save:hover:not(:disabled) { background:rgba(255,255,255,.08); color:#9ca3af; }
.btn-save.dirty { border-color:rgba(99,102,241,.4); color:#818cf8; background:rgba(99,102,241,.08); }
.btn-save.dirty:hover:not(:disabled) { background:rgba(99,102,241,.15); }
.btn-save:disabled { opacity:.5; cursor:not-allowed; }
.btn-icon-sm { width:12px; height:12px; }

/* Badges */
.badge { display:inline-flex; align-items:center; padding:.25rem .65rem; border-radius:99px; font-size:.72rem; font-weight:600; }
.badge-success { background:rgba(22,163,74,.12);  color:#4ade80; }
.badge-warning { background:rgba(217,119,6,.12);  color:#fbbf24; }
.badge-danger  { background:rgba(239,68,68,.12);  color:#f87171; }
</style>