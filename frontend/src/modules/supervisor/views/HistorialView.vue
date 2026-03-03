<template>
  <v-container>
    <!-- Título -->
    <v-card class="mb-6">
      <v-card-text class="text-center">
        <h1 class="text-h4">Historial de Actividades y Horas Reclamadas</h1>
        <p class="text-subtitle-1 mt-2">Consulta tu historial personal y el de tu equipo</p>
      </v-card-text>
    </v-card>

    <!-- Pestañas de historial -->
    <v-card>
      <v-tabs v-model="tab" bg-color="transparent" grow>
        <v-tab value="personal" :class="tab === 'personal' ? 'blue-tab' : 'grey-tab'">
          <v-icon left>mdi-account</v-icon>
          Mi Historial
        </v-tab>
        <v-tab value="equipo" :class="tab === 'equipo' ? 'green-tab' : 'grey-tab'">
          <v-icon left>mdi-account-group</v-icon>
          Historial del Equipo
        </v-tab>
      </v-tabs>

      <v-divider></v-divider>

      <v-card-text>
        <v-window v-model="tab">
          <!-- ===== PESTAÑA 1: MI HISTORIAL PERSONAL ===== -->
          <v-window-item value="personal">
            <!-- Estadísticas personales -->
            <v-row class="mb-6 mt-2">
              <v-col cols="6" sm="3" v-for="(stat, index) in estadisticasPersonales" :key="index">
                <v-card :color="stat.color" dark>
                  <v-card-text class="text-center">
                    <div class="text-h5">{{ stat.valor }}</div>
                    <div class="text-caption">{{ stat.titulo }}</div>
                  </v-card-text>
                </v-card>
              </v-col>
            </v-row>

            <!-- Filtros personales -->
            <v-card class="mb-6" variant="outlined">
              <v-card-title class="text-subtitle-1">
                <v-icon start>mdi-filter</v-icon>
                Filtros - Mi Historial
              </v-card-title>
              <v-card-text>
                <v-row>
                  <v-col cols="12" sm="4">
                    <v-select v-model="filtroPersonal.estatus" :items="opcionesEstatus" label="Estatus" clearable
                      prepend-icon="mdi-filter-variant"></v-select>
                  </v-col>
                  <v-col cols="12" sm="4">
                    <v-select v-model="filtroPersonal.tipo" :items="opcionesTipoPersonal" label="Tipo" clearable
                      prepend-icon="mdi-format-list-bulleted-type"></v-select>
                  </v-col>
                  <v-col cols="12" sm="4">
                    <v-text-field v-model="filtroPersonal.fechaInicio" label="Fecha desde" type="date"
                      prepend-icon="mdi-calendar" clearable></v-text-field>
                  </v-col>
                  <v-col cols="12" sm="4">
                    <v-text-field v-model="filtroPersonal.fechaFin" label="Fecha hasta" type="date"
                      prepend-icon="mdi-calendar" clearable></v-text-field>
                  </v-col>
                </v-row>

                <div class="d-flex justify-end mt-4">
                  <v-btn color="primary" @click="aplicarFiltrosPersonales" size="small" :loading="cargandoPersonal">
                    <v-icon left>mdi-magnify</v-icon>
                    Aplicar
                  </v-btn>
                  <v-btn class="ml-2" color="secondary" @click="limpiarFiltrosPersonales" size="small">
                    <v-icon left>mdi-filter-remove</v-icon>
                    Limpiar
                  </v-btn>
                </div>
              </v-card-text>
            </v-card>

            <!-- Tabla de Mi Historial -->
            <v-card>
              <v-card-title>
                <v-icon start>mdi-history</v-icon>
                Mis Solicitudes
                <v-spacer></v-spacer>
                <v-chip color="blue" size="small" class="mr-2">
                  <v-icon start size="small">mdi-clock</v-icon>
                  {{ estadisticasPersonales[1].valor }} actividades
                </v-chip>
                <v-chip color="orange" size="small">
                  <v-icon start size="small">mdi-calendar-check</v-icon>
                  {{ estadisticasPersonales[2].valor }} horas reclamadas
                </v-chip>
              </v-card-title>

              <v-card-text>
                <v-data-table :headers="headersHistorialPersonal" :items="historialPersonalFiltrado"
                  :items-per-page="10" :loading="cargandoPersonal" class="elevation-1"
                  :sort-by="[{ key: 'fecha', order: 'desc' }]">
                  <template v-slot:item.fecha="{ item }">
                    {{ formatFecha(item.fecha) }}
                  </template>

                  <template v-slot:item.tipo="{ item }">
                    <v-chip :color="item.type === 'actividad' ? 'primary' : 'warning'" size="small" variant="outlined">
                      <v-icon start size="small">
                        {{ item.type === 'actividad' ? 'mdi-clock' : 'mdi-calendar-check' }}
                      </v-icon>
                      {{ item.type === 'actividad' ? 'Actividad' : 'Horas Reclamadas' }}
                    </v-chip>
                  </template>

                  <template v-slot:item.horario="{ item }">
                    <template v-if="item.type === 'actividad'">
                      {{ item.hora_inicio }} - {{ item.hora_fin }}
                    </template>
                    <template v-else>
                      <div class="text-caption">Compensación: {{ formatFecha(item.fecha_compensacion) }}</div>
                    </template>
                  </template>

                  <template v-slot:item.duracion="{ item }">
                    <v-chip size="small" :color="item.type === 'actividad' ? 'primary' : 'warning'" variant="outlined">
                      {{ item.total_horas || item.horas_solicitadas || 0 }} h
                    </v-chip>
                  </template>

                  <template v-slot:item.descripcion="{ item }">
                    <div>
                      <div class="font-weight-medium">{{ item.titulo || item.titulo_actividad || 'Sin título' }}</div>
                      <div class="text-caption text-truncate" style="max-width: 300px;">
                        {{ item.descripcion_actividad || item.motivo || item.descripcion_compensacion || 'Sin descripción' }}
                      </div>
                    </div>
                  </template>

                  <template v-slot:item.estatus="{ item }">
                    <v-chip :color="getColorEstatus(item.estado || item.estatus)" size="small">
                      <v-icon start size="small">{{ getIconEstatus(item.estado || item.estatus) }}</v-icon>
                      {{ item.estado || item.estatus }}
                    </v-chip>
                  </template>

                  <template v-slot:item.acciones="{ item }">
                    <v-btn size="small" color="primary" variant="text" @click="verDetalles(item, 'personal')">
                      <v-icon start size="small">mdi-eye</v-icon>
                      Ver
                    </v-btn>
                  </template>

                  <template v-slot:no-data>
                    <div class="text-center py-12">
                      <v-icon size="64" color="grey-lighten-2" class="mb-4">mdi-clock-off</v-icon>
                      <div class="text-h6 text-grey">No tienes registros</div>
                      <div class="text-caption mt-2 text-grey">
                        No has registrado actividades ni horas reclamadas
                      </div>
                    </div>
                  </template>
                </v-data-table>
              </v-card-text>
            </v-card>
          </v-window-item>

          <!-- ===== PESTAÑA 2: HISTORIAL DEL EQUIPO ===== -->
          <v-window-item value="equipo">
            <!-- Estadísticas del equipo -->
            <v-row class="mb-6 mt-2">
              <v-col cols="6" sm="3" v-for="(stat, index) in estadisticasEquipo" :key="index">
                <v-card :color="stat.color" dark>
                  <v-card-text class="text-center">
                    <div class="text-h5">{{ stat.valor }}</div>
                    <div class="text-caption">{{ stat.titulo }}</div>
                  </v-card-text>
                </v-card>
              </v-col>
            </v-row>

            <!-- Filtros del equipo -->
            <v-card class="mb-6" variant="outlined">
              <v-card-title class="text-subtitle-1">
                <v-icon start>mdi-filter</v-icon>
                Filtros - Historial del Equipo
              </v-card-title>
              <v-card-text>
                <v-row>
                  <v-col cols="12" sm="4">
                    <v-autocomplete v-model="filtroEquipo.colaborador" :items="colaboradoresFiltro" label="Colaborador"
                      clearable item-title="nombre" item-value="nombre" prepend-icon="mdi-account"
                      :loading="cargandoColaboradores" no-data-text="No hay colaboradores disponibles"></v-autocomplete>
                  </v-col>
                  <v-col cols="12" sm="4">
                    <v-select v-model="filtroEquipo.estatus" :items="opcionesEstatus" label="Estatus" clearable
                      prepend-icon="mdi-filter-variant"></v-select>
                  </v-col>
                  <v-col cols="12" sm="4">
                    <v-select v-model="filtroEquipo.tipo" :items="opcionesTipoEquipo" label="Tipo" clearable
                      prepend-icon="mdi-format-list-bulleted-type"></v-select>
                  </v-col>
                  <v-col cols="12" sm="4">
                    <v-text-field v-model="filtroEquipo.fechaInicio" label="Fecha desde" type="date"
                      prepend-icon="mdi-calendar" clearable></v-text-field>
                  </v-col>
                  <v-col cols="12" sm="4">
                    <v-text-field v-model="filtroEquipo.fechaFin" label="Fecha hasta" type="date"
                      prepend-icon="mdi-calendar" clearable></v-text-field>
                  </v-col>
                </v-row>

                <div class="d-flex justify-end mt-4">
                  <v-btn color="primary" @click="aplicarFiltrosEquipo" :loading="cargandoEquipo" size="small">
                    <v-icon left>mdi-magnify</v-icon>
                    Aplicar
                  </v-btn>
                  <v-btn class="ml-2" color="secondary" @click="limpiarFiltrosEquipo" size="small">
                    <v-icon left>mdi-filter-remove</v-icon>
                    Limpiar
                  </v-btn>
                </div>
              </v-card-text>
            </v-card>

            <!-- Tabla de Historial del Equipo -->
            <v-card>
              <v-card-title>
                <v-icon start>mdi-account-group</v-icon>
                Solicitudes del Equipo
                <v-spacer></v-spacer>
                <v-chip color="blue" size="small" class="mr-2">
                  <v-icon start size="small">mdi-clock</v-icon>
                  {{ estadisticasEquipo[1].valor }} actividades
                </v-chip>
                <v-chip color="orange" size="small">
                  <v-icon start size="small">mdi-calendar-check</v-icon>
                  {{ estadisticasEquipo[2].valor }} compensaciones
                </v-chip>
              </v-card-title>

              <v-card-text>
                <v-data-table :headers="headersHistorialEquipo" :items="historialEquipoFiltrado" :items-per-page="10"
                  :loading="cargandoEquipo" class="elevation-1" :sort-by="[{ key: 'fecha', order: 'desc' }]">
                  <template v-slot:item.colaborador="{ item }">
                    <div class="d-flex align-center">
                      <v-avatar size="28" color="blue-lighten-5" class="mr-2">
                        <span class="text-caption">{{ getIniciales(item.colaborador) }}</span>
                      </v-avatar>
                      {{ item.colaborador }}
                    </div>
                  </template>

                  <template v-slot:item.fecha="{ item }">
                    {{ formatFecha(item.fecha) }}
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
                    <v-chip size="small" :color="item.type === 'actividad' ? 'primary' : 'warning'" variant="outlined">
                      {{ item.total_horas || item.horas_solicitadas || 0 }} h
                    </v-chip>
                  </template>

                  <template v-slot:item.descripcion="{ item }">
                    <div>
                      <div class="font-weight-medium">{{ item.titulo || item.titulo_actividad || 'Sin título' }}</div>
                      <div class="text-caption text-truncate" style="max-width: 250px;">
                        {{ item.descripcion_actividad || item.motivo || item.descripcion_compensacion || 'Sin descripción' }}
                      </div>
                    </div>
                  </template>

                  <template v-slot:item.estatus="{ item }">
                    <v-chip :color="getColorEstatus(item.estado || item.estatus)" size="small">
                      <v-icon start size="small">{{ getIconEstatus(item.estado || item.estatus) }}</v-icon>
                      {{ item.estado || item.estatus }}
                    </v-chip>
                  </template>

                  <template v-slot:item.acciones="{ item }">
                    <v-btn size="small" color="primary" variant="text" @click="verDetalles(item, 'equipo')">
                      <v-icon start size="small">mdi-eye</v-icon>
                      Ver
                    </v-btn>
                  </template>

                  <template v-slot:no-data>
                    <div class="text-center py-12">
                      <v-icon size="64" color="grey-lighten-2" class="mb-4">mdi-account-group-off</v-icon>
                      <div class="text-h6 text-grey">No hay registros del equipo</div>
                      <div class="text-caption mt-2 text-grey">
                        Tus colaboradores no han registrado actividades o compensaciones
                      </div>
                    </div>
                  </template>
                </v-data-table>
              </v-card-text>
            </v-card>
          </v-window-item>
        </v-window>
      </v-card-text>
    </v-card>
  </v-container>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import authService from '@/modules/auth/services/authService'

const router = useRouter()

const tab = ref('personal')
const usuarioActual = ref(null)

const misActividades = ref([])
const misCompensaciones = ref([])
const cargandoPersonal = ref(false)
const filtroPersonal = ref({
  estatus: '',
  tipo: '',
  fechaInicio: '',
  fechaFin: ''
})

const historialEquipo = ref([])
const colaboradores = ref([])
const cargandoEquipo = ref(false)
const cargandoColaboradores = ref(false)
const filtroEquipo = ref({
  colaborador: null,
  estatus: '',
  tipo: '',
  fechaInicio: '',
  fechaFin: ''
})

const opcionesEstatus = [
  { title: 'Todos', value: '' },
  { title: 'Pendiente', value: 'Pendiente' },
  { title: 'Aprobado', value: 'Aprobado' },
  { title: 'Rechazado', value: 'Rechazado' },
  { title: 'Utilizado', value: 'Utilizado' }
]

const opcionesTipoPersonal = [
  { title: 'Todos', value: '' },
  { title: 'Actividad', value: 'actividad' },
  { title: 'Horas Reclamadas', value: 'compensacion' }
]

const opcionesTipoEquipo = [
  { title: 'Todos', value: '' },
  { title: 'Actividad', value: 'actividad' },
  { title: 'Compensación', value: 'compensacion' }
]

const headersHistorialPersonal = [
  { title: 'Fecha', key: 'fecha', align: 'start', width: '120px' },
  { title: 'Tipo', key: 'tipo', align: 'center', width: '150px' },
  { title: 'Horario/Fecha Comp.', key: 'horario', align: 'center', width: '160px' },
  { title: 'Horas', key: 'duracion', align: 'center', width: '100px' },
  { title: 'Descripción', key: 'descripcion', align: 'start', width: '300px' },
  { title: 'Estatus', key: 'estatus', align: 'center', width: '140px' },
  { title: 'Acciones', key: 'acciones', align: 'center', sortable: false, width: '100px' }
]

const headersHistorialEquipo = [
  { title: 'Colaborador', key: 'colaborador', align: 'start', width: '180px' },
  { title: 'Fecha', key: 'fecha', align: 'start', width: '120px' },
  { title: 'Tipo', key: 'tipo', align: 'center', width: '130px' },
  { title: 'Horario/Fecha Comp.', key: 'horario', align: 'center', width: '160px' },
  { title: 'Horas', key: 'duracion', align: 'center', width: '100px' },
  { title: 'Descripción', key: 'descripcion', align: 'start', width: '250px' },
  { title: 'Estatus', key: 'estatus', align: 'center', width: '140px' },
  { title: 'Acciones', key: 'acciones', align: 'center', sortable: false, width: '100px' }
]

const nombreSupervisorActual = computed(() => {
  return usuarioActual.value?.nombre || usuarioActual.value?.name || ''
})

const colaboradoresFiltro = computed(() => {
  const nombresColaboradores = [...new Set(historialEquipo.value.map(item => item.colaborador))]

  if (nombresColaboradores.length === 0) {
    return colaboradores.value.map(user => ({
      nombre: user.nombre || user.name || user.email || `Usuario ${user.id}`
    }))
  }

  return nombresColaboradores.map(nombre => ({ nombre }))
})

const historialPersonal = computed(() => {
  const items = []
  misActividades.value.forEach(act => {
    items.push({
      ...act,
      type: 'actividad',
      fecha: act.fecha,
      total_horas: act.total_horas || act.horas_reales,
      titulo: act.titulo_actividad || act.titulo,
      descripcion: act.descripcion_actividad,
      estado: act.estado || act.estatus,
      id_original: act.id
    })
  })

  misCompensaciones.value.forEach(comp => {
    items.push({
      ...comp,
      type: 'compensacion',
      fecha: comp.created_at || comp.fecha_solicitud,
      fecha_compensacion: comp.fecha_compensacion,
      total_horas: comp.horas_solicitadas,
      titulo: comp.titulo || 'Solicitud de compensación',
      descripcion: comp.motivo || comp.descripcion_compensacion,
      estado: comp.estatus || comp.estado,
      id_original: comp.id
    })
  })

  return items.sort((a, b) => new Date(b.fecha) - new Date(a.fecha))
})

const historialPersonalFiltrado = computed(() => {
  let resultado = [...historialPersonal.value]

  if (filtroPersonal.value.tipo) {
    resultado = resultado.filter(item => item.type === filtroPersonal.value.tipo)
  }

  if (filtroPersonal.value.estatus) {
    resultado = resultado.filter(item =>
      (item.estado || item.estatus) === filtroPersonal.value.estatus
    )
  }

  if (filtroPersonal.value.fechaInicio) {
    const fechaInicio = new Date(filtroPersonal.value.fechaInicio)
    fechaInicio.setHours(0, 0, 0, 0)
    resultado = resultado.filter(item => {
      const fechaItem = new Date(item.fecha)
      fechaItem.setHours(0, 0, 0, 0)
      return fechaItem >= fechaInicio
    })
  }

  if (filtroPersonal.value.fechaFin) {
    const fechaFin = new Date(filtroPersonal.value.fechaFin)
    fechaFin.setHours(23, 59, 59, 999)
    resultado = resultado.filter(item => {
      const fechaItem = new Date(item.fecha)
      return fechaItem <= fechaFin
    })
  }

  return resultado
})

const estadisticasPersonales = computed(() => {
  const total = historialPersonalFiltrado.value.length
  const actividades = historialPersonalFiltrado.value.filter(item => item.type === 'actividad').length
  const compensaciones = historialPersonalFiltrado.value.filter(item => item.type === 'compensacion').length
  const aprobadas = historialPersonalFiltrado.value.filter(item =>
    (item.estado || item.estatus) === 'Aprobado'
  ).length
  const pendientes = historialPersonalFiltrado.value.filter(item =>
    (item.estado || item.estatus) === 'Pendiente' ||
    (item.estado || item.estatus) === 'Pendiente Director'
  ).length

  return [
    { titulo: 'Mis Registros', valor: total, color: 'primary' },
    { titulo: 'Actividades', valor: actividades, color: 'blue' },
    { titulo: 'Horas Reclamadas', valor: compensaciones, color: 'orange' },
    { titulo: 'Aprobadas', valor: aprobadas, color: 'success' },
    { titulo: 'Pendientes', valor: pendientes, color: 'warning' }
  ]
})

const historialEquipoFiltrado = computed(() => {
  let resultado = [...historialEquipo.value]

  if (filtroEquipo.value.colaborador) {
    const nombreColaborador = filtroEquipo.value.colaborador.nombre || filtroEquipo.value.colaborador
    resultado = resultado.filter(item => item.colaborador === nombreColaborador)
  }

  if (filtroEquipo.value.tipo) {
    resultado = resultado.filter(item => item.type === filtroEquipo.value.tipo)
  }

  if (filtroEquipo.value.estatus) {
    resultado = resultado.filter(item =>
      (item.estado || item.estatus) === filtroEquipo.value.estatus
    )
  }

  if (filtroEquipo.value.fechaInicio) {
    const fechaInicio = new Date(filtroEquipo.value.fechaInicio)
    fechaInicio.setHours(0, 0, 0, 0)
    resultado = resultado.filter(item => {
      const fechaItem = new Date(item.fecha)
      fechaItem.setHours(0, 0, 0, 0)
      return fechaItem >= fechaInicio
    })
  }

  if (filtroEquipo.value.fechaFin) {
    const fechaFin = new Date(filtroEquipo.value.fechaFin)
    fechaFin.setHours(23, 59, 59, 999)
    resultado = resultado.filter(item => {
      const fechaItem = new Date(item.fecha)
      return fechaItem <= fechaFin
    })
  }

  return resultado
})

const estadisticasEquipo = computed(() => {
  const total = historialEquipoFiltrado.value.length
  const actividades = historialEquipoFiltrado.value.filter(item => item.type === 'actividad').length
  const compensaciones = historialEquipoFiltrado.value.filter(item => item.type === 'compensacion').length
  const aprobadas = historialEquipoFiltrado.value.filter(item =>
    (item.estado || item.estatus) === 'Aprobado'
  ).length
  const pendientes = historialEquipoFiltrado.value.filter(item =>
    (item.estado || item.estatus) === 'Pendiente' ||
    (item.estado || item.estatus) === 'Pendiente Director'
  ).length

  return [
    { titulo: 'Registros Equipo', valor: total, color: 'primary' },
    { titulo: 'Actividades', valor: actividades, color: 'blue' },
    { titulo: 'Compensaciones', valor: compensaciones, color: 'orange' },
    { titulo: 'Aprobadas', valor: aprobadas, color: 'success' },
    { titulo: 'Pendientes', valor: pendientes, color: 'warning' }
  ]
})

const cargarUsuarioActual = () => {
  usuarioActual.value = authService.getUsuario()
}

const cargarMisActividades = async () => {
  try {
    cargandoPersonal.value = true

    const response = await authService.fetchWithAuth('/horas-extras')

    if (response?.success && response.data) {
      const miId = usuarioActual.value?.id
      misActividades.value = (Array.isArray(response.data) ? response.data : [])
        .filter(act => act.user_id === miId)
    } else {
      misActividades.value = []
    }
  } catch (error) {
    misActividades.value = []
  } finally {
    cargandoPersonal.value = false
  }
}

const cargarMisCompensaciones = async () => {
  try {
    const response = await authService.fetchWithAuth('/mis-compensaciones')

    if (response?.success && response.data) {
      misCompensaciones.value = Array.isArray(response.data) ? response.data : []
    } else {
      misCompensaciones.value = []
    }
  } catch (error) {
    misCompensaciones.value = []
  }
}

const cargarHistorialEquipo = async () => {
  try {
    cargandoEquipo.value = true

    const response = await authService.getHistorialSupervisor({})

    if (response?.success && response.data) {
      historialEquipo.value = response.data.filter(item =>
        item.colaborador !== nombreSupervisorActual.value
      )
    } else {
      historialEquipo.value = []
    }
  } catch (error) {
    historialEquipo.value = []
  } finally {
    cargandoEquipo.value = false
  }
}

const cargarColaboradores = async () => {
  try {
    cargandoColaboradores.value = true

    const response = await authService.fetchWithAuth('/usuarios/colaboradores')

    if (response?.success && response.data) {
      colaboradores.value = response.data
    } else {
      const usersResponse = await authService.fetchWithAuth('/usuarios')
      if (usersResponse?.success && usersResponse.data) {
        colaboradores.value = usersResponse.data.filter(user =>
          user.rol?.toLowerCase() === 'colaborador'
        )
      } else {
        colaboradores.value = []
      }
    }
  } catch (error) {
    colaboradores.value = []
  } finally {
    cargandoColaboradores.value = false
  }
}

const aplicarFiltrosPersonales = async () => {
  await Promise.all([
    cargarMisActividades(),
    cargarMisCompensaciones()
  ])
}

const limpiarFiltrosPersonales = () => {
  filtroPersonal.value = {
    estatus: '',
    tipo: '',
    fechaInicio: '',
    fechaFin: ''
  }
  aplicarFiltrosPersonales()
}

const aplicarFiltrosEquipo = async () => {
  await cargarHistorialEquipo()
}

const limpiarFiltrosEquipo = () => {
  filtroEquipo.value = {
    colaborador: null,
    estatus: '',
    tipo: '',
    fechaInicio: '',
    fechaFin: ''
  }
  aplicarFiltrosEquipo()
}

const verDetalles = (item, origen) => {
  const id = item.id_original || item.id
  if (item.type === 'actividad') {
    router.push({ name: 'supervisor-detalles', params: { id } })
  } else {
    router.push({ name: 'supervisor-detalles-compensacion', params: { id } })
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

const getIniciales = (nombre) => {
  if (!nombre) return '??'
  const partes = nombre.split(' ')
  if (partes.length >= 2) {
    return (partes[0][0] + partes[1][0]).toUpperCase()
  }
  return nombre.substring(0, 2).toUpperCase()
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

onMounted(async () => {
  cargarUsuarioActual()

  await Promise.all([
    cargarColaboradores(),
    cargarMisActividades(),
    cargarMisCompensaciones(),
    cargarHistorialEquipo()
  ])
})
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

.blue-tab {
  color: #1976D2 !important;
  border-bottom: 2px solid #1976D2 !important;
}

.green-tab {
  color: #4CAF50 !important;
  border-bottom: 2px solid #4CAF50 !important;
}

.grey-tab {
  color: #9E9E9E !important;
}
</style>