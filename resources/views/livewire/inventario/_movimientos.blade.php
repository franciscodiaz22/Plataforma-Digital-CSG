@if ($movimientos->isEmpty())
    <x-vacio>Sin movimientos.</x-vacio>
@else
    <div class="-mx-4 -my-4 overflow-x-auto">
        <table class="tabla">
            <thead><tr><th>Fecha</th>@if($conArticulo)<th>Artículo</th>@endif<th>Tipo</th><th class="text-right">Cantidad</th><th>Usuario</th><th>Venta</th><th>Nota</th></tr></thead>
            <tbody>
            @foreach ($movimientos as $m)
                <tr>
                    <td class="whitespace-nowrap">@fecha($m->fecha, true)</td>
                    @if($conArticulo)<td>{{ $m->articulo() }}</td>@endif
                    <td><x-estado :valor="$m->tipo" /></td>
                    <td class="text-right font-bold {{ $m->cantidad > 0 ? 'text-emerald-700' : 'text-red-700' }}">{{ $m->cantidad > 0 ? '+' : '' }}{{ $m->cantidad }}</td>
                    <td>{{ $m->usuario?->nombre }}</td>
                    <td>@if ($m->venta_id) #{{ $m->venta_id }} @endif</td>
                    <td class="text-slate-600">{{ $m->nota }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
