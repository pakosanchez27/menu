<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Productos y disponibilidad
        </h2>
    </x-slot>

    {{-- Toast: escucha el evento global 'aviso' que dispara cada toggle --}}
    <div x-data="{ msg: '', show: false, t: null }"
         @aviso.window="msg = $event.detail; show = true; clearTimeout(t); t = setTimeout(() => show = false, 2500)"
         x-cloak
         class="fixed bottom-6 right-6 z-50">
        <div x-show="show" x-transition
             class="bg-gray-900 text-white text-sm px-4 py-3 rounded-lg shadow-lg max-w-xs"
             x-text="msg"></div>
    </div>

    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">

            @foreach ($grupos as $grupo)
                <section class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="px-6 py-3 border-b bg-gray-50">
                        <h3 class="font-semibold text-gray-800">{{ $grupo->nombre }}</h3>
                    </div>

                    @foreach ($grupo->categorias as $categoria)
                        <div class="px-6 pt-4 text-xs font-semibold uppercase tracking-wide text-gray-400">
                            {{ $categoria->nombre }}
                        </div>

                        <table class="w-full text-sm">
                            <tbody>
                                @foreach ($categoria->productos as $p)
                                    <tr class="border-b last:border-0 hover:bg-gray-50">
                                        <td class="px-6 py-3">
                                            <div class="font-medium text-gray-800">
                                                {{ $p->nombre }}
                                                @if ($p->contiene_cafe)
                                                    <span class="ml-1 text-[10px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-700">café</span>
                                                @endif
                                                @if ($p->destacado)
                                                    <span class="ml-1 text-[10px] px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700">destacado</span>
                                                @endif
                                            </div>
                                            @if ($p->ingredientes)
                                                <div class="text-xs text-red-500">{{ $p->ingredientes }}</div>
                                            @endif
                                        </td>

                                        <td class="px-6 py-3 text-gray-600 whitespace-nowrap">
                                            @foreach ($p->variantes as $v)
                                                <span class="inline-block mr-2">
                                                    @if ($v->etiqueta) <span class="text-gray-400">{{ $v->etiqueta }}</span> @endif
                                                    ${{ number_format($v->precio, 0) }}
                                                </span>
                                            @endforeach
                                        </td>

                                        {{-- El toggle, con rollback ante fallo de red --}}
                                        <td class="px-6 py-3 text-right">
                                            <label class="inline-flex items-center cursor-pointer"
                                                   x-data="{ disp: {{ $p->disponible ? 'true' : 'false' }}, cargando: false }">
                                                <input type="checkbox" class="sr-only peer"
                                                    x-model="disp" :disabled="cargando"
                                                    @change="
                                                        cargando = true;
                                                        fetch('{{ route('panel.productos.disp', $p) }}', {
                                                            method: 'PATCH',
                                                            headers: {
                                                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                                                'Accept': 'application/json'
                                                            }
                                                        })
                                                        .then(r => { if (!r.ok) throw new Error(); return r.json(); })
                                                        .then(d => { disp = d.disponible; $dispatch('aviso', d.mensaje); })
                                                        .catch(() => { disp = !disp; $dispatch('aviso', 'No se pudo guardar'); })
                                                        .finally(() => cargando = false);
                                                    ">
                                                <div class="relative w-11 h-6 bg-gray-300 rounded-full
                                                            peer-checked:bg-emerald-500
                                                            peer-disabled:opacity-50
                                                            after:content-[''] after:absolute after:top-0.5 after:left-0.5
                                                            after:bg-white after:rounded-full after:h-5 after:w-5
                                                            after:transition-all peer-checked:after:translate-x-5"></div>
                                                <span class="ml-3 text-xs text-gray-500"
                                                      x-text="disp ? 'Disponible' : 'Agotado'"></span>
                                            </label>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endforeach
                </section>
            @endforeach

        </div>
    </div>
</x-app-layout>
