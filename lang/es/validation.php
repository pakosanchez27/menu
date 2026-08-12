<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Mensajes de validación
    |--------------------------------------------------------------------------
    |
    | El panel muestra al dueño el primer error que devuelve el servidor
    | (ver panel.js), así que estos textos son de cara al usuario final:
    | están redactados en tono directo y sin jerga técnica.
    |
    */

    'accepted' => 'Debes aceptar :attribute.',
    'accepted_if' => 'Debes aceptar :attribute cuando :other sea :value.',
    'active_url' => ':attribute no es una URL válida.',
    'after' => ':attribute debe ser una fecha posterior a :date.',
    'after_or_equal' => ':attribute debe ser una fecha posterior o igual a :date.',
    'alpha' => ':attribute solo puede contener letras.',
    'alpha_dash' => ':attribute solo puede contener letras, números, guiones y guiones bajos.',
    'alpha_num' => ':attribute solo puede contener letras y números.',
    'array' => ':attribute debe ser una lista.',
    'ascii' => ':attribute solo puede contener caracteres alfanuméricos de un byte.',
    'before' => ':attribute debe ser una fecha anterior a :date.',
    'before_or_equal' => ':attribute debe ser una fecha anterior o igual a :date.',
    'between' => [
        'array' => ':attribute debe tener entre :min y :max elementos.',
        'file' => ':attribute debe pesar entre :min y :max kilobytes.',
        'numeric' => ':attribute debe estar entre :min y :max.',
        'string' => ':attribute debe tener entre :min y :max caracteres.',
    ],
    'boolean' => ':attribute debe ser verdadero o falso.',
    'can' => ':attribute contiene un valor no permitido.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'contains' => 'A :attribute le falta un valor obligatorio.',
    'current_password' => 'La contraseña es incorrecta.',
    'date' => ':attribute no es una fecha válida.',
    'date_equals' => ':attribute debe ser una fecha igual a :date.',
    'date_format' => ':attribute no corresponde al formato :format.',
    'decimal' => ':attribute debe tener :decimal decimales.',
    'declined' => 'Debes rechazar :attribute.',
    'declined_if' => 'Debes rechazar :attribute cuando :other sea :value.',
    'different' => ':attribute y :other deben ser diferentes.',
    'digits' => ':attribute debe tener :digits dígitos.',
    'digits_between' => ':attribute debe tener entre :min y :max dígitos.',
    'dimensions' => ':attribute tiene dimensiones de imagen no válidas.',
    'distinct' => ':attribute tiene un valor duplicado.',
    'doesnt_end_with' => ':attribute no puede terminar con: :values.',
    'doesnt_start_with' => ':attribute no puede comenzar con: :values.',
    'email' => ':attribute no es un correo válido.',
    'ends_with' => ':attribute debe terminar con: :values.',
    'enum' => ':attribute no es válido.',
    'exists' => ':attribute no existe.',
    'extensions' => ':attribute debe tener una de estas extensiones: :values.',
    'file' => ':attribute debe ser un archivo.',
    'filled' => ':attribute no puede quedar vacío.',
    'gt' => [
        'array' => ':attribute debe tener más de :value elementos.',
        'file' => ':attribute debe pesar más de :value kilobytes.',
        'numeric' => ':attribute debe ser mayor que :value.',
        'string' => ':attribute debe tener más de :value caracteres.',
    ],
    'gte' => [
        'array' => ':attribute debe tener :value elementos o más.',
        'file' => ':attribute debe pesar :value kilobytes o más.',
        'numeric' => ':attribute debe ser mayor o igual que :value.',
        'string' => ':attribute debe tener :value caracteres o más.',
    ],
    'hex_color' => ':attribute debe ser un color hexadecimal válido.',
    'image' => ':attribute debe ser una imagen.',
    'in' => ':attribute no es una opción válida.',
    'in_array' => ':attribute no existe en :other.',
    'integer' => ':attribute debe ser un número entero.',
    'ip' => ':attribute debe ser una dirección IP válida.',
    'ipv4' => ':attribute debe ser una dirección IPv4 válida.',
    'ipv6' => ':attribute debe ser una dirección IPv6 válida.',
    'json' => ':attribute debe ser una cadena JSON válida.',
    'list' => ':attribute debe ser una lista.',
    'lt' => [
        'array' => ':attribute debe tener menos de :value elementos.',
        'file' => ':attribute debe pesar menos de :value kilobytes.',
        'numeric' => ':attribute debe ser menor que :value.',
        'string' => ':attribute debe tener menos de :value caracteres.',
    ],
    'lte' => [
        'array' => ':attribute no debe tener más de :value elementos.',
        'file' => ':attribute debe pesar :value kilobytes o menos.',
        'numeric' => ':attribute debe ser menor o igual que :value.',
        'string' => ':attribute debe tener :value caracteres o menos.',
    ],
    'mac_address' => ':attribute debe ser una dirección MAC válida.',
    'max' => [
        'array' => ':attribute no debe tener más de :max elementos.',
        'file' => ':attribute no debe pesar más de :max kilobytes.',
        'numeric' => ':attribute no debe ser mayor que :max.',
        'string' => ':attribute no debe tener más de :max caracteres.',
    ],
    'max_digits' => ':attribute no debe tener más de :max dígitos.',
    'mimes' => ':attribute debe ser un archivo de tipo: :values.',
    'mimetypes' => ':attribute debe ser un archivo de tipo: :values.',
    'min' => [
        'array' => ':attribute debe tener al menos :min elementos.',
        'file' => ':attribute debe pesar al menos :min kilobytes.',
        'numeric' => ':attribute debe ser al menos :min.',
        'string' => ':attribute debe tener al menos :min caracteres.',
    ],
    'min_digits' => ':attribute debe tener al menos :min dígitos.',
    'missing' => ':attribute debe estar ausente.',
    'missing_if' => ':attribute debe estar ausente cuando :other sea :value.',
    'missing_unless' => ':attribute debe estar ausente a menos que :other sea :value.',
    'missing_with' => ':attribute debe estar ausente cuando :values esté presente.',
    'missing_with_all' => ':attribute debe estar ausente cuando :values estén presentes.',
    'multiple_of' => ':attribute debe ser múltiplo de :value.',
    'not_in' => ':attribute no es una opción válida.',
    'not_regex' => 'El formato de :attribute no es válido.',
    'numeric' => ':attribute debe ser un número.',
    'password' => [
        'letters' => 'La contraseña debe contener al menos una letra.',
        'mixed' => 'La contraseña debe contener al menos una mayúscula y una minúscula.',
        'numbers' => 'La contraseña debe contener al menos un número.',
        'symbols' => 'La contraseña debe contener al menos un símbolo.',
        'uncompromised' => 'Esta contraseña apareció en una filtración de datos. Elige otra.',
    ],
    'present' => ':attribute debe estar presente.',
    'present_if' => ':attribute debe estar presente cuando :other sea :value.',
    'present_unless' => ':attribute debe estar presente a menos que :other sea :value.',
    'present_with' => ':attribute debe estar presente cuando :values esté presente.',
    'present_with_all' => ':attribute debe estar presente cuando :values estén presentes.',
    'prohibited' => ':attribute no está permitido.',
    'prohibited_if' => ':attribute no está permitido cuando :other sea :value.',
    'prohibited_if_accepted' => ':attribute no está permitido cuando se acepta :other.',
    'prohibited_if_declined' => ':attribute no está permitido cuando se rechaza :other.',
    'prohibited_unless' => ':attribute no está permitido a menos que :other esté en :values.',
    'prohibits' => ':attribute no permite que :other esté presente.',
    'regex' => 'El formato de :attribute no es válido.',
    'required' => ':attribute es obligatorio.',
    'required_array_keys' => ':attribute debe incluir: :values.',
    'required_if' => ':attribute es obligatorio cuando :other sea :value.',
    'required_if_accepted' => ':attribute es obligatorio cuando se acepta :other.',
    'required_if_declined' => ':attribute es obligatorio cuando se rechaza :other.',
    'required_unless' => ':attribute es obligatorio a menos que :other esté en :values.',
    'required_with' => ':attribute es obligatorio cuando :values está presente.',
    'required_with_all' => ':attribute es obligatorio cuando :values están presentes.',
    'required_without' => ':attribute es obligatorio cuando :values no está presente.',
    'required_without_all' => ':attribute es obligatorio cuando ninguno de :values está presente.',
    'same' => ':attribute y :other deben coincidir.',
    'size' => [
        'array' => ':attribute debe contener :size elementos.',
        'file' => ':attribute debe pesar :size kilobytes.',
        'numeric' => ':attribute debe ser :size.',
        'string' => ':attribute debe tener :size caracteres.',
    ],
    'starts_with' => ':attribute debe comenzar con: :values.',
    'string' => ':attribute debe ser texto.',
    'timezone' => ':attribute debe ser una zona horaria válida.',
    'unique' => ':attribute ya está en uso.',
    'uploaded' => 'No se pudo subir :attribute. Puede que pese demasiado.',
    'uppercase' => ':attribute debe estar en mayúsculas.',
    'url' => ':attribute debe ser una URL válida.',
    'ulid' => ':attribute debe ser un ULID válido.',
    'uuid' => ':attribute debe ser un UUID válido.',

    /*
    |--------------------------------------------------------------------------
    | Mensajes personalizados
    |--------------------------------------------------------------------------
    */

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'mensaje-personalizado',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Nombres de los campos
    |--------------------------------------------------------------------------
    |
    | Cómo se llama cada campo dentro del mensaje. Sin esto Laravel usaría el
    | nombre técnico ("categoria_id", "wa_msg") y el dueño no entendería nada.
    |
    */

    'attributes' => [
        'name' => 'el nombre',
        'email' => 'el correo',
        'password' => 'la contraseña',
        'current_password' => 'la contraseña actual',

        // Productos
        'nombre' => 'el nombre',
        'categoria_id' => 'la categoría',
        'ingredientes' => 'los ingredientes',
        'foto' => 'la foto',
        'contiene_cafe' => 'el indicador de café',
        'disponible' => 'la disponibilidad',
        'destacado' => 'el destacado',
        'variantes' => 'los precios',
        'variantes.*.etiqueta' => 'la etiqueta de la variante',
        'variantes.*.precio' => 'el precio',
        'grupos_opcion' => 'los grupos de opciones',
        'grupos_opcion.*.titulo' => 'el título del grupo de opciones',
        'grupos_opcion.*.min' => 'el mínimo de opciones',
        'grupos_opcion.*.max' => 'el máximo de opciones',
        'grupos_opcion.*.opciones' => 'las opciones',
        'grupos_opcion.*.opciones.*.nombre' => 'el nombre de la opción',
        'grupos_opcion.*.opciones.*.precio_extra' => 'el precio extra',
        'accion' => 'la acción',
        'ids' => 'la selección',

        // Promociones
        'titulo' => 'el título',
        'descripcion' => 'la descripción',
        'imagen' => 'la imagen',
        'fija' => 'la promoción fija',
        'activa' => 'el estado activo',
        'inicia' => 'la fecha de inicio',
        'termina' => 'la fecha de término',

        // Información del negocio
        'frase' => 'la frase corta',
        'direccion' => 'la dirección',
        'maps' => 'el enlace de Google Maps',
        'whatsapp' => 'el WhatsApp',
        'wa_msg' => 'el mensaje de WhatsApp',
        'social' => 'la red social',
        'logo' => 'el logotipo',
        'nota_pie' => 'la nota al pie',
        'color_principal' => 'el color principal',
        'color_acento' => 'el color de acento',
        'color_ingr' => 'el color destacado',
        'color_fondo' => 'el color de fondo',
        'tema' => 'el modo de color',
        'tipografia' => 'la tipografía',
        'forma' => 'el estilo de esquinas',

        // Horarios
        'horarios' => 'los horarios',
        'horarios.*.abre' => 'la hora de apertura',
        'horarios.*.cierra' => 'la hora de cierre',
        'horarios.*.cerrado' => 'el día de descanso',
        'fecha' => 'la fecha',
        'abre' => 'la hora de apertura',
        'cierra' => 'la hora de cierre',
        'cerrado' => 'el cierre del día',
    ],

];
