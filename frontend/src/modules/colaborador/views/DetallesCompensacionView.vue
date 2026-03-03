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
          <div class="text-h5">Detalles de Mi Compensación</div>
          <div class="text-caption text-medium-emphasis">
            Solicitud #{{ compensacion?.id || 'Cargando...' }}
          </div>
        </div>
      </v-card-title>
      
      <v-divider class="my-2"></v-divider>
      
      <v-card-text v-if="cargando">
        <div class="text-center py-8">
          <v-progress-circular indeterminate color="primary" size="64"></v-progress-circular>
          <div class="mt-4 text-body-1">Cargando información de tu compensación...</div>
        </div>
      </v-card-text>
      
      <v-card-text v-else-if="compensacion">
        <v-row>
          <v-col cols="12" md="4">
            <v-card variant="outlined" class="h-100">
              <v-card-title class="text-subtitle-1 bg-blue-lighten-5">
                <v-icon left color="blue">mdi-calendar-text</v-icon>
                Información Básica
              </v-card-title>
              <v-card-text>
                <v-list density="comfortable" class="py-0">
                  <v-list-item class="px-0">
                    <v-list-item-title class="text-caption text-medium-emphasis">
                      Fecha de Solicitud
                    </v-list-item-title>
                    <v-list-item-subtitle class="text-body-1 font-weight-medium">
                      {{ formatFecha(compensacion.created_at) }}
                    </v-list-item-subtitle>
                  </v-list-item>
                  
                  <v-list-item class="px-0">
                    <v-list-item-title class="text-caption text-medium-emphasis">
                      Fecha para Compensar
                    </v-list-item-title>
                    <v-list-item-subtitle class="text-body-1 font-weight-medium">
                      {{ formatFecha(compensacion.fecha_compensacion) }}
                    </v-list-item-subtitle>
                  </v-list-item>
                  
                  <v-list-item class="px-0">
                    <v-list-item-title class="text-caption text-medium-emphasis">
                      Horas Solicitadas
                    </v-list-item-title>
                    <v-list-item-subtitle class="text-body-1">
                      <v-chip color="blue" variant="tonal" size="small">
                        {{ compensacion.horas_solicitadas }} horas
                      </v-chip>
                    </v-list-item-subtitle>
                  </v-list-item>
                  
                  <v-list-item class="px-0">
                    <v-list-item-title class="text-caption text-medium-emphasis">
                      Horas Aprobadas
                    </v-list-item-title>
                    <v-list-item-subtitle class="text-body-1">
                      <v-chip color="green" variant="tonal" size="small">
                        {{ getHorasAprobadas() }} horas
                      </v-chip>
                    </v-list-item-subtitle>
                  </v-list-item>
                </v-list>
              </v-card-text>
            </v-card>
          </v-col>
          
          <v-col cols="12" md="4">
            <v-card variant="outlined" class="h-100">
              <v-card-title class="text-subtitle-1" :class="`bg-${getColorEstatus(compensacion.estatus)}-lighten-5`">
                <v-icon left :color="getColorEstatus(compensacion.estatus)">{{ getIconEstatus(compensacion.estatus) }}</v-icon>
                Estatus Actual
              </v-card-title>
              <v-card-text class="text-center py-6">
                <v-chip 
                  :color="getColorEstatus(compensacion.estatus)" 
                  size="x-large"
                  class="mb-4"
                  label
                >
                  <v-icon start size="large">{{ getIconEstatus(compensacion.estatus) }}</v-icon>
                  {{ formatEstatus(compensacion.estatus) }}
                </v-chip>
                
                <div v-if="compensacion.estatus === 'pendiente'" class="mt-4">
                  <v-alert type="info" variant="tonal" density="compact">
                    Tu solicitud está en revisión por tu supervisor.
                  </v-alert>
                </div>
                
                <div v-else-if="compensacion.estatus === 'aprobado_supervisor'" class="mt-4">
                  <v-alert type="info" variant="tonal" density="compact">
                    Tu supervisor ha aprobado la solicitud. Pendiente de aprobación del director.
                  </v-alert>
                </div>
                
                <div v-else-if="compensacion.estatus === 'aprobado'" class="mt-4">
                  <v-alert type="success" variant="tonal" density="compact">
                    ¡Tu compensación ha sido aprobada! Ya puedes utilizarla.
                  </v-alert>
                </div>
                
                <div v-else-if="compensacion.estatus === 'rechazado'" class="mt-4">
                  <v-alert type="error" variant="tonal" density="compact">
                    Tu solicitud ha sido rechazada. Contacta a tu supervisor para más información.
                  </v-alert>
                </div>
                
                <div v-else-if="compensacion.estatus === 'utilizado'" class="mt-4">
                  <v-alert type="success" variant="tonal" density="compact">
                    Esta compensación ya ha sido utilizada.
                  </v-alert>
                </div>
              </v-card-text>
            </v-card>
          </v-col>
          
          <v-col cols="12" md="4">
            <v-card variant="outlined" class="h-100">
              <v-card-title class="text-subtitle-1 bg-grey-lighten-5">
                <v-icon left color="grey">mdi-information-outline</v-icon>
                Información Adicional
              </v-card-title>
              <v-card-text>
                <v-list density="comfortable" class="py-0">
                  <v-list-item class="px-0">
                    <v-list-item-title class="text-caption text-medium-emphasis">
                      ID de Solicitud
                    </v-list-item-title>
                    <v-list-item-subtitle class="text-body-1 font-weight-medium">
                      #{{ compensacion.id }}
                    </v-list-item-subtitle>
                  </v-list-item>
                  
                  <v-list-item class="px-0">
                    <v-list-item-title class="text-caption text-medium-emphasis">
                      Tipo
                    </v-list-item-title>
                    <v-list-item-subtitle class="text-body-1">
                      {{ formatTipoCompensacion(compensacion.tipo) }}
                    </v-list-item-subtitle>
                  </v-list-item>
                  
                  <v-list-item class="px-0">
                    <v-list-item-title class="text-caption text-medium-emphasis">
                      Última Actualización
                    </v-list-item-title>
                    <v-list-item-subtitle class="text-body-1">
                      {{ formatFechaHora(compensacion.updated_at) }}
                    </v-list-item-subtitle>
                  </v-list-item>
                </v-list>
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
                          {{ hora.total_horas }} h
                        </v-chip>
                      </td>
                      <td>
                        <v-chip :color="getColorEstatus(hora.estatus)" size="small" density="comfortable">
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
                  <v-timeline-item
                    v-for="(aprobacion, index) in compensacion.aprobaciones"
                    :key="aprobacion.id"
                    :dot-color="getColorAprobacion(aprobacion.estatus || aprobacion.accion)"
                    size="small"
                    :fill-dot="index === 0"
                  >
                    <template v-slot:opposite>
                      <div class="text-caption text-medium-emphasis">
                        {{ formatFechaHora(aprobacion.created_at) }}
                      </div>
                    </template>
                    
                    <v-card variant="flat" class="pa-3" :color="index === 0 ? 'primary-lighten-5' : ''">
                      <div class="d-flex align-center">
                        <v-avatar size="36" :color="getColorAprobacion(aprobacion.estatus || aprobacion.accion)" class="mr-3">
                          <v-icon size="small" color="white">
                            {{ getIconAprobacion(aprobacion.estatus || aprobacion.accion) }}
                          </v-icon>
                        </v-avatar>
                        <div>
                          <div class="text-subtitle-2 font-weight-medium">
                            {{ aprobacion.aprobador_name || 'Sistema' }}
                          </div>
                          <div class="text-caption text-medium-emphasis">
                            {{ formatRolAprobador(aprobacion.rol_aprobador) }}
                          </div>
                        </div>
                      </div>
                      
                      <div class="mt-2 ml-9">
                        <v-chip 
                          :color="getColorAprobacion(aprobacion.estatus || aprobacion.accion)" 
                          size="small"
                          class="mb-2"
                        >
                          {{ formatAccionAprobacion(aprobacion.estatus || aprobacion.accion) }}
                        </v-chip>
                        
                        <div v-if="aprobacion.comentario" class="text-body-2">
                          {{ aprobacion.comentario }}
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
        
        <v-row class="mt-4" v-if="compensacion.estatus === 'aprobado'">
          <v-col cols="12">
            <v-card variant="outlined">
              <v-card-title class="text-subtitle-1 bg-green-lighten-5">
                <v-icon left color="green">mdi-check-circle</v-icon>
                Acción Disponible
              </v-card-title>
              <v-card-text class="text-center py-6">
                <v-btn 
                  color="green" 
                  size="large"
                  @click="marcarComoUtilizada"
                  :loading="procesando"
                  :disabled="procesando"
                  prepend-icon="mdi-calendar-check"
                  variant="tonal"
                >
                  Marcar como Utilizada
                </v-btn>
                <div class="text-caption mt-2 text-medium-emphasis">
                  Marca esta compensación como utilizada cuando hayas tomado el tiempo libre
                </div>
              </v-card-text>
            </v-card>
          </v-col>
        </v-row>
        
        <v-row class="mt-4">
          <v-col cols="12" class="text-center">
            <v-btn @click="$router.go(-1)" variant="outlined" color="grey">
              <v-icon left>mdi-arrow-left</v-icon>
              Volver al Historial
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
            <v-btn variant="text" color="error" @click="$router.push({ name: 'colaborador-historial' })">
              Volver al Historial
            </v-btn>
          </template>
        </v-alert>
      </v-card-text>
    </v-card>

    <v-snackbar
      v-model="snackbar.visible"
      :color="snackbar.color"
      :timeout="3000"
      location="top"
    >
      {{ snackbar.message }}
    </v-snackbar>
  </v-container>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import authService from '@/modules/auth/services/authService'

const route = useRoute()
const router = useRouter()

const compensacion = ref(null)
const cargando = ref(true)
const procesando = ref(false)
const snackbar = ref({
  visible: false,
  message: '',
  color: 'success'
})

onMounted(async () => {
  await cargarCompensacion()
})

const cargarCompensacion = async () => {
  try {
    cargando.value = true
    const id = route.params.id
    
    const response = await authService.getCompensacionDetalle(id)
    
    if (response?.success && response.data) {
      compensacion.value = response.data
    } else {
      snackbar.value = {
        visible: true,
        message: 'Error al cargar la compensación',
        color: 'error'
      }
      router.push({ name: 'colaborador-historial' })
    }
  } catch (error) {
    snackbar.value = {
      visible: true,
      message: 'Error al cargar la compensación',
      color: 'error'
    }
    router.push({ name: 'colaborador-historial' })
  } finally {
    cargando.value = false
  }
}

const marcarComoUtilizada = async () => {
  try {
    procesando.value = true
    
    const response = await authService.marcarCompensacionUtilizada(compensacion.value.id)
    
    if (response?.success) {
      compensacion.value.estatus = 'utilizado'
      snackbar.value = {
        visible: true,
        message: 'Compensación marcada como utilizada exitosamente',
        color: 'success'
      }
    } else {
      throw new Error(response?.message || 'Error al marcar como utilizada')
    }
  } catch (error) {
    snackbar.value = {
      visible: true,
      message: 'Error: ' + (error.message || 'Error al marcar como utilizada'),
      color: 'error'
    }
  } finally {
    procesando.value = false
  }
}

const getHorasAprobadas = () => {
  if (compensacion.value.horas_aprobadas) {
    return compensacion.value.horas_aprobadas
  }
  if (compensacion.value.estatus === 'aprobado' || compensacion.value.estatus === 'utilizado') {
    return compensacion.value.horas_solicitadas
  }
  return 0
}

const formatFecha = (fecha) => {
  if (!fecha) return 'Sin fecha'
  return new Date(fecha).toLocaleDateString('es-ES', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric'
  })
}

const formatFechaHora = (fecha) => {
  if (!fecha) return 'Sin fecha'
  return new Date(fecha).toLocaleString('es-ES', {
    day: '2-digit',
    month: '2-digit',
    hour: '2-digit',
    minute: '2-digit'
  })
}

const formatTipoCompensacion = (tipo) => {
  const tipos = {
    'horas_especificas': 'Horas Específicas',
    'dia_completo': 'Día Completo'
  }
  return tipos[tipo] || tipo
}

const formatEstatus = (estatus) => {
  const estatusMap = {
    'pendiente': 'Pendiente de Revisión',
    'aprobado_supervisor': 'Aprobado por Supervisor',
    'pendiente_director': 'Pendiente de Director',
    'aprobado': 'Aprobada',
    'rechazado': 'Rechazada',
    'utilizado': 'Utilizada'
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
  if (!accion) return 'Sin acción'
  const acciones = {
    'pendiente': 'Enviado',
    'aprobado_supervisor': 'Aprobado por Supervisor',
    'aprobado': 'Aprobado',
    'rechazado': 'Rechazado'
  }
  const accionLower = accion.toLowerCase()
  return acciones[accionLower] || accion
}

const getColorEstatus = (estatus) => {
  if (!estatus) return 'grey'
  const map = {
    'pendiente': 'orange',
    'aprobado_supervisor': 'blue',
    'pendiente_director': 'orange',
    'aprobado': 'green',
    'rechazado': 'red',
    'utilizado': 'indigo'
  }
  const estatusLower = estatus.toLowerCase()
  return map[estatusLower] || 'grey'
}

const getIconEstatus = (estatus) => {
  if (!estatus) return 'mdi-help-circle'
  const map = {
    'pendiente': 'mdi-clock-outline',
    'aprobado_supervisor': 'mdi-check',
    'pendiente_director': 'mdi-clock-alert',
    'aprobado': 'mdi-check-circle',
    'rechazado': 'mdi-close-circle',
    'utilizado': 'mdi-check-all'
  }
  const estatusLower = estatus.toLowerCase()
  return map[estatusLower] || 'mdi-help-circle'
}

const getColorAprobacion = (accion) => {
  if (!accion || typeof accion !== 'string') return 'grey'
  const accionLower = accion.toLowerCase()
  if (accionLower.includes('aprobado')) return 'green'
  if (accionLower.includes('rechazado')) return 'red'
  return 'grey'
}

const getIconAprobacion = (accion) => {
  if (!accion || typeof accion !== 'string') return 'mdi-information'
  const accionLower = accion.toLowerCase()
  if (accionLower.includes('aprobado')) return 'mdi-check'
  if (accionLower.includes('rechazado')) return 'mdi-close'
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