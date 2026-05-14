<template>
  <span class="status-badge" :class="badge.cls">{{ badge.label }}</span>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  product: { type: Object, required: true },
})

const badge = computed(() => {
  const qty = props.product?.quantity ?? 0
  const min = props.product?.min_stock ?? props.product?.minStock ?? 0

  if (qty === 0)        return { cls: 'badge-empty',    label: 'Rupture'  }
  if (qty <= min)       return { cls: 'badge-critical', label: 'Critique' }
  if (qty <= min * 1.5) return { cls: 'badge-warning',  label: 'Faible'   }
  return                       { cls: 'badge-ok',       label: 'OK'       }
})
</script>

<style scoped>
.status-badge {
  display: inline-block;
  border-radius: 6px;
  padding: 0.2rem 0.7rem;
  font-size: 0.72rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  white-space: nowrap;
}
.badge-ok       { background: rgba(16,185,129,0.12);  color: #34d399; }
.badge-warning  { background: rgba(245,158,11,0.12);  color: #fbbf24; }
.badge-critical { background: rgba(239,68,68,0.12);   color: #f87171; }
.badge-empty    { background: rgba(107,114,128,0.15); color: #9ca3af; }
</style>
