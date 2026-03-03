<template>
  <v-container>
    <!-- Título -->
    <v-card class="mb-6">
      <v-card-text class="text-center">
        <h1 class="text-h4">Mi Historial</h1>
        <p class="text-subtitle-1 mt-2">Consulta tu historial de horas extras y compensaciones</p>
      </v-card-text>
    </v-card>

    <!-- Filtros -->
    <v-card class="mb-6">
      <!-- Estadísticas -->
    <v-row class="mt-6">
      <v-col cols="6" sm="3">
        <v-card color="primary" dark>
          <v-card-text class="text-center">
            <div class="text-h5">{{ estadisticas.total }}</div>
            <div class="text-caption">Total Registros</div>
          </v-card-text>
        </v-card>
      </v-col>
      <v-col cols="6" sm="3">
        <v-card color="blue" dark>
          <v-card-text class="text-center">
            <div class="text-h5">{{ estadisticas.actividades }}</div>
            <div class="text-caption">Actividades</div>
          </v-card-text>
        </v-card>
      </v-col>
      <v-col cols="6" sm="3">
        <v-card color="orange" dark>
          <v-card-text class="text-center">
            <div class="text-h5">{{ estadisticas.compensaciones }}</div>
            <div class="text-caption">Horas Reclamadas</div>
          </v-card-text>
        </v-card>
      </v-col>
      <v-col cols="6" sm="3">
        <v-card color="success" dark>
          <v-card-text class="text-center">
            <div class="text-h5">{{ estadisticas.aprobadas }}</div>
            <div class="text-caption">Aprobadas</div>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>
      <v-card-title class="text-h6">
        <v-icon start>mdi-filter</v-icon>
        Filtros
      </v-card-title>
      <v-card-text>
        <v-row>
          <v-col cols="12" sm="3">
            <v-select
              v-model="filtroEstatus"
              :items="opcionesEstatus"
              label="Estatus"
              clearable
              prepend-icon="mdi-filter-variant"
            ></v-select>
          </v-col>
          <v-col cols="12" sm="3">
            <v-select
              v-model="filtroTipo"
              :items="opcionesTipo"
              label="Tipo"
              clearable
              prepend-icon="mdi-format-list-bulleted-type"
            ></v-select>
          </v-col>
          <v-col cols="12" sm="3">
            <v-menu
              v-model="menuFechaInicio"
              :close-on-content-click="false"
            >
              <template v-slot:activator="{ props }">
                <v-text-field
                  v-model="filtroFechaInicio"
                  label="Fecha desde"
                  prepend-icon="mdi-calendar"
                  readonly
                  v-bind="props"
                ></v-text-field>
              </template>
              <v-date-picker
                v-model="filtroFechaInicio"
                @update:model-value="menuFechaInicio = false"
                width="280"
              ></v-date-picker>
            </v-menu>
          </v-col>
          <v-col cols="12" sm="3">
            <v-menu
              v-model="menuFechaFin"
              :close-on-content-click="false"
            >
              <template v-slot:activator="{ props }">
                <v-text-field
                  v-model="filtroFechaFin"
                  label="Fecha hasta"
                  prepend-icon="mdi-calendar"
                  readonly
                  v-bind="props"
                ></v-text-field>
              </template>
              <v-date-picker
                v-model="filtroFechaFin"
                @update:model-value="menuFechaFin = false"
                width="280"
              ></v-date-picker>
            </v-menu>
          </v-col>
        </v-row>
        
        <div class="d-flex justify-end mt-4">
          <v-btn
            color="primary"
            @click="cargarHistorial"
            :loading="cargando"
          >
            <v-icon left>mdi-magnify</v-icon>
            Aplicar Filtros
          </v-btn>
          
          <v-btn
            class="ml-2"
            color="secondary"
            @click="limpiarFiltros"
          >
            <v-icon left>mdi-filter-remove</v-icon>
            Limpiar
          </v-btn>
        </div>
      </v-card-text>
    </v-card>

    <!-- Tabla de Historial -->
    <v-card>
      <v-card-title>
        <v-icon start>mdi-history</v-icon>
        Historial de Solicitudes
        <v-spacer></v-spacer>
        <v-chip color="info" size="small" class="mr-2">
          <v-icon start size="small">mdi-clock</v-icon>
          {{ estadisticas.actividades }} Actividades
        </v-chip>
        <v-chip color="warning" size="small">
          <v-icon start size="small">mdi-calendar-check</v-icon>
          {{ estadisticas.compensaciones }} Horas Reclamadas
        </v-chip>
      </v-card-title>
      
      <v-card-text>
        <v-data-table
          :headers="headersHistorial"
          :items="historialFiltrado"
          :items-per-page="10"
          :loading="cargando"
          class="elevation-1"
          :sort-by="[{ key: 'fecha', order: 'desc' }]"
        >
          <template v-slot:item.fecha="{ item }">
            <div class="text-caption">
              {{ formatFecha(item.type === 'actividad' ? item.fecha : item.created_at) }}
            </div>
          </template>

          <template v-slot:item.tipo="{ item }">
            <v-chip
              :color="item.type === 'actividad' ? 'primary' : 'warning'"
              size="small"
              variant="outlined"
            >
              <v-icon start size="small">
                {{ item.type === 'actividad' ? 'mdi-clock' : 'mdi-calendar-check' }}
              </v-icon>
              {{ item.type === 'actividad' ? 'Actividades' : 'Horas Reclamadas' }}
            </v-chip>
          </template>

          <template v-slot:item.detalle="{ item }">
            <div>
              <div class="font-weight-medium">
                {{ item.type === 'actividad' ? item.titulo : 'Solicitud de Compensación' }}
              </div>
              <div class="text-caption text-truncate" style="max-width: 300px;">
                {{ item.type === 'actividad' ? item.descripcion_actividad : item.motivo }}
              </div>
              <div v-if="item.type === 'actividad'" class="text-caption text-grey mt-1">
                <v-icon x-small>mdi-clock-outline</v-icon>
                {{ item.hora_inicio }} - {{ item.hora_fin }}
              </div>
              <div v-if="item.type === 'compensacion'" class="text-caption text-grey mt-1">
                <v-icon x-small>mdi-calendar</v-icon>
                Para usar el: {{ formatFecha(item.fecha_compensacion) }}
              </div>
            </div>
          </template>

          <template v-slot:item.horas="{ item }">
            <v-chip size="small" color="primary" variant="outlined">
              {{ item.total_horas }} h
            </v-chip>
          </template>

          <template v-slot:item.estatus="{ item }">
            <v-chip :color="getColorEstatus(item.estado)" size="small">
              <v-icon start size="small">{{ getIconEstatus(item.estado) }}</v-icon>
              {{ item.estado }}
            </v-chip>
          </template>

          <template v-slot:item.acciones="{ item }">
            <v-btn
              size="small"
              color="primary"
              variant="text"
              @click="verDetalles(item)"
            >
              <v-icon start size="small">mdi-eye</v-icon>
              Ver
            </v-btn>
          </template>

          <template v-slot:no-data>
            <div class="text-center py-12">
              <v-icon size="64" color="grey-lighten-2" class="mb-4">mdi-clock-off</v-icon>
              <div class="text-h6 text-grey">No hay registros en tu historial</div>
              <div v-if="historial.length > 0" class="text-caption mt-2 text-grey">
                Hay {{ historial.length }} registros pero no coinciden con los filtros
              </div>
              <div v-else class="text-caption mt-2 text-grey">
                Comienza registrando tus horas extras o solicitando compensaciones
              </div>
            </div>
          </template>
        </v-data-table>
      </v-card-text>
    </v-card>
  </v-container>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import authService from '@/modules/auth/services/authService'

const router = useRouter()

// Variables reactivas
const historial = ref([])
const cargando = ref(false)
const filtroEstatus = ref('')
const filtroTipo = ref('')
const filtroFechaInicio = ref('')
const filtroFechaFin = ref('')
const menuFechaInicio = ref(false)
const menuFechaFin = ref(false)

// Opciones para filtros
const opcionesEstatus = [
  { title: 'Todos', value: '' },
  { title: 'Pendiente', value: 'Pendiente' },
  { title: 'Aprobado', value: 'Aprobado' },
  { title: 'Rechazado', value: 'Rechazado' },
  { title: 'Utilizado', value: 'Utilizado' }
]

const opcionesTipo = [
  { title: 'Todos', value: '' },
  { title: 'Actividades', value: 'actividad' },
  { title: 'Horas Reclamadas', value: 'compensacion' }
]

// Headers para la tabla
const headersHistorial = [
  { title: 'Fecha', key: 'fecha', align: 'start', width: '100px' },
  { title: 'Tipo', key: 'tipo', align: 'center', width: '120px' },
  { title: 'Detalle', key: 'detalle', align: 'start', width: '350px' },
  { title: 'Horas', key: 'horas', align: 'center', width: '80px' },
  { title: 'Estatus', key: 'estatus', align: 'center', width: '140px' },
  { title: 'Acciones', key: 'acciones', align: 'center', sortable: false, width: '80px' }
]

// Computed properties
const historialFiltrado = computed(() => {
  let resultado = [...historial.value]
  
  if (filtroTipo.value) {
    resultado = resultado.filter(item => item.type === filtroTipo.value)
  }
  
  if (filtroEstatus.value) {
    resultado = resultado.filter(item => item.estado === filtroEstatus.value)
  }
  
  if (filtroFechaInicio.value) {
    resultado = resultado.filter(item => {
      const fechaItem = item.type === 'actividad' ? item.fecha : item.created_at
      return fechaItem >= filtroFechaInicio.value
    })
  }
  
  if (filtroFechaFin.value) {
    resultado = resultado.filter(item => {
      const fechaItem = item.type === 'actividad' ? item.fecha : item.created_at
      return fechaItem <= filtroFechaFin.value
    })
  }
  
  return resultado
})

const estadisticas = computed(() => {
  const filtrado = historialFiltrado.value
  
  return {
    total: filtrado.length,
    actividades: filtrado.filter(item => item.type === 'actividad').length,
    compensaciones: filtrado.filter(item => item.type === 'compensacion').length,
    aprobadas: filtrado.filter(item => 
      item.estado === 'Aprobado' || item.estado === 'Utilizado'
    ).length
  }
})

onMounted(async () => {
  await cargarHistorial()
})

const cargarHistorial = async () => {
  try {
    cargando.value = true
    
    const params = {}
    if (filtroEstatus.value) params.estatus = filtroEstatus.value
    if (filtroFechaInicio.value) params.fecha_inicio = filtroFechaInicio.value
    if (filtroFechaFin.value) params.fecha_fin = filtroFechaFin.value

    const response = await authService.getHistorialCombinado(params)
    
    if (response?.success && response.data) {
      historial.value = response.data
    } else {
      historial.value = []
    }
    
  } catch (error) {
    historial.value = []
  } finally {
    cargando.value = false
  }
}

const limpiarFiltros = () => {
  filtroEstatus.value = ''
  filtroTipo.value = ''
  filtroFechaInicio.value = ''
  filtroFechaFin.value = ''
  cargarHistorial()
}

const verDetalles = (item) => {
  if (item.type === 'actividad') {
    router.push({ 
      name: 'colaborador-detalles', 
      params: { id: item.id } 
    })
  } else {
    router.push({ 
      name: 'colaborador-detalles-compensacion', 
      params: { id: item.id } 
    })
  }
}

const getColorEstatus = (estatus) => {
  if (!estatus) return 'grey'
  
  const estatusLower = estatus.toLowerCase()
  if (estatusLower.includes('pendiente')) return 'warning'
  if (estatusLower.includes('aprobado')) return 'success'
  if (estatusLower.includes('rechazado')) return 'error'
  if (estatusLower.includes('utilizado')) return 'info'
  return 'grey'
}

const getIconEstatus = (estatus) => {
  if (!estatus) return 'mdi-help-circle'
  
  const estatusLower = estatus.toLowerCase()
  if (estatusLower.includes('pendiente')) return 'mdi-clock'
  if (estatusLower.includes('aprobado')) return 'mdi-check-circle'
  if (estatusLower.includes('rechazado')) return 'mdi-close-circle'
  if (estatusLower.includes('utilizado')) return 'mdi-check-all'
  return 'mdi-help-circle'
}

const formatFecha = (fecha) => {
  if (!fecha) return 'Sin fecha'
  
  try {
    return new Date(fecha).toLocaleDateString('es-ES', {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric'
    })
  } catch {
    return fecha
  }
}
</script>

<style scoped>
.v-data-table {
  border-radius: 8px;
}

.v-chip {
  border-radius: 6px;
}

.v-card {
  border-radius: 12px;
}
</style>