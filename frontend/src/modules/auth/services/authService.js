const API_URL = 'http://127.0.0.1:8000/api' 

const handleError = (error, context = '') => {
  if (process.env.NODE_ENV === 'development') {
    console.error(`Error ${context}:`, error)
  }
  throw error
}

const getAuthHeaders = () => {
  const token = localStorage.getItem('token')
  return {
    'Authorization': `Bearer ${token}`,
    'Accept': 'application/json',
    'Content-Type': 'application/json'
  }
}

const handleResponse = async (response) => {
  if (response.status === 401) {
    localStorage.removeItem('token')
    localStorage.removeItem('user')
    window.location.href = '/login'
    throw new Error('Sesión expirada')
  }

  if (!response.ok) {
    const errorData = await response.json().catch(() => ({}))
    console.error('Error response:', {
      status: response.status,
      statusText: response.statusText,
      data: errorData
    })
    throw new Error(errorData.message || `Error ${response.status}: ${response.statusText}`)
  }

  return response.json()
}

export default {
  async login(correo, password) {
    try {
      const response = await fetch(`${API_URL}/login`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include',
        body: JSON.stringify({ correo, password })
      })

      const data = await handleResponse(response)

      if (data.token) {
        localStorage.setItem('token', data.token)
      }

      if (data.user) {
        localStorage.setItem('user', JSON.stringify(data.user))
      }

      if (data.auth_type) {
        localStorage.setItem('auth_type', data.auth_type)
      }

      return data
    } catch (error) {
      handleError(error, 'en login')
    }
  },

  getUsuario() {
    const userStr = localStorage.getItem('user')
    return userStr ? JSON.parse(userStr) : null
  },

  getToken() {
    return localStorage.getItem('token')
  },

  async logout() {
    try {
      const token = this.getToken()
      if (token) {
        await fetch(`${API_URL}/logout`, {
          method: 'POST',
          headers: getAuthHeaders()
        })
      }
    } catch (error) {
      // Error silencioso en logout
    } finally {
      localStorage.removeItem('token')
      localStorage.removeItem('user')
    }
  },

  async fetchWithAuth(url, options = {}) {
    try {
      const response = await fetch(`${API_URL}${url}`, {
        ...options,
        headers: {
          ...getAuthHeaders(),
          ...options.headers
        }
      })

      return await handleResponse(response)
    } catch (error) {
      handleError(error, `en fetchWithAuth ${url}`)
    }
  },

  async registrarActividad(actividadData) {
    return await this.fetchWithAuth('/horas-extras', {
      method: 'POST',
      body: JSON.stringify(actividadData)
    })
  },

  async getMisActividades(filtros = {}) {
    const queryParams = new URLSearchParams(filtros).toString()
    const url = `/horas-extras${queryParams ? `?${queryParams}` : ''}`
    return await this.fetchWithAuth(url)
  },

  async getEstadisticas() {
    return await this.fetchWithAuth('/horas-extras/estadisticas')
  },

  async getActividadDetalle(id) {
    return await this.fetchWithAuth(`/horas-extras/${id}`)
  },

  async getPendientesSupervisor() {
    return await this.fetchWithAuth('/supervisor/pendientes')
  },

  async aprobarRechazarSupervisor(id, accion, comentario = '') {
    return await this.fetchWithAuth(`/supervisor/aprobar/${id}`, {
      method: 'POST',
      body: JSON.stringify({ accion, comentario })
    })
  },

  async getPendientesDirector() {
    return await this.fetchWithAuth('/director/pendientes')
  },

  async aprobarRechazarDirector(id, accion, comentario = '') {
    return await this.fetchWithAuth(`/director/aprobar/${id}`, {
      method: 'POST',
      body: JSON.stringify({ accion, comentario })
    })
  },

  async aprobarCompensacionDirector(compensacionId, datos) {
    try {
      const token = this.getToken()
      const response = await fetch(`${API_URL}/compensaciones/${compensacionId}/aprobar-director`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${token}`
        },
        body: JSON.stringify(datos)
      })

      const data = await response.json()
      return data
    } catch (error) {
      console.error('Error aprobando compensación:', error)
      return { success: false, message: 'Error al aprobar compensación' }
    }
  },

  async getEvidencia(id) {
    try {
      const token = this.getToken()
      if (!token) throw new Error('No hay token disponible')

      const response = await fetch(`${API_URL}/horas-extras/${id}/evidencia`, {
        headers: {
          'Authorization': `Bearer ${token}`
        }
      })

      if (!response.ok) {
        throw new Error(`Error ${response.status}: ${response.statusText}`)
      }

      return response.blob()
    } catch (error) {
      handleError(error, 'obteniendo evidencia')
      throw error
    }
  },

  async descargarEvidencia(id) {
    try {
      const token = this.getToken()
      if (!token) throw new Error('No hay token disponible')

      const response = await fetch(`${API_URL}/horas-extras/${id}/evidencia-descargar`, {
        headers: {
          'Authorization': `Bearer ${token}`
        }
      })

      if (!response.ok) {
        throw new Error(`Error ${response.status}: ${response.statusText}`)
      }

      const blob = await response.blob()
      return blob
    } catch (error) {
      handleError(error, 'descargando evidencia')
      throw error
    }
  },

  async getHistorialSupervisor(params = {}) {
    const queryParams = new URLSearchParams(params).toString()
    const url = `/historial/supervisor${queryParams ? `?${queryParams}` : ''}`
    return await this.fetchWithAuth(url)
  },

  async getHistorialDirector(params = {}) {
    const queryParams = new URLSearchParams(params).toString()
    const url = `/historial/director${queryParams ? `?${queryParams}` : ''}`
    return await this.fetchWithAuth(url)
  },

  async getHistorialColaborador(params = {}) {
    const queryParams = new URLSearchParams(params).toString()
    const url = `/historial/colaborador${queryParams ? `?${queryParams}` : ''}`
    return await this.fetchWithAuth(url)
  },

  async getHistorialCombinado(filtros = {}) {
    const queryParams = new URLSearchParams(filtros).toString()
    const url = `/historial-combinado${queryParams ? `?${queryParams}` : ''}`
    return await this.fetchWithAuth(url)
  },

  async getHorasDisponiblesCompensacion() {
    return await this.fetchWithAuth('/horas-disponibles')
  },

  async getMisHorasExtrasEstado() {
    return await this.fetchWithAuth('/mis-horas-extras-estado')
  },

  async solicitarCompensacion(datos) {
    console.log('Enviando solicitud de compensación:', datos)

    try {
      const response = await this.fetchWithAuth('/compensaciones', {
        method: 'POST',
        body: JSON.stringify(datos)
      })

      console.log('Respuesta del servidor:', response)
      return response

    } catch (error) {
      console.error('Error en solicitarCompensacion:', error)
      throw error
    }
  },

  async getMisCompensaciones(params = {}) {
    const queryParams = new URLSearchParams(params).toString()
    const url = `/mis-compensaciones${queryParams ? `?${queryParams}` : ''}`
    return await this.fetchWithAuth(url)
  },

  async marcarCompensacionUtilizada(id) {
    return await this.fetchWithAuth(`/compensaciones/${id}/utilizar`, {
      method: 'POST'
    })
  },

  async getCompensacionesPendientesSupervisor() {
    return await this.fetchWithAuth('/compensaciones/pendientes-supervisor')
  },

  async getCompensacionesPendientesDirector() {
    return await this.fetchWithAuth('/compensaciones/pendientes-director')
  },

  async getCompensacionDetalle(id) {
    try {
      return await this.fetchWithAuth(`/compensaciones/${id}`)
    } catch (error) {
      return { success: false, message: 'Error al cargar la compensación' }
    }
  },



  async aprobarRechazarCompensacion(id, data) {
    try {
      return await this.fetchWithAuth(`/compensaciones/${id}/aprobar-supervisor`, {
        method: 'POST',
        body: JSON.stringify(data)
      })
    } catch (error) {
      return { success: false, message: 'Error al procesar la acción' }
    }
  },

  async liberarHorasExtrasNoUtilizadas(compensacionId, datos) {
    try {
      const token = this.getToken()
      const response = await fetch(`${API_URL}/compensaciones/${compensacionId}/liberar-horas`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${token}`
        },
        body: JSON.stringify(datos)
      })

      const data = await response.json()
      return data
    } catch (error) {
      console.error('Error liberando horas:', error)
      return { success: false, message: 'Error al liberar horas extras' }
    }
  }
}