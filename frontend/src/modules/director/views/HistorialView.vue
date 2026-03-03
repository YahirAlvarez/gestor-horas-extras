<template>
  <v-container>
    <v-card class="mb-6">
      <v-card-text class="text-center">
        <h1 class="text-h4">Historial General del Equipo</h1>
        <p class="text-subtitle-1 mt-2">Consulta actividades y compensaciones de todo el equipo</p>
      </v-card-text>
    </v-card>

    <v-card class="mb-6">
      <v-row class="mt-6">
          <v-col cols="6" sm="3" v-for="(stat, index) in estadisticasCards" :key="index">
            <v-card :color="stat.color" dark>
              <v-card-text class="text-center">
                <div class="text-h5">{{ stat.valor }}</div>
                <div class="text-caption">{{ stat.titulo }}</div>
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
            <v-select v-model="filtroEstatus" :items="opcionesEstatus" label="Estatus" clearable
              prepend-icon="mdi-filter-variant"></v-select>
          </v-col>
          <v-col cols="12" sm="3">
            <v-select v-model="filtroTipo" :items="opcionesTipo" label="Tipo" clearable
              prepend-icon="mdi-format-list-bulleted-type"></v-select>
          </v-col>
          <v-col cols="12" sm="3">
            <v-select v-model="filtroRol" :items="opcionesRol" label="Rol del Usuario" clearable
              prepend-icon="mdi-account-group"></v-select>
          </v-col>
          <v-col cols="12" sm="3">
            <v-menu v-model="menuFechaInicio" :close-on-content-click="false">
              <template v-slot:activator="{ props }">
                <v-text-field v-model="filtroFechaInicio" label="Fecha desde" prepend-icon="mdi-calendar" readonly
                  v-bind="props"></v-text-field>
              </template>
              <v-date-picker v-model="filtroFechaInicio" @update:model-value="menuFechaInicio = false"
                width="280"></v-date-picker>
            </v-menu>
          </v-col>
          <v-col cols="12" sm="3">
            <v-menu v-model="menuFechaFin" :close-on-content-click="false">
              <template v-slot:activator="{ props }">
                <v-text-field v-model="filtroFechaFin" label="Fecha hasta" prepend-icon="mdi-calendar" readonly
                  v-bind="props"></v-text-field>
              </template>
              <v-date-picker v-model="filtroFechaFin" @update:model-value="menuFechaFin = false"
                width="280"></v-date-picker>
            </v-menu>
          </v-col>
        </v-row>

        <div class="d-flex justify-end mt-4">
          <v-btn color="primary" @click="aplicarFiltros" :loading="cargando">
            <v-icon left>mdi-magnify</v-icon>
            Aplicar Filtros
          </v-btn>

          <v-btn class="ml-2" color="secondary" @click="limpiarFiltros">
            <v-icon left>mdi-filter-remove</v-icon>
            Limpiar
          </v-btn>
        </div>
      </v-card-text>
    </v-card>

    <v-card>
      <v-card-title>
        <v-icon start>mdi-history</v-icon>
        Historial Completo
        <v-spacer></v-spacer>
        <v-chip color="info" size="small" class="mr-2">
          <v-icon start size="small">mdi-clock</v-icon>
          {{ estadisticasCards[1].valor }} actividades
        </v-chip>
        <v-chip color="warning" size="small">
          <v-icon start size="small">mdi-calendar-check</v-icon>
          {{ estadisticasCards[2].valor }} compensaciones
        </v-chip>
      </v-card-title>

      <v-card-text>
        <v-data-table :headers="headersHistorial" :items="historialFiltrado" :items-per-page="10" :loading="cargando"
          class="elevation-1" :sort-by="[{ key: 'fecha', order: 'desc' }]">
          <template v-slot:item.fecha="{ item }">
            {{ formatFecha(item.fecha) }}
          </template>

          <template v-slot:item.usuario="{ item }">
            <div>
              <div class="font-weight-medium">{{ item.colaborador_nombre || item.usuario?.nombre || 'N/A' }}</div>
              <v-chip size="x-small" color="grey" class="mt-1">
                {{ item.usuario_rol || item.usuario?.rol || 'Colaborador' }}
              </v-chip>
            </div>
          </template>

          <template v-slot:item.tipo="{ item }">
            <v-chip :color="item.type === 'actividad' ? 'primary' : 'warning'" size="small" variant="outlined">
              <v-icon start size="small">
                {{ item.type === 'actividad' ? 'mdi-clock' : 'mdi-calendar-check' }}
              </v-icon>
              {{ item.type === 'actividad' ? 'Actividad' : 'Compensación' }}
            </v-chip>
          </template>

          <template v-slot:item.horario="{ item }">
            <template v-if="item.type === 'actividad'">
              {{ item.hora_inicio }} - {{ item.hora_fin }}
            </template>
            <template v-else>
              <div class="text-caption">Para: {{ formatFecha(item.fecha_compensacion) }}</div>
            </template>
          </template>

          <template v-slot:item.duracion="{ item }">
            <v-chip size="small" color="primary" variant="outlined">
              {{ item.total_horas }} h
            </v-chip>
          </template>

          <template v-slot:item.descripcion="{ item }">
            <div>
              <div class="font-weight-medium">{{ item.titulo || 'Sin título' }}</div>
              <div class="text-caption text-truncate" style="max-width: 300px;">
                {{ item.descripcion_actividad || item.motivo || 'Sin descripción' }}
              </div>
            </div>
          </template>

          <template v-slot:item.supervisor="{ item }">
            <div v-if="item.supervisor_nombre">
              <div>{{ item.supervisor_nombre }}</div>
              <div class="text-caption text-grey">Supervisor</div>
            </div>
            <div v-else-if="item.usuario_rol === 'Supervisor'">
              <v-chip size="x-small" color="blue">Propias</v-chip>
            </div>
            <div v-else class="text-caption text-grey">No asignado</div>
          </template>

          <template v-slot:item.estatus="{ item }">
            <v-chip :color="getColorEstatus(item.estado)" size="small">
              <v-icon start size="small">{{ getIconEstatus(item.estado) }}</v-icon>
              {{ formatEstatus(item.estado) }}
            </v-chip>
          </template>

          <template v-slot:item.acciones="{ item }">
            <v-btn size="small" color="primary" variant="text" @click="verDetalles(item)">
              <v-icon start size="small">mdi-eye</v-icon>
              Ver
            </v-btn>
          </template>

          <template v-slot:no-data>
            <div class="text-center py-12">
              <v-icon size="64" color="grey-lighten-2" class="mb-4">mdi-clock-off</v-icon>
              <div class="text-h6 text-grey">No hay registros</div>
              <div v-if="historial.length > 0" class="text-caption mt-2 text-grey">
                Hay {{ historial.length }} registros pero no coinciden con los filtros
              </div>
              <div v-else class="text-caption mt-2 text-grey">
                No hay actividades o compensaciones registradas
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

const historial = ref([])
const cargando = ref(false)
const filtroEstatus = ref('')
const filtroTipo = ref('')
const filtroRol = ref('')
const filtroFechaInicio = ref('')
const filtroFechaFin = ref('')
const menuFechaInicio = ref(false)
const menuFechaFin = ref(false)

const opcionesEstatus = [
  { title: 'Todos', value: '' },
  { title: 'Pendiente Director', value: 'Pendiente Director' },
  { title: 'Pendiente Supervisor', value: 'Pendiente Supervisor' },
  { title: 'Aprobado', value: 'Aprobado' },
  { title: 'Rechazado', value: 'Rechazado' },
  { title: 'Utilizado', value: 'Utilizado' }
]

const opcionesTipo = [
  { title: 'Todos', value: '' },
  { title: 'Actividad', value: 'actividad' },
  { title: 'Compensación', value: 'compensacion' }
]

const opcionesRol = [
  { title: 'Todos', value: '' },
  { title: 'Colaborador', value: 'Colaborador' },
  { title: 'Supervisor', value: 'Supervisor' },
  { title: 'Director', value: 'Director' }
]

const headersHistorial = [
  { title: 'Fecha', key: 'fecha', align: 'start', width: '120px' },
  { title: 'Usuario', key: 'usuario', align: 'start', width: '150px' },
  { title: 'Tipo', key: 'tipo', align: 'center', width: '130px' },
  { title: 'Horario/Fecha Comp.', key: 'horario', align: 'center', width: '140px' },
  { title: 'Horas', key: 'duracion', align: 'center', width: '100px' },
  { title: 'Descripción', key: 'descripcion', align: 'start', width: '250px' },
  { title: 'Supervisor', key: 'supervisor', align: 'start', width: '120px' },
  { title: 'Estatus', key: 'estatus', align: 'center', width: '140px' },
  { title: 'Acciones', key: 'acciones', align: 'center', sortable: false, width: '100px' }
]

const historialFiltrado = computed(() => {
  let resultado = [...historial.value]

  if (filtroTipo.value) {
    resultado = resultado.filter(item => item.type === filtroTipo.value)
  }

  if (filtroEstatus.value) {
    resultado = resultado.filter(item => item.estado === filtroEstatus.value)
  }

  if (filtroRol.value) {
    resultado = resultado.filter(item => (item.usuario_rol || item.usuario?.rol) === filtroRol.value)
  }

  if (filtroFechaInicio.value) {
    resultado = resultado.filter(item => item.fecha >= filtroFechaInicio.value)
  }

  if (filtroFechaFin.value) {
    resultado = resultado.filter(item => item.fecha <= filtroFechaFin.value)
  }

  return resultado
})

const estadisticasCards = computed(() => {
  const total = historialFiltrado.value.length
  const actividades = historialFiltrado.value.filter(item => item.type === 'actividad').length
  const compensaciones = historialFiltrado.value.filter(item => item.type === 'compensacion').length
  const aprobadas = historialFiltrado.value.filter(item => item.estado === 'Aprobado').length
  const pendientesDirector = historialFiltrado.value.filter(item => 
    item.estado === 'Pendiente Director'
  ).length

  return [
    { titulo: 'Total Registros', valor: total, color: 'primary' },
    { titulo: 'Actividades', valor: actividades, color: 'blue' },
    { titulo: 'Compensaciones', valor: compensaciones, color: 'orange' },
    { titulo: 'Aprobadas', valor: aprobadas, color: 'success' },
    { titulo: 'Pend. Director', valor: pendientesDirector, color: 'warning' }
  ]
})

onMounted(async () => {
  await cargarHistorial()
})

const cargarHistorial = async () => {
  try {
    cargando.value = true

    const params = {}

    if (filtroEstatus.value) {
      params.estatus = filtroEstatus.value
    }

    if (filtroFechaInicio.value) {
      params.fecha_inicio = filtroFechaInicio.value
    }

    if (filtroFechaFin.value) {
      params.fecha_fin = filtroFechaFin.value
    }

    const response = await authService.fetchWithAuth('/historial/director', { params })

    if (response?.success) {
      historial.value = response.data || []
    } else {
      historial.value = []
    }

  } catch (error) {
    console.error('Error cargando historial:', error)
    historial.value = []
  } finally {
    cargando.value = false
  }
}

const aplicarFiltros = async () => {
  await cargarHistorial()
}

const limpiarFiltros = () => {
  filtroEstatus.value = ''
  filtroTipo.value = ''
  filtroRol.value = ''
  filtroFechaInicio.value = ''
  filtroFechaFin.value = ''
  cargarHistorial()
}

const verDetalles = (item) => {
  if (item.type === 'actividad') {
    router.push({
      name: 'director-detalles',
      params: { id: item.id }
    })
  } else {
    router.push({
      name: 'director-detalles-compensacion',
      params: { id: item.id }
    })
  }
}

const formatEstatus = (estatus) => {
  const estatusMap = {
    'pendiente': 'Pendiente',
    'pendiente_supervisor': 'Pendiente Supervisor',
    'aprobado_supervisor': 'Aprobado Supervisor',
    'pendiente_director': 'Pendiente Director',
    'aprobado': 'Aprobado',
    'rechazado': 'Rechazado',
    'utilizado': 'Utilizado'
  }
  return estatusMap[estatus] || estatus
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