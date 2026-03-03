<template>
  <v-app>
    <v-app-bar color="primary" dark>
      
      <v-app-bar-nav-icon @click="drawer = true" class="d-md-none"></v-app-bar-nav-icon>
      
      <v-toolbar-title class="d-none d-sm-flex">
        <v-icon left class="mr-2">mdi-account-tie</v-icon>
        Supervisor
      </v-toolbar-title>
      
      <v-toolbar-title class="d-sm-none">
        <v-icon left>mdi-account-tie</v-icon>
        Supervisor
      </v-toolbar-title>

      <v-spacer></v-spacer>

      <div class="d-none d-md-flex">
        <!-- Dashboard -->
        <v-btn :to="{ name: 'supervisor-dashboard' }" variant="text" color="white" class="mx-1">
          <v-icon left size="small">mdi-view-dashboard</v-icon>
          <span class="d-none d-lg-inline">Inicio</span>
        </v-btn>
        
        <!-- Registros del equipo -->
        <v-btn :to="{ name: 'supervisor-registros-equipo' }" variant="text" color="white" class="mx-1">
          <v-icon left size="small">mdi-account-group</v-icon>
          <span class="d-none d-lg-inline">Equipo</span>
        </v-btn>
        
        <!-- Registrar actividad -->
        <v-btn :to="{ name: 'supervisor-registrar-actividad' }" variant="text" color="white" class="mx-1">
          <v-icon left size="small">mdi-plus-circle</v-icon>
          <span class="d-none d-lg-inline">Actividad</span>
        </v-btn>
        
        <!-- Registrar compensación -->
        <v-btn :to="{ name: 'supervisor-registrar-compensacion' }" variant="text" color="white" class="mx-1">
          <v-icon left size="small">mdi-calendar-check</v-icon>
          <span class="d-none d-lg-inline">Horas Reclamadas</span>
        </v-btn>
        
        <!-- Historial -->
        <v-btn :to="{ name: 'supervisor-historial' }" variant="text" color="white" class="mx-1">
          <v-icon left size="small">mdi-history</v-icon>
          <span class="d-none d-lg-inline">Historial</span>
        </v-btn>
      </div>

      <v-spacer></v-spacer>

      <div class="d-flex align-center">
        <div class="d-none d-md-flex align-center mr-3">
          <v-chip color="warning" class="mr-2">
            <v-icon icon="mdi-account-tie" start size="small"></v-icon>
            {{ usuario?.nombre || 'Usuario' }} - Supervisor
          </v-chip>
        
          <v-chip color="info">
            <v-icon icon="mdi-clock" start size="small"></v-icon>
            Horas a favor: {{ horasAFavor }}h
          </v-chip>
        </div>
        
        <div class="d-flex d-md-none align-center mr-2">
          <div class="text-right mr-2">
            <div class="text-caption font-weight-bold text-white">
              {{ usuario?.nombre?.split(' ')[0] || 'Usuario' }}
            </div>
            <div class="text-caption text-grey-lighten-2">
              {{ horasAFavor }}h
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
            {{ usuario?.nombre || 'Supervisor' }}
          </v-list-item-title>
          <v-list-item-subtitle class="text-subtitle-1">
            <v-chip color="warning" size="small" class="mt-1">
              Supervisor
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
          <v-list-item-subtitle class="text-h6 text-info">
            {{ horasAFavor }} horas
          </v-list-item-subtitle>
        </v-list-item>
        
        <v-divider class="my-3"></v-divider>
        
        <!-- Opciones del menú -->
        <v-list-item :to="{ name: 'supervisor-dashboard' }" @click="drawer = false" class="py-3">
          <template v-slot:prepend>
            <v-icon icon="mdi-view-dashboard" color="primary" size="24"></v-icon>
          </template>
          <v-list-item-title class="text-subtitle-1 font-weight-medium">Dashboard</v-list-item-title>
        </v-list-item>
        
        <v-list-item :to="{ name: 'supervisor-registros-equipo' }" @click="drawer = false" class="py-3">
          <template v-slot:prepend>
            <v-icon icon="mdi-account-group" color="blue" size="24"></v-icon>
          </template>
          <v-list-item-title class="text-subtitle-1 font-weight-medium">
            Registros del equipo
          </v-list-item-title>
          <template v-slot:append>
            <v-badge v-if="pendientesCount > 0" color="error" :content="pendientesCount" inline></v-badge>
          </template>
        </v-list-item>
        
        <v-list-item :to="{ name: 'supervisor-registrar-actividad' }" @click="drawer = false" class="py-3">
          <template v-slot:prepend>
            <v-icon icon="mdi-plus-circle" color="green" size="24"></v-icon>
          </template>
          <v-list-item-title class="text-subtitle-1 font-weight-medium">
            Registrar Actividad
          </v-list-item-title>
        </v-list-item>
        
        <v-list-item :to="{ name: 'supervisor-registrar-compensacion' }" @click="drawer = false" class="py-3">
          <template v-slot:prepend>
            <v-icon icon="mdi-calendar-check" color="orange" size="24"></v-icon>
          </template>
          <v-list-item-title class="text-subtitle-1 font-weight-medium">
            Horas Reclamadas
          </v-list-item-title>
        </v-list-item>
        
        <v-list-item :to="{ name: 'supervisor-historial' }" @click="drawer = false" class="py-3">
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
const pendientesCount = ref(0)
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

// Función para cargar solicitudes pendientes del equipo
const cargarSolicitudesPendientes = async () => {
  try {
    const response = await authService.getHistorialSupervisor({})
    if (response?.success && response.data) {
      // Contar solicitudes pendientes del equipo
      const pendientes = response.data.filter(item => {
        const estado = item.estado || ''
        return estado.includes('Pendiente')
      })
      pendientesCount.value = pendientes.length
    }
  } catch (error) {
    console.error('Error al cargar solicitudes pendientes:', error)
  }
}

onMounted(async () => {
  const user = authService.getUsuario()
  if (!user) {
    router.push('/login')
    return
  }

  usuario.value = user
  
  // Cargar datos en paralelo
  await Promise.all([
    cargarHorasAFavor(),
    cargarSolicitudesPendientes()
  ])
  
  if (user.rol?.toLowerCase() !== 'supervisor') {
    const rol = user.rol?.toLowerCase()
    switch(rol) {
      case 'director':
        router.push('/director')
        break
      case 'colaborador':
      default:
        router.push('/colaborador')
        break
    }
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

/* Espaciado para los chips */
.v-chip {
  padding-left: 8px;
  padding-right: 8px;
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

/* Para pantallas muy pequeñas */
@media (max-width: 400px) {
  .v-toolbar-title.d-sm-none {
    display: none !important;
  }
}
</style>