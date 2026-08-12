<?php

namespace Database\Seeders;

use App\Models\Ajuste;
use App\Models\Categoria;
use App\Models\Grupo;
use App\Models\GrupoOpcion;
use App\Models\Opcion;
use App\Models\Producto;
use App\Models\Promocion;
use App\Models\Variante;
use App\Support\Tema;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MenuSeeder extends Seeder
{
    /**
     * Menú REAL de La tierra del café (tomado del mockup del dueño).
     * Formato de cada producto:
     *   ['n' => nombre, 's' => categoria, 'p' => precio único | 'pv' => [[etiqueta, precio], ...],
     *    'c' => 1 si contiene café, 'out' => 1 si agotado, 'ing' => ingredientes,
     *    'op' => [opciones de "elige una"] ]
     */
    public function run(): void
    {
        DB::transaction(function () {
            // ---------- 1. Grupos + categorías ----------
            $mapaCat = [];   // nombre de categoría => id
            foreach ($this->grupos() as $gi => [$nombre, $slug, $subtitulo, $cats]) {
                $grupo = Grupo::create([
                    'nombre'    => $nombre,
                    'slug'      => $slug,
                    'subtitulo' => $subtitulo,
                    'orden'     => $gi,
                ]);
                foreach ($cats as $ci => $nombreCat) {
                    $cat = Categoria::create([
                        'grupo_id' => $grupo->id,
                        'nombre'   => $nombreCat,
                        'orden'    => $ci,
                    ]);
                    $mapaCat[$nombreCat] = $cat->id;
                }
            }

            // ---------- 2. Productos ----------
            $ordenPorCat = [];
            foreach ($this->productos() as $def) {
                $catId = $mapaCat[$def['s']];
                $orden = $ordenPorCat[$catId] = ($ordenPorCat[$catId] ?? -1) + 1;
                $this->crearProducto($catId, $def, $orden);
            }

            // ---------- 3. Promociones y ajustes ----------
            $this->promociones();
            $this->ajustes();
        });
    }

    private function crearProducto(int $catId, array $def, int $orden): void
    {
        $producto = Producto::create([
            'categoria_id'  => $catId,
            'nombre'        => $def['n'],
            'ingredientes'  => $def['ing'] ?? null,
            'contiene_cafe' => ($def['c'] ?? 0) === 1,
            'disponible'    => ! ($def['out'] ?? 0),
            'orden'         => $orden,
        ]);

        if (isset($def['pv'])) {
            foreach ($def['pv'] as $vi => [$etiqueta, $precio]) {
                Variante::create([
                    'producto_id' => $producto->id,
                    'etiqueta'    => $etiqueta,
                    'precio'      => $precio,
                    'orden'       => $vi,
                ]);
            }
        } else {
            // Precio único: una variante con etiqueta vacía (una sola fuente de verdad).
            Variante::create([
                'producto_id' => $producto->id,
                'etiqueta'    => '',
                'precio'      => $def['p'],
                'orden'       => 0,
            ]);
        }

        if (isset($def['op'])) {
            $grupoOp = GrupoOpcion::create([
                'producto_id' => $producto->id,
                'titulo'      => 'Elige una opción',
                'min'         => 1,
                'max'         => 1,
            ]);
            foreach ($def['op'] as $nombreOp) {
                Opcion::create([
                    'grupo_opcion_id' => $grupoOp->id,
                    'nombre'          => $nombreOp,
                    'precio_extra'    => 0,
                ]);
            }
        }
    }

    private function grupos(): array
    {
        return [
            ['Café', 'cafe', 'Nuestro grano de especialidad',
                ['Expressos 4 oz', 'Clásicos 16 oz', 'Capuchinos 16 oz', 'Lattes 16 oz']],
            ['Fríos', 'frios', 'Para el calor',
                ['Frappes 16 oz', 'Malteadas 18 oz', 'Sodas Italianas', 'Ada’s', 'Smoothies']],
            ['Otras bebidas', 'bebidas', 'Chocolates, tés y más',
                ['Chocolates 16 oz', 'Infusiones 16 oz', 'Otros', 'Embotellados']],
            ['Desayunos', 'desayunos', 'Solo por las mañanas',
                ['Desayunos LTC']],
            ['Salados', 'salados', 'Hechos al momento',
                ['Sándwiches', 'Paninis', 'Emparedados', 'Pan Pizza', 'Bagels', 'Ensaladas', 'Crepas Saladas']],
            ['Dulces', 'dulces', 'Crepas, waffles y postres',
                ['Crepas y Waffles', 'Bisquets', 'Repostería']],
            ['Extras', 'extras', 'Para acompañar',
                ['Extras']],
        ];
    }

    private function productos(): array
    {
        return [
            // ---- Café ----
            ['s' => 'Expressos 4 oz', 'n' => 'Expresso', 'p' => 33, 'c' => 1],
            ['s' => 'Expressos 4 oz', 'n' => 'Expresso Dopio', 'p' => 36, 'c' => 1],
            ['s' => 'Expressos 4 oz', 'n' => 'Expresso Macchiato', 'p' => 39, 'c' => 1],
            ['s' => 'Clásicos 16 oz', 'n' => 'Americano', 'pv' => [['Caliente', 48], ['Frío', 73]], 'c' => 1],
            ['s' => 'Clásicos 16 oz', 'n' => 'Lechero', 'pv' => [['Caliente', 63], ['Frío', 88]], 'c' => 1],
            ['s' => 'Clásicos 16 oz', 'n' => 'Capuchino', 'pv' => [['Caliente', 63], ['Frío', 88]], 'c' => 1],
            ['s' => 'Clásicos 16 oz', 'n' => 'Latte', 'pv' => [['Caliente', 69], ['Frío', 94]], 'c' => 1],
            ['s' => 'Capuchinos 16 oz', 'n' => 'Capuchino Baileys', 'p' => 119, 'c' => 1],
            ['s' => 'Capuchinos 16 oz', 'n' => 'Capuchino Rompope', 'p' => 89, 'c' => 1],
            ['s' => 'Capuchinos 16 oz', 'n' => 'Capuchino Cremoso', 'p' => 89, 'c' => 1],
            ['s' => 'Capuchinos 16 oz', 'n' => 'Capuchino con Esencia', 'p' => 76, 'c' => 1,
                'op' => ['Amaretto', 'Avellana', 'Cajeta', 'Caramelo', 'Menta', 'Vainilla', 'Crema Irlandesa']],
            ['s' => 'Lattes 16 oz', 'n' => 'Latte Bombón', 'pv' => [['Caliente', 82], ['Frío', 107]], 'c' => 1],
            ['s' => 'Lattes 16 oz', 'n' => 'Latte Matcha', 'pv' => [['Caliente', 102], ['Frío', 127]], 'out' => 1],
            ['s' => 'Lattes 16 oz', 'n' => 'Latte Chai', 'pv' => [['Caliente', 102], ['Frío', 127]]],
            ['s' => 'Lattes 16 oz', 'n' => 'Latte Taro', 'pv' => [['Caliente', 102], ['Frío', 127]]],
            ['s' => 'Lattes 16 oz', 'n' => 'Latte con Esencia', 'pv' => [['Caliente', 82], ['Frío', 107]], 'c' => 1,
                'op' => ['Amaretto', 'Avellana', 'Cajeta', 'Vainilla', 'Caramelo', 'Menta', 'Crema Irlandesa']],

            // ---- Fríos ----
            ['s' => 'Frappes 16 oz', 'n' => 'Frappes Clásicos', 'p' => 115, 'ing' => 'Incluye crema batida.',
                'op' => ['Frapuchino', 'Galleta', 'Moka', 'Plátano', 'Piña-Coco', 'Cajeta', 'Caramelo', 'Chocolate', 'Fresa']],
            ['s' => 'Frappes 16 oz', 'n' => 'Frappe Aldochino', 'p' => 124, 'c' => 1, 'ing' => 'Incluye crema batida.'],
            ['s' => 'Frappes 16 oz', 'n' => 'Frappe de Nuez', 'p' => 124, 'ing' => 'Incluye crema batida.'],
            ['s' => 'Frappes 16 oz', 'n' => 'Frappe Matcha', 'p' => 141, 'ing' => 'Incluye crema batida.'],
            ['s' => 'Frappes 16 oz', 'n' => 'Frappe Taro', 'p' => 141, 'ing' => 'Incluye crema batida.'],
            ['s' => 'Frappes 16 oz', 'n' => 'Frappe Chai', 'p' => 141, 'ing' => 'Incluye crema batida.'],
            ['s' => 'Malteadas 18 oz', 'n' => 'Malteadas Clásicas', 'p' => 124, 'ing' => 'Incluye crema batida.',
                'op' => ['Fresa', 'Chocolate', 'Vainilla', 'Galleta']],
            ['s' => 'Malteadas 18 oz', 'n' => 'Malteada LTC (Café)', 'p' => 134, 'c' => 1, 'ing' => 'Incluye crema batida.'],
            ['s' => 'Malteadas 18 oz', 'n' => 'Malteada Mazapán', 'p' => 147, 'ing' => 'Incluye crema batida.'],
            ['s' => 'Malteadas 18 oz', 'n' => 'Malteada Rompope', 'p' => 167, 'ing' => 'Incluye crema batida.'],
            ['s' => 'Malteadas 18 oz', 'n' => 'Malteada Kinder Bueno', 'p' => 180, 'ing' => 'Incluye crema batida.'],
            ['s' => 'Malteadas 18 oz', 'n' => 'Malteada Chocomenta', 'p' => 180, 'ing' => 'Incluye crema batida.'],
            ['s' => 'Malteadas 18 oz', 'n' => 'Malteada Ferrero', 'p' => 186, 'ing' => 'Incluye crema batida.'],
            ['s' => 'Malteadas 18 oz', 'n' => 'Malteada Baileys', 'p' => 186, 'ing' => 'Incluye crema batida.'],
            ['s' => 'Sodas Italianas', 'n' => 'Mora Azul', 'p' => 95],
            ['s' => 'Sodas Italianas', 'n' => 'Manzana Verde', 'p' => 95],
            ['s' => 'Sodas Italianas', 'n' => 'Extra Perlas', 'p' => 25],
            ['s' => 'Ada’s', 'n' => 'Naranjada', 'p' => 85, 'op' => ['Mineral', 'Natural']],
            ['s' => 'Ada’s', 'n' => 'Limonada', 'p' => 85, 'op' => ['Mineral', 'Natural']],
            ['s' => 'Smoothies', 'n' => 'Smoothie de Mango', 'p' => 95, 'op' => ['Con chamoy', 'Sin chamoy']],
            ['s' => 'Smoothies', 'n' => 'Smoothie de Fresa', 'p' => 95, 'op' => ['Con chamoy', 'Sin chamoy']],

            // ---- Otras bebidas ----
            ['s' => 'Chocolates 16 oz', 'n' => 'Tradicional', 'pv' => [['Caliente', 82], ['Frío', 107]]],
            ['s' => 'Chocolates 16 oz', 'n' => 'Choco Menta', 'pv' => [['Caliente', 98], ['Frío', 123]]],
            ['s' => 'Chocolates 16 oz', 'n' => 'Choco Bombón', 'pv' => [['Caliente', 92], ['Frío', 117]]],
            ['s' => 'Chocolates 16 oz', 'n' => 'Chocolate Amargo', 'pv' => [['Caliente', 78], ['Frío', 101]]],
            ['s' => 'Chocolates 16 oz', 'n' => 'Chocolate Submarino', 'pv' => [['Caliente', 98], ['Frío', 123]]],
            ['s' => 'Chocolates 16 oz', 'n' => 'Moka', 'pv' => [['Caliente', 82], ['Frío', 107]], 'c' => 1,
                'op' => ['Chocolate obscuro', 'Chocolate blanco']],
            ['s' => 'Infusiones 16 oz', 'n' => 'Tés Clásicos', 'pv' => [['Caliente', 37], ['Frío', 62]],
                'op' => ['Jamaica', 'Manzanilla', 'Canela', 'Hierbabuena', 'Azahares', 'Limón']],
            ['s' => 'Infusiones 16 oz', 'n' => 'Té de Menta Relajante', 'pv' => [['Caliente', 49], ['Frío', 74]]],
            ['s' => 'Infusiones 16 oz', 'n' => 'Tisanas Frutales', 'pv' => [['Caliente', 61], ['Frío', 86]],
                'op' => ['Manzana Kiwi', 'Mango', 'Frutos Rojos']],
            ['s' => 'Otros', 'n' => 'Affogato', 'p' => 95, 'c' => 1],
            ['s' => 'Otros', 'n' => 'Café Descafeinado', 'p' => 5, 'c' => 1],
            ['s' => 'Otros', 'n' => 'Carga Extra de Café', 'p' => 10, 'c' => 1],
            ['s' => 'Otros', 'n' => 'Leche Vegetal', 'p' => 15],
            ['s' => 'Otros', 'n' => 'Vaso de Leche', 'p' => 25],
            ['s' => 'Otros', 'n' => 'Crema Batida', 'p' => 25],
            ['s' => 'Embotellados', 'n' => 'Bonafont', 'p' => 20],
            ['s' => 'Embotellados', 'n' => 'Del Valle', 'p' => 25],
            ['s' => 'Embotellados', 'n' => 'Peñafiel', 'p' => 25],
            ['s' => 'Embotellados', 'n' => 'Coca Cola', 'p' => 30],
            ['s' => 'Embotellados', 'n' => 'Perrier', 'p' => 45, 'out' => 1],

            // ---- Desayunos ----
            ['s' => 'Desayunos LTC', 'n' => 'Los de Siempre', 'p' => 120,
                'ing' => 'Chilaquiles o enchiladas bañados en salsa verde o roja, con crema, queso panela y cebolla.',
                'op' => ['Pollo', '2 Huevos']],
            ['s' => 'Desayunos LTC', 'n' => 'Del Campo', 'p' => 99,
                'ing' => '3 huevos revueltos con frijoles negros refritos y 3 tortillas de maíz.',
                'op' => ['Pollo', 'Jamón', 'Salchicha', 'A la mexicana']],
            ['s' => 'Desayunos LTC', 'n' => 'Bowl', 'p' => 129,
                'ing' => 'Tazón de avena con yogurt griego, miel, plátano, chispas de chocolate, fresa, zarzamora y frambuesa.'],
            ['s' => 'Desayunos LTC', 'n' => 'Del Patrón', 'p' => 180,
                'ing' => 'Chilaquiles (con o sin pollo) con omelette de jamón con queso.',
                'op' => ['Capuchino o Lechero', 'Café Americano', 'Fruta picada', 'Té']],

            // ---- Salados ----
            ['s' => 'Sándwiches', 'n' => 'Club LTC', 'p' => 151, 'ing' => 'Club sándwich acompañado de papas estilo Ruffles.'],
            ['s' => 'Sándwiches', 'n' => 'Triple de Atún', 'p' => 151, 'ing' => 'Queso manchego, atún, aceitunas negras, cebolla, aguacate y espinaca.'],
            ['s' => 'Sándwiches', 'n' => 'Triple Benji', 'p' => 151, 'ing' => 'Queso manchego, jamón, panela, salchicha, piña y aguacate.'],
            ['s' => 'Sándwiches', 'n' => 'Triple de Pollo', 'p' => 134, 'ing' => 'Manchego, pollo deshebrado, cebolla, jitomate, lechuga y espinaca.'],
            ['s' => 'Sándwiches', 'n' => 'Triple de Jamón', 'p' => 128, 'ing' => 'Queso manchego, jamón, cebolla, pepino, jitomate y lechuga.'],
            ['s' => 'Paninis', 'n' => 'Panini Pesto', 'p' => 134, 'ing' => 'Pollo deshebrado, salsa pesto, jitomate y manchego en chapata.'],
            ['s' => 'Paninis', 'n' => 'Panini Chipotludo', 'p' => 134, 'ing' => 'Pollo deshebrado, philadelphia, salsa chipotle y manchego en chapata.'],
            ['s' => 'Paninis', 'n' => 'Panini Funghi', 'p' => 128, 'ing' => 'Manchego, champiñones y espinaca en chapata de mantequilla.'],
            ['s' => 'Paninis', 'n' => 'Panini New York', 'p' => 111, 'ing' => 'Manchego, jamón y philadelphia en chapata de mantequilla.'],
            ['s' => 'Emparedados', 'n' => 'Baguette Clásica', 'p' => 151, 'ing' => 'Mayonesa, manchego, jamón, cebolla, pepino, jitomate, aguacate, lechuga y papas.'],
            ['s' => 'Emparedados', 'n' => 'Cuernito', 'p' => 86, 'ing' => 'Queso manchego, jamón, cebolla, jitomate y lechuga.'],
            ['s' => 'Emparedados', 'n' => 'Molletes Clásicos (4 pz)', 'p' => 102],
            ['s' => 'Emparedados', 'n' => 'Jamonetes (4 pz)', 'p' => 115],
            ['s' => 'Emparedados', 'n' => 'Salchilletes (4 pz)', 'p' => 115],
            ['s' => 'Emparedados', 'n' => 'Polletes (4 pz)', 'p' => 128],
            ['s' => 'Pan Pizza', 'n' => 'Pan Pizza de Pollo (4 pz)', 'p' => 155, 'ing' => 'Espinaca, pollo deshebrado, manchego y jitomate, en pan de baguette.'],
            ['s' => 'Pan Pizza', 'n' => 'Pan Pizza Hawaiano (4 pz)', 'p' => 155, 'ing' => 'Jamón, queso manchego y pepperoni, en pan de baguette.'],
            ['s' => 'Bagels', 'n' => 'Bagel de Jamón Serrano', 'p' => 186, 'ing' => 'Philadelphia, jamón serrano y aguacate.', 'out' => 1],
            ['s' => 'Bagels', 'n' => 'Bagel de Pepperoni', 'p' => 115, 'ing' => 'Philadelphia, pepperoni y manchego.'],
            ['s' => 'Bagels', 'n' => 'Bagel de Frutos Rojos', 'p' => 133, 'ing' => 'Philadelphia, mermelada de frutos rojos, fresa, arándanos y nuez.'],
            ['s' => 'Ensaladas', 'n' => 'Ensalada de la Casa', 'p' => 188, 'ing' => 'Lechuga, espinaca, pollo, panela, fresa, uva, arándanos, nuez y crotones.'],
            ['s' => 'Ensaladas', 'n' => 'Ensalada Trampa', 'p' => 188, 'ing' => 'Lechuga, espinaca, pollo, pepino, jitomate, aguacate, panela, jamón, nuez y crotones.'],
            ['s' => 'Crepas Saladas', 'n' => 'Crepa Pepperoni', 'p' => 104, 'ing' => 'Queso manchego, pepperoni y salsa de pizza opcional.'],
            ['s' => 'Crepas Saladas', 'n' => 'Crepa Hawaiana', 'p' => 104, 'ing' => 'Queso manchego, jamón y piña.'],
            ['s' => 'Crepas Saladas', 'n' => 'Crepa 3 Quesos', 'p' => 133, 'ing' => 'Philadelphia, queso panela, queso manchego y piña.'],

            // ---- Extras ----
            ['s' => 'Extras', 'n' => 'Guacamole Extra', 'p' => 30],
            ['s' => 'Extras', 'n' => 'Papas Extra', 'p' => 25],
            ['s' => 'Extras', 'n' => 'Pepperoni', 'p' => 20],
            ['s' => 'Extras', 'n' => 'Salsa de Pizza', 'p' => 15],
            ['s' => 'Extras', 'n' => 'Philadelphia Extra', 'p' => 30],
            ['s' => 'Extras', 'n' => 'Nutella Extra', 'p' => 30],
            ['s' => 'Extras', 'n' => 'Fruta Extra', 'p' => 25],

            // ---- Dulces ----
            ['s' => 'Crepas y Waffles', 'n' => 'Sencilla', 'pv' => [['Crepa', 117], ['Waffle', 91]], 'ing' => 'Philadelphia o Nutella.'],
            ['s' => 'Crepas y Waffles', 'n' => 'Personalizada', 'pv' => [['Crepa', 139], ['Waffle', 115]], 'ing' => 'Philadelphia o Nutella y 1 fruta.'],
            ['s' => 'Crepas y Waffles', 'n' => 'Ying Yang', 'pv' => [['Crepa', 139], ['Waffle', 115]], 'ing' => 'Philadelphia y Nutella.'],
            ['s' => 'Crepas y Waffles', 'n' => 'Frutal', 'pv' => [['Crepa', 173], ['Waffle', 149]], 'ing' => 'Philadelphia o Nutella y 3 frutas.'],
            ['s' => 'Crepas y Waffles', 'n' => 'Combinada', 'pv' => [['Crepa', 117], ['Waffle', 117]], 'ing' => 'Philadelphia con cajeta o mermelada.'],
            ['s' => 'Crepas y Waffles', 'n' => 'Chongos Zamoranos', 'pv' => [['Crepa', 153], ['Waffle', 153]], 'ing' => 'Con Philadelphia.'],
            ['s' => 'Crepas y Waffles', 'n' => 'Kinder Delice', 'pv' => [['Crepa', 153]], 'ing' => 'Con Philadelphia y Nutella.', 'out' => 1],
            ['s' => 'Crepas y Waffles', 'n' => 'Gansito', 'pv' => [['Crepa', 153]], 'ing' => 'Con Philadelphia, Nutella y mermelada.'],
            ['s' => 'Bisquets', 'n' => 'Bisquet Clásico', 'p' => 60, 'ing' => 'Mantequilla con azúcar.'],
            ['s' => 'Bisquets', 'n' => 'Bisquet con Mermelada', 'p' => 60, 'ing' => 'Fresa o zarzamora.'],
            ['s' => 'Bisquets', 'n' => 'Bisquet Combinado', 'p' => 77, 'ing' => 'Philadelphia con mermelada.'],
            ['s' => 'Repostería', 'n' => 'Pastel Bruce', 'p' => 89, 'out' => 1],
            ['s' => 'Repostería', 'n' => 'Pastel de Zanahoria', 'p' => 79],
            ['s' => 'Repostería', 'n' => 'Cheese Cake Frambuesa', 'p' => 79],
            ['s' => 'Repostería', 'n' => 'Cheese Cake Caramelo', 'p' => 79],
            ['s' => 'Repostería', 'n' => 'Panqué de Mantequilla', 'p' => 42],
            ['s' => 'Repostería', 'n' => 'Galleta con Trozos de Chocolate', 'p' => 20],
            ['s' => 'Repostería', 'n' => 'Mini Dona con Canela', 'p' => 5],
            ['s' => 'Repostería', 'n' => 'Mini Browni', 'p' => 10, 'out' => 1],
        ];
    }

    private function promociones(): void
    {
        $promos = [
            ['Rosca rellena de nata y crema', 'Rebanada o pieza completa, sobre pedido.', false, '2026-01-01', '2026-01-15'],
            ['Pan de muerto marmoleado', 'Nuestra receta de casa, por tiempo limitado.', false, '2026-10-20', '2026-11-05'],
            ['Martes de bisquet', 'Bisquet clásico con cualquier café de 16 oz a precio especial.', true, null, null],
            ['Ponche Navideño', 'Servido caliente, con fruta de temporada.', false, '2026-12-01', '2026-12-24'],
        ];

        foreach ($promos as $i => [$titulo, $descripcion, $fija, $inicia, $termina]) {
            Promocion::create([
                'titulo'      => $titulo,
                'descripcion' => $descripcion,
                'fija'        => $fija,
                'inicia'      => $inicia,
                'termina'     => $termina,
                'activa'      => true,
                'orden'       => $i,
            ]);
        }
    }

    private function ajustes(): void
    {
        // Datos de demostración: una cafetería de ejemplo con la plantilla en
        // sus valores de fábrica, para que se vea cómo queda recién instalada.
        $valores = [
            'nombre'          => 'La tierra del café',
            'frase'           => 'Todo nuestro menú, siempre al día',
            'social'          => '@latierradelcafe',
            'tema'            => 'claro',
            'tipografia'      => 'moderna',
            'forma'           => 'suave',
            'nota_pie'        => 'Precios en pesos. Repostería y algunos productos sujetos a disponibilidad.',
            'color_principal' => Tema::COLORES['color_principal'],
            'color_acento'    => Tema::COLORES['color_acento'],
            'color_ingr'      => Tema::COLORES['color_ingr'],
            'color_fondo'     => Tema::COLORES['color_fondo'],
        ];

        foreach ($valores as $clave => $valor) {
            Ajuste::updateOrCreate(['clave' => $clave], ['valor' => $valor]);
        }
    }
}
