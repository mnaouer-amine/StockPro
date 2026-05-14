<template>
  <div class="view">

    <!-- Header -->
    <div class="view-header">
      <div>
        <h2 class="view-title">Produits</h2>
        <p class="view-subtitle">{{ filtered.length }} / {{ products.length }} produit{{ products.length > 1 ? 's' : '' }}</p>
      </div>
      <button class="btn btn-primary" @click="openAdd">
        <PlusIcon class="btn-icon" /> Ajouter un produit
      </button>
    </div>

    <!-- Search + Filter -->
    <div class="toolbar">
      <div class="search-wrap">
        <SearchIcon class="search-icon" />
        <input v-model="search" placeholder="Rechercher un produit…" class="search-input" />
      </div>
      <select v-model="filterCategory" class="select">
        <option value="all">Toutes les catégories</option>
        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
      </select>
      <div class="view-toggle">
        <button :class="['toggle-btn', viewMode === 'grid' ? 'active' : '']" @click="viewMode = 'grid'" title="Grille">
          <GridIcon />
        </button>
        <button :class="['toggle-btn', viewMode === 'list' ? 'active' : '']" @click="viewMode = 'list'" title="Liste">
          <ListIcon />
        </button>
      </div>
    </div>

    <!-- Empty State -->
    <div v-if="filtered.length === 0" class="empty-state">
      <div class="empty-icon">📦</div>
      <p class="empty-title">Aucun produit trouvé</p>
      <p class="empty-sub">Essayez de modifier votre recherche ou ajoutez un nouveau produit.</p>
    </div>

    <!-- Cards Grid -->
    <div v-else :class="['cards-grid', viewMode === 'list' ? 'list-mode' : '']">
      <div v-for="p in filtered" :key="p.id" class="product-card" @click.stop>
        <!-- Image -->
        <div class="card-image-wrap">
          <img v-if="p.image" :src="imgUrl(p.image)" :alt="p.name" class="card-image" />
          <div v-else class="card-image-placeholder">
            <span class="placeholder-emoji">{{ getEmoji(getCategoryName(p.category_id ?? p.categoryId)) }}</span>
          </div>
          <span class="badge card-badge" :class="statusClass(p)">{{ statusText(p) }}</span>
        </div>

        <!-- Body -->
        <div class="card-body">
          <div class="card-meta">
            <span class="category-pill">{{ getCategoryName(p.category_id ?? p.categoryId) }}</span>
          </div>
          <h3 class="card-name">{{ p.name }}</h3>
          <p v-if="p.description" class="card-desc">{{ p.description }}</p>

          <div class="card-stats">
            <div class="stat">
              <span class="stat-label">Quantité</span>
              <span class="stat-value">{{ p.quantity }}</span>
            </div>
            <div class="stat-divider"></div>
            <div class="stat">
              <span class="stat-label">Seuil min.</span>
              <span class="stat-value">{{ p.min_stock ?? p.minStock }}</span>
            </div>
            <div class="stat-divider"></div>
            <div class="stat">
              <span class="stat-label">Prix</span>
              <span class="stat-value price">{{ Number(p.price).toFixed(2) }} MAD</span>
            </div>
          </div>

          <!-- Stock bar -->
          <div class="stock-bar-wrap">
            <div class="stock-bar">
              <div class="stock-fill" :class="statusClass(p)" :style="{ width: stockPct(p) + '%' }"></div>
            </div>
            <span class="stock-label">{{ stockPct(p) }}% du seuil</span>
          </div>
        </div>

        <!-- Footer actions -->
        <div class="card-footer">
          <button class="card-action edit" @click.stop="openEdit(p)">
            <PencilIcon /> Modifier
          </button>
          <button class="card-action delete" @click.stop="confirmDelete(p)">
            <TrashIcon /> Supprimer
          </button>
        </div>
      </div>
    </div>

    <!-- ── Modal Add / Edit ───────────────────────────── -->
    <teleport to="body">
      <transition name="fade">
        <div v-if="dialogOpen" class="overlay" @click.self="dialogOpen = false">
          <div class="modal">
            <div class="modal-header">
              <h3 class="modal-title">{{ editingProduct ? 'Modifier le produit' : 'Nouveau produit' }}</h3>
              <button class="close-btn" @click="dialogOpen = false"><XIcon /></button>
            </div>

            <div class="modal-body">
              <!-- Image upload -->
              <div class="field">
                <label class="label">Image du produit</label>
                <div class="image-upload-area" @click="triggerFileInput" @dragover.prevent @drop.prevent="onDrop">
                  <img v-if="imagePreview" :src="imagePreview" class="upload-preview" />
                  <div v-else class="upload-placeholder">
                    <UploadIcon />
                    <span>Cliquez ou glissez une image</span>
                    <span class="upload-hint">PNG, JPG, WEBP — max 2 Mo</span>
                  </div>
                  <button v-if="imagePreview" class="remove-image" @click.stop="removeImage"><XIcon /></button>
                </div>
                <input ref="fileInputRef" type="file" accept="image/*" class="hidden" @change="onFileChange" />
              </div>

              <div class="form-2col">
                <div class="field">
                  <label class="label">Nom *</label>
                  <input v-model="form.name" class="input" placeholder="Nom du produit" />
                </div>
                <div class="field">
                  <label class="label">Catégorie *</label>
                  <select v-model="form.categoryId" class="input">
                    <option disabled value="">Choisir une catégorie</option>
                    <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                  </select>
                </div>
              </div>

              <div class="field">
                <label class="label">Description</label>
                <input v-model="form.description" class="input" placeholder="Description (optionnel)" />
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
                  <label class="label">Prix (MAD)</label>
                  <input type="number" v-model.number="form.price" class="input" min="0" step="0.01" />
                </div>
              </div>
            </div>

            <div class="modal-footer">
              <button class="btn btn-ghost" @click="dialogOpen = false">Annuler</button>
              <button class="btn btn-primary" @click="handleSubmit" :disabled="submitting">
                <span v-if="submitting" class="spinner"></span>
                {{ editingProduct ? 'Enregistrer' : 'Ajouter' }}
              </button>
            </div>
          </div>
        </div>
      </transition>
    </teleport>

    <!-- ── Modal Confirm Delete ───────────────────────── -->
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
  // Base URL for images, e.g. 'https://yourapp.test/storage/'
  storageUrl:      { type: String,   default: '/storage/' },
})

// ── Icons ───────────────────────────────────────────────────────────────────
const ic = (w, paths) => defineComponent({
  render: () => h('svg', {
    xmlns: 'http://www.w3.org/2000/svg', width: w, height: w,
    viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor',
    'stroke-width': 2, 'stroke-linecap': 'round', 'stroke-linejoin': 'round'
  }, paths.map(([t, a]) => h(t, a)))
})

const PlusIcon   = ic(16, [['line',{x1:12,y1:5,x2:12,y2:19}],['line',{x1:5,y1:12,x2:19,y2:12}]])
const SearchIcon = ic(16, [['circle',{cx:11,cy:11,r:8}],['line',{x1:21,y1:21,x2:'16.65',y2:'16.65'}]])
const PencilIcon = ic(14, [['path',{d:'M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7'}],['path',{d:'M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z'}]])
const TrashIcon  = ic(14, [['polyline',{points:'3 6 5 6 21 6'}],['path',{d:'M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2'}]])
const XIcon      = ic(16, [['line',{x1:18,y1:6,x2:6,y2:18}],['line',{x1:6,y1:6,x2:18,y2:18}]])
const UploadIcon = ic(28, [['polyline',{points:'16 16 12 12 8 16'}],['line',{x1:12,y1:12,x2:12,y2:21}],['path',{d:'M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3'}]])
const GridIcon   = ic(16, [['rect',{x:3,y:3,width:7,height:7}],['rect',{x:14,y:3,width:7,height:7}],['rect',{x:14,y:14,width:7,height:7}],['rect',{x:3,y:14,width:7,height:7}]])
const ListIcon   = ic(16, [['line',{x1:8,y1:6,x2:21,y2:6}],['line',{x1:8,y1:12,x2:21,y2:12}],['line',{x1:8,y1:18,x2:21,y2:18}],['line',{x1:3,y1:6,x2:'3.01',y2:6}],['line',{x1:3,y1:12,x2:'3.01',y2:12}],['line',{x1:3,y1:18,x2:'3.01',y2:18}]])

// ── State ───────────────────────────────────────────────────────────────────
const search         = ref('')
const filterCategory = ref('all')
const viewMode       = ref('grid')
const dialogOpen     = ref(false)
const editingProduct = ref(null)
const deleteTarget   = ref(null)
const submitting     = ref(false)
const fileInputRef   = ref(null)
const imagePreview   = ref(null)
const imageFile      = ref(null)

const emptyForm = { name: '', description: '', categoryId: '', quantity: 0, minStock: 10, price: 0 }
const form = ref({ ...emptyForm })

// ── Computed ────────────────────────────────────────────────────────────────
const filtered = computed(() =>
  props.products.filter(p => {
    const q = search.value.toLowerCase()
    const matchSearch = p.name.toLowerCase().includes(q) || (p.description ?? '').toLowerCase().includes(q)
    const catId = p.category_id ?? p.categoryId
    const matchCat = filterCategory.value === 'all' || catId === filterCategory.value
    return matchSearch && matchCat
  })
)

// ── Helpers ─────────────────────────────────────────────────────────────────
function imgUrl(path) {
  if (!path) return null
  if (path.startsWith('http') || path.startsWith('blob') || path.startsWith('data:')) return path
  // Corrige le double préfixe "products/products/" si présent en base
  const clean = path
    .replace(/^\/+/, '')
    .replace(/^storage\//, '')
    .replace(/^products\/products\//, 'products/')
  // URL relative : Vite proxy redirige /storage/* → localhost:8000 en dev
  return `http://localhost:8000/storage/${clean}`
}

// Normalise les deux conventions de nommage (snake_case API ↔ camelCase Vue)
function minStock(p) { return p.min_stock ?? p.minStock ?? 0 }

function stockPct(p) {
  const ms = minStock(p)
  if (!ms) return 100
  return Math.min(Math.round((p.quantity / (ms * 2)) * 100), 100)
}

function statusText(p) {
  const ms = minStock(p)
  if (p.quantity <= ms * 0.5) return 'Critique'
  if (p.quantity <= ms)       return 'Faible'
  return 'Normal'
}
function statusClass(p) {
  const ms = minStock(p)
  if (p.quantity <= ms * 0.5) return 'badge-danger'
  if (p.quantity <= ms)       return 'badge-warning'
  return 'badge-success'
}

const emojiMap = {
  'électronique': '💻', 'electronique': '💻',
  'alimentaire': '🛒', 'nourriture': '🍎',
  'vêtements': '👕', 'vetements': '👕',
  'mobilier': '🪑', 'meuble': '🪑',
  'sport': '⚽', 'cosmétique': '💄',
  'jouet': '🧸', 'livre': '📚',
  'outil': '🔧', 'médical': '💊',
}
function getEmoji(categoryName) {
  if (!categoryName) return '📦'
  const lower = categoryName.toLowerCase()
  for (const [key, emoji] of Object.entries(emojiMap)) {
    if (lower.includes(key)) return emoji
  }
  return '📦'
}

// ── Image handling ───────────────────────────────────────────────────────────
function triggerFileInput() { fileInputRef.value?.click() }

function onFileChange(e) {
  const file = e.target.files[0]
  if (file) setImageFile(file)
}

function onDrop(e) {
  const file = e.dataTransfer.files[0]
  if (file && file.type.startsWith('image/')) setImageFile(file)
}

function setImageFile(file) {
  imageFile.value = file
  const reader = new FileReader()
  reader.onload = (e) => { imagePreview.value = e.target.result }
  reader.readAsDataURL(file)
}

function removeImage() {
  imageFile.value = null
  imagePreview.value = null
  if (fileInputRef.value) fileInputRef.value.value = ''
}

// ── Actions ──────────────────────────────────────────────────────────────────
function openAdd() {
  editingProduct.value = null
  form.value = { ...emptyForm }
  removeImage()
  dialogOpen.value = true
}

function openEdit(p) {
  editingProduct.value = p
  // Normalise snake_case (API) → camelCase (form)
  form.value = {
    name:        p.name,
    description: p.description ?? '',
    categoryId:  p.category_id ?? p.categoryId,
    quantity:    p.quantity,
    minStock:    p.min_stock ?? p.minStock,
    price:       p.price,
  }
  imagePreview.value = p.image ? imgUrl(p.image) : null
  imageFile.value = null
  dialogOpen.value = true
}

async function handleSubmit() {
  if (!form.value.name || !form.value.categoryId) return

  submitting.value = true
  try {
    // Build FormData so image can be sent as multipart
    const fd = new FormData()
    fd.append('name',        form.value.name)
    fd.append('description', form.value.description ?? '')
    fd.append('category_id', form.value.categoryId)
    fd.append('quantity',    form.value.quantity)
    fd.append('min_stock',   form.value.minStock)
    fd.append('price',       form.value.price)
    if (imageFile.value) {
      fd.append('image', imageFile.value)
    }

    if (editingProduct.value) {
      fd.append('_method', 'PUT')  
      await props.onUpdate(editingProduct.value.id, fd)
    } else {
      await props.onAdd(fd)
    }
    dialogOpen.value = false
  } finally {
    submitting.value = false
  }
}

function confirmDelete(p) { deleteTarget.value = p }
function doDelete() {
  props.onDelete(deleteTarget.value.id)
  deleteTarget.value = null
}
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;1,400&display=swap');

/* ── Base ───────────────────────────────────────────────────────────────── */
.view { display:flex; flex-direction:column; gap:1.5rem; font-family:'DM Sans',sans-serif; }

/* ── Header ─────────────────────────────────────────────────────────────── */
.view-header  { display:flex; align-items:flex-start; justify-content:space-between; gap:1rem; flex-wrap:wrap; }
.view-title   { font-family:'Syne',sans-serif; font-size:1.7rem; font-weight:800; color:#f1f5f9; margin:0; letter-spacing:-0.03em; }
.view-subtitle { font-size:.82rem; color:#4b5563; margin:.25rem 0 0; }

/* ── Toolbar ────────────────────────────────────────────────────────────── */
.toolbar { display:flex; align-items:center; gap:.75rem; flex-wrap:wrap; }
.search-wrap  { position:relative; flex:1; min-width:200px; }
.search-icon  { position:absolute; left:.75rem; top:50%; transform:translateY(-50%); width:15px; height:15px; color:#4b5563; pointer-events:none; }
.search-input { width:100%; background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.09); border-radius:10px; padding:.55rem .75rem .55rem 2.2rem; color:#e2e8f0; font-size:.85rem; font-family:'DM Sans',sans-serif; outline:none; box-sizing:border-box; transition:border-color .2s; }
.search-input:focus { border-color:rgba(99,102,241,.5); }
.search-input::placeholder { color:#374151; }
.select { background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.09); border-radius:10px; color:#e2e8f0; padding:.55rem .85rem; font-size:.85rem; font-family:'DM Sans',sans-serif; outline:none; cursor:pointer; transition:border-color .2s; }
.select:focus { border-color:rgba(99,102,241,.5); }
.select option {
  background-color: #1f2937;
  color: #e5e7eb;
}

.view-toggle { display:flex; background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.09); border-radius:10px; overflow:hidden; }
.toggle-btn  { background:none; border:none; color:#4b5563; padding:.5rem .7rem; cursor:pointer; display:flex; align-items:center; transition:background .2s,color .2s; }
.toggle-btn.active { background:rgba(99,102,241,.2); color:#818cf8; }
.toggle-btn:hover:not(.active) { background:rgba(255,255,255,.06); color:#9ca3af; }

/* ── Buttons ────────────────────────────────────────────────────────────── */
.btn { display:inline-flex; align-items:center; gap:.45rem; border:none; border-radius:10px; padding:.65rem 1.2rem; font-size:.85rem; font-weight:500; font-family:'DM Sans',sans-serif; cursor:pointer; transition:opacity .2s, box-shadow .2s; }
.btn:hover { opacity:.88; }
.btn:disabled { opacity:.5; cursor:not-allowed; }
.btn-primary { background:linear-gradient(135deg,#6366f1,#818cf8); color:#fff; box-shadow:0 4px 16px rgba(99,102,241,.3); }
.btn-ghost   { background:rgba(255,255,255,.06); color:#9ca3af; border:1px solid rgba(255,255,255,.1); }
.btn-ghost:hover { background:rgba(255,255,255,.1); }
.btn-danger  { background:rgba(239,68,68,.15); color:#f87171; border:1px solid rgba(239,68,68,.25); }
.btn-danger:hover { background:rgba(239,68,68,.22); }
.btn-icon { width:15px; height:15px; }

/* ── Empty state ────────────────────────────────────────────────────────── */
.empty-state { display:flex; flex-direction:column; align-items:center; justify-content:center; padding:5rem 2rem; gap:.75rem; }
.empty-icon  { font-size:3.5rem; line-height:1; }
.empty-title { font-family:'Syne',sans-serif; font-size:1.1rem; font-weight:700; color:#e2e8f0; margin:0; }
.empty-sub   { font-size:.85rem; color:#4b5563; margin:0; text-align:center; max-width:300px; }

/* ── Cards Grid ─────────────────────────────────────────────────────────── */
.cards-grid {
  display:grid;
  grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
  gap:1.25rem;
}
.cards-grid.list-mode {
  grid-template-columns: 1fr;
}

/* ── Product Card ───────────────────────────────────────────────────────── */
.product-card {
  background:rgba(255,255,255,.04);
  border:1px solid rgba(255,255,255,.08);
  border-radius:18px;
  overflow:hidden;
  display:flex;
  flex-direction:column;
  transition:transform .2s ease, box-shadow .2s ease, border-color .2s;
  cursor:default;
}
.product-card:hover {
  transform:translateY(-3px);
  box-shadow:0 16px 40px rgba(0,0,0,.35);
  border-color:rgba(99,102,241,.25);
}

/* List mode card */
.list-mode .product-card {
  flex-direction:row;
  align-items:stretch;
}
.list-mode .card-image-wrap {
  width:120px;
  min-width:120px;
  height:auto;
  border-radius:0;
  border-right:1px solid rgba(255,255,255,.07);
}
.list-mode .card-body {
  flex:1;
  display:flex;
  flex-direction:column;
  justify-content:center;
}
.list-mode .card-footer {
  border-top:none;
  border-left:1px solid rgba(255,255,255,.07);
  flex-direction:column;
  justify-content:center;
  padding:.75rem;
  gap:.5rem;
  min-width:140px;
}

/* Image area */
.card-image-wrap {
  position:relative;
  height:180px;
  overflow:hidden;
  background:rgba(255,255,255,.03);
  flex-shrink:0;
}
.card-image {
  width:100%;
  height:100%;
  object-fit:cover;
  transition:transform .35s ease;
}
.product-card:hover .card-image { transform:scale(1.04); }

.card-image-placeholder {
  width:100%;
  height:100%;
  display:flex;
  align-items:center;
  justify-content:center;
  background:linear-gradient(135deg, rgba(99,102,241,.08), rgba(139,92,246,.06));
}
.placeholder-emoji { font-size:3.5rem; line-height:1; filter:drop-shadow(0 2px 8px rgba(0,0,0,.3)); }

/* Badge on card */
.card-badge {
  position:absolute;
  top:.75rem;
  right:.75rem;
  backdrop-filter:blur(8px);
}

/* Body */
.card-body { padding:1.1rem 1.1rem .85rem; display:flex; flex-direction:column; gap:.5rem; flex:1; }
.card-meta { display:flex; align-items:center; gap:.5rem; }
.card-name { font-family:'Syne',sans-serif; font-size:1rem; font-weight:700; color:#f1f5f9; margin:0; line-height:1.3; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.card-desc { font-size:.78rem; color:#4b5563; margin:0; line-height:1.5; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }

/* Stats */
.card-stats { display:flex; align-items:center; gap:.5rem; margin-top:.25rem; }
.stat { display:flex; flex-direction:column; gap:.15rem; flex:1; }
.stat-label { font-size:.68rem; color:#4b5563; text-transform:uppercase; letter-spacing:.05em; font-weight:500; }
.stat-value { font-size:.9rem; font-weight:600; color:#e2e8f0; }
.stat-value.price { color:#818cf8; }
.stat-divider { width:1px; height:28px; background:rgba(255,255,255,.07); }

/* Stock bar */
.stock-bar-wrap { display:flex; align-items:center; gap:.6rem; margin-top:.2rem; }
.stock-bar  { flex:1; height:4px; background:rgba(255,255,255,.07); border-radius:99px; overflow:hidden; }
.stock-fill { height:100%; border-radius:99px; transition:width .4s ease; }
.stock-fill.badge-success { background:linear-gradient(90deg,#16a34a,#4ade80); }
.stock-fill.badge-warning { background:linear-gradient(90deg,#d97706,#fbbf24); }
.stock-fill.badge-danger  { background:linear-gradient(90deg,#dc2626,#f87171); }
.stock-label { font-size:.7rem; color:#4b5563; white-space:nowrap; }

/* Footer */
.card-footer {
  display:flex;
  border-top:1px solid rgba(255,255,255,.06);
  overflow:hidden;
}
.card-action {
  flex:1;
  display:flex;
  align-items:center;
  justify-content:center;
  gap:.4rem;
  padding:.7rem;
  background:none;
  border:none;
  font-size:.78rem;
  font-weight:500;
  font-family:'DM Sans',sans-serif;
  cursor:pointer;
  transition:background .2s, color .2s;
  color:#4b5563;
}
.card-action.edit  { border-right:1px solid rgba(255,255,255,.06); }
.card-action.edit:hover   { background:rgba(99,102,241,.1); color:#818cf8; }
.card-action.delete:hover { background:rgba(239,68,68,.08); color:#f87171; }

/* Badges */
.category-pill { background:rgba(99,102,241,.12); color:#818cf8; border-radius:99px; padding:.18rem .55rem; font-size:.72rem; font-weight:500; }
.badge { display:inline-flex; align-items:center; padding:.25rem .65rem; border-radius:99px; font-size:.7rem; font-weight:600; }
.badge-success { background:rgba(22,163,74,.18); color:#4ade80; }
.badge-warning { background:rgba(217,119,6,.18); color:#fbbf24; }
.badge-danger  { background:rgba(239,68,68,.18); color:#f87171; }

/* ── Modal ──────────────────────────────────────────────────────────────── */
.overlay { position:fixed; inset:0; background:rgba(0,0,0,.7); display:flex; align-items:center; justify-content:center; z-index:100; padding:1rem; backdrop-filter:blur(4px); }
.modal { background:#0d1117; border:1px solid rgba(255,255,255,.1); border-radius:20px; width:100%; max-width:520px; box-shadow:0 32px 72px rgba(0,0,0,.6); overflow:hidden; max-height:90vh; display:flex; flex-direction:column; }
.modal-sm { max-width:380px; }

.modal-header { display:flex; align-items:center; justify-content:space-between; padding:1.25rem 1.5rem; border-bottom:1px solid rgba(255,255,255,.07); flex-shrink:0; }
.modal-title  { font-family:'Syne',sans-serif; font-size:1rem; font-weight:800; color:#f1f5f9; margin:0; }
.close-btn    { background:none; border:none; color:#4b5563; cursor:pointer; display:flex; padding:3px; border-radius:7px; transition:color .2s, background .2s; }
.close-btn:hover { color:#9ca3af; background:rgba(255,255,255,.06); }

.modal-body { padding:1.5rem; display:flex; flex-direction:column; gap:1rem; overflow-y:auto; flex:1; }
.modal-footer { display:flex; justify-content:flex-end; gap:.75rem; padding:1.1rem 1.5rem; border-top:1px solid rgba(255,255,255,.07); flex-shrink:0; }

/* Form fields */
.field { display:flex; flex-direction:column; gap:.4rem; }
.label { font-size:.76rem; font-weight:500; color:#6b7280; letter-spacing:.03em; text-transform:uppercase; }
.input { background:rgba(255,255,255,.06); border:1px solid rgba(255,255,255,.1); border-radius:10px; color:#f1f5f9; padding:.6rem .9rem; font-size:.875rem; font-family:'DM Sans',sans-serif; outline:none; transition:border-color .2s, box-shadow .2s; width:100%; box-sizing:border-box; }
.input:focus { border-color:rgba(99,102,241,.5); box-shadow:0 0 0 3px rgba(99,102,241,.08); }
.input::placeholder { color:#374151; }
.form-2col { display:grid; grid-template-columns:1fr 1fr; gap:.75rem; }
.form-row  { display:grid; grid-template-columns:1fr 1fr 1fr; gap:.75rem; }
/* FIX DARK MODE SELECT */

.input option {
  background-color: #111827;
  color: #f1f5f9;
}

/* Pour certains navigateurs */
.input optgroup {
  background-color: #111827;
  color: #f1f5f9;
}

/* Style moderne select */
select.input {
  appearance: none;
  -webkit-appearance: none;
  -moz-appearance: none;

  cursor: pointer;

  background-image:
    linear-gradient(45deg, transparent 50%, #94a3b8 50%),
    linear-gradient(135deg, #94a3b8 50%, transparent 50%);

  background-position:
    calc(100% - 18px) calc(1em + 2px),
    calc(100% - 13px) calc(1em + 2px);

  background-size: 5px 5px, 5px 5px;
  background-repeat: no-repeat;
}
/* Image upload */
.image-upload-area {
  position:relative;
  border:2px dashed rgba(99,102,241,.3);
  border-radius:14px;
  cursor:pointer;
  transition:border-color .2s, background .2s;
  overflow:hidden;
  min-height:140px;
  display:flex;
  align-items:center;
  justify-content:center;
}
.image-upload-area:hover { border-color:rgba(99,102,241,.6); background:rgba(99,102,241,.04); }

.upload-placeholder {
  display:flex;
  flex-direction:column;
  align-items:center;
  gap:.5rem;
  padding:2rem;
  color:#4b5563;
  font-size:.85rem;
  text-align:center;
  pointer-events:none;
}
.upload-placeholder svg { color:#6366f1; opacity:.7; }
.upload-hint { font-size:.72rem; color:#374151; }

.upload-preview {
  width:100%;
  height:160px;
  object-fit:cover;
  display:block;
}
.remove-image {
  position:absolute;
  top:.5rem;
  right:.5rem;
  background:rgba(0,0,0,.7);
  border:1px solid rgba(255,255,255,.15);
  border-radius:7px;
  color:#e2e8f0;
  display:flex;
  align-items:center;
  justify-content:center;
  width:28px;
  height:28px;
  cursor:pointer;
  transition:background .2s;
}
.remove-image:hover { background:rgba(239,68,68,.5); }

.hidden { display:none; }

/* Spinner */
.spinner {
  width:14px; height:14px;
  border:2px solid rgba(255,255,255,.3);
  border-top-color:#fff;
  border-radius:50%;
  animation:spin .7s linear infinite;
  display:inline-block;
}
@keyframes spin { to { transform:rotate(360deg); } }

.confirm-text { font-size:.88rem; color:#9ca3af; line-height:1.6; }
.confirm-text strong { color:#f1f5f9; }

/* ── Transitions ────────────────────────────────────────────────────────── */
.fade-enter-active, .fade-leave-active { transition:opacity .2s; }
.fade-enter-from, .fade-leave-to { opacity:0; }

/* ── Responsive ─────────────────────────────────────────────────────────── */
@media (max-width: 640px) {
  .cards-grid { grid-template-columns:1fr; }
  .form-2col  { grid-template-columns:1fr; }
  .form-row   { grid-template-columns:1fr 1fr; }
}
</style>