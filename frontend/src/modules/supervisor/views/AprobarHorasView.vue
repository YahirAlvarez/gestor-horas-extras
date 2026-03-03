<template>
  <div>
    <!-- Título -->
    <v-card class="mb-6">
      <v-card-text class="text-center">
        <h1 class="text-h4">
          <v-icon start>mdi-check-circle</v-icon>
          Aprobar Horas Extras
        </h1>
        <div class="text-subtitle-1">Revisión y aprobación de solicitudes</div>
      </v-card-text>
    </v-card>

    <!-- Pestañas -->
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
      </v-tabs>

      <v-card-text>
        <v-window v-model="tab">
          <!-- Pestaña Pendientes -->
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
                {{ item.usuario?.nombre || 'N/A' }}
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
                  {{ item.descripcion_actividad }}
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
                    :to="{ name: 'detalles-actividad', params: { id: item.id } }"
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

          <!-- Pestaña Aprobadas -->
          <v-window-item value="aprobadas">
            <v-data-table
              :headers="headersAprobadas"
              :items="actividadesAprobadas"
              :items-per-page="10"
              class="elevation-1"
            >
            </v-data-table>
          </v-window-item>

          <!-- Pestaña Rechazadas -->
          <v-window-item value="rechazadas">
            <v-data-table
              :headers="headersRechazadas"
              :items="actividadesRechazadas"
              :items-per-page="10"
              class="elevation-1"
            >
            </v-data-table>
          </v-window-item>
        </v-window>
      </v-card-text>
    </v-card>

    <!-- Diálogo de Aprobación/Rechazo -->
    <v-dialog v-model="dialogAprobacion" max-width="500">
      <v-card v-if="actividadSeleccionada">
        <v-card-title>
          {{ accionSeleccionada === 'aprobar' ? 'Aprobar' : 'Rechazar' }} Solicitud
        </v-card-title>
        <v-card-text>
          <div class="mb-4">
            <div class="font-weight-medium">Colaborador:</div>
            <div>{{ actividadSeleccionada.usuario?.nombre || 'N/A' }}</div>
          </div>
          
          <div class="mb-4">
            <div class="font-weight-medium">Fecha:</div>
            <div>{{ formatFecha(actividadSeleccionada.fecha) }}</div>
          </div>
          
          <div class="mb-4">
            <div class="font-weight-medium">Horas:</div>
            <div>{{ actividadSeleccionada.hora_inicio }} - {{ actividadSeleccionada.hora_fin }} ({{ actividadSeleccionada.total_horas }}h)</div>
          </div>
          
          <div class="mb-4">
            <div class="font-weight-medium">Descripción:</div>
            <div class="text-caption">{{ actividadSeleccionada.descripcion_actividad }}</div>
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
import authService from '@/modules/auth/services/authService'

const tab = ref('pendientes')
const cargando = ref(true)
const dialogAprobacion = ref(false)
const procesando = ref(false)
const actividadSeleccionada = ref(null)
const accionSeleccionada = ref('')
const comentarioAprobacion = ref('')
const actividades = ref([])

const headersPendientes = [
  { title: 'Fecha', key: 'fecha', align: 'start' },
  { title: 'Colaborador', key: 'colaborador', align: 'start' },
  { title: 'Horario', key: 'horario', align: 'center' },
  { title: 'Horas', key: 'horas', align: 'center' },
  { title: 'Descripción', key: 'descripcion', align: 'start' },
  { title: 'Acciones', key: 'acciones', align: 'center', sortable: false }
]

const actividadesPendientes = computed(() => 
  actividades.value.filter(a => a.estatus === 'Pendiente')
)
const actividadesAprobadas = computed(() => 
  actividades.value.filter(a => a.estatus === 'Aprobado')
)
const actividadesRechazadas = computed(() => 
  actividades.value.filter(a => a.estatus === 'Rechazado')
)
const pendientesCount = computed(() => actividadesPendientes.value.length)

onMounted(async () => {
  await cargarActividades()
})

const cargarActividades = async () => {
  try {
    cargando.value = true
    const response = await authService.getMisActividades()
    if (response.success) {
      actividades.value = response.data
    }
  } catch (error) {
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
    const response = await authService.aprobarRechazarSupervisor(
      actividadSeleccionada.value.id,
      accionSeleccionada.value,
      comentarioAprobacion.value
    )
    
    if (response.success) {
      await cargarActividades()
      dialogAprobacion.value = false
    }
  } catch (error) {
    console.error('Error procesando aprobación:', error)
  } finally {
    procesando.value = false
  }
}

const formatFecha = (fecha) => {
  return new Date(fecha).toLocaleDateString('es-ES')
}
</script>