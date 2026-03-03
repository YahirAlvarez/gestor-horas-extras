<template>
  <v-container fluid class="d-flex align-center justify-center" style="height: 100vh">
    <v-card width="400" elevation="8" class="pa-6">
      <v-card-title class="text-center text-h5 mb-4">
        Gestor de Horas Extras
      </v-card-title>

      <v-form @submit.prevent="login">
        <v-text-field v-model="correo" label="Correo electrónico" type="email" prepend-inner-icon="mdi-email"
          required />

        <v-text-field v-model="contrasena" label="Contraseña" type="password" prepend-inner-icon="mdi-lock" required />

        <v-btn type="submit" color="primary" block class="mt-4" :loading="loading">
          Iniciar sesión
        </v-btn>

        <v-alert v-if="error" type="error" variant="tonal" class="mt-4">
          {{ error }}
        </v-alert>
      </v-form>
    </v-card>
  </v-container>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import authService from '../services/authService'

const correo = ref('')
const contrasena = ref('')
const error = ref('')
const loading = ref(false)
const router = useRouter()

const login = async () => {
  error.value = ''
  loading.value = true

  try {
    const data = await authService.login(correo.value, contrasena.value)

    const usuario = authService.getUsuario()

    switch (usuario?.rol?.toLowerCase()) {
      case 'supervisor':
        router.push({ name: 'supervisor-dashboard' })
        break
      case 'director':
        router.push({ name: 'director-dashboard' })
        break
      case 'colaborador':
      default:
        router.push({ name: 'colaborador-dashboard' })
        break
    }

  } catch (e) {
    error.value = 'Credenciales incorrectas'
  } finally {
    loading.value = false
  }
}
</script>