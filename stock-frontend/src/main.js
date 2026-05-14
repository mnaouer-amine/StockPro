import { createApp } from 'vue'
import { createPinia } from 'pinia'

import VueApexCharts from 'vue3-apexcharts'

import App from './App.vue'
import router from './router'

const app = createApp(App)

app.component('apexchart', VueApexCharts)

app.use(createPinia())
app.use(router)

app.mount('#app')
