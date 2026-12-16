<?php

return [
    'after_or_equal' => 'El campo :attribute debe ser una fecha igual o posterior a :date.',
    'before_or_equal' => 'El campo :attribute debe ser una fecha igual o anterior a :date.',
    'between' => ['numeric' => 'El campo :attribute debe estar entre :min y :max.', 'string' => 'El campo :attribute debe tener entre :min y :max caracteres.'],
    'boolean' => 'El campo :attribute debe ser verdadero o falso.',
    'date' => 'El campo :attribute no es una fecha válida.',
    'email' => 'El campo :attribute debe ser un correo válido.',
    'enum' => 'El valor de :attribute no es válido.',
    'exists' => 'El :attribute seleccionado no existe.',
    'gt' => ['numeric' => 'El campo :attribute debe ser mayor que :value.'],
    'in' => 'El :attribute seleccionado no es válido.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'max' => ['numeric' => 'El campo :attribute no puede ser mayor que :max.', 'string' => 'El campo :attribute no puede tener más de :max caracteres.'],
    'min' => ['numeric' => 'El campo :attribute debe ser al menos :min.', 'string' => 'El campo :attribute debe tener al menos :min caracteres.'],
    'numeric' => 'El campo :attribute debe ser un número.',
    'regex' => 'El formato de :attribute no es válido.',
    'required' => 'El campo :attribute es obligatorio.',
    'size' => ['string' => 'El campo :attribute debe tener :size caracteres.'],
    'string' => 'El campo :attribute debe ser texto.',
    'unique' => 'Ya existe un registro con ese :attribute.',
    'password' => ['min' => 'La :attribute debe tener al menos :min caracteres.'],

    'attributes' => [
        'email' => 'correo', 'password' => 'contraseña', 'nombre' => 'nombre', 'telefono' => 'teléfono',
        'descripcion' => 'descripción', 'precio' => 'precio', 'costo' => 'costo', 'ancho' => 'ancho', 'perfil' => 'perfil',
        'rin' => 'rin', 'existencia_minima' => 'existencia mínima', 'vida_restante_pct' => 'vida restante',
        'ubicacion' => 'ubicación', 'fecha_ingreso' => 'fecha de ingreso', 'placa' => 'placa', 'monto' => 'monto',
        'metodo' => 'método de pago', 'condicion' => 'condición', 'entrada_cantidad' => 'cantidad',
        'ajuste_existencia' => 'existencia contada', 'vence' => 'vencimiento', 'fecha_inicio' => 'fecha de inicio',
    ],
];
