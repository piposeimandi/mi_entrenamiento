@extends('layouts.training')

@section('content')
    <nav>
        <button type="button" class="tab {{ $activeTab === 'hoy' ? 'active' : '' }}" data-tab="hoy">Entrenar</button>
        <button type="button" class="tab {{ $activeTab === 'biblioteca' ? 'active' : '' }}" data-tab="biblioteca">Ejercicios</button>
        <button type="button" class="tab {{ $activeTab === 'historial' ? 'active' : '' }}" data-tab="historial">Progreso</button>
        <button type="button" class="tab {{ $activeTab === 'perfil' ? 'active' : '' }}" data-tab="perfil">Perfil</button>
    </nav>

    {{-- ==================== ENTRENAR ==================== --}}
    <section id="hoy" class="{{ $activeTab !== 'hoy' ? 'hidden' : '' }}">
        <div class="row" style="margin-bottom:10px">
            <div>
                <div class="muted">PLAN SEMANAL · FLEXIONES + COMPLEMENTOS</div>
                <h2 id="routineTitle" style="margin-bottom:0">Lunes · Piernas</h2>
            </div>
            <select id="routineSelect" style="width:145px" aria-label="Elegir día de rutina">
                @foreach ($routines as $day => $keys)
                    <option value="{{ $day }}">{{ $day }}</option>
                @endforeach
            </select>
        </div>

        <div class="card">
            <div class="row"><strong>Antes de empezar</strong><span class="pill">30–40 min</span></div>
            <p class="muted">Tus objetivos salen del promedio de tus últimas 3 sesiones (redondeado al más cercano): si hacés siempre lo mismo, se mantienen; recién suben cuando el promedio alcanza el medio punto (ej. 10,5 sube a 11); si un día rendís menos, no caen al piso. Hacé 5 minutos de movilidad suave y descansá según lo indicado. No entrenes con dolor.</p>
        </div>

        <form method="POST" action="{{ route('workouts.store') }}" id="workoutForm">
            @csrf
            <input type="hidden" name="routine" id="routineInput" value="{{ old('routine', 'Lunes') }}">

            @foreach ($routines as $day => $keys)
                @php $p = $pushupPlan[$day]; @endphp
                <div class="day-panel {{ $day !== old('routine', 'Lunes') ? 'hidden' : '' }}" data-day="{{ $day }}">
                    <div class="card">
                        <div class="row"><h3>Tu programa de flexiones</h3><span class="pill">Promedio 3 sesiones</span></div>
                        <p class="muted">{{ $p['label'] }} · Flexiones tradicionales · Descanso entre series: {{ $p['rest'] }}</p>
                        <div class="grid">
                            @foreach (($progression['pushups'][$day] ?? $p['reps']) as $i => $reps)
                                <div>
                                    <label for="push-{{ $day }}-{{ $i }}">Serie {{ $i + 1 }} · objetivo {{ $reps }}</label>
                                    <input type="number" min="0" max="100" name="pushups[{{ $i }}]" id="push-{{ $day }}-{{ $i }}" value="{{ old("pushups.$i", $reps) }}" data-orig="{{ $reps }}">
                                </div>
                            @endforeach
                        </div>
                        <p class="muted">Registrá las repeticiones reales. El próximo objetivo es el promedio de tus últimas 3 sesiones (redondeado al más cercano).</p>
                    </div>

                    @foreach ($keys as $key)
                        @php $e = $exercises[$key]; $advice = $progression['exercises'][$key] ?? null; @endphp
                        <div class="card">
                            <div class="exercise">
                                <div class="art">@include('partials.exercise-icon')</div>
                                <div>
                                    <h3>{{ $e['name'] }}</h3>
                                    <div class="muted">{{ $e['muscles'] }}</div>
                                    <div class="muted">{{ $e['sets'] }} series · {{ $e['reps'] }} reps · {{ $e['rest'] }}s descanso</div>
                                </div>
                            </div>
                            @if ($advice)
                                <div class="muted" style="margin-top:8px">
                                    <strong style="color:var(--ink)">Objetivo sugerido:</strong>
                                    {{ $advice['reps'] }} reps por serie · {{ $advice['sets'] }} series
                                    @if ($advice['weight_kg'] !== null)
                                        · {{ number_format($advice['weight_kg'], 1, ',', '') }} kg
                                    @endif
                                    <span class="pill" style="margin-left:4px">{{ $advice['has_history'] ? 'promedio 3 sesiones' : 'plan inicial' }}</span>
                                </div>
                            @endif
                            <div class="grid">
                                <div>
                                    <label for="w-{{ $day }}-{{ $key }}">Peso total (kg)</label>
                                    <input type="number" step="0.5" min="0" max="500" name="exercises[{{ $key }}][weight_kg]" id="w-{{ $day }}-{{ $key }}" placeholder="Ej. 4" value="{{ old("exercises.$key.weight_kg", $advice['weight_kg'] ?? '') }}">
                                </div>
                                <div>
                                    <label for="r-{{ $day }}-{{ $key }}">Reps por serie</label>
                                    <input type="number" min="0" max="200" name="exercises[{{ $key }}][reps]" id="r-{{ $day }}-{{ $key }}" placeholder="Ej. 12" value="{{ old("exercises.$key.reps", $advice['reps'] ?? '') }}">
                                </div>
                                <div>
                                    <label for="s-{{ $day }}-{{ $key }}">Series completadas</label>
                                    <select name="exercises[{{ $key }}][sets_completed]" id="s-{{ $day }}-{{ $key }}">
                                        @for ($s = 0; $s <= $e['sets']; $s++)
                                            <option value="{{ $s }}" @selected(old("exercises.$key.sets_completed", 0) == $s)>{{ $s }}</option>
                                        @endfor
                                    </select>
                                </div>
                            </div>
                            <div class="muted" style="margin-top:8px">Carga orientativa: {{ $e['weight'] }}</div>
                            <button type="button" class="btn secondary" data-detail="{{ $key }}">Ver explicación</button>
                        </div>
                    @endforeach
                </div>
            @endforeach

            <div class="card">
                <h3>Cómo te sentiste</h3>
                <label for="sessionNotes">Molestias o comentarios (opcional)</label>
                <textarea name="notes" id="sessionNotes" placeholder="Ej.: todo bien; sentí tensión en la espalda...">{{ old('notes') }}</textarea>
                <button class="btn" type="submit">Guardar entrenamiento</button>
            </div>
        </form>
    </section>

    {{-- ==================== BIBLIOTECA ==================== --}}
    <section id="biblioteca" class="{{ $activeTab !== 'biblioteca' ? 'hidden' : '' }}">
        <h2>Biblioteca de ejercicios</h2>
        <p class="muted">Elegí un ejercicio para consultar cómo hacerlo y qué cuidar.</p>
        <div class="cards">
            @foreach ($libraryKeys as $key)
                @php $e = $exercises[$key]; @endphp
                <div class="card">
                    <div class="exercise">
                        <div class="art">@include('partials.exercise-icon')</div>
                        <div>
                            <h3>{{ $e['name'] }}</h3>
                            <div class="muted">{{ $e['muscles'] }}</div>
                            <span class="pill">Ver instrucciones</span>
                        </div>
                    </div>
                    <button type="button" class="btn secondary" data-detail="{{ $key }}">Cómo hacerlo</button>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ==================== PROGRESO ==================== --}}
    <section id="historial" class="{{ $activeTab !== 'historial' ? 'hidden' : '' }}">
        <h2>Tu progreso</h2>
        <div class="grid">
            <div class="stat"><span class="muted">Sesiones guardadas</span><strong>{{ $sessions->count() }}</strong></div>
            <div class="stat">
                <span class="muted">Último entrenamiento</span>
                <strong style="font-size:15px">{{ $sessions->first()?->performed_at->format('d/m/Y') ?? '—' }}</strong>
            </div>
        </div>
        @if ($user->weight_kg)
            <div class="card">
                <div class="row">
                    <div>
                        <div class="muted">Peso actual registrado</div>
                        <strong style="font-size:22px">{{ number_format((float) $user->weight_kg, 1, ',', '') }} kg</strong>
                    </div>
                    <span class="pill">Actualizado</span>
                </div>
            </div>
        @endif

        <div class="card">
            <h3>Historial</h3>
            @forelse ($sessions as $s)
                <div class="history-item">
                    <b>Rutina {{ $s->routine }}</b> · <span class="muted">{{ $s->performed_at->format('d/m/Y H:i') }}</span>
                    <div class="muted">
                        @foreach ($s->entries as $item)
                            <div style="margin-top:3px">
                                <strong style="color:var(--ink)">{{ $item->exercise_name }}</strong>:
                                @php $repsText = is_array($item->reps) ? implode(' - ', $item->reps) : $item->reps; @endphp
                                {{ $item->sets_completed }} series
                                @if (! is_null($repsText) && $repsText !== ''), reps {{ $repsText }} @endif
                                @if (!is_null($item->weight_kg)), {{ (float) $item->weight_kg }} kg @endif
                            </div>
                        @endforeach
                    </div>
                    @if ($s->notes)
                        <div style="margin-top:6px">📝 {{ $s->notes }}</div>
                    @endif
                </div>
            @empty
                <div class="muted">Todavía no hay sesiones guardadas.</div>
            @endforelse
        </div>

        <div class="card">
            <h3>Medidas corporales (opcional)</h3>
            <form method="POST" action="{{ route('metrics.store') }}">
                @csrf
                <div class="grid">
                    <div>
                        <label for="weight">Peso (kg)</label>
                        <input id="weight" name="weight_kg" type="number" step="0.1" min="20" max="500" value="{{ old('weight_kg') }}" placeholder="Ej. 65">
                    </div>
                    <div>
                        <label for="waist">Cintura (cm)</label>
                        <input id="waist" name="waist_cm" type="number" step="0.1" min="30" max="300" value="{{ old('waist_cm') }}" placeholder="Ej. 84">
                    </div>
                </div>
                <button class="btn" type="submit">Guardar medidas</button>
            </form>

            @if ($metrics->isNotEmpty())
                <h3 style="margin-top:16px">Últimas medidas</h3>
                @foreach ($metrics->take(8) as $m)
                    <div class="muted" style="padding:4px 0;border-bottom:1px solid var(--line)">
                        {{ $m->measured_at->format('d/m/Y') }} ·
                        @if ($m->weight_kg) {{ (float) $m->weight_kg }} kg @endif
                        @if ($m->waist_cm) · cintura {{ (float) $m->waist_cm }} cm @endif
                    </div>
                @endforeach
            @endif
        </div>

        <a class="btn secondary" href="{{ route('workouts.export') }}" style="text-decoration:none">Exportar mis datos (JSON)</a>
    </section>

    {{-- ==================== PERFIL ==================== --}}
    <section id="perfil" class="{{ $activeTab !== 'perfil' ? 'hidden' : '' }}">
        <h2>Tu perfil</h2>

        <div class="card">
            <h3>Datos personales</h3>
            <form method="POST" action="{{ route('profile.update') }}">
                @csrf
                @method('PATCH')
                <label for="p-name">Nombre</label>
                <input id="p-name" name="name" type="text" value="{{ old('name', $user->name) }}" required>
                <label for="p-email">Correo electrónico</label>
                <input id="p-email" name="email" type="email" value="{{ old('email', $user->email) }}" required>
                <div class="grid">
                    <div>
                        <label for="p-weight">Peso actual (kg)</label>
                        <input id="p-weight" name="weight_kg" type="number" step="0.1" min="20" max="500" value="{{ old('weight_kg', $user->weight_kg) }}">
                    </div>
                    <div>
                        <label for="p-tz">Zona horaria</label>
                        <select id="p-tz" name="timezone">
                            @foreach (['America/Argentina/Buenos_Aires' => 'Argentina (Buenos Aires)', 'America/Montevideo' => 'Uruguay (Montevideo)', 'America/Santiago' => 'Chile (Santiago)', 'America/Bogota' => 'Colombia (Bogotá)', 'America/Lima' => 'Perú (Lima)', 'America/Mexico_City' => 'México (CDMX)', 'Europe/Madrid' => 'España (Madrid)', 'UTC' => 'UTC'] as $tz => $label)
                                <option value="{{ $tz }}" @selected(old('timezone', $user->timezone) === $tz)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <button class="btn" type="submit">Guardar perfil</button>
            </form>
        </div>

        <div class="card">
            <h3>Notificaciones</h3>
            <p class="muted">Vos decidís si querés recibir avisos y cuándo.</p>
            <form method="POST" action="{{ route('notifications.update') }}" id="prefsForm">
                @csrf
                @method('PATCH')
                <div class="check-row">
                    <input type="checkbox" id="pushEnabled" name="push_enabled" value="1" @checked(old('push_enabled', $prefs->push_enabled))>
                    <label for="pushEnabled">Recibir notificaciones push</label>
                </div>
                <div class="check-row">
                    <input type="checkbox" id="emailEnabled" name="email_enabled" value="1" @checked(old('email_enabled', $prefs->email_enabled))>
                    <label for="emailEnabled">Recibir correos de notificaciones</label>
                </div>
                <button class="btn secondary" type="submit">Guardar preferencias</button>
            </form>

            <div style="margin-top:14px;padding-top:14px;border-top:1px solid var(--line)">
                <strong>Dispositivo actual</strong>
                <p class="muted" id="pushStatusText" style="margin:4px 0">Comprobando estado de push...</p>
                <div class="row" style="flex-wrap:wrap">
                    <button type="button" class="btn small secondary" id="enablePushBtn">Activar push en este dispositivo</button>
                    <button type="button" class="btn small secondary" id="disablePushBtn">Quitar push de este dispositivo</button>
                </div>
            </div>
        </div>

        <div class="card">
            <h3>Recordatorios de entrenamiento</h3>
            <p class="muted">Elegí día y horario para recibir un aviso. Se envía por push si tenés push activo, y por correo si tenés activada la opción «Recibir correos de notificaciones». Si apagás ambos interruptores, no se envía nada.</p>

            @forelse ($schedules as $sch)
                <div class="row" style="padding:8px 0;border-bottom:1px solid var(--line)">
                    <div>
                        <strong>{{ ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'][$sch->day_of_week] ?? $sch->day_of_week }}</strong>
                        <span class="muted">a las {{ substr((string) $sch->time_local, 0, 5) }} hs</span>
                    </div>
                    <form method="POST" action="{{ route('notifications.schedules.destroy', $sch) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn small secondary" style="color:#9b1c1c">Quitar</button>
                    </form>
                </div>
            @empty
                <p class="muted">Todavía no agregaste horarios.</p>
            @endforelse

            <form method="POST" action="{{ route('notifications.schedules.store') }}" style="margin-top:12px">
                @csrf
                <div class="grid">
                    <div>
                        <label for="day_of_week">Día</label>
                        <select id="day_of_week" name="day_of_week" required>
                            @foreach ([1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 0 => 'Domingo'] as $num => $lbl)
                                <option value="{{ $num }}">{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="time_local">Hora</label>
                        <input id="time_local" name="time_local" type="time" value="08:00" required>
                    </div>
                </div>
                <button type="submit" class="btn secondary">Agregar recordatorio</button>
            </form>
        </div>

        <div class="card">
            <h3>Cambiar contraseña</h3>
            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                @method('PUT')
                <label for="current_password">Contraseña actual</label>
                <input id="current_password" name="current_password" type="password" required>
                <label for="password">Nueva contraseña</label>
                <input id="password" name="password" type="password" required>
                <label for="password_confirmation">Repetir nueva contraseña</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required>
                <button class="btn secondary" type="submit">Actualizar contraseña</button>
            </form>
        </div>

        <div class="card">
            <h3>Cuenta</h3>
            <div class="row" style="flex-wrap:wrap">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn small secondary">Cerrar sesión</button>
                </form>
                <a class="btn small secondary" href="{{ route('manual.index') }}">Manual</a>
                @if ($user->is_admin)
                    <a class="btn small" href="/admin">Ir al panel admin</a>
                @endif
            </div>

            <hr style="border:0;border-top:1px solid var(--line);margin:16px 0">
            <h3>Eliminar cuenta</h3>
            <p class="muted">Esta acción borra tu cuenta y todo tu historial de forma permanente.</p>
            <form method="POST" action="{{ route('profile.destroy') }}" onsubmit="return confirm('¿Seguro que querés eliminar tu cuenta y todos tus datos? Esta acción no se puede deshacer.')">
                @csrf
                @method('DELETE')
                <label for="del-password">Confirmá con tu contraseña</label>
                <input id="del-password" name="password" type="password" required>
                <button type="submit" class="btn danger">Eliminar mi cuenta</button>
            </form>
        </div>
    </section>
@endsection

@section('scripts')
<script>
    const exercises = {{ \Illuminate\Support\Js::from($exercises) }};
    const pushupPlan = {{ \Illuminate\Support\Js::from($pushupPlan) }};
    const dayLabels = {{ \Illuminate\Support\Js::from($dayLabels) }};
    const vapidPublicKey = {{ \Illuminate\Support\Js::from($pushPublicKey) }};
    const pushPlatformEnabled = @json($pushPlatformEnabled);
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    // Tab navigation
    document.querySelectorAll('.tab').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.tab').forEach(x => x.classList.toggle('active', x === btn));
            ['hoy', 'biblioteca', 'historial', 'perfil'].forEach(id => {
                document.getElementById(id).classList.toggle('hidden', id !== btn.dataset.tab);
            });
            const url = new URL(window.location.href);
            url.searchParams.set('tab', btn.dataset.tab);
            window.history.replaceState({}, '', url);
        });
    });

    // Routine day switcher (disables hidden day fields so only the active day is submitted)
    function setDay(day) {
        document.getElementById('routineInput').value = day;
        document.getElementById('routineSelect').value = day;
        document.getElementById('routineTitle').textContent = day + ' · ' + (dayLabels[day] || '');
        document.querySelectorAll('.day-panel').forEach(panel => {
            const active = panel.dataset.day === day;
            panel.classList.toggle('hidden', !active);
            panel.querySelectorAll('input, select, textarea, button').forEach(el => {
                el.disabled = !active;
            });
        });
    }
    document.getElementById('routineSelect').addEventListener('change', e => setDay(e.target.value));
    setDay(document.getElementById('routineInput').value || 'Lunes');

    // Exercise detail modal
    function iconSvg() {
        return '<svg viewBox="0 0 100 100" fill="none" stroke="#286b46" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"><circle cx="50" cy="18" r="9" fill="#c7dfcd"/><path d="M50 28 L50 56 M50 37 L29 48 M50 37 L70 47 M50 56 L35 79 M50 56 L67 79"/><path d="M20 48h18 M63 47h18" stroke-width="3"/></svg>';
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    document.querySelectorAll('[data-detail]').forEach(btn => {
        btn.addEventListener('click', () => {
            const k = btn.dataset.detail;
            const e = exercises[k];
            if (!e) return;
            document.getElementById('detailModal')?.remove();
            const d = document.createElement('div');
            d.id = 'detailModal';
            d.style.cssText = 'position:fixed;inset:0;background:#0008;z-index:50;overflow:auto;padding:18px';
            d.innerHTML = `<div style="background:white;color:#17231d;border-radius:18px;padding:20px;max-width:600px;margin:20px auto">
                <div class="row"><h2>${escapeHtml(e.name)}</h2><button type="button" class="btn small" id="closeModalBtn">Cerrar</button></div>
                <div class="art" style="height:110px">${iconSvg()}</div>
                <p><b>Músculos:</b> ${escapeHtml(e.muscles)}</p>
                <p><b>Cómo hacerlo</b></p>
                <ol class="steps">${e.how.map(x => `<li>${escapeHtml(x)}</li>`).join('')}</ol>
                <p><b>Cuidados y errores frecuentes</b></p>
                <ul class="steps">${e.care.map(x => `<li>${escapeHtml(x)}</li>`).join('')}</ul>
                <p class="muted">Las ilustraciones son esquemáticas. Si el ejercicio provoca dolor, detenete; no busques atravesarlo.</p>
            </div>`;
            document.body.appendChild(d);
            d.addEventListener('click', ev => {
                if (ev.target === d || ev.target.id === 'closeModalBtn') {
                    d.remove();
                }
            });
        });
    });

    // Push notifications subscription
    function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - base64String.length % 4) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const rawData = window.atob(base64);
        const outputArray = new Uint8Array(rawData.length);
        for (let i = 0; i < rawData.length; ++i) {
            outputArray[i] = rawData.charCodeAt(i);
        }
        return outputArray;
    }

    function saveBrowserSubscription(subscription, enabled) {
        const json = subscription.toJSON();
        return fetch('{{ route('push.subscriptions.store') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                endpoint: json.endpoint,
                keys: json.keys
            })
        });
    }

    async function refreshPushStatus() {
        const statusEl = document.getElementById('pushStatusText');
        if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
            statusEl.textContent = 'Este navegador no soporta push web. En iPhone, primero agregá la app a "Pantalla de inicio".';
            document.getElementById('enablePushBtn').disabled = true;
            return;
        }
        try {
            const reg = await navigator.serviceWorker.ready;
            const sub = await reg.pushManager.getSubscription();
            if (sub) {
                statusEl.textContent = '✅ Este dispositivo está suscripto a notificaciones push.';
            } else if (!pushPlatformEnabled) {
                statusEl.textContent = 'Las notificaciones push están deshabilitadas por el administrador o faltan claves VAPID.';
            } else {
                statusEl.textContent = 'Este dispositivo todavía no está suscripto a push.';
            }
        } catch (e) {
            statusEl.textContent = 'No se pudo verificar el estado de push en este navegador.';
        }
    }

    document.getElementById('enablePushBtn').addEventListener('click', async () => {
        if (!pushPlatformEnabled || !vapidPublicKey) {
            alert('El administrador todavía no habilitó las notificaciones push en el panel.');
            return;
        }
        try {
            const perm = await Notification.requestPermission();
            if (perm !== 'granted') {
                alert('No se otorgó permiso de notificaciones en el navegador.');
                return;
            }
            const reg = await navigator.serviceWorker.ready;
            let sub = await reg.pushManager.getSubscription();
            if (!sub) {
                sub = await reg.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(vapidPublicKey)
                });
            }
            await saveBrowserSubscription(sub);
            // Also mark preference as enabled in DB
            await fetch('{{ route('notifications.update') }}', {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: 'push_enabled=1'
            });
            document.getElementById('pushEnabled').checked = true;
            refreshPushStatus();
            alert('¡Listo! Este dispositivo ya recibe notificaciones push.');
        } catch (err) {
            alert('Error al activar push: ' + err.message);
        }
    });

    document.getElementById('disablePushBtn').addEventListener('click', async () => {
        if (!('serviceWorker' in navigator)) return;
        const reg = await navigator.serviceWorker.ready;
        const sub = await reg.pushManager.getSubscription();
        if (sub) {
            await fetch('{{ route('push.subscriptions.destroy') }}', {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ endpoint: sub.endpoint })
            });
            await sub.unsubscribe();
        }
        document.getElementById('pushEnabled').checked = false;
        document.getElementById('prefsForm').submit();
    });

    refreshPushStatus();
</script>
@endsection
