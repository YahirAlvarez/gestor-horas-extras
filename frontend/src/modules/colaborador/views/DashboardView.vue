<template>
  <v-container>
    <v-card class="mb-6">
      <v-card-text class="text-center">
        <h1 class="text-h4 mb-2">Bienvenido, {{ usuarioNombre }}</h1>
        <p class="text-subtitle-1">{{ usuarioRol }}</p>
      </v-card-text>
    </v-card>

    <v-card class="mb-6">
      <v-card-title class="headline">
        <v-icon icon="mdi-chart-bar" start></v-icon>
        ESTADÍSTICAS
      </v-card-title>

      <v-card-text>
        <v-row class="mb-6">
          <v-col v-for="stat in estadisticas" :key="stat.titulo" cols="6" sm="3">
            <v-card :color="stat.color" dark>
              <v-card-text class="text-center">
                <div class="text-h5">{{ stat.valor }}</div>
                <div class="text-caption">{{ stat.titulo }}</div>
              </v-card-text>
            </v-card>
          </v-col>
        </v-row>

        <div class="d-flex flex-wrap justify-center mb-6">
          <v-btn v-for="(mes, index) in meses" :key="mes" class="ma-1"
            :color="index <= mesActualIndex ? 'primary' : 'grey-lighten-1'"
            :variant="index <= mesActualIndex ? 'flat' : 'outlined'" :class="{ 'mes-actual': index === mesActualIndex }"
            @click="cargarActividadesMes(index)">
            {{ mes }}
          </v-btn>

          <v-btn class="ma-1" color="secondary" variant="outlined" @click="cargarDatos">
            <v-icon start>mdi-refresh</v-icon>
            Actualizar
          </v-btn>
        </div>

        <v-row>
          <v-col cols="12" md="6">
            <v-card>
              <v-card-title>
                <!-- Icono cambiado a librito (mdi-book-open) -->
                <v-icon start>mdi-book-open</v-icon>
                Actividades Registradas
                <v-spacer></v-spacer>
                <v-chip color="info" size="small">
                  {{ actividadesRecientes.length }} registros
                </v-chip>
              </v-card-title>

              <v-card-text>
                <v-list v-if="actividadesRecientes.length > 0">
                  <v-list-item v-for="actividad in actividadesRecientes" :key="actividad.id" class="mb-2">
                    <template v-slot:prepend>
                      <v-icon :color="getColorEstatus(actividad.estado || actividad.estatus)">
                        {{ getIconEstatus(actividad.estado || actividad.estatus) }}
                      </v-icon>
                    </template>

                    <v-list-item-title class="font-weight-medium">
                      {{ actividad.titulo || actividad.descripcion_actividad }}
                    </v-list-item-title>

                    <v-list-item-subtitle class="mt-1">
                      <div>
                        <v-icon small class="mr-1">mdi-calendar</v-icon>
                        {{ formatFecha(actividad.fecha) }}
                      </div>
                      <div>
                        <v-icon small class="mr-1">mdi-clock</v-icon>
                        {{ actividad.hora_inicio }} - {{ actividad.hora_fin }}
                        ({{ actividad.horas || actividad.total_horas }} horas)
                      </div>
                    </v-list-item-subtitle>

                    <template v-slot:append>
                      <div class="d-flex align-center">
                        <v-chip :color="getColorEstatus(actividad.estado || actividad.estatus)" size="small" class="mr-2">
                          {{ actividad.estado || actividad.estatus }}
                        </v-chip>
                        <v-btn
                          icon="mdi-eye"
                          size="small"
                          variant="text"
                          color="primary"
                          @click="verDetalleActividad(actividad)"
                          title="Ver detalles completos"
                        ></v-btn>
                      </div>
                    </template>
                  </v-list-item>
                </v-list>

                <v-alert v-else type="info" class="mt-3">
                  <v-icon start>mdi-information</v-icon>
                  No hay actividades registradas aún.
                </v-alert>
              </v-card-text>
            </v-card>
          </v-col>

          <v-col cols="12" md="6">
            <v-card>
              <v-card-title>
                <v-icon start>mdi-clock</v-icon>
                Horas Reclamadas
                <v-spacer></v-spacer>
                <v-chip color="warning" size="small">
                  {{ horasReclamadas.length }} registros
                </v-chip>
              </v-card-title>

              <v-card-text>
                <v-list v-if="horasReclamadas.length > 0">
                  <v-list-item v-for="hora in horasReclamadas" :key="hora.id" class="mb-2">
                    <template v-slot:prepend>
                      <v-icon :color="getColorEstatus(hora.estado || hora.estatus)">
                        {{ getIconEstatus(hora.estado || hora.estatus) }}
                      </v-icon>
                    </template>

                    <v-list-item-title class="font-weight-medium">
                      {{ hora.titulo || hora.descripcion_compensacion || 'Solicitud de compensación' }}
                    </v-list-item-title>

                    <v-list-item-subtitle class="mt-1">
                      <div>
                        <v-icon small class="mr-1">mdi-calendar</v-icon>
                        {{ formatFecha(hora.fecha || hora.fecha_solicitud) }}
                      </div>
                      <div>
                        <v-icon small class="mr-1">mdi-clock</v-icon>
                        {{ hora.horas || hora.horas_reclamadas }} horas
                      </div>
                      <div v-if="hora.motivo || hora.descripcion">
                        <v-icon small class="mr-1">mdi-text</v-icon>
                        {{ truncarTexto(hora.motivo || hora.descripcion, 30) }}
                      </div>
                    </v-list-item-subtitle>

                    <template v-slot:append>
                      <div class="d-flex align-center">
                        <v-chip :color="getColorEstatus(hora.estado || hora.estatus)" size="small" class="mr-2">
                          {{ hora.estado || hora.estatus }}
                        </v-chip>
                        <v-btn
                          icon="mdi-eye"
                          size="small"
                          variant="text"
                          color="primary"
                          @click="verDetalleHora(hora)"
                          title="Ver detalles completos"
                        ></v-btn>
                      </div>
                    </template>
                  </v-list-item>
                </v-list>

                <v-alert v-else type="info" class="mt-3">
                  <v-icon start>mdi-information</v-icon>
                  No hay horas reclamadas registradas aún.
                </v-alert>
              </v-card-text>
            </v-card>
          </v-col>
        </v-row>
      </v-card-text>
    </v-card>
  </v-container>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import authService from '@/modules/auth/services/authService'

const router = useRouter()

const meses = [
  'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
  'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
]

const actividadesRecientes = ref([])
const horasReclamadas = ref([])
const estadisticasData = ref({})
const usuario = ref({})
const horasAFavor = ref(0)

const usuarioNombre = computed(() => usuario.value?.nombre || 'Usuario')
const usuarioRol = computed(() => usuario.value?.rol || 'Rol')

const mesActualIndex = computed(() => {
  return new Date().getMonth()
})

const estadisticas = computed(() => {
  const data = estadisticasData.value

  return [
    {
      titulo: 'Total de Actividades',
      valor: data.total_solicitudes || data.total_actividades || 0,
      color: 'primary'
    },
    {
      titulo: 'Aprobadas',
      valor: data.aprobadas || 0,
      color: 'success'
    },
    {
      titulo: 'Pendientes',
      valor: data.pendientes || 0,
      color: 'warning'
    },
    {
      titulo: 'Rechazadas',
      valor: data.rechazadas || 0,
      color: 'error'
    },
    {
      titulo: 'Mis Horas a Favor',
      valor: horasAFavor.value + 'h',
      color: 'info'
    }
  ]
})

const verDetalleActividad = (actividad) => {
  router.push({ 
    name: 'colaborador-detalles', 
    params: { id: actividad.id } 
  })
}

const verDetalleHora = (hora) => {
  router.push({ 
    name: 'colaborador-detalles-compensacion', 
    params: { id: hora.id } 
  })
}

const truncarTexto = (texto, longitud) => {
  if (!texto) return ''
  return texto.length > longitud ? texto.substring(0, longitud) + '...' : texto
}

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

const cargarHorasReclamadas = async (filtroMes = null) => {
  try {
    let params = { limit: 5 }
    
    if (filtroMes !== null) {
      const mesesNumeros = {
        'Enero': '01', 'Febrero': '02', 'Marzo': '03', 'Abril': '04',
        'Mayo': '05', 'Junio': '06', 'Julio': '07', 'Agosto': '08',
        'Septiembre': '09', 'Octubre': '10', 'Noviembre': '11', 'Diciembre': '12'
      }
      
      const anio = new Date().getFullYear()
      const mesNumero = mesesNumeros[meses[filtroMes]]
      
      params.fecha_desde = `${anio}-${mesNumero}-01`
      params.fecha_hasta = `${anio}-${mesNumero}-31`
    }

    const response = await authService.fetchWithAuth('/mis-compensaciones', params)

    if (response?.success && response.data) {
      horasReclamadas.value = Array.isArray(response.data) ? response.data.slice(0, 5) : []
    } else if (response?.data && Array.isArray(response.data)) {
      horasReclamadas.value = response.data.slice(0, 5)
    } else if (Array.isArray(response)) {
      horasReclamadas.value = response.slice(0, 5)
    } else {
      horasReclamadas.value = []
    }
  } catch (error) {
    horasReclamadas.value = []
  }
}

onMounted(async () => {
  const user = authService.getUsuario()
  if (user) {
    usuario.value = user
    await cargarDatos()
  }
})

const cargarDatos = async () => {
  try {
    const stats = await authService.getEstadisticas();

    if (stats?.success && stats.data) {
      estadisticasData.value = stats.data;
    } else if (stats?.data) {
      estadisticasData.value = stats.data;
    }

    const actividades = await authService.getMisActividades({
      limit: 5
    });

    if (actividades?.success && actividades.data) {
      actividadesRecientes.value = actividades.data.slice(0, 5);
    } else if (actividades?.data && Array.isArray(actividades.data)) {
      actividadesRecientes.value = actividades.data.slice(0, 5);
    } else if (Array.isArray(actividades)) {
      actividadesRecientes.value = actividades.slice(0, 5);
    } else {
      actividadesRecientes.value = [];
    }

    await cargarHorasAFavor()
    await cargarHorasReclamadas()

  } catch (error) {
    estadisticasData.value = {};
    actividadesRecientes.value = [];
    horasReclamadas.value = [];
    horasAFavor.value = 0;
  }
}

const cargarActividadesMes = async (mes) => {
  try {
    const mesesNumeros = {
      'Enero': '01', 'Febrero': '02', 'Marzo': '03', 'Abril': '04',
      'Mayo': '05', 'Junio': '06', 'Julio': '07', 'Agosto': '08',
      'Septiembre': '09', 'Octubre': '10', 'Noviembre': '11', 'Diciembre': '12'
    }

    const anio = new Date().getFullYear()
    const mesNumero = mesesNumeros[meses[mes]]
    const fechaDesde = `${anio}-${mesNumero}-01`

    const actividades = await authService.getMisActividades({
      fecha_desde: fechaDesde,
      fecha_hasta: `${anio}-${mesNumero}-31`
    })

    if (actividades?.success && actividades.data) {
      actividadesRecientes.value = actividades.data
    } else if (actividades?.data) {
      actividadesRecientes.value = actividades.data
    } else if (Array.isArray(actividades)) {
      actividadesRecientes.value = actividades
    }

    await cargarHorasReclamadas(mes)

  } catch (error) {
  }
}

const getColorEstatus = (estatus) => {
  if (!estatus) return 'grey'

  const estatusLower = estatus.toLowerCase()
  switch (estatusLower) {
    case 'aprobado': return 'success'
    case 'pendiente': return 'warning'
    case 'rechazado': return 'error'
    case 'utilizado': return 'info'
    default: return 'grey'
  }
}

const getIconEstatus = (estatus) => {
  if (!estatus) return 'mdi-information'

  const estatusLower = estatus.toLowerCase()
  switch (estatusLower) {
    case 'aprobado': return 'mdi-check-circle'
    case 'pendiente': return 'mdi-clock'
    case 'rechazado': return 'mdi-close-circle'
    case 'utilizado': return 'mdi-check-all'
    default: return 'mdi-information'
  }
}

const formatFecha = (fecha) => {
  if (!fecha) return 'Sin fecha'

  try {
    return new Date(fecha).toLocaleDateString('es-ES')
  } catch {
    return fecha
  }
}
</script>

<style scoped>
.mes-actual {
  font-weight: bold !important;
  border-width: 2px !important;
}

.v-btn.mes-actual {
  box-shadow: 0 3px 5px -1px rgba(0, 0, 0, 0.2), 0 6px 10px 0 rgba(0, 0, 0, 0.14), 0 1px 18px 0 rgba(0, 0, 0, 0.12);
}

.w-100 {
  width: 100%;
}
</style>