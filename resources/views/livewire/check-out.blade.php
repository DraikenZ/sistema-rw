@php
    $input = 'w-full rounded-lg border-slate-300 text-sm focus:border-slate-500 focus:ring-slate-500';
    $lbl = 'mb-1 block text-xs font-semibold text-slate-600';
    $money = fn ($n) => '$' . number_format((int) $n, 0, ',', '.');

    if ($selected) {
        $total = ($total_amount !== '' && $total_amount !== null) ? (int) $total_amount : $selected->total_amount;
        $paid = $selected->total_paid + (int) $payment_amount;
        $pendingAmount = $total !== null ? max(0, $total - $paid) : null;
    }
@endphp

<div class="space-y-6 p-6">
    <x-page-header eyebrow="Recepción" title="Check-in y check-out" subtitle="Registra llegadas y salidas de huéspedes" size="sm" />

    {{-- Pestañas --}}
    <div class="flex rounded-lg bg-slate-100 p-1 text-sm font-semibold w-fit">
        <a href="{{ route('checkin.new') }}" class="rounded-md px-4 py-2 text-slate-600 hover:text-slate-900">Check-in</a>
        <a href="{{ route('checkout') }}" aria-current="page" class="rounded-md bg-slate-900 px-4 py-2 text-white">Check-out</a>
    </div>

    @if (session('ok'))
        <div class="rounded-lg bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('ok') }}</div>
    @endif

    <div class="grid gap-6 xl:grid-cols-3">

        {{-- Huéspedes en el hotel --}}
        <section class="space-y-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900">Huéspedes en estadía</h1>
                <p class="text-xs text-slate-500">{{ $list->count() }} reservas activas</p>
            </div>
            <input type="search" wire:model.live.debounce.300ms="search" class="{{ $input }}" placeholder="Buscar por nombre, documento o habitación…">

            <div class="space-y-2">
                @forelse ($list as $r)
                    @php $out = $r->check_out_date; @endphp
                    <button type="button" wire:click="select({{ $r->id }})" wire:key="stay-{{ $r->id }}"
                            class="w-full rounded-lg border p-3 text-left {{ $reservationId === $r->id ? 'border-slate-900 bg-slate-50' : 'border-slate-200 bg-white hover:bg-slate-50' }}">
                        <div class="flex items-start justify-between gap-2">
                            <p class="font-semibold text-slate-900">{{ $r->holder->full_name }}</p>
                            @if ($out->isToday())
                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-800">Sale hoy</span>
                            @elseif ($out->isPast())
                                <span class="rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-bold text-red-800">Atrasado</span>
                            @else
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-600">Sale {{ $out->translatedFormat('d M') }}</span>
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-slate-500">
                            @foreach ($r->rooms as $room)
                                {{ substr($room->building->name, -1) }} · {{ $room->building->naming_type === 'numero' ? 'Hab. ' : '' }}{{ $room->name }}{{ ! $loop->last ? ', ' : '' }}
                            @endforeach
                            · {{ $r->people_count }} pers.
                        </p>
                    </button>
                @empty
                    <p class="rounded-lg border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">
                        No hay huéspedes en estadía.
                    </p>
                @endforelse
            </div>
        </section>

        {{-- Detalle y cierre --}}
        <section class="xl:col-span-2">
            @if (! $selected)
                <div class="grid h-full min-h-[240px] place-items-center rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-slate-500">
                    Selecciona un huésped de la lista para hacer su check-out.
                </div>
            @else
                <div class="space-y-5 rounded-xl border border-slate-200 bg-white p-6">

                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase text-slate-500">Folio {{ $selected->folio }}</p>
                            <h2 class="text-2xl font-bold text-slate-900">{{ $selected->holder->full_name }}</h2>
                            <p class="text-sm text-slate-500">
                                {{ $selected->check_in_date->translatedFormat('d M') }} → {{ $selected->check_out_date->translatedFormat('d M') }}
                                @if ($selected->departure_time) · salida prevista {{ substr($selected->departure_time, 0, 5) }} hrs @endif
                            </p>
                        </div>
                        <a href="{{ route('checkin.show', $selected->id) }}" class="text-sm font-semibold text-slate-500 hover:text-slate-900">Ver ficha de registro</a>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="rounded-lg bg-slate-50 p-4 text-sm">
                            <p class="mb-1 text-xs font-semibold uppercase text-slate-500">Habitaciones</p>
                            @foreach ($selected->rooms as $room)
                                <p class="text-slate-800">
                                    {{ $room->building->name }} · {{ $room->building->naming_type === 'numero' ? 'Hab. ' : '' }}{{ $room->name }}
                                </p>
                            @endforeach
                            <p class="mt-2 text-xs text-slate-500">
                                {{ $selected->people_count }} personas
                                @if ($selected->guests->isNotEmpty()) · con {{ $selected->guests->pluck('full_name')->join(', ') }} @endif
                            </p>
                        </div>

                        <div class="rounded-lg bg-slate-50 p-4 text-sm">
                            <p class="mb-1 text-xs font-semibold uppercase text-slate-500">Servicios utilizados</p>
                            @forelse ($selected->serviceBookings->where('status', '!=', 'cancelado') as $sb)
                                <p class="text-slate-800">
                                    {{ $sb->service->name }}
                                    <span class="text-xs text-slate-500">{{ $sb->date->translatedFormat('d M') }}@if ($sb->start_time) {{ substr($sb->start_time, 0, 5) }}@endif</span>
                                </p>
                            @empty
                                <p class="text-slate-400">Ninguno</p>
                            @endforelse
                        </div>
                    </div>

                    {{-- Cuenta --}}
                    <div class="rounded-lg border border-slate-200 p-4">
                        <p class="mb-2 text-xs font-semibold uppercase text-slate-500">Cuenta</p>

                        @foreach ($selected->payments as $pay)
                            <p class="flex items-center justify-between text-sm text-slate-700">
                                <span>{{ $pay->paid_on->translatedFormat('d M') }} · {{ str_replace('_', ' ', $pay->method) }}</span>
                                <span>
                                    {{ $money($pay->amount) }}
                                    @if ($pay->receipt_path)
                                        <a href="{{ asset('storage/' . $pay->receipt_path) }}" target="_blank" class="ml-1 text-xs font-semibold text-blue-700">ver</a>
                                    @endif
                                </span>
                            </p>
                        @endforeach

                        <div class="mt-4 grid gap-4 md:grid-cols-3">
                            <div>
                                <label class="{{ $lbl }}">Total de la estadía (CLP)</label>
                                <input type="number" min="0" wire:model.live.debounce.400ms="total_amount" class="{{ $input }}">
                                @error('total_amount') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="{{ $lbl }}">Pago final (CLP)</label>
                                <input type="number" min="0" wire:model.live.debounce.400ms="payment_amount" class="{{ $input }}">
                                @error('payment_amount') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="{{ $lbl }}">Medio de pago</label>
                                <select wire:model="payment_method" class="{{ $input }}">
                                    <option value="efectivo">Efectivo</option>
                                    <option value="transferencia">Transferencia</option>
                                    <option value="link_externo">Link externo</option>
                                    <option value="otro">Otro</option>
                                </select>
                            </div>
                        </div>

                        <div class="mt-4">
                            <label class="{{ $lbl }}">Comprobante (foto o PDF)</label>
                            <input type="file" wire:model="receipt" accept="image/*,.pdf" class="block w-full text-sm text-slate-600">
                            <div wire:loading wire:target="receipt" class="mt-1 text-xs text-slate-500">Subiendo archivo…</div>
                            @error('receipt') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="mt-4 rounded-lg bg-slate-50 p-3">
                            <p class="text-xs font-semibold uppercase text-slate-500">Saldo por pagar</p>
                            @if ($pendingAmount !== null)
                                <p class="text-2xl font-bold {{ $pendingAmount > 0 ? 'text-red-600' : 'text-emerald-700' }}">{{ $money($pendingAmount) }} CLP</p>
                                <p class="text-xs text-slate-500">Total {{ $money($total) }} · pagado {{ $money($paid) }}</p>
                            @else
                                <p class="text-sm text-slate-400">Sin total registrado: ingresa el monto de la estadía.</p>
                            @endif
                        </div>

                        @if ($pendingAmount)
                            <label class="mt-3 flex items-center gap-2 text-sm text-slate-700">
                                <input type="checkbox" wire:model="confirmPending" class="rounded border-slate-300">
                                El huésped sale con saldo pendiente
                            </label>
                            @error('confirmPending') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        @endif
                    </div>

                    <button type="button" wire:click="complete" wire:loading.attr="disabled"
                            class="rounded-lg bg-terracotta-600 px-6 py-3 text-sm font-bold text-white hover:bg-terracotta-700">
                        Completar check-out
                    </button>
                    @if ($selected->check_out_date->isFuture())
                        <p class="text-xs text-slate-500">Salida anticipada: la habitación queda libre desde hoy.</p>
                    @endif
                </div>
            @endif
        </section>
    </div>
</div>