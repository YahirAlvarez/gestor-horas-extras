<template>
  <div>
    <!-- Encabezado -->
    <v-card class="mb-6">
      <v-card-title class="d-flex align-center">
        <v-icon icon="mdi-account-group" color="primary" class="mr-2"></v-icon>
        Gestión del Equipo
        <v-spacer></v-spacer>
        <v-chip v-if="pendientesCount > 0" color="error" class="ml-2">
          <v-icon start>mdi-alert-circle</v-icon>
          {{ pendientesCount }} pendientes
        </v-chip>
      </v-card-title>
      <v-card-subtitle>
        Gestiona los registros y solicitudes de los miembros de tu equipo
      </v-card-subtitle>
    </v-card>

    <!-- Pestañas principales -->
    <v-card>
      <v-tabs v-model="tab" bg-color="transparent" grow>
        <v-tab value="registros" :class="tab === 'registros' ? 'blue-tab' : 'grey-tab'">
          <v-icon left>mdi-list-box</v-icon>
          Ver Registros
        </v-tab>
        <v-tab value="aprobar" :class="tab === 'aprobar' ? 'orange-tab' : 'grey-tab'">
          <v-icon left>mdi-check-circle</v-icon>
          Aprobar Solicitudes
          <v-badge v-if="pendientesCount > 0" color="error" :content="pendientesCount" class="ml-2"></v-badge>
        </v-tab>
      </v-tabs>

      <v-divider></v-divider>

      <v-card-text>
        <v-window v-model="tab">
          <v-window-item value="registros">
            <div class="mb-6">
              <h3 class="mb-4 text-h6 blue--text">
                <v-icon color="blue" class="mr-2">mdi-list-box</v-icon>
                Registros del equipo
              </h3>

              <!-- Filtros -->
              <v-card class="mb-4" variant="outlined">
                <v-card-text>
                  <v-row>
                    <v-col cols="12" md="4">
                      <v-autocomplete label="Colaborador" :items="colaboradoresFiltro" v-model="filtroColaborador"
                        clearable item-title="nombre" item-value="id" prepend-icon="mdi-account"
                        :loading="cargandoColaboradores" no-data-text="No hay colaboradores disponibles"
                        return-object></v-autocomplete>
                    </v-col>
                    <v-col cols="12" md="4">
                      <v-select label="Tipo" :items="tiposRegistro" v-model="filtroTipo" clearable
                        prepend-icon="mdi-format-list-bulleted-type"></v-select>
                    </v-col>
                    <v-col cols="12" md="4">
                      <v-select label="Estado" :items="estadosRegistro" v-model="filtroEstado" clearable
                        prepend-icon="mdi-filter"></v-select>
                    </v-col>
                  </v-row>
                  <v-row>
                    <v-col cols="12" md="6">
                      <v-text-field type="date" label="Fecha desde" v-model="filtroFechaDesde"
                        prepend-icon="mdi-calendar" clearable></v-text-field>
                    </v-col>
                    <v-col cols="12" md="6">
                      <v-text-field type="date" label="Fecha hasta" v-model="filtroFechaHasta"
                        prepend-icon="mdi-calendar" clearable></v-text-field>
                    </v-col>
                  </v-row>

                  <!-- Botón limpiar filtros -->
                  <v-row v-if="hayFiltrosActivos">
                    <v-col cols="12" class="d-flex justify-end">
                      <v-btn color="grey-darken-1" variant="text" @click="limpiarFiltros">
                        <v-icon start>mdi-filter-remove</v-icon>
                        Limpiar filtros
                      </v-btn>
                    </v-col>
                  </v-row>
                </v-card-text>
              </v-card>

              <!-- Tabla de registros -->
              <v-data-table :headers="headersRegistros" :items="registrosFiltrados" :search="busqueda"
                :loading="cargando" class="elevation-1">
                <template v-slot:top>
                  <v-toolbar flat>
                    <v-text-field v-model="busqueda" label="Buscar registros..." prepend-icon="mdi-magnify" clearable
                      class="mt-4"></v-text-field>
                    <v-spacer></v-spacer>
                    <v-btn color="primary" @click="cargarRegistros" :loading="cargando">
                      <v-icon left>mdi-refresh</v-icon>
                      Actualizar
                    </v-btn>
                  </v-toolbar>
                </template>

                <template v-slot:item.colaborador="{ item }">
                  <div class="d-flex align-center">
                    <v-avatar size="32" color="blue-lighten-5" class="mr-2">
                      <span class="text-caption">{{ getIniciales(item.colaborador) }}</span>
                    </v-avatar>
                    {{ item.colaborador }}
                  </div>
                </template>

                <template v-slot:item.type="{ item }">
                  <v-chip :color="item.type === 'actividad' ? 'blue' : 'orange'" size="small">
                    {{ item.type === 'actividad' ? 'Actividad' : 'Horas Reclamadas' }}
                  </v-chip>
                </template>

                <template v-slot:item.fecha="{ item }">
                  {{ formatFecha(item.fecha) }}
                </template>

                <template v-slot:item.estado="{ item }">
                  <v-chip :color="getColorEstado(item.estado)" size="small">
                    {{ item.estado }}
                  </v-chip>
                </template>

                <template v-slot:item.total_horas="{ item }">
                  <strong>{{ item.total_horas }}h</strong>
                </template>

                <template v-slot:item.acciones="{ item }">
                  <div class="d-flex">
                    <v-btn icon size="small" :to="getRutaDetalles(item)" color="info" class="mr-1" title="Ver detalles">
                      <v-icon small>mdi-eye</v-icon>
                    </v-btn>

                    <v-btn v-if="esPendienteSupervisor(item)" icon size="small" color="orange"
                      @click="irAprobarRegistro(item)" title="Pendiente de aprobación">
                      <v-icon small>mdi-help-circle</v-icon>
                    </v-btn>

                    <v-btn v-else-if="esAprobado(item)" icon size="small" color="success" title="Aprobado" disabled>
                      <v-icon small>mdi-check-circle</v-icon>
                    </v-btn>

                    <v-btn v-else-if="esRechazado(item)" icon size="small" color="error" title="Rechazado" disabled>
                      <v-icon small>mdi-close-circle</v-icon>
                    </v-btn>

                    <v-btn v-else-if="esUtilizado(item)" icon size="small" color="info" title="Utilizado" disabled>
                      <v-icon small>mdi-check</v-icon>
                    </v-btn>

                    <v-btn v-if="esPendienteDirector(item)" icon size="small" color="grey" disabled
                      title="Pendiente de Director">
                      <v-icon small>mdi-clock-outline</v-icon>
                    </v-btn>
                  </div>
                </template>

                <template v-slot:no-data>
                  <div class="text-center py-4">
                    <v-icon size="large" color="grey" class="mb-2">mdi-database-off</v-icon>
                    <p>No hay registros disponibles</p>
                    <v-btn @click="cargarRegistros" color="primary" class="mt-2">
                      Recargar
                    </v-btn>
                  </div>
                </template>
              </v-data-table>
            </div>
          </v-window-item>

          <v-window-item value="aprobar">
            <div>
              <h3 class="mb-4 text-h6 orange--text">
                <v-icon color="orange" class="mr-2">mdi-check-circle</v-icon>
                Solicitudes pendientes de aprobación
              </h3>

              <v-alert v-if="solicitudesPendientesSupervisor.length === 0" type="info" variant="tonal">
                <v-icon>mdi-check-all</v-icon>
                No hay solicitudes pendientes de aprobación
              </v-alert>

              <div v-else>
                <!-- Estadísticas rápidas -->
                <v-row class="mb-4">
                  <v-col cols="12" md="3">
                    <v-card color="warning-lighten-5" variant="outlined">
                      <v-card-text class="text-center">
                        <div class="text-h4">{{ totalPendientesSupervisor }}</div>
                        <div class="text-caption">Pendientes</div>
                      </v-card-text>
                    </v-card>
                  </v-col>
                  <v-col cols="12" md="3">
                    <v-card color="blue-lighten-1" variant="outlined">
                      <v-card-text class="text-center">
                        <div class="text-h4">{{ actividadesPendientesSupervisor }}</div>
                        <div class="text-caption">Actividades</div>
                      </v-card-text>
                    </v-card>
                  </v-col>
                  <v-col cols="12" md="3">
                    <v-card color="orange-lighten-1" variant="outlined">
                      <v-card-text class="text-center">
                        <div class="text-h4">{{ compensacionesPendientesSupervisor }}</div>
                        <div class="text-caption">Compensaciones</div>
                      </v-card-text>
                    </v-card>
                  </v-col>
                  <v-col cols="12" md="3">
                    <v-card color="success-lighten-5" variant="outlined">
                      <v-card-text class="text-center">
                        <div class="text-h4">{{ colaboradoresConPendientesSupervisor.length }}</div>
                        <div class="text-caption">Colaboradores</div>
                      </v-card-text>
                    </v-card>
                  </v-col>
                </v-row>

                <!-- Tabla de aprobaciones -->
                <v-data-table :headers="headersAprobacion" :items="solicitudesPendientesSupervisor" class="elevation-1">
                  <template v-slot:item.colaborador="{ item }">
                    <div class="d-flex align-center">
                      <v-avatar size="32" color="blue-lighten-5" class="mr-2">
                        <span class="text-caption">{{ getIniciales(item.colaborador) }}</span>
                      </v-avatar>
                      <div>
                        <div class="font-weight-medium">{{ item.colaborador }}</div>
                        <div class="text-caption text-grey">{{ item.departamento || 'Sin departamento' }}</div>
                      </div>
                    </div>
                  </template>

                  <template v-slot:item.type="{ item }">
                    <v-chip :color="item.type === 'actividad' ? 'blue' : 'orange'" size="small">
                      {{ item.type === 'actividad' ? 'Actividad' : 'Horas Reclamadas' }}
                    </v-chip>
                  </template>

                  <template v-slot:item.fecha="{ item }">
                    {{ formatFecha(item.fecha) }}
                  </template>

                  <template v-slot:item.total_horas="{ item }">
                    <strong>{{ item.total_horas }}h</strong>
                  </template>

                  <template v-slot:item.acciones="{ item }">
                    <div class="d-flex">
                      <v-btn color="success" size="small" @click="mostrarDialogoAprobar(item)" class="mr-2">
                        <v-icon left small>mdi-check</v-icon>
                        Aprobar
                      </v-btn>
                      <v-btn color="error" size="small" variant="outlined" @click="mostrarDialogoRechazar(item)">
                        <v-icon left small>mdi-close</v-icon>
                        Rechazar
                      </v-btn>
                    </div>
                  </template>
                </v-data-table>
              </div>
            </div>
          </v-window-item>
        </v-window>
      </v-card-text>
    </v-card>

    <!-- Diálogo para aprobar -->
    <v-dialog v-model="dialogoAprobar" max-width="500">
      <v-card>
        <v-card-title class="d-flex align-center">
          <v-icon color="success" class="mr-2">mdi-check-circle</v-icon>
          Aprobar solicitud
        </v-card-title>
        <v-card-text>
          <p>¿Estás seguro de aprobar la siguiente solicitud?</p>
          <v-card variant="outlined" class="mt-2">
            <v-card-text>
              <p><strong>Tipo:</strong>
                <v-chip size="small" :color="registroSeleccionado?.type === 'actividad' ? 'blue' : 'orange'">
                  {{ registroSeleccionado?.type === 'actividad' ? 'Actividad' : 'Compensación' }}
                </v-chip>
              </p>
              <p><strong>Colaborador:</strong> {{ registroSeleccionado?.colaborador }}</p>
              <p><strong>Actividad:</strong> {{ registroSeleccionado?.titulo }}</p>
              <p><strong>Horas:</strong> {{ registroSeleccionado?.total_horas }}h</p>
              <p><strong>Fecha:</strong> {{ formatFecha(registroSeleccionado?.fecha) }}</p>
            </v-card-text>
          </v-card>

          <v-textarea v-model="comentarioAprobacion" label="Comentario (opcional)" rows="2" class="mt-4"
            placeholder="Ej: Aprobado por cumplir con los requerimientos..."></v-textarea>
        </v-card-text>
        <v-card-actions>
          <v-spacer></v-spacer>
          <v-btn @click="dialogoAprobar = false">Cancelar</v-btn>
          <v-btn color="success" @click="confirmarAprobacion" :loading="procesando">
            Aprobar
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Diálogo para rechazar -->
    <v-dialog v-model="dialogoRechazar" max-width="500">
      <v-card>
        <v-card-title class="d-flex align-center">
          <v-icon color="error" class="mr-2">mdi-close-circle</v-icon>
          Rechazar solicitud
        </v-card-title>
        <v-card-text>
          <p>¿Estás seguro de rechazar la siguiente solicitud?</p>
          <v-card variant="outlined" class="mt-2">
            <v-card-text>
              <p><strong>Tipo:</strong>
                <v-chip size="small" :color="registroSeleccionado?.type === 'actividad' ? 'blue' : 'orange'">
                  {{ registroSeleccionado?.type === 'actividad' ? 'Actividad' : 'Compensación' }}
                </v-chip>
              </p>
              <p><strong>Colaborador:</strong> {{ registroSeleccionado?.colaborador }}</p>
              <p><strong>Actividad:</strong> {{ registroSeleccionado?.titulo }}</p>
              <p><strong>Horas:</strong> {{ registroSeleccionado?.total_horas }}h</p>
            </v-card-text>
          </v-card>

          <v-textarea v-model="comentarioRechazo" label="Comentario (requerido)" rows="3" class="mt-4"
            placeholder="Indica el motivo del rechazo..." :rules="[v => !!v || 'El comentario es requerido']"
            required></v-textarea>
        </v-card-text>
        <v-card-actions>
          <v-spacer></v-spacer>
          <v-btn @click="dialogoRechazar = false">Cancelar</v-btn>
          <v-btn color="error" @click="confirmarRechazo" :disabled="!comentarioRechazo" :loading="procesando">
            Rechazar
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import authService from '@/modules/auth/services/authService'

const router = useRouter()

// Estados
const tab = ref('registros')
const busqueda = ref('')
const filtroColaborador = ref(null)
const filtroTipo = ref(null)
const filtroEstado = ref(null)
const filtroFechaDesde = ref('')
const filtroFechaHasta = ref('')
const cargando = ref(false)
const cargandoColaboradores = ref(false)
const procesando = ref(false)
const colaboradores = ref([])
const registros = ref([])
const usuarioActual = ref(null)

// Diálogos
const dialogoAprobar = ref(false)
const dialogoRechazar = ref(false)
const registroSeleccionado = ref(null)
const comentarioAprobacion = ref('')
const comentarioRechazo = ref('')

// Datos para filtros
const tiposRegistro = ref([
  { title: 'Actividad', value: 'actividad' },
  { title: 'Horas Reclamadas', value: 'compensacion' }
])

const estadosRegistro = ref([
  { title: 'Todos', value: 'todos' },
  { title: 'Pendiente', value: 'Pendiente' },
  { title: 'Aprobado', value: 'Aprobado' },
  { title: 'Rechazado', value: 'Rechazado' },
  { title: 'Utilizado', value: 'Utilizado' }
])

// Headers para tablas
const headersRegistros = [
  { title: 'Colaborador', key: 'colaborador', sortable: true },
  { title: 'Tipo', key: 'type', sortable: true },
  { title: 'Fecha', key: 'fecha', sortable: true },
  { title: 'Actividad', key: 'titulo', sortable: true },
  { title: 'Horas', key: 'total_horas', sortable: true },
  { title: 'Estado', key: 'estado', sortable: true },
  { title: 'Acciones', key: 'acciones', sortable: false }
]

const headersAprobacion = [
  { title: 'Colaborador', key: 'colaborador', sortable: true },
  { title: 'Tipo', key: 'type', sortable: true },
  { title: 'Fecha', key: 'fecha', sortable: true },
  { title: 'Actividad', key: 'titulo', sortable: true },
  { title: 'Horas', key: 'total_horas', sortable: true },
  { title: 'Acciones', key: 'acciones', sortable: false }
]

const colaboradoresFiltro = computed(() => {
  return colaboradores.value.map(user => ({
    id: user.id,
    nombre: user.nombre || user.name || user.email || `Usuario ${user.id}`,
    email: user.email
  }))
})

const hayFiltrosActivos = computed(() => {
  return filtroColaborador.value || 
         filtroTipo.value || 
         filtroEstado.value || 
         filtroFechaDesde.value || 
         filtroFechaHasta.value
})

const nombreSupervisorActual = computed(() => {
  return usuarioActual.value?.nombre || usuarioActual.value?.name || ''
})

const registrosColaboradores = computed(() => {
  if (!nombreSupervisorActual.value) return []
  
  return registros.value.filter(registro => {
    return registro.colaborador !== nombreSupervisorActual.value
  })
})

const registrosFiltrados = computed(() => {
  let filtered = [...registrosColaboradores.value]
  
  if (filtroColaborador.value) {
    const nombreColaborador = filtroColaborador.value.nombre || filtroColaborador.value
    filtered = filtered.filter(r => r.colaborador === nombreColaborador)
  }
  
  if (filtroTipo.value) {
    filtered = filtered.filter(r => r.type === filtroTipo.value)
  }
  
  if (filtroEstado.value && filtroEstado.value !== 'todos') {
    filtered = filtered.filter(r => r.estado === filtroEstado.value)
  }
  
  if (filtroFechaDesde.value) {
    const fechaDesde = new Date(filtroFechaDesde.value)
    fechaDesde.setHours(0, 0, 0, 0)
    filtered = filtered.filter(r => {
      const fechaReg = new Date(r.fecha)
      fechaReg.setHours(0, 0, 0, 0)
      return fechaReg >= fechaDesde
    })
  }
  
  if (filtroFechaHasta.value) {
    const fechaHasta = new Date(filtroFechaHasta.value)
    fechaHasta.setHours(23, 59, 59, 999)
    filtered = filtered.filter(r => {
      const fechaReg = new Date(r.fecha)
      return fechaReg <= fechaHasta
    })
  }
  
  return filtered
})

const solicitudesPendientesSupervisor = computed(() => {
  if (!nombreSupervisorActual.value) return []
  
  return registros.value.filter(r => {
    if (r.colaborador === nombreSupervisorActual.value) return false
    
    return esPendienteSupervisor(r)
  })
})

const pendientesCount = computed(() => {
  return solicitudesPendientesSupervisor.value.length
})

const totalPendientesSupervisor = computed(() => {
  return solicitudesPendientesSupervisor.value.length
})

const actividadesPendientesSupervisor = computed(() => {
  return solicitudesPendientesSupervisor.value.filter(r => r.type === 'actividad').length
})

const compensacionesPendientesSupervisor = computed(() => {
  return solicitudesPendientesSupervisor.value.filter(r => r.type === 'compensacion').length
})

const colaboradoresConPendientesSupervisor = computed(() => {
  const colaboradoresSet = new Set()
  solicitudesPendientesSupervisor.value.forEach(r => {
    if (r.colaborador) colaboradoresSet.add(r.colaborador)
  })
  return Array.from(colaboradoresSet)
})

// Métodos
const cargarUsuarioActual = () => {
  usuarioActual.value = authService.getUsuario()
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

const cargarRegistros = async () => {
  try {
    cargando.value = true
    
    const response = await authService.getHistorialSupervisor({})
    
    if (response?.success && response.data) {
      registros.value = response.data
    } else {
      registros.value = []
    }
  } catch (error) {
    registros.value = []
  } finally {
    cargando.value = false
  }
}

const limpiarFiltros = () => {
  filtroColaborador.value = null
  filtroTipo.value = null
  filtroEstado.value = null
  filtroFechaDesde.value = ''
  filtroFechaHasta.value = ''
  busqueda.value = ''
}

const getIniciales = (nombre) => {
  if (!nombre) return '??'
  const partes = nombre.split(' ')
  if (partes.length >= 2) {
    return (partes[0][0] + partes[1][0]).toUpperCase()
  }
  return nombre.substring(0, 2).toUpperCase()
}

const getColorEstado = (estado) => {
  if (!estado) return 'grey'
  
  const estadoLower = estado.toLowerCase()
  switch (estadoLower) {
    case 'aprobado': return 'success'
    case 'pendiente': return 'warning'
    case 'pendiente director': return 'grey'
    case 'rechazado': return 'error'
    case 'utilizado': return 'info'
    default: return 'grey'
  }
}

const esPendienteSupervisor = (item) => {
  const estado = item?.estado || ''
  if (item.type === 'actividad') {
    return estado === 'Pendiente'
  } else {
    return estado === 'Pendiente'
  }
}

const esPendienteDirector = (item) => {
  const estado = item?.estado || ''
  return item.type === 'compensacion' && estado === 'Pendiente Director'
}

const esAprobado = (item) => {
  const estado = item?.estado || ''
  return estado.toLowerCase() === 'aprobado'
}

const esRechazado = (item) => {
  const estado = item?.estado || ''
  return estado.toLowerCase() === 'rechazado'
}

const esUtilizado = (item) => {
  const estado = item?.estado || ''
  return estado.toLowerCase() === 'utilizado'
}

const formatFecha = (fecha) => {
  if (!fecha) return ''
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

const getRutaDetalles = (item) => {
  if (item.type === 'actividad') {
    return { name: 'supervisor-detalles', params: { id: item.id } }
  } else {
    return { name: 'supervisor-detalles-compensacion', params: { id: item.id } }
  }
}

const irAprobarRegistro = (registro) => {
  registroSeleccionado.value = registro
  tab.value = 'aprobar'
}

const mostrarDialogoAprobar = (registro) => {
  registroSeleccionado.value = registro
  comentarioAprobacion.value = ''
  dialogoAprobar.value = true
}

const mostrarDialogoRechazar = (registro) => {
  registroSeleccionado.value = registro
  comentarioRechazo.value = ''
  dialogoRechazar.value = true
}

const confirmarAprobacion = async () => {
  try {
    procesando.value = true
    
    if (registroSeleccionado.value.type === 'actividad') {
      await authService.aprobarRechazarSupervisor(
        registroSeleccionado.value.id, 
        'aprobar',
        comentarioAprobacion.value
      )
    } else {
      await authService.aprobarRechazarCompensacion(
        registroSeleccionado.value.id, 
        { 
          accion: 'aprobar', 
          comentario: comentarioAprobacion.value
        }
      )
    }
    
    await cargarRegistros()
    dialogoAprobar.value = false
  } catch (error) {
    // Error silencioso
  } finally {
    procesando.value = false
  }
}

const confirmarRechazo = async () => {
  try {
    procesando.value = true
    
    if (registroSeleccionado.value.type === 'actividad') {
      await authService.aprobarRechazarSupervisor(
        registroSeleccionado.value.id, 
        'rechazar',
        comentarioRechazo.value
      )
    } else {
      await authService.aprobarRechazarCompensacion(
        registroSeleccionado.value.id, 
        { 
          accion: 'rechazar', 
          comentario: comentarioRechazo.value
        }
      )
    }
    
    await cargarRegistros()
    dialogoRechazar.value = false
  } catch (error) {
    // Error silencioso
  } finally {
    procesando.value = false
  }
}

onMounted(async () => {
  cargarUsuarioActual()
  await Promise.all([
    cargarColaboradores(),
    cargarRegistros()
  ])
})
</script>

<style scoped>
.blue-tab {
  color: #1976D2 !important;
  border-bottom: 2px solid #1976D2 !important;
}

.orange-tab {
  color: #FF9800 !important;
  border-bottom: 2px solid #FF9800 !important;
}

.grey-tab {
  color: #9E9E9E !important;
}
</style>