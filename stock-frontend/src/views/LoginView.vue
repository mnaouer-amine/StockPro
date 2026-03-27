
Copier

<template>
  <div class="login-page">
    <!-- Animated background orbs -->
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>
 
    <!-- Grid overlay -->
    <div class="grid-overlay"></div>
 
    <div class="login-wrapper" :class="{ mounted: isMounted }">
      <!-- Logo / Brand -->
      <div class="brand">
        <div class="brand-icon">
          <svg width="28" height="28" viewBox="0 0 28 28" fill="none">
            <rect x="2" y="2" width="10" height="10" rx="2" fill="currentColor" opacity="0.9"/>
            <rect x="16" y="2" width="10" height="10" rx="2" fill="currentColor" opacity="0.5"/>
            <rect x="2" y="16" width="10" height="10" rx="2" fill="currentColor" opacity="0.5"/>
            <rect x="16" y="16" width="10" height="10" rx="2" fill="currentColor" opacity="0.9"/>
          </svg>
        </div>
        <span class="brand-name">StockPro</span>
      </div>
 
      <!-- Card -->
      <div class="card">
        <div class="card-header">
          <h1>Bon retour</h1>
          <p>Connectez-vous à votre espace de gestion</p>
        </div>
 
        <form @submit.prevent="submit" class="form" novalidate>
          <!-- Email field -->
          <div class="field" :class="{ focused: focusedField === 'email', filled: email, error: champsErreur.email }">
            <label>Adresse email</label>
            <div class="input-wrapper">
              <svg class="field-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                <polyline points="22,6 12,13 2,6"/>
              </svg>
              <input
                v-model="email"
                type="email"
                placeholder="admin@exemple.com"
                autocomplete="email"
                @focus="focusedField = 'email'"
                @blur="focusedField = ''"
              />
            </div>
            <span class="field-error" v-if="champsErreur.email">{{ champsErreur.email }}</span>
          </div>
 
          <!-- Password field -->
          <div class="field" :class="{ focused: focusedField === 'mdp', filled: mot_de_passe, error: champsErreur.mdp }">
            <label>Mot de passe</label>
            <div class="input-wrapper">
              <svg class="field-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
              </svg>
              <input
                v-model="mot_de_passe"
                :type="showPassword ? 'text' : 'password'"
                placeholder="••••••••"
                autocomplete="current-password"
                @focus="focusedField = 'mdp'"
                @blur="focusedField = ''"
              />
              <button type="button" class="toggle-password" @click="showPassword = !showPassword" tabindex="-1">
                <svg v-if="!showPassword" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                  <circle cx="12" cy="12" r="3"/>
                </svg>
                <svg v-else width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                  <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                  <line x1="1" y1="1" x2="23" y2="23"/>
                </svg>
              </button>
            </div>
            <span class="field-error" v-if="champsErreur.mdp">{{ champsErreur.mdp }}</span>
          </div>
 
          <!-- Global error -->
          <div class="alert-error" v-if="erreur" :class="{ visible: erreur }">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            {{ erreur }}
          </div>
 
          <!-- Submit button -->
          <button type="submit" class="btn-submit" :class="{ loading: chargement }" :disabled="chargement">
            <span class="btn-text">
              <svg v-if="!chargement" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                <polyline points="10 17 15 12 10 7"/>
                <line x1="15" y1="12" x2="3" y2="12"/>
              </svg>
              {{ chargement ? 'Connexion en cours...' : 'Se connecter' }}
            </span>
            <div class="btn-shine"></div>
          </button>
        </form>
 
        <div class="card-footer">
          <span>Plateforme de gestion de stock · EMSI 2025/2026</span>
        </div>
      </div>
    </div>
  </div>
</template>
 
<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
 
const email       = ref('')
const mot_de_passe = ref('')
const erreur      = ref('')
const chargement  = ref(false)
const focusedField = ref('')
const showPassword = ref(false)
const isMounted   = ref(false)
const champsErreur = ref({ email: '', mdp: '' })
 
const auth   = useAuthStore()
const router = useRouter()
 
onMounted(() => {
  setTimeout(() => { isMounted.value = true }, 50)
})
 
function valider() {
  champsErreur.value = { email: '', mdp: '' }
  let ok = true
  if (!email.value) {
    champsErreur.value.email = 'L\'email est requis'
    ok = false
  } else if (!/\S+@\S+\.\S+/.test(email.value)) {
    champsErreur.value.email = 'Format d\'email invalide'
    ok = false
  }
  if (!mot_de_passe.value) {
    champsErreur.value.mdp = 'Le mot de passe est requis'
    ok = false
  }
  return ok
}
 
async function submit() {
  erreur.value = ''
  if (!valider()) return
  chargement.value = true
  try {
    await auth.login(email.value, mot_de_passe.value)
    router.push('/dashboard')
  } catch (e) {
    erreur.value = 'Email ou mot de passe incorrect'
  } finally {
    chargement.value = false
  }
}
</script>
 
<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700&family=DM+Sans:wght@300;400;500&display=swap');
 
/* ── Reset & base ── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
 
/* ── Page ── */
.login-page {
  min-height: 100vh;
  background: #080b12;
  display: flex;
  align-items: center;
  justify-content: center;
  font-family: 'DM Sans', sans-serif;
  position: relative;
  overflow: hidden;
}
 
/* ── Animated orbs ── */
.orb {
  position: absolute;
  border-radius: 50%;
  filter: blur(80px);
  animation: float 8s ease-in-out infinite;
  pointer-events: none;
}
.orb-1 {
  width: 500px; height: 500px;
  background: radial-gradient(circle, rgba(99,102,241,0.18) 0%, transparent 70%);
  top: -150px; left: -100px;
  animation-delay: 0s;
}
.orb-2 {
  width: 400px; height: 400px;
  background: radial-gradient(circle, rgba(16,185,129,0.12) 0%, transparent 70%);
  bottom: -100px; right: -80px;
  animation-delay: -3s;
}
.orb-3 {
  width: 300px; height: 300px;
  background: radial-gradient(circle, rgba(245,158,11,0.08) 0%, transparent 70%);
  top: 50%; left: 50%;
  transform: translate(-50%, -50%);
  animation-delay: -5s;
}
@keyframes float {
  0%, 100% { transform: translate(0, 0) scale(1); }
  33%       { transform: translate(20px, -30px) scale(1.05); }
  66%       { transform: translate(-15px, 20px) scale(0.95); }
}
 
/* ── Grid overlay ── */
.grid-overlay {
  position: absolute; inset: 0;
  background-image:
    linear-gradient(rgba(255,255,255,0.02) 1px, transparent 1px),
    linear-gradient(90deg, rgba(255,255,255,0.02) 1px, transparent 1px);
  background-size: 40px 40px;
  pointer-events: none;
}
 
/* ── Wrapper (entry animation) ── */
.login-wrapper {
  position: relative; z-index: 10;
  display: flex; flex-direction: column;
  align-items: center; gap: 24px;
  width: 100%; max-width: 420px;
  padding: 24px;
  opacity: 0;
  transform: translateY(24px);
  transition: opacity 0.6s ease, transform 0.6s ease;
}
.login-wrapper.mounted {
  opacity: 1;
  transform: translateY(0);
}
 
/* ── Brand ── */
.brand {
  display: flex; align-items: center; gap: 10px;
  color: #fff;
  animation: fadeDown 0.5s ease 0.1s both;
}
.brand-icon {
  width: 44px; height: 44px;
  background: linear-gradient(135deg, #6366f1, #4f46e5);
  border-radius: 12px;
  display: flex; align-items: center; justify-content: center;
  color: #fff;
  box-shadow: 0 0 30px rgba(99,102,241,0.4);
}
.brand-name {
  font-family: 'Syne', sans-serif;
  font-size: 20px; font-weight: 700;
  letter-spacing: -0.5px;
  color: #fff;
}
 
/* ── Card ── */
.card {
  width: 100%;
  background: rgba(255,255,255,0.03);
  border: 1px solid rgba(255,255,255,0.08);
  border-radius: 20px;
  padding: 36px 32px 28px;
  backdrop-filter: blur(20px);
  animation: fadeUp 0.6s ease 0.2s both;
}
 
/* ── Card header ── */
.card-header {
  margin-bottom: 28px;
}
.card-header h1 {
  font-family: 'Syne', sans-serif;
  font-size: 26px; font-weight: 700;
  color: #fff;
  letter-spacing: -0.5px;
  margin-bottom: 6px;
}
.card-header p {
  font-size: 14px;
  color: rgba(255,255,255,0.4);
  font-weight: 300;
}
 
/* ── Form ── */
.form { display: flex; flex-direction: column; gap: 18px; }
 
/* ── Field ── */
.field {
  display: flex; flex-direction: column; gap: 7px;
}
.field label {
  font-size: 12px; font-weight: 500;
  color: rgba(255,255,255,0.45);
  text-transform: uppercase; letter-spacing: 0.8px;
  transition: color 0.2s;
}
.field.focused label { color: #818cf8; }
.field.error   label { color: #f87171; }
 
.input-wrapper {
  position: relative;
  display: flex; align-items: center;
}
.field-icon {
  position: absolute; left: 14px;
  color: rgba(255,255,255,0.2);
  transition: color 0.2s;
  pointer-events: none;
}
.field.focused .field-icon { color: #818cf8; }
.field.error   .field-icon { color: #f87171; }
 
input {
  width: 100%;
  background: rgba(255,255,255,0.05);
  border: 1px solid rgba(255,255,255,0.08);
  border-radius: 12px;
  padding: 13px 44px 13px 42px;
  font-family: 'DM Sans', sans-serif;
  font-size: 14px; color: #fff;
  outline: none;
  transition: border-color 0.2s, background 0.2s, box-shadow 0.2s;
}
input::placeholder { color: rgba(255,255,255,0.2); }
input:focus {
  border-color: rgba(99,102,241,0.6);
  background: rgba(99,102,241,0.06);
  box-shadow: 0 0 0 3px rgba(99,102,241,0.12);
}
.field.error input {
  border-color: rgba(248,113,113,0.5);
  box-shadow: 0 0 0 3px rgba(248,113,113,0.08);
}
 
.toggle-password {
  position: absolute; right: 14px;
  background: none; border: none; cursor: pointer;
  color: rgba(255,255,255,0.25);
  display: flex; align-items: center;
  padding: 4px;
  border-radius: 6px;
  transition: color 0.2s, background 0.2s;
}
.toggle-password:hover {
  color: rgba(255,255,255,0.6);
  background: rgba(255,255,255,0.05);
}
 
.field-error {
  font-size: 12px; color: #f87171;
  animation: shake 0.3s ease;
}
 
/* ── Alert error ── */
.alert-error {
  display: flex; align-items: center; gap: 8px;
  background: rgba(248,113,113,0.08);
  border: 1px solid rgba(248,113,113,0.2);
  border-radius: 10px;
  padding: 11px 14px;
  font-size: 13px; color: #fca5a5;
  opacity: 0; transform: translateY(-4px);
  transition: opacity 0.3s, transform 0.3s;
}
.alert-error.visible { opacity: 1; transform: translateY(0); }
 
/* ── Submit button ── */
.btn-submit {
  position: relative; overflow: hidden;
  width: 100%;
  background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
  border: none; border-radius: 12px;
  padding: 14px;
  font-family: 'DM Sans', sans-serif;
  font-size: 15px; font-weight: 500;
  color: #fff; cursor: pointer;
  margin-top: 4px;
  transition: transform 0.15s, box-shadow 0.15s, opacity 0.15s;
  box-shadow: 0 4px 24px rgba(99,102,241,0.35);
}
.btn-submit:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 8px 32px rgba(99,102,241,0.45);
}
.btn-submit:active:not(:disabled) { transform: translateY(0); }
.btn-submit:disabled { opacity: 0.65; cursor: not-allowed; }
 
.btn-text {
  display: flex; align-items: center;
  justify-content: center; gap: 8px;
  position: relative; z-index: 1;
}
 
/* Loading spinner via border trick */
.btn-submit.loading .btn-text::after {
  content: '';
  width: 16px; height: 16px;
  border: 2px solid rgba(255,255,255,0.3);
  border-top-color: #fff;
  border-radius: 50%;
  animation: spin 0.7s linear infinite;
}
 
/* Shine sweep */
.btn-shine {
  position: absolute; inset: 0;
  background: linear-gradient(105deg, transparent 40%, rgba(255,255,255,0.12) 50%, transparent 60%);
  transform: translateX(-100%);
  transition: transform 0s;
}
.btn-submit:hover .btn-shine {
  transform: translateX(100%);
  transition: transform 0.55s ease;
}
 
/* ── Card footer ── */
.card-footer {
  margin-top: 24px;
  text-align: center;
  font-size: 11px;
  color: rgba(255,255,255,0.18);
  letter-spacing: 0.3px;
}
 
/* ── Keyframes ── */
@keyframes fadeUp {
  from { opacity: 0; transform: translateY(20px); }
  to   { opacity: 1; transform: translateY(0); }
}
@keyframes fadeDown {
  from { opacity: 0; transform: translateY(-10px); }
  to   { opacity: 1; transform: translateY(0); }
}
@keyframes shake {
  0%, 100% { transform: translateX(0); }
  25%       { transform: translateX(-4px); }
  75%       { transform: translateX(4px); }
}
@keyframes spin {
  to { transform: rotate(360deg); }
}
 
/* ── Responsive ── */
@media (max-width: 480px) {
  .card { padding: 28px 20px 24px; border-radius: 16px; }
  .login-wrapper { padding: 16px; }
}
</style>