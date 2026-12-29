<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Datos de la cuenta')
                    ->columns(2)
                    ->components([
                        TextInput::make('name')
                            ->label('Nombre')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Correo electrónico')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        TextInput::make('password')
                            ->label('Contraseña')
                            ->password()
                            ->revealable()
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->dehydrateStateUsing(fn (string $state): string => Hash::make($state))
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->helperText('Dejala vacía al editar para no cambiarla.'),
                        TextInput::make('timezone')
                            ->label('Zona horaria')
                            ->default('America/Argentina/Buenos_Aires')
                            ->required()
                            ->helperText('Ej.: America/Argentina/Buenos_Aires'),
                        Toggle::make('is_admin')
                            ->label('Es administrador')
                            ->helperText('Los administradores pueden entrar al panel /admin.')
                            ->default(false),
                        TextInput::make('weight_kg')
                            ->label('Peso actual (kg)')
                            ->numeric()
                            ->minValue(20)
                            ->maxValue(500),
                        TextInput::make('email_verified_at')
                            ->label('Email verificado')
                            ->disabled()
                            ->dehydrated(false)
                            ->placeholder('No verificado'),
                    ]),
            ]);
    }
}
