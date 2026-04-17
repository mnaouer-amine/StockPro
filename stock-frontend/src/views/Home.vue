<template>
  <div class="home-wrapper">
    <!-- Background decoration -->
    <div class="bg-grid"></div>
    <div class="bg-blob blob-1"></div>
    <div class="bg-blob blob-2"></div>
 
    <div class="home-container">
      <!-- Header -->
      <div class="hero">
        <div class="logo-box">
          <PackageIcon class="logo-icon" />
        </div>
        <h1 class="title">StockPro</h1>
        <p class="subtitle">Sélectionnez votre profil pour accéder à la plateforme</p>
      </div>
 
      <!-- Role Cards -->
      <div class="cards-grid">
        <!-- Admin -->
        <button class="role-card card-admin" @click="selectRole('admin')">
          <div class="card-glow glow-admin"></div>
          <div class="card-inner">
            <div class="icon-wrap icon-admin">
              <ShieldIcon class="card-icon" />
            </div>
            <div class="card-body">
              <h2 class="card-title">Administrateur</h2>
              <ul class="feature-list">
                <li><span class="dot dot-admin"></span>Gérer les produits</li>
                <li><span class="dot dot-admin"></span>Gérer les catégories</li>
                <li><span class="dot dot-admin"></span>Générer des rapports</li>
                <li><span class="dot dot-admin"></span>Configurer les seuils d'alerte</li>
              </ul>
            </div>
            <div class="card-arrow">
              <ArrowRightIcon class="arrow-icon" />
            </div>
          </div>
        </button>
 
        <!-- Gestionnaire -->
        <button class="role-card card-gestionnaire" @click="selectRole('gestionnaire')">
          <div class="card-glow glow-gestionnaire"></div>
          <div class="card-inner">
            <div class="icon-wrap icon-gestionnaire">
              <ClipboardListIcon class="card-icon" />
            </div>
            <div class="card-body">
              <h2 class="card-title">Gestionnaire de stock</h2>
              <ul class="feature-list">
                <li><span class="dot dot-gestionnaire"></span>Consulter le tableau de bord</li>
                <li><span class="dot dot-gestionnaire"></span>Consulter le stock</li>
                <li><span class="dot dot-gestionnaire"></span>Mettre à jour les quantités</li>
                <li><span class="dot dot-gestionnaire"></span>Recevoir les alertes</li>
              </ul>
            </div>
            <div class="card-arrow">
              <ArrowRightIcon class="arrow-icon" />
            </div>
          </div>
        </button>
      </div>
 
      <p class="footer-note">
        Vous serez redirigé vers la page de connexion après votre sélection.
      </p>
    </div>
  </div>
</template>
 
<script setup>
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
 
// Simple inline SVG icon components
import { defineComponent, h } from 'vue'
 
const PackageIcon = defineComponent({
  render: () => h('svg', { xmlns: 'http://www.w3.org/2000/svg', width: 32, height: 32, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': 2, 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }, [
    h('path', { d: 'M16.5 9.4 7.55 4.24' }),
    h('path', { d: 'M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z' }),
    h('polyline', { points: '3.29 7 12 12 20.71 7' }),
    h('line', { x1: 12, y1: 22, x2: 12, y2: 12 })
  ])
})
 
const ShieldIcon = defineComponent({
  render: () => h('svg', { xmlns: 'http://www.w3.org/2000/svg', width: 24, height: 24, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': 2, 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }, [
    h('path', { d: 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z' })
  ])
})
 
const ClipboardListIcon = defineComponent({
  render: () => h('svg', { xmlns: 'http://www.w3.org/2000/svg', width: 24, height: 24, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': 2, 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }, [
    h('rect', { x: 8, y: 2, width: 8, height: 4, rx: 1, ry: 1 }),
    h('path', { d: 'M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2' }),
    h('path', { d: 'M12 11h4' }),
    h('path', { d: 'M12 16h4' }),
    h('path', { d: 'M8 11h.01' }),
    h('path', { d: 'M8 16h.01' })
  ])
})
 
const ArrowRightIcon = defineComponent({
  render: () => h('svg', { xmlns: 'http://www.w3.org/2000/svg', width: 20, height: 20, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', 'stroke-width': 2, 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }, [
    h('line', { x1: 5, y1: 12, x2: 19, y2: 12 }),
    h('polyline', { points: '12 5 19 12 12 19' })
  ])
})
 
const router = useRouter()
const authStore = useAuthStore()
 
function selectRole(role) {
  authStore.setSelectedRole(role)
  router.push('/login')
}
</script>
 
<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap');
 
/* ── Base ───────────────────────────────────────────── */
.home-wrapper {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #0a0d14;
  font-family: 'DM Sans', sans-serif;
  position: relative;
  overflow: hidden;
  padding: 2rem 1rem;
}
 
/* ── Background effects ─────────────────────────────── */
.bg-grid {
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px),
    linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px);
  background-size: 48px 48px;
  pointer-events: none;
}
 
.bg-blob {
  position: absolute;
  border-radius: 50%;
  filter: blur(80px);
  pointer-events: none;
  opacity: 0.25;
}
.blob-1 {
  width: 500px; height: 500px;
  background: radial-gradient(circle, #3b82f6, transparent);
  top: -150px; left: -150px;
  animation: drift 12s ease-in-out infinite alternate;
}
.blob-2 {
  width: 400px; height: 400px;
  background: radial-gradient(circle, #8b5cf6, transparent);
  bottom: -100px; right: -100px;
  animation: drift 15s ease-in-out infinite alternate-reverse;
}
 
@keyframes drift {
  from { transform: translate(0, 0) scale(1); }
  to   { transform: translate(40px, 30px) scale(1.08); }
}
 
/* ── Container ──────────────────────────────────────── */
.home-container {
  position: relative;
  z-index: 1;
  width: 100%;
  max-width: 680px;
  animation: fadeUp 0.6s ease both;
}
 
@keyframes fadeUp {
  from { opacity: 0; transform: translateY(24px); }
  to   { opacity: 1; transform: translateY(0); }
}
 
/* ── Hero ───────────────────────────────────────────── */
.hero {
  text-align: center;
  margin-bottom: 2.5rem;
}
 
.logo-box {
  width: 68px; height: 68px;
  border-radius: 18px;
  background: linear-gradient(135deg, #3b82f6, #6366f1);
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 1.25rem;
  color: #fff;
  box-shadow: 0 0 40px rgba(99,102,241,0.4);
}
 
.logo-icon { width: 32px; height: 32px; }
 
.title {
  font-family: 'Syne', sans-serif;
  font-size: 2.6rem;
  font-weight: 800;
  color: #ffffff;
  letter-spacing: -0.03em;
  margin: 0 0 0.5rem;
}
 
.subtitle {
  font-size: 0.95rem;
  color: #6b7280;
  font-weight: 300;
  margin: 0;
}
 
/* ── Cards Grid ─────────────────────────────────────── */
.cards-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1.25rem;
}
 
@media (max-width: 540px) {
  .cards-grid { grid-template-columns: 1fr; }
  .title { font-size: 2rem; }
}
 
/* ── Role Card ──────────────────────────────────────── */
.role-card {
  position: relative;
  background: rgba(255,255,255,0.04);
  border: 1px solid rgba(255,255,255,0.08);
  border-radius: 20px;
  padding: 0;
  text-align: left;
  cursor: pointer;
  overflow: hidden;
  transition: border-color 0.3s, transform 0.25s, box-shadow 0.3s;
  animation: fadeUp 0.6s ease both;
}
.role-card:nth-child(2) { animation-delay: 0.08s; }
 
.role-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 16px 48px rgba(0,0,0,0.4);
}
 
.card-admin:hover   { border-color: rgba(99,102,241,0.5); }
.card-gestionnaire:hover { border-color: rgba(16,185,129,0.5); }
 
/* ── Glow ───────────────────────────────────────────── */
.card-glow {
  position: absolute;
  top: -60px; left: -60px;
  width: 180px; height: 180px;
  border-radius: 50%;
  filter: blur(50px);
  opacity: 0;
  transition: opacity 0.4s;
  pointer-events: none;
}
.role-card:hover .card-glow { opacity: 0.25; }
.glow-admin       { background: #6366f1; }
.glow-gestionnaire { background: #10b981; }
 
/* ── Card Inner ─────────────────────────────────────── */
.card-inner {
  position: relative;
  z-index: 1;
  padding: 1.75rem 1.5rem;
  display: flex;
  flex-direction: column;
  gap: 1rem;
  height: 100%;
}
 
/* ── Icon ───────────────────────────────────────────── */
.icon-wrap {
  width: 48px; height: 48px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  transition: transform 0.3s;
}
.role-card:hover .icon-wrap { transform: scale(1.12); }
.icon-admin       { background: linear-gradient(135deg, #6366f1, #818cf8); box-shadow: 0 4px 16px rgba(99,102,241,0.35); }
.icon-gestionnaire { background: linear-gradient(135deg, #10b981, #34d399); box-shadow: 0 4px 16px rgba(16,185,129,0.35); }
.card-icon { width: 22px; height: 22px; }
 
/* ── Card Body ──────────────────────────────────────── */
.card-body { flex: 1; }
 
.card-title {
  font-family: 'Syne', sans-serif;
  font-size: 1.1rem;
  font-weight: 700;
  color: #f1f5f9;
  margin: 0 0 0.85rem;
}
 
.feature-list {
  list-style: none;
  padding: 0;
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
}
 
.feature-list li {
  font-size: 0.82rem;
  color: #6b7280;
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-weight: 400;
}
 
.dot {
  width: 5px; height: 5px;
  border-radius: 50%;
  flex-shrink: 0;
}
.dot-admin        { background: #6366f1; }
.dot-gestionnaire  { background: #10b981; }
 
/* ── Arrow ──────────────────────────────────────────── */
.card-arrow {
  display: flex;
  justify-content: flex-end;
}
.arrow-icon {
  color: #374151;
  transition: color 0.3s, transform 0.3s;
}
.card-admin:hover .arrow-icon       { color: #6366f1; transform: translateX(4px); }
.card-gestionnaire:hover .arrow-icon { color: #10b981; transform: translateX(4px); }
 
/* ── Footer note ────────────────────────────────────── */
.footer-note {
  text-align: center;
  font-size: 0.78rem;
  color: #374151;
  margin-top: 2rem;
  font-weight: 300;
}
</style>