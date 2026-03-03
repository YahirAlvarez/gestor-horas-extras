<template>
  <div>
    <v-card class="mb-6">
      <v-card-text class="text-center">
        <h1 class="text-h4">
          <v-icon start>mdi-check-circle</v-icon>
          Aprobar Horas Extras
        </h1>
        <div class="text-subtitle-1">Revisión y aprobación de solicitudes pendientes de director</div>
      </v-card-text>
    </v-card>

    <v-card class="mb-6">
      <v-tabs v-model="tab" color="primary">
        <v-tab value="pendientes">
          <v-icon start>mdi-clock</v-icon>
          Pendientes
          <v-chip v-if="pendientesCount > 0" size="small" class="ml-2">
            {{ pendientesCount }}
          </v-chip>
        </v-tab>
        <v-tab value="aprobadas">
          <v-icon start>mdi-check</v-icon>
          Aprobadas
        </v-tab>
        <v-tab value="rechazadas">
          <v-icon start>mdi-close</v-icon>
          Rechazadas
        </v-tab>
        <v-tab value="todas">
          <v-icon start>mdi-view-list</v-icon>
          Todas
        </v-tab>
      </v-tabs>

      <v-card-text>
        <v-window v-model="tab">
          <v-window-item value="pendientes">
            <v-data-table
              :headers="headersPendientes"
              :items="actividadesPendientes"
              :items-per-page="10"
              class="elevation-1"
              :loading="cargando"
            >
              <template v-slot:item.fecha="{ item }">
                {{ formatFecha(item.fecha) }}
              </template>

              <template v-slot:item.colaborador="{ item }">
                {{ item.usuario?.nombre || item.nombre_colaborador || 'N/A' }}
              </template>

              <template v-slot:item.supervisor="{ item }">
                {{ item.supervisor_nombre || 'N/A' }}
              </template>

              <template v-slot:item.horario="{ item }">
                {{ item.hora_inicio }} - {{ item.hora_fin }}
              </template>

              <template v-slot:item.horas="{ item }">
                <v-chip size="small" color="primary" variant="outlined">
                  {{ item.total_horas }} h
                </v-chip>
              </template>

              <template v-slot:item.descripcion="{ item }">
                <div class="text-truncate" style="max-width: 200px;">
                  {{ item.descripcion_actividad || item.titulo || 'Sin descripción' }}
                </div>
              </template>

              <template v-slot:item.acciones="{ item }">
                <div class="d-flex">
                  <v-btn
                    size="small"
                    color="success"
                    variant="tonal"
                    class="mr-2"
                    @click="abrirDialogoAprobacion(item, 'aprobar')"
                  >
                    <v-icon size="small">mdi-check</v-icon>
                  </v-btn>
                  <v-btn
                    size="small"
                    color="error"
                    variant="tonal"
                    class="mr-2"
                    @click="abrirDialogoAprobacion(item, 'rechazar')"
                  >
                    <v-icon size="small">mdi-close</v-icon>
                  </v-btn>
                  <v-btn
                    size="small"
                    color="info"
                    variant="tonal"
                    :to="{ name: 'director-detalles', params: { id: item.id } }"
                  >
                    <v-icon size="small">mdi-eye</v-icon>
                  </v-btn>
                </div>
              </template>

              <template v-slot:no-data>
                <div class="text-center py-6">
                  <v-icon size="64" color="success" class="mb-4">mdi-check-all</v-icon>
                  <div class="text-h6">¡No hay solicitudes pendientes!</div>
                  <div class="text-caption mt-2">Todas las solicitudes han sido procesadas</div>
                </div>
              </template>
            </v-data-table>
          </v-window-item>

          <v-window-item value="aprobadas">
            <v-data-table
              :headers="headersHistorial"
              :items="actividadesAprobadas"
              :items-per-page="10"
              class="elevation-1"
              :loading="cargando"
            >
              <template v-slot:item.fecha="{ item }">
                {{ formatFecha(item.fecha) }}
              </template>

              <template v-slot:item.colaborador="{ item }">
                {{ item.usuario?.nombre || item.nombre_colaborador || 'N/A' }}
              </template>

              <template v-slot:item.supervisor="{ item }">
                {{ item.supervisor_nombre || 'N/A' }}
              </template>

              <template v-slot:item.horas="{ item }">
                <v-chip size="small" color="success" variant="outlined">
                  {{ item.total_horas }} h
                </v-chip>
              </template>

              <template v-slot:item.fecha_aprobacion="{ item }">
                {{ formatFecha(item.fecha_aprobacion) }}
              </template>
            </v-data-table>
          </v-window-item>

          <v-window-item value="rechazadas">
            <v-data-table
              :headers="headersHistorial"
              :items="actividadesRechazadas"
              :items-per-page="10"
              class="elevation-1"
              :loading="cargando"
            >
              <template v-slot:item.fecha="{ item }">
                {{ formatFecha(item.fecha) }}
              </template>

              <template v-slot:item.colaborador="{ item }">
                {{ item.usuario?.nombre || item.nombre_colaborador || 'N/A' }}
              </template>

              <template v-slot:item.supervisor="{ item }">
                {{ item.supervisor_nombre || 'N/A' }}
              </template>

              <template v-slot:item.horas="{ item }">
                <v-chip size="small" color="error" variant="outlined">
                  {{ item.total_horas }} h
                </v-chip>
              </template>

              <template v-slot:item.fecha_aprobacion="{ item }">
                {{ formatFecha(item.fecha_rechazo) }}
              </template>
            </v-data-table>
          </v-window-item>

          <v-window-item value="todas">
            <v-data-table
              :headers="headersTodas"
              :items="actividadesTodas"
              :items-per-page="10"
              class="elevation-1"
              :loading="cargando"
            >
              <template v-slot:item.fecha="{ item }">
                {{ formatFecha(item.fecha) }}
              </template>

              <template v-slot:item.colaborador="{ item }">
                {{ item.usuario?.nombre || item.nombre_colaborador || 'N/A' }}
              </template>

              <template v-slot:item.supervisor="{ item }">
                {{ item.supervisor_nombre || 'N/A' }}
              </template>

              <template v-slot:item.horas="{ item }">
                <v-chip size="small" :color="getColorEstatus(item.estatus)" variant="outlined">
                  {{ item.total_horas }} h
                </v-chip>
              </template>

              <template v-slot:item.estatus="{ item }">
                <v-chip size="small" :color="getColorEstatus(item.estatus)">
                  {{ formatEstatus(item.estatus) }}
                </v-chip>
              </template>

              <template v-slot:item.acciones="{ item }">
                <v-btn
                  size="small"
                  color="info"
                  variant="tonal"
                  :to="{ name: 'director-detalles', params: { id: item.id } }"
                >
                  <v-icon size="small">mdi-eye</v-icon>
                </v-btn>
              </template>
            </v-data-table>
          </v-window-item>
        </v-window>
      </v-card-text>
    </v-card>

    <v-dialog v-model="dialogAprobacion" max-width="500">
      <v-card v-if="actividadSeleccionada">
        <v-card-title>
          {{ accionSeleccionada === 'aprobar' ? 'Aprobar' : 'Rechazar' }} Solicitud
        </v-card-title>
        <v-card-text>
          <div class="mb-4">
            <div class="font-weight-medium">Colaborador:</div>
            <div>{{ actividadSeleccionada.usuario?.nombre || actividadSeleccionada.nombre_colaborador || 'N/A' }}</div>
          </div>
          
          <div class="mb-4">
            <div class="font-weight-medium">Supervisor:</div>
            <div>{{ actividadSeleccionada.supervisor_nombre || 'No asignado' }}</div>
          </div>
          
          <div class="mb-4">
            <div class="font-weight-medium">Fecha de actividad:</div>
            <div>{{ formatFecha(actividadSeleccionada.fecha) }}</div>
          </div>
          
          <div class="mb-4">
            <div class="font-weight-medium">Horas:</div>
            <div>{{ actividadSeleccionada.hora_inicio }} - {{ actividadSeleccionada.hora_fin }} ({{ actividadSeleccionada.total_horas }}h)</div>
          </div>
          
          <div class="mb-4">
            <div class="font-weight-medium">Descripción:</div>
            <div class="text-caption">{{ actividadSeleccionada.descripcion_actividad || actividadSeleccionada.titulo || 'Sin descripción' }}</div>
          </div>

          <v-textarea
            v-model="comentarioAprobacion"
            :label="accionSeleccionada === 'aprobar' ? 'Comentarios de aprobación (opcional)' : 'Razón del rechazo'"
            rows="3"
            :rules="accionSeleccionada === 'rechazar' ? [v => !!v || 'Es necesario indicar la razón del rechazo'] : []"
          ></v-textarea>
        </v-card-text>
        <v-card-actions>
          <v-spacer></v-spacer>
          <v-btn color="grey" variant="text" @click="dialogAprobacion = false">
            Cancelar
          </v-btn>
          <v-btn 
            :color="accionSeleccionada === 'aprobar' ? 'success' : 'error'" 
            @click="procesarAprobacion"
            :loading="procesando"
          >
            {{ accionSeleccionada === 'aprobar' ? 'Aprobar' : 'Rechazar' }}
          </v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import authService from '@/modules/auth/services/authService'

const router = useRouter()
const tab = ref('pendientes')
const cargando = ref(true)
const dialogAprobacion = ref(false)
const procesando = ref(false)
const actividadSeleccionada = ref(null)
const accionSeleccionada = ref('')
const comentarioAprobacion = ref('')
const actividades = ref([])
const usuario = ref({})

const headersPendientes = [
  { title: 'Fecha', key: 'fecha', align: 'start' },
  { title: 'Colaborador', key: 'colaborador', align: 'start' },
  { title: 'Supervisor', key: 'supervisor', align: 'start' },
  { title: 'Horario', key: 'horario', align: 'center' },
  { title: 'Horas', key: 'horas', align: 'center' },
  { title: 'Descripción', key: 'descripcion', align: 'start' },
  { title: 'Acciones', key: 'acciones', align: 'center', sortable: false }
]

const headersHistorial = [
  { title: 'Fecha', key: 'fecha', align: 'start' },
  { title: 'Colaborador', key: 'colaborador', align: 'start' },
  { title: 'Supervisor', key: 'supervisor', align: 'start' },
  { title: 'Horas', key: 'horas', align: 'center' },
  { title: 'Descripción', key: 'descripcion', align: 'start' },
  { title: 'Fecha Aprobación', key: 'fecha_aprobacion', align: 'start' }
]

const headersTodas = [
  { title: 'Fecha', key: 'fecha', align: 'start' },
  { title: 'Colaborador', key: 'colaborador', align: 'start' },
  { title: 'Supervisor', key: 'supervisor', align: 'start' },
  { title: 'Horas', key: 'horas', align: 'center' },
  { title: 'Descripción', key: 'descripcion', align: 'start' },
  { title: 'Estatus', key: 'estatus', align: 'center' },
  { title: 'Acciones', key: 'acciones', align: 'center', sortable: false }
]

const actividadesPendientes = computed(() => 
  actividades.value.filter(a => 
    a.estatus === 'Pendiente Director' || 
    a.estado === 'Pendiente Director'
  )
)

const actividadesAprobadas = computed(() => 
  actividades.value.filter(a => 
    a.estatus === 'Aprobado' || 
    a.estado === 'Aprobado'
  )
)

const actividadesRechazadas = computed(() => 
  actividades.value.filter(a => 
    a.estatus === 'Rechazado' || 
    a.estado === 'Rechazado'
  )
)

const actividadesTodas = computed(() => actividades.value)
const pendientesCount = computed(() => actividadesPendientes.value.length)

onMounted(async () => {
  usuario.value = authService.getUsuario()
  
  if (!usuario.value || usuario.value.rol?.toLowerCase() !== 'director') {
    router.push('/login')
    return
  }
  
  await cargarActividades()
})

const cargarActividades = async () => {
  try {
    cargando.value = true
    const response = await authService.fetchWithAuth('/director/pendientes')
    
    if (response?.success) {
      actividades.value = Array.isArray(response.data) ? response.data : []
    } else {
      const historialResponse = await authService.fetchWithAuth('/historial/director')
      if (historialResponse?.success) {
        actividades.value = Array.isArray(historialResponse.data) ? historialResponse.data : []
      }
    }
  } catch (error) {
    console.error('Error cargando actividades:', error)
    actividades.value = []
  } finally {
    cargando.value = false
  }
}

const abrirDialogoAprobacion = (actividad, accion) => {
  actividadSeleccionada.value = actividad
  accionSeleccionada.value = accion
  comentarioAprobacion.value = ''
  dialogAprobacion.value = true
}

const procesarAprobacion = async () => {
  if (!actividadSeleccionada.value) return
  
  procesando.value = true
  
  try {
    const datos = {
      accion: accionSeleccionada.value,
      comentario: comentarioAprobacion.value,
      aprobador_id: usuario.value.id,
      aprobador_nombre: usuario.value.nombre,
      aprobador_rol: 'Director'
    }

    const response = await authService.fetchWithAuth(`/director/aprobar/${actividadSeleccionada.value.id}`, {
      method: 'POST',
      body: JSON.stringify(datos)
    })

    if (response?.success) {
      await cargarActividades()
      dialogAprobacion.value = false
    } else {
      console.error('Error en respuesta:', response)
    }
  } catch (error) {
    console.error('Error procesando aprobación:', error)
  } finally {
    procesando.value = false
  }
}

const formatFecha = (fecha) => {
  if (!fecha) return 'N/A'
  try {
    return new Date(fecha).toLocaleDateString('es-ES')
  } catch {
    return fecha
  }
}

const formatEstatus = (estatus) => {
  if (!estatus) return 'Pendiente'
  
  const estatusLower = estatus.toLowerCase()
  switch (estatusLower) {
    case 'pendiente director': return 'Pendiente Director'
    case 'aprobado': return 'Aprobado'
    case 'rechazado': return 'Rechazado'
    case 'pendiente': return 'Pendiente'
    default: return estatus
  }
}

const getColorEstatus = (estatus) => {
  if (!estatus) return 'warning'
  
  const estatusLower = estatus.toLowerCase()
  switch (estatusLower) {
    case 'aprobado': return 'success'
    case 'pendiente director':
    case 'pendiente': return 'warning'
    case 'rechazado': return 'error'
    default: return 'grey'
  }
}
</script>