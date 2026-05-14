<template>
  <Teleport to="body">
    <Transition name="modal">
      <div v-if="open" class="modal-overlay" @click.self="$emit('close')">
        <div class="modal-box" role="dialog" aria-modal="true">

          <!-- En-tête -->
          <div class="modal-header">
            <h3 class="modal-title">Mettre à jour la quantité</h3>
            <button class="modal-close" @click="$emit('close')"><XIcon /></button>
          </div>

          <!-- Info produit -->
          <div class="modal-product" v-if="product">
            <ProductThumb :product="product" size="lg" />
            <div>
              <p class="mp-name">{{ product.name }}</p>
              <p class="mp-cat">{{ product.category?.name ?? '—' }}</p>
            </div>
          </div>

          <!-- Stats actuelles -->
          <div class="modal-stats" v-if="product">
            <div class="ms-item">
              <p class="ms-label">Stock actuel</p>
              <p class="ms-value" :class="{ danger: isLow }">{{ product.quantity }}</p>
            </div>
            <div class="ms-sep"></div>
            <div class="ms-item">
              <p class="ms-label">Seuil minimum</p>
              <p class="ms-value">{{ minStock }}</p>
            </div>
            <div class="ms-sep"></div>
            <div class="ms-item">
              <p class="ms-label">Différence</p>
              <p class="ms-value" :class="diffClass">
                {{ diff >= 0 ? '+' : '' }}{{ diff }}
              </p>
            </div>
          </div>

          <!-- Alerte si nouveau stock sera encore critique -->
          <div v-if="willStillBeAlert && newQty > 0" class="warn-note">
            <AlertIcon />
            La nouvelle quantité sera encore en dessous du seuil minimum.
          </div>
          <div v-if="newQty === 0" class="warn-note warn-note--empty">
            <AlertIcon />
            La quantité 0 mettra ce produit en rupture totale.
          </div>

          <!-- Champ de saisie -->
          <div class="modal-field">
            <label class="modal-label">Nouvelle quantité</label>
            <div class="qty-row">
              <button
                class="qty-btn"
                @click="decrement"
                :disabled="newQty <= 0"
              >−</button>
              <input
                v-model.number="newQty"
                type="number"
                min="0"
                class="qty-input"
                @keyup.enter="save"
              />
              <button class="qty-btn" @click="newQty++">+</button>
            </div>

            <!-- Raccourcis rapides -->
            <div class="quick-btns">
              <span class="quick-label">Réapprovisionner :</span>
              <button
                v-for="preset in presets"
                :key="preset"
                class="quick-btn"
                @click="newQty = preset"
              >
                {{ preset }}
              </button>
              <button
                class="quick-btn quick-btn--min"
                @click="newQty = minStock"
                title="Remettre exactement au seuil minimum"
              >
                Min ({{ minStock }})
              </button>
            </div>
          </div>

          <!-- Erreur API -->
          <div v-if="error" class="modal-error">{{ error }}</div>

          <!-- Actions -->
          <div class="modal-actions">
            <button class="btn-cancel" @click="$emit('close')">Annuler</button>
            <button
              class="btn-confirm"
              :disabled="saving || newQty < 0"
              @click="save"
            >
              <span v-if="!saving">Confirmer</span>
              <span v-else class="dots"><span></span><span></span><span></span></span>
            </button>
          </div>

        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { ref, computed, watch, defineComponent, h } from 'vue'
import { useInventoryStore } from '../../../stores/inventoryStore'
import ProductThumb from './shared/ProductThumb.vue'

// ── Icônes ──────────────────────────────────────────────────────────────────
const XIcon     = defineComponent({ render: () => h('svg',{xmlns:'http://www.w3.org/2000/svg',width:18,height:18,viewBox:'0 0 24 24',fill:'none',stroke:'currentColor','stroke-width':2,'stroke-linecap':'round','stroke-linejoin':'round'},[h('line',{x1:18,y1:6,x2:6,y2:18}),h('line',{x1:6,y1:6,x2:18,y2:18})]) })
const AlertIcon = defineComponent({ render: () => h('svg',{xmlns:'http://www.w3.org/2000/svg',width:14,height:14,viewBox:'0 0 24 24',fill:'none',stroke:'currentColor','stroke-width':2,'stroke-linecap':'round','stroke-linejoin':'round'},[h('path',{d:'M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z'}),h('line',{x1:12,y1:9,x2:12,y2:13}),h('line',{x1:12,y1:17,x2:'12.01',y2:17})]) })

// ── Props & emits ────────────────────────────────────────────────────────────
const props = defineProps({
  product: { type: Object, default: null },
  open:    { type: Boolean, default: false },
})
const emit = defineEmits(['close', 'saved'])

// ── Store ────────────────────────────────────────────────────────────────────
const inventoryStore = useInventoryStore()

// ── État local ───────────────────────────────────────────────────────────────
const newQty  = ref(0)
const saving  = ref(false)
const error   = ref('')

// Réinitialiser quand le modal s'ouvre avec un nouveau produit
watch(() => props.product, (p) => {
  if (p) {
    newQty.value = p.quantity
    error.value  = ''
  }
}, { immediate: true })

// ── Computed ─────────────────────────────────────────────────────────────────
const minStock = computed(() =>
  props.product?.min_stock ?? props.product?.minStock ?? 0
)

const isLow = computed(() =>
  (props.product?.quantity ?? 0) <= minStock.value
)

const diff = computed(() => newQty.value - (props.product?.quantity ?? 0))

const diffClass = computed(() => {
  if (diff.value > 0) return 'pos'
  if (diff.value < 0) return 'neg'
  return ''
})

const willStillBeAlert = computed(() =>
  newQty.value > 0 && newQty.value <= minStock.value
)

// Suggestions de réapprovisionnement : x2, x5, x10 le seuil minimum
const presets = computed(() => {
  const min = minStock.value || 10
  return [min * 2, min * 5, min * 10]
})

// ── Méthodes ─────────────────────────────────────────────────────────────────
function decrement() {
  if (newQty.value > 0) newQty.value--
}

async function save() {
  if (newQty.value < 0) {
    error.value = 'La quantité ne peut pas être négative.'
    return
  }

  saving.value = true
  error.value  = ''

  try {
    await inventoryStore.updateQuantityOnly(props.product.id, newQty.value)
    emit('saved')
  } catch (e) {
    error.value = e.response?.data?.message || 'Erreur lors de la mise à jour.'
  } finally {
    saving.value = false
  }
}
</script>

<style scoped>
/* ── Overlay & transition ────────────────────────────── */
.modal-overlay {
  position: fixed; inset: 0; z-index: 500;
  background: rgba(0,0,0,0.65);
  backdrop-filter: blur(5px);
  display: flex; align-items: center; justify-content: center;
  padding: 1rem;
}

.modal-enter-active, .modal-leave-active {
  transition: opacity 0.2s ease;
}
.modal-enter-active .modal-box, .modal-leave-active .modal-box {
  transition: transform 0.2s ease, opacity 0.2s ease;
}
.modal-enter-from, .modal-leave-to { opacity: 0; }
.modal-enter-from .modal-box { transform: translateY(16px); opacity: 0; }
.modal-leave-to   .modal-box { transform: translateY(8px);  opacity: 0; }

/* ── Boîte modale ────────────────────────────────────── */
.modal-box {
  background: #12161f;
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 22px;
  width: 100%; max-width: 420px;
  padding: 1.75rem;
  display: flex; flex-direction: column; gap: 1.25rem;
  font-family: 'DM Sans', sans-serif;
}

/* ── En-tête ─────────────────────────────────────────── */
.modal-header {
  display: flex; align-items: center; justify-content: space-between;
}
.modal-title {
  font-family: 'Syne', sans-serif;
  font-size: 1.05rem; font-weight: 700; color: #f1f5f9; margin: 0;
}
.modal-close {
  background: rgba(255,255,255,0.06);
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 8px; color: #6b7280;
  padding: 0.3rem; cursor: pointer; display: flex;
  transition: color 0.2s;
}
.modal-close:hover { color: #d1d5db; }

/* ── Produit ─────────────────────────────────────────── */
.modal-product {
  display: flex; align-items: center; gap: 0.85rem;
  background: rgba(255,255,255,0.04);
  border-radius: 12px; padding: 0.85rem 1rem;
}
.mp-name { font-weight: 600; font-size: 0.9rem; color: #f1f5f9; margin: 0; }
.mp-cat  { font-size: 0.78rem; color: #6b7280; margin: 0.15rem 0 0; }

/* ── Stats actuelles ─────────────────────────────────── */
.modal-stats {
  display: flex; align-items: center;
  background: rgba(255,255,255,0.03);
  border-radius: 12px; padding: 0.75rem 0;
}
.ms-item { flex: 1; text-align: center; }
.ms-label { font-size: 0.7rem; color: #6b7280; margin: 0 0 0.25rem; text-transform: uppercase; letter-spacing: 0.04em; }
.ms-value {
  font-family: 'Syne', sans-serif;
  font-size: 1.3rem; font-weight: 700; color: #f1f5f9; margin: 0;
}
.ms-value.danger { color: #f87171; }
.ms-value.pos    { color: #34d399; }
.ms-value.neg    { color: #f87171; }
.ms-sep { width: 1px; height: 28px; background: rgba(255,255,255,0.07); }

/* ── Notes d'alerte ──────────────────────────────────── */
.warn-note {
  display: flex; align-items: center; gap: 0.5rem;
  background: rgba(245,158,11,0.08);
  border: 1px solid rgba(245,158,11,0.2);
  color: #fbbf24; border-radius: 10px;
  padding: 0.6rem 0.9rem; font-size: 0.8rem;
}
.warn-note--empty {
  background: rgba(239,68,68,0.08);
  border-color: rgba(239,68,68,0.2);
  color: #f87171;
}

/* ── Champ quantité ──────────────────────────────────── */
.modal-field { display: flex; flex-direction: column; gap: 0.75rem; }
.modal-label { font-size: 0.78rem; font-weight: 500; color: #6b7280; }

.qty-row {
  display: flex; align-items: center; gap: 0.5rem;
}
.qty-btn {
  width: 42px; height: 42px; border-radius: 10px;
  background: rgba(255,255,255,0.06);
  border: 1px solid rgba(255,255,255,0.1);
  color: #d1d5db; font-size: 1.2rem;
  cursor: pointer; display: flex; align-items: center; justify-content: center;
  flex-shrink: 0; transition: background 0.2s, color 0.2s;
}
.qty-btn:hover:not(:disabled) {
  background: rgba(16,185,129,0.12); color: #34d399;
  border-color: rgba(16,185,129,0.3);
}
.qty-btn:disabled { opacity: 0.35; cursor: not-allowed; }

.qty-input {
  flex: 1;
  background: rgba(255,255,255,0.05);
  border: 1px solid rgba(255,255,255,0.12);
  border-radius: 10px; padding: 0.65rem 0.9rem;
  color: #f1f5f9; font-size: 1.1rem;
  font-family: 'Syne', sans-serif; font-weight: 700;
  text-align: center; outline: none; transition: border-color 0.2s;
}
.qty-input:focus { border-color: rgba(16,185,129,0.5); }

/* Boutons de raccourci */
.quick-btns {
  display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;
}
.quick-label { font-size: 0.72rem; color: #6b7280; white-space: nowrap; margin-right: 0.2rem; }
.quick-btn {
  background: rgba(255,255,255,0.05);
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 7px; color: #9ca3af;
  padding: 0.25rem 0.65rem; font-size: 0.78rem;
  cursor: pointer; font-family: 'DM Sans', sans-serif;
  transition: background 0.2s, color 0.2s;
}
.quick-btn:hover { background: rgba(16,185,129,0.08); color: #34d399; border-color: rgba(16,185,129,0.3); }
.quick-btn--min  { border-color: rgba(245,158,11,0.3); color: #fbbf24; background: rgba(245,158,11,0.07); }
.quick-btn--min:hover { background: rgba(245,158,11,0.15); }

/* ── Erreur API ──────────────────────────────────────── */
.modal-error {
  background: rgba(239,68,68,0.1);
  border: 1px solid rgba(239,68,68,0.25);
  color: #fca5a5; font-size: 0.8rem;
  border-radius: 8px; padding: 0.6rem 0.85rem;
}

/* ── Actions ─────────────────────────────────────────── */
.modal-actions { display: flex; gap: 0.75rem; margin-top: 0.25rem; }

.btn-cancel {
  flex: 1;
  background: rgba(255,255,255,0.05);
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 10px; color: #9ca3af;
  padding: 0.75rem; font-size: 0.88rem;
  font-family: 'DM Sans', sans-serif; cursor: pointer;
  transition: background 0.2s;
}
.btn-cancel:hover { background: rgba(255,255,255,0.09); }

.btn-confirm {
  flex: 1;
  background: linear-gradient(135deg, #10b981, #34d399);
  border: none; border-radius: 10px; color: #fff;
  padding: 0.75rem; font-size: 0.88rem; font-weight: 600;
  font-family: 'DM Sans', sans-serif; cursor: pointer;
  box-shadow: 0 4px 14px rgba(16,185,129,0.3);
  display: flex; align-items: center; justify-content: center;
  transition: opacity 0.2s, transform 0.15s;
}
.btn-confirm:hover:not(:disabled) { opacity: 0.88; transform: translateY(-1px); }
.btn-confirm:disabled { opacity: 0.45; cursor: not-allowed; }

/* Loading dots */
.dots { display: flex; gap: 4px; align-items: center; }
.dots span {
  width: 5px; height: 5px; background: #fff;
  border-radius: 50%;
  animation: bounce 0.9s ease-in-out infinite;
}
.dots span:nth-child(2) { animation-delay: 0.15s; }
.dots span:nth-child(3) { animation-delay: 0.30s; }
@keyframes bounce {
  0%,80%,100% { transform: scale(0.7); opacity: 0.5; }
  40%         { transform: scale(1.1); opacity: 1; }
}
</style>
