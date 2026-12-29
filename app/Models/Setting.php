<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Setting extends Model
{
    protected $fillable = [
        'group',
        'key',
        'value',
        'is_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'is_encrypted' => 'boolean',
        ];
    }

    public function getValueAttribute(mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        if ($this->is_encrypted) {
            try {
                return Crypt::decryptString((string) $value);
            } catch (\Throwable) {
                return null;
            }
        }

        $decoded = json_decode((string) $value, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
    }

    public function setValueAttribute(mixed $value): void
    {
        if ($value === null) {
            $this->attributes['value'] = null;

            return;
        }

        if ($this->is_encrypted) {
            $raw = is_string($value) ? $value : json_encode($value);
            $this->attributes['value'] = Crypt::encryptString((string) $raw);

            return;
        }

        $this->attributes['value'] = is_string($value) ? $value : json_encode($value);
    }
}
