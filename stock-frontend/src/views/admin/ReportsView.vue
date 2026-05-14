# Advanced ReportsView.vue

```vue
<template>
  <div class="view">
    <!-- HEADER -->
    <div class="view-header">
      <div>
        <h2 class="view-title">Dashboard analytique du stock</h2>

      </div>

      <div class="header-actions">
        <button class="btn btn-success" @click="exportExcel">
          Export Excel
        </button>

        <button class="btn btn-danger" @click="exportPDF">
          Export PDF
        </button>
      </div>
    </div>

    <!-- FILTER -->
    <div class="card filter-bar">
      <span class="filter-label">
        Filtrer par catégorie
      </span>

      <select v-model="filterCategory" class="select">
        <option value="all">Toutes les catégories</option>

        <option
          v-for="c in categories"
          :key="c.id"
          :value="c.id"
        >
          {{ c.name }}
        </option>
      </select>
    </div>

    <!-- KPI -->
    <div class="kpi-grid">
      <div class="kpi-card">
        <h3>{{ filtered.length }}</h3>
        <p>Produits</p>
      </div>

      <div class="kpi-card">
        <h3>{{ fmt(totalValue) }} MAD</h3>
        <p>Valeur totale</p>
      </div>

      <div class="kpi-card warning">
        <h3>{{ criticalProducts.length }}</h3>
        <p>Produits critiques</p>
      </div>

      <div class="kpi-card success">
        <h3>{{ categories.length }}</h3>
        <p>Catégories</p>
      </div>
    </div>

    <!-- CHARTS GRID -->
    <div class="charts-grid">
      <!-- EVOLUTION -->
      <div class="card chart-card wide">
        <div class="chart-title">
          Évolution du stock
        </div>

        <apexchart
          type="area"
          height="350"
          :options="evolutionOptions"
          :series="evolutionSeries"
        />
      </div>

      <!-- STATUS -->
      <div class="card chart-card">
        <div class="chart-title">
          État du stock
        </div>

        <apexchart
          type="donut"
          height="350"
          :options="statusOptions"
          :series="statusSeries"
        />
      </div>

      <!-- CATEGORY -->
      <div class="card chart-card">
        <div class="chart-title">
          Répartition catégories
        </div>

        <apexchart
          type="pie"
          height="350"
          :options="categoryOptions"
          :series="categorySeries"
        />
      </div>

      <!-- TOP PRODUCTS -->
      <div class="card chart-card wide">
        <div class="chart-title">
          Top produits par valeur
        </div>

        <apexchart
          type="bar"
          height="350"
          :options="topProductsOptions"
          :series="topProductsSeries"
        />
      </div>
    </div>

    <!-- ALERTS -->
    <div class="alerts-grid">
      <div class="alert-box danger">
        ⚠ {{ criticalProducts.length }} produits critiques
      </div>

      <div class="alert-box warning">
        ⚠ {{ lowStock.length }} produits faibles
      </div>

      <div class="alert-box success">
        ✅ {{ normalProducts.length }} produits normaux
      </div>
    </div>

    <!-- TABLE -->
    <div class="card table-card" id="report-section">
      <div class="table-title">
        Détail du stock
      </div>

      <div class="table-wrapper">
        <table class="table">
          <thead>
            <tr>
              <th>Produit</th>
              <th>Catégorie</th>
              <th>Quantité</th>
              <th>Seuil</th>
              <th>Prix</th>
              <th>Valeur</th>
              <th>Statut</th>
            </tr>
          </thead>

          <tbody>
            <tr
              v-for="p in filtered"
              :key="p.id"
            >
              <td>{{ p.name }}</td>

              <td>
                {{ getCategoryName(p.categoryId) }}
              </td>

              <td>{{ p.quantity }}</td>

              <td>{{ p.minStock }}</td>

              <td>{{ p.price.toFixed(2) }} MAD</td>

              <td>
                {{ (p.quantity * p.price).toFixed(2) }} MAD
              </td>

              <td>
                <span
                  class="badge"
                  :class="statusClass(p)"
                >
                  {{ statusLabel(p) }}
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import {
  ref,
  computed
} from 'vue'
import html2canvas from 'html2canvas'
import VueApexCharts from 'vue3-apexcharts'

import * as XLSX from 'xlsx'

import jsPDF from 'jspdf'
import autoTable from 'jspdf-autotable'

const apexchart = VueApexCharts

const props = defineProps({
  products: {
    type: Array,
    default: () => []
  },

  categories: {
    type: Array,
    default: () => []
  },

  getCategoryName: {
    type: Function,
    required: true
  }
})

const filterCategory = ref('all')

const filtered = computed(() => {
  if (filterCategory.value === 'all') {
    return props.products
  }

  return props.products.filter(
    p => p.categoryId === filterCategory.value
  )
})

const totalValue = computed(() => {
  return filtered.value.reduce(
    (sum, p) => sum + (p.quantity * p.price),
    0
  )
})

const criticalProducts = computed(() => {
  return filtered.value.filter(
    p => p.quantity <= p.minStock * 0.5
  )
})

const lowStock = computed(() => {
  return filtered.value.filter(
    p => p.quantity <= p.minStock &&
    p.quantity > p.minStock * 0.5
  )
})

const normalProducts = computed(() => {
  return filtered.value.filter(
    p => p.quantity > p.minStock
  )
})

function fmt(n) {
  return n.toLocaleString('fr-FR', {
    minimumFractionDigits: 2
  })
}

function statusLabel(p) {
  if (p.quantity <= p.minStock * 0.5) {
    return 'Critique'
  }

  if (p.quantity <= p.minStock) {
    return 'Faible'
  }

  return 'Normal'
}

function statusClass(p) {
  if (p.quantity <= p.minStock * 0.5) {
    return 'badge-danger'
  }

  if (p.quantity <= p.minStock) {
    return 'badge-warning'
  }

  return 'badge-success'
}

/* EVOLUTION */
const evolutionSeries = computed(() => [
  {
    name: 'Quantité',
    data: filtered.value.map(p => p.quantity)
  },

  {
    name: 'Valeur',
    data: filtered.value.map(
      p => p.quantity * p.price
    )
  }
])

const evolutionOptions = computed(() => ({
  chart: {
    toolbar: {
      show: false
    },

    background: 'transparent'
  },

  stroke: {
    curve: 'smooth',
    width: 3
  },

  theme: {
    mode: 'dark'
  },

  xaxis: {
    categories: filtered.value.map(p => p.name)
  },

  dataLabels: {
    enabled: false
  }
}))

/* STATUS */
const statusSeries = computed(() => [
  criticalProducts.value.length,
  lowStock.value.length,
  normalProducts.value.length
])

const statusOptions = {
  labels: [
    'Critique',
    'Faible',
    'Normal'
  ],

  theme: {
    mode: 'dark'
  },

  legend: {
    position: 'bottom'
  }
}

/* CATEGORY */
const categorySeries = computed(() => {
  return props.categories.map(c => {
    return filtered.value
      .filter(p => p.categoryId === c.id)
      .reduce((sum, p) => {
        return sum + p.quantity
      }, 0)
  })
})

const categoryOptions = computed(() => ({
  labels: props.categories.map(c => c.name),

  theme: {
    mode: 'dark'
  },

  legend: {
    position: 'bottom'
  }
}))

/* TOP PRODUCTS */
const sortedProducts = computed(() => {
  return [...filtered.value]
    .sort(
      (a, b) =>
        (b.quantity * b.price) -
        (a.quantity * a.price)
    )
    .slice(0, 5)
})

const topProductsSeries = computed(() => [
  {
    name: 'Valeur',
    data: sortedProducts.value.map(
      p => p.quantity * p.price
    )
  }
])

const topProductsOptions = computed(() => ({
  chart: {
    toolbar: {
      show: false
    },

    background: 'transparent'
  },

  theme: {
    mode: 'dark'
  },

  plotOptions: {
    bar: {
      borderRadius: 8,
      horizontal: true
    }
  },

  xaxis: {
    categories: sortedProducts.value.map(p => p.name)
  },

  dataLabels: {
    enabled: false
  }
}))

/* EXPORT EXCEL */
function exportExcel() {
  const data = filtered.value.map(p => ({
    Produit: p.name,
    Catégorie: props.getCategoryName(p.categoryId),
    Quantité: p.quantity,
    Seuil: p.minStock,
    Prix: `${p.price.toFixed(2)} MAD`,
    Valeur: `${(p.quantity * p.price).toFixed(2)} MAD`,
    Statut: statusLabel(p)
  }))

  const worksheet =
    XLSX.utils.json_to_sheet(data)

  worksheet['!cols'] = [
    { wch: 30 },
    { wch: 20 },
    { wch: 12 },
    { wch: 12 },
    { wch: 15 },
    { wch: 18 },
    { wch: 15 }
  ]

  const workbook =
    XLSX.utils.book_new()

  XLSX.utils.book_append_sheet(
    workbook,
    worksheet,
    'Rapport'
  )

  XLSX.writeFile(
    workbook,
    `rapport-stock-${Date.now()}.xlsx`
  )
}

/* EXPORT PDF */
async function exportPDF() {
  const pdf = new jsPDF('p', 'mm', 'a4')

  const pageWidth = pdf.internal.pageSize.getWidth()

  // ===== HEADER =====
  pdf.setFontSize(24)
  pdf.setTextColor(30, 41, 59)

  pdf.text(
    'Rapport Analytique du Stock',
    pageWidth / 2,
    20,
    { align: 'center' }
  )

  pdf.setFontSize(11)

  pdf.text(
    `Date : ${new Date().toLocaleDateString('fr-FR')}`,
    14,
    32
  )

  // ===== KPI =====
  pdf.setFillColor(99, 102, 241)
  pdf.roundedRect(14, 40, 55, 22, 3, 3, 'F')

  pdf.setTextColor(255,255,255)

  pdf.setFontSize(10)
  pdf.text('Valeur Totale', 18, 48)

  pdf.setFontSize(16)
  pdf.text(
    `${fmt(totalValue.value)} MAD`,
    18,
    57
  )

  pdf.setFillColor(239, 68, 68)
  pdf.roundedRect(75, 40, 55, 22, 3, 3, 'F')

  pdf.setFontSize(10)
  pdf.text('Produits Critiques', 79, 48)

  pdf.setFontSize(16)
  pdf.text(
    `${criticalProducts.value.length}`,
    79,
    57
  )

  pdf.setFillColor(16, 185, 129)
  pdf.roundedRect(136, 40, 55, 22, 3, 3, 'F')

  pdf.setFontSize(10)
  pdf.text('Produits Totaux', 140, 48)

  pdf.setFontSize(16)
  pdf.text(
    `${filtered.value.length}`,
    140,
    57
  )

  // ===== CHARTS =====
  const charts = document.querySelectorAll('.apexcharts-canvas')

  let y = 75

  for (let i = 0; i < charts.length; i++) {
    const canvas =
      await html2canvas(charts[i])

    const imgData =
      canvas.toDataURL('image/png')

    if (y > 220) {
      pdf.addPage()
      y = 20
    }

    pdf.addImage(
      imgData,
      'PNG',
      15,
      y,
      180,
      70
    )

    y += 80
  }

  // ===== TABLE =====
  pdf.addPage()

  pdf.setFontSize(18)

  pdf.setTextColor(15, 23, 42)

  pdf.text(
    'Détail des Produits',
    14,
    20
  )

  autoTable(pdf, {
    startY: 30,

    theme: 'grid',

    headStyles: {
      fillColor: [99, 102, 241],
      textColor: 255,
      fontSize: 10
    },

    bodyStyles: {
      fillColor: [15, 23, 42],
      textColor: 240
    },

    alternateRowStyles: {
      fillColor: [30, 41, 59]
    },

    head: [[
      'Produit',
      'Catégorie',
      'Qté',
      'Seuil',
      'Prix',
      'Valeur',
      'Statut'
    ]],

    body: filtered.value.map(p => [
      p.name,
      props.getCategoryName(p.categoryId),
      p.quantity,
      p.minStock,
      `${p.price.toFixed(2)} MAD`,
      `${(p.quantity * p.price).toFixed(2)} MAD`,
      statusLabel(p)
    ])
  })

  // ===== FOOTER =====
  const pageCount =
    pdf.internal.getNumberOfPages()

  for (let i = 1; i <= pageCount; i++) {
    pdf.setPage(i)

    pdf.setFontSize(10)

    pdf.setTextColor(120)

    pdf.text(
      `Page ${i} / ${pageCount}`,
      pageWidth - 30,
      290
    )
  }

  pdf.save(
    `rapport-stock-${Date.now()}.pdf`
  )
}
</script>

<style scoped>
.view {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;

  padding: 1rem;

  color: #f8fafc;
}

.view-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
}

.view-title {
  font-size: 2rem;
  font-weight: 800;
}

.view-subtitle {
  color: #64748b;
}

.header-actions {
  display: flex;
  gap: 1rem;
}

.btn {
  border: none;
  border-radius: 12px;

  padding: 0.8rem 1.2rem;

  color: white;

  cursor: pointer;

  font-weight: 600;
}

.btn-success {
  background: linear-gradient(
    135deg,
    #10b981,
    #34d399
  );
}

.btn-danger {
  background: linear-gradient(
    135deg,
    #ef4444,
    #f87171
  );
}

.card {
  background: rgba(255,255,255,0.04);

  border: 1px solid rgba(255,255,255,0.06);

  border-radius: 20px;

  padding: 1rem;
}

.filter-bar {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.select {
  background: #111827;

  color: white;

  border: 1px solid rgba(255,255,255,0.1);

  border-radius: 10px;

  padding: 0.6rem 1rem;
}

.kpi-grid {
  display: grid;

  grid-template-columns: repeat(
    auto-fit,
    minmax(220px,1fr)
  );

  gap: 1rem;
}

.kpi-card {
  background: linear-gradient(
    135deg,
    rgba(99,102,241,.2),
    rgba(99,102,241,.05)
  );

  border-radius: 18px;

  padding: 1.4rem;
}

.kpi-card h3 {
  font-size: 1.8rem;
}

.kpi-card p {
  color: #94a3b8;
}

.warning {
  background: linear-gradient(
    135deg,
    rgba(245,158,11,.2),
    rgba(245,158,11,.05)
  );
}

.success {
  background: linear-gradient(
    135deg,
    rgba(16,185,129,.2),
    rgba(16,185,129,.05)
  );
}

.charts-grid {
  display: grid;

  grid-template-columns: repeat(
    auto-fit,
    minmax(350px,1fr)
  );

  gap: 1rem;
}

.chart-card {
  min-height: 420px;
}

.chart-title {
  font-size: 1rem;
  font-weight: 700;

  margin-bottom: 1rem;
}

.wide {
  grid-column: span 2;
}

.alerts-grid {
  display: grid;

  grid-template-columns: repeat(
    auto-fit,
    minmax(240px,1fr)
  );

  gap: 1rem;
}

.alert-box {
  padding: 1rem;

  border-radius: 16px;

  font-weight: 700;
}

.alert-box.danger {
  background: rgba(239,68,68,.12);

  color: #f87171;
}

.alert-box.warning {
  background: rgba(245,158,11,.12);

  color: #facc15;
}

.alert-box.success {
  background: rgba(16,185,129,.12);

  color: #34d399;
}

.table-title {
  font-size: 1rem;
  font-weight: 700;

  margin-bottom: 1rem;
}

.table-wrapper {
  overflow-x: auto;
}

.table {
  width: 100%;

  border-collapse: collapse;
}

.table th,
.table td {
  padding: 1rem;

  border-bottom: 1px solid rgba(255,255,255,.05);
}

.table th {
  color: #94a3b8;

  text-transform: uppercase;

  font-size: 0.8rem;
}

.badge {
  padding: 0.4rem 0.8rem;

  border-radius: 999px;

  font-size: 0.75rem;

  font-weight: 700;
}

.badge-success {
  background: rgba(16,185,129,.12);

  color: #34d399;
}

.badge-warning {
  background: rgba(245,158,11,.12);

  color: #facc15;
}

.badge-danger {
  background: rgba(239,68,68,.12);

  color: #f87171;
}

@media(max-width: 1000px) {
  .wide {
    grid-column: span 1;
  }
}
</style>
