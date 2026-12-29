<?php

return [
    'required' => 'El campo :attribute es obligatorio.',
    'required_without' => 'El campo :attribute es obligatorio cuando :values no está presente.',
    'email' => 'El campo :attribute debe ser una dirección de correo válida.',
    'unique' => 'El :attribute ya está en uso.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'min' => [
        'numeric' => 'El :attribute debe ser al menos :min.',
        'string' => 'La :attribute debe tener al menos :min caracteres.',
    ],
    'max' => [
        'numeric' => 'El :attribute no debe ser mayor que :max.',
        'string' => 'El :attribute no debe tener más de :max caracteres.',
        'array' => 'El :attribute no debe tener más de :max elementos.',
    ],
    'integer' => 'El campo :attribute debe ser un número entero.',
    'numeric' => 'El campo :attribute debe ser un número.',
    'array' => 'El campo :attribute debe ser un arreglo.',
    'size' => [
        'array' => 'El :attribute debe contener :size elementos.',
    ],
    'in' => 'El :attribute seleccionado no es válido.',
    'date_format' => 'El :attribute no corresponde al formato :format.',
    'timezone' => 'El campo :attribute debe ser una zona horaria válida.',
    'boolean' => 'El campo :attribute debe ser verdadero o falso.',
    'attributes' => [
        'name' => 'nombre',
        'email' => 'correo electrónico',
        'password' => 'contraseña',
        'weight_kg' => 'peso',
        'waist_cm' => 'cintura',
        'routine' => 'rutina',
        'notes' => 'comentarios',
    ],
];
