<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Panel — La tierra del café
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                @php
                    $tarjetas = [
                        ['Grupos', $stats['grupos'], 'text-gray-800'],
                        ['Categorías', $stats['categorias'], 'text-gray-800'],
                        ['Productos', $stats['productos'], 'text-gray-800'],
                        ['Agotados', $stats['agotados'], 'text-red-600'],
                        ['Destacados', $stats['destacados'], 'text-amber-600'],
                        ['Promos vigentes', $stats['promos'], 'text-emerald-600'],
                    ];
                @endphp

                @foreach ($tarjetas as [$titulo, $valor, $color])
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-5">
                        <div class="text-sm text-gray-500">{{ $titulo }}</div>
                        <div class="mt-1 text-3xl font-bold {{ $color }}">{{ $valor }}</div>
                    </div>
                @endforeach
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold text-gray-800 mb-3">Accesos rápidos</h3>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('panel.productos.index') }}"
                       class="inline-flex items-center px-4 py-2 bg-gray-800 text-white text-sm rounded-md hover:bg-gray-700">
                        Productos y disponibilidad
                    </a>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
