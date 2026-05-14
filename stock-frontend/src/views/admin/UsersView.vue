<template>
  <div class="users-view">
    <!-- Header -->
    <div class="page-header">
      <div>
        <h1 class="page-title">Utilisateurs</h1>
        <p class="page-sub">{{ users.length }} compte{{ users.length !== 1 ? 's' : '' }} enregistré{{ users.length !== 1 ? 's' : '' }}</p>
      </div>
      <button class="btn btn-primary" @click="openCreate">
        <PlusIcon /> Nouvel utilisateur
      </button>
    </div>

    <!-- Demandes de reset en attente -->
    <div v-if="resetRequests.length" class="reset-banner">
      <div class="reset-banner-inner">
        <div class="reset-icon-wrap">
          <BellIcon />
        </div>
        <div class="reset-info">
          <p class="reset-title">
            {{ resetRequests.length }} demande{{ resetRequests.length > 1 ? 's' : '' }} de réinitialisation en attente
          </p>
          <p class="reset-sub">Des gestionnaires ont oublié leur mot de passe</p>
        </div>
        <button class="btn btn-ghost" @click="showResetPanel = !showResetPanel">
          {{ showResetPanel ? 'Masquer' : 'Voir les demandes' }}
        </button>
      </div>

      <!-- Panel demandes -->
      <div v-if="showResetPanel" class="reset-panel">
        <div v-for="req in resetRequests" :key="req.id" class="reset-item">
          <div class="reset-user">
            <div class="avatar-sm" :style="avatarStyle(req.avatar_url, req.nom)">
              <img v-if="req.avatar_url" :src="req.avatar_url" :alt="req.nom" />
              <span v-else>{{ initials(req.nom) }}</span>
            </div>
            <div>
              <p class="reset-user-name">{{ req.nom }}</p>
              <p class="reset-user-email">{{ req.email }}</p>
              <p class="reset-user-date">Demandé {{ formatDate(req.created_at) }}</p>
            </div>
          </div>
          <button class="btn btn-warning" @click="openResetFor(req)">
            <KeyIcon /> Réinitialiser
          </button>
        </div>
      </div>
    </div>

    <!-- Filtres -->
    <div class="filters-bar">
      <div class="search-wrap">
        <SearchIcon class="search-icon" />
        <input v-model="search" type="text" placeholder="Rechercher un utilisateur…" class="search-input" />
      </div>
      <div class="role-filters">
        <button
          v-for="f in roleFilters"
          :key="f.value"
          class="filter-chip"
          :class="{ active: roleFilter === f.value }"
          @click="roleFilter = f.value"
        >
          {{ f.label }}
        </button>
      </div>
    </div>

    <!-- Table -->
    <div class="table-card">
      <div v-if="loading" class="table-state">
        <div class="spinner"></div>
        <p>Chargement…</p>
      </div>
      <div v-else-if="filteredUsers.length === 0" class="table-state">
        <UsersIcon class="empty-icon" />
        <p>Aucun utilisateur trouvé</p>
      </div>
      <table v-else class="table">
        <thead>
          <tr>
            <th>Utilisateur</th>
            <th>Email</th>
            <th>Rôle</th>
            <th>Créé le</th>
            <th class="th-actions">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="user in filteredUsers" :key="user.id" class="table-row">
            <td>
              <div class="user-cell">
                <div class="avatar-md" :style="avatarStyle(user.avatar_url, user.nom)">
                  <img v-if="user.avatar_url" :src="user.avatar_url" :alt="user.nom" />
                  <span v-else>{{ initials(user.nom) }}</span>
                </div>
                <span class="user-name">{{ user.nom }}</span>
                <span v-if="user.id === currentUserId" class="you-badge">Vous</span>
              </div>
            </td>
            <td class="td-email">{{ user.email }}</td>
            <td>
              <span class="role-badge" :class="'role-' + user.role">
                {{ roleLabel(user.role) }}
              </span>
            </td>
            <td class="td-date">{{ formatDate(user.created_at) }}</td>
            <td class="td-actions">
              <button class="icon-btn" title="Modifier" @click="openEdit(user)">
                <EditIcon />
              </button>
              <button class="icon-btn icon-btn-warning" title="Réinitialiser le mot de passe" @click="openResetFor({ user_id: user.id, nom: user.nom, email: user.email, avatar_url: user.avatar_url })">
                <KeyIcon />
              </button>
              <button
                class="icon-btn icon-btn-danger"
                title="Supprimer"
                :disabled="user.id === currentUserId"
                @click="confirmDelete(user)"
              >
                <TrashIcon />
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- ── Modal Créer / Modifier ───────────────────────────── -->
    <Teleport to="body">
      <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
        <div class="modal">
          <div class="modal-header">
            <h2 class="modal-title">{{ editingUser ? 'Modifier l\'utilisateur' : 'Nouvel utilisateur' }}</h2>
            <button class="modal-close" @click="closeModal"><XIcon /></button>
          </div>

          <!-- Avatar upload -->
          <div class="avatar-upload" @click="$refs.avatarInput.click()">
            <div class="avatar-lg" :style="avatarStyle(avatarPreview, form.nom)">
              <img v-if="avatarPreview" :src="avatarPreview" alt="Avatar" />
              <span v-else>{{ initials(form.nom) || '?' }}</span>
            </div>
            <div class="avatar-overlay">
              <CameraIcon />
              <span>Changer la photo</span>
            </div>
            <input ref="avatarInput" type="file" accept="image/*" hidden @change="onAvatarChange" />
          </div>

          <div class="modal-body">
            <div class="field">
              <label class="label">Nom complet *</label>
              <input v-model="form.nom" type="text" class="input" placeholder="Jean Dupont" />
              <p v-if="errors.nom" class="field-error">{{ errors.nom }}</p>
            </div>
            <div class="field">
              <label class="label">Email *</label>
              <input v-model="form.email" type="email" class="input" placeholder="jean@example.com" />
              <p v-if="errors.email" class="field-error">{{ errors.email }}</p>
            </div>
            <div class="field">
              <label class="label">{{ editingUser ? 'Nouveau mot de passe (laisser vide pour conserver)' : 'Mot de passe *' }}</label>
              <div class="input-wrap">
                <input
                  v-model="form.mot_de_passe"
                  :type="showPwd ? 'text' : 'password'"
                  class="input input-pwd"
                  placeholder="••••••••"
                  autocomplete="new-password"
                />
                <button type="button" class="eye-btn" @click="showPwd = !showPwd">
                  <EyeOffIcon v-if="showPwd" /><EyeIcon v-else />
                </button>
              </div>
              <p v-if="errors.mot_de_passe" class="field-error">{{ errors.mot_de_passe }}</p>
            </div>
            <div class="field">
              <label class="label">Rôle *</label>
              <div class="role-select">
                <button
                  v-for="r in roles"
                  :key="r.value"
                  type="button"
                  class="role-opt"
                  :class="{ selected: form.role === r.value, ['opt-' + r.value]: true }"
                  @click="form.role = r.value"
                >
                  <component :is="r.icon" class="role-opt-icon" />
                  {{ r.label }}
                </button>
              </div>
            </div>
          </div>

          <div class="modal-footer">
            <button class="btn btn-ghost" @click="closeModal">Annuler</button>
            <button class="btn btn-primary" :disabled="saving" @click="saveUser">
              <span v-if="saving" class="loading-dots"><span></span><span></span><span></span></span>
              <span v-else>{{ editingUser ? 'Enregistrer' : 'Créer' }}</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- ── Modal Reset mot de passe ─────────────────────────── -->
    <Teleport to="body">
      <div v-if="showResetModal" class="modal-overlay" @click.self="showResetModal = false">
        <div class="modal modal-sm">
          <div class="modal-header">
            <h2 class="modal-title">Réinitialiser le mot de passe</h2>
            <button class="modal-close" @click="showResetModal = false"><XIcon /></button>
          </div>
          <div class="modal-body">
            <div class="reset-target">
              <div class="avatar-md" :style="avatarStyle(resetTarget?.avatar_url, resetTarget?.nom)">
                <img v-if="resetTarget?.avatar_url" :src="resetTarget.avatar_url" :alt="resetTarget?.nom" />
                <span v-else>{{ initials(resetTarget?.nom) }}</span>
              </div>
              <div>
                <p class="reset-target-name">{{ resetTarget?.nom }}</p>
                <p class="reset-target-email">{{ resetTarget?.email }}</p>
              </div>
            </div>
            <div class="field" style="margin-top:1.25rem">
              <label class="label">Nouveau mot de passe *</label>
              <div class="input-wrap">
                <input
                  v-model="newPassword"
                  :type="showNewPwd ? 'text' : 'password'"
                  class="input input-pwd"
                  placeholder="Minimum 6 caractères"
                  autocomplete="new-password"
                />
                <button type="button" class="eye-btn" @click="showNewPwd = !showNewPwd">
                  <EyeOffIcon v-if="showNewPwd" /><EyeIcon v-else />
                </button>
              </div>
              <p v-if="resetError" class="field-error">{{ resetError }}</p>
            </div>
          </div>
          <div class="modal-footer">
            <button class="btn btn-ghost" @click="showResetModal = false">Annuler</button>
            <button class="btn btn-warning" :disabled="resetting" @click="doReset">
              <span v-if="resetting" class="loading-dots"><span></span><span></span><span></span></span>
              <span v-else>Réinitialiser</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- ── Modal Confirmer suppression ──────────────────────── -->
    <Teleport to="body">
      <div v-if="showDeleteModal" class="modal-overlay" @click.self="showDeleteModal = false">
        <div class="modal modal-sm">
          <div class="modal-header">
            <h2 class="modal-title">Supprimer l'utilisateur</h2>
            <button class="modal-close" @click="showDeleteModal = false"><XIcon /></button>
          </div>
          <div class="modal-body">
            <p class="delete-msg">
              Êtes-vous sûr de vouloir supprimer <strong>{{ deleteTarget?.nom }}</strong> ?
              Cette action est irréversible.
            </p>
          </div>
          <div class="modal-footer">
            <button class="btn btn-ghost" @click="showDeleteModal = false">Annuler</button>
            <button class="btn btn-danger" :disabled="deleting" @click="doDelete">
              <span v-if="deleting" class="loading-dots"><span></span><span></span><span></span></span>
              <span v-else>Supprimer</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, defineComponent, h } from 'vue'
import { useAuthStore } from '../../stores/auth'
import api from '../../services/api'

// ── Icons ────────────────────────────────────────────────────
const PlusIcon    = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:16, height:16, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [h('line',{x1:12,y1:5,x2:12,y2:19}),h('line',{x1:5,y1:12,x2:19,y2:12})]) })
const SearchIcon  = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:16, height:16, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [h('circle',{cx:11,cy:11,r:8}),h('line',{x1:21,y1:21,x2:'16.65',y2:'16.65'})]) })
const EditIcon    = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:15, height:15, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [h('path',{d:'M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7'}),h('path',{d:'M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z'})]) })
const TrashIcon   = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:15, height:15, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [h('polyline',{points:'3 6 5 6 21 6'}),h('path',{d:'M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6'}),h('path',{d:'M10 11v6'}),h('path',{d:'M14 11v6'}),h('path',{d:'M9 6V4h6v2'})]) })
const KeyIcon     = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:15, height:15, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [h('path',{d:'M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4'})])  })
const XIcon       = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:18, height:18, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [h('line',{x1:18,y1:6,x2:6,y2:18}),h('line',{x1:6,y1:6,x2:18,y2:18})]) })
const CameraIcon  = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:18, height:18, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [h('path',{d:'M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z'}),h('circle',{cx:12,cy:13,r:4})]) })
const EyeIcon     = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:16, height:16, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [h('path',{d:'M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z'}),h('circle',{cx:12,cy:12,r:3})]) })
const EyeOffIcon  = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:16, height:16, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [h('path',{d:'M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94'}),h('path',{d:'M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19'}),h('line',{x1:1,y1:1,x2:23,y2:23})]) })
const BellIcon    = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:18, height:18, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [h('path',{d:'M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9'}),h('path',{d:'M13.73 21a2 2 0 0 1-3.46 0'})]) })
const UsersIcon   = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:32, height:32, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':1.5, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [h('path',{d:'M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2'}),h('circle',{cx:9,cy:7,r:4}),h('path',{d:'M23 21v-2a4 4 0 0 0-3-3.87'}),h('path',{d:'M16 3.13a4 4 0 0 1 0 7.75'})]) })
const ShieldIcon  = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:16, height:16, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [h('path',{d:'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z'})]) })
const ClipIcon    = defineComponent({ render: () => h('svg', { xmlns:'http://www.w3.org/2000/svg', width:16, height:16, viewBox:'0 0 24 24', fill:'none', stroke:'currentColor', 'stroke-width':2, 'stroke-linecap':'round', 'stroke-linejoin':'round' }, [h('rect',{x:8,y:2,width:8,height:4,rx:1,ry:1}),h('path',{d:'M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2'})]) })

// ── State ─────────────────────────────────────────────────────
const auth = useAuthStore()
const currentUserId = computed(() => auth.user?.id)

const users         = ref([])
const resetRequests = ref([])
const loading       = ref(false)
const search        = ref('')
const roleFilter    = ref('all')
const showResetPanel = ref(false)

// Modal créer/éditer
const showModal   = ref(false)
const editingUser = ref(null)
const saving      = ref(false)
const showPwd     = ref(false)
const avatarPreview = ref(null)
const avatarFile    = ref(null)
const avatarInput   = ref(null)
const errors        = ref({})

const form = ref({ nom: '', email: '', mot_de_passe: '', role: 'gestionnaire' })

// Modal reset
const showResetModal = ref(false)
const resetTarget    = ref(null)
const newPassword    = ref('')
const showNewPwd     = ref(false)
const resetError     = ref('')
const resetting      = ref(false)

// Modal delete
const showDeleteModal = ref(false)
const deleteTarget    = ref(null)
const deleting        = ref(false)

const roleFilters = [
  { value: 'all',          label: 'Tous' },
  { value: 'admin',        label: 'Admins' },
  { value: 'gestionnaire', label: 'Gestionnaires' },
]

const roles = [
  { value: 'admin',        label: 'Administrateur',  icon: ShieldIcon },
  { value: 'gestionnaire', label: 'Gestionnaire',    icon: ClipIcon   },
]

// ── Computed ──────────────────────────────────────────────────
const filteredUsers = computed(() => {
  return users.value.filter(u => {
    const matchRole = roleFilter.value === 'all' || u.role === roleFilter.value
    const q = search.value.toLowerCase()
    const matchSearch = !q ||
      u.nom.toLowerCase().includes(q) ||
      u.email.toLowerCase().includes(q)
    return matchRole && matchSearch
  })
})

// ── Helpers ───────────────────────────────────────────────────
function initials(nom) {
  if (!nom) return '?'
  return nom.split(' ').map(w => w[0]).join('').toUpperCase().slice(0, 2)
}

// Génère une couleur déterministe à partir du nom
function avatarColor(nom) {
  const colors = [
    '#6366f1','#8b5cf6','#ec4899','#f59e0b',
    '#10b981','#3b82f6','#f43f5e','#14b8a6',
  ]
  if (!nom) return colors[0]
  let hash = 0
  for (const c of nom) hash = (hash * 31 + c.charCodeAt(0)) & 0xffffffff
  return colors[Math.abs(hash) % colors.length]
}

function avatarStyle(url, nom) {
  if (url) return {}
  return { background: avatarColor(nom) }
}

function roleLabel(role) {
  return role === 'admin' ? 'Administrateur' : 'Gestionnaire'
}

function formatDate(str) {
  if (!str) return '—'
  return new Date(str).toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' })
}

// ── Data fetching ─────────────────────────────────────────────
async function loadData() {
  loading.value = true
  try {
    const [usersRes, resetRes] = await Promise.all([
      api.get('/users'),
      api.get('/password-reset-requests'),
    ])
    users.value = usersRes.data
    resetRequests.value = resetRes.data
  } finally {
    loading.value = false
  }
}

onMounted(loadData)

// ── Modal créer/éditer ────────────────────────────────────────
function openCreate() {
  editingUser.value = null
  form.value = { nom: '', email: '', mot_de_passe: '', role: 'gestionnaire' }
  avatarPreview.value = null
  avatarFile.value = null
  errors.value = {}
  showPwd.value = false
  showModal.value = true
}

function openEdit(user) {
  editingUser.value = user
  form.value = { nom: user.nom, email: user.email, mot_de_passe: '', role: user.role }
  avatarPreview.value = user.avatar_url || null
  avatarFile.value = null
  errors.value = {}
  showPwd.value = false
  showModal.value = true
}

function closeModal() {
  showModal.value = false
}

function onAvatarChange(e) {
  const file = e.target.files[0]
  if (!file) return
  avatarFile.value = file
  avatarPreview.value = URL.createObjectURL(file)
}

async function saveUser() {
  errors.value = {}
  // Validation simple
  if (!form.value.nom.trim())   { errors.value.nom = 'Le nom est requis.'; return }
  if (!form.value.email.trim()) { errors.value.email = 'L\'email est requis.'; return }
  if (!editingUser.value && !form.value.mot_de_passe) { errors.value.mot_de_passe = 'Le mot de passe est requis.'; return }

  saving.value = true
  try {
    const fd = new FormData()
    fd.append('nom',   form.value.nom)
    fd.append('email', form.value.email)
    fd.append('role',  form.value.role)
    if (form.value.mot_de_passe) fd.append('mot_de_passe', form.value.mot_de_passe)
    if (avatarFile.value) fd.append('avatar', avatarFile.value)

    if (editingUser.value) {
      fd.append('_method', 'PUT')
      const res = await api.post(`/users/${editingUser.value.id}`, fd, {
        headers: { 'Content-Type': 'multipart/form-data' }
      })
      const idx = users.value.findIndex(u => u.id === editingUser.value.id)
      if (idx !== -1) users.value[idx] = res.data
    } else {
      const res = await api.post('/users', fd, {
        headers: { 'Content-Type': 'multipart/form-data' }
      })
      users.value.push(res.data)
    }
    closeModal()
  } catch (err) {
    const data = err.response?.data
    if (data?.errors) {
      errors.value = Object.fromEntries(
        Object.entries(data.errors).map(([k, v]) => [k, v[0]])
      )
    } else {
      errors.value.nom = data?.message || 'Une erreur est survenue.'
    }
  } finally {
    saving.value = false
  }
}

// ── Reset mot de passe ────────────────────────────────────────
function openResetFor(req) {
  resetTarget.value = req
  newPassword.value = ''
  resetError.value  = ''
  showNewPwd.value  = false
  showResetModal.value = true
}

async function doReset() {
  resetError.value = ''
  if (!newPassword.value || newPassword.value.length < 6) {
    resetError.value = 'Le mot de passe doit contenir au moins 6 caractères.'
    return
  }
  resetting.value = true
  try {
    const userId = resetTarget.value.user_id ?? resetTarget.value.id
    await api.post(`/users/${userId}/reset-password`, { mot_de_passe: newPassword.value })
    // Retirer la demande de la liste
    resetRequests.value = resetRequests.value.filter(r => r.user_id !== userId)
    showResetModal.value = false
  } catch (err) {
    resetError.value = err.response?.data?.message || 'Une erreur est survenue.'
  } finally {
    resetting.value = false
  }
}

// ── Suppression ───────────────────────────────────────────────
function confirmDelete(user) {
  deleteTarget.value = user
  showDeleteModal.value = true
}

async function doDelete() {
  deleting.value = true
  try {
    await api.delete(`/users/${deleteTarget.value.id}`)
    users.value = users.value.filter(u => u.id !== deleteTarget.value.id)
    showDeleteModal.value = false
  } catch (err) {
    alert(err.response?.data?.message || 'Impossible de supprimer cet utilisateur.')
  } finally {
    deleting.value = false
  }
}
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap');

.users-view {
  font-family: 'DM Sans', sans-serif;
  color: #e5e7eb;
}

/* ── Header ── */
.page-header {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  margin-bottom: 1.75rem;
  gap: 1rem;
}
.page-title {
  font-family: 'Syne', sans-serif;
  font-size: 1.6rem;
  font-weight: 800;
  color: #f1f5f9;
  margin: 0 0 0.2rem;
  letter-spacing: -0.02em;
}
.page-sub { font-size: 0.82rem; color: #4b5563; margin: 0; }

/* ── Reset banner ── */
.reset-banner {
  background: rgba(245,158,11,0.08);
  border: 1px solid rgba(245,158,11,0.25);
  border-radius: 14px;
  overflow: hidden;
  margin-bottom: 1.5rem;
}
.reset-banner-inner {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 1rem 1.25rem;
}
.reset-icon-wrap {
  width: 38px; height: 38px;
  border-radius: 10px;
  background: rgba(245,158,11,0.15);
  display: flex; align-items: center; justify-content: center;
  color: #f59e0b;
  flex-shrink: 0;
}
.reset-info { flex: 1; min-width: 0; }
.reset-title { font-size: 0.88rem; font-weight: 500; color: #fcd34d; margin: 0 0 0.15rem; }
.reset-sub   { font-size: 0.78rem; color: #92400e; margin: 0; }

.reset-panel { border-top: 1px solid rgba(245,158,11,0.15); padding: 0.5rem 0; }
.reset-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0.75rem 1.25rem;
  gap: 1rem;
  transition: background 0.2s;
}
.reset-item:hover { background: rgba(245,158,11,0.05); }
.reset-user { display: flex; align-items: center; gap: 0.85rem; }
.reset-user-name  { font-size: 0.88rem; font-weight: 500; color: #e5e7eb; margin: 0; }
.reset-user-email { font-size: 0.78rem; color: #6b7280; margin: 0.1rem 0; }
.reset-user-date  { font-size: 0.72rem; color: #4b5563; margin: 0; }

/* ── Filters ── */
.filters-bar {
  display: flex;
  align-items: center;
  gap: 1rem;
  margin-bottom: 1.25rem;
  flex-wrap: wrap;
}
.search-wrap {
  position: relative;
  flex: 1;
  min-width: 200px;
}
.search-icon {
  position: absolute;
  left: 0.85rem;
  top: 50%;
  transform: translateY(-50%);
  color: #4b5563;
  pointer-events: none;
}
.search-input {
  width: 100%;
  background: rgba(255,255,255,0.04);
  border: 1px solid rgba(255,255,255,0.08);
  border-radius: 10px;
  padding: 0.65rem 0.9rem 0.65rem 2.5rem;
  color: #e5e7eb;
  font-size: 0.85rem;
  font-family: 'DM Sans', sans-serif;
  outline: none;
  box-sizing: border-box;
  transition: border-color 0.2s;
}
.search-input:focus { border-color: rgba(99,102,241,0.4); }
.search-input::placeholder { color: #374151; }
.role-filters { display: flex; gap: 0.4rem; }
.filter-chip {
  padding: 0.45rem 0.85rem;
  border-radius: 8px;
  border: 1px solid rgba(255,255,255,0.08);
  background: transparent;
  color: #4b5563;
  font-size: 0.8rem;
  cursor: pointer;
  transition: all 0.2s;
  font-family: 'DM Sans', sans-serif;
}
.filter-chip:hover { background: rgba(255,255,255,0.05); color: #9ca3af; }
.filter-chip.active {
  background: rgba(99,102,241,0.15);
  border-color: rgba(99,102,241,0.35);
  color: #818cf8;
}

/* ── Table card ── */
.table-card {
  background: rgba(255,255,255,0.03);
  border: 1px solid rgba(255,255,255,0.07);
  border-radius: 16px;
  overflow: hidden;
}
.table-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 4rem 2rem;
  gap: 0.75rem;
  color: #4b5563;
  font-size: 0.88rem;
}
.empty-icon { color: #1f2937; }
.spinner {
  width: 28px; height: 28px;
  border: 2px solid rgba(255,255,255,0.06);
  border-top-color: #6366f1;
  border-radius: 50%;
  animation: spin 0.7s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

.table { width: 100%; border-collapse: collapse; }
thead { background: rgba(255,255,255,0.03); border-bottom: 1px solid rgba(255,255,255,0.06); }
th {
  padding: 0.85rem 1.25rem;
  font-size: 0.72rem;
  font-weight: 600;
  color: #4b5563;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  text-align: left;
}
.th-actions { text-align: right; }
.table-row { border-bottom: 1px solid rgba(255,255,255,0.04); transition: background 0.15s; }
.table-row:last-child { border-bottom: none; }
.table-row:hover { background: rgba(255,255,255,0.02); }
td { padding: 1rem 1.25rem; font-size: 0.85rem; color: #9ca3af; vertical-align: middle; }

/* ── User cell ── */
.user-cell { display: flex; align-items: center; gap: 0.75rem; }
.user-name  { font-weight: 500; color: #e5e7eb; }
.you-badge  {
  font-size: 0.65rem; font-weight: 600; padding: 0.1rem 0.4rem;
  border-radius: 4px; background: rgba(99,102,241,0.15);
  color: #818cf8; border: 1px solid rgba(99,102,241,0.25);
}
.td-email { color: #6b7280; }
.td-date  { color: #4b5563; font-size: 0.8rem; }
.td-actions { text-align: right; }

/* ── Avatar ── */
.avatar-sm, .avatar-md, .avatar-lg {
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  color: #fff;
  flex-shrink: 0;
  overflow: hidden;
}
.avatar-sm { width: 36px; height: 36px; font-size: 0.8rem; }
.avatar-md { width: 38px; height: 38px; font-size: 0.82rem; }
.avatar-lg { width: 80px; height: 80px; font-size: 1.4rem; }
.avatar-sm img, .avatar-md img, .avatar-lg img {
  width: 100%; height: 100%; object-fit: cover;
}

/* ── Role badge ── */
.role-badge {
  display: inline-block;
  padding: 0.25rem 0.65rem;
  border-radius: 6px;
  font-size: 0.75rem;
  font-weight: 500;
}
.role-admin        { background: rgba(99,102,241,0.15); color: #818cf8; border: 1px solid rgba(99,102,241,0.25); }
.role-gestionnaire { background: rgba(16,185,129,0.12); color: #34d399; border: 1px solid rgba(16,185,129,0.25); }

/* ── Icon buttons ── */
.icon-btn {
  width: 32px; height: 32px;
  border-radius: 8px;
  border: 1px solid rgba(255,255,255,0.07);
  background: rgba(255,255,255,0.04);
  color: #6b7280;
  display: inline-flex;
  align-items: center; justify-content: center;
  cursor: pointer;
  transition: all 0.2s;
  margin-left: 0.35rem;
}
.icon-btn:hover          { background: rgba(255,255,255,0.08); color: #e5e7eb; }
.icon-btn-danger:hover   { background: rgba(239,68,68,0.15); border-color: rgba(239,68,68,0.3); color: #f87171; }
.icon-btn-warning:hover  { background: rgba(245,158,11,0.15); border-color: rgba(245,158,11,0.3); color: #fcd34d; }
.icon-btn:disabled       { opacity: 0.3; cursor: not-allowed; }

/* ── Buttons ── */
.btn {
  display: inline-flex; align-items: center; gap: 0.4rem;
  border: none; border-radius: 10px;
  padding: 0.65rem 1.2rem;
  font-size: 0.85rem; font-weight: 500;
  font-family: 'DM Sans', sans-serif;
  cursor: pointer;
  transition: opacity 0.2s, transform 0.15s;
}
.btn:hover:not(:disabled) { opacity: 0.85; transform: translateY(-1px); }
.btn:disabled { opacity: 0.5; cursor: not-allowed; }
.btn-primary { background: linear-gradient(135deg, #6366f1, #818cf8); color: #fff; }
.btn-warning { background: rgba(245,158,11,0.2); border: 1px solid rgba(245,158,11,0.35); color: #fcd34d; }
.btn-danger  { background: rgba(239,68,68,0.2); border: 1px solid rgba(239,68,68,0.35); color: #f87171; }
.btn-ghost   { background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: #9ca3af; }

/* ── Modal ── */
.modal-overlay {
  position: fixed; inset: 0;
  background: rgba(0,0,0,0.7);
  backdrop-filter: blur(4px);
  display: flex; align-items: center; justify-content: center;
  z-index: 1000;
  padding: 1rem;
}
.modal {
  background: #111827;
  border: 1px solid rgba(255,255,255,0.09);
  border-radius: 20px;
  width: 100%;
  max-width: 480px;
  max-height: 90vh;
  overflow-y: auto;
  animation: fadeUp 0.2s ease;
}
.modal-sm { max-width: 400px; }
@keyframes fadeUp { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: translateY(0); } }

.modal-header {
  display: flex; align-items: center; justify-content: space-between;
  padding: 1.5rem 1.5rem 0;
}
.modal-title {
  font-family: 'Syne', sans-serif;
  font-size: 1.15rem; font-weight: 700;
  color: #f1f5f9; margin: 0;
}
.modal-close {
  background: none; border: none;
  color: #4b5563; cursor: pointer;
  display: flex; align-items: center;
  transition: color 0.2s;
}
.modal-close:hover { color: #9ca3af; }
.modal-body { padding: 1.25rem 1.5rem; display: flex; flex-direction: column; gap: 1.1rem; }
.modal-footer {
  display: flex; justify-content: flex-end; gap: 0.75rem;
  padding: 0 1.5rem 1.5rem;
}

/* ── Avatar upload ── */
.avatar-upload {
  position: relative;
  width: 80px; height: 80px;
  margin: 1.25rem auto 0;
  cursor: pointer;
  border-radius: 50%;
}
.avatar-overlay {
  position: absolute; inset: 0;
  background: rgba(0,0,0,0.55);
  border-radius: 50%;
  display: flex; flex-direction: column;
  align-items: center; justify-content: center;
  gap: 0.15rem;
  opacity: 0;
  transition: opacity 0.2s;
  color: #fff;
  font-size: 0.62rem; font-weight: 500;
  text-align: center;
}
.avatar-upload:hover .avatar-overlay { opacity: 1; }

/* ── Form ── */
.field { display: flex; flex-direction: column; gap: 0.4rem; }
.label { font-size: 0.78rem; font-weight: 500; color: #6b7280; letter-spacing: 0.02em; }
.input {
  width: 100%; box-sizing: border-box;
  background: rgba(255,255,255,0.05);
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 10px;
  padding: 0.7rem 0.9rem;
  color: #f1f5f9;
  font-size: 0.88rem;
  font-family: 'DM Sans', sans-serif;
  outline: none;
  transition: border-color 0.2s;
}
.input:focus { border-color: rgba(99,102,241,0.5); }
.input::placeholder { color: #374151; }
.input-wrap { position: relative; }
.input-pwd  { padding-right: 2.75rem; }
.eye-btn {
  position: absolute; right: 0.75rem; top: 50%; transform: translateY(-50%);
  background: none; border: none; color: #4b5563; cursor: pointer;
  display: flex; transition: color 0.2s;
}
.eye-btn:hover { color: #9ca3af; }
.field-error { font-size: 0.75rem; color: #f87171; margin: 0; }

/* ── Role selector ── */
.role-select { display: flex; gap: 0.75rem; }
.role-opt {
  flex: 1; display: flex; align-items: center; gap: 0.5rem;
  padding: 0.7rem 0.9rem;
  border-radius: 10px;
  border: 1px solid rgba(255,255,255,0.08);
  background: rgba(255,255,255,0.03);
  color: #6b7280;
  font-size: 0.82rem;
  font-family: 'DM Sans', sans-serif;
  cursor: pointer;
  transition: all 0.2s;
}
.role-opt:hover { border-color: rgba(255,255,255,0.15); color: #9ca3af; }
.role-opt.selected.opt-admin        { background: rgba(99,102,241,0.15); border-color: rgba(99,102,241,0.4); color: #818cf8; }
.role-opt.selected.opt-gestionnaire { background: rgba(16,185,129,0.12); border-color: rgba(16,185,129,0.35); color: #34d399; }
.role-opt-icon { width: 14px; height: 14px; flex-shrink: 0; }

/* ── Reset target ── */
.reset-target { display: flex; align-items: center; gap: 0.85rem; }
.reset-target-name  { font-weight: 600; color: #e5e7eb; margin: 0; font-size: 0.9rem; }
.reset-target-email { font-size: 0.8rem; color: #6b7280; margin: 0.15rem 0 0; }

/* ── Delete msg ── */
.delete-msg { color: #9ca3af; font-size: 0.88rem; line-height: 1.6; margin: 0; }
.delete-msg strong { color: #f1f5f9; }

/* ── Loading dots ── */
.loading-dots { display: flex; gap: 4px; align-items: center; }
.loading-dots span {
  width: 5px; height: 5px; background: currentColor;
  border-radius: 50%; animation: bounce 0.9s ease-in-out infinite;
}
.loading-dots span:nth-child(2) { animation-delay: 0.15s; }
.loading-dots span:nth-child(3) { animation-delay: 0.3s; }
@keyframes bounce {
  0%, 80%, 100% { transform: scale(0.7); opacity: 0.5; }
  40%           { transform: scale(1.1); opacity: 1; }
}
</style>