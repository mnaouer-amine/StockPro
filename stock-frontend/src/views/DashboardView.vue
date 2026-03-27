<template>
  <div>
    <h1>Tableau de bord</h1>
    <p>Bienvenue, {{ auth.user?.name }} !</p>
    <button @click="deconnecter">Se déconnecter</button>
  </div>
</template>

<script setup>
import { useAuthStore } from '../stores/auth'
import { useRouter } from 'vue-router'

const auth = useAuthStore()
const router = useRouter()

async function deconnecter() {
  await auth.logout()
  router.push('/login')
}
</script>