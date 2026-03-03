<template>
  <v-container>
    <v-card class="mb-6">
      <v-card-text class="text-center">
        <h1 class="text-h4 mb-2">Bienvenido, {{ usuarioNombre }}</h1>
        <p class="text-subtitle-1">Director</p>
      </v-card-text>
    </v-card>

    <v-card class="mb-6">
      <v-card-title class="headline">
        <v-icon icon="mdi-chart-bar" start></v-icon>
        ESTADÍSTICAS GENERALES
      </v-card-title>

      <v-card-text>
        <v-row class="mb-6">
          <v-col v-for="stat in estadisticasGenerales" :key="stat.titulo" cols="6" sm="3">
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
      <v-card-title>
        <v-icon icon="mdi-chart-line" start></v-icon>
        ESTADÍSTICAS DE ACTIVIDADES DEL EQUIPO
      </v-card-title>

      <v-card-text>
        <div class="d-flex flex-wrap justify-center mb-4">
          <v-chip v-for="(mes, index) in mesesActividades" :key="index" class="ma-1"
            :color="mes.seleccionado ? 'primary' : (mes.pasado ? 'primary' : 'grey')"
            :variant="mes.actual ? 'flat' : (mes.pasado ? 'flat' : 'outlined')" :class="{ 'mes-actual': mes.actual }"
            @click="seleccionarMesActividades(index)">
            {{ mes.nombre }}
          </v-chip>
        </div>

        <v-row class="mb-4">
          <v-col v-for="stat in estadisticasActividadesEquipo" :key="stat.titulo" cols="6" sm="3">
            <v-card :color="stat.color" dark class="h-100">
              <v-card-text class="text-center">
                <div class="text-h5">{{ stat.valor }}</div>
                <div class="text-caption">{{ stat.titulo }}</div>
              </v-card-text>
            </v-card>
          </v-col>
        </v-row>

        <v-alert color="success" variant="tonal" class="mb-4">
          <v-icon start>mdi-account-group</v-icon>
          Mostrando estadísticas de actividades del equipo para
          <strong>{{ mesActividadesSeleccionado.nombre }}</strong>
        </v-alert>
      </v-card-text>
    </v-card>

    <v-card class="mb-6">
      <v-card-title>
        <v-icon icon="mdi-history" start></v-icon>
        ESTADÍSTICAS DE COMPENSACIONES DEL EQUIPO
      </v-card-title>

      <v-card-text>
        <div class="d-flex flex-wrap justify-center mb-4">
          <v-chip v-for="(mes, index) in mesesCompensaciones" :key="index" class="ma-1"
            :color="mes.seleccionado ? 'primary' : (mes.pasado ? 'primary' : 'grey')"
            :variant="mes.actual ? 'flat' : (mes.pasado ? 'flat' : 'outlined')" :class="{ 'mes-actual': mes.actual }"
            @click="seleccionarMesCompensaciones(index)">
            {{ mes.nombre }}
          </v-chip>
        </div>

        <v-row class="mb-4">
          <v-col v-for="stat in estadisticasCompensacionesEquipo" :key="stat.titulo" cols="6" sm="3">
            <v-card :color="stat.color" dark class="h-100">
              <v-card-text class="text-center">
                <div class="text-h5">{{ stat.valor }}</div>
                <div class="text-caption">{{ stat.titulo }}</div>
              </v-card-text>
            </v-card>
          </v-col>
        </v-row>

        <v-alert color="success" variant="tonal" class="mb-4">
          <v-icon start>mdi-account-group</v-icon>
          Mostrando estadísticas de compensaciones del equipo para
          <strong>{{ mesCompensacionesSeleccionado.nombre }}</strong>
        </v-alert>
      </v-card-text>
    </v-card>

    <v-row>
      <v-col cols="12" md="6">
        <v-card class="h-100">
          <v-card-title>
            <v-icon start>mdi-calendar-check</v-icon>
            Actividades Recientes del Equipo
            <v-spacer></v-spacer>
            <v-chip color="info" size="small">
              {{ actividadesRecientes.length }} registros
            </v-chip>
          </v-card-title>

          <v-card-text>
            <v-list v-if="actividadesRecientes.length > 0">
              <v-list-item v-for="actividad in actividadesRecientes" :key="actividad.id" class="mb-2">
                <template v-slot:prepend>
                  <v-avatar size="36" color="blue-lighten-5" class="mr-3">
                    <span class="text-caption">{{ getIniciales(actividad.colaborador) }}</span>
                  </v-avatar>
                </template>

                <v-list-item-title class="font-weight-medium">
                  {{ actividad.colaborador || 'Colaborador' }}
                  <v-chip size="x-small" class="ml-2" v-if="actividad.departamento">
                    {{ actividad.departamento }}
                  </v-chip>
                </v-list-item-title>

                <v-list-item-subtitle class="mt-1">
                  <div>
                    <v-icon small class="mr-1">mdi-text-box</v-icon>
                    {{ actividad.titulo || 'Sin título' }}
                  </div>
                  <div class="d-flex align-center mt-1">
                    <div class="mr-3">
                      <v-icon small class="mr-1">mdi-calendar</v-icon>
                      {{ formatFecha(actividad.fecha) }}
                    </div>
                    <div>
                      <v-icon small class="mr-1">mdi-clock</v-icon>
                      {{ actividad.hora_inicio || '00:00' }} - {{ actividad.hora_fin || '00:00' }}
                      ({{ actividad.total_horas || 0 }}h)
                    </div>
                  </div>
                </v-list-item-subtitle>

                <template v-slot:append>
                  <div class="d-flex flex-column align-end">
                    <v-chip :color="getColorEstatus(actividad.estado || actividad.estatus)" size="small" class="mb-1">
                      {{ actividad.estado || actividad.estatus || 'Pendiente' }}
                    </v-chip>
                    <v-btn size="x-small" variant="text" color="primary"
                      :to="{ name: 'director-detalles', params: { id: actividad.id } }">
                      Ver detalles
                    </v-btn>
                  </div>
                </template>
              </v-list-item>
            </v-list>

            <v-alert v-else type="info" class="mt-3">
              <v-icon start>mdi-information</v-icon>
              No hay actividades recientes del equipo.
            </v-alert>
          </v-card-text>
        </v-card>
      </v-col>

      <v-col cols="12" md="6">
        <v-card class="h-100">
          <v-card-title>
            <v-icon start>mdi-file-document</v-icon>
            Compensaciones Recientes del Equipo
            <v-spacer></v-spacer>
            <v-chip color="warning" size="small">
              {{ compensacionesRecientes.length }} registros
            </v-chip>
          </v-card-title>

          <v-card-text>
            <v-list v-if="compensacionesRecientes.length > 0">
              <v-list-item v-for="compensacion in compensacionesRecientes" :key="compensacion.id" class="mb-2">
                <template v-slot:prepend>
                  <v-avatar size="36" color="orange-lighten-5" class="mr-3">
                    <span class="text-caption">{{ getIniciales(compensacion.colaborador) }}</span>
                  </v-avatar>
                </template>

                <v-list-item-title class="font-weight-medium">
                  {{ compensacion.colaborador || 'Colaborador' }}
                  <v-chip size="x-small" class="ml-2" v-if="compensacion.departamento">
                    {{ compensacion.departamento }}
                  </v-chip>
                </v-list-item-title>

                <v-list-item-subtitle class="mt-1">
                  <div>
                    <v-icon small class="mr-1">mdi-text-box</v-icon>
                    {{ compensacion.titulo || compensacion.descripcion || 'Solicitud de compensación' }}
                  </div>
                  <div class="d-flex align-center mt-1">
                    <div class="mr-3">
                      <v-icon small class="mr-1">mdi-calendar</v-icon>
                      {{ formatFecha(compensacion.fecha || compensacion.fecha_solicitud) }}
                    </div>
                    <div>
                      <v-icon small class="mr-1">mdi-clock</v-icon>
                      {{ compensacion.total_horas || compensacion.horas_solicitadas || 0 }} horas
                    </div>
                  </div>
                  <div v-if="compensacion.motivo || compensacion.descripcion" class="mt-1">
                    <v-icon small class="mr-1">mdi-text</v-icon>
                    {{ compensacion.motivo || compensacion.descripcion }}
                  </div>
                </v-list-item-subtitle>

                <template v-slot:append>
                  <div class="d-flex flex-column align-end">
                    <v-chip :color="getColorEstatus(compensacion.estado || compensacion.estatus)" size="small"
                      class="mb-1">
                      {{ compensacion.estado || compensacion.estatus || 'Pendiente' }}
                    </v-chip>
                    <v-btn size="x-small" variant="text" color="primary"
                      :to="{ name: 'director-detalles-compensacion', params: { id: compensacion.id } }">
                      Ver detalles
                    </v-btn>
                  </div>
                </template>
              </v-list-item>
            </v-list>

            <v-alert v-else type="info" class="mt-3">
              <v-icon start>mdi-information</v-icon>
              No hay compensaciones recientes del equipo.
            </v-alert>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>
  </v-container>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import authService from '@/modules/auth/services/authService'

const router = useRouter()

const actividadesRecientes = ref([])
const usuario = ref({})
const cargando = ref(false)
const todosLosDatos = ref([])
const compensacionesRecientes = ref([])

const equipoData = ref({
  colaboradores: [],
  actividadesEquipo: {},
  compensacionesEquipo: {},
  supervisors: []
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

const usuarioNombre = computed(() => usuario.value?.nombre || 'Director')

const mesActividadesSeleccionado = computed(() => {
  const index = mesesActividades.value.findIndex(m => m.seleccionado)
  return mesesActividades.value[index] || { nombre: 'Enero' }
})

const mesCompensacionesSeleccionado = computed(() => {
  const index = mesesCompensaciones.value.findIndex(m => m.seleccionado)
  return mesesCompensaciones.value[index] || { nombre: 'Enero' }
})

const estadisticasGenerales = computed(() => {
  const colaboradores = equipoData.value.colaboradores || []
  const supervisors = equipoData.value.supervisors || []

  const totalSupervisors = supervisors.length
  const totalColaboradores = colaboradores.length

  const actividadesPendientes = equipoData.value.actividadesEquipo?.pendientes || 0
  const compensacionesPendientes = equipoData.value.compensacionesEquipo?.pendientes || 0
  const solicitudesPendientes = actividadesPendientes + compensacionesPendientes

  const horasAprobadasMes = equipoData.value.actividadesEquipo?.horas_aprobadas_mes || 0

  const solicitudesAprobadas = (equipoData.value.actividadesEquipo?.aprobadas || 0) +
    (equipoData.value.compensacionesEquipo?.aprobadas || 0)

  return [
    {
      titulo: 'Supervisores',
      valor: totalSupervisors,
      color: 'indigo'
    },
    {
      titulo: 'Colaboradores',
      valor: totalColaboradores,
      color: 'blue'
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
    }
  ]
})

const estadisticasActividadesEquipo = computed(() => {
  const data = equipoData.value.actividadesEquipo || {}

  return [
    {
      titulo: 'Total Horas',
      valor: (data.total_horas || 0) + 'h',
      color: 'blue'
    },
    {
      titulo: 'Actividades',
      valor: data.total || 0,
      color: 'green'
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
    }
  ]
})

const estadisticasCompensacionesEquipo = computed(() => {
  const data = equipoData.value.compensacionesEquipo || {}

  return [
    {
      titulo: 'Horas solicitadas',
      valor: (data.total_horas || 0) + 'h',
      color: 'orange'
    },
    {
      titulo: 'Solicitudes',
      valor: data.total || 0,
      color: 'warning'
    },
    {
      titulo: 'Aprobadas',
      valor: data.aprobadas || 0,
      color: 'teal'
    },
    {
      titulo: 'Pendientes',
      valor: data.pendientes || 0,
      color: 'grey'
    }
  ]
})

onMounted(async () => {
  const user = authService.getUsuario()
  if (user) {
    usuario.value = user
    await cargarDatos()
  } else {
    router.push('/login')
  }
})

const cargarDatos = async () => {
  try {
    await Promise.all([
      cargarEquipoCompleto(),
      cargarTodosLosDatos()
    ])
    
    await Promise.all([
      cargarEstadisticasActividadesEquipo(),
      cargarEstadisticasCompensacionesEquipo(),
      cargarActividadesRecientes(),
      cargarCompensacionesRecientes()
    ])
  } catch (error) {

  }
}

const cargarEquipoCompleto = async () => {
  try {
    const response = await authService.fetchWithAuth('/usuarios')
    if (response?.success && response.data) {
      const usuarios = response.data

      equipoData.value.colaboradores = usuarios.filter(user =>
        user.rol?.toLowerCase() === 'colaborador'
      )

      equipoData.value.supervisors = usuarios.filter(user =>
        user.rol?.toLowerCase() === 'supervisor'
      )
    } else {
      equipoData.value.colaboradores = []
      equipoData.value.supervisors = []
    }
  } catch (error) {
    equipoData.value.colaboradores = []
    equipoData.value.supervisors = []
  }
}

const cargarTodosLosDatos = async () => {
  try {
    const response = await authService.fetchWithAuth('/historial/director')
    if (response?.success && response.data) {
      todosLosDatos.value = response.data
    }
  } catch (error) {
    todosLosDatos.value = []
  }
}

const cargarEstadisticasActividadesEquipo = async () => {
  try {
    const mesIndex = mesesActividades.value.findIndex(m => m.seleccionado)
    const añoSolicitado = anioActual
    const mesSolicitado = mesIndex + 1

    const actividadesDelMes = todosLosDatos.value.filter(item => {
      if (!item.fecha || (item.type && item.type !== 'actividad')) return false

      const fechaActividad = new Date(item.fecha)
      const añoActividad = fechaActividad.getFullYear()
      const mesActividad = fechaActividad.getMonth() + 1

      return añoActividad === añoSolicitado && mesActividad === mesSolicitado
    })

    equipoData.value.actividadesEquipo = {
      total: actividadesDelMes.length,
      total_horas: actividadesDelMes.reduce((sum, act) => sum + parseFloat(act.total_horas || 0), 0),
      aprobadas: actividadesDelMes.filter(act =>
        act.estado === 'Aprobado' || act.estatus === 'Aprobado' || act.estatus === 'aprobado'
      ).length,
      pendientes: actividadesDelMes.filter(act =>
        act.estado === 'Pendiente' || act.estatus === 'Pendiente' || act.estatus === 'pendiente'
      ).length,
      horas_aprobadas_mes: actividadesDelMes
        .filter(act => act.estado === 'Aprobado' || act.estatus === 'Aprobado' || act.estatus === 'aprobado')
        .reduce((sum, act) => sum + parseFloat(act.total_horas || 0), 0)
    }
  } catch (error) {
    equipoData.value.actividadesEquipo = {}
  }
}

const cargarEstadisticasCompensacionesEquipo = async () => {
  try {
    const mesIndex = mesesCompensaciones.value.findIndex(m => m.seleccionado)
    const añoSolicitado = anioActual
    const mesSolicitado = mesIndex + 1

    const compensacionesDelMes = todosLosDatos.value.filter(item => {
      if (!item.fecha || item.type !== 'compensacion') return false

      const fechaCompensacion = new Date(item.fecha)
      const añoCompensacion = fechaCompensacion.getFullYear()
      const mesCompensacion = fechaCompensacion.getMonth() + 1

      return añoCompensacion === añoSolicitado && mesCompensacion === mesSolicitado
    })

    equipoData.value.compensacionesEquipo = {
      total: compensacionesDelMes.length,
      total_horas: compensacionesDelMes.reduce((sum, comp) => sum + parseFloat(comp.total_horas || comp.horas_solicitadas || 0), 0),
      aprobadas: compensacionesDelMes.filter(comp =>
        comp.estado === 'Aprobado' || comp.estatus === 'aprobado' || comp.estatus === 'Aprobado'
      ).length,
      pendientes: compensacionesDelMes.filter(comp =>
        comp.estado === 'Pendiente' || comp.estatus === 'pendiente' || comp.estatus === 'Pendiente'
      ).length
    }
  } catch (error) {
    equipoData.value.compensacionesEquipo = {}
  }
}

const cargarActividadesRecientes = async () => {
  try {
    const mesIndex = mesesActividades.value.findIndex(m => m.seleccionado)
    const añoSolicitado = anioActual
    const mesSolicitado = mesIndex + 1

    const actividadesDelMes = todosLosDatos.value.filter(item => {
      if (!item.fecha || (item.type && item.type !== 'actividad')) return false

      const fechaActividad = new Date(item.fecha)
      const añoActividad = fechaActividad.getFullYear()
      const mesActividad = fechaActividad.getMonth() + 1

      return añoActividad === añoSolicitado && mesActividad === mesSolicitado
    })

    actividadesRecientes.value = actividadesDelMes
      .sort((a, b) => new Date(b.fecha) - new Date(a.fecha))
      .slice(0, 5)
      .map(actividad => ({
        id: actividad.id,
        colaborador: actividad.colaborador || actividad.colaborador_nombre || 'Colaborador',
        fecha: actividad.fecha,
        titulo: actividad.titulo || actividad.descripcion || 'Sin título',
        hora_inicio: actividad.hora_inicio,
        hora_fin: actividad.hora_fin,
        total_horas: actividad.total_horas,
        estado: actividad.estado,
        estatus: actividad.estatus,
        departamento: actividad.departamento || actividad.usuario_rol
      }))
  } catch (error) {
    actividadesRecientes.value = []
  }
}

const cargarCompensacionesRecientes = async () => {
  try {
    const mesIndex = mesesCompensaciones.value.findIndex(m => m.seleccionado)
    const añoSolicitado = anioActual
    const mesSolicitado = mesIndex + 1

    const compensacionesDelMes = todosLosDatos.value.filter(item => {
      if (!item.fecha || item.type !== 'compensacion') return false

      const fechaCompensacion = new Date(item.fecha)
      const añoCompensacion = fechaCompensacion.getFullYear()
      const mesCompensacion = fechaCompensacion.getMonth() + 1

      return añoCompensacion === añoSolicitado && mesCompensacion === mesSolicitado
    })

    compensacionesRecientes.value = compensacionesDelMes
      .sort((a, b) => new Date(b.fecha) - new Date(a.fecha))
      .slice(0, 5)
      .map(comp => ({
        id: comp.id,
        colaborador: comp.colaborador || comp.colaborador_nombre || 'Colaborador',
        fecha: comp.fecha || comp.fecha_solicitud,
        titulo: comp.titulo || comp.descripcion,
        descripcion: comp.descripcion,
        motivo: comp.motivo,
        total_horas: comp.total_horas || comp.horas_solicitadas,
        horas_solicitadas: comp.horas_solicitadas,
        estado: comp.estado,
        estatus: comp.estatus,
        departamento: comp.departamento || comp.usuario_rol
      }))
  } catch (error) {
    compensacionesRecientes.value = []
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

  await Promise.all([
    cargarEstadisticasActividadesEquipo(),
    cargarActividadesRecientes()
  ])
}

const seleccionarMesCompensaciones = async (index) => {
  if (!mesesCompensaciones.value[index].pasado && !mesesCompensaciones.value[index].actual) {
    return
  }

  mesesCompensaciones.value = mesesCompensaciones.value.map((mes, i) => ({
    ...mes,
    seleccionado: i === index
  }))

  await Promise.all([
    cargarEstadisticasCompensacionesEquipo(),
    cargarCompensacionesRecientes()
  ])
}

const getColorEstatus = (estatus) => {
  if (!estatus) return 'grey'

  const estatusLower = estatus.toLowerCase()
  switch (estatusLower) {
    case 'aprobado':
    case 'aprobada': return 'success'
    case 'pendiente':
      return 'warning'
    case 'rechazado':
    case 'rechazada': return 'error'
    case 'utilizado':
    case 'utilizada': return 'info'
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

.v-card {
  transition: transform 0.2s;
}

.v-card:hover {
  transform: translateY(-2px);
}

@media (max-width: 600px) {
  .text-h4 {
    font-size: 1.5rem !important;
  }

  .text-h5 {
    font-size: 1.25rem !important;
  }
}

.mb-6 {
  margin-bottom: 24px;
}

.mb-4 {
  margin-bottom: 16px;
}

.ma-1 {
  margin: 4px;
}

.mes-actual {
  font-weight: bold !important;
  border-width: 2px !important;
}

.v-chip.mes-actual {
  font-weight: bold !important;
  border-width: 2px !important;
}
</style>