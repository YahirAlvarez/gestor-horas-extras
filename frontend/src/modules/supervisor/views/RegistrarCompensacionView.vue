<template>
  <v-row justify="center">
    <v-col cols="12" md="8" lg="6">
      <v-card class="pa-6">
        <v-card-title class="text-center mb-6">
          <v-icon left>mdi-calendar-check</v-icon>
          Solicitar Compensación por Horas Aprobadas
        </v-card-title>

        <v-card variant="outlined" class="mb-6">
          <v-card-text>
            <div class="text-center">
              <div class="text-h3 font-weight-bold mb-2">{{ horasDisponibles }} horas</div>
              <div class="text-subtitle-1">Horas extras aprobadas disponibles para compensación</div>
              <div class="text-caption text-grey mt-2">
                * Las horas más antiguas se utilizarán automáticamente
              </div>
              <div class="text-caption text-grey mt-1">
                * Tu solicitud será revisada por el director
              </div>
            </div>
          </v-card-text>
        </v-card>

        <v-form @submit.prevent="solicitarCompensacion">
          <v-radio-group v-model="form.tipo" label="Tipo de compensación" class="mb-4"
            :rules="[v => !!v || 'Selecciona un tipo']" required>
            <v-radio label="Horas específicas" value="horas_especificas">
              <template v-slot:label>
                <div>
                  <div class="font-weight-medium">Horas específicas</div>
                  <div class="text-caption">Compensar un número específico de horas</div>
                </div>
              </template>
            </v-radio>

            <v-radio label="Día completo" value="dia_completo">
              <template v-slot:label>
                <div>
                  <div class="font-weight-medium">Día completo</div>
                  <div class="text-caption">Compensar con un día libre (9 horas)</div>
                </div>
              </template>
            </v-radio>
          </v-radio-group>

          <v-text-field 
            v-if="form.tipo === 'horas_especificas'" 
            v-model.number="form.horas_solicitadas"
            label="Cantidad de horas a compensar" 
            type="number" 
            step="0.5" 
            :max="horasDisponibles" 
            :rules="[
              v => !!v || 'Ingresa la cantidad de horas',
              v => v > 0 || 'Debe ser mayor a 0',
              v => v <= horasDisponibles || `Máximo ${horasDisponibles} horas disponibles`,
              v => v >= 0.5 || 'Mínimo 0.5 horas'
            ]" 
            class="mb-4" 
            required
          >
            <template v-slot:append>
              <span class="text-caption">/ {{ horasDisponibles }} disponibles</span>
            </template>
          </v-text-field>

          <div v-if="form.tipo === 'dia_completo'" class="mb-4">
            <v-alert type="info" variant="tonal">
              <div class="d-flex align-center">
                <v-icon class="mr-2">mdi-information</v-icon>
                <div>
                  Se solicitarán <strong>9 horas</strong> de compensación (1 día completo)
                  <div v-if="horasDisponibles < 9" class="text-error text-caption mt-1">
                    ⚠️ Necesitas al menos 9 horas disponibles (tienes {{ horasDisponibles }})
                  </div>
                </div>
              </div>
            </v-alert>
          </div>

          <v-card variant="outlined" class="mb-4">
            <v-card-title class="text-subtitle-1 bg-blue-lighten-5">
              <v-icon left color="blue">mdi-calendar</v-icon>
              Fecha deseada para compensación
            </v-card-title>
            <v-card-text>
              <div class="calendario-container">
                <!-- Encabezado con controles -->
                <div class="calendario-header">
                  <button class="btn-mes" @click="mesAnterior" type="button">
                    <v-icon>mdi-chevron-left</v-icon>
                  </button>
                  <div class="mes-ano">
                    <select v-model.number="mesActual" class="selector-mes">
                      <option v-for="(mes, idx) in meses" :key="idx" :value="idx">
                        {{ mes }}
                      </option>
                    </select>
                    <select v-model.number="anoActual" class="selector-ano">
                      <option v-for="ano in anosDisponibles" :key="ano" :value="ano">
                        {{ ano }}
                      </option>
                    </select>
                  </div>
                  <button class="btn-mes" @click="mesSiguiente" type="button">
                    <v-icon>mdi-chevron-right</v-icon>
                  </button>
                </div>

                <div class="dias-semana">
                  <div v-for="dia in diasSemana" :key="dia" class="dia-header">
                    {{ dia }}
                  </div>
                </div>

                <div class="dias-calendario">
                  <div
                    v-for="dia in diasVisibles"
                    :key="`${dia.fecha}`"
                    :class="[
                      'dia',
                      {
                        'otro-mes': !dia.esEsteMes,
                        'seleccionado': dia.fecha === form.fecha_compensacion,
                        'deshabilitado': dia.deshabilitado,
                        'finde-semana': dia.esFinDeSemana,
                        'febrero-actual': dia.esFebreroActual && !dia.esFinDeSemana
                      }
                    ]"
                    @click="seleccionarFechaCompensacion(dia)"
                  >
                    {{ dia.numero }}
                  </div>
                </div>

                <div class="d-flex justify-center mt-4 gap-4">
                  <div class="d-flex align-center">
                    <div class="color-badge" style="background-color: #1976D2;"></div>
                    <span class="text-caption">Seleccionado</span>
                  </div>
                  <div class="d-flex align-center">
                    <div class="color-badge" style="background-color: #f5f5f5; border: 1px solid #e0e0e0;"></div>
                    <span class="text-caption">Disponible (L-J)</span>
                  </div>
                  <div class="d-flex align-center">
                    <div class="color-badge" style="background-color: #ffebee;"></div>
                    <span class="text-caption">No disponible (V-D)</span>
                  </div>
                  <div v-if="mostrarLeyendaFebrero" class="d-flex align-center">
                    <div class="color-badge" style="background-color: #e8f5e8;"></div>
                    <span class="text-caption">Febrero disponible</span>
                  </div>
                </div>
              </div>

              <v-card v-if="form.fecha_compensacion" variant="outlined" class="mt-4 pa-3 bg-blue-lighten-5">
                <div class="text-center">
                  <div class="text-caption text-grey font-weight-bold">FECHA SELECCIONADA</div>
                  <div class="text-subtitle-1 font-weight-bold">
                    {{ formatFechaSeleccionada(form.fecha_compensacion) }}
                  </div>
                </div>
              </v-card>
            </v-card-text>
          </v-card>

          <div class="text-center">
            <v-btn 
              type="submit" 
              color="primary" 
              size="large" 
              :loading="loading" 
              :disabled="!formValido"
            >
              <v-icon left>mdi-send</v-icon>
              {{ horasDisponibles === 0 ? 'No hay horas disponibles' : 'Enviar solicitud a director' }}
            </v-btn>

            <v-btn 
              class="mt-2 ml-2" 
              color="secondary" 
              variant="outlined" 
              @click="limpiarFormulario"
              :disabled="loading"
            >
              <v-icon left>mdi-refresh</v-icon>
              Limpiar
            </v-btn>
          </div>

          <!-- Mensaje -->
          <v-alert v-if="mensaje.texto" :type="mensaje.tipo" class="mt-4" closable @click:close="mensaje.texto = ''">
            {{ mensaje.texto }}
          </v-alert>
        </v-form>
      </v-card>
    </v-col>
  </v-row>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useRouter } from 'vue-router'
import authService from '@/modules/auth/services/authService'

const router = useRouter()

const meses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre']
const diasSemana = ['D', 'L', 'M', 'X', 'J', 'V', 'S']

const mesActual = ref(new Date().getMonth())
const anoActual = ref(new Date().getFullYear())

const form = ref({
  tipo: 'horas_especificas',
  horas_solicitadas: 1,
  fecha_compensacion: ''
})

const loading = ref(false)
const mensaje = ref({ texto: '', tipo: '' })
const horasExtrasEstado = ref([])

const esFebreroActual = computed(() => {
  return mesActual.value === 1 
})

const mostrarLeyendaFebrero = computed(() => {
  return esFebreroActual.value
})

const anosDisponibles = computed(() => {
  const hoy = new Date().getFullYear()
  const anos = []
  for (let i = hoy - 1; i <= hoy + 1; i++) {
    anos.push(i)
  }
  return anos
})

const diasVisibles = computed(() => {
  const primerDia = new Date(anoActual.value, mesActual.value, 1)
  const primerDiaDelCalendario = new Date(primerDia)
  primerDiaDelCalendario.setDate(primerDiaDelCalendario.getDate() - primerDia.getDay())

  const dias = []
  let fecha = new Date(primerDiaDelCalendario)

  const hoy = new Date()
  hoy.setHours(0, 0, 0, 0)
  const hoyStr = hoy.toISOString().split('T')[0]

  for (let i = 0; i < 42; i++) {
    const esEsteMes = fecha.getMonth() === mesActual.value
    const fechaStr = fecha.toISOString().split('T')[0]
    const diaSemana = fecha.getDay()
    const esFinDeSemana = diaSemana === 0 || diaSemana === 5 || diaSemana === 6
    
    let deshabilitado = false
    
    if (!esEsteMes) {
      deshabilitado = true
    } else if (esFinDeSemana) {
      deshabilitado = true
    } else {
      const esFebreroYAñoActual = mesActual.value === 1 && anoActual.value === new Date().getFullYear()
      
      if (esFebreroYAñoActual) {
        deshabilitado = false
      } else {
        const fechaObj = new Date(fecha)
        fechaObj.setHours(0, 0, 0, 0)
        deshabilitado = fechaObj < hoy
      }
    }
    
    dias.push({
      numero: fecha.getDate(),
      fecha: fechaStr,
      esEsteMes: esEsteMes,
      esFinDeSemana: esFinDeSemana,
      deshabilitado: deshabilitado,
      esFebreroActual: esEsteMes && mesActual.value === 1 && anoActual.value === new Date().getFullYear()
    })
    
    fecha.setDate(fecha.getDate() + 1)
  }

  return dias
})

const horasDisponibles = computed(() => {
  return horasExtrasEstado.value.reduce((total, hora) => {
    if (!hora.completamente_utilizada) {
      return total + parseFloat(hora.horas_disponibles || hora.total_horas || 0)
    }
    return total
  }, 0)
})

const formValido = computed(() => {
  if (!form.value.tipo) return false
  if (!form.value.fecha_compensacion) return false
  
  if (form.value.tipo === 'horas_especificas') {
    if (!form.value.horas_solicitadas || form.value.horas_solicitadas <= 0) return false
    if (form.value.horas_solicitadas > horasDisponibles.value) return false
  }
  
  const fechaComp = new Date(form.value.fecha_compensacion + 'T12:00:00')
  const diaSemana = fechaComp.getDay()
  if (diaSemana === 0 || diaSemana === 5 || diaSemana === 6) {
    return false
  }
  
  return true
})

onMounted(async () => {
  await cargarHorasExtrasEstado()
  
  const fechaInicial = obtenerProximoDiaDisponible()
  form.value.fecha_compensacion = fechaInicial
  
  if (form.value.tipo === 'dia_completo') {
    form.value.horas_solicitadas = 9
  }
})

const obtenerProximoDiaDisponible = () => {
  const hoy = new Date()
  const esFebreroActual = hoy.getMonth() === 1 
  
  if (esFebreroActual) {
    const diaSemana = hoy.getDay()
    if (diaSemana >= 1 && diaSemana <= 4) {
      return hoy.toISOString().split('T')[0]
    }
  }
  
  const fecha = new Date()
  fecha.setDate(fecha.getDate() + 1)
  
  while (true) {
    const diaSemana = fecha.getDay()
    if (diaSemana >= 1 && diaSemana <= 4) {
      break
    }
    fecha.setDate(fecha.getDate() + 1)
  }
  
  return fecha.toISOString().split('T')[0]
}

const cargarHorasExtrasEstado = async () => {
  try {
    const response = await authService.getMisHorasExtrasEstado()

    if (response?.success && Array.isArray(response.data)) {
      horasExtrasEstado.value = response.data
    } else {
      horasExtrasEstado.value = []
    }
  } catch (error) {
    console.error('Error cargando estado de horas extras:', error)
    horasExtrasEstado.value = []
  }
}

const mesAnterior = () => {
  if (mesActual.value === 0) {
    mesActual.value = 11
    anoActual.value--
  } else {
    mesActual.value--
  }
}

const mesSiguiente = () => {
  if (mesActual.value === 11) {
    mesActual.value = 0
    anoActual.value++
  } else {
    mesActual.value++
  }
}

const seleccionarFechaCompensacion = (dia) => {
  if (dia.deshabilitado) {
    if (dia.esFinDeSemana) {
      mensaje.value = {
        texto: 'Solo puedes seleccionar días de lunes a jueves para compensación',
        tipo: 'warning'
      }
    } else if (!dia.esEsteMes) {
      mensaje.value = {
        texto: 'Solo puedes seleccionar días del mes actual',
        tipo: 'warning'
      }
    } else {
      mensaje.value = {
        texto: 'Esta fecha no está disponible para compensación',
        tipo: 'warning'
      }
    }
    return
  }
  
  form.value.fecha_compensacion = dia.fecha
  mensaje.value = { texto: '', tipo: '' }
}

const formatFechaSeleccionada = (fecha) => {
  if (!fecha) return ''
  const fechaObj = new Date(fecha + 'T12:00:00')
  return fechaObj.toLocaleDateString('es-MX', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric'
  })
}

watch(() => form.value.tipo, (nuevoTipo) => {
  if (nuevoTipo === 'dia_completo') {
    form.value.horas_solicitadas = 9
  } else if (nuevoTipo === 'horas_especificas') {
    form.value.horas_solicitadas = Math.min(1, horasDisponibles.value)
  }
})

watch(() => form.value.horas_solicitadas, (nuevoValor) => {
  if (nuevoValor > horasDisponibles.value) {
    form.value.horas_solicitadas = horasDisponibles.value
  }
})

const solicitarCompensacion = async () => {
  if (!formValido.value) {
    mensaje.value = {
      texto: 'Por favor completa todos los campos requeridos correctamente.',
      tipo: 'error'
    }
    return
  }

  loading.value = true
  mensaje.value = { texto: '', tipo: '' }

  try {
    const fechaCompensacion = new Date(form.value.fecha_compensacion + 'T12:00:00')
      .toISOString()
      .split('T')[0]

    const datosEnviar = {
      fecha_compensacion: fechaCompensacion,
      horas_solicitadas: parseFloat(form.value.horas_solicitadas),
      tipo: form.value.tipo,
      estatus: 'pendiente_director'
    }

    console.log('Enviando solicitud de compensación:', datosEnviar)

    const response = await authService.solicitarCompensacion(datosEnviar)

    if (response?.success) {
      mensaje.value = {
        texto: response?.message || '¡Solicitud de compensación enviada exitosamente! Será revisada por el director.',
        tipo: 'success'
      }

      limpiarFormulario()
      await cargarHorasExtrasEstado()

      setTimeout(() => {
        router.push({ name: 'supervisor-dashboard' })
      }, 2000)

    } else {
      let errorMsg = response?.message || 'Error al enviar la solicitud.'
      
      if (response?.errors) {
        const errorList = []
        Object.entries(response.errors).forEach(([field, messages]) => {
          errorList.push(`${field}: ${messages.join(', ')}`)
        })
        errorMsg = errorList.join('; ')
      }

      mensaje.value = {
        texto: errorMsg,
        tipo: 'error'
      }
    }

  } catch (error) {
    console.error('Error en solicitarCompensacion:', error)
    
    let errorMsg = error.message || 'Error al enviar la solicitud. Por favor, intenta de nuevo.'
    
    mensaje.value = {
      texto: errorMsg,
      tipo: 'error'
    }
  } finally {
    loading.value = false
  }
}

const limpiarFormulario = () => {
  form.value = {
    tipo: 'horas_especificas',
    horas_solicitadas: Math.min(1, horasDisponibles.value),
    fecha_compensacion: obtenerProximoDiaDisponible(),
  }
  
  mensaje.value = { texto: '', tipo: '' }
}
</script>

<style scoped>
.v-card {
  border-radius: 12px;
}

.text-h3 {
  font-size: 3rem !important;
  line-height: 1.2;
}

/* Estilos del Calendario Personalizado */
.calendario-container {
  background: white;
  border-radius: 8px;
  padding: 16px;
  border: 1px solid #e0e0e0;
}

.calendario-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
  gap: 10px;
}

.btn-mes {
  background: #1976D2;
  color: white;
  border: none;
  border-radius: 4px;
  padding: 8px 12px;
  cursor: pointer;
  transition: background 0.2s;
  display: flex;
  align-items: center;
  justify-content: center;
}

.btn-mes:hover {
  background: #1565C0;
}

.mes-ano {
  display: flex;
  gap: 10px;
  flex: 1;
  justify-content: center;
}

.selector-mes,
.selector-ano {
  padding: 8px 12px;
  border: 1px solid #e0e0e0;
  border-radius: 4px;
  font-size: 14px;
  cursor: pointer;
  background: white;
  font-weight: 500;
}

.selector-mes:focus,
.selector-ano:focus {
  outline: none;
  border-color: #1976D2;
  box-shadow: 0 0 0 2px rgba(25, 118, 210, 0.1);
}

.dias-semana {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  gap: 5px;
  margin-bottom: 10px;
  text-align: center;
}

.dia-header {
  font-weight: 600;
  color: #666;
  padding: 10px 0;
  font-size: 12px;
  text-transform: uppercase;
}

.dias-calendario {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  gap: 5px;
}

.dia {
  aspect-ratio: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 4px;
  cursor: pointer;
  font-size: 14px;
  transition: all 0.2s;
  border: 2px solid transparent;
}

.dia:not(.otro-mes):not(.deshabilitado):not(.finde-semana):hover {
  background-color: #e3f2fd;
  border-color: #1976D2;
}

.dia.otro-mes {
  color: #ccc;
  cursor: not-allowed;
}

.dia.deshabilitado {
  color: #ccc;
  cursor: not-allowed;
  background-color: #f5f5f5;
}

.dia.finde-semana {
  background-color: #ffebee;
  color: #e57373;
  cursor: not-allowed;
}

.dia.seleccionado {
  background-color: #1976D2;
  color: white;
  font-weight: 600;
  border-color: #1565C0;
}

.dia.febrero-actual:not(.deshabilitado):not(.finde-semana):not(.seleccionado) {
  background-color: #e8f5e8;
}

.bg-blue-lighten-5 {
  background-color: rgba(33, 150, 243, 0.05);
}

.bg-indigo-lighten-5 {
  background-color: rgba(63, 81, 181, 0.05);
}

.color-badge {
  width: 16px;
  height: 16px;
  border-radius: 4px;
  margin-right: 8px;
}

.gap-4 {
  gap: 16px;
}
</style>