<template>
  <v-container>
    <v-card class="mb-6">
      <v-card-text class="text-center">
        <h1 class="text-h4 mb-2">Bienvenido, {{ usuarioNombre }}</h1>
        <p class="text-subtitle-1">Supervisor</p>
      </v-card-text>
    </v-card>

    <v-card class="mb-6">
      <v-card-title class="headline">
        <v-icon icon="mdi-chart-bar" start></v-icon>
        ESTADÍSTICAS GENERALES
      </v-card-title>

      <v-card-text>
        <v-row class="mb-6">
          <v-col v-for="stat in estadisticasGenerales" :key="stat.titulo" cols="6" sm="3" md="3">
            <v-card :color="stat.color" dark>
              <v-card-text class="text-center">
                <div class="text-h5">{{ stat.valor }}</div>
                <div class="text-caption">{{ stat.titulo }}</div>
              </v-card-text>
            </v-card>
          </v-col>
        </v-row>

        <div class="d-flex justify-center mb-6">
          <v-btn color="secondary" variant="outlined" @click="cargarDatos" :loading="cargando">
            <v-icon start>mdi-refresh</v-icon>
            Actualizar datos
          </v-btn>
        </div>
      </v-card-text>
    </v-card>

    <v-card class="mb-6">
      <v-card-title class="d-flex justify-space-between align-center">
        <div>
          <v-icon icon="mdi-chart-line" start></v-icon>
          ESTADÍSTICAS DE ACTIVIDADES
        </div>
        <v-btn-group>
          <v-btn :color="tipoActividades === 'propias' ? 'primary' : ''" @click="tipoActividades = 'propias'">
            Propias
          </v-btn>
          <v-btn :color="tipoActividades === 'equipo' ? 'primary' : ''" @click="tipoActividades = 'equipo'">
            Equipo
          </v-btn>
        </v-btn-group>
      </v-card-title>

      <v-card-text>
        <div class="d-flex flex-wrap justify-center mb-4">
          <v-btn v-for="(mes, index) in mesesActividades" :key="index" class="ma-1"
            :color="mes.seleccionado ? 'primary' : (mes.pasado ? 'primary' : 'grey-lighten-1')"
            :variant="mes.actual ? 'flat' : (mes.pasado ? 'flat' : 'outlined')" :class="{ 'mes-actual': mes.actual }"
            @click="seleccionarMesActividades(index)" :disabled="!mes.pasado && !mes.actual">
            {{ mes.nombre }}
          </v-btn>
        </div>

        <v-row class="mb-4">
          <v-col v-for="stat in estadisticasActividadesActuales" :key="stat.titulo" cols="6" sm="3">
            <v-card :color="stat.color" dark class="h-100">
              <v-card-text class="text-center">
                <div class="text-h5">{{ stat.valor }}</div>
                <div class="text-caption">{{ stat.titulo }}</div>
              </v-card-text>
            </v-card>
          </v-col>
        </v-row>

        <v-alert :color="tipoActividades === 'propias' ? 'info' : 'success'" variant="tonal" class="mb-4">
          <v-icon start>
            {{ tipoActividades === 'propias' ? 'mdi-account' : 'mdi-account-group' }}
          </v-icon>
          Mostrando estadísticas de actividades
          <strong>{{ tipoActividades === 'propias' ? 'propias' : 'del equipo' }}</strong>
          para <strong>{{ mesActividadesSeleccionado.nombre }}</strong>
        </v-alert>
      </v-card-text>
    </v-card>

    <v-card class="mb-6">
      <v-card-title class="d-flex justify-space-between align-center">
        <div>
          <v-icon icon="mdi-calendar-check" start></v-icon>
          ESTADÍSTICAS DE COMPENSACIONES
        </div>
        <v-btn-group>
          <v-btn :color="tipoCompensaciones === 'propias' ? 'primary' : ''" @click="tipoCompensaciones = 'propias'">
            Propias
          </v-btn>
          <v-btn :color="tipoCompensaciones === 'equipo' ? 'primary' : ''" @click="tipoCompensaciones = 'equipo'">
            Equipo
          </v-btn>
        </v-btn-group>
      </v-card-title>

      <v-card-text>
        <div class="d-flex flex-wrap justify-center mb-4">
          <v-btn v-for="(mes, index) in mesesCompensaciones" :key="index" class="ma-1"
            :color="mes.seleccionado ? 'primary' : (mes.pasado ? 'primary' : 'grey-lighten-1')"
            :variant="mes.actual ? 'flat' : (mes.pasado ? 'flat' : 'outlined')" :class="{ 'mes-actual': mes.actual }"
            @click="seleccionarMesCompensaciones(index)" :disabled="!mes.pasado && !mes.actual">
            {{ mes.nombre }}
          </v-btn>
        </div>

        <v-row class="mb-4">
          <v-col v-for="stat in estadisticasCompensacionesActuales" :key="stat.titulo" cols="6" sm="3">
            <v-card :color="stat.color" dark class="h-100">
              <v-card-text class="text-center">
                <div class="text-h5">{{ stat.valor }}</div>
                <div class="text-caption">{{ stat.titulo }}</div>
              </v-card-text>
            </v-card>
          </v-col>
        </v-row>

        <v-alert :color="tipoCompensaciones === 'propias' ? 'info' : 'success'" variant="tonal" class="mb-4">
          <v-icon start>
            {{ tipoCompensaciones === 'propias' ? 'mdi-account' : 'mdi-account-group' }}
          </v-icon>
          Mostrando estadísticas de compensaciones
          <strong>{{ tipoCompensaciones === 'propias' ? 'propias' : 'del equipo' }}</strong>
          para <strong>{{ mesCompensacionesSeleccionado.nombre }}</strong>
        </v-alert>
      </v-card-text>
    </v-card>

    <!-- SECCIÓN DE ACTIVIDADES Y COMPENSACIONES CON FILTROS INDEPENDIENTES -->
    <v-card>
      <v-card-text>
        <v-row>
          <!-- Columna de Actividades -->
          <v-col cols="12" md="6">
            <v-card>
              <v-card-title class="d-flex justify-space-between align-center">
                <div>
                  <v-icon start>mdi-history</v-icon>
                  Actividades
                </div>
                <div class="d-flex align-center">
                  <v-btn-group density="compact" class="mr-3">
                    <v-btn 
                      :color="filtroActividadesColumna === 'propias' ? 'primary' : ''" 
                      size="small"
                      @click="filtroActividadesColumna = 'propias'"
                    >
                      Propias
                    </v-btn>
                    <v-btn 
                      :color="filtroActividadesColumna === 'equipo' ? 'primary' : ''" 
                      size="small"
                      @click="filtroActividadesColumna = 'equipo'"
                    >
                      Equipo
                    </v-btn>
                  </v-btn-group>
                  <v-chip :color="filtroActividadesColumna === 'propias' ? 'info' : 'success'" size="small">
                    {{ actividadesColumnaFiltradas.length }} registros
                  </v-chip>
                </div>
              </v-card-title>

              <v-card-text>
                <v-list v-if="actividadesColumnaFiltradas.length > 0">
                  <v-list-item v-for="actividad in actividadesColumnaFiltradas" :key="actividad.id" class="mb-2">
                    <template v-slot:prepend>
                      <v-avatar v-if="filtroActividadesColumna === 'equipo'" size="36" color="blue-lighten-5" class="mr-3">
                        <span class="text-caption">{{ getIniciales(actividad.colaborador) }}</span>
                      </v-avatar>
                      <v-icon v-else size="36" color="blue-lighten-2" class="mr-3">mdi-account</v-icon>
                    </template>

                    <v-list-item-title class="font-weight-medium">
                      {{ filtroActividadesColumna === 'equipo' ? actividad.colaborador : 'Tú' }}
                    </v-list-item-title>

                    <v-list-item-subtitle class="mt-1">
                      <div>
                        <v-icon size="small" class="mr-1">mdi-text-box</v-icon>
                        {{ actividad.titulo || actividad.descripcion_actividad || 'Sin título' }}
                      </div>
                      <div class="d-flex align-center mt-1">
                        <div class="mr-3">
                          <v-icon size="small" class="mr-1">mdi-calendar</v-icon>
                          {{ formatFecha(actividad.fecha) }}
                        </div>
                        <div>
                          <v-icon size="small" class="mr-1">mdi-clock</v-icon>
                          {{ actividad.hora_inicio || '00:00' }} - {{ actividad.hora_fin || '00:00' }}
                          ({{ actividad.total_horas || actividad.horas || 0 }}h)
                        </div>
                      </div>
                    </v-list-item-subtitle>

                    <template v-slot:append>
                      <div class="d-flex align-center">
                        <v-chip :color="getColorEstatus(actividad.estado || actividad.estatus)" size="small" class="mr-2">
                          {{ actividad.estado || actividad.estatus || 'Pendiente' }}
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
                  No hay {{ filtroActividadesColumna === 'propias' ? 'tus' : 'del equipo' }} actividades para este mes.
                </v-alert>
              </v-card-text>
            </v-card>
          </v-col>

          <!-- Columna de Compensaciones -->
          <v-col cols="12" md="6">
            <v-card>
              <v-card-title class="d-flex justify-space-between align-center">
                <div>
                  <v-icon start>mdi-file-document</v-icon>
                  Compensaciones
                </div>
                <div class="d-flex align-center">
                  <v-btn-group density="compact" class="mr-3">
                    <v-btn 
                      :color="filtroCompensacionesColumna === 'propias' ? 'primary' : ''" 
                      size="small"
                      @click="filtroCompensacionesColumna = 'propias'"
                    >
                      Propias
                    </v-btn>
                    <v-btn 
                      :color="filtroCompensacionesColumna === 'equipo' ? 'primary' : ''" 
                      size="small"
                      @click="filtroCompensacionesColumna = 'equipo'"
                    >
                      Equipo
                    </v-btn>
                  </v-btn-group>
                  <v-chip :color="filtroCompensacionesColumna === 'propias' ? 'info' : 'success'" size="small">
                    {{ compensacionesColumnaFiltradas.length }} registros
                  </v-chip>
                </div>
              </v-card-title>

              <v-card-text>
                <v-list v-if="compensacionesColumnaFiltradas.length > 0">
                  <v-list-item v-for="compensacion in compensacionesColumnaFiltradas" :key="compensacion.id" class="mb-2">
                    <template v-slot:prepend>
                      <v-avatar v-if="filtroCompensacionesColumna === 'equipo'" size="36" color="orange-lighten-5" class="mr-3">
                        <span class="text-caption">{{ getIniciales(compensacion.colaborador) }}</span>
                      </v-avatar>
                      <v-icon v-else size="36" color="orange-lighten-2" class="mr-3">mdi-account</v-icon>
                    </template>

                    <v-list-item-title class="font-weight-medium">
                      {{ filtroCompensacionesColumna === 'equipo' ? compensacion.colaborador : 'Tú' }}
                    </v-list-item-title>

                    <v-list-item-subtitle class="mt-1">
                      <div>
                        <v-icon size="small" class="mr-1">mdi-text-box</v-icon>
                        {{ compensacion.titulo || compensacion.descripcion_compensacion || 'Solicitud de compensación' }}
                      </div>
                      <div class="d-flex align-center mt-1">
                        <div class="mr-3">
                          <v-icon size="small" class="mr-1">mdi-calendar</v-icon>
                          {{ formatFecha(compensacion.fecha || compensacion.fecha_solicitud) }}
                        </div>
                        <div>
                          <v-icon size="small" class="mr-1">mdi-clock</v-icon>
                          {{ compensacion.total_horas || compensacion.horas_solicitadas || 0 }} horas
                        </div>
                      </div>
                    </v-list-item-subtitle>

                    <template v-slot:append>
                      <div class="d-flex align-center">
                        <v-chip :color="getColorEstatus(compensacion.estado || compensacion.estatus)" size="small" class="mr-2">
                          {{ compensacion.estado || compensacion.estatus || 'Pendiente' }}
                        </v-chip>
                        <v-btn
                          icon="mdi-eye"
                          size="small"
                          variant="text"
                          color="primary"
                          @click="verDetalleCompensacion(compensacion)"
                          title="Ver detalles completos"
                        ></v-btn>
                      </div>
                    </template>
                  </v-list-item>
                </v-list>

                <v-alert v-else type="info" class="mt-3">
                  <v-icon start>mdi-information</v-icon>
                  No hay {{ filtroCompensacionesColumna === 'propias' ? 'tus' : 'del equipo' }} compensaciones para este mes.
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

const tipoActividades = ref('equipo')
const tipoCompensaciones = ref('equipo')

const filtroActividadesColumna = ref('equipo')
const filtroCompensacionesColumna = ref('equipo')

const actividadesEquipo = ref([])
const actividadesPropias = ref([])
const compensacionesEquipo = ref([])
const compensacionesPropias = ref([])
const estadisticasData = ref({})
const usuario = ref({})
const horasAFavor = ref(0)
const cargando = ref(false)

const equipoData = ref({
  colaboradores: [],
  actividadesEquipo: {},
  compensacionesEquipo: {},
  actividadesPropias: {},
  compensacionesPropias: {}
})

const fechaActual = new Date()
const mesActual = fechaActual.getMonth()
const anioActual = fechaActual.getFullYear()

const nombresMeses = [
  'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
  'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
]

const mesesActividades = ref(
  nombresMeses.map((nombre, index) => ({
    nombre,
    actual: index === mesActual,
    seleccionado: index === mesActual,
    pasado: index <= mesActual
  }))
)

const mesesCompensaciones = ref(
  nombresMeses.map((nombre, index) => ({
    nombre,
    actual: index === mesActual,
    seleccionado: index === mesActual,
    pasado: index <= mesActual
  }))
)

const usuarioNombre = computed(() => usuario.value?.nombre || 'Supervisor')

const mesActividadesSeleccionado = computed(() => {
  const index = mesesActividades.value.findIndex(m => m.seleccionado)
  return mesesActividades.value[index] || { nombre: 'Enero' }
})

const mesCompensacionesSeleccionado = computed(() => {
  const index = mesesCompensaciones.value.findIndex(m => m.seleccionado)
  return mesesCompensaciones.value[index] || { nombre: 'Enero' }
})

const actividadesColumnaFiltradas = computed(() => {
  if (filtroActividadesColumna.value === 'propias') {
    return actividadesPropias.value
  } else {
    return actividadesEquipo.value
  }
})

const compensacionesColumnaFiltradas = computed(() => {
  if (filtroCompensacionesColumna.value === 'propias') {
    return compensacionesPropias.value
  } else {
    return compensacionesEquipo.value
  }
})

const estadisticasGenerales = computed(() => {
  const data = estadisticasData.value
  const colaboradores = equipoData.value.colaboradores || []

  const totalColaboradores = colaboradores.length

  const actividadesPendientes = equipoData.value.actividadesEquipo?.pendientes || 0
  const compensacionesPendientes = equipoData.value.compensacionesEquipo?.pendientes || 0
  const solicitudesPendientes = actividadesPendientes + compensacionesPendientes

  const horasAprobadasMes = equipoData.value.actividadesEquipo?.horas_aprobadas_mes || 0

  const horasAFavorValor = horasAFavor.value

  const solicitudesAprobadas = (equipoData.value.actividadesEquipo?.aprobadas || 0) +
    (equipoData.value.compensacionesEquipo?.aprobadas || 0)

  return [
    {
      titulo: 'Personas a cargo',
      valor: totalColaboradores,
      color: 'primary'
    },
    {
      titulo: 'Solicitudes pendientes',
      valor: solicitudesPendientes,
      color: 'warning'
    },
    {
      titulo: 'Horas aprobadas este mes',
      valor: horasAprobadasMes + 'h',
      color: 'success'
    },
    {
      titulo: 'Mis horas a favor',
      valor: horasAFavorValor + 'h',
      color: 'info'
    },
    {
      titulo: 'Solicitudes aprobadas',
      valor: solicitudesAprobadas,
      color: 'green'
    }
  ]
})

const verDetalleActividad = (actividad) => {
  router.push({ 
    name: 'supervisor-detalles', 
    params: { id: actividad.id } 
  })
}

const verDetalleCompensacion = (compensacion) => {
  router.push({ 
    name: 'supervisor-detalles-compensacion', 
    params: { id: compensacion.id } 
  })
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

const seleccionarMesActividades = async (index) => {
  if (!mesesActividades.value[index].pasado && !mesesActividades.value[index].actual) {
    return
  }

  mesesActividades.value = mesesActividades.value.map((mes, i) => ({
    ...mes,
    seleccionado: i === index
  }))

  await cargarEstadisticasActividadesEquipo()
  await cargarActividadesEquipoListado()
  await cargarActividadesPropiasListado()
}

const seleccionarMesCompensaciones = async (index) => {
  if (!mesesCompensaciones.value[index].pasado && !mesesCompensaciones.value[index].actual) {
    return
  }

  mesesCompensaciones.value = mesesCompensaciones.value.map((mes, i) => ({
    ...mes,
    seleccionado: i === index
  }))

  await cargarEstadisticasCompensacionesEquipo()
  await cargarCompensacionesEquipoListado()
  await cargarCompensacionesPropiasListado()
}

const estadisticasActividadesActuales = computed(() => {
  const esPropias = tipoActividades.value === 'propias'
  const data = esPropias ? equipoData.value.actividadesPropias : equipoData.value.actividadesEquipo

  return [
    {
      titulo: 'Total Horas',
      valor: (data?.total_horas || 0) + 'h',
      color: 'blue'
    },
    {
      titulo: 'Actividades',
      valor: data?.total || 0,
      color: 'green'
    },
    {
      titulo: 'Aprobadas',
      valor: data?.aprobadas || 0,
      color: 'success'
    },
    {
      titulo: 'Pendientes',
      valor: data?.pendientes || 0,
      color: 'warning'
    }
  ]
})

const estadisticasCompensacionesActuales = computed(() => {
  const esPropias = tipoCompensaciones.value === 'propias'
  const data = esPropias ? equipoData.value.compensacionesPropias : equipoData.value.compensacionesEquipo

  return [
    {
      titulo: 'Horas solicitadas',
      valor: (data?.total_horas || 0) + 'h',
      color: 'orange'
    },
    {
      titulo: 'Solicitudes',
      valor: data?.total || 0,
      color: 'warning'
    },
    {
      titulo: 'Aprobadas',
      valor: data?.aprobadas || 0,
      color: 'teal'
    },
    {
      titulo: 'Pendientes',
      valor: data?.pendientes || 0,
      color: 'grey'
    }
  ]
})

onMounted(async () => {
  const user = authService.getUsuario()
  if (user) {
    usuario.value = user
    await cargarDatos()
  }
})

const cargarDatos = async () => {
  try {
    cargando.value = true

    await Promise.all([
      cargarColaboradores(),
      cargarEstadisticasActividadesEquipo(),
      cargarEstadisticasCompensacionesEquipo(),
      cargarHorasAFavor(),
      cargarEstadisticasPropias(),
      cargarActividadesEquipoListado(),
      cargarCompensacionesEquipoListado(),
      cargarActividadesPropiasListado(),
      cargarCompensacionesPropiasListado()
    ])

  } catch (error) {
  } finally {
    cargando.value = false
  }
}

const cargarColaboradores = async () => {
  try {
    const response = await authService.fetchWithAuth('/usuarios/colaboradores')
    if (response?.success && response.data) {
      equipoData.value.colaboradores = response.data
    } else {
      const usersResponse = await authService.fetchWithAuth('/usuarios')
      if (usersResponse?.success && usersResponse.data) {
        equipoData.value.colaboradores = usersResponse.data.filter(user =>
          user.rol !== 'Supervisor' && user.rol !== 'Director'
        )
      }
    }
  } catch (error) {
    equipoData.value.colaboradores = []
  }
}

const cargarActividadesPropiasListado = async () => {
  try {
    const mesIndex = mesesActividades.value.findIndex(m => m.seleccionado)
    
    const response = await authService.getMisActividades({
      fecha_desde: obtenerFechaInicioMes(mesIndex),
      fecha_hasta: obtenerFechaFinMes(mesIndex),
      limit: 5
    })

    if (response?.success && response.data) {
      actividadesPropias.value = (Array.isArray(response.data) ? response.data : [])
        .slice(0, 5)
        .map(actividad => ({
          id: actividad.id,
          colaborador: 'Tú',
          fecha: actividad.fecha,
          titulo: actividad.titulo_actividad,
          descripcion_actividad: actividad.descripcion_actividad,
          hora_inicio: actividad.hora_inicio,
          hora_fin: actividad.hora_fin,
          total_horas: actividad.total_horas,
          estado: actividad.estado,
          estatus: actividad.estatus
        }))
    }
  } catch (error) {
    actividadesPropias.value = []
  }
}

const cargarCompensacionesPropiasListado = async () => {
  try {
    const mesIndex = mesesCompensaciones.value.findIndex(m => m.seleccionado)
    
    const params = { limit: 5 }
    if (mesIndex !== -1) {
      params.fecha_desde = obtenerFechaInicioMes(mesIndex)
      params.fecha_hasta = obtenerFechaFinMes(mesIndex)
    }

    const response = await authService.fetchWithAuth('/mis-compensaciones', params)

    if (response?.success && response.data) {
      compensacionesPropias.value = (Array.isArray(response.data) ? response.data : [])
        .slice(0, 5)
        .map(compensacion => ({
          id: compensacion.id,
          colaborador: 'Tú',
          fecha: compensacion.created_at || compensacion.fecha_solicitud,
          fecha_solicitud: compensacion.fecha_solicitud,
          titulo: compensacion.titulo,
          descripcion_compensacion: compensacion.descripcion_compensacion,
          total_horas: compensacion.horas_solicitadas,
          horas_solicitadas: compensacion.horas_solicitadas,
          estado: compensacion.estado || compensacion.estatus,
          estatus: compensacion.estatus
        }))
    }
  } catch (error) {
    compensacionesPropias.value = []
  }
}

const cargarEstadisticasPropias = async () => {
  try {
    const actividadesPropias = await authService.getMisActividades()
    if (actividadesPropias?.success && actividadesPropias.data) {
      const actividades = Array.isArray(actividadesPropias.data) ? actividadesPropias.data : []

      equipoData.value.actividadesPropias = {
        total: actividades.length,
        total_horas: actividades.reduce((sum, act) => sum + parseFloat(act.total_horas || 0), 0),
        aprobadas: actividades.filter(act => act.estado === 'Aprobado' || act.estatus === 'Aprobado').length,
        pendientes: actividades.filter(act => act.estado === 'Pendiente' || act.estatus === 'Pendiente').length
      }
    }

    const compensacionesPropias = await authService.fetchWithAuth('/mis-compensaciones')
    if (compensacionesPropias?.success && compensacionesPropias.data) {
      const compensaciones = Array.isArray(compensacionesPropias.data) ? compensacionesPropias.data : []

      equipoData.value.compensacionesPropias = {
        total: compensaciones.length,
        total_horas: compensaciones.reduce((sum, comp) => sum + parseFloat(comp.horas_solicitadas || 0), 0),
        aprobadas: compensaciones.filter(comp => comp.estatus === 'aprobado').length,
        pendientes: compensaciones.filter(comp => comp.estatus === 'pendiente' || comp.estatus === 'pendiente_director').length,
      }
    }
  } catch (error) {
    equipoData.value.actividadesPropias = {}
    equipoData.value.compensacionesPropias = {}
  }
}

const obtenerFechaInicioMes = (mesIndex) => {
  const anio = anioActual
  const mes = mesIndex + 1
  return `${anio}-${mes.toString().padStart(2, '0')}-01`
}

const obtenerFechaFinMes = (mesIndex) => {
  const anio = anioActual
  const mes = mesIndex + 1
  const ultimoDia = new Date(anio, mes, 0).getDate()
  return `${anio}-${mes.toString().padStart(2, '0')}-${ultimoDia.toString().padStart(2, '0')}`
}

// Modificar esta función para excluir al supervisor
const cargarActividadesEquipoListado = async () => {
  try {
    const mesIndex = mesesActividades.value.findIndex(m => m.seleccionado)
    
    const response = await authService.getHistorialSupervisor({
      fecha_inicio: obtenerFechaInicioMes(mesIndex),
      fecha_fin: obtenerFechaFinMes(mesIndex),
      limit: 5
    })

    if (response?.success && response.data) {
      // Filtrar para excluir las actividades del supervisor actual
      const nombreSupervisor = usuario.value?.nombre || usuario.value?.name || ''
      
      actividadesEquipo.value = response.data
        .filter(item => 
          item.type === 'actividad' && 
          item.colaborador !== nombreSupervisor && // Excluir al supervisor
          item.colaborador !== 'Tú' // Excluir cualquier marcado como "Tú"
        )
        .slice(0, 5)
        .map(actividad => ({
          id: actividad.id,
          colaborador: actividad.colaborador,
          fecha: actividad.fecha,
          titulo: actividad.titulo,
          descripcion_actividad: actividad.descripcion_actividad,
          hora_inicio: actividad.hora_inicio,
          hora_fin: actividad.hora_fin,
          total_horas: actividad.total_horas,
          estado: actividad.estado,
          estatus: actividad.estatus
        }))
    }
  } catch (error) {
    actividadesEquipo.value = []
  }
}

// Modificar esta función para excluir al supervisor
const cargarCompensacionesEquipoListado = async () => {
  try {
    const mesIndex = mesesCompensaciones.value.findIndex(m => m.seleccionado)
    
    const response = await authService.getHistorialSupervisor({
      fecha_inicio: obtenerFechaInicioMes(mesIndex),
      fecha_fin: obtenerFechaFinMes(mesIndex),
      limit: 5
    })

    if (response?.success && response.data) {
      // Filtrar para excluir las compensaciones del supervisor actual
      const nombreSupervisor = usuario.value?.nombre || usuario.value?.name || ''
      
      compensacionesEquipo.value = response.data
        .filter(item => 
          item.type === 'compensacion' && 
          item.colaborador !== nombreSupervisor && // Excluir al supervisor
          item.colaborador !== 'Tú' // Excluir cualquier marcado como "Tú"
        )
        .slice(0, 5)
        .map(compensacion => ({
          id: compensacion.id,
          colaborador: compensacion.colaborador,
          fecha: compensacion.fecha,
          fecha_solicitud: compensacion.fecha_solicitud,
          titulo: compensacion.titulo,
          descripcion_compensacion: compensacion.descripcion_compensacion,
          total_horas: compensacion.total_horas,
          horas_solicitadas: compensacion.horas_solicitadas,
          estado: compensacion.estado,
          estatus: compensacion.estatus
        }))
    }
  } catch (error) {
    compensacionesEquipo.value = []
  }
}

// También modificar las estadísticas del equipo para excluir al supervisor
const cargarEstadisticasActividadesEquipo = async () => {
  try {
    const mesIndex = mesesActividades.value.findIndex(m => m.seleccionado)
    
    const response = await authService.getHistorialSupervisor({
      fecha_inicio: obtenerFechaInicioMes(mesIndex),
      fecha_fin: obtenerFechaFinMes(mesIndex)
    })

    if (response?.success && response.data) {
      const nombreSupervisor = usuario.value?.nombre || usuario.value?.name || ''
      
      const actividades = response.data.filter(item => 
        item.type === 'actividad' && 
        item.colaborador !== nombreSupervisor &&
        item.colaborador !== 'Tú'
      )

      equipoData.value.actividadesEquipo = {
        total: actividades.length,
        total_horas: actividades.reduce((sum, act) => sum + parseFloat(act.total_horas || 0), 0),
        aprobadas: actividades.filter(act => act.estado === 'Aprobado').length,
        pendientes: actividades.filter(act => act.estado === 'Pendiente' || act.estado === 'Pendiente Director').length,
        horas_aprobadas_mes: actividades
          .filter(act => act.estado === 'Aprobado')
          .reduce((sum, act) => sum + parseFloat(act.total_horas || 0), 0)
      }
    }
  } catch (error) {
    equipoData.value.actividadesEquipo = {}
  }
}

// Modificar estadísticas de compensaciones del equipo
const cargarEstadisticasCompensacionesEquipo = async () => {
  try {
    const mesIndex = mesesCompensaciones.value.findIndex(m => m.seleccionado)

    const response = await authService.getHistorialSupervisor({
      fecha_inicio: obtenerFechaInicioMes(mesIndex),
      fecha_fin: obtenerFechaFinMes(mesIndex)
    })

    if (response?.success && response.data) {
      const nombreSupervisor = usuario.value?.nombre || usuario.value?.name || ''
      
      const compensaciones = response.data.filter(item => 
        item.type === 'compensacion' && 
        item.colaborador !== nombreSupervisor &&
        item.colaborador !== 'Tú'
      )

      equipoData.value.compensacionesEquipo = {
        total: compensaciones.length,
        total_horas: compensaciones.reduce((sum, comp) => sum + parseFloat(comp.total_horas || comp.horas_solicitadas || 0), 0),
        aprobadas: compensaciones.filter(comp => comp.estado === 'Aprobado').length,
        pendientes: compensaciones.filter(comp => comp.estado === 'Pendiente' || comp.estado === 'Pendiente Director').length,
      }
    }
  } catch (error) {
    equipoData.value.compensacionesEquipo = {}
  }
}

const getColorEstatus = (estatus) => {
  if (!estatus) return 'grey'

  const estatusLower = estatus.toLowerCase()
  switch (estatusLower) {
    case 'aprobado': return 'success'
    case 'pendiente': 
    case 'pendiente director': return 'warning'
    case 'rechazado': return 'error'
    case 'utilizado': return 'info'
    default: return 'grey'
  }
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
</script>

<style scoped>
.h-100 {
  height: 100%;
}

.v-chip--active {
  font-weight: bold;
}

.mes-actual {
  font-weight: bold !important;
  border-width: 2px !important;
}

.v-btn.mes-actual {
  box-shadow: 0 3px 5px -1px rgba(0, 0, 0, 0.2),
    0 6px 10px 0 rgba(0, 0, 0, 0.14),
    0 1px 18px 0 rgba(0, 0, 0, 0.12);
}
</style>