<template>
  <div class="login-wrapper">
    <div class="bg-grid"></div>
    <div class="bg-blob blob-1"></div>

    <div class="login-card">
      <!-- Back to home -->
      <button class="back-btn" @click="router.push('/')">
        <ArrowLeftIcon /> Retour
      </button>

      <!-- Icon based on selected role -->
      <div class="role-badge" :class="roleClass">
        <component :is="roleIcon" class="badge-icon" />
      </div>

      <!-- ── Vue Connexion ───────────────────────────── -->
      <template v-if="view === 'login'">
        <h1 class="login-title">Connexion</h1>
        <p class="login-subtitle">
          Profil : <span class="role-label" :class="roleLabelClass">{{ roleLabel }}</span>
        </p>

        <div v-if="error" class="error-box">{{ error }}</div>

        <div class="form">
          <div class="field">
            <label class="label">Adresse email</label>
            <input
              v-model="email"
              type="email"
              placeholder="exemple@email.com"
              class="input"
              :disabled="loading"
              @keyup.enter="handleLogin"
            />
          </div>

          <div class="field">
            <label class="label">Mot de passe</label>
            <div class="input-wrapper">
              <input
                v-model="mot_de_passe"
                :type="showPassword ? 'text' : 'password'"
                placeholder="••••••••"
                class="input input-password"
                :disabled="loading"
                @keyup.enter="handleLogin"
              />
              <button class="eye-btn" type="button" @click="showPassword = !showPassword">
                <EyeIcon v-if="!showPassword" />
                <EyeOffIcon v-else />
              </button>
            </div>
          </div>

          <!-- Lien "Mot de passe oublié" — visible seulement pour le rôle gestionnaire -->
          <button
            v-if="selectedRole === 'gestionnaire'"
            class="forgot-link"
            type="button"
            @click="view = 'forgot'"
          >
            Mot de passe oublié ?
          </button>

          <button
            class="submit-btn"
            :class="roleClass"
            :disabled="loading"
            @click="handleLogin"
          >
            <span v-if="!loading">Se connecter</span>
            <span v-else class="loading-dots"><span></span><span></span><span></span></span>
          </button>
        </div>
      </template>

      <!-- ── Vue Mot de passe oublié ─────────────────── -->
      <template v-else-if="view === 'forgot'">
        <h1 class="login-title">Mot de passe oublié</h1>
        <p class="login-subtitle">
          Votre administrateur recevra une notification et réinitialisera votre mot de passe.
        </p>

        <!-- Succès -->
        <div v-if="forgotSuccess" class="success-box">
          <CheckIcon class="success-icon" />
          <p>{{ forgotSuccess }}</p>
        </div>

        <div v-else>
          <div v-if="forgotError" class="error-box">{{ forgotError }}</div>

          <div class="form">
            <div class="field">
              <label class="label">Votre adresse email</label>
              <input
                v-model="forgotEmail"
                type="email"
                placeholder="exemple@email.com"
                class="input"
                :disabled="forgotLoading"
                @keyup.enter="handleForgot"
              />
            </div>

            <button
              class="submit-btn"
              :class="roleClass"
              :disabled="forgotLoading"
              @click="handleForgot"
            >
              <span v-if="!forgotLoading">Envoyer la demande</span>
              <span v-else class="loading-dots"><span></span><span></span><span></span></span>
            </button>
          </div>
        </div>

        <button class="back-to-login" @click="view = 'login'">
          <ArrowLeftIcon /> Retour à la connexion
        </button>
      </template>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, defineComponent, h } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import api from '../services/api'

// ── Icons ─────────────────────────────────────────────────────
const ArrowLeftIcon = defineComponent({
  render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:16, height:16, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [
    h('line', {x1:19,y1:12,x2:5,y2:12}),
    h('polyline', {points:'12 19 5 12 12 5'})
  ])
})
const ShieldIcon = defineComponent({
  render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:24, height:24, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [
    h('path', {d:'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z'})
  ])
})
const ClipboardListIcon = defineComponent({
  render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:24, height:24, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [
    h('rect', {x:8,y:2,width:8,height:4,rx:1,ry:1}),
    h('path', {d:'M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2'}),
    h('path', {d:'M12 11h4'}), h('path', {d:'M12 16h4'}),
    h('path', {d:'M8 11h.01'}), h('path', {d:'M8 16h.01'})
  ])
})
const EyeIcon = defineComponent({
  render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:18, height:18, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [
    h('path', {d:'M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z'}),
    h('circle', {cx:12,cy:12,r:3})
  ])
})
const EyeOffIcon = defineComponent({
  render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:18, height:18, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [
    h('path', {d:'M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94'}),
    h('path', {d:'M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19'}),
    h('line', {x1:1,y1:1,x2:23,y2:23})
  ])
})
const CheckIcon = defineComponent({
  render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:20, height:20, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2.5, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [
    h('polyline', {points:'20 6 9 17 4 12'})
  ])
})

// ── Setup ─────────────────────────────────────────────────────
const router    = useRouter()
const authStore = useAuthStore()

// 'login' | 'forgot'
const view = ref('login')

// Connexion
const email       = ref('')
const mot_de_passe = ref('')
const error       = ref('')
const loading     = ref(false)
const showPassword = ref(false)

// Mot de passe oublié
const forgotEmail   = ref('')
const forgotError   = ref('')
const forgotSuccess = ref('')
const forgotLoading = ref(false)

// ── Role display ──────────────────────────────────────────────
const selectedRole = computed(() => authStore.selectedRole)
const roleLabel = computed(() =>
  selectedRole.value === 'admin' ? 'Administrateur' : 'Gestionnaire de stock'
)
const roleClass = computed(() =>
  selectedRole.value === 'admin' ? 'role-admin' : 'role-gestionnaire'
)
const roleLabelClass = computed(() =>
  selectedRole.value === 'admin' ? 'label-admin' : 'label-gestionnaire'
)
const roleIcon = computed(() =>
  selectedRole.value === 'admin' ? ShieldIcon : ClipboardListIcon
)

// ── Connexion ─────────────────────────────────────────────────
async function handleLogin() {
  error.value = ''
  if (!email.value || !mot_de_passe.value) {
    error.value = 'Veuillez remplir tous les champs.'
    return
  }
  loading.value = true
  try {
    await authStore.login(email.value, mot_de_passe.value)
    const role = authStore.user?.role
    if (role === 'admin')        router.push('/admin/dashboard')
    else if (role === 'gestionnaire') router.push('/gestionnaire/dashboard')
    else                         router.push('/')
  } catch (err) {
    error.value = err.response?.data?.message || 'Identifiants incorrects. Veuillez réessayer.'
  } finally {
    loading.value = false
  }
}

// ── Mot de passe oublié ───────────────────────────────────────
async function handleForgot() {
  forgotError.value   = ''
  forgotSuccess.value = ''
  if (!forgotEmail.value) {
    forgotError.value = 'Veuillez saisir votre adresse email.'
    return
  }
  forgotLoading.value = true
  try {
    const res = await api.post('/password-reset-request', { email: forgotEmail.value })
    forgotSuccess.value = res.data.message
  } catch (err) {
    forgotError.value = err.response?.data?.message || 'Adresse email introuvable.'
  } finally {
    forgotLoading.value = false
  }
}
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap');

.login-wrapper {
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
.bg-grid {
  position: absolute; inset: 0;
  background-image:
    linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px),
    linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px);
  background-size: 48px 48px;
  pointer-events: none;
}
.bg-blob { position: absolute; border-radius: 50%; filter: blur(80px); pointer-events: none; opacity: 0.2; }
.blob-1 {
  width: 500px; height: 500px;
  background: radial-gradient(circle, #6366f1, transparent);
  top: -100px; right: -100px;
  animation: drift 14s ease-in-out infinite alternate;
}
@keyframes drift {
  from { transform: translate(0,0) scale(1); }
  to   { transform: translate(-30px,30px) scale(1.05); }
}

/* ── Card ── */
.login-card {
  position: relative; z-index: 1;
  width: 100%; max-width: 420px;
  background: rgba(255,255,255,0.04);
  border: 1px solid rgba(255,255,255,0.08);
  border-radius: 24px;
  padding: 2.25rem 2rem;
  animation: fadeUp 0.5s ease both;
}
@keyframes fadeUp {
  from { opacity: 0; transform: translateY(20px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* ── Back ── */
.back-btn {
  display: flex; align-items: center; gap: 0.4rem;
  background: none; border: none;
  color: #4b5563; font-size: 0.82rem; cursor: pointer;
  padding: 0; margin-bottom: 1.75rem;
  font-family: 'DM Sans', sans-serif;
  transition: color 0.2s;
}
.back-btn:hover { color: #9ca3af; }

/* ── Badge ── */
.role-badge {
  width: 52px; height: 52px; border-radius: 14px;
  display: flex; align-items: center; justify-content: center;
  color: #fff; margin-bottom: 1.25rem;
}
.role-badge.role-admin        { background: linear-gradient(135deg, #6366f1, #818cf8); box-shadow: 0 4px 20px rgba(99,102,241,0.35); }
.role-badge.role-gestionnaire { background: linear-gradient(135deg, #10b981, #34d399); box-shadow: 0 4px 20px rgba(16,185,129,0.35); }
.badge-icon { width: 22px; height: 22px; }

/* ── Heading ── */
.login-title {
  font-family: 'Syne', sans-serif;
  font-size: 1.75rem; font-weight: 800;
  color: #f1f5f9; margin: 0 0 0.3rem;
  letter-spacing: -0.02em;
}
.login-subtitle { font-size: 0.85rem; color: #4b5563; margin: 0 0 1.75rem; }
.role-label { font-weight: 500; }
.label-admin        { color: #818cf8; }
.label-gestionnaire { color: #34d399; }

/* ── Alerts ── */
.error-box {
  background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.25);
  color: #fca5a5; font-size: 0.82rem; border-radius: 10px;
  padding: 0.75rem 1rem; margin-bottom: 1.25rem;
}
.success-box {
  display: flex; align-items: flex-start; gap: 0.75rem;
  background: rgba(16,185,129,0.1); border: 1px solid rgba(16,185,129,0.25);
  color: #6ee7b7; font-size: 0.85rem; border-radius: 10px;
  padding: 1rem; margin-bottom: 1.25rem; line-height: 1.5;
}
.success-box p { margin: 0; }
.success-icon { flex-shrink: 0; margin-top: 0.1rem; }

/* ── Form ── */
.form { display: flex; flex-direction: column; gap: 1.1rem; }
.field { display: flex; flex-direction: column; gap: 0.45rem; }
.label { font-size: 0.8rem; font-weight: 500; color: #6b7280; letter-spacing: 0.02em; }
.input {
  width: 100%; box-sizing: border-box;
  background: rgba(255,255,255,0.05);
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 10px;
  padding: 0.7rem 0.9rem;
  color: #f1f5f9; font-size: 0.9rem;
  font-family: 'DM Sans', sans-serif; outline: none;
  transition: border-color 0.2s, box-shadow 0.2s;
}
.input:focus { border-color: rgba(99,102,241,0.5); box-shadow: 0 0 0 3px rgba(99,102,241,0.1); }
.input::placeholder { color: #374151; }
.input:disabled { opacity: 0.5; cursor: not-allowed; }
.input-wrapper { position: relative; }
.input-password { padding-right: 2.75rem; }
.eye-btn {
  position: absolute; right: 0.75rem; top: 50%; transform: translateY(-50%);
  background: none; border: none; color: #4b5563; cursor: pointer;
  padding: 0; display: flex; transition: color 0.2s;
}
.eye-btn:hover { color: #9ca3af; }

/* ── Lien mot de passe oublié ── */
.forgot-link {
  background: none; border: none;
  color: #6b7280; font-size: 0.8rem;
  cursor: pointer; padding: 0;
  text-align: right; font-family: 'DM Sans', sans-serif;
  transition: color 0.2s;
  align-self: flex-end;
  margin-top: -0.5rem;
}
.forgot-link:hover { color: #818cf8; text-decoration: underline; }

/* ── Submit ── */
.submit-btn {
  width: 100%; border: none; border-radius: 10px;
  padding: 0.8rem; font-size: 0.9rem; font-weight: 500;
  font-family: 'DM Sans', sans-serif; color: #fff; cursor: pointer;
  margin-top: 0.5rem;
  transition: opacity 0.2s, transform 0.15s;
  display: flex; align-items: center; justify-content: center; gap: 0.5rem;
}
.submit-btn:hover:not(:disabled) { opacity: 0.88; transform: translateY(-1px); }
.submit-btn:disabled { opacity: 0.5; cursor: not-allowed; }
.submit-btn.role-admin        { background: linear-gradient(135deg, #6366f1, #818cf8); box-shadow: 0 4px 16px rgba(99,102,241,0.3); }
.submit-btn.role-gestionnaire { background: linear-gradient(135deg, #10b981, #34d399); box-shadow: 0 4px 16px rgba(16,185,129,0.3); }

/* ── Retour à la connexion ── */
.back-to-login {
  display: flex; align-items: center; gap: 0.4rem;
  background: none; border: none;
  color: #4b5563; font-size: 0.82rem; cursor: pointer;
  padding: 0; margin-top: 1.25rem;
  font-family: 'DM Sans', sans-serif;
  transition: color 0.2s;
}
.back-to-login:hover { color: #9ca3af; }

/* ── Loading dots ── */
.loading-dots { display: flex; gap: 4px; align-items: center; }
.loading-dots span {
  width: 5px; height: 5px; background: #fff;
  border-radius: 50%; animation: bounce 0.9s ease-in-out infinite;
}
.loading-dots span:nth-child(2) { animation-delay: 0.15s; }
.loading-dots span:nth-child(3) { animation-delay: 0.3s; }
@keyframes bounce {
  0%, 80%, 100% { transform: scale(0.7); opacity: 0.5; }
  40%            { transform: scale(1.1); opacity: 1; }
}
</style>