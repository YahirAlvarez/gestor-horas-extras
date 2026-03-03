<template>
  <v-container>
    <v-card>
      <v-card-title class="d-flex align-center">
        <v-btn icon @click="$router.go(-1)" class="mr-2">
          <v-icon>mdi-arrow-left</v-icon>
        </v-btn>
        <v-avatar color="primary" size="40" class="mr-3">
          <v-icon color="white">mdi-calendar-check</v-icon>
        </v-avatar>
        <div>
          <div class="text-h5">Detalles de Compensación</div>
          <div class="text-caption text-medium-emphasis">
            Solicitud #{{ compensacion?.id || 'Cargando...' }}
          </div>
        </div>
      </v-card-title>

      <v-divider class="my-2"></v-divider>

      <v-card-text v-if="cargando">
        <div class="text-center py-8">
          <v-progress-circular indeterminate color="primary" size="64"></v-progress-circular>
          <div class="mt-4 text-body-1">Cargando información de la compensación...</div>
        </div>
      </v-card-text>

      <v-card-text v-else-if="compensacion">
        <v-row>
          <v-col cols="12" md="6">
            <v-card variant="outlined" class="h-100">
              <v-card-title class="text-subtitle-1 bg-blue-lighten-5">
                <v-icon left color="blue">mdi-information</v-icon>
                Información de la Solicitud
              </v-card-title>
              <v-card-text>
                <v-list density="comfortable" class="py-0">
                  <v-list-item class="px-0">
                    <v-list-item-title class="text-caption text-medium-emphasis">
                      Colaborador
                    </v-list-item-title>
                    <v-list-item-subtitle class="text-body-1 font-weight-medium">
                      {{ compensacion.usuario?.nombre || 'N/A' }}
                    </v-list-item-subtitle>
                  </v-list-item>

                  <v-list-item class="px-0">
                    <v-list-item-title class="text-caption text-medium-emphasis">
                      Supervisor
                    </v-list-item-title>
                    <v-list-item-subtitle class="text-body-1">
                      {{ compensacion.supervisor_nombre || 'No asignado' }}
                    </v-list-item-subtitle>
                  </v-list-item>

                  <v-list-item class="px-0">
                    <v-list-item-title class="text-caption text-medium-emphasis">
                      Correo
                    </v-list-item-title>
                    <v-list-item-subtitle class="text-body-1">
                      {{ compensacion.usuario?.correo || 'N/A' }}
                    </v-list-item-subtitle>
                  </v-list-item>

                  <v-list-item class="px-0">
                    <v-list-item-title class="text-caption text-medium-emphasis">
                      Fecha de Solicitud
                    </v-list-item-title>
                    <v-list-item-subtitle class="text-body-1">
                      {{ formatFecha(compensacion.created_at) }}
                    </v-list-item-subtitle>
                  </v-list-item>

                  <v-list-item class="px-0">
                    <v-list-item-title class="text-caption text-medium-emphasis">
                      Fecha para Compensar
                    </v-list-item-title>
                    <v-list-item-subtitle class="text-body-1">
                      {{ formatFecha(compensacion.fecha_compensacion) }}
                    </v-list-item-subtitle>
                  </v-list-item>

                  <v-list-item class="px-0">
                    <v-list-item-title class="text-caption text-medium-emphasis">
                      Horas Solicitadas
                    </v-list-item-title>
                    <v-list-item-subtitle class="text-body-1">
                      <v-chip color="blue" variant="tonal" size="small">
                        {{ formatHoras(compensacion.horas_solicitadas) }} horas
                      </v-chip>
                    </v-list-item-subtitle>
                  </v-list-item>

                  <v-list-item class="px-0">
                    <v-list-item-title class="text-caption text-medium-emphasis">
                      Horas Aprobadas
                    </v-list-item-title>
                    <v-list-item-subtitle class="text-body-1">
                      <v-chip :color="horasAprobadasColor" variant="tonal" size="small">
                        {{ horasAprobadasTexto }}
                      </v-chip>
                    </v-list-item-subtitle>
                  </v-list-item>

                  <v-list-item class="px-0">
                    <v-list-item-title class="text-caption text-medium-emphasis">
                      Tipo de Compensación
                    </v-list-item-title>
                    <v-list-item-subtitle class="text-body-1">
                      {{ formatTipoCompensacion(compensacion.tipo) }}
                    </v-list-item-subtitle>
                  </v-list-item>
                </v-list>
              </v-card-text>
            </v-card>
          </v-col>

          <v-col cols="12" md="6">
            <v-card variant="outlined" class="h-100">
              <v-card-title class="text-subtitle-1" :class="`bg-${getColorEstatus(compensacion.estatus)}-lighten-5`">
                <v-icon left :color="getColorEstatus(compensacion.estatus)">
                  {{ getIconEstatus(compensacion.estatus) }}
                </v-icon>
                Estatus y Acciones
              </v-card-title>
              <v-card-text class="text-center py-6">
                <v-chip :color="getColorEstatus(compensacion.estatus)" size="x-large" class="mb-4" label>
                  <v-icon start size="large">{{ getIconEstatus(compensacion.estatus) }}</v-icon>
                  {{ formatEstatus(compensacion.estatus) }}
                </v-chip>

                <div v-if="puedeAprobarDirector" class="mt-6">
                  <v-btn color="success" size="large" @click="dialogAprobar = true" :loading="procesandoAprobacion"
                    prepend-icon="mdi-check" class="mr-2" variant="tonal">
                    Aprobar
                  </v-btn>

                  <v-btn color="error" size="large" @click="dialogRechazar = true" :loading="procesandoRechazo"
                    prepend-icon="mdi-close" variant="tonal">
                    Rechazar
                  </v-btn>

                  <div class="text-caption mt-2 text-medium-emphasis">
                    Como director, puedes aprobar o rechazar esta solicitud
                  </div>
                </div>
              </v-card-text>
            </v-card>
          </v-col>
        </v-row>

        <v-row class="mt-4">
          <v-col cols="12">
            <v-card variant="outlined">
              <v-card-title class="text-subtitle-1 bg-indigo-lighten-5">
                <v-icon left color="indigo">mdi-text-box-outline</v-icon>
                Motivo de la Solicitud
              </v-card-title>
              <v-card-text>
                <div class="text-body-1 pa-4 bg-grey-lighten-5 rounded-lg">
                  {{ compensacion.motivo || 'No se especificó un motivo.' }}
                </div>
              </v-card-text>
            </v-card>
          </v-col>
        </v-row>

        <v-row class="mt-4" v-if="compensacion.horas_extras && compensacion.horas_extras.length > 0">
          <v-col cols="12">
            <v-card variant="outlined">
              <v-card-title class="text-subtitle-1 bg-cyan-lighten-5">
                <v-icon left color="cyan">mdi-clock-plus</v-icon>
                Horas Extras Utilizadas
                <v-chip size="small" class="ml-2">
                  {{ compensacion.horas_extras.length }} actividad(es)
                </v-chip>
              </v-card-title>
              <v-card-text>
                <v-table density="comfortable" class="rounded-lg">
                  <thead>
                    <tr class="bg-grey-lighten-4">
                      <th class="font-weight-bold">Fecha</th>
                      <th class="font-weight-bold">Actividad</th>
                      <th class="font-weight-bold">Horario</th>
                      <th class="font-weight-bold">Horas</th>
                      <th class="font-weight-bold">Estatus</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="hora in compensacion.horas_extras" :key="hora.id">
                      <td>{{ formatFecha(hora.fecha) }}</td>
                      <td>
                        <div class="font-weight-medium">{{ hora.titulo_actividad }}</div>
                        <div class="text-caption text-medium-emphasis">
                          {{ truncateText(hora.descripcion_actividad, 60) }}
                        </div>
                      </td>
                      <td>
                        <v-chip size="small" variant="outlined" color="blue">
                          {{ hora.hora_inicio }} - {{ hora.hora_fin }}
                        </v-chip>
                      </td>
                      <td>
                        <v-chip size="small" color="primary">
                          {{ formatHoras(hora.total_horas) }} h
                        </v-chip>
                      </td>
                      <td>
                        <v-chip :color="getColorEstatusHoraExtra(hora.estatus)" size="small" density="comfortable">
                          {{ hora.estatus }}
                        </v-chip>
                      </td>
                    </tr>
                  </tbody>
                </v-table>
              </v-card-text>
            </v-card>
          </v-col>
        </v-row>

        <v-row class="mt-4" v-if="compensacion.aprobaciones && compensacion.aprobaciones.length > 0">
          <v-col cols="12">
            <v-card variant="outlined">
              <v-card-title class="text-subtitle-1 bg-amber-lighten-5">
                <v-icon left color="amber">mdi-history</v-icon>
                Historial de Aprobaciones
                <v-chip size="small" class="ml-2">
                  {{ compensacion.aprobaciones.length }} paso(s)
                </v-chip>
              </v-card-title>
              <v-card-text>
                <v-timeline align="start" side="end" density="compact">
                  <v-timeline-item v-for="(aprobacion, index) in compensacion.aprobaciones" :key="aprobacion.id"
                    :dot-color="getColorAprobacion(aprobacion.estatus || aprobacion.accion)" size="small"
                    :fill-dot="index === 0">
                    <template v-slot:opposite>
                      <div class="text-caption text-medium-emphasis">
                        {{ formatFechaHora(aprobacion.created_at) }}
                      </div>
                    </template>

                    <v-card variant="flat" class="pa-3" :color="index === 0 ? 'primary-lighten-5' : ''">
                      <div class="d-flex align-center">
                        <v-avatar size="36" :color="getColorAprobacion(aprobacion.estatus || aprobacion.accion)"
                          class="mr-3">
                          <v-icon size="small" color="white">
                            {{ getIconAprobacion(aprobacion.estatus || aprobacion.accion) }}
                          </v-icon>
                        </v-avatar>
                        <div>
                          <div class="text-subtitle-2 font-weight-medium">
                            {{ aprobacion.aprobador?.name || aprobacion.aprobador_name || 'Sistema' }}
                          </div>
                          <div class="text-caption text-medium-emphasis">
                            {{ formatRolAprobador(aprobacion.rol_aprobador) }}
                          </div>
                        </div>
                      </div>

                      <div class="mt-2 ml-9">
                        <v-chip :color="getColorAprobacion(aprobacion.estatus || aprobacion.accion)" size="small"
                          class="mb-2">
                          {{ formatAccionAprobacion(aprobacion.estatus || aprobacion.accion) }}
                        </v-chip>

                        <div v-if="aprobacion.comentario" class="text-body-2">
                          {{ aprobacion.comentario }}
                        </div>

                        <div v-if="aprobacion.horas_aprobadas !== null && aprobacion.horas_aprobadas !== undefined"
                          class="text-body-2 text-medium-emphasis mt-1">
                          <v-icon small class="mr-1">mdi-clock</v-icon>
                          Horas aprobadas: <strong>{{ formatHoras(aprobacion.horas_aprobadas) }}</strong> de {{
                          formatHoras(aprobacion.horas_solicitadas) }}
                          solicitadas
                        </div>

                        <div v-else-if="aprobacion.horas_solicitadas" class="text-body-2 text-medium-emphasis mt-1">
                          <v-icon small class="mr-1">mdi-clock</v-icon>
                          Horas solicitadas: <strong>{{ formatHoras(aprobacion.horas_solicitadas) }}</strong>
                        </div>

                        <div v-else class="text-body-2 text-medium-emphasis">
                          Sin comentarios
                        </div>
                      </div>
                    </v-card>
                  </v-timeline-item>
                </v-timeline>
              </v-card-text>
            </v-card>
          </v-col>
        </v-row>

        <v-row class="mt-4">
          <v-col cols="12" class="text-center">
            <v-btn @click="$router.go(-1)" variant="outlined" color="grey">
              <v-icon left>mdi-arrow-left</v-icon>
              Volver al Listado
            </v-btn>
          </v-col>
        </v-row>
      </v-card-text>

      <v-card-text v-else>
        <v-alert type="error" variant="tonal" class="my-4">
          <template v-slot:prepend>
            <v-icon>mdi-alert-circle</v-icon>
          </template>
          <div class="text-h6">Compensación no encontrada</div>
          <div>No se pudo cargar la información de la compensación solicitada.</div>
          <template v-slot:append>
            <v-btn variant="text" color="error" @click="$router.push({ name: 'director-dashboard' })">
              Volver al Dashboard
            </v-btn>
          </template>
        </v-alert>
      </v-card-text>
    </v-card>

    <!-- Dialog para aprobar con ajuste de horas -->
    <v-dialog v-model="dialogAprobar" max-width="500">
      <v-card>
        <v-card-title>
          <v-icon color="success" class="mr-2">mdi-check-circle</v-icon>
          Aprobar Compensación
        </v-card-title>

        <v-card-text>
          <p>¿Estás seguro que deseas aprobar esta compensación?</p>

          <div class="mb-4">
            <div class="text-caption mb-1">
              Horas solicitadas: <strong>{{ formatHoras(compensacion?.horas_solicitadas) }} horas</strong>
            </div>

            <v-slider 
              v-model="horasAprobar" 
              :min="0.5" 
              :max="Number(compensacion?.horas_solicitadas || 0.5)" 
              :step="0.5"
              thumb-label="always" 
              thumb-size="28" 
              color="success" 
              track-color="grey-lighten-2" 
              class="mt-6"
            >
              <template v-slot:prepend>
                <v-icon color="success">mdi-clock-outline</v-icon>
              </template>

              <template v-slot:append>
                <span class="text-subtitle-2 font-weight-bold">{{ formatHoras(horasAprobar) }} h</span>
              </template>

              <template v-slot:thumb-label="{ modelValue }">
                {{ formatHoras(modelValue) }}h
              </template>
            </v-slider>

            <div class="d-flex justify-space-between mt-2">
              <v-btn size="small" variant="outlined" @click="horasAprobar = 0.5" color="grey">
                Mínimo (0.5h)
              </v-btn>

              <v-btn size="small" variant="outlined" 
                @click="horasAprobar = Number(compensacion?.horas_solicitadas || 0.5)"
                color="primary">
                Todas ({{ formatHoras(compensacion?.horas_solicitadas) }}h)
              </v-btn>

              <v-btn size="small" variant="outlined"
                @click="horasAprobar = Math.round((Number(compensacion?.horas_solicitadas || 0.5) / 2) * 2) / 2" 
                color="orange">
                Mitad ({{ formatHoras(Math.round((Number(compensacion?.horas_solicitadas || 0.5) / 2) * 2) / 2) }}h)
              </v-btn>
            </div>

            <v-alert 
              v-if="Number(horasAprobar) < Number(compensacion?.horas_solicitadas || 0)" 
              type="info" 
              variant="tonal" 
              density="compact"
              class="mt-3"
            >
              Se aprobarán <strong>{{ formatHoras(horasAprobar) }}</strong> horas de las 
              <strong>{{ formatHoras(compensacion?.horas_solicitadas) }}</strong> solicitadas.
              {{ formatHoras(Number(compensacion?.horas_solicitadas || 0) - Number(horasAprobar)) }} horas no serán compensadas.
            </v-alert>
          </div>

          <v-textarea 
            v-model="comentarioAprobacion" 
            label="Comentario"
            placeholder="Agrega un comentario sobre la aprobación..." 
            rows="3" 
            auto-grow 
            variant="outlined" 
            class="mt-2"
            :rules="[v => !!v || 'El comentario es obligatorio']" 
            required
          ></v-textarea>
        </v-card-text>

        <v-card-actions>
          <v-spacer></v-spacer>
          <v-btn color="grey" variant="text" @click="cerrarDialogAprobar" :disabled="procesandoAprobacion">
            Cancelar
          </v-btn>
          <v-btn 
            color="success" 
            @click="aprobarComoDirector" 
            :loading="procesandoAprobacion"
            :disabled="procesandoAprobacion || !comentarioAprobacion.trim() || Number(horasAprobar) < 0.5"
          >
            <v-icon left>mdi-check</v-icon>
            Aprobar {{ formatHoras(horasAprobar) }}h
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Dialog para rechazar -->
    <v-dialog v-model="dialogRechazar" max-width="500">
      <v-card>
        <v-card-title>
          <v-icon color="error" class="mr-2">mdi-alert-circle</v-icon>
          Rechazar Compensación
        </v-card-title>

        <v-card-text>
          <p>¿Estás seguro que deseas rechazar esta compensación?</p>

          <v-textarea 
            v-model="comentarioRechazo" 
            label="Comentario" 
            placeholder="Explica el motivo del rechazo..."
            rows="3" 
            auto-grow 
            variant="outlined" 
            class="mt-2" 
            :rules="[v => !!v || 'El comentario es obligatorio']"
            required
          ></v-textarea>
        </v-card-text>

        <v-card-actions>
          <v-spacer></v-spacer>
          <v-btn color="grey" variant="text" @click="cerrarDialogRechazar" :disabled="procesandoRechazo">
            Cancelar
          </v-btn>
          <v-btn 
            color="error" 
            @click="rechazarComoDirector" 
            :loading="procesandoRechazo"
            :disabled="procesandoRechazo || !comentarioRechazo.trim()"
          >
            <v-icon left>mdi-close</v-icon>
            Rechazar
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Snackbar para mensajes -->
    <v-snackbar v-model="snackbar.visible" :color="snackbar.color" :timeout="3000" location="top right">
      <div class="d-flex align-center">
        <v-icon class="mr-2">{{ snackbar.icon }}</v-icon>
        {{ snackbar.message }}
      </div>

      <template v-slot:actions>
        <v-btn icon @click="snackbar.visible = false">
          <v-icon>mdi-close</v-icon>
        </v-btn>
      </template>
    </v-snackbar>
  </v-container>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import authService from '@/modules/auth/services/authService'

const route = useRoute()
const router = useRouter()

const compensacion = ref(null)
const cargando = ref(true)
const procesandoAprobacion = ref(false)
const procesandoRechazo = ref(false)
const dialogAprobar = ref(false)
const dialogRechazar = ref(false)
const comentarioAprobacion = ref('')
const comentarioRechazo = ref('')
const horasAprobar = ref(0.5)
const usuario = ref({})

// Snackbar para mensajes
const snackbar = ref({
  visible: false,
  message: '',
  color: 'success',
  icon: 'mdi-check-circle'
})

// Función auxiliar para formatear horas con un decimal
const formatHoras = (valor) => {
  if (valor === null || valor === undefined) return '0.0'
  const numero = Number(valor)
  return isNaN(numero) ? '0.0' : numero.toFixed(1)
}

// Computed properties
const puedeAprobarDirector = computed(() => {
  if (!compensacion.value || !usuario.value) return false

  const userRol = usuario.value.rol?.toLowerCase()
  if (userRol !== 'director') return false

  const estatus = compensacion.value.estatus?.toLowerCase()
  return estatus === 'pendiente' || estatus === 'pendiente_director' || estatus === 'aprobado_supervisor'
})

const horasAprobadasColor = computed(() => {
  if (!compensacion.value?.horas_aprobadas) return 'grey'

  const horasSolicitadas = Number(compensacion.value.horas_solicitadas) || 0
  const horasAprobadas = Number(compensacion.value.horas_aprobadas) || 0

  if (horasAprobadas === horasSolicitadas) return 'green'
  if (horasAprobadas > 0 && horasAprobadas < horasSolicitadas) return 'orange'
  return 'grey'
})

const horasAprobadasTexto = computed(() => {
  if (!compensacion.value?.horas_aprobadas) return 'No aprobadas'

  const horasSolicitadas = Number(compensacion.value.horas_solicitadas) || 0
  const horasAprobadas = Number(compensacion.value.horas_aprobadas) || 0

  if (horasAprobadas === horasSolicitadas) {
    return `${formatHoras(horasAprobadas)} horas (todas aprobadas)`
  } else if (horasAprobadas > 0) {
    return `${formatHoras(horasAprobadas)} horas (de ${formatHoras(horasSolicitadas)} solicitadas)`
  }

  return `${formatHoras(horasAprobadas)} horas`
})

onMounted(async () => {
  usuario.value = authService.getUsuario()

  if (!usuario.value || usuario.value.rol?.toLowerCase() !== 'director') {
    router.push('/login')
    return
  }

  await cargarCompensacion()
})

const cargarCompensacion = async () => {
  try {
    cargando.value = true
    const id = route.params.id

    const response = await authService.fetchWithAuth(`/compensaciones/${id}`)

    if (response?.success && response.data) {
      compensacion.value = response.data
      // Asegurar que sea número
      const horasSolicitadas = Number(compensacion.value.horas_solicitadas) || 0.5
      horasAprobar.value = horasSolicitadas > 0 ? horasSolicitadas : 0.5
    } else {
      mostrarMensaje('error', response?.message || 'Error al cargar la compensación')
      router.push({ name: 'director-historial' })
    }
  } catch (error) {
    console.error('Error cargando compensación:', error)
    mostrarMensaje('error', 'Error al cargar la compensación')
    router.push({ name: 'director-historial' })
  } finally {
    cargando.value = false
  }
}

const cerrarDialogAprobar = () => {
  dialogAprobar.value = false
  comentarioAprobacion.value = ''
  const horasSolicitadas = Number(compensacion.value?.horas_solicitadas) || 0.5
  horasAprobar.value = horasSolicitadas > 0 ? horasSolicitadas : 0.5
}

const cerrarDialogRechazar = () => {
  dialogRechazar.value = false
  comentarioRechazo.value = ''
}

const aprobarComoDirector = async () => {
  try {
    if (!comentarioAprobacion.value.trim()) {
      mostrarMensaje('warning', 'Agrega un comentario para aprobar')
      return
    }
    
    const horasAprobarNum = Number(horasAprobar.value)
    if (horasAprobarNum < 0.5) {
      mostrarMensaje('warning', 'Debes aprobar al menos 0.5 horas')
      return
    }
    
    procesandoAprobacion.value = true
    
    const data = {
      accion: 'aprobar',
      comentario: comentarioAprobacion.value.trim(),
      horas_aprobadas: horasAprobarNum
    }
    
    const response = await authService.aprobarCompensacionDirector(compensacion.value.id, data)
    
    if (response?.success) {
      compensacion.value = response.data
      
      cerrarDialogAprobar()
      mostrarMensaje('success', `Compensación aprobada exitosamente por ${formatHoras(horasAprobarNum)} horas`)
      
      const horasSolicitadas = Number(compensacion.value.horas_solicitadas) || 0
      if (horasAprobarNum < horasSolicitadas) {
        setTimeout(() => {
          mostrarMensaje('info', `${formatHoras(horasSolicitadas - horasAprobarNum)} horas fueron liberadas para futuras compensaciones`)
        }, 1000)
      }
    } else {
      throw new Error(response?.message || 'Error al aprobar')
    }
  } catch (error) {
    console.error('Error aprobando:', error)
    mostrarMensaje('error', error.message || 'Error al aprobar la compensación')
  } finally {
    procesandoAprobacion.value = false
  }
}

const rechazarComoDirector = async () => {
  try {
    if (!comentarioRechazo.value.trim()) {
      mostrarMensaje('warning', 'Agrega un motivo para rechazar')
      return
    }

    procesandoRechazo.value = true

    const data = {
      accion: 'rechazar',
      comentario: comentarioRechazo.value.trim()
    }

    const response = await authService.aprobarCompensacionDirector(compensacion.value.id, data)

    if (response?.success) {
      if (response.data) {
        compensacion.value = response.data
      } else {
        compensacion.value.estatus = 'rechazado'
      }

      cerrarDialogRechazar()
      mostrarMensaje('success', 'Compensación rechazada exitosamente')
    } else {
      throw new Error(response?.message || 'Error al rechazar')
    }
  } catch (error) {
    console.error('Error rechazando:', error)
    mostrarMensaje('error', error.message || 'Error al rechazar la compensación')
  } finally {
    procesandoRechazo.value = false
  }
}

const mostrarMensaje = (tipo, mensaje) => {
  snackbar.value = {
    visible: true,
    message: mensaje,
    color: tipo,
    icon: tipo === 'success' ? 'mdi-check-circle' :
      tipo === 'error' ? 'mdi-alert-circle' :
        tipo === 'warning' ? 'mdi-alert' : 'mdi-information'
  }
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

const formatFechaHora = (fecha) => {
  if (!fecha) return 'Sin fecha'
  try {
    return new Date(fecha).toLocaleString('es-ES', {
      day: '2-digit',
      month: '2-digit',
      hour: '2-digit',
      minute: '2-digit'
    })
  } catch {
    return fecha
  }
}

const formatTipoCompensacion = (tipo) => {
  const tipos = {
    'horas': 'Horas Específicas',
    'dia': 'Día Completo',
    'pago': 'Pago en Efectivo',
    'horas_especificas': 'Horas Específicas',
    'dia_completo': 'Día Completo',
    'tiempo_libre': 'Tiempo Libre'
  }
  return tipos[tipo] || tipo
}

const formatEstatus = (estatus) => {
  const estatusMap = {
    'pendiente': 'Pendiente',
    'pendiente_supervisor': 'Pendiente de Supervisor',
    'aprobado_supervisor': 'Aprobado por Supervisor',
    'pendiente_director': 'Pendiente de Director',
    'aprobado': 'Aprobado',
    'rechazado': 'Rechazado',
    'utilizado': 'Utilizado ✓'
  }
  return estatusMap[estatus] || estatus
}

const formatRolAprobador = (rol) => {
  const roles = {
    'supervisor': 'Supervisor',
    'director': 'Director',
    'sistema': 'Sistema'
  }
  return roles[rol] || rol
}

const formatAccionAprobacion = (accion) => {
  const acciones = {
    'pendiente': 'Enviado',
    'aprobado_supervisor': 'Aprobado por Supervisor',
    'aprobado': 'Aprobado',
    'rechazado': 'Rechazado'
  }
  return acciones[accion] || accion
}

const getColorEstatus = (estatus) => {
  const map = {
    'pendiente': 'orange',
    'pendiente_supervisor': 'orange',
    'aprobado_supervisor': 'blue',
    'pendiente_director': 'orange',
    'aprobado': 'green',
    'rechazado': 'red',
    'utilizado': 'indigo'
  }
  return map[estatus] || 'grey'
}

const getIconEstatus = (estatus) => {
  const map = {
    'pendiente': 'mdi-clock-outline',
    'pendiente_supervisor': 'mdi-clock',
    'aprobado_supervisor': 'mdi-check',
    'pendiente_director': 'mdi-clock-alert',
    'aprobado': 'mdi-check-circle',
    'rechazado': 'mdi-close-circle',
    'utilizado': 'mdi-check-all'
  }
  return map[estatus] || 'mdi-help-circle'
}

const getColorEstatusHoraExtra = (estatus) => {
  if (!estatus) return 'grey'
  const estatusLower = estatus.toLowerCase()
  if (estatusLower.includes('aprobado')) return 'success'
  if (estatusLower.includes('pendiente')) return 'warning'
  if (estatusLower.includes('rechazado')) return 'error'
  return 'grey'
}

const getColorAprobacion = (accion) => {
  if (!accion) return 'grey'
  if (accion.includes('aprobado')) return 'green'
  if (accion.includes('rechazado')) return 'red'
  return 'grey'
}

const getIconAprobacion = (accion) => {
  if (!accion) return 'mdi-information'
  if (accion.includes('aprobado')) return 'mdi-check'
  if (accion.includes('rechazado')) return 'mdi-close'
  return 'mdi-information'
}

const truncateText = (text, maxLength) => {
  if (!text) return ''
  if (text.length <= maxLength) return text
  return text.substring(0, maxLength) + '...'
}
</script>

<style scoped>
.h-100 {
  height: 100%;
}

.v-timeline-item:last-child .v-timeline-divider {
  display: none;
}

.rounded-lg {
  border-radius: 8px;
}

.bg-blue-lighten-5 {
  background-color: rgba(33, 150, 243, 0.05);
}

.bg-green-lighten-5 {
  background-color: rgba(76, 175, 80, 0.05);
}

.bg-red-lighten-5 {
  background-color: rgba(244, 67, 54, 0.05);
}

.bg-orange-lighten-5 {
  background-color: rgba(255, 152, 0, 0.05);
}

.bg-indigo-lighten-5 {
  background-color: rgba(63, 81, 181, 0.05);
}

.bg-cyan-lighten-5 {
  background-color: rgba(0, 188, 212, 0.05);
}

.bg-amber-lighten-5 {
  background-color: rgba(255, 193, 7, 0.05);
}

.bg-grey-lighten-5 {
  background-color: rgba(158, 158, 158, 0.05);
}
</style>