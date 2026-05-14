<template>
  <div class="p-thumb" :class="[`p-thumb--${size}`]">
    <img
      v-if="product?.image"
      :src="imageUrl(product.image)"
      :alt="product?.name"
      loading="lazy"
    />
    <svg
      v-else
      xmlns="http://www.w3.org/2000/svg"
      :width="iconSize"
      :height="iconSize"
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      stroke-width="2"
      stroke-linecap="round"
      stroke-linejoin="round"
      class="placeholder-icon"
    >
      <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z" />
      <polyline points="3.29 7 12 12 20.71 7" />
      <line x1="12" y1="22" x2="12" y2="12" />
    </svg>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  product: { type: Object, default: null },
  // 'sm' | 'md' | 'lg'
  size:    { type: String, default: 'md' },
})

const iconSize = computed(() => ({
  sm: 14, md: 16, lg: 20,
}[props.size] ?? 16))

function imageUrl(path) {
  return `http://localhost:8000/storage/${path}`
}
</script>

<style scoped>
.p-thumb {
  border-radius: 8px;
  overflow: hidden;
  flex-shrink: 0;
  background: rgba(255,255,255,0.06);
  display: flex; align-items: center; justify-content: center;
}
.p-thumb img { width: 100%; height: 100%; object-fit: cover; }

.placeholder-icon { color: #4b5563; }

/* Tailles */
.p-thumb--sm { width: 28px; height: 28px; border-radius: 6px; }
.p-thumb--md { width: 36px; height: 36px; border-radius: 8px; }
.p-thumb--lg { width: 48px; height: 48px; border-radius: 10px; }
</style>
