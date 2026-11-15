@php
    $input = 'w-full rounded-lg border-slate-300 text-sm focus:border-slate-500 focus:ring-slate-500';
    $lbl = 'mb-1 block text-xs font-semibold text-slate-600';
    $money = fn ($n) => '$' . number_format((int) $n, 0, ',', '.');
    $initials = fn ($name) => collect(explode(' ', trim($name)))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->join('');
    $roomLabel = fn ($room) => substr($room->building->name, -1) . ' · ' . ($room->building->naming_type === 'numero' ? 'Hab. ' : '') . $room->name;
    $badge = [
        'reservado' => 'bg-blue-100 text-blue-800',
        'realizado' => 'bg-emerald-100 text-emerald-800',
        'cancelado' => 'bg-slate-200 text-slate-600',
    ];
    $filters = [
        '' => ['Todos', 'todos'],
        'en_estadia' => ['En estadía', 'en_estadia'],
        'salida_hoy' => ['Check-out hoy', 'salida_hoy'],
        'proxima' => ['Próxima llegada', 'proxima'],
    ];
@endphp

<div class="space-y-6 p-6">

    {{-- Encabezado --}}
    <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-200 bg-white p-5">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Directorio y ficha del huésped</h1>
            <p class="text-sm text-slate-500">Datos, historial, preferencias y servicios contratados</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
            <span class="rounded-full bg-slate-100 px-3 py-1.5 text-slate-700">En estadía: {{ $inHouse }} pax</span>
            <span class="rounded-full bg-slate-100 px-3 py-1.5 text-slate-700">Check-out hoy: {{ $departuresToday }}</span>
            <span class="rounded-full bg-slate-100 px-3 py-1.5 text-slate-700">Llegadas hoy: {{ $arrivalsToday }} pax</span>
            <button wire:click="startNew" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-bold text-white hover:bg-slate-800">+ Nuevo huésped</button>
        </div>
    </div>

    @if (session('ok'))
        <div class="rounded-lg bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('ok') }}</div>
    @endif

    <div class="grid gap-6 xl:grid-cols-3">

        {{-- Lista --}}
        <section class="space-y-3">
            <input type="search" wire:model.live.debounce.300ms="search" class="{{ $input }}" placeholder="Buscar por nombre, documento, correo o teléfono…">

            <div class="flex flex-wrap gap-1.5 text-xs font-semibold">
                @foreach ($filters as $key => [$text, $countKey])
                    <button wire:click="$set('filter', '{{ $key }}')"
                            class="rounded-full px-3 py-1.5 {{ $filter === $key ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                        {{ $text }} ({{ $counts[$countKey] }})
                    </button>
                @endforeach
            </div>

            <select wire:model.live="tag" class="{{ $input }}">
                <option value="">Todas las etiquetas</option>
                @foreach ($allTags as $t)
                    <option value="{{ $t->id }}">{{ $t->name }}</option>
                @endforeach
            </select>

            <div class="space-y-2">
                @forelse ($guests as $g)
                    @php
                        $active = $g->reservations->firstWhere('status', 'en_estadia') ?? $g->reservations->first();
                        $leavingToday = $active && $active->status === 'en_estadia' && $active->check_out_date->lte(today());
                    @endphp
                    <button type="button" wire:click="select({{ $g->id }})" wire:key="guest-{{ $g->id }}"
                            class="w-full rounded-lg border p-3 text-left {{ $selected && $selected->id === $g->id ? 'border-slate-900 bg-slate-50' : 'border-slate-200 bg-white hover:bg-slate-50' }}">
                        <div class="flex items-start gap-3">
                            <div class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-slate-900 text-xs font-bold text-white">{{ $initials($g->full_name) }}</div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="truncate font-semibold text-slate-900">{{ $g->full_name }}</p>
                                    @if ($leavingToday)
                                        <span class="shrink-0 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-800">Check-out hoy</span>
                                    @elseif ($active?->status === 'en_estadia')
                                        <span class="shrink-0 rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-bold text-red-800">En estadía</span>
                                    @elseif ($active)
                                        <span class="shrink-0 rounded-full bg-blue-100 px-2 py-0.5 text-[11px] font-bold text-blue-800">Llega {{ $active->check_in_date->translatedFormat('d M') }}</span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-500">
                                    @if ($g->document_number) {{ strtoupper($g->document_type) }} {{ $g->document_number }} @else Sin documento @endif
                                    @if ($g->country) · {{ $g->country }} @endif
                                </p>
                                @if ($active)
                                    <p class="text-xs text-slate-500">{{ $active->rooms->map($roomLabel)->join(', ') }}</p>
                                @endif
                                @if ($g->tags->isNotEmpty() || $g->visits_count >= 2)
                                    <div class="mt-1.5 flex flex-wrap gap-1">
                                        @if ($g->visits_count >= 2)
                                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] text-emerald-800">Frecuente · {{ $g->visits_count }} visitas</span>
                                        @endif
                                        @foreach ($g->tags->take(3) as $tg)
                                            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] text-amber-800">{{ $tg->name }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    </button>
                @empty
                    <p class="rounded-lg border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">
                        No hay huéspedes con estos filtros.
                    </p>
                @endforelse
            </div>
        </section>

        {{-- Ficha --}}
        <section class="space-y-6 xl:col-span-2">

            @if ($editing)
                {{-- Edición / nuevo --}}
                <div class="space-y-4 rounded-xl border border-slate-200 bg-white p-6">
                    <h2 class="text-lg font-bold text-slate-900">{{ $editId ? 'Editar ficha' : 'Nuevo huésped' }}</h2>

                    <div class="grid gap-4 md:grid-cols-3">
                        <div class="md:col-span-3">
                            <label class="{{ $lbl }}">Nombre completo *</label>
                            <input type="text" wire:model="f_name" class="{{ $input }}">
                            @error('f_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="{{ $lbl }}">Tipo de documento</label>
                            <select wire:model="f_doc_type" class="{{ $input }}">
                                <option value="rut">RUT</option>
                                <option value="pasaporte">Pasaporte</option>
                                <option value="ci">CI</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="{{ $lbl }}">Número de documento</label>
                            <input type="text" wire:model="f_doc_number" class="{{ $input }}">
                            @error('f_doc_number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="{{ $lbl }}">País</label>
                            <input type="text" wire:model="f_country" class="{{ $input }}">
                        </div>
                        <div>
                            <label class="{{ $lbl }}">Teléfono</label>
                            <input type="text" wire:model="f_phone" class="{{ $input }}" placeholder="+56 9 1234 5678">
                            @error('f_phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="{{ $lbl }}">Correo</label>
                            <input type="email" wire:model="f_email" class="{{ $input }}">
                            @error('f_email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="md:col-span-3">
                            <label class="{{ $lbl }}">Dirección</label>
                            <input type="text" wire:model="f_address" class="{{ $input }}">
                        </div>
                        <div class="md:col-span-3">
                            <label class="{{ $lbl }}">Observaciones y preferencias</label>
                            <textarea wire:model="f_notes" rows="3" class="{{ $input }}"></textarea>
                        </div>
                    </div>

                    <div>
                        <p class="{{ $lbl }}">Etiquetas de atención</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($allTags as $t)
                                <label class="flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1.5 text-xs text-slate-700" wire:key="edit-tag-{{ $t->id }}">
                                    <input type="checkbox" wire:model="f_tags" value="{{ $t->id }}" class="rounded border-slate-300">
                                    {{ $t->name }}
                                </label>
                            @endforeach
                        </div>
                        <div class="mt-3 flex max-w-sm gap-2">
                            <input type="text" wire:model="newTag" wire:keydown.enter.prevent="addTag" class="{{ $input }}" placeholder="Nueva etiqueta…">
                            <button type="button" wire:click="addTag" class="rounded-lg border border-slate-300 px-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">Añadir</button>
                        </div>
                        @error('newTag') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex gap-3">
                        <button wire:click="save" wire:loading.attr="disabled" class="rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-bold text-white hover:bg-slate-800">Guardar ficha</button>
                        <button wire:click="cancelEdit" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancelar</button>
                    </div>
                </div>

            @elseif (! $selected)
                <div class="grid min-h-[240px] place-items-center rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-slate-500">
                    No hay huéspedes registrados todavía.
                </div>

            @else
                {{-- Datos del huésped --}}
                <div class="rounded-xl border border-slate-200 bg-white p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="flex items-start gap-4">
                            <div class="grid h-16 w-16 shrink-0 place-items-center rounded-full bg-slate-900 text-lg font-bold text-white">{{ $initials($selected->full_name) }}</div>
                            <div>
                                <h2 class="text-2xl font-bold text-slate-900">{{ $selected->full_name }}</h2>
                                @if ($history->count() >= 1)
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800">
                                        {{ $history->count() >= 2 ? 'Cliente frecuente' : 'Cliente recurrente' }} · {{ $history->count() }} {{ $history->count() === 1 ? 'visita anterior' : 'visitas anteriores' }}
                                    </span>
                                @endif
                                <div class="mt-2 space-y-0.5 text-sm text-slate-600">
                                    @if ($selected->document_number)
                                        <p>{{ strtoupper($selected->document_type) }} {{ $selected->document_number }}@if ($selected->country) · {{ $selected->country }}@endif</p>
                                    @elseif ($selected->country)
                                        <p>{{ $selected->country }}</p>
                                    @endif
                                    @if ($selected->phone) <p>{{ $selected->phone }}</p> @endif
                                    @if ($selected->email) <p>{{ $selected->email }}</p> @endif
                                    @if ($selected->address) <p>{{ $selected->address }}</p> @endif
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-col gap-2 text-sm font-semibold">
                            @if ($selected->phone)
                                <a href="https://wa.me/{{ preg_replace('/\D/', '', $selected->phone) }}" target="_blank" rel="noopener"
                                   class="rounded-lg bg-emerald-700 px-4 py-2 text-center text-white hover:bg-emerald-800">WhatsApp</a>
                            @endif
                            <button wire:click="startEdit({{ $selected->id }})" class="rounded-lg border border-slate-300 px-4 py-2 text-slate-700 hover:bg-slate-50">Editar ficha</button>
                        </div>
                    </div>

                    <div class="mt-5">
                        <p class="mb-2 text-xs font-semibold uppercase text-slate-500">Etiquetas de atención</p>
                        <div class="flex flex-wrap gap-2">
                            @forelse ($selected->tags as $tg)
                                <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">{{ $tg->name }}</span>
                            @empty
                                <span class="text-sm text-slate-400">Sin etiquetas</span>
                            @endforelse
                        </div>
                    </div>

                    @if ($selected->notes)
                        <div class="mt-4 rounded-lg bg-slate-50 p-3 text-sm text-slate-700">
                            <p class="mb-1 text-xs font-semibold uppercase text-slate-500">Observaciones y preferencias</p>
                            {{ $selected->notes }}
                        </div>
                    @endif
                </div>

                <div class="grid gap-6 lg:grid-cols-2">

                    {{-- Estadía --}}
                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <div class="mb-3 flex items-center justify-between">
                            <h3 class="font-bold text-slate-900">{{ $stay?->status === 'en_estadia' ? 'Estadía actual' : 'Próxima reserva' }}</h3>
                            @if ($stay) <span class="text-xs font-semibold text-slate-500">{{ $stay->folio }}</span> @endif
                        </div>

                        @if (! $stay)
                            <p class="text-sm text-slate-400">No tiene una estadía activa ni reservas próximas.</p>
                        @else
                            <div class="space-y-3 text-sm">
                                <div class="rounded-lg bg-slate-50 p-3">
                                    <p class="text-xs font-semibold uppercase text-slate-500">Habitación asignada</p>
                                    @foreach ($stay->rooms as $room)
                                        <p class="font-semibold text-slate-900">
                                            {{ $room->building->name }} · {{ $room->building->naming_type === 'numero' ? 'Hab. ' : '' }}{{ $room->name }}
                                            <span class="text-xs font-normal capitalize text-slate-500">{{ $room->type }} · baño {{ $room->bathroom }}</span>
                                        </p>
                                    @endforeach
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-xs font-semibold uppercase text-slate-500">Check-in</p>
                                        <p class="font-semibold text-slate-900">
                                            {{ $stay->checked_in_at ? $stay->checked_in_at->translatedFormat('d M · H:i') : $stay->check_in_date->translatedFormat('d M') . ($stay->arrival_time ? ' · ' . substr($stay->arrival_time, 0, 5) : '') }}
                                        </p>
                                        <p class="text-xs text-slate-500">{{ $stay->checked_in_at ? 'Efectuado' : 'Previsto' }}</p>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 p-3">
                                        <p class="text-xs font-semibold uppercase text-slate-500">Check-out previsto</p>
                                        <p class="font-semibold text-slate-900">
                                            {{ $stay->check_out_date->translatedFormat('d M') }}@if ($stay->departure_time) · {{ substr($stay->departure_time, 0, 5) }}@endif
                                        </p>
                                        <p class="text-xs text-slate-500">
                                            {{ $stay->nights }} {{ $stay->nights === 1 ? 'noche' : 'noches' }}
                                            @if ($stay->status === 'en_estadia')
                                                · quedan {{ max(0, (int) today()->diffInDays($stay->check_out_date, false)) }}
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                <p class="text-slate-600">
                                    <span class="font-semibold">Grupo:</span> {{ $stay->people_count }} {{ $stay->people_count === 1 ? 'persona' : 'personas' }}
                                    @if ($stay->guests->isNotEmpty()) · con {{ $stay->guests->pluck('full_name')->join(', ') }} @endif
                                </p>

                                @if ($stay->total_amount !== null)
                                    @php $paid = (int) $stay->payments->sum('amount'); @endphp
                                    <p class="text-slate-600">
                                        <span class="font-semibold">Pagos:</span> {{ $money($paid) }} de {{ $money($stay->total_amount) }}
                                        @if ($paid < $stay->total_amount)
                                            <span class="text-red-600">(pendiente {{ $money($stay->total_amount - $paid) }})</span>
                                        @endif
                                    </p>
                                @endif

                                <div class="flex flex-wrap gap-3 pt-1 text-xs font-semibold">
                                    <a href="{{ route('checkin.show', $stay->id) }}" class="text-blue-700 hover:underline">
                                        {{ $stay->status === 'en_estadia' ? 'Ver registro' : 'Hacer check-in' }}
                                    </a>
                                    @if ($stay->status === 'en_estadia')
                                        <a href="{{ route('checkout', ['reservationId' => $stay->id]) }}" class="text-blue-700 hover:underline">Ir al check-out</a>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Servicios --}}
                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <div class="mb-3 flex items-center justify-between">
                            <h3 class="font-bold text-slate-900">Servicios reservados</h3>
                            <a href="{{ route('services.board') }}" class="text-xs font-semibold text-blue-700 hover:underline">Ir a servicios</a>
                        </div>

                        @if (! $stay || $stay->serviceBookings->isEmpty())
                            <p class="text-sm text-slate-400">Sin servicios reservados.</p>
                        @else
                            <div class="space-y-2">
                                @foreach ($stay->serviceBookings as $sb)
                                    <div class="flex items-center justify-between gap-2 rounded-lg bg-slate-50 p-3 text-sm">
                                        <div>
                                            <p class="font-semibold text-slate-900">{{ $sb->service->name }}</p>
                                            <p class="text-xs text-slate-500">{{ $sb->date->translatedFormat('d M') }} · {{ $sb->time_range }} · {{ $sb->people_count }} pers.</p>
                                        </div>
                                        <span class="rounded-full px-2 py-0.5 text-[11px] font-bold {{ $badge[$sb->status] ?? $badge['reservado'] }}">{{ ucfirst($sb->status) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Historial --}}
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <h3 class="mb-3 font-bold text-slate-900">Historial de estadías</h3>
                    @if ($history->isEmpty())
                        <p class="text-sm text-slate-400">Aún no tiene estadías finalizadas.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="text-xs uppercase text-slate-500">
                                    <tr>
                                        <th class="py-2 pr-3 font-semibold">Folio</th>
                                        <th class="py-2 pr-3 font-semibold">Fechas</th>
                                        <th class="py-2 pr-3 font-semibold">Habitaciones</th>
                                        <th class="py-2 font-semibold">Total / pagado</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($history as $h)
                                        <tr>
                                            <td class="py-2 pr-3 text-slate-700">{{ $h->folio }}</td>
                                            <td class="py-2 pr-3 text-slate-700">{{ $h->check_in_date->translatedFormat('d M Y') }} → {{ $h->check_out_date->translatedFormat('d M Y') }}</td>
                                            <td class="py-2 pr-3 text-slate-700">{{ $h->rooms->map($roomLabel)->join(', ') }}</td>
                                            <td class="py-2 text-slate-700">
                                                {{ $h->total_amount !== null ? $money($h->total_amount) : '—' }} / {{ $money($h->payments->sum('amount')) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @endif
        </section>
    </div>
</div>