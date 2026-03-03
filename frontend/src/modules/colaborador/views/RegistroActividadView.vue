<template>
  <v-container>
    <v-row justify="center">
      <v-col cols="12" md="10" lg="8">
        <v-card class="pa-6">
          <v-card-title class="text-center mb-6">
            <v-icon left>mdi-plus-circle</v-icon>
            Registrar Nueva Actividad
          </v-card-title>

          <v-form @submit.prevent="registrarActividad" ref="formRef">
            <!-- Calendario Unificado en Español -->
            <v-row class="mb-6">
              <v-col cols="12">
                <v-card variant="outlined" class="pa-6">
                  <v-card-title class="text-subtitle-1 bg-blue-lighten-5 mb-4">
                    <v-icon left color="blue">mdi-calendar-range</v-icon>
                    Selecciona el Período de Actividad
                  </v-card-title>

                  <v-card-text>
                    <!-- Calendario Personalizado -->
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

                      <!-- Días de la semana -->
                      <div class="dias-semana">
                        <div v-for="dia in diasSemana" :key="dia" class="dia-header">
                          {{ dia }}
                        </div>
                      </div>

                      <!-- Días del mes -->
                      <div class="dias-calendario">
                        <div
                          v-for="dia in diasVisibles"
                          :key="`${dia.fecha}`"
                          :class="[
                            'dia',
                            {
                              'otro-mes': !dia.esEsteAno,
                              'seleccionado-inicio': dia.fecha === form.fecha_inicio,
                              'seleccionado-fin': dia.fecha === form.fecha_fin,
                              'en-rango': estaEnRango(dia.fecha),
                              'deshabilitado': dia.deshabilitado
                            }
                          ]"
                          @click="seleccionarFecha(dia.fecha)"
                        >
                          {{ dia.numero }}
                        </div>
                      </div>

                      <!-- Resumen del período seleccionado -->
                      <v-card v-if="form.fecha_inicio && form.fecha_fin" variant="outlined" class="mt-4 pa-4 bg-blue-lighten-5">
                        <div class="text-center">
                          <div class="text-caption text-grey font-weight-bold mb-2">PERÍODO SELECCIONADO</div>
                          <div class="text-subtitle-1 font-weight-bold">
                            {{ formatFechaCorta(form.fecha_inicio) }} 
                            <v-icon small color="blue" class="mx-2">mdi-arrow-right</v-icon>
                            {{ formatFechaCorta(form.fecha_fin) }}
                          </div>
                          <div class="text-caption text-grey mt-1">
                            ({{ calcularDiasTranscurridos }} días)
                          </div>
                        </div>
                      </v-card>
                    </div>

                    <!-- HORARIOS DE INICIO Y FIN - CON MEDIAS HORAS -->
                    <v-row v-if="form.fecha_inicio && form.fecha_fin" class="mt-6">
                      <v-col cols="12" md="6">
                        <v-card variant="outlined" class="pa-4">
                          <v-card-title class="text-subtitle-2 mb-3">
                            <v-icon left size="small" color="blue">mdi-clock-start</v-icon>
                            Hora de Inicio
                          </v-card-title>
                          <v-select 
                            v-model="form.hora_inicio" 
                            :items="horasConMedias" 
                            label="Selecciona hora de inicio"
                            required
                            prepend-icon="mdi-clock"
                            :rules="[v => !!v || 'Hora de inicio requerida']"
                            variant="outlined"
                            density="comfortable"
                            class="mb-2"
                          ></v-select>
                          <div class="text-caption text-grey ml-2" v-if="form.hora_inicio">
                            <v-icon small color="blue">mdi-check-circle</v-icon>
                            Hora seleccionada: {{ form.hora_inicio }}
                          </div>
                        </v-card>
                      </v-col>

                      <v-col cols="12" md="6">
                        <v-card variant="outlined" class="pa-4">
                          <v-card-title class="text-subtitle-2 mb-3">
                            <v-icon left size="small" color="green">mdi-clock-end</v-icon>
                            Hora de Finalización
                          </v-card-title>
                          <v-select 
                            v-model="form.hora_fin" 
                            :items="horasConMedias" 
                            label="Selecciona hora de finalización"
                            required
                            prepend-icon="mdi-clock"
                            :rules="[v => !!v || 'Hora de finalización requerida']"
                            variant="outlined"
                            density="comfortable"
                            class="mb-2"
                          ></v-select>
                          <div class="text-caption text-grey ml-2" v-if="form.hora_fin">
                            <v-icon small color="green">mdi-check-circle</v-icon>
                            Hora seleccionada: {{ form.hora_fin }}
                          </div>
                        </v-card>
                      </v-col>
                    </v-row>

                    <!-- Mensaje de advertencia si falta seleccionar horas -->
                    <v-alert
                      v-if="form.fecha_inicio && form.fecha_fin && (!form.hora_inicio || !form.hora_fin)"
                      type="warning"
                      variant="tonal"
                      class="mt-4"
                    >
                      <v-icon start>mdi-clock-alert</v-icon>
                      Por favor selecciona las horas de inicio y finalización
                    </v-alert>
                  </v-card-text>
                </v-card>
              </v-col>
            </v-row>

            <v-row class="mb-6" v-if="form.fecha_inicio && form.hora_inicio && form.fecha_fin && form.hora_fin">
              <v-col cols="12">
                <v-card variant="outlined" class="border-blue">
                  <v-card-title class="text-subtitle-1 bg-blue-darken-1 text-white">
                    <v-icon left color="white">mdi-calculator</v-icon>
                    Cálculo de actividades
                  </v-card-title>

                  <v-card-text class="pa-6">
                    <div class="mb-6">
                      <div class="text-h5 font-weight-bold mb-4 text-center">Período de Actividad</div>

                      <v-row class="mb-4">
                        <v-col cols="12" md="6">
                          <div class="text-center mb-2">
                            <div class="text-caption text-grey font-weight-bold">DESDE</div>
                            <div class="text-h6 font-weight-bold text-blue-darken-2">
                              {{ formatFechaHoraCompleta(form.fecha_inicio, form.hora_inicio) }}
                            </div>
                          </div>
                        </v-col>

                        <v-col cols="12" md="6">
                          <div class="text-center mb-2">
                            <div class="text-caption text-grey font-weight-bold">HASTA</div>
                            <div class="text-h6 font-weight-bold text-green-darken-2">
                              {{ formatFechaHoraCompleta(form.fecha_fin, form.hora_fin) }}
                            </div>
                          </div>
                        </v-col>
                      </v-row>
                    </div>

                    <div class="text-center mb-6">
                      <v-card color="blue-darken-2" dark class="py-5 mb-3" elevation="4">
                        <div class="text-h2 font-weight-bold">{{ horasTranscurridas }}</div>
                        <div class="text-h6">Horas transcurridas en total</div>
                      </v-card>

                      <div v-if="horasTranscurridas >= 24" class="mb-2">
                        <v-chip color="info" variant="tonal">
                          <v-icon left>mdi-calendar-range</v-icon>
                          Equivale a {{ Math.floor(horasTranscurridas / 24) }} días
                          y {{ (horasTranscurridas % 24).toFixed(1) }} horas
                        </v-chip>
                      </div>

                      <div class="text-caption text-grey">
                        (Período total calculado automáticamente)
                      </div>
                    </div>

                    <v-divider class="my-6"></v-divider>

                    <div class="mb-4">
                      <div class="text-h5 font-weight-bold mb-2">Horas reales trabajadas</div>
                      <div class="text-body-1 text-grey mb-4">
                        ¿Cuántas horas efectivamente trabajaste en este período?
                      </div>

                      <v-row>
                        <v-col cols="12" md="8">
                          <v-text-field 
                            v-model="form.horas_reales" 
                            label="Horas reales trabajadas" 
                            type="number"
                            step="0.5" 
                            required 
                            prepend-icon="mdi-clock-check" 
                            :rules="[
                              v => !!v || 'Ingresa las horas reales',
                              v => v > 0 || 'Debe ser mayor a 0',
                              v => v <= horasTranscurridas || `Máximo ${horasTranscurridas} horas`
                            ]" 
                            :max="horasTranscurridas" 
                            variant="outlined" 
                            color="primary" 
                            class="mb-2"
                          >
                            <template v-slot:append>
                              <span class="text-caption text-grey ml-2">
                                Máx: {{ horasTranscurridas }}h
                              </span>
                            </template>
                          </v-text-field>

                          <div class="ml-1">
                            <div class="text-caption text-grey mb-1">
                              <v-icon small color="blue" class="mr-1">mdi-information</v-icon>
                              Ejemplo: Trabajaste 8 horas de las {{ horasTranscurridas }} que transcurrieron
                            </div>

                            <div class="text-caption text-grey">
                              <v-icon small color="info" class="mr-1">mdi-information</v-icon>
                              Debes ingresar las horas que realmente trabajaste durante este período
                            </div>
                          </div>

                          <div v-if="form.horas_reales" class="mt-4">
                            <div class="text-caption mb-2">
                              <v-icon small color="green" class="mr-1">mdi-check-circle</v-icon>
                              <span v-if="Number(form.horas_reales) === horasTranscurridas">
                                Trabajaste todas las horas del período
                              </span>
                              <span v-else>
                                Trabajaste {{ form.horas_reales }} de {{ horasTranscurridas }} horas
                                ({{ ((Number(form.horas_reales) / horasTranscurridas) * 100).toFixed(1) }}%)
                              </span>
                            </div>

                            <v-progress-linear 
                              :model-value="(Number(form.horas_reales) / horasTranscurridas) * 100"
                              color="green" 
                              height="10" 
                              rounded
                            ></v-progress-linear>
                          </div>
                        </v-col>
                      </v-row>
                    </div>
                  </v-card-text>
                </v-card>
              </v-col>
            </v-row>

            <!-- TÍTULO DE LA ACTIVIDAD - DESPUÉS DEL CALENDARIO -->
            <v-row class="mb-4">
              <v-col cols="12">
                <v-text-field
                  v-model="form.titulo_actividad"
                  label="Título de la actividad *"
                  placeholder="Ej: Desarrollo de módulo X, Reunión con cliente, etc."
                  prepend-icon="mdi-format-title"
                  variant="outlined"
                  :rules="[v => !!v || 'El título es requerido']"
                  required
                  counter="100"
                  maxlength="100"
                ></v-text-field>
                <div class="text-caption text-grey mt-1">
                  <v-icon small color="info">mdi-information</v-icon>
                  Describe brevemente la actividad realizada
                </div>
              </v-col>
            </v-row>

            <!-- SELECT DE DESCRIPCIÓN (ANTES ERA MOTIVO) -->
            <v-row class="mb-6">
              <v-col cols="12">
                <v-select 
                  v-model="form.descripcion_seleccionada" 
                  label="Descripción de la actividad *" 
                  :items="descripcionOptions" 
                  required
                  prepend-icon="mdi-format-list-bulleted"
                  :rules="[v => !!v || 'Debes seleccionar una descripción']"
                  variant="outlined"
                  @update:model-value="handleDescripcionChange"
                ></v-select>
              </v-col>
            </v-row>

            <!-- CAMPO PARA DESCRIPCIÓN PERSONALIZADA (CUANDO SELECCIONA "OTROS") -->
            <v-row v-if="form.descripcion_seleccionada === 'otros'" class="mb-6">
              <v-col cols="12">
                <v-textarea
                  v-model="form.descripcion_personalizada"
                  label="Especifica la descripción *"
                  placeholder="Describe la actividad realizada (máximo 200 caracteres)"
                  prepend-icon="mdi-text"
                  variant="outlined"
                  :rules="[
                    v => !!v || 'Debes especificar la descripción',
                    v => v.length <= 200 || 'Máximo 200 caracteres'
                  ]"
                  counter="200"
                  maxlength="200"
                  required
                  rows="3"
                  auto-grow
                ></v-textarea>
              </v-col>
            </v-row>

            <!-- EVIDENCIA OPCIONAL -->
            <v-card variant="outlined" class="mb-6">
              <v-card-title class="text-subtitle-1 bg-indigo-lighten-5">
                <v-icon left color="indigo">mdi-camera</v-icon>
                Evidencia (opcional)
              </v-card-title>

              <v-card-text>
                <div class="mb-4">
                  <v-card variant="outlined" @click="abrirSelectorArchivos" class="mb-2" style="cursor: pointer;">
                    <v-card-text class="text-center py-4">
                      <v-icon size="48" :color="archivoSeleccionado ? 'success' : 'grey'" class="mb-2">
                        {{ archivoSeleccionado ? 'mdi-check-circle' : 'mdi-cloud-upload' }}
                      </v-icon>

                      <p v-if="!archivoSeleccionado" class="mb-0">
                        Haz clic para seleccionar un archivo
                      </p>
                      <p v-else class="mb-0 text-success">
                        ¡Archivo seleccionado!
                      </p>

                      <p class="text-caption text-grey mt-1 mb-0">
                        {{ archivoSeleccionado ? archivoSeleccionado.name : 'Formatos: JPG, PNG, PDF (Máx. 5MB)' }}
                      </p>
                    </v-card-text>
                  </v-card>

                  <div class="d-flex justify-center" v-if="archivoSeleccionado">
                    <v-btn color="error" size="small" variant="text" @click="eliminarImagen">
                      <v-icon left small>mdi-delete</v-icon>
                      Eliminar archivo
                    </v-btn>
                  </div>

                  <input type="file" ref="fileInput" style="display: none"
                    accept=".jpg,.jpeg,.png,.pdf,.JPG,.JPEG,.PNG,.PDF" @change="handleFileSelect" />

                  <v-img v-if="imagenPrevia && esImagen" :src="imagenPrevia" max-height="200" contain
                    class="mt-2 rounded"></v-img>

                  <v-card v-else-if="archivoSeleccionado && esPDF" variant="outlined" class="mt-2">
                    <v-card-text class="text-center py-4">
                      <v-icon size="48" color="red" class="mb-2">mdi-file-pdf-box</v-icon>
                      <div class="text-subtitle-1">Archivo PDF seleccionado</div>
                      <div class="text-caption text-grey">{{ archivoSeleccionado.name }}</div>
                    </v-card-text>
                  </v-card>
                </div>
              </v-card-text>
            </v-card>

            <div class="text-center">
              <v-btn 
                type="submit" 
                color="primary" 
                size="large" 
                :loading="loading" 
                :disabled="!formValido" 
                class="mr-2"
                prepend-icon="mdi-check" 
                elevation="2"
              >
                Registrar Actividad
              </v-btn>

              <v-btn @click="limpiarFormulario" color="secondary" size="large" :disabled="loading"
                prepend-icon="mdi-close" variant="outlined">
                Limpiar
              </v-btn>
            </div>

            <v-alert v-if="mensaje.texto" :type="mensaje.tipo" class="mt-4" :icon="mensajeIcono" closable
              @click:close="mensaje.texto = ''" variant="tonal">
              {{ mensaje.texto }}
            </v-alert>
          </v-form>
        </v-card>
      </v-col>
    </v-row>
  </v-container>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { useRouter } from 'vue-router'
import authService from '@/modules/auth/services/authService'

const router = useRouter()

const meses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre']
const diasSemana = ['D', 'L', 'M', 'X', 'J', 'V', 'S']

// Opciones para la descripción (antes era motivos)
const descripcionOptions = [
  { title: 'Para no afectar en horario de operación de los usuarios', value: 'no_afectar' },
  { title: 'Ventana mandatoria por instrucción de mi Gerente', value: 'ventana_mandatoria' },
  { title: 'Otros (Especificar)', value: 'otros' }
]

const formRef = ref(null)
const fileInput = ref(null)

const mesActual = ref(new Date().getMonth())
const anoActual = ref(new Date().getFullYear())

const form = ref({
  titulo_actividad: '', // Título independiente
  fecha_inicio: '',
  fecha_fin: '',
  hora_inicio: '',
  hora_fin: '',
  horas_reales: '',
  descripcion_seleccionada: '', // Lo que se selecciona en el select
  descripcion_personalizada: '' // Para cuando selecciona "otros"
})

const loading = ref(false)
const mensaje = ref({ texto: '', tipo: '' })
const archivoSeleccionado = ref(null)
const imagenPrevia = ref(null)

// MEDIAS HORAS (00:30, 01:00, 01:30, etc.)
const horasConMedias = computed(() => {
  const horas = []
  for (let i = 0; i < 24; i++) {
    const hora = i.toString().padStart(2, '0')
    horas.push(`${hora}:00`)
    horas.push(`${hora}:30`)
  }
  return horas
})

const anosDisponibles = computed(() => {
  const hoy = new Date().getFullYear()
  const anos = []
  for (let i = hoy - 1; i <= hoy + 1; i++) {
    anos.push(i)
  }
  return anos
})

// Fecha actual para deshabilitar días anteriores
const hoy = new Date()
hoy.setHours(0, 0, 0, 0)
const hoyStr = hoy.toISOString().split('T')[0]

const diasVisibles = computed(() => {
  const primerDia = new Date(anoActual.value, mesActual.value, 1)
  const ultimoDia = new Date(anoActual.value, mesActual.value + 1, 0)
  const primerDiaDelCalendario = new Date(primerDia)
  primerDiaDelCalendario.setDate(primerDiaDelCalendario.getDate() - primerDia.getDay())

  const dias = []
  let fecha = new Date(primerDiaDelCalendario)

  for (let i = 0; i < 42; i++) {
    const esEsteAno = fecha.getMonth() === mesActual.value
    const fechaStr = fecha.toISOString().split('T')[0]
    
    dias.push({
      numero: fecha.getDate(),
      fecha: fechaStr,
      esEsteAno: esEsteAno,
      deshabilitado: fechaStr < hoyStr
    })
    
    fecha.setDate(fecha.getDate() + 1)
  }

  return dias
})

const esImagen = computed(() => {
  if (!archivoSeleccionado.value) return false
  const tipo = archivoSeleccionado.value.type.toLowerCase()
  return tipo.includes('image/jpeg') || tipo.includes('image/jpg') || tipo.includes('image/png')
})

const esPDF = computed(() => {
  if (!archivoSeleccionado.value) return false
  const tipo = archivoSeleccionado.value.type.toLowerCase()
  const nombre = archivoSeleccionado.value.name.toLowerCase()
  return tipo.includes('application/pdf') || nombre.endsWith('.pdf')
})

const mensajeIcono = computed(() => {
  return mensaje.value.tipo === 'success' ? 'mdi-check-circle' : 
         mensaje.value.tipo === 'error' ? 'mdi-alert-circle' : 
         'mdi-information'
})

const calcularDiasTranscurridos = computed(() => {
  if (!form.value.fecha_inicio || !form.value.fecha_fin) return 0
  const fecha1 = new Date(form.value.fecha_inicio)
  const fecha2 = new Date(form.value.fecha_fin)
  const diferencia = fecha2.getTime() - fecha1.getTime()
  return Math.ceil(diferencia / (1000 * 60 * 60 * 24)) + 1
})

const estaEnRango = (fecha) => {
  if (!form.value.fecha_inicio || !form.value.fecha_fin) return false
  return fecha > form.value.fecha_inicio && fecha < form.value.fecha_fin
}

// Computed para obtener la descripción final según la selección
const descripcionFinal = computed(() => {
  if (form.value.descripcion_seleccionada === 'otros') {
    return form.value.descripcion_personalizada || ''
  } else {
    const opcion = descripcionOptions.find(opt => opt.value === form.value.descripcion_seleccionada)
    return opcion?.title || ''
  }
})

const formValido = computed(() => {
  // Validar título
  if (!form.value.titulo_actividad || form.value.titulo_actividad.trim() === '') {
    return false
  }
  
  // Validar fechas
  if (!form.value.fecha_inicio || !form.value.fecha_fin) {
    return false
  }
  
  // Validar horas
  if (!form.value.hora_inicio || !form.value.hora_fin) {
    return false
  }
  
  // Validar que la hora de fin sea mayor a la de inicio si es el mismo día
  if (form.value.fecha_inicio === form.value.fecha_fin) {
    if (form.value.hora_inicio >= form.value.hora_fin) {
      return false
    }
  }
  
  // Validar horas transcurridas
  if (horasTranscurridas.value <= 0) {
    return false
  }
  
  // Validar horas reales
  if (!form.value.horas_reales && form.value.horas_reales !== 0) {
    return false
  }
  
  const horasRealesNum = Number(form.value.horas_reales)
  if (isNaN(horasRealesNum) || horasRealesNum <= 0) {
    return false
  }
  
  if (horasRealesNum > horasTranscurridas.value) {
    return false
  }

  // Validar descripción seleccionada
  if (!form.value.descripcion_seleccionada) {
    return false
  }
  
  // Validar descripción personalizada para "otros"
  if (form.value.descripcion_seleccionada === 'otros') {
    if (!form.value.descripcion_personalizada || form.value.descripcion_personalizada.trim() === '') {
      return false
    }
    if (form.value.descripcion_personalizada.length > 200) {
      return false
    }
  }
  
  return true
})

const handleDescripcionChange = () => {
  if (form.value.descripcion_seleccionada !== 'otros') {
    form.value.descripcion_personalizada = ''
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

const seleccionarFecha = (fecha) => {
  if (fecha < hoyStr) {
    mensaje.value = {
      texto: 'No puedes seleccionar días anteriores al actual',
      tipo: 'warning'
    }
    return
  }

  if (!form.value.fecha_inicio || (form.value.fecha_inicio && form.value.fecha_fin)) {
    // Primer clic o reinicio
    form.value.fecha_inicio = fecha
    form.value.fecha_fin = ''
    form.value.hora_inicio = ''
    form.value.hora_fin = ''
    form.value.horas_reales = ''
  } else if (fecha < form.value.fecha_inicio) {
    // Si selecciona una fecha anterior a la de inicio, intercambia
    form.value.fecha_fin = form.value.fecha_inicio
    form.value.fecha_inicio = fecha
    form.value.hora_inicio = ''
    form.value.hora_fin = ''
    form.value.horas_reales = ''
  } else if (fecha > form.value.fecha_inicio) {
    // Selecciona fecha de fin
    form.value.fecha_fin = fecha
    form.value.hora_inicio = ''
    form.value.hora_fin = ''
    form.value.horas_reales = ''
  }
}

const abrirSelectorArchivos = () => {
  fileInput.value.click()
}

const handleFileSelect = (event) => {
  const file = event.target.files[0]
  if (file) {
    const formatosPermitidos = ['image/jpeg', 'image/jpg', 'image/png', 'application/pdf']
    const tipoArchivo = file.type.toLowerCase()
    const nombreArchivo = file.name.toLowerCase()
    
    const esFormatoValido = formatosPermitidos.includes(tipoArchivo) || 
                           nombreArchivo.endsWith('.jpg') || 
                           nombreArchivo.endsWith('.jpeg') || 
                           nombreArchivo.endsWith('.png') || 
                           nombreArchivo.endsWith('.pdf')
    
    if (!esFormatoValido) {
      mensaje.value = {
        texto: 'Formato no permitido. Solo se aceptan JPG, PNG y PDF.',
        tipo: 'error'
      }
      return
    }
    
    const maxSizeMB = 5
    const maxSizeBytes = maxSizeMB * 1024 * 1024
    
    if (file.size > maxSizeBytes) {
      mensaje.value = {
        texto: `El archivo es demasiado grande. Máximo ${maxSizeMB}MB.`,
        tipo: 'error'
      }
      return
    }
    
    archivoSeleccionado.value = file
    
    if (esImagen.value) {
      const reader = new FileReader()
      reader.onload = (e) => {
        imagenPrevia.value = e.target.result
      }
      reader.readAsDataURL(file)
    } else {
      imagenPrevia.value = null
    }
  }
}

const eliminarImagen = () => {
  archivoSeleccionado.value = null
  imagenPrevia.value = null
  if (fileInput.value) {
    fileInput.value.value = ''
  }
}

const limpiarFormulario = () => {
  form.value = {
    titulo_actividad: '',
    fecha_inicio: '',
    fecha_fin: '',
    hora_inicio: '',
    hora_fin: '',
    horas_reales: '',
    descripcion_seleccionada: '',
    descripcion_personalizada: ''
  }
  
  eliminarImagen()
  mensaje.value = { texto: '', tipo: '' }
  
  if (formRef.value) {
    formRef.value.reset()
  }
}

const getMexicoTimezone = () => {
  return 'America/Mexico_City'
}

const convertirFechaAString = (fecha) => {
  if (!fecha) return ''
  if (typeof fecha === 'string' && fecha.match(/^\d{4}-\d{2}-\d{2}$/)) {
    return fecha
  }
  return fecha
}

const crearFechaMexico = (fechaStr, horaStr) => {
  const [año, mes, dia] = fechaStr.split('-').map(Number)
  const [horas, minutos] = horaStr.split(':').map(Number)
  
  const fechaLocal = new Date(año, mes - 1, dia, horas, minutos || 0, 0)
  return fechaLocal
}

const horasTranscurridas = computed(() => {
  try {
    if (!form.value.fecha_inicio || !form.value.fecha_fin || !form.value.hora_inicio || !form.value.hora_fin) {
      return 0
    }
    
    const inicio = crearFechaMexico(form.value.fecha_inicio, form.value.hora_inicio)
    const fin = crearFechaMexico(form.value.fecha_fin, form.value.hora_fin)
    
    if (isNaN(inicio.getTime()) || isNaN(fin.getTime())) {
      return 0
    }
    
    if (fin <= inicio) {
      return 0
    }

    const diferenciaMs = fin.getTime() - inicio.getTime()
    const horas = diferenciaMs / (1000 * 60 * 60)
    const horasRedondeadas = Math.round(horas * 2) / 2
    
    return isNaN(horasRedondeadas) ? 0 : horasRedondeadas
    
  } catch (error) {
    console.error('Error calculando horas:', error)
    return 0
  }
})

const formatFechaCorta = (fecha) => {
  if (!fecha) return ''
  const fechaObj = new Date(fecha + 'T00:00:00')
  return fechaObj.toLocaleDateString('es-MX', {
    weekday: 'short',
    day: '2-digit',
    month: 'short',
    year: 'numeric'
  })
}

const formatFechaHoraCompleta = (fecha, hora) => {
  if (!fecha || !hora) return ''
  
  const fechaMexico = crearFechaMexico(fecha, hora)
  
  if (isNaN(fechaMexico.getTime())) {
    return ''
  }
  
  return fechaMexico.toLocaleDateString('es-MX', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    hour12: false
  })
}

const prepararFechaParaBackend = (fecha, hora) => {
  if (!fecha || !hora) return ''
  const fechaMexico = crearFechaMexico(fecha, hora)
  return fechaMexico.toISOString()
}

const registrarActividad = async () => {
  if (!formValido.value) {
    mensaje.value = {
      texto: 'Por favor completa todos los campos correctamente',
      tipo: 'error'
    }
    return
  }

  loading.value = true
  mensaje.value = { texto: '', tipo: '' }

  try {
    const formData = new FormData()
    
    const fechaInicioISO = prepararFechaParaBackend(form.value.fecha_inicio, form.value.hora_inicio)
    const fechaFinISO = prepararFechaParaBackend(form.value.fecha_fin, form.value.hora_fin)
    
    if (!fechaInicioISO || !fechaFinISO) {
      throw new Error('Error al procesar las fechas')
    }
    
    formData.append('fecha', fechaInicioISO.split('T')[0])
    formData.append('fecha_fin', fechaFinISO.split('T')[0])
    formData.append('hora_inicio', form.value.hora_inicio)
    formData.append('hora_fin', form.value.hora_fin)
    
    formData.append('horas_reales', form.value.horas_reales)
    formData.append('total_horas', form.value.horas_reales)
    
    // Título: del campo de texto independiente
    formData.append('titulo_actividad', form.value.titulo_actividad)
    
    // Descripción: según lo seleccionado en el select
    formData.append('descripcion_actividad', descripcionFinal.value)
    
    if (archivoSeleccionado.value) {
      formData.append('evidencia', archivoSeleccionado.value)
    }

    const token = authService.getToken()
    
    const response = await fetch('http://localhost:8000/api/horas-extras', {
      method: 'POST',
      headers: {
        'Authorization': `Bearer ${token}`
      },
      body: formData
    })

    const data = await response.json()

    if (response.ok) {
      mensaje.value = {
        texto: '¡Actividad registrada exitosamente! Redirigiendo al dashboard...',
        tipo: 'success'
      }
      
      setTimeout(() => {
        router.push({ name: 'colaborador-dashboard' })
      }, 500)
      
    } else {
      mensaje.value = {
        texto: data?.message || 'Error al registrar la actividad',
        tipo: 'error'
      }
      loading.value = false
    }
  } catch (error) {
    console.error('Error en registro:', error)
    mensaje.value = {
      texto: 'Error: ' + error.message,
      tipo: 'error'
    }
    loading.value = false
  }
}
</script>

<style scoped>
.v-card {
  border-radius: 12px;
}

.bg-blue-lighten-5 {
  background-color: rgba(33, 150, 243, 0.05);
}

.bg-indigo-lighten-5 {
  background-color: rgba(63, 81, 181, 0.05);
}

.bg-blue-darken-1 {
  background-color: #1976D2 !important;
}

.border-blue {
  border: 2px solid #2196F3 !important;
}

.text-h2 {
  font-size: 3.5rem !important;
  line-height: 1.2;
}

.text-blue-darken-2 {
  color: #1565C0 !important;
}

.text-green-darken-2 {
  color: #2E7D32 !important;
}

.ml-1 {
  margin-left: 4px;
}

.text-grey {
  color: #999;
}

/* Estilos del Calendario Personalizado */
.calendario-container {
  background: white;
  border-radius: 8px;
  padding: 20px;
  border: 1px solid #e0e0e0;
}

.calendario-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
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

.dia:not(.otro-mes):not(.deshabilitado):hover {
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
}

.dia.seleccionado-inicio {
  background-color: #1976D2;
  color: white;
  font-weight: 600;
  border-color: #1565C0;
}

.dia.seleccionado-fin {
  background-color: #4CAF50;
  color: white;
  font-weight: 600;
  border-color: #388E3C;
}

.dia.en-rango {
  background-color: #c8e6c9;
  color: #1B5E20;
}
</style>