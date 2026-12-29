<?php

namespace App\Filament\Resources\Settings\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SettingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('group')
                    ->label('Grupo')
                    ->options([
                        'mail' => 'Correo (mail)',
                        'push' => 'Notificaciones push (Google / VAPID)',
                        'app' => 'Aplicación (app)',
                    ])
                    ->required(),
                TextInput::make('key')
                    ->label('Clave')
                    ->required()
                    ->maxLength(255),
                Textarea::make('value')
                    ->label('Valor')
                    ->rows(4)
                    ->helperText('Si es secreto, marcá "Cifrar valor".'),
                Toggle::make('is_encrypted')
                    ->label('Cifrar valor')
                    ->default(false),
            ]);
    }
}
