Gestor de horas extras

Creado para llevar un control de las horas extras que tiene el personal, teniendo un procesos de pasos para la validacion de horas extras, empezando por el rol de empleado, que puede solicitar horas extras, teniendo
un intermediario que es supervisor, quien aprueba o rechaza la solicitud de manera previa, siguiendo con el rol de director, quien es el encargado de aprobar o rechazar directamente la solicitud de horas extras

Para poder probar el proyecto, es necesario tener configurado el entorno con PHP Laravel v.12 y Vue v.3, y tener 2 terminales abiertas, 1 para backend y 1 para frontend, ademas de tener la Base de Datos en phpMyAdmin con XAMPP.


Paso para activar el backend:
> composer require laravel/sanctum
------------------------------------
> php artisan server

Paso para activar el frontend:
> npm install vuetify@latest --force
------------------------------------
> npm run dev
