import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'
 
import HomeView           from '../views/Home.vue'
import LoginView          from '../views/LoginView.vue'
import AdminDashboard     from '../views/admin/AdminDashboard.vue'
import GestionnaireDashboard from '../views/gestionnaire/GestionnaireDashboard.vue'
import AuditLogView from '../views/admin/AuditLogView.vue'

 
const routes = [
  {
    path: '/',
    name: 'home',
    component: HomeView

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

  { path: '/admin/audit-logs', name: 'audit-logs', component: AuditLogView, meta: { requiresAuth: true, role: 'admin' } },

   {
    path: '/gestionnaire/dashboard',
    name: 'gestionnaire-dashboard',
    component: GestionnaireDashboard,
    meta: { requiresAuth: true, role: 'gestionnaire' },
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
 
router.beforeEach(async (to) => {
  const auth = useAuthStore()
 
  if (to.meta.requiresAuth) {
 

    if (!auth.isLoggedIn) {
      return { name: 'login' }
    }
 

    if (!auth.user) {
      await auth.fetchUser()
    }
 

    if (to.meta.role && auth.user?.role !== to.meta.role) {
      if (auth.user?.role === 'admin') {
        return { name: 'admin-dashboard' }
      } else if (auth.user?.role === 'gestionnaire') {
        return { name: 'gestionnaire-dashboard' }
      }
      return { name: 'home' }
    }
  }
 
  if ((to.name === 'login' || to.name === 'home') && auth.isLoggedIn) {
    if (auth.user?.role === 'admin')        return { name: 'admin-dashboard' }
    if (auth.user?.role === 'gestionnaire') return { name: 'gestionnaire-dashboard' }
  }
})
 
export default router