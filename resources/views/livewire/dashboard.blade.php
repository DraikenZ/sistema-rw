@php
    $dot = ['libre' => 'bg-emerald-500', 'reservada' => 'bg-blue-700', 'ocupada' => 'bg-red-600', 'limpieza' => 'bg-amber-500', 'mantencion' => 'bg-slate-500'];
    $label = ['libre' => 'Disponible', 'reservada' => 'Reservada', 'ocupada' => 'Ocupada', 'limpieza' => 'Limpieza', 'mantencion' => 'Mantención'];
    $money = fn ($n) => '$' . number_format($n, 0, ',', '.');
    $circ = 175.93;
    $dash = round($occupancy / 100 * $circ, 1);
@endphp

<div class="space-y-6 p-6">

    {{-- Encabezado --}}
    <section class="relative mb-6 overflow-hidden rounded-2xl bg-forest px-6 py-7 text-ivory">
        <div class="rw-forest rw-fade-l absolute inset-y-0 right-0 w-2/3" aria-hidden="true"></div>
        <div class="relative flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-ivory/75">Mesa de operaciones</p>
                <h1 class="text-2xl font-extrabold sm:text-3xl">{{ $greeting }}, {{ $firstName }}!</h1>
                <p class="mt-1 text-sm text-ivory/80">{{ $dateLabel }} · resumen operativo de hoy</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('checkin.new') }}" class="rounded-lg bg-terracotta-600 px-4 py-2 text-sm font-bold text-white hover:bg-terracotta-700">Check-in exprés</a>
                <a href="{{ route('rooms.board') }}" class="rounded-lg border border-ivory/40 px-4 py-2 text-sm font-bold text-ivory hover:bg-ivory/10">Ver semáforo</a>
            </div>
        </div>
    </section>

    {{-- Tarjetas --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">Check-in hoy</p>
            <p class="mt-2 flex items-baseline gap-2">
                <span class="text-4xl font-bold text-slate-900">{{ $arrivalsCount }}</span>
                <span class="text-slate-500">llegadas</span>
                @if ($pendingArrivalsCount)
                    <span class="rounded bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800">{{ $pendingArrivalsCount }} pendientes</span>
                @endif
            </p>
            <p class="mt-3 text-xs text-slate-500">
                {{ $firstArrival ? 'Primer arribo: ' . substr($firstArrival, 0, 5) . ' hrs' : 'Sin llegadas pendientes' }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">Check-out hoy</p>
            <p class="mt-2 flex items-baseline gap-2">
                <span class="text-4xl font-bold text-slate-900">{{ $departuresCount }}</span>
                <span class="text-slate-500">salidas</span>
                @if ($departuresWithBalance)
                    <span class="rounded bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">{{ $departuresWithBalance }} con saldo</span>
                @endif
            </p>
            <p class="mt-3 text-xs text-slate-500">
                {{ $firstDeparture ? 'Próxima salida: ' . substr($firstDeparture, 0, 5) . ' hrs' : 'Sin salidas pendientes' }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">Huéspedes en hotel</p>
            <p class="mt-2 flex items-baseline gap-2">
                <span class="text-4xl font-bold text-slate-900">{{ $guestsInHotel }}</span>
                <span class="text-slate-500">alojados</span>
            </p>
            <p class="mt-3 text-xs text-slate-500">
                Habitaciones ocupadas:
                @foreach ($byBuilding as $buildingId => $b)
                    {{ substr($roomsByBuilding[$buildingId]->first()->building->name, -1) }} {{ $b['occupied'] }}{{ ! $loop->last ? ' ·' : '' }}
                @endforeach
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-500">Tasa de ocupación</p>
            <div class="mt-2 flex items-center justify-between gap-3">
                <div>
                    <p class="text-4xl font-bold text-slate-900">{{ $occupancy }}%</p>
                    <p class="text-xs text-slate-500">{{ $counts['ocupada'] }} de {{ $totalRooms }} habitaciones</p>
                </div>
                <div class="relative h-16 w-16 shrink-0">
                    <svg viewBox="0 0 72 72" class="h-16 w-16 -rotate-90">
                        <circle cx="36" cy="36" r="28" fill="none" stroke="#e2e8f0" stroke-width="8" />
                        <circle cx="36" cy="36" r="28" fill="none" stroke="#059669" stroke-width="8"
                                stroke-linecap="round" stroke-dasharray="{{ $dash }} {{ $circ }}" />
                    </svg>
                    <span class="absolute inset-0 grid place-items-center text-xs font-bold text-slate-700">{{ $counts['ocupada'] }}/{{ $totalRooms }}</span>
                </div>
            </div>
            <p class="mt-3 text-xs text-slate-500">
                @foreach ($byBuilding as $buildingId => $b)
                    Edif. {{ substr($roomsByBuilding[$buildingId]->first()->building->name, -1) }}: {{ $b['occupied'] }}/{{ $b['total'] }}{{ ! $loop->last ? ' ·' : '' }}
                @endforeach
            </p>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        {{-- Calendario mensual --}}
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white p-5 xl:col-span-2 xl:col-start-1 xl:row-start-1">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Calendario de movimientos</h2>
                    <p class="text-xs text-slate-500">Llegadas y salidas del mes · toca un día para ver su detalle</p>
                </div>
                <div class="flex items-center gap-1 rounded-lg border border-slate-200 p-1">
                    <button type="button" wire:click="shiftMonth(-1)" class="rounded px-3 py-1.5 text-slate-600 hover:bg-slate-100" aria-label="Mes anterior">‹</button>
                    <span class="min-w-[9rem] text-center text-sm font-bold text-slate-900" aria-live="polite">{{ $monthLabel }}</span>
                    <button type="button" wire:click="shiftMonth(1)" class="rounded px-3 py-1.5 text-slate-600 hover:bg-slate-100" aria-label="Mes siguiente">›</button>
                    <button type="button" wire:click="goToday" class="rounded bg-slate-100 px-3 py-1.5 text-sm font-semibold text-slate-800 hover:bg-slate-200">Hoy</button>
                </div>
            </div>

            <div class="mt-4 grid grid-cols-7 gap-1 text-center text-xs font-bold uppercase text-slate-500">
                @foreach (['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $w)
                    <div class="py-1">{{ $w }}</div>
                @endforeach
            </div>

            <div class="grid grid-cols-7 gap-1">
                @foreach ($weeks as $week)
                    @foreach ($week as $day)
                        <button type="button" wire:key="day-{{ $day['date'] }}" wire:click="selectDay('{{ $day['date'] }}')"
                                aria-label="{{ $day['label'] }}: {{ $day['in'] }} llegadas, {{ $day['out'] }} salidas"
                                @if ($day['date'] === $selected) aria-current="date" @endif
                                class="flex min-h-[4.25rem] flex-col items-start gap-1 rounded-lg border p-1.5 text-left transition
                                    {{ $day['date'] === $selected ? 'border-lagoon bg-blue-50 ring-2 ring-lagoon' : 'border-slate-200 hover:bg-slate-100' }}
                                    {{ $day['inMonth'] ? '' : 'opacity-50' }}">
                            <span class="{{ $day['isToday'] ? 'grid h-6 w-6 place-items-center rounded-full bg-slate-900 text-xs font-bold text-white' : 'text-sm font-semibold text-slate-800' }}">{{ $day['day'] }}</span>
                            <span class="flex flex-wrap gap-1">
                                @if ($day['in'])
                                    <span class="rounded bg-blue-100 px-1.5 py-0.5 text-xs font-bold text-blue-800">↓ {{ $day['in'] }}</span>
                                @endif
                                @if ($day['out'])
                                    <span class="rounded bg-terracotta-100 px-1.5 py-0.5 text-xs font-bold text-terracotta-800">↑ {{ $day['out'] }}</span>
                                @endif
                            </span>
                        </button>
                    @endforeach
                @endforeach
            </div>

            <div class="mt-3 flex flex-wrap gap-4 text-xs text-slate-600">
                <span><span class="rounded bg-blue-100 px-1.5 py-0.5 font-bold text-blue-800">↓</span> Check-in (llegadas)</span>
                <span><span class="rounded bg-terracotta-100 px-1.5 py-0.5 font-bold text-terracotta-800">↑</span> Check-out (salidas)</span>
            </div>
            <div class="rw-ridge -mx-5 -mb-5 mt-3 h-12" aria-hidden="true"></div>
        </section>

        {{-- Movimientos del día --}}
        <section class="rounded-xl border border-slate-200 bg-white xl:col-span-2 xl:col-start-1 xl:row-start-2">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-5">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">
                        {{ $isToday ? 'Check-ins y Check-outs de hoy' : 'Check-ins y Check-outs · ' . $selectedLabel }}
                    </h2>
                    <p class="text-xs text-slate-500">Control de llegadas, salidas y pagos pendientes</p>
                </div>
                <div class="flex items-center gap-2">
                    @unless ($isToday)
                        <button type="button" wire:click="goToday" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-100">Volver a hoy</button>
                    @endunless
                    <span class="rounded bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">{{ $movements->count() }} movimientos</span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Huésped titular</th>
                            <th class="px-3 py-3 font-semibold">Habitación y pax</th>
                            <th class="px-3 py-3 font-semibold">Horario</th>
                            <th class="px-3 py-3 font-semibold">Servicios</th>
                            <th class="px-3 py-3 font-semibold">Pago</th>
                            <th class="px-5 py-3 font-semibold">Estado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($movements as $m)
                            @php $r = $m['reservation']; @endphp
                            <tr>
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-slate-900 text-xs font-bold text-white">
                                            {{ collect(explode(' ', $r->holder->full_name))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->join('') }}
                                        </div>
                                        <div>
                                            <a href="{{ $m['type'] === 'checkin' ? route('checkin.show', $r->id) : route('checkout', ['reservationId' => $r->id]) }}"
                                                class="font-semibold text-slate-900 hover:underline">{{ $r->holder->full_name }}</a>
                                            @if ($r->holder->document_number)
                                                <p class="text-xs text-slate-500">{{ strtoupper($r->holder->document_type) }} {{ $r->holder->document_number }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3">
                                    @foreach ($r->rooms as $room)
                                        <p class="text-slate-800">
                                            {{ substr($room->building->name, -1) }} ·
                                            {{ $room->building->naming_type === 'numero' ? 'Hab. ' : '' }}{{ $room->name }}
                                        </p>
                                    @endforeach
                                    <p class="text-xs text-slate-500">{{ $r->people_count }} personas</p>
                                </td>
                                <td class="px-3 py-3">
                                    <p class="font-semibold text-slate-900">{{ $m['time'] ? substr($m['time'], 0, 5) . ' hrs' : 'Sin hora' }}</p>
                                    <p class="text-xs {{ $m['type'] === 'checkin' ? 'text-emerald-700' : 'text-amber-700' }}">
                                        {{ $m['type'] === 'checkin' ? 'Check-in' : 'Check-out' }}
                                    </p>
                                </td>
                                <td class="px-3 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        @forelse ($r->serviceBookings as $sb)
                                            <span class="rounded bg-slate-100 px-2 py-1 text-xs text-slate-700">
                                                {{ $sb->service->name }}@if ($sb->start_time) {{ substr($sb->start_time, 0, 5) }}@endif
                                            </span>
                                        @empty
                                            <span class="text-xs text-slate-400">—</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="px-3 py-3">
                                    @if ($r->total_amount !== null)
                                        <p class="font-semibold text-slate-900">{{ $money($r->total_paid) }}</p>
                                        @if ($r->total_paid >= $r->total_amount)
                                            <p class="text-xs text-emerald-700">Pagado</p>
                                        @else
                                            <p class="text-xs text-red-600">Pendiente {{ $money($r->total_amount - $r->total_paid) }}</p>
                                        @endif
                                    @else
                                        <span class="text-xs text-slate-400">Sin monto</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $m['done'] ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $m['done'] ? 'Realizado' : 'Pendiente' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-slate-500">
                                    {{ $isToday ? 'No hay movimientos programados para hoy.' : 'No hay movimientos programados para este día.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Resumen del semáforo --}}
        <section class="rounded-xl border border-slate-200 bg-white p-5 xl:col-start-3 xl:row-start-1 xl:row-span-2">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold text-slate-900">Semáforo de habitaciones</h2>
                <a href="{{ route('rooms.board') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-900">Ver matriz completa →</a>
            </div>

            <div class="mt-4 flex flex-wrap gap-x-4 gap-y-1 rounded-lg bg-slate-50 p-3 text-xs text-slate-700">
                @foreach ($label as $key => $text)
                    <span class="flex items-center gap-1.5">
                        <span class="h-2 w-2 rounded-full {{ $dot[$key] }}"></span>{{ $text }} ({{ $counts[$key] }})
                    </span>
                @endforeach
            </div>

            @foreach ($roomsByBuilding as $buildingId => $group)
                <div class="mt-5">
                    <div class="mb-2 flex items-center justify-between text-xs">
                        <span class="font-semibold text-slate-700">{{ $group->first()->building->name }}</span>
                        <span class="text-slate-500">{{ $group->count() }} unidades</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ($group as $room)
                            @php
                                $st = $statuses[$room->id];
                                $res = $room->reservations->first();
                                $note = match ($st) {
                                    'ocupada' => \Illuminate\Support\Str::limit($res?->holder->full_name ?? 'En estadía', 16),
                                    'reservada' => 'Llega ' . ($res?->arrival_time ? substr($res->arrival_time, 0, 5) : ''),
                                    'limpieza' => 'Housekeeping',
                                    'mantencion' => 'Fuera de servicio',
                                    default => 'Lista para asignar',
                                };
                            @endphp
                            <div class="rounded-lg bg-slate-50 p-2.5 text-xs">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="font-semibold text-slate-900">
                                        {{ $room->building->naming_type === 'numero' ? 'Hab. ' : '' }}{{ $room->name }}
                                    </span>
                                    <span class="h-2 w-2 shrink-0 rounded-full {{ $dot[$st] }}"></span>
                                </div>
                                <p class="mt-0.5 text-slate-500">{{ $note }}</p>
                                @if ($res && in_array($st, ['ocupada', 'reservada']))
                                    <p class="text-slate-500">Pax: {{ $res->people_count }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </section>
    </div>
</div>