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
    <!-- Encabezado -->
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
          <v-chip :color="getColorEstatus(actividad.estatus)" size="large">
            <v-icon start>{{ getIconEstatus(actividad.estatus) }}</v-icon>
            {{ actividad.estatus }}
          </v-chip>
        </div>
      </v-card-text>
    </v-card>

    <!-- Información principal en 2 columnas -->
    <v-row>
      <!-- Columna 1: Información básica -->
      <v-col cols="12" md="6">
        <!-- Estado actual (ahora arriba) -->
        <v-card class="mb-4">
          <v-card-title class="d-flex align-center">
            <v-icon class="mr-2" :color="getColorEstatus(actividad.estatus)">
              {{ getIconEstatus(actividad.estatus) }}
            </v-icon>
            Estado Actual: {{ actividad.estatus }}
          </v-card-title>
          <v-card-text>
            <div v-if="actividad.estatus === 'Rechazado'" class="text-body-2">
              Esta actividad fue rechazada. Puedes contactar a tu supervisor para más información.
            </div>
            <div v-if="actividad.estatus === 'Pendiente'" class="text-body-2">
              Esta actividad está en revisión por tu supervisor.
            </div>
            <div v-if="actividad.estatus === 'Aprobado'" class="text-body-2">
              Esta actividad ha sido aprobada y está lista para compensación.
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

        <v-card class="mb-4" v-if="actividad.evidencia_ruta">
          <v-card-title class="d-flex align-center">
            <v-icon class="mr-2" color="primary">mdi-file</v-icon>
            Evidencia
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
                    <div class="text-caption text-grey mt-1">Usa el botón "Descargar archivo" para ver la evidencia</div>
                  </div>
                </template>
              </v-img>
              
              <!-- Información del archivo -->
              <div class="text-caption text-grey mb-3">
                <v-icon small class="mr-1">mdi-information</v-icon>
                Evidencia adjunta a la actividad
                <template v-if="actividad.evidencia_ruta">
                  • {{ getNombreArchivo(actividad.evidencia_ruta) }}
                </template>
              </div>
              
              <!-- Solo botón para descargar -->
              <v-btn 
                color="primary" 
                variant="outlined" 
                @click="descargarEvidencia"
                :loading="descargando"
                :disabled="!actividad.evidencia_ruta || descargando"
              >
                <v-icon left>mdi-download</v-icon>
                {{ descargando ? 'Descargando...' : 'Descargar archivo' }}
              </v-btn>
              
              <!-- Texto de ayuda -->
              <div class="text-caption text-grey mt-3">
                <v-icon small class="mr-1">mdi-help-circle</v-icon>
                Descarga el archivo para ver la evidencia completa
              </div>
            </div>
          </v-card-text>
        </v-card>

        <!-- Información adicional (si existe) -->
        <v-card v-if="actividad.usuario && (usuarioRol === 'Supervisor' || usuarioRol === 'Director')">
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
      </v-col>
    </v-row>
  </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRoute } from 'vue-router'
import authService from '@/modules/auth/services/authService'

const route = useRoute()
const actividad = ref(null)
const cargando = ref(true)
const descargando = ref(false)
const errorImagen = ref(false)

const usuarioRol = computed(() => {
  const user = authService.getUsuario()
  return user?.rol || ''
})

const imagenPrevia = computed(() => {
  if (!actividad.value || !actividad.value.id) return null
  if (actividad.value.evidencia_ruta) {
    return `http://localhost:8000/storage/${actividad.value.evidencia_ruta}`
  }
  
  return null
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

  } finally {
    cargando.value = false
  }
}

const handleImageError = (event) => {
  errorImagen.value = true
  if (imagenPrevia.value && imagenPrevia.value.includes('/storage/')) {

  }
}

const descargarEvidencia = async () => {
  if (!actividad.value?.id) return
  
  descargando.value = true
  try {
    const token = authService.getToken()
    if (!token) {
      alert('Tu sesión ha expirado. Por favor, inicia sesión nuevamente.')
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
        alert('Tu sesión ha expirado. Por favor, inicia sesión nuevamente.')
        localStorage.removeItem('token')
        localStorage.removeItem('user')
        return
      }
      throw new Error(`Error ${response.status}: ${response.statusText}`)
    }
    
    const blob = await response.blob()
    console.log('Blob obtenido, tamaño:', blob.size)
    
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
    
  } catch (error) {
    alert('Error al descargar la imagen: ' + error.message)
  } finally {
    descargando.value = false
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