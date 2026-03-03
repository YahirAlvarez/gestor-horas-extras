<template>
  <v-app>
    <v-app-bar color="primary" dark>

      <v-toolbar-title>
        <v-icon left>mdi-account-tie</v-icon>
        Colaborador
      </v-toolbar-title>

      <v-spacer></v-spacer>

      <div class="d-none d-md-flex">
        <v-btn :to="{ name: 'colaborador-dashboard' }" variant="text" color="white">
          Inicio
        </v-btn>
        <v-btn :to="{ name: 'colaborador-registrar-actividad' }" variant="text" color="white">
          Registrar Actividad
        </v-btn>
        <v-btn :to="{ name: 'colaborador-registrar-compensacion' }" variant="text" color="white">
          Horas Reclamadas
        </v-btn>
        <v-btn :to="{ name: 'colaborador-historial' }" variant="text" color="white">
          Historial
        </v-btn>
      </div>

      <v-spacer></v-spacer>

      <div class="d-flex align-center mr-2">
        <v-chip color="success" class="mr-2">
          <v-icon icon="mdi-account" start></v-icon>
          {{ usuario?.nombre || 'Usuario' }} - {{ usuario?.rol || 'Rol' }}
        </v-chip>
        <v-chip color="info">
          <v-icon icon="mdi-clock" start></v-icon>
          Horas a favor: {{ horasAFavor }}
        </v-chip>
      </div>

      <v-btn icon @click="cerrarSesion">
        <v-icon>mdi-logout</v-icon>
      </v-btn>
    </v-app-bar>

    <v-navigation-drawer v-model="drawer" temporary>
      <v-list>
        <v-list-item :to="{ name: 'colaborador-dashboard' }" @click="drawer = false">
          <template v-slot:prepend>
            <v-icon icon="mdi-home"></v-icon>
          </template>
          <v-list-item-title>Inicio</v-list-item-title>
        </v-list-item>

        <v-list-item :to="{ name: 'colaborador-registrar-actividad' }" @click="drawer = false">
          <template v-slot:prepend>
            <v-icon icon="mdi-plus-circle"></v-icon>
          </template>
          <v-list-item-title>Registrar Actividad</v-list-item-title>
        </v-list-item>

        <v-list-item :to="{ name: 'colaborador-registrar-compensacion' }" @click="drawer = false">
          <template v-slot:prepend>
            <v-icon icon="mdi-calendar-check"></v-icon>
          </template>
          <v-list-item-title>Horas Reclamadas</v-list-item-title>
        </v-list-item>

        <v-list-item :to="{ name: 'colaborador-historial' }" @click="drawer = false">
          <template v-slot:prepend>
            <v-icon icon="mdi-history"></v-icon>
          </template>
          <v-list-item-title>Historial</v-list-item-title>
        </v-list-item>
      </v-list>
    </v-navigation-drawer>

    <v-main>
      <v-container fluid>
        <router-view />
      </v-container>
    </v-main>
  </v-app>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import authService from '@/modules/auth/services/authService'

const router = useRouter()
const usuario = ref({})
const horasAFavor = ref(0)
const drawer = ref(false)
const cargandoHoras = ref(false)

const cargarHorasAFavor = async () => {
  try {
    const response = await authService.fetchWithAuth('/mis-horas-extras-estado')


    if (!response?.success || !Array.isArray(response.data)) {
      horasAFavor.value = 0
      return
    }
    
    const horasDisponiblesTotal = response.data.reduce((total, hora) => {
      if (!hora.completamente_utilizada) {
        return total + parseFloat(hora.horas_disponibles || 0)
      }
      return total
    }, 0)
    horasAFavor.value = parseFloat(horasDisponiblesTotal.toFixed(2))

  } catch (error) {
    horasAFavor.value = 0
  }
}


onMounted(() => {
  cargarHorasAFavor()
  const user = authService.getUsuario()
  if (!user) {
    router.push('/login')
    return
  }

  usuario.value = user

  if (user.rol?.toLowerCase() !== 'colaborador') {
    const rol = user.rol?.toLowerCase()
    switch (rol) {
      case 'supervisor':
        router.push('/supervisor')
        break
      case 'director':
        router.push('/director')
        break
      default:
        router.push('/login')
        break
    }
  }
})

const cerrarSesion = () => {
  authService.logout()
  router.push('/login')
}
</script>