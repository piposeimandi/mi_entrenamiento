<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\PushNotificationService;
use App\Support\RuntimeConfig;
use App\Support\Settings as SettingsStore;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Mail;
use Minishlink\WebPush\VAPID;

class Settings extends Page
{
    protected string $view = 'filament.pages.settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $slug = 'configuracion';

    protected static ?string $navigationLabel = 'Configuración';

    protected static ?string $title = 'Configuración general';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'app_name' => SettingsStore::get('app', 'name', config('app.name')),
            'app_default_notification_title' => SettingsStore::get('app', 'default_notification_title', '¡Hora de entrenar!'),
            'app_default_notification_body' => SettingsStore::get('app', 'default_notification_body', 'Tenés una rutina programada para hoy. ¡Dale que podés!'),

            'mail_mailer' => SettingsStore::get('mail', 'mailer', config('mail.default', 'log')),
            'mail_host' => SettingsStore::get('mail', 'host', ''),
            'mail_port' => SettingsStore::get('mail', 'port', 587),
            'mail_scheme' => SettingsStore::get('mail', 'scheme', 'smtp'),
            'mail_username' => SettingsStore::get('mail', 'username', ''),
            'mail_password' => '',
            'mail_from_address' => SettingsStore::get('mail', 'from_address', ''),
            'mail_from_name' => SettingsStore::get('mail', 'from_name', SettingsStore::get('app', 'name', config('app.name'))),

            'push_enabled' => (bool) SettingsStore::get('push', 'enabled', false),
            'push_vapid_subject' => SettingsStore::get('push', 'vapid_subject', 'mailto:'.config('mail.from.address', 'admin@localhost')),
            'push_vapid_public_key' => SettingsStore::get('push', 'vapid_public_key', ''),
            'push_vapid_private_key' => '',
            'push_fcm_project_id' => SettingsStore::get('push', 'fcm_project_id', ''),
            'push_reminder_message' => SettingsStore::get('push', 'reminder_message', ''),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('Configuración')
                    ->tabs([
                        Tab::make('Correo (SMTP)')
                            ->icon(Heroicon::OutlinedEnvelope)
                            ->schema([
                                Section::make('Envío de correos')
                                    ->description('Se guarda en la base de datos. Para Hostinger elegí SMTP y completá los datos de tu casilla.')
                                    ->columns(2)
                                    ->components([
                                        Select::make('mail_mailer')
                                            ->label('Método de envío')
                                            ->options([
                                                'smtp' => 'SMTP (servidor de correo)',
                                                'log' => 'Solo log (modo prueba, no envía)',
                                            ])
                                            ->default('smtp')
                                            ->required(),
                                        Select::make('mail_scheme')
                                            ->label('Seguridad')
                                            ->options([
                                                'smtp' => 'TLS / STARTTLS (habitual puerto 587)',
                                                'smtps' => 'SSL directo (habitual puerto 465)',
                                                'null' => 'Sin cifrar (no recomendado)',
                                            ])
                                            ->default('smtp'),
                                        TextInput::make('mail_host')
                                            ->label('Servidor SMTP (host)')
                                            ->placeholder('Ej.: smtp.hostinger.com'),
                                        TextInput::make('mail_port')
                                            ->label('Puerto')
                                            ->numeric()
                                            ->default(587),
                                        TextInput::make('mail_username')
                                            ->label('Usuario SMTP')
                                            ->placeholder('Ej.: no-reply@tudominio.com'),
                                        TextInput::make('mail_password')
                                            ->label('Contraseña SMTP')
                                            ->password()
                                            ->revealable()
                                            ->helperText('Dejala vacía para mantener la que ya está guardada.'),
                                        TextInput::make('mail_from_address')
                                            ->label('Dirección remitente (From)')
                                            ->email()
                                            ->placeholder('Ej.: no-reply@tudominio.com'),
                                        TextInput::make('mail_from_name')
                                            ->label('Nombre remitente')
                                            ->placeholder('Mi Entrenamiento'),
                                    ]),
                            ]),

                        Tab::make('Push (Google / Web Push)')
                            ->icon(Heroicon::OutlinedBellAlert)
                            ->schema([
                                Section::make('Notificaciones push en navegadores')
                                    ->description('Usa el estándar Web Push (VAPID). Chrome usa servidores de Google (FCM) para entregarlas, pero no hace falta SDK extra: solo necesitás las claves VAPID.')
                                    ->components([
                                        Toggle::make('push_enabled')
                                            ->label('Activar envío de notificaciones push en la plataforma')
                                            ->helperText('Si está apagado acá, no se envían push a nadie. Cada usuario también tiene su propio interruptor en su perfil.'),
                                        TextInput::make('push_vapid_subject')
                                            ->label('Contacto VAPID (subject)')
                                            ->placeholder('mailto:admin@tudominio.com')
                                            ->helperText('Debe ser un mailto: o una URL https:. Es un requisito del protocolo VAPID.'),
                                        Textarea::make('push_vapid_public_key')
                                            ->label('Clave pública VAPID')
                                            ->rows(2)
                                            ->helperText('La obtenés en Firebase Console → Project settings → Cloud Messaging → Web Push certificates, o generándola acá.'),
                                        TextInput::make('push_vapid_private_key')
                                            ->label('Clave privada VAPID')
                                            ->password()
                                            ->revealable()
                                            ->helperText('Se guarda cifrada. Dejala vacía para mantener la que ya está guardada.'),
                                        TextInput::make('push_fcm_project_id')
                                            ->label('Firebase Project ID (informativo / referencia)')
                                            ->placeholder('Ej.: mi-entrenamiento-12345')
                                            ->helperText('Opcional. Sirve como referencia si sacás las claves desde Firebase/Google.'),
                                    ]),
                            ]),

                        Tab::make('Aplicación')
                            ->icon(Heroicon::OutlinedWrenchScrewdriver)
                            ->schema([
                                Section::make('Parámetros generales')
                                    ->columns(2)
                                    ->components([
                                        TextInput::make('app_name')
                                            ->label('Nombre de la aplicación')
                                            ->required(),
                                        TextInput::make('app_default_notification_title')
                                            ->label('Título por defecto de alertas'),
                                        TextInput::make('app_default_notification_body')
                                            ->label('Mensaje por defecto de alertas'),
                                    ]),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        SettingsStore::set('app', 'name', $data['app_name'] ?? 'Mi Entrenamiento');
        SettingsStore::set('app', 'default_notification_title', $data['app_default_notification_title'] ?? '');
        SettingsStore::set('app', 'default_notification_body', $data['app_default_notification_body'] ?? '');

        SettingsStore::set('mail', 'mailer', $data['mail_mailer'] ?? 'log');
        SettingsStore::set('mail', 'host', $data['mail_host'] ?? '');
        SettingsStore::set('mail', 'port', (int) ($data['mail_port'] ?? 587));
        SettingsStore::set('mail', 'scheme', $data['mail_scheme'] ?? 'smtp');
        SettingsStore::set('mail', 'username', $data['mail_username'] ?? '');
        if (! empty($data['mail_password'])) {
            SettingsStore::set('mail', 'password', $data['mail_password'], encrypted: true);
        }
        SettingsStore::set('mail', 'from_address', $data['mail_from_address'] ?? '');
        SettingsStore::set('mail', 'from_name', $data['mail_from_name'] ?? 'Mi Entrenamiento');

        SettingsStore::set('push', 'enabled', (bool) ($data['push_enabled'] ?? false));
        SettingsStore::set('push', 'vapid_subject', $data['push_vapid_subject'] ?? '');
        SettingsStore::set('push', 'vapid_public_key', $data['push_vapid_public_key'] ?? '');
        if (! empty($data['push_vapid_private_key'])) {
            SettingsStore::set('push', 'vapid_private_key', $data['push_vapid_private_key'], encrypted: true);
        }
        SettingsStore::set('push', 'fcm_project_id', $data['push_fcm_project_id'] ?? '');

        RuntimeConfig::applyMail();

        Notification::make()
            ->title('Configuración guardada')
            ->body('Los cambios ya están activos (guardados en base de datos).')
            ->success()
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generateVapidKeys')
                ->label('Generar claves VAPID')
                ->icon(Heroicon::OutlinedKey)
                ->requiresConfirmation()
                ->modalDescription('Esto reemplazará las claves VAPID actuales. Los usuarios tendrán que volver a suscribirse a notificaciones.')
                ->action(function (): void {
                    $keys = VAPID::createVapidKeys();

                    SettingsStore::set('push', 'vapid_public_key', $keys['publicKey']);
                    SettingsStore::set('push', 'vapid_private_key', $keys['privateKey'], encrypted: true);

                    $this->mount();

                    Notification::make()
                        ->title('Claves VAPID generadas y guardadas')
                        ->success()
                        ->send();
                }),

            Action::make('testEmail')
                ->label('Enviar mail de prueba')
                ->icon(Heroicon::OutlinedEnvelope)
                ->action(function (): void {
                    RuntimeConfig::applyMail();

                    try {
                        $to = SettingsStore::get('mail', 'username') ?: auth()->user()?->email;

                        if (! $to) {
                            Notification::make()->title('No hay destinatario configurado')->warning()->send();

                            return;
                        }

                        Mail::raw('Este es un correo de prueba de Mi Entrenamiento. Si llegó, la configuración SMTP funciona.', function ($message) use ($to): void {
                            $message->to($to)->subject('Prueba de correo - Mi Entrenamiento');
                        });

                        Notification::make()
                            ->title('Correo de prueba enviado a '.$to)
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Error al enviar el correo')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            Action::make('testPush')
                ->label('Probar push')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->action(function (PushNotificationService $push): void {
                    $user = auth()->user();

                    if (! $user instanceof User) {
                        return;
                    }

                    $sent = $push->sendToUser($user, 'Prueba de notificaciones', '¡Las notificaciones push están funcionando!');

                    Notification::make()
                        ->title($sent > 0 ? "Push enviado a {$sent} dispositivo(s)" : 'No se envió ningún push')
                        ->body($sent > 0 ? null : 'Revisá: push activo en plataforma, claves VAPID cargadas, usuario con push habilitado y suscripción activa.')
                        ->{$sent > 0 ? 'success' : 'warning'}()
                        ->send();
                }),
        ];
    }
}
