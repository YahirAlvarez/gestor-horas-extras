<template>
  <v-app>
    <v-app-bar color="primary" dark>

      <v-app-bar-nav-icon @click="drawer = true" class="d-md-none"></v-app-bar-nav-icon>

      <v-toolbar-title class="d-none d-sm-flex">
        <v-icon left class="mr-2">mdi-account-tie</v-icon>
        Director
      </v-toolbar-title>

      <v-spacer></v-spacer>

      <div class="d-none d-md-flex">
        <!-- Dashboard -->
        <v-btn :to="{ name: 'director-dashboard' }" variant="text" color="white" class="mx-1">
          <v-icon left size="small">mdi-view-dashboard</v-icon>
          <span class="d-none d-lg-inline">Inicio</span>
        </v-btn>

        <!-- Gestión del equipo -->
        <v-btn :to="{ name: 'director-gestion-equipo' }" variant="text" color="white" class="mx-1">
          <v-icon left size="small">mdi-account-group</v-icon>
          <span class="d-none d-lg-inline">Equipo</span>
        </v-btn>

        <!-- Historial -->
        <v-btn :to="{ name: 'director-historial' }" variant="text" color="white" class="mx-1">
          <v-icon left size="small">mdi-history</v-icon>
          <span class="d-none d-lg-inline">Historial</span>
        </v-btn>
      </div>

      <v-spacer></v-spacer>

      <div class="d-flex align-center">
        <div class="d-none d-md-flex align-center mr-3">
          <v-chip color="warning" class="mr-2">
            <v-icon icon="mdi-account-tie" start size="small"></v-icon>
            {{ usuario?.nombre || 'Usuario' }} - Director
          </v-chip>
        </div>

        <div class="d-flex d-md-none align-center mr-2">
          <div class="text-right mr-2">
            <div class="text-caption font-weight-bold text-white">
              {{ usuario?.nombre?.split(' ')[0] || 'Usuario' }}
            </div>
          </div>
          <v-icon color="warning">mdi-account-tie</v-icon>
        </div>

        <!-- Botón cerrar sesión -->
        <v-btn icon @click="cerrarSesion">
          <v-icon>mdi-logout</v-icon>
        </v-btn>
      </div>
    </v-app-bar>

    <v-navigation-drawer v-model="drawer" temporary width="300">
      <v-list>
        <v-list-item class="mb-2 px-4">
          <template v-slot:prepend>
            <v-avatar color="warning" size="48" class="mr-3">
              <v-icon color="white" size="24">mdi-account-tie</v-icon>
            </v-avatar>
          </template>
          <v-list-item-title class="font-weight-bold text-h6">
            {{ usuario?.nombre || 'Director' }}
          </v-list-item-title>
          <v-list-item-subtitle class="text-subtitle-1">
            <v-chip color="warning" size="small" class="mt-1">
              Director
            </v-chip>
          </v-list-item-subtitle>
        </v-list-item>

        <v-list-item class="px-4">
          <template v-slot:prepend>
            <v-icon color="info">mdi-clock</v-icon>
          </template>
          <v-list-item-title class="font-weight-medium">
            Horas a favor
          </v-list-item-title>
        </v-list-item>

        <v-divider class="my-3"></v-divider>

        <!-- Opciones del menú -->
        <v-list-item :to="{ name: 'director-dashboard' }" @click="drawer = false" class="py-3">
          <template v-slot:prepend>
            <v-icon icon="mdi-view-dashboard" color="primary" size="24"></v-icon>
          </template>
          <v-list-item-title class="text-subtitle-1 font-weight-medium">Dashboard</v-list-item-title>
        </v-list-item>

        <v-list-item :to="{ name: 'director-gestion-equipo' }" @click="drawer = false" class="py-3">
          <template v-slot:prepend>
            <v-icon icon="mdi-account-group" color="blue" size="24"></v-icon>
          </template>
          <v-list-item-title class="text-subtitle-1 font-weight-medium">
            Gestión del Equipo
          </v-list-item-title>
        </v-list-item>

        <v-list-item :to="{ name: 'director-historial' }" @click="drawer = false" class="py-3">
          <template v-slot:prepend>
            <v-icon icon="mdi-history" color="grey" size="24"></v-icon>
          </template>
          <v-list-item-title class="text-subtitle-1 font-weight-medium">
            Historial
          </v-list-item-title>
        </v-list-item>

        <v-divider class="my-4"></v-divider>

        <v-list-item @click="cerrarSesion" class="py-3">
          <template v-slot:prepend>
            <v-icon icon="mdi-logout" color="red" size="24"></v-icon>
          </template>
          <v-list-item-title class="text-subtitle-1 font-weight-medium text-red">
            Cerrar sesión
          </v-list-item-title>
        </v-list-item>
      </v-list>
    </v-navigation-drawer>
    <v-main>
      <v-container fluid class="pa-4">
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
const pendientesHorasCount = ref(0)
const pendientesCompensacionesCount = ref(0)

const cargarHorasPendientes = async () => {
  try {
    const response = await authService.getPendientesDirector()
    if (response?.success && response.data) {
      pendientesHorasCount.value = response.data.length || 0
    }
  } catch (error) {
    console.error('Error al cargar horas pendientes:', error)
    pendientesHorasCount.value = 0
  }
}

const cargarCompensacionesPendientes = async () => {
  try {
    const response = await authService.getCompensacionesPendientesDirector()
    if (response?.success && response.data) {
      pendientesCompensacionesCount.value = response.data.length || 0
    }
  } catch (error) {
    console.error('Error al cargar compensaciones pendientes:', error)
    pendientesCompensacionesCount.value = 0
  }
}

onMounted(async () => {

  const user = authService.getUsuario()

  if (!user) {
    router.push('/login')
    return
  }

  usuario.value = user

  try {
    await Promise.all([
      cargarHorasAFavor(),
      cargarHorasPendientes(),
      cargarCompensacionesPendientes()
    ])
  } catch (error) {
  }

  const userRole = user.rol?.toLowerCase()

  if (userRole !== 'director') {
    switch (userRole) {
      case 'supervisor':
        router.push({ name: 'supervisor-dashboard' })
        break
      case 'colaborador':
        router.push({ name: 'colaborador-dashboard' })
        break
      default:
        router.push('/login')
        break
    }
    return
  }

})

const cerrarSesion = () => {
  authService.logout()
  router.push('/login')
}
</script>

<style scoped>
.v-toolbar-title {
  font-size: 1.1rem;
  white-space: nowrap;
  overflow: visible;
  text-overflow: unset;
}

.v-chip {
  padding-left: 8px;
  padding-right: 8px;
  margin-right: 8px;
}

@media (max-width: 1264px) {
  .v-btn {
    min-width: auto;
    padding: 0 8px;
  }

  .v-btn span {
    font-size: 0.875rem;
  }
}

@media (max-width: 400px) {
  .v-toolbar-title.d-sm-none {
    display: none !important;
  }

  .v-chip {
    font-size: 0.7rem;
    padding: 4px 6px;
    margin-right: 4px;
  }
}

.v-badge {
  font-size: 0.7rem;
  min-width: 18px;
  height: 18px;
}

.v-container {
  max-width: 1400px;
  margin: 0 auto;
}
</style>