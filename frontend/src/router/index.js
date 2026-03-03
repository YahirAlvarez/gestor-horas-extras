// router/index.js
import { createRouter, createWebHistory } from 'vue-router'

// Login
import Login from '../modules/auth/views/LoginView.vue'

// Layouts
import ColaboradorLayout from '../layouts/ColaboradorLayout.vue'
import SupervisorLayout from '../layouts/SupervisorLayout.vue'
import DirectorLayout from '../layouts/DirectorLayout.vue'

// Views Colaborador
import DashboardColaborador from '../modules/colaborador/views/DashboardView.vue'
import RegistroActividadColab from '../modules/colaborador/views/RegistroActividadView.vue'
import RegistrarCompensacionColab from '../modules/colaborador/views/RegistrarCompensacionView.vue'
import HistorialColab from '../modules/colaborador/views/HistorialView.vue'
import DetallesHoraColab from '../modules/colaborador/views/DetallesHoraView.vue'
import DetallesCompensacionColaborador from '../modules/colaborador/views/DetallesCompensacionView.vue'

// Views Supervisor
import DashboardSupervisor from '../modules/supervisor/views/DashboardView.vue'
import RegistrosEquipo from '../modules/supervisor/views/RegistrosEquipoView.vue'
import AprobarHoras from '../modules/supervisor/views/AprobarHorasView.vue'
import RegistroActividadSupervisor from '../modules/supervisor/views/RegistrarActividadView.vue'
import RegistrarCompensacionSupervisor from '../modules/supervisor/views/RegistrarCompensacionView.vue'
import HistorialSupervisor from '../modules/supervisor/views/HistorialView.vue'
import DetallesHoraSupervisor from '../modules/supervisor/views/DetallesHoraView.vue'
import DetallesCompensacionSupervisor from '../modules/supervisor/views/DetallesCompensacionView.vue'

// Views Director
import DashboardDirector from '../modules/director/views/DashboardView.vue'
import AprobarHorasDirector from '../modules/director/views/AprobarHorasView.vue'
import DetallesHoraDirector from '../modules/director/views/DetallesHoraView.vue'
import HistorialDirector from '../modules/director/views/HistorialView.vue'
import DetallesCompensacionDirector from '../modules/director/views/DetallesCompensacionView.vue'
import GestionDirector from '../modules/director/views/RegistroEquipoView.vue'


const routes = [
  {
    path: '/',
    redirect: '/login'
  },

  {
    path: '/login',
    name: 'login',
    component: Login
  },

  // RUTAS COLABORADOR
  {
    path: '/colaborador',
    component: ColaboradorLayout,
    meta: { requiresAuth: true, allowedRoles: ['colaborador'] },
    children: [
      {
        path: '',
        name: 'colaborador-dashboard',
        component: DashboardColaborador
      },
      {
        path: 'registrar-actividad',
        name: 'colaborador-registrar-actividad',
        component: RegistroActividadColab
      },
      {
        path: 'registrar-compensacion',
        name: 'colaborador-registrar-compensacion',
        component: RegistrarCompensacionColab
      },
      {
        path: 'historial',
        name: 'colaborador-historial',
        component: HistorialColab
      },
      {
        path: 'detalles/:id',
        name: 'colaborador-detalles',
        component: DetallesHoraColab,
        props: true
      },
      {
        path: 'detalles-compensacion/:id',
        name: 'colaborador-detalles-compensacion',
        component: DetallesCompensacionColaborador,
        meta: { requiresAuth: true, role: 'Colaborador' }
      }
    ]
  },
  // RUTAS SUPERVISOR
  {
    path: '/supervisor',
    component: SupervisorLayout,
    meta: { requiresAuth: true, allowedRoles: ['supervisor'] },
    children: [
      {
        path: '',
        name: 'supervisor-dashboard',
        component: DashboardSupervisor
      },

      {
        path: 'registros-equipo',
        name: 'supervisor-registros-equipo',
        component: RegistrosEquipo
      },

      {
        path: 'aprobar-horas',
        name: 'supervisor-aprobar-horas',
        component: AprobarHoras
      },

      {
        path: 'registrar-actividad',
        name: 'supervisor-registrar-actividad',
        component: RegistroActividadSupervisor
      },

      {
        path: 'registrar-compensacion',
        name: 'supervisor-registrar-compensacion',
        component: RegistrarCompensacionSupervisor
      },

      {
        path: 'historial',
        name: 'supervisor-historial',
        component: HistorialSupervisor
      },
      {
        path: 'detalles/:id',
        name: 'supervisor-detalles',
        component: DetallesHoraSupervisor,
        props: true
      },
      {
        path: 'compensacion/:id',
        name: 'supervisor-detalles-compensacion',
        component: DetallesCompensacionSupervisor,
        props: true,
        meta: { requiresAuth: true, role: 'Supervisor' }
      }
    ]
  },
  // RUTAS DIRECTOR
  {
    path: '/director',
    component: DirectorLayout,
    meta: { requiresAuth: true, allowedRoles: ['director'] },
    children: [
      {
        path: '',
        name: 'director-dashboard',
        component: DashboardDirector
      },
      {
        path: 'gestion-equipo',
        name: 'director-gestion-equipo',
        component: GestionDirector
      },
      {
        path: 'aprobar-horas',
        name: 'director-aprobar-horas',
        component: AprobarHorasDirector
      },
      {
        path: 'historial',
        name: 'director-historial',
        component: HistorialDirector
      },
      {
        path: 'detalles/:id',
        name: 'director-detalles',
        component: DetallesHoraDirector,
        props: true
      },
      {
        path: 'detalles-compensacion/:id',
        name: 'director-detalles-compensacion',
        component: DetallesCompensacionDirector,
        props: true
      }
    ]
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/login'
  }
]

const router = createRouter({
  history: createWebHistory(),
  routes
})

router.beforeEach((to, from, next) => {
  const usuario = JSON.parse(localStorage.getItem('user') || 'null')

  if (!to.meta?.requiresAuth) {
    next()
    return
  }

  if (!usuario) {
    next('/login')
    return
  }

  const allowedRoles = to.meta.allowedRoles || []
  const userRole = usuario.rol?.toLowerCase()

  if (allowedRoles.length > 0 && !allowedRoles.includes(userRole)) {
    switch (userRole) {
      case 'director':
        next('/director')
        break
      case 'supervisor':
        next('/supervisor')
        break
      case 'colaborador':
      default:
        next('/colaborador')
        break
    }
    return
  }

  next()
})

export default router