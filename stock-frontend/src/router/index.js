import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'
 
import HomeView           from '../views/Home.vue'
import LoginView          from '../views/LoginView.vue'
import AdminDashboard     from '../views/admin/AdminDashboard.vue'

 
const routes = [
  // ── Public ────────────────────────────────────────
  {
    path: '/',
    name: 'home',
    component: HomeView
    // Accessible à tout le monde
  },
  {
    path: '/login',
    name: 'login',
    component: LoginView

  },
 

  {
    path: '/admin/dashboard',
    name: 'admin-dashboard',
    component: AdminDashboard,
    meta: { requiresAuth: true, role: 'admin' }
  },
 

  {
    path: '/:pathMatch(.*)*',
    redirect: '/'
  }
]
 
const router = createRouter({
  history: createWebHistory(),
  routes
})
 
// ── Navigation guard ───────────────────────────────────
router.beforeEach(async (to) => {
  const auth = useAuthStore()
 
  // Si la route nécessite une authentification
  if (to.meta.requiresAuth) {
 
    // Pas de token → vers login
    if (!auth.isLoggedIn) {
      return { name: 'login' }
    }
 
    // Token présent mais user pas encore chargé → on le charge
    if (!auth.user) {
      await auth.fetchUser()
    }
 
    // Vérification du rôle
    if (to.meta.role && auth.user?.role !== to.meta.role) {
      // Mauvais rôle → rediriger vers son propre dashboard
      if (auth.user?.role === 'admin') {
        return { name: 'admin-dashboard' }
      } else if (auth.user?.role === 'gestionnaire') {
        return { name: 'gestionnaire-dashboard' }
      }
      return { name: 'home' }
    }
  }
 
  // Empêcher un utilisateur connecté d'aller sur /login ou /
  if ((to.name === 'login' || to.name === 'home') && auth.isLoggedIn) {
    if (auth.user?.role === 'admin')        return { name: 'admin-dashboard' }
    if (auth.user?.role === 'gestionnaire') return { name: 'gestionnaire-dashboard' }
  }
})
 
export default router