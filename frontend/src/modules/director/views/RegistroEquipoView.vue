<template>
  <div>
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
        Gestiona los registros y solicitudes de colaboradores y supervisores
      </v-card-subtitle>
    </v-card>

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
                Registros del equipo (Colaboradores y Supervisores)
              </h3>

              <v-card class="mb-4" variant="outlined">
                <v-card-text>
                  <v-row>
                    <v-col cols="12" md="4">
                      <v-autocomplete label="Usuario" :items="usuariosFiltro" v-model="filtroUsuario" clearable
                        item-title="nombre" item-value="id" prepend-icon="mdi-account" :loading="cargandoUsuarios"
                        no-data-text="No hay usuarios disponibles"></v-autocomplete>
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
                </v-card-text>
              </v-card>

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

                <template v-slot:item.usuario="{ item }">
                  <div class="d-flex align-center">
                    <v-avatar size="32" :color="getColorUsuario(item.usuario_rol)" class="mr-2">
                      <span class="text-caption">{{ getIniciales(item.colaborador_nombre) }}</span>
                    </v-avatar>
                    <div>
                      <div class="font-weight-medium">{{ item.colaborador_nombre || item.usuario?.nombre || 'N/A' }}
                      </div>
                      <v-chip size="x-small" :color="getColorUsuario(item.usuario_rol)" class="mt-1">
                        {{ formatRol(item.usuario_rol) }}
                      </v-chip>
                    </div>
                  </div>
                </template>

                <template v-slot:item.type="{ item }">
                  <v-chip :color="item.type === 'actividad' ? 'blue' : 'orange'" size="small">
                    {{ item.type === 'actividad' ? 'Actividad' : 'Compensación' }}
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

                    <v-btn v-if="esPendienteDirector(item)" icon size="small" color="orange"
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
                Solicitudes pendientes de aprobación (Director)
              </h3>

              <v-alert v-if="solicitudesPendientes.length === 0" type="info" variant="tonal">
                <v-icon>mdi-check-all</v-icon>
                No hay solicitudes pendientes de aprobación del director
              </v-alert>

              <div v-else>
                <v-row class="mb-4">
                  <v-col cols="12" md="3">
                    <v-card color="warning-lighten-5" variant="outlined">
                      <v-card-text class="text-center">
                        <div class="text-h4">{{ totalPendientes }}</div>
                        <div class="text-caption">Pendientes</div>
                      </v-card-text>
                    </v-card>
                  </v-col>
                  <v-col cols="12" md="3">
                    <v-card color="blue-lighten-5" variant="outlined">
                      <v-card-text class="text-center">
                        <div class="text-h4">{{ actividadesPendientes }}</div>
                        <div class="text-caption">Actividades</div>
                      </v-card-text>
                    </v-card>
                  </v-col>
                  <v-col cols="12" md="3">
                    <v-card color="orange-lighten-5" variant="outlined">
                      <v-card-text class="text-center">
                        <div class="text-h4">{{ compensacionesPendientes }}</div>
                        <div class="text-caption">Compensaciones</div>
                      </v-card-text>
                    </v-card>
                  </v-col>
                  <v-col cols="12" md="3">
                    <v-card color="success-lighten-5" variant="outlined">
                      <v-card-text class="text-center">
                        <div class="text-h4">{{ usuariosConPendientes.length }}</div>
                        <div class="text-caption">Usuarios</div>
                      </v-card-text>
                    </v-card>
                  </v-col>
                </v-row>

                <v-data-table :headers="headersAprobacion" :items="solicitudesPendientes" class="elevation-1">
                  <template v-slot:item.usuario="{ item }">
                    <div class="d-flex align-center">
                      <v-avatar size="32" :color="getColorUsuario(item.usuario_rol)" class="mr-2">
                        <span class="text-caption">{{ getIniciales(item.colaborador_nombre) }}</span>
                      </v-avatar>
                      <div>
                        <div class="font-weight-medium">{{ item.colaborador_nombre || item.usuario?.nombre || 'N/A' }}
                        </div>
                        <div class="text-caption">
                          <v-chip size="x-small" :color="getColorUsuario(item.usuario_rol)">
                            {{ formatRol(item.usuario_rol) }}
                          </v-chip>
                        </div>
                      </div>
                    </div>
                  </template>

                  <template v-slot:item.type="{ item }">
                    <v-chip :color="item.type === 'actividad' ? 'blue' : 'orange'" size="small">
                      {{ item.type === 'actividad' ? 'Actividad' : 'Compensación' }}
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

                <v-card class="mt-4" variant="outlined">
                  <v-card-text class="text-center">
                    <v-btn color="blue" @click="tab = 'registros'">
                      <v-icon left>mdi-list-box</v-icon>
                      Ver todos los registros
                    </v-btn>
                  </v-card-text>
                </v-card>
              </div>
            </div>
          </v-window-item>
        </v-window>
      </v-card-text>
    </v-card>

    <v-dialog v-model="dialogoAprobar" max-width="500">
      <v-card>
        <v-card-title class="d-flex align-center">
          <v-icon color="success" class="mr-2">mdi-check-circle</v-icon>
          Aprobar solicitud como Director
        </v-card-title>
        <v-card-text>
          <p>¿Estás seguro de aprobar la siguiente solicitud como director?</p>
          <v-card variant="outlined" class="mt-2">
            <v-card-text>
              <p><strong>Tipo:</strong>
                <v-chip size="small" :color="registroSeleccionado?.type === 'actividad' ? 'blue' : 'orange'">
                  {{ registroSeleccionado?.type === 'actividad' ? 'Actividad' : 'Compensación' }}
                </v-chip>
              </p>
              <p><strong>Usuario:</strong> {{ registroSeleccionado?.colaborador_nombre ||
                registroSeleccionado?.usuario?.nombre || 'N/A' }}</p>
              <p><strong>Rol:</strong>
                <v-chip size="x-small" :color="getColorUsuario(registroSeleccionado?.usuario_rol)">
                  {{ formatRol(registroSeleccionado?.usuario_rol) }}
                </v-chip>
              </p>
              <p><strong>Actividad:</strong> {{ registroSeleccionado?.titulo }}</p>
              <p><strong>Horas:</strong> {{ registroSeleccionado?.total_horas }}h</p>
              <p><strong>Fecha:</strong> {{ formatFecha(registroSeleccionado?.fecha) }}</p>
            </v-card-text>
          </v-card>

          <v-textarea v-model="comentarioAprobacion" label="Comentario (opcional)" rows="2" class="mt-4"
            placeholder="Ej: Aprobado por el director..."></v-textarea>
        </v-card-text>
        <v-card-actions>
          <v-spacer></v-spacer>
          <v-btn @click="dialogoAprobar = false">Cancelar</v-btn>
          <v-btn color="success" @click="confirmarAprobacion" :loading="procesando">
            Aprobar como Director
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <v-dialog v-model="dialogoRechazar" max-width="500">
      <v-card>
        <v-card-title class="d-flex align-center">
          <v-icon color="error" class="mr-2">mdi-close-circle</v-icon>
          Rechazar solicitud como Director
        </v-card-title>
        <v-card-text>
          <p>¿Estás seguro de rechazar la siguiente solicitud como director?</p>
          <v-card variant="outlined" class="mt-2">
            <v-card-text>
              <p><strong>Tipo:</strong>
                <v-chip size="small" :color="registroSeleccionado?.type === 'actividad' ? 'blue' : 'orange'">
                  {{ registroSeleccionado?.type === 'actividad' ? 'Actividad' : 'Compensación' }}
                </v-chip>
              </p>
              <p><strong>Usuario:</strong> {{ registroSeleccionado?.colaborador_nombre ||
                registroSeleccionado?.usuario?.nombre || 'N/A' }}</p>
              <p><strong>Rol:</strong>
                <v-chip size="x-small" :color="getColorUsuario(registroSeleccionado?.usuario_rol)">
                  {{ formatRol(registroSeleccionado?.usuario_rol) }}
                </v-chip>
              </p>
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
            Rechazar como Director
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

const tab = ref('registros')
const busqueda = ref('')
const filtroUsuario = ref(null)
const filtroTipo = ref(null)
const filtroEstado = ref(null)
const filtroFechaDesde = ref('')
const filtroFechaHasta = ref('')
const cargando = ref(false)
const cargandoUsuarios = ref(false)
const procesando = ref(false)
const usuarios = ref([])
const registros = ref([])

const dialogoAprobar = ref(false)
const dialogoRechazar = ref(false)
const registroSeleccionado = ref(null)
const comentarioAprobacion = ref('')
const comentarioRechazo = ref('')

const tiposRegistro = ref([
  { title: 'Actividad', value: 'actividad' },
  { title: 'Compensación', value: 'compensacion' }
])

const estadosRegistro = ref([
  { title: 'Todos', value: 'todos' },
  { title: 'Pendiente', value: 'pendiente' },
  { title: 'Aprobado', value: 'aprobado' },
  { title: 'Rechazado', value: 'rechazado' },
  { title: 'Utilizado', value: 'utilizado' }
])

const headersRegistros = [
  { title: 'Usuario', key: 'usuario', sortable: true },
  { title: 'Tipo', key: 'type', sortable: true },
  { title: 'Fecha', key: 'fecha', sortable: true },
  { title: 'Actividad', key: 'titulo', sortable: true },
  { title: 'Horas', key: 'total_horas', sortable: true },
  { title: 'Estado', key: 'estado', sortable: true },
  { title: 'Acciones', key: 'acciones', sortable: false }
]

const headersAprobacion = [
  { title: 'Usuario', key: 'usuario', sortable: true },
  { title: 'Tipo', key: 'type', sortable: true },
  { title: 'Fecha', key: 'fecha', sortable: true },
  { title: 'Actividad', key: 'titulo', sortable: true },
  { title: 'Horas', key: 'total_horas', sortable: true },
  { title: 'Acciones', key: 'acciones', sortable: false }
]

const usuariosFiltro = computed(() => {
  return usuarios.value.filter(user =>
    user.rol === 'Colaborador' || user.rol === 'Supervisor'
  )
})

const registrosFiltrados = computed(() => {
  let filtered = [...registros.value]

  if (filtroUsuario.value) {
    filtered = filtered.filter(r => r.user_id === filtroUsuario.value)
  }

  if (filtroTipo.value) {
    filtered = filtered.filter(r => r.type === filtroTipo.value)
  }

  if (filtroEstado.value && filtroEstado.value !== 'todos') {
    filtered = filtered.filter(r =>
      (r.estado || '').toLowerCase() === filtroEstado.value.toLowerCase()
    )
  }

  if (filtroFechaDesde.value) {
    const fechaDesde = new Date(filtroFechaDesde.value)
    filtered = filtered.filter(r => new Date(r.fecha) >= fechaDesde)
  }

  if (filtroFechaHasta.value) {
    const fechaHasta = new Date(filtroFechaHasta.value)
    filtered = filtered.filter(r => new Date(r.fecha) <= fechaHasta)
  }

  return filtered
})

const solicitudesPendientes = computed(() => {
  return registros.value.filter(r => esPendienteDirector(r))
})

const pendientesCount = computed(() => {
  return solicitudesPendientes.value.length
})

const totalPendientes = computed(() => {
  return solicitudesPendientes.value.length
})

const actividadesPendientes = computed(() => {
  return solicitudesPendientes.value.filter(r => r.type === 'actividad').length
})

const compensacionesPendientes = computed(() => {
  return solicitudesPendientes.value.filter(r => r.type === 'compensacion').length
})

const usuariosConPendientes = computed(() => {
  const usuariosSet = new Set()
  solicitudesPendientes.value.forEach(r => {
    if (r.colaborador_nombre) usuariosSet.add(r.colaborador_nombre)
  })
  return Array.from(usuariosSet)
})

const cargarUsuarios = async () => {
  try {
    cargandoUsuarios.value = true
    const response = await authService.fetchWithAuth('/usuarios')
    if (response?.success && response.data) {
      usuarios.value = response.data.filter(user =>
        user.rol === 'Colaborador' || user.rol === 'Supervisor'
      )
    } else {
      usuarios.value = []
    }
  } catch (error) {
    console.error('Error cargando usuarios:', error)
    usuarios.value = []
  } finally {
    cargandoUsuarios.value = false
  }
}

const cargarRegistros = async () => {
  try {
    cargando.value = true
    const response = await authService.fetchWithAuth('/historial/director')
    if (response?.success && response.data) {
      registros.value = response.data
    } else {
      registros.value = []
    }
  } catch (error) {
    console.error('Error cargando registros:', error)
    registros.value = []
  } finally {
    cargando.value = false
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

const getColorUsuario = (rol) => {
  if (!rol) return 'grey'

  const rolLower = rol.toLowerCase()
  if (rolLower.includes('supervisor')) return 'teal'
  return 'green'
}

const formatRol = (rol) => {
  if (!rol) return 'Colaborador'
  return rol
}

const getColorEstado = (estado) => {
  if (!estado) return 'grey'

  const estadoLower = estado.toLowerCase()
  if (estadoLower === 'pendiente') return 'warning'
  if (estadoLower === 'aprobado') return 'success'
  if (estadoLower === 'rechazado') return 'error'
  if (estadoLower === 'utilizado') return 'info'
  return 'grey'
}

const esPendienteDirector = (item) => {
  const estado = item.estado || item.estatus || ''
  const estadoLower = estado.toLowerCase()

  return estadoLower === 'pendiente'
}

const esAprobado = (item) => {
  const estado = item.estado || item.estatus || ''
  const estadoLower = estado.toLowerCase()
  return estadoLower === 'aprobado'
}

const esRechazado = (item) => {
  const estado = item.estado || item.estatus || ''
  const estadoLower = estado.toLowerCase()
  return estadoLower === 'rechazado'
}

const esUtilizado = (item) => {
  const estado = item.estado || item.estatus || ''
  const estadoLower = estado.toLowerCase()
  return estadoLower === 'utilizado'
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
    return { name: 'director-detalles', params: { id: item.id } }
  } else {
    return { name: 'director-detalles-compensacion', params: { id: item.id } }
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

    const data = {
      accion: 'aprobar',
      comentario: comentarioAprobacion.value
    }

    if (registroSeleccionado.value.type === 'actividad') {
      const response = await authService.aprobarRechazarDirector(
        registroSeleccionado.value.id,
        'aprobar',
        comentarioAprobacion.value
      )

      if (response?.success) {
        await cargarRegistros()
        dialogoAprobar.value = false
        comentarioAprobacion.value = ''
      } else {
        throw new Error(response?.message || 'Error al aprobar')
      }
    }
    else {
      const response = await authService.aprobarCompensacionDirector(registroSeleccionado.value.id, {
        accion: 'aprobar',
        comentario: comentarioAprobacion.value,
        horas_aprobadas: registroSeleccionado.value.total_horas || registroSeleccionado.value.horas_solicitadas
      })

      if (response?.success) {
        await cargarRegistros()
        dialogoAprobar.value = false
        comentarioAprobacion.value = ''
      } else {
        throw new Error(response?.message || 'Error al aprobar')
      }
    }
  } catch (error) {
    console.error('Error al aprobar:', error)
    alert('Error al aprobar la solicitud: ' + error.message)
  } finally {
    procesando.value = false
  }
}

const confirmarRechazo = async () => {
  try {
    procesando.value = true

    const data = {
      accion: 'rechazar',
      comentario: comentarioRechazo.value,
      aprobador_id: authService.getUsuario()?.id,
      aprobador_name: authService.getUsuario()?.nombre,
      aprobador_rol: 'Director'
    }

    if (registroSeleccionado.value.type === 'actividad') {
      const response = await authService.fetchWithAuth(`/director/aprobar/${registroSeleccionado.value.id}`, {
        method: 'POST',
        body: JSON.stringify(data)
      })

      if (response?.success) {
        await cargarRegistros()
        dialogoRechazar.value = false
      } else {
        throw new Error(response?.message || 'Error al rechazar')
      }
    } else {
      const response = await authService.fetchWithAuth(`/compensaciones/${registroSeleccionado.value.id}/aprobar-director`, {
        method: 'POST',
        body: JSON.stringify(data)
      })

      if (response?.success) {
        await cargarRegistros()
        dialogoRechazar.value = false
      } else {
        throw new Error(response?.message || 'Error al rechazar')
      }
    }
  } catch (error) {
  } finally {
    procesando.value = false
  }
}

onMounted(async () => {
  await Promise.all([
    cargarUsuarios(),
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