@php
    $catLabels = [
        'masaje' => 'Masajes y terapias',
        'instalacion' => 'Quincho, tinaja y pool',
        'comida' => 'Gastronomía',
        'excursion' => 'Excursiones',
    ];
    $tone = ['emerald' => 'text-emerald-700', 'amber' => 'text-amber-700', 'slate' => 'text-slate-900'];
    $badge = [
        'reservado' => 'bg-blue-100 text-blue-800',
        'realizado' => 'bg-emerald-100 text-emerald-800',
        'cancelado' => 'bg-slate-200 text-slate-600',
    ];
    $input = 'w-full rounded-lg border-slate-300 text-sm focus:border-slate-500 focus:ring-slate-500';
    $lbl = 'mb-1 block text-xs font-semibold text-slate-600';
    $formService = $services->firstWhere('id', (int) $form_service_id);
    $roomLabel = fn ($room) => substr($room->building->name, -1) . ' · ' . ($room->building->naming_type === 'numero' ? 'Hab. ' : '') . $room->name;
@endphp

<div class="space-y-6 p-6">

    {{-- Encabezado --}}
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Servicios y amenidades</p>
            <h1 class="text-3xl font-bold text-slate-900">Gestión de servicios</h1>
            <p class="text-sm capitalize text-slate-500">{{ $dateLabel }}</p>
            <div class="mt-2 flex flex-wrap gap-2 text-xs font-semibold">
                <span class="rounded-full bg-slate-100 px-3 py-1 text-slate-700">Ocupación del día: {{ $occupancy }}%</span>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-slate-700">{{ $totalBookings }} reservas de servicio</span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div class="flex items-center gap-1 rounded-lg border border-slate-200 bg-white p-1.5">
                <button wire:click="previousDay" class="rounded px-3 py-1.5 text-slate-600 hover:bg-slate-100">‹</button>
                <input type="date" wire:model.live="date" class="rounded border-0 text-sm focus:ring-0">
                <button wire:click="nextDay" class="rounded px-3 py-1.5 text-slate-600 hover:bg-slate-100">›</button>
                <button wire:click="goToday" class="rounded bg-slate-100 px-3 py-1.5 text-sm font-semibold hover:bg-slate-200">Hoy</button>
            </div>
            <button wire:click="openForm()" class="rounded-lg bg-slate-900 px-5 py-3 text-sm font-bold text-white hover:bg-slate-800">
                + Nueva reserva de servicio
            </button>
        </div>
    </div>

    @if (session('ok'))
        <div class="rounded-lg bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('ok') }}</div>
    @endif

    {{-- Tarjetas de resumen --}}
    <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
        @foreach ($cards as $card)
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-semibold uppercase text-slate-500">{{ $card['title'] }}</p>
                <p class="mt-2 text-2xl font-bold {{ $tone[$card['tone']] }}">{{ $card['value'] }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $card['sub'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- Filtro por categoría --}}
    <div class="flex w-fit flex-wrap rounded-lg bg-slate-100 p-1 text-sm">
        <button wire:click="$set('category', '')"
                class="rounded-md px-3 py-1.5 {{ $category === '' ? 'bg-white font-semibold shadow-sm' : 'text-slate-600' }}">Todos</button>
        @foreach ($catLabels as $key => $text)
            <button wire:click="$set('category', '{{ $key }}')"
                    class="rounded-md px-3 py-1.5 {{ $category === $key ? 'bg-white font-semibold shadow-sm' : 'text-slate-600' }}">{{ $text }}</button>
        @endforeach
    </div>

    {{-- Secciones por categoría --}}
    @foreach ($visible as $cat => $group)
        <section class="space-y-3">
            <h2 class="text-lg font-bold text-slate-900">{{ $catLabels[$cat] ?? ucfirst($cat) }}</h2>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($group as $s)
                    @php
                        $list = $bookings->get($s->id, collect());
                        $count = $list->where('status', '!=', 'cancelado')->count();
                    @endphp

                    <article class="flex flex-col rounded-xl border border-slate-200 bg-white" wire:key="service-{{ $s->id }}">
                        <div class="flex items-start justify-between gap-2 p-4">
                            <div>
                                <h3 class="font-bold text-slate-900">{{ $s->name }}</h3>
                                <p class="text-xs text-slate-500">
                                    {{ $s->requires_schedule ? 'Con horario' : 'Sin horario' }}
                                    @if ($s->max_simultaneous) · {{ $s->max_simultaneous }} a la vez @endif
                                </p>
                            </div>
                            <span class="rounded bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-700">{{ $count }} del día</span>
                        </div>

                        <div class="flex-1 space-y-2 px-4 pb-4">
                            @forelse ($list as $b)
                                <div class="rounded-lg bg-slate-50 p-2.5 text-xs {{ $b->status === 'cancelado' ? 'opacity-50' : '' }}" wire:key="booking-{{ $b->id }}">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-slate-900">{{ $b->time_range }}</span>
                                        <span class="rounded-full px-2 py-0.5 text-[11px] font-bold {{ $badge[$b->status] ?? $badge['reservado'] }}">{{ ucfirst($b->status) }}</span>
                                    </div>
                                    <p class="mt-1 text-slate-700">{{ $b->reservation->holder->full_name }} · {{ $b->people_count }} pers.</p>
                                    <p class="text-slate-500">{{ $b->reservation->rooms->map($roomLabel)->join(', ') }}</p>
                                    @if ($b->notes)
                                        <p class="mt-1 italic text-slate-500">{{ $b->notes }}</p>
                                    @endif

                                    @if ($b->status === 'reservado')
                                        <div class="mt-2 flex gap-3 font-semibold">
                                            <button wire:click="setStatus({{ $b->id }}, 'realizado')" class="text-emerald-700 hover:underline">Marcar realizado</button>
                                            <button wire:click="setStatus({{ $b->id }}, 'cancelado')"
                                                    wire:confirm="¿Cancelar esta reserva de servicio?"
                                                    class="text-red-600 hover:underline">Cancelar</button>
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <p class="rounded-lg border border-dashed border-slate-200 p-3 text-center text-xs text-slate-400">Sin reservas para este día</p>
                            @endforelse
                        </div>

                        <div class="p-4 pt-0">
                            <button wire:click="openForm({{ $s->id }})" class="w-full rounded-lg bg-slate-900 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                                Agendar
                            </button>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endforeach

    {{-- Formulario de reserva --}}
    @if ($showForm)
        <div class="fixed inset-0 z-50 grid place-items-center overflow-y-auto bg-slate-900/50 p-4" wire:click.self="closeForm">
            <div class="w-full max-w-lg space-y-4 rounded-xl bg-white p-6 shadow-xl">
                <div class="flex items-start justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Nueva reserva de servicio</h2>
                        <p class="text-xs text-slate-500">Solo aparecen huéspedes con estadía activa en la fecha elegida</p>
                    </div>
                    <button wire:click="closeForm" class="text-xl text-slate-400 hover:text-slate-700">×</button>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label class="{{ $lbl }}">Servicio *</label>
                        <select wire:model.live="form_service_id" class="{{ $input }}">
                            <option value="">Selecciona…</option>
                            @foreach ($services as $s)
                                <option value="{{ $s->id }}">{{ $s->name }}</option>
                            @endforeach
                        </select>
                        @error('form_service_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="{{ $lbl }}">Fecha *</label>
                        <input type="date" wire:model.live="form_date" class="{{ $input }}">
                        @error('form_date') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Personas *</label>
                        <input type="number" min="1" wire:model="form_people" class="{{ $input }}">
                        @error('form_people') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="{{ $lbl }}">Huésped / reserva *</label>
                        <select wire:model="form_reservation_id" class="{{ $input }}">
                            <option value="">Selecciona…</option>
                            @foreach ($reservationOptions as $r)
                                <option value="{{ $r->id }}">
                                    {{ $r->holder->full_name }} · {{ $r->rooms->map($roomLabel)->join(', ') }}
                                    ({{ $r->status === 'en_estadia' ? 'en estadía' : 'reservada' }})
                                </option>
                            @endforeach
                        </select>
                        @error('form_reservation_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        @if ($reservationOptions->isEmpty())
                            <p class="mt-1 text-xs text-amber-700">No hay huéspedes con estadía activa en esa fecha.</p>
                        @endif
                    </div>

                    @if (! $formService || $formService->requires_schedule)
                        <div>
                            <label class="{{ $lbl }}">Hora de inicio{{ $formService ? ' *' : '' }}</label>
                            <input type="time" wire:model="form_start" class="{{ $input }}">
                        </div>
                        <div>
                            <label class="{{ $lbl }}">Hora de término{{ $formService ? ' *' : '' }}</label>
                            <input type="time" wire:model="form_end" class="{{ $input }}">
                        </div>
                        @error('form_start') <p class="text-xs text-red-600 md:col-span-2">{{ $message }}</p> @enderror
                    @endif

                    <div class="md:col-span-2">
                        <label class="{{ $lbl }}">Observaciones</label>
                        <input type="text" wire:model="form_notes" class="{{ $input }}" placeholder="Ej: masaje descontracturante, sin picante…">
                    </div>
                </div>

                <div class="flex justify-end gap-3">
                    <button wire:click="closeForm" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancelar</button>
                    <button wire:click="save" wire:loading.attr="disabled" class="rounded-lg bg-slate-900 px-5 py-2 text-sm font-bold text-white hover:bg-slate-800">Guardar reserva</button>
                </div>
            </div>
        </div>
    @endif
</div>