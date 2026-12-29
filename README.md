# Mi Entrenamiento 💪

**Tu plan de entrenamiento en casa, siempre en el bolsillo.**

Mi Entrenamiento es una app web instalable (PWA) pensada para entrenar con mancuernas y flexiones sin perder el hilo: te dice qué hacer cada día, registra lo que hiciste, ajusta los objetivos solo y te avisa cuándo entrenar. Se usa desde el celular o desde cualquier navegador, y tus datos quedan guardados en tu cuenta.

Ideal para planes caseros con rutinas simples, progreso real y sin depender de cuadernos ni planillas.

---

## ¿Qué podés hacer?

- **Entrenar sin pensar de más**: rutinas para Lunes, Miércoles y Viernes, con flexiones, mancuernas, descansos y explicación de cada ejercicio.
- **Registrar tu entrenamiento real**: series, repeticiones y peso. Si un día hacés más o menos, la app lo entiende y **adapta el próximo objetivo con el promedio de tus últimas 3 sesiones**.
- **Progresión automática**: si hacés siempre lo mismo, el objetivo se mantiene; cuando tu promedio alcanza el medio punto, sube solo (ej. 10,5 → 11). Un día flojo no te tira el objetivo al piso.
- **Ver tu progreso**: historial de sesiones, medidas corporales (peso y cintura) y exportación de todos tus datos en JSON.
- **Biblioteca de ejercicios**: cómo hacer cada movimiento y qué cuidar, con explicaciones claras.
- **Recordatorios a tu manera**: elegís días y horarios, y recibís avisos por **push** en el celular y/o por **correo electrónico**.
- **Instalala como app**: agregala a la pantalla de inicio en Android o iPhone y abrila como cualquier otra aplicación.
- **Multiusuario**: cada persona tiene su cuenta, su progreso y sus preferencias de notificaciones.

---

## ¿Por qué te va a gustar?

- **Simple de usar**: una sola pantalla con cuatro pestañas claras: Entrenar, Ejercicios, Progreso y Perfil.
- **Se adapta a vos**: no inventa objetivos, aprende de lo que realmente hiciste.
- **No te deja solo**: recordatorios por push y mail, y una biblioteca con técnica y cuidados.
- **Tus datos son tuyos**: podés descargarlos completos en cualquier momento.
- **Sin instalar nada raro**: funciona en el navegador y también como app instalada.

---

## ¿Cómo se ve?

- **Entrenar**: elegís el día, ves tu objetivo sugerido y cargás series, reps y peso.
- **Ejercicios**: consultás cómo hacer cada movimiento y qué errores evitar.
- **Progreso**: revisás tu historial, cargás tus medidas y exportás tus datos.
- **Perfil**: editás tus datos, contraseña, zona horaria y recordatorios.

Dentro de la app tenés el **Manual de uso** en `/manual`.

---

## Panel de administración

La app incluye un panel privado para administrarla sin tocar código ni archivos del servidor:

- Configurar **correo SMTP** y enviar un mail de prueba.
- Configurar **notificaciones push** (generar claves VAPID y probar un envío).
- Editar mensajes, nombre de la app y ajustes generales.
- Gestionar usuarios.
- Ejecutar migraciones de base de datos, limpiar caché y revisar o lanzar tareas programadas.

Todo se configura desde `/admin`, sin necesidad de consola en el servidor.

---

## Instalar en Hostinger

Sí, está pensada para subirla con **Hostinger sin SSH ni terminal**: se publica con Git y se mantiene sola con dos tareas cron.

👉 **[Guía paso a paso para instalarla en Hostinger](docs/INSTALACION-HOSTINGER.md)**

Ahí vas a encontrar desde cómo crear la base de datos hasta cómo configurar el correo, las push y el primer usuario administrador.

---

## Documentación

- [Instalación en Hostinger paso a paso (sin SSH)](docs/INSTALACION-HOSTINGER.md)
- [Desarrollo local, tests y estructura del proyecto](docs/DESARROLLO-LOCAL.md)
- [Deploy automático en Hostinger: detalle técnico](docs/deploy-git-hostinger.md)
- [Versiones de Laravel y PHP en Hostinger](docs/VERSIONES-LARAVEL-HOSTINGER.md)

---

**Versión actual:** `v0.1.0` — primera versión funcional.
