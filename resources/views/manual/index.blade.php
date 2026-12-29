@extends('layouts.training')

@section('content')
    <section class="card">
        <span class="pill">Ayuda</span>
        <h2 class="section-title" style="margin-bottom:4px">Manual rápido</h2>
        <p class="muted">Todo lo que necesitás para usar la app y dejarla funcionando en Hostinger sin tocar consola.</p>
        <p style="margin-top:10px"><a class="btn small secondary" href="{{ route('dashboard') }}">Volver al entrenamiento</a></p>
    </section>

    <section class="card">
        <h3>Tu entrenamiento</h3>
        <ul style="margin:8px 0 0 18px; line-height:1.7">
            <li><strong>Entrenar:</strong> elegí la rutina del día, tildá los ejercicios que hiciste, cargá series/reps/peso y tocá <em>Guardar entrenamiento</em>.</li>
            <li><strong>Ejercicios:</strong> tocá un ejercicio para ver cómo hacerlo y cuánto descansar.</li>
            <li><strong>Progresión automática:</strong> los objetivos de reps, peso y flexiones salen del promedio de tus últimas 3 sesiones (redondeado hacia arriba). Si hacés siempre lo mismo, el objetivo se mantiene; si un día hacés una repetición más (o subís 0.5 kg), el siguiente objetivo sube a ese nuevo promedio; si un día rendís menos, el promedio suaviza la caída y no cae al piso.</li>
            <li><strong>Progreso:</strong> ves el historial de sesiones y tus medidas (peso/cintura). Podés bajar todo en <em>Exportar mis datos (JSON)</em>.</li>
            <li><strong>Perfil:</strong> cambiá tu nombre, correo, contraseña, peso, zona horaria y los recordatorios.</li>
        </ul>
    </section>

    <section class="card">
        <h3>Notificaciones</h3>
        <ul style="margin:8px 0 0 18px; line-height:1.7">
            <li>En <strong>Perfil</strong> elegí si querés avisos por <em>push</em> (navegador) y/o por <em>email</em>, y agregá los días y horarios.</li>
            <li>El push en celular funciona mejor instalando la app en la pantalla de inicio (en iPhone requiere iOS 16.4+ y “Agregar a inicio”).</li>
            <li>Los recordatorios los envía el servidor a la hora que configuraste (respetan tu zona horaria).</li>
        </ul>
    </section>

    <section class="card">
        <h3>Panel de administración (solo admin)</h3>
        <p class="muted" style="margin-top:6px">Entrá a <code>/admin</code>. Ahí se configura todo sin tocar código ni el servidor:</p>
        <ul style="margin:8px 0 0 18px; line-height:1.7">
            <li><strong>Configuración:</strong> correo SMTP, claves push (VAPID) y datos de la app. Botones para generar claves VAPID y enviar pruebas.</li>
            <li><strong>Migraciones:</strong> si un deploy trae cambios de base de datos, se aplican con el botón (no hace falta consola).</li>
            <li><strong>Tareas programadas:</strong> ver el scheduler y ejecutar una tarea a mano si hace falta.</li>
            <li><strong>Caché:</strong> limpiar caché si algo quedó “pegado” después de un cambio.</li>
            <li><strong>Usuarios / Ajustes:</strong> gestionar usuarios y ver los ajustes guardados en base.</li>
        </ul>
    </section>

    <section class="card">
        <h3>Hostinger (sin consola)</h3>
        <ul style="margin:8px 0 0 18px; line-height:1.7">
            <li>El sitio se actualiza solo: hacés push a la rama <code>hostinger</code> y el cron de sincronización aplica los cambios.</li>
            <li>El cron <code>schedule:run</code> (cada minuto) es el que dispara los recordatorios.</li>
            <li>Si una actualización trae “migraciones pendientes”, entrá a <strong>/admin → Migraciones</strong> y tocá el botón.</li>
            <li>Si algo raro queda cacheado, usá <strong>/admin → Caché</strong>.</li>
        </ul>
        <p class="muted" style="margin-top:10px">Detalle técnico completo en <code>docs/deploy-git-hostinger.md</code> del proyecto.</p>
    </section>
@endsection
