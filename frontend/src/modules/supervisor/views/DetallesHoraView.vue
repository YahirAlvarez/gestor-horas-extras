<template>
  <div v-if="cargando">
    <v-container class="text-center py-12">
      <v-progress-circular
        indeterminate
        color="primary"
        size="64"
      ></v-progress-circular>
      <div class="mt-4 text-subtitle-1">Cargando detalles...</div>
    </v-container>
  </div>
  
  <div v-else-if="!actividad">
    <v-container>
      <v-alert type="error" class="mb-4">
        <v-icon start>mdi-alert-circle</v-icon>
        No se encontró la actividad solicitada.
      </v-alert>
      <v-btn @click="$router.back()" color="primary">
        <v-icon start>mdi-arrow-left</v-icon>
        Volver al historial
      </v-btn>
    </v-container>
  </div>
  
  <div v-else>
    <!-- Encabezado con botones de acción -->
    <v-card class="mb-6">
      <v-card-text>
        <v-btn @click="$router.back()" color="primary" variant="text" class="mb-4">
          <v-icon start>mdi-arrow-left</v-icon>
          Volver al historial
        </v-btn>
        
        <div class="d-flex justify-space-between align-center mb-4">
          <div>
            <h1 class="text-h4">Detalles de la Actividad</h1>
            <div class="text-subtitle-1 mt-1">
              {{ formatFecha(actividad.fecha) }} • {{ actividad.hora_inicio }} - {{ actividad.hora_fin }}
            </div>
          </div>
          <div class="d-flex align-center">
            <v-chip :color="getColorEstatus(actividad.estatus)" size="large" class="mr-4">
              <v-icon start>{{ getIconEstatus(actividad.estatus) }}</v-icon>
              {{ actividad.estatus }}
            </v-chip>
            
            <!-- Botones de acción para supervisor -->
            <div v-if="actividad.estatus === 'Pendiente' && puedeAprobar">
              <v-btn 
                color="success" 
                class="mr-2" 
                @click="dialogAprobar = true"
                :disabled="procesando"
              >
                <v-icon left>mdi-check</v-icon>
                Aprobar
              </v-btn>
              
              <v-btn 
                color="error" 
                @click="dialogRechazar = true"
                :disabled="procesando"
              >
                <v-icon left>mdi-close</v-icon>
                Rechazar
              </v-btn>
            </div>
          </div>
        </div>
      </v-card-text>
    </v-card>

    <!-- Snackbar para mensajes -->
    <v-snackbar
      v-model="snackbar.visible"
      :color="snackbar.color"
      :timeout="3000"
      location="top right"
    >
      <div class="d-flex align-center">
        <v-icon class="mr-2">{{ snackbar.icon }}</v-icon>
        {{ snackbar.message }}
      </div>
      
      <template v-slot:actions>
        <v-btn
          icon
          @click="snackbar.visible = false"
        >
          <v-icon>mdi-close</v-icon>
        </v-btn>
      </template>
    </v-snackbar>

    <!-- Información principal en 2 columnas -->
    <v-row>
      <!-- Columna 1: Información básica -->
      <v-col cols="12" md="6">
        <!-- Estado actual -->
        <v-card class="mb-4">
          <v-card-title class="d-flex align-center">
            <v-icon class="mr-2" :color="getColorEstatus(actividad.estatus)">
              {{ getIconEstatus(actividad.estatus) }}
            </v-icon>
            Estado Actual: {{ actividad.estatus }}
          </v-card-title>
          <v-card-text>
            <div v-if="actividad.estatus === 'Rechazado'" class="text-body-2">
              Esta actividad fue rechazada.
            </div>
            <div v-if="actividad.estatus === 'Pendiente'" class="text-body-2">
              Esta actividad está esperando tu revisión como supervisor.
            </div>
            <div v-if="actividad.estatus === 'Aprobado'" class="text-body-2">
              Esta actividad ha sido aprobada completamente.
            </div>
          </v-card-text>
        </v-card>

        <v-card class="mb-4">
          <v-card-title class="d-flex align-center">
            <v-icon class="mr-2" color="primary">mdi-information</v-icon>
            Información General
          </v-card-title>
          <v-card-text>
            <v-table density="comfortable">
              <tbody>
                <tr>
                  <td class="font-weight-medium text-grey">ID:</td>
                  <td class="text-body-1">{{ actividad.id }}</td>
                </tr>
                <tr>
                  <td class="font-weight-medium text-grey">Fecha:</td>
                  <td class="text-body-1">{{ formatFechaCompleta(actividad.fecha) }}</td>
                </tr>
                <tr>
                  <td class="font-weight-medium text-grey">Horario:</td>
                  <td class="text-body-1">
                    {{ actividad.hora_inicio }} - {{ actividad.hora_fin }}
                  </td>
                </tr>
                <tr>
                  <td class="font-weight-medium text-grey">Duración:</td>
                  <td class="text-body-1">
                    <v-chip color="primary" variant="outlined">
                      {{ actividad.total_horas }} horas
                    </v-chip>
                  </td>
                </tr>
                <tr>
                  <td class="font-weight-medium text-grey">Registrado:</td>
                  <td class="text-body-1">{{ formatFechaHora(actividad.created_at) }}</td>
                </tr>
                <tr v-if="actividad.updated_at !== actividad.created_at">
                  <td class="font-weight-medium text-grey">Última actualización:</td>
                  <td class="text-body-1">{{ formatFechaHora(actividad.updated_at) }}</td>
                </tr>
              </tbody>
            </v-table>
          </v-card-text>
        </v-card>

        <!-- Información del Colaborador -->
        <v-card class="mb-4" v-if="actividad.usuario">
          <v-card-title class="d-flex align-center">
            <v-icon class="mr-2" color="primary">mdi-account</v-icon>
            Información del Colaborador
          </v-card-title>
          <v-card-text>
            <v-table density="comfortable">
              <tbody>
                <tr>
                  <td class="font-weight-medium text-grey">Nombre:</td>
                  <td class="text-body-1">{{ actividad.usuario.nombre }}</td>
                </tr>
                <tr>
                  <td class="font-weight-medium text-grey">Correo:</td>
                  <td class="text-body-1">{{ actividad.usuario.correo }}</td>
                </tr>
                <tr>
                  <td class="font-weight-medium text-grey">Rol:</td>
                  <td class="text-body-1">{{ actividad.usuario.rol }}</td>
                </tr>
              </tbody>
            </v-table>
          </v-card-text>
        </v-card>

        <!-- Aprobaciones -->
        <v-card v-if="actividad.aprobaciones && actividad.aprobaciones.length > 0">
          <v-card-title class="d-flex align-center">
            <v-icon class="mr-2" color="green">mdi-check-decagram</v-icon>
            Historial de Aprobaciones
          </v-card-title>
          <v-card-text>
            <v-timeline density="compact" side="end">
              <v-timeline-item
                v-for="aprobacion in actividad.aprobaciones"
                :key="aprobacion.id"
                :color="aprobacion.rol_aprobador === 'Supervisor' ? 'blue' : 'green'"
                size="x-small"
              >
                <template v-slot:opposite>
                  <span class="text-caption">
                    {{ formatFechaHoraCorta(aprobacion.created_at) }}
                  </span>
                </template>
                
                <v-card variant="outlined">
                  <v-card-text class="pa-3">
                    <div class="d-flex align-center mb-1">
                      <v-avatar size="24" class="mr-2">
                        <v-icon :color="aprobacion.rol_aprobador === 'Supervisor' ? 'blue' : 'green'">
                          {{ aprobacion.rol_aprobador === 'Supervisor' ? 'mdi-account-tie' : 'mdi-account-star' }}
                        </v-icon>
                      </v-avatar>
                      <span class="font-weight-medium">{{ aprobacion.aprobador?.nombre || 'Usuario' }}</span>
                      <v-chip size="x-small" class="ml-2" :color="aprobacion.rol_aprobador === 'Supervisor' ? 'blue' : 'green'">
                        {{ aprobacion.rol_aprobador }}
                      </v-chip>
                    </div>
                    
                    <div class="mt-2">
                      <span class="font-weight-medium">Acción: </span>
                      <v-chip size="x-small" :color="getColorAccion(aprobacion.comentario)">
                        {{ getTextoAccion(aprobacion.comentario) }}
                      </v-chip>
                    </div>
                    
                    <div v-if="aprobacion.comentario" class="mt-2">
                      <span class="font-weight-medium">Comentario: </span>
                      <div class="text-body-2 mt-1">{{ aprobacion.comentario }}</div>
                    </div>
                  </v-card-text>
                </v-card>
              </v-timeline-item>
            </v-timeline>
          </v-card-text>
        </v-card>
      </v-col>

      <!-- Columna 2: Descripción -->
      <v-col cols="12" md="6">
        <!-- Título de la actividad -->
        <v-card class="mb-4">
          <v-card-title class="d-flex align-center">
            <v-icon class="mr-2" color="primary">mdi-format-title</v-icon>
            Título de la Actividad
          </v-card-title>
          <v-card-text>
            <div class="pa-3 bg-grey-lighten-4 rounded">
              <h3 class="text-h6">{{ actividad.titulo_actividad || 'Sin título' }}</h3>
            </div>
          </v-card-text>
        </v-card>

        <!-- Descripción completa -->
        <v-card class="mb-4">
          <v-card-title class="d-flex align-center">
            <v-icon class="mr-2" color="primary">mdi-text-box</v-icon>
            Descripción Completa
          </v-card-title>
          <v-card-text>
            <div class="description-content pa-4">
              {{ actividad.descripcion_actividad || 'Sin descripción' }}
            </div>
          </v-card-text>
        </v-card>

        <!-- Evidencia Fotográfica -->
        <v-card class="mb-4" v-if="actividad.evidencia_ruta">
          <v-card-title class="d-flex align-center">
            <v-icon class="mr-2" color="primary">mdi-camera</v-icon>
            Evidencia Fotográfica
          </v-card-title>
          <v-card-text>
            <div class="text-center">
              <v-img
                :src="imagenPrevia"
                max-height="400"
                contain
                class="rounded-lg mb-4 mx-auto"
                style="max-width: 100%; border: 1px solid #e0e0e0;"
                @error="handleImageError"
              >
                <template v-slot:placeholder>
                  <div class="d-flex align-center justify-center fill-height">
                    <v-progress-circular
                      indeterminate
                      color="primary"
                    ></v-progress-circular>
                  </div>
                </template>
                <template v-slot:error>
                  <div class="d-flex flex-column align-center justify-center fill-height">
                    <v-icon color="warning" size="64">mdi-image-off</v-icon>
                    <div class="mt-2 text-caption">Previsualización no disponible</div>
                    <div class="text-caption text-grey mt-1">Usa el botón "Descargar imagen" para ver la evidencia</div>
                  </div>
                </template>
              </v-img>
              
              <div class="text-caption text-grey mb-3">
                <v-icon small class="mr-1">mdi-information</v-icon>
                Evidencia adjunta a la actividad
                <template v-if="actividad.evidencia_ruta">
                  • {{ getNombreArchivo(actividad.evidencia_ruta) }}
                </template>
              </div>
              
              <v-btn 
                color="primary" 
                variant="outlined" 
                @click="descargarEvidencia"
                :loading="descargando"
                :disabled="!actividad.evidencia_ruta || descargando"
              >
                <v-icon left>mdi-download</v-icon>
                {{ descargando ? 'Descargando...' : 'Descargar imagen' }}
              </v-btn>
            </div>
          </v-card-text>
        </v-card>
      </v-col>
    </v-row>

    <!-- Dialog para aprobar -->
    <v-dialog v-model="dialogAprobar" max-width="500">
      <v-card>
        <v-card-title class="headline">
          <v-icon color="success" class="mr-2">mdi-check-circle</v-icon>
          Aprobar Actividad
        </v-card-title>
        
        <v-card-text>
          <p>¿Estás seguro que deseas aprobar esta actividad?</p>
          <p class="text-caption text-grey mb-4">
            La actividad será marcada como aprobada.
          </p>
          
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
          <v-btn 
            color="grey" 
            variant="text" 
            @click="cerrarDialogAprobar"
            :disabled="procesando"
          >
            Cancelar
          </v-btn>
          <v-btn 
            color="success" 
            @click="aprobarActividad"
            :loading="procesando"
            :disabled="procesando || !comentarioAprobacion.trim()"
          >
            <v-icon left>mdi-check</v-icon>
            Aprobar actividad
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>

    <!-- Dialog para rechazar -->
    <v-dialog v-model="dialogRechazar" max-width="500">
      <v-card>
        <v-card-title class="headline">
          <v-icon color="error" class="mr-2">mdi-alert-circle</v-icon>
          Rechazar Actividad
        </v-card-title>
        
        <v-card-text>
          <p>¿Estás seguro que deseas rechazar esta actividad?</p>
          <p class="text-caption text-grey mb-4">
            Esta acción no se puede deshacer. El colaborador será notificado del rechazo.
          </p>
          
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
          <v-btn 
            color="grey" 
            variant="text" 
            @click="cerrarDialogRechazar"
            :disabled="procesando"
          >
            Cancelar
          </v-btn>
          <v-btn 
            color="error" 
            @click="rechazarActividad"
            :loading="procesando"
            :disabled="procesando || !comentarioRechazo.trim()"
          >
            <v-icon left>mdi-close</v-icon>
            Rechazar
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import authService from '@/modules/auth/services/authService'

const route = useRoute()
const router = useRouter()
const actividad = ref(null)
const cargando = ref(true)
const descargando = ref(false)
const procesando = ref(false)
const dialogAprobar = ref(false)
const dialogRechazar = ref(false)
const comentarioAprobacion = ref('')
const comentarioRechazo = ref('')

const snackbar = ref({
  visible: false,
  message: '',
  color: 'success',
  icon: 'mdi-check-circle'
})

const usuarioRol = computed(() => {
  const user = authService.getUsuario()
  return user?.rol || ''
})

const puedeAprobar = computed(() => {
  if (!actividad.value) return false
  if (actividad.value.usuario?.id === authService.getUsuario()?.id) return false
  return actividad.value.estatus === 'Pendiente' && usuarioRol.value === 'Supervisor'
})

const imagenPrevia = computed(() => {
  if (!actividad.value || !actividad.value.evidencia_ruta) return null
  return `http://localhost:8000/storage/${actividad.value.evidencia_ruta}`
})

const getNombreArchivo = (ruta) => {
  if (!ruta) return 'archivo'
  const partes = ruta.split('/')
  return partes[partes.length - 1]
}

onMounted(async () => {
  await cargarDetalle()
})

const cargarDetalle = async () => {
  try {
    cargando.value = true
    const id = route.params.id
    
    const response = await authService.getActividadDetalle(id)
    
    if (response?.success && response.data) {
      actividad.value = response.data
    } else if (response?.data) {
      actividad.value = response.data
    }
    
  } catch (error) {
    console.error('Error cargando detalle:', error)
    mostrarMensaje('error', 'Error al cargar los detalles de la actividad')
  } finally {
    cargando.value = false
  }
}

const cerrarDialogAprobar = () => {
  dialogAprobar.value = false
  comentarioAprobacion.value = ''
}

const cerrarDialogRechazar = () => {
  dialogRechazar.value = false
  comentarioRechazo.value = ''
}

const handleImageError = () => {
  console.error('Error al cargar la imagen de previsualización')
}

const descargarEvidencia = async () => {
  if (!actividad.value?.id) return
  
  descargando.value = true
  try {
    const token = authService.getToken()
    if (!token) {
      mostrarMensaje('error', 'Tu sesión ha expirado. Por favor, inicia sesión nuevamente.')
      return
    }
    
    const response = await fetch(
      `http://localhost:8000/api/horas-extras/${actividad.value.id}/evidencia-descargar`,
      {
        headers: {
          'Authorization': `Bearer ${token}`,
          'Accept': 'application/octet-stream'
        }
      }
    )
    
    if (!response.ok) {
      if (response.status === 401) {
        mostrarMensaje('error', 'Tu sesión ha expirado. Por favor, inicia sesión nuevamente.')
        localStorage.removeItem('token')
        localStorage.removeItem('user')
        return
      }
      throw new Error(`Error ${response.status}: ${response.statusText}`)
    }
    
    const blob = await response.blob()
    const url = window.URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    
    const nombreArchivo = getNombreArchivo(actividad.value.evidencia_ruta) || 'evidencia.png'
    link.setAttribute('download', nombreArchivo)
    
    document.body.appendChild(link)
    link.click()
    
    setTimeout(() => {
      link.remove()
      window.URL.revokeObjectURL(url)
    }, 100)
    
    mostrarMensaje('success', 'Evidencia descargada correctamente')
    
  } catch (error) {
    console.error('Error descargando evidencia:', error)
    mostrarMensaje('error', 'Error al descargar la imagen')
  } finally {
    descargando.value = false
  }
}

const aprobarActividad = async () => {
  if (!actividad.value?.id) return
  
  procesando.value = true
  try {
    const comentario = comentarioAprobacion.value.trim()
    
    const response = await authService.aprobarRechazarSupervisor(
      actividad.value.id,
      'aprobar',
      comentario
    )
    
    if (response?.success) {
      if (response.data) {
        actividad.value = response.data
      } else {
        actividad.value.estatus = 'Aprobado'
      }
      
      cerrarDialogAprobar()
      
      window.dispatchEvent(new CustomEvent('actividad-procesada'))
      
      mostrarMensaje('success', '¡Actividad aprobada!', 'La actividad ha sido aprobada exitosamente.')
      
      setTimeout(() => {
        router.back()
      }, 1500)
    } else {
      throw new Error(response?.message || 'No se pudo aprobar la actividad')
    }
    
  } catch (error) {
    console.error('Error aprobando actividad:', error)
    
    let mensaje = 'No se pudo aprobar la actividad. Intenta nuevamente.'
    
    if (error.message.includes('Data truncated for column')) {
      mensaje = 'Error en la base de datos: El valor del estatus no es válido. Contacta al administrador.'
    } else if (error.message) {
      mensaje = error.message
    }
    
    mostrarMensaje('error', mensaje)
  } finally {
    procesando.value = false
  }
}

const rechazarActividad = async () => {
  if (!actividad.value?.id) return
  
  procesando.value = true
  try {
    const comentario = comentarioRechazo.value.trim()
    
    const response = await authService.aprobarRechazarSupervisor(
      actividad.value.id,
      'rechazar',
      comentario
    )
    
    if (response?.success) {
      if (response.data) {
        actividad.value = response.data
      } else {
        actividad.value.estatus = 'Rechazado'
      }
      
      cerrarDialogRechazar()
      
      window.dispatchEvent(new CustomEvent('actividad-procesada'))
      
      mostrarMensaje('success', '¡Actividad rechazada!', 'La actividad ha sido rechazada exitosamente.')
      
      setTimeout(() => {
        router.back()
      }, 1500)
    } else {
      throw new Error(response?.message || 'No se pudo rechazar la actividad')
    }
    
  } catch (error) {
    console.error('Error rechazando actividad:', error)
    mostrarMensaje('error', 'No se pudo rechazar la actividad. Intenta nuevamente.')
  } finally {
    procesando.value = false
  }
}

const mostrarMensaje = (tipo, titulo, mensaje = '') => {
  snackbar.value = {
    visible: true,
    message: mensaje ? `${titulo}: ${mensaje}` : titulo,
    color: tipo,
    icon: tipo === 'success' ? 'mdi-check-circle' : 'mdi-alert-circle'
  }
}

const getColorEstatus = (estatus) => {
  if (!estatus) return 'grey'
  
  const estatusLower = estatus.toLowerCase()
  switch (estatusLower) {
    case 'aprobado': return 'success'
    case 'pendiente': return 'warning'
    case 'rechazado': return 'error'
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
    default: return 'mdi-information'
  }
}

const getColorAccion = (comentario) => {
  if (!comentario) return 'grey'
  const comentarioLower = comentario.toLowerCase()
  if (comentarioLower.includes('aprobado')) return 'success'
  if (comentarioLower.includes('rechazado')) return 'error'
  return 'info'
}

const getTextoAccion = (comentario) => {
  if (!comentario) return 'Revisado'
  const comentarioLower = comentario.toLowerCase()
  if (comentarioLower.includes('aprobado')) return 'Aprobado'
  if (comentarioLower.includes('rechazado')) return 'Rechazado'
  return 'Comentado'
}

const formatFecha = (fecha) => {
  if (!fecha) return 'Sin fecha'
  
  try {
    return new Date(fecha).toLocaleDateString('es-ES', {
      weekday: 'long',
      year: 'numeric',
      month: 'long',
      day: 'numeric'
    })
  } catch {
    return fecha
  }
}

const formatFechaCompleta = (fecha) => {
  if (!fecha) return 'Sin fecha'
  
  try {
    return new Date(fecha).toLocaleDateString('es-ES', {
      year: 'numeric',
      month: 'long',
      day: 'numeric'
    })
  } catch {
    return fecha
  }
}

const formatFechaHora = (fecha) => {
  if (!fecha) return 'Sin fecha'
  
  try {
    return new Date(fecha).toLocaleString('es-ES', {
      year: 'numeric',
      month: 'short',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit'
    })
  } catch {
    return fecha
  }
}

const formatFechaHoraCorta = (fecha) => {
  if (!fecha) return 'Sin fecha'
  
  try {
    return new Date(fecha).toLocaleString('es-ES', {
      month: 'short',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit'
    })
  } catch {
    return fecha
  }
}
</script>

<style scoped>
.description-content {
  background-color: #f8f9fa;
  border-radius: 8px;
  white-space: pre-wrap;
  line-height: 1.6;
  font-size: 0.95rem;
  min-height: 150px;
}

.v-card {
  border-radius: 12px;
}

.v-chip {
  border-radius: 8px;
}
</style>