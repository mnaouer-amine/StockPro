<template>
  <div class="view">

    <!-- Header -->
    <div class="view-header">
      <div>
        <h2 class="view-title">Produits</h2>
        <p class="view-subtitle">{{ products.length }} produit{{ products.length > 1 ? 's' : '' }}</p>
      </div>
      <button class="btn btn-primary" @click="openAdd">
        <PlusIcon class="btn-icon" /> Ajouter
      </button>
    </div>

    <!-- Search + Filter -->
    <div class="card toolbar">
      <div class="search-wrap">
        <SearchIcon class="search-icon" />
        <input v-model="search" placeholder="Rechercher un produit…" class="search-input" />
      </div>
      <select v-model="filterCategory" class="select">
        <option value="all">Toutes les catégories</option>
        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
      </select>
    </div>

    <!-- Table -->
    <div class="card table-card">
      <div class="table-wrapper">
        <table class="table">
          <thead>
            <tr>
              <th>Produit</th>
              <th>Catégorie</th>
              <th class="right">Quantité</th>
              <th class="right">Prix unit.</th>
              <th class="right">Statut</th>
              <th class="right">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in filtered" :key="p.id">
              <td>
                <span class="product-name">{{ p.name }}</span>
                <span v-if="p.description" class="product-desc">{{ p.description }}</span>
              </td>
              <td>
                <span class="category-pill">{{ getCategoryName(p.categoryId) }}</span>
              </td>
              <td class="right bold">{{ p.quantity }}</td>
              <td class="right">{{ Number(p.price).toFixed(2) }} €</td>
              <td class="right">
                <span class="badge" :class="statusClass(p)">{{ statusText(p) }}</span>
              </td>
              <td class="right">
                <div class="actions">
                  <button class="action-btn edit-btn" title="Modifier" @click="openEdit(p)">
                    <PencilIcon />
                  </button>
                  <button class="action-btn delete-btn" title="Supprimer" @click="confirmDelete(p)">
                    <TrashIcon />
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="filtered.length === 0">
              <td colspan="6" class="empty">Aucun produit trouvé.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Modal -->
    <teleport to="body">
      <transition name="fade">
        <div v-if="dialogOpen" class="overlay" @click.self="dialogOpen = false">
          <div class="modal">
            <div class="modal-header">
              <h3 class="modal-title">{{ editingProduct ? 'Modifier le produit' : 'Nouveau produit' }}</h3>
              <button class="close-btn" @click="dialogOpen = false"><XIcon /></button>
            </div>

            <div class="modal-body">
              <div class="field">
                <label class="label">Nom *</label>
                <input v-model="form.name" class="input" placeholder="Nom du produit" />
              </div>
              <div class="field">
                <label class="label">Description</label>
                <input v-model="form.description" class="input" placeholder="Description (optionnel)" />
              </div>
              <div class="field">
                <label class="label">Catégorie *</label>
                <select v-model="form.categoryId" class="input">
                  <option disabled value="">Choisir une catégorie</option>
                  <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
              </div>
              <div class="form-row">
                <div class="field">
                  <label class="label">Quantité</label>
                  <input type="number" v-model.number="form.quantity" class="input" min="0" />
                </div>
                <div class="field">
                  <label class="label">Seuil min.</label>
                  <input type="number" v-model.number="form.minStock" class="input" min="0" />
                </div>
                <div class="field">
                  <label class="label">Prix (€)</label>
                  <input type="number" v-model.number="form.price" class="input" min="0" step="0.01" />
                </div>
              </div>
            </div>

            <div class="modal-footer">
              <button class="btn btn-ghost" @click="dialogOpen = false">Annuler</button>
              <button class="btn btn-primary" @click="handleSubmit">
                {{ editingProduct ? 'Enregistrer' : 'Ajouter' }}
              </button>
            </div>
          </div>
        </div>
      </transition>
    </teleport>

    <!-- Confirm delete -->
    <teleport to="body">
      <transition name="fade">
        <div v-if="deleteTarget" class="overlay" @click.self="deleteTarget = null">
          <div class="modal modal-sm">
            <div class="modal-header">
              <h3 class="modal-title">Supprimer le produit</h3>
              <button class="close-btn" @click="deleteTarget = null"><XIcon /></button>
            </div>
            <div class="modal-body">
              <p class="confirm-text">
                Êtes-vous sûr de vouloir supprimer <strong>{{ deleteTarget?.name }}</strong> ?
                Cette action est irréversible.
              </p>
            </div>
            <div class="modal-footer">
              <button class="btn btn-ghost" @click="deleteTarget = null">Annuler</button>
              <button class="btn btn-danger" @click="doDelete">Supprimer</button>
            </div>
          </div>
        </div>
      </transition>
    </teleport>

  </div>
</template>

<script setup>
import { ref, computed, defineComponent, h } from 'vue'

const props = defineProps({
  products:        { type: Array,    default: () => [] },
  categories:      { type: Array,    default: () => [] },
  getCategoryName: { type: Function, required: true },
  onAdd:           { type: Function, required: true },
  onUpdate:        { type: Function, required: true },
  onDelete:        { type: Function, required: true },
})

// ── Icons ──────────────────────────────────────────────
const ic = (w, paths) => defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:w, height:w, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, paths.map(([t,a]) => h(t,a))) })

const PlusIcon   = ic(16, [['line',{x1:12,y1:5,x2:12,y2:19}],['line',{x1:5,y1:12,x2:19,y2:12}]])
const SearchIcon = ic(16, [['circle',{cx:11,cy:11,r:8}],['line',{x1:21,y1:21,x2:'16.65',y2:'16.65'}]])
const PencilIcon = ic(15, [['path',{d:'M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7'}],['path',{d:'M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z'}]])
const TrashIcon  = ic(15, [['polyline',{points:'3 6 5 6 21 6'}],['path',{d:'M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2'}]])
const XIcon      = ic(16, [['line',{x1:18,y1:6,x2:6,y2:18}],['line',{x1:6,y1:6,x2:18,y2:18}]])

// ── State ──────────────────────────────────────────────
const search         = ref('')
const filterCategory = ref('all')
const dialogOpen     = ref(false)
const editingProduct = ref(null)
const deleteTarget   = ref(null)

const emptyForm = { name:'', description:'', categoryId:'', quantity:0, minStock:10, price:0 }
const form = ref({ ...emptyForm })

// ── Computed ───────────────────────────────────────────
const filtered = computed(() =>
  props.products.filter(p => {
    const q = search.value.toLowerCase()
    const matchSearch = p.name.toLowerCase().includes(q) || (p.description ?? '').toLowerCase().includes(q)
    const matchCat    = filterCategory.value === 'all' || p.categoryId === filterCategory.value
    return matchSearch && matchCat
  })
)

// ── Helpers ────────────────────────────────────────────
function statusText(p) {
  if (p.quantity <= p.minStock * 0.5) return 'Critique'
  if (p.quantity <= p.minStock)       return 'Faible'
  return 'Normal'
}
function statusClass(p) {
  if (p.quantity <= p.minStock * 0.5) return 'badge-danger'
  if (p.quantity <= p.minStock)       return 'badge-warning'
  return 'badge-success'
}

// ── Actions ────────────────────────────────────────────
function openAdd() {
  editingProduct.value = null
  form.value = { ...emptyForm }
  dialogOpen.value = true
}
function openEdit(p) {
  editingProduct.value = p
  form.value = { ...p }
  dialogOpen.value = true
}
function handleSubmit() {
  if (!form.value.name || !form.value.categoryId) return
  if (editingProduct.value) {
    props.onUpdate(editingProduct.value.id, { ...form.value })
  } else {
    props.onAdd({ ...form.value })
  }
  dialogOpen.value = false
}
function confirmDelete(p) { deleteTarget.value = p }
function doDelete() {
  props.onDelete(deleteTarget.value.id)
  deleteTarget.value = null
}
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap');

.view { display:flex; flex-direction:column; gap:1.5rem; font-family:'DM Sans',sans-serif; }

/* Header */
.view-header  { display:flex; align-items:flex-start; justify-content:space-between; gap:1rem; flex-wrap:wrap; }
.view-title   { font-family:'Syne',sans-serif; font-size:1.6rem; font-weight:800; color:#f1f5f9; margin:0; letter-spacing:-0.02em; }
.view-subtitle { font-size:.85rem; color:#4b5563; margin:.25rem 0 0; }

/* Buttons */
.btn { display:inline-flex; align-items:center; gap:.45rem; border:none; border-radius:10px; padding:.65rem 1.1rem; font-size:.85rem; font-weight:500; font-family:'DM Sans',sans-serif; cursor:pointer; transition:opacity .2s, background .2s; }
.btn:hover { opacity:.88; }
.btn-primary { background:linear-gradient(135deg,#6366f1,#818cf8); color:#fff; box-shadow:0 4px 14px rgba(99,102,241,.3); }
.btn-ghost   { background:rgba(255,255,255,.06); color:#9ca3af; border:1px solid rgba(255,255,255,.1); }
.btn-ghost:hover { background:rgba(255,255,255,.1); }
.btn-danger  { background:rgba(239,68,68,.15); color:#f87171; border:1px solid rgba(239,68,68,.25); }
.btn-danger:hover { background:rgba(239,68,68,.22); }
.btn-icon { width:15px; height:15px; }

/* Card */
.card { background:rgba(255,255,255,.04); border:1px solid rgba(255,255,255,.07); border-radius:14px; }

/* Toolbar */
.toolbar { padding:.9rem 1.1rem; display:flex; align-items:center; gap:.75rem; flex-wrap:wrap; }
.search-wrap  { position:relative; flex:1; min-width:180px; }
.search-icon  { position:absolute; left:.75rem; top:50%; transform:translateY(-50%); width:15px; height:15px; color:#4b5563; pointer-events:none; }
.search-input { width:100%; background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.1); border-radius:9px; padding:.5rem .75rem .5rem 2.2rem; color:#e2e8f0; font-size:.85rem; font-family:'DM Sans',sans-serif; outline:none; box-sizing:border-box; transition:border-color .2s; }
.search-input:focus { border-color:rgba(99,102,241,.5); }
.search-input::placeholder { color:#374151; }
.select { background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.1); border-radius:9px; color:#e2e8f0; padding:.5rem .75rem; font-size:.85rem; font-family:'DM Sans',sans-serif; outline:none; cursor:pointer; transition:border-color .2s; }
.select:focus { border-color:rgba(99,102,241,.5); }

/* Table */
.table-card    { overflow:hidden; }
.table-wrapper { overflow-x:auto; }
.table { width:100%; border-collapse:collapse; }
.table thead tr { border-bottom:1px solid rgba(255,255,255,.06); background:rgba(255,255,255,.02); }
.table th { padding:.8rem 1rem; font-size:.72rem; font-weight:500; color:#4b5563; text-align:left; white-space:nowrap; text-transform:uppercase; letter-spacing:.04em; }
.table th.right { text-align:right; }
.table tbody tr { border-bottom:1px solid rgba(255,255,255,.04); transition:background .15s; }
.table tbody tr:hover { background:rgba(255,255,255,.03); }
.table td { padding:.85rem 1rem; font-size:.85rem; color:#9ca3af; white-space:nowrap; vertical-align:middle; }
.table td.right { text-align:right; }
.table td.bold  { color:#e2e8f0; font-weight:500; }
.table td.empty { text-align:center; color:#374151; padding:2.5rem; }

.product-name { display:block; color:#e2e8f0; font-weight:500; }
.product-desc { display:block; font-size:.75rem; color:#4b5563; margin-top:2px; }

.category-pill { background:rgba(99,102,241,.12); color:#818cf8; border-radius:99px; padding:.2rem .6rem; font-size:.75rem; font-weight:500; }

/* Actions */
.actions { display:inline-flex; align-items:center; gap:.4rem; }
.action-btn { width:30px; height:30px; border-radius:7px; border:1px solid rgba(255,255,255,.08); background:rgba(255,255,255,.04); display:flex; align-items:center; justify-content:center; cursor:pointer; transition:background .2s, border-color .2s, color .2s; color:#4b5563; }
.edit-btn:hover   { background:rgba(99,102,241,.12); border-color:rgba(99,102,241,.3); color:#818cf8; }
.delete-btn:hover { background:rgba(239,68,68,.1); border-color:rgba(239,68,68,.25); color:#f87171; }

/* Badges */
.badge { display:inline-flex; align-items:center; padding:.25rem .65rem; border-radius:99px; font-size:.72rem; font-weight:600; }
.badge-success { background:rgba(22,163,74,.12);  color:#4ade80; }
.badge-warning { background:rgba(217,119,6,.12); color:#fbbf24; }
.badge-danger  { background:rgba(239,68,68,.12); color:#f87171; }

/* Modal overlay */
.overlay { position:fixed; inset:0; background:rgba(0,0,0,.65); display:flex; align-items:center; justify-content:center; z-index:100; padding:1rem; }
.modal { background:#0f1219; border:1px solid rgba(255,255,255,.1); border-radius:18px; width:100%; max-width:480px; box-shadow:0 24px 60px rgba(0,0,0,.5); overflow:hidden; }
.modal-sm { max-width:380px; }

.modal-header { display:flex; align-items:center; justify-content:space-between; padding:1.25rem 1.5rem; border-bottom:1px solid rgba(255,255,255,.07); }
.modal-title  { font-family:'Syne',sans-serif; font-size:1rem; font-weight:700; color:#f1f5f9; margin:0; }
.close-btn    { background:none; border:none; color:#4b5563; cursor:pointer; display:flex; padding:2px; border-radius:6px; transition:color .2s; }
.close-btn:hover { color:#9ca3af; }

.modal-body { padding:1.5rem; display:flex; flex-direction:column; gap:1rem; }

.field { display:flex; flex-direction:column; gap:.4rem; }
.label { font-size:.78rem; font-weight:500; color:#6b7280; letter-spacing:.02em; }
.input { background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.1); border-radius:9px; color:#f1f5f9; padding:.6rem .85rem; font-size:.875rem; font-family:'DM Sans',sans-serif; outline:none; transition:border-color .2s; width:100%; box-sizing:border-box; }
.input:focus { border-color:rgba(99,102,241,.5); box-shadow:0 0 0 3px rgba(99,102,241,.08); }
.input::placeholder { color:#374151; }

.form-row { display:grid; grid-template-columns:1fr 1fr 1fr; gap:.75rem; }

.modal-footer { display:flex; justify-content:flex-end; gap:.75rem; padding:1.1rem 1.5rem; border-top:1px solid rgba(255,255,255,.07); }

.confirm-text { font-size:.88rem; color:#9ca3af; line-height:1.6; }
.confirm-text strong { color:#f1f5f9; }

/* Transitions */
.fade-enter-active, .fade-leave-active { transition:opacity .2s; }
.fade-enter-from, .fade-leave-to { opacity:0; }
</style>