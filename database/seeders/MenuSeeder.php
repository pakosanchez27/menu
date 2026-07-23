<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Grupo;
use App\Models\GrupoOpcion;
use App\Models\Opcion;
use App\Models\Producto;
use App\Models\Promocion;
use App\Models\Variante;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MenuSeeder extends Seeder
{
    /**
     * Datos de PRUEBA (ficticios pero realistas) para desarrollar.
     * Reemplazar por el menú real de La tierra del café más adelante.
     *
     * Formato de cada producto:
     *   ['Nombre', 45]                          -> precio único (una variante con etiqueta '')
     *   ['Nombre', ['Caliente'=>45,'Frío'=>50]] -> varias variantes
     *   ['Nombre', 45, ['destacado'=>true, 'ingredientes'=>'...', 'cafe'=>true, 'opciones'=>[...]]]
     *
     * Formato de un grupo de opciones dentro de 'opciones':
     *   ['Elige tu esencia', 0, 1, [['Vainilla',0],['Caramelo',8],['Amaretto',10]]]
     *    = [titulo, min, max, [[nombreOpcion, precioExtra], ...]]
     */
    public function run(): void
    {
        DB::transaction(function () {
            foreach ($this->datos() as $gi => $g) {
                $grupo = Grupo::create([
                    'nombre'    => $g['nombre'],
                    'slug'      => $g['slug'],
                    'subtitulo' => $g['subtitulo'] ?? null,
                    'orden'     => $gi,
                ]);

                $cafePorDefecto = $g['cafe'] ?? false;
                $ci = 0;

                foreach ($g['categorias'] as $nombreCat => $productos) {
                    $categoria = Categoria::create([
                        'grupo_id' => $grupo->id,
                        'nombre'   => $nombreCat,
                        'orden'    => $ci++,
                    ]);

                    foreach ($productos as $pi => $def) {
                        $this->crearProducto($categoria->id, $def, $pi, $cafePorDefecto);
                    }
                }
            }

            $this->promociones();
        });
    }

    private function crearProducto(int $categoriaId, array $def, int $orden, bool $cafePorDefecto): void
    {
        [$nombre, $precio] = $def;
        $extra = $def[2] ?? [];

        $producto = Producto::create([
            'categoria_id'  => $categoriaId,
            'nombre'        => $nombre,
            'ingredientes'  => $extra['ingredientes'] ?? null,
            'contiene_cafe' => $extra['cafe'] ?? $cafePorDefecto,
            'destacado'     => $extra['destacado'] ?? false,
            'orden'         => $orden,
        ]);

        // Variantes: número simple = precio único (etiqueta vacía, una sola fuente de verdad).
        if (is_array($precio)) {
            $vi = 0;
            foreach ($precio as $etiqueta => $monto) {
                Variante::create([
                    'producto_id' => $producto->id,
                    'etiqueta'    => $etiqueta,
                    'precio'      => $monto,
                    'orden'       => $vi++,
                ]);
            }
        } else {
            Variante::create([
                'producto_id' => $producto->id,
                'etiqueta'    => '',
                'precio'      => $precio,
                'orden'       => 0,
            ]);
        }

        // Grupos de opciones (opcional).
        foreach ($extra['opciones'] ?? [] as $go) {
            [$titulo, $min, $max, $opciones] = $go;
            $grupoOpcion = GrupoOpcion::create([
                'producto_id' => $producto->id,
                'titulo'      => $titulo,
                'min'         => $min,
                'max'         => $max,
            ]);
            foreach ($opciones as [$nombreOp, $precioExtra]) {
                Opcion::create([
                    'grupo_opcion_id' => $grupoOpcion->id,
                    'nombre'          => $nombreOp,
                    'precio_extra'    => $precioExtra,
                ]);
            }
        }
    }

    private function promociones(): void
    {
        Promocion::create([
            'titulo'      => '2x1 en Frappes los martes',
            'descripcion' => 'Todos los frappes de 16 oz al 2x1 durante los martes.',
            'fija'        => true,
            'activa'      => true,
            'orden'       => 0,
        ]);

        Promocion::create([
            'titulo'      => 'Combo desayuno + café',
            'descripcion' => 'Cualquier desayuno con café clásico de 16 oz por $120.',
            'fija'        => false,
            'inicia'      => now()->subDays(3)->toDateString(),
            'termina'     => now()->addDays(30)->toDateString(),
            'activa'      => true,
            'orden'       => 1,
        ]);

        // Promo vencida a propósito, para probar scopeVigentes().
        Promocion::create([
            'titulo'      => 'Especial de temporada (vencida)',
            'descripcion' => 'No debe aparecer en el menú público.',
            'fija'        => false,
            'inicia'      => now()->subDays(40)->toDateString(),
            'termina'     => now()->subDays(10)->toDateString(),
            'activa'      => true,
            'orden'       => 2,
        ]);
    }

    private function datos(): array
    {
        // Opciones reutilizables
        $esencias = ['Elige tu esencia', 0, 1, [
            ['Vainilla', 0], ['Caramelo', 8], ['Avellana', 8], ['Amaretto', 10],
        ]];
        $proteina = ['Elige 1 proteína', 1, 1, [
            ['Jamón', 0], ['Pavo', 12], ['Pollo', 15],
        ]];
        $extrasPanini = ['Extras', 0, 3, [
            ['Aguacate', 12], ['Tocino', 15], ['Queso extra', 10], ['Champiñones', 8],
        ]];

        return [
            [
                'nombre' => 'Café', 'slug' => 'cafe', 'cafe' => true,
                'subtitulo' => 'Nuestro grano de especialidad',
                'categorias' => [
                    'Expressos 4 oz' => [
                        ['Espresso', 28, ['destacado' => true]],
                        ['Espresso doble', 38],
                        ['Americano', 32],
                        ['Cortado', 34],
                        ['Macchiato', 36],
                        ['Ristretto', 30],
                        ['Lungo', 32],
                        ['Flat white', 44],
                    ],
                    'Clásicos 16 oz' => [
                        ['Café de olla', ['Caliente' => 42, 'Frío' => 48], ['ingredientes' => 'Piloncillo, canela']],
                        ['Americano grande', 40],
                        ['Café con leche', ['Caliente' => 44, 'Frío' => 50]],
                        ['Moka', ['Caliente' => 52, 'Frío' => 58], ['destacado' => true]],
                        ['Café bombón', 46],
                        ['Cold brew', 52],
                    ],
                    'Capuchinos 16 oz' => [
                        ['Capuchino tradicional', ['Caliente' => 50, 'Frío' => 56]],
                        ['Capuchino canela', 52],
                        ['Capuchino avellana', 56],
                        ['Capuchino moka', 58],
                        ['Capuchino irlandés', 60],
                    ],
                    'Lattes 16 oz' => [
                        ['Latte', ['Caliente' => 52, 'Frío' => 58], ['destacado' => true, 'opciones' => [$esencias]]],
                        ['Latte vainilla', 58],
                        ['Latte caramelo', 60],
                        ['Chai latte', 56],
                        ['Matcha latte', 62],
                        ['Latte pumpkin', 64],
                        ['Latte horchata', 60],
                    ],
                ],
            ],
            [
                'nombre' => 'Fríos', 'slug' => 'frios',
                'subtitulo' => 'Para el calor',
                'categorias' => [
                    'Frappes 16 oz' => [
                        ['Frappe capuchino', 65, ['cafe' => true, 'destacado' => true]],
                        ['Frappe moka', 68, ['cafe' => true]],
                        ['Frappe cookies', 70],
                        ['Frappe caramelo', 68, ['cafe' => true]],
                        ['Frappe matcha', 72],
                        ['Frappe oreo', 70],
                        ['Frappe taro', 72],
                    ],
                    'Malteadas 18 oz' => [
                        ['Malteada vainilla', 62],
                        ['Malteada chocolate', 62],
                        ['Malteada fresa', 62],
                        ['Malteada oreo', 68, ['destacado' => true]],
                        ['Malteada de café', 66, ['cafe' => true]],
                    ],
                    'Sodas Italianas' => [
                        ['Soda de frambuesa', 45],
                        ['Soda de mora azul', 45],
                        ['Soda de maracuyá', 48],
                        ['Soda de cereza', 45],
                        ['Soda de sandía', 45],
                        ['Soda de kiwi', 48],
                    ],
                    "Ada's" => [
                        ['Ada de fresa', 40],
                        ['Ada de mango', 40],
                        ['Ada de limón', 38],
                        ['Ada de sandía', 40],
                    ],
                    'Smoothies' => [
                        ['Smoothie verde', 55, ['ingredientes' => 'Espinaca, piña, apio']],
                        ['Smoothie de frutos rojos', 55],
                        ['Smoothie tropical', 58],
                        ['Smoothie de plátano', 52],
                    ],
                ],
            ],
            [
                'nombre' => 'Salados', 'slug' => 'salados',
                'subtitulo' => 'Hechos al momento',
                'categorias' => [
                    'Paninis' => [
                        ['Panini jamón y queso', 78, ['opciones' => [$proteina, $extrasPanini]]],
                        ['Panini pollo pesto', 88, ['destacado' => true]],
                        ['Panini caprese', 82, ['ingredientes' => 'Jitomate, mozzarella, albahaca']],
                        ['Panini italiano', 90],
                        ['Panini de champiñones', 80],
                    ],
                    'Baguettes' => [
                        ['Baguette de pavo', 85],
                        ['Baguette vegetariana', 78],
                        ['Baguette de atún', 82],
                        ['Baguette de jamón serrano', 95, ['destacado' => true]],
                    ],
                    'Bagels' => [
                        ['Bagel clásico', 65],
                        ['Bagel de salmón', 110, ['destacado' => true]],
                        ['Bagel de queso crema', 58],
                        ['Bagel de tocino', 72],
                    ],
                    'Ensaladas' => [
                        ['Ensalada César', 88],
                        ['Ensalada de la casa', 82],
                        ['Ensalada caprese', 85],
                        ['Ensalada de espinaca', 84],
                    ],
                ],
            ],
            [
                'nombre' => 'Dulces', 'slug' => 'dulces',
                'subtitulo' => 'El toque final',
                'categorias' => [
                    'Crepas' => [
                        ['Nutella', ['Crepa' => 68, 'Waffle' => 72], ['destacado' => true]],
                        ['Cajeta y nuez', ['Crepa' => 70, 'Waffle' => 74]],
                        ['Frutos rojos', ['Crepa' => 75, 'Waffle' => 79]],
                        ['Plátano y cajeta', ['Crepa' => 66, 'Waffle' => 70]],
                    ],
                    'Waffles' => [
                        ['Waffle clásico', 60],
                        ['Waffle de maple', 65],
                        ['Waffle de frutos rojos', 70],
                        ['Waffle Nutella', 72],
                    ],
                    'Pasteles' => [
                        ['Pastel de zanahoria', 65],
                        ['Cheesecake', 68, ['destacado' => true]],
                        ['Pastel de chocolate', 62],
                        ['Red velvet', 66],
                        ['Tres leches', 64],
                    ],
                    'Galletas' => [
                        ['Galleta con chispas', 25],
                        ['Galleta de avena', 25],
                        ['Brownie', 35],
                        ['Galleta de mantequilla', 25],
                        ['Muffin de arándano', 40],
                    ],
                ],
            ],
            [
                'nombre' => 'Desayunos', 'slug' => 'desayunos',
                'subtitulo' => 'Hasta las 12:30',
                'categorias' => [
                    'Chilaquiles' => [
                        ['Chilaquiles verdes', 95],
                        ['Chilaquiles rojos', 95],
                        ['Chilaquiles con pollo', 110, ['destacado' => true]],
                        ['Chilaquiles divorciados', 105],
                    ],
                    'Omelettes' => [
                        ['Omelette de jamón', 88],
                        ['Omelette de champiñones', 85],
                        ['Omelette español', 92],
                        ['Omelette vegetariano', 82],
                    ],
                    'Molletes' => [
                        ['Molletes tradicionales', 68],
                        ['Molletes con chorizo', 82],
                        ['Molletes dulces', 60],
                    ],
                ],
            ],
            [
                'nombre' => 'Tés e Infusiones', 'slug' => 'tes',
                'subtitulo' => 'Sin cafeína también',
                'categorias' => [
                    'Tés calientes' => [
                        ['Té verde', 38],
                        ['Té de manzanilla', 36],
                        ['Té negro', 38],
                        ['Té de jamaica', 36],
                        ['Té chai', 40],
                        ['Té de menta', 36],
                    ],
                    'Tés helados' => [
                        ['Té helado de durazno', 45],
                        ['Té helado de limón', 45],
                        ['Té helado de jamaica', 45],
                    ],
                    'Chocolates' => [
                        ['Chocolate caliente', ['Caliente' => 50, 'Frío' => 55]],
                        ['Chocolate mexicano', 52, ['destacado' => true]],
                        ['Chocolate blanco', 54],
                    ],
                ],
            ],
            [
                'nombre' => 'Extras', 'slug' => 'extras',
                'subtitulo' => 'Para acompañar',
                'categorias' => [
                    'Complementos' => [
                        ['Shot extra de espresso', 12, ['cafe' => true]],
                        ['Leche deslactosada', 8],
                        ['Leche de almendra', 15],
                        ['Crema batida', 10],
                    ],
                    'Toppings' => [
                        ['Perlas de tapioca', 15],
                        ['Jarabe saborizante', 8],
                        ['Chispas de chocolate', 10],
                    ],
                    'Bebidas embotelladas' => [
                        ['Agua natural', 20],
                        ['Agua mineral', 25],
                        ['Jugo de naranja', 35],
                        ['Refresco', 28],
                    ],
                    'Postres del día' => [
                        ['Flan napolitano', 45],
                        ['Gelatina de mosaico', 38],
                        ['Pay de limón', 48, ['destacado' => true]],
                        ['Tiramisú', 55, ['cafe' => true]],
                    ],
                ],
            ],
        ];
    }
}
