@php
    $docTypes = ['rut' => 'RUT', 'pasaporte' => 'Pasaporte', 'ci' => 'CI'];
    $input = 'w-full rounded-lg border-slate-300 text-sm focus:border-slate-500 focus:ring-slate-500';
    $lbl = 'mb-1 block text-xs font-semibold text-slate-600';
    $money = fn ($n) => '$' . number_format((int) $n, 0, ',', '.');
    $paidBefore = $reservation ? (int) $reservation->payments->sum('amount') : 0;
    $totalInt = ($total_amount !== '' && $total_amount !== null) ? (int) $total_amount : null;
    $balance = $totalInt !== null ? max(0, $totalInt - $paidBefore - (int) $payment_amount) : null;
    $checkedIn = $reservation?->status === 'en_estadia';
@endphp

<div class="space-y-6 p-6">
    <x-page-header eyebrow="Recepción" title="Check-in y check-out" subtitle="Registra llegadas y salidas de huéspedes" />

    {{-- Pestañas --}}
    <div class="flex flex-wrap items-center gap-4">
        <div class="flex rounded-lg bg-slate-100 p-1 text-sm font-semibold">
            <a href="{{ route('checkin.new') }}" aria-current="page" class="rounded-md bg-slate-900 px-4 py-2 text-white">Check-in</a>
            <a href="{{ route('checkout') }}" class="rounded-md px-4 py-2 text-slate-600 hover:text-slate-900">Check-out</a>
        </div>

        @if ($reservation)
            <p class="text-sm text-slate-600">
                Reserva <strong>#{{ $reservation->folio }}</strong>
                <span class="ml-2 rounded px-2 py-0.5 text-xs font-bold {{ $checkedIn ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800' }}">
                    {{ $checkedIn ? 'En estadía' : 'Reservada' }}
                </span>
            </p>
            <a href="{{ route('checkin.new') }}" class="text-sm text-slate-500 hover:text-slate-900">+ Nuevo registro</a>
        @endif
    </div>

    @if (session('ok'))
        <div class="rounded-lg bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('ok') }}</div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg bg-red-50 px-4 py-3 text-sm font-semibold text-red-800">Revisa los campos marcados en rojo antes de continuar.</div>
    @endif

    @if ($pendingList->isNotEmpty())
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <p class="mb-2 text-xs font-semibold uppercase text-slate-500">Reservas pendientes de check-in</p>
            <div class="flex flex-wrap gap-2">
                @foreach ($pendingList as $p)
                    <a href="{{ route('checkin.show', $p->id) }}" class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200">
                        {{ $p->holder->full_name }} · {{ $p->check_in_date->translatedFormat('d M') }}
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">

            {{-- 1. Titular --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="mb-4 flex items-center gap-3">
                    <span class="grid h-7 w-7 place-items-center rounded bg-slate-900 text-sm font-bold text-white">1</span>
                    <div>
                        <h2 class="font-bold text-slate-900">Datos de quien reserva</h2>
                        <p class="text-xs text-slate-500">Información de contacto del titular</p>
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-3">
                    <div>
                        <label class="{{ $lbl }}">Tipo de documento *</label>
                        <select wire:model="document_type" class="{{ $input }}">
                            @foreach ($docTypes as $value => $text)
                                <option value="{{ $value }}">{{ $text }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="{{ $lbl }}">Número de documento *</label>
                        <input type="text" wire:model="document_number" wire:blur="lookupHolder" class="{{ $input }}" placeholder="12.345.678-5">
                        @error('document_number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        @if ($lookupMessage) <p class="mt-1 text-xs text-emerald-700">{{ $lookupMessage }}</p> @endif
                    </div>

                    <div class="md:col-span-3">
                        <label class="{{ $lbl }}">Nombre completo *</label>
                        <input type="text" wire:model.blur="holder_name" class="{{ $input }}">
                        @error('holder_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="{{ $lbl }}">País *</label>
                        <input type="text" wire:model="country" class="{{ $input }}">
                        @error('country') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Teléfono *</label>
                        <input type="text" wire:model="phone" class="{{ $input }}" placeholder="+56 9 1234 5678">
                        @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Correo *</label>
                        <input type="email" wire:model="email" class="{{ $input }}">
                        @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="md:col-span-3">
                        <label class="{{ $lbl }}">Dirección de residencia *</label>
                        <input type="text" wire:model="address" class="{{ $input }}">
                        @error('address') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            {{-- 2. Grupo --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="grid h-7 w-7 place-items-center rounded bg-slate-900 text-sm font-bold text-white">2</span>
                        <div>
                            <h2 class="font-bold text-slate-900">Grupo familiar o amigos</h2>
                            <p class="text-xs text-slate-500">Personas que viajan con el titular</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <label class="{{ $lbl }}">Total de personas *</label>
                        <input type="number" min="1" wire:model.live.debounce.400ms="people_count" class="w-24 rounded-lg border-slate-300 text-sm">
                    </div>
                </div>
                @error('people_count') <p class="mb-2 text-xs text-red-600">{{ $message }}</p> @enderror

                @if ($capacity > 0)
                    <p class="mb-3 text-xs {{ (int) $people_count > $capacity ? 'text-red-600' : 'text-slate-500' }}">
                        Capacidad de las habitaciones elegidas: {{ (int) $people_count }} / {{ $capacity }} personas
                    </p>
                @endif

                <div class="space-y-2">
                    @foreach ($companions as $i => $c)
                        <div class="grid gap-2 rounded-lg bg-slate-50 p-3 md:grid-cols-12" wire:key="companion-{{ $i }}">
                            <div class="md:col-span-5">
                                <input type="text" wire:model="companions.{{ $i }}.name" class="{{ $input }}" placeholder="Nombre completo">
                                @error("companions.$i.name") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div class="md:col-span-2">
                                <select wire:model="companions.{{ $i }}.document_type" class="{{ $input }}">
                                    @foreach ($docTypes as $value => $text)
                                        <option value="{{ $value }}">{{ $text }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="md:col-span-4">
                                <input type="text" wire:model="companions.{{ $i }}.document_number" class="{{ $input }}" placeholder="Documento (opcional)">
                            </div>
                            <button type="button" wire:click="removeCompanion({{ $i }})" class="text-sm font-semibold text-red-600 md:col-span-1">Quitar</button>
                        </div>
                    @endforeach
                </div>

                <button type="button" wire:click="addCompanion" class="mt-3 text-sm font-semibold text-slate-700 hover:text-slate-900">+ Añadir acompañante</button>
            </section>

            {{-- 3. Habitaciones y fechas --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="mb-4 flex items-center gap-3">
                    <span class="grid h-7 w-7 place-items-center rounded bg-slate-900 text-sm font-bold text-white">3</span>
                    <div>
                        <h2 class="font-bold text-slate-900">Habitación y fechas de estadía</h2>
                        <p class="text-xs text-slate-500">Solo se muestran las habitaciones libres en esas fechas</p>
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-4">
                    <div>
                        <label class="{{ $lbl }}">Llegada *</label>
                        <input type="date" wire:model.live="check_in_date" class="{{ $input }}">
                        @error('check_in_date') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Salida *</label>
                        <input type="date" wire:model.live="check_out_date" class="{{ $input }}">
                        @error('check_out_date') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Hora de llegada</label>
                        <input type="time" wire:model="arrival_time" class="{{ $input }}">
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Hora de salida</label>
                        <input type="time" wire:model="departure_time" class="{{ $input }}">
                    </div>
                </div>
                <p class="mt-2 text-xs text-slate-500">{{ $nights }} {{ $nights === 1 ? 'noche' : 'noches' }}</p>

                <div class="mt-4 space-y-4">
                    @forelse ($availableByBuilding as $buildingName => $group)
                        <div>
                            <p class="mb-2 text-xs font-semibold uppercase text-slate-500">{{ $buildingName }}</p>
                            <div class="grid gap-2 sm:grid-cols-2">
                                @foreach ($group as $room)
                                    @php $isSelected = in_array((string) $room->id, $selectedRooms, true); @endphp
                                    <div class="rounded-lg border p-3 text-sm {{ $isSelected ? 'border-emerald-500 bg-emerald-50' : 'border-slate-200' }}" wire:key="room-{{ $room->id }}">
                                        <label class="flex cursor-pointer items-start gap-3">
                                            <input type="checkbox" wire:model.live="selectedRooms" value="{{ $room->id }}" class="mt-1 rounded border-slate-300">
                                            <span>
                                                <span class="block font-semibold text-slate-900">
                                                    {{ $room->building->naming_type === 'numero' ? 'Habitación ' : '' }}{{ $room->name }}
                                                </span>
                                                <span class="block text-xs capitalize text-slate-500">
                                                    {{ $room->type }} · baño {{ $room->bathroom }} · capacidad {{ $room->capacity }}
                                                </span>
                                            </span>
                                        </label>
                                        @if ($isSelected && $room->allows_extra_bed)
                                            <label class="mt-2 flex items-center gap-2 pl-7 text-xs text-slate-600">
                                                <input type="checkbox" wire:model.live="extraBeds.{{ $room->id }}" class="rounded border-slate-300">
                                                Agregar cama adicional
                                            </label>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <p class="rounded-lg border border-dashed border-slate-300 p-4 text-sm text-slate-500">
                            No hay habitaciones libres en esas fechas (o las fechas no son válidas).
                        </p>
                    @endforelse
                    @error('selectedRooms') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="mt-4">
                    <label class="{{ $lbl }}">Observaciones</label>
                    <textarea wire:model="notes" rows="2" class="{{ $input }}" placeholder="Ej: llega tarde, alergia alimentaria…"></textarea>
                </div>
            </section>

            {{-- 4. Servicios --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="mb-4 flex items-center gap-3">
                    <span class="grid h-7 w-7 place-items-center rounded bg-slate-900 text-sm font-bold text-white">4</span>
                    <div>
                        <h2 class="font-bold text-slate-900">Servicios que va a utilizar</h2>
                        <p class="text-xs text-slate-500">Masajes, quincho, tinaja, pool, comidas y excursiones</p>
                    </div>
                </div>

                <div class="space-y-2">
                    @foreach ($serviceRows as $i => $row)
                        <div class="grid gap-2 rounded-lg bg-slate-50 p-3 md:grid-cols-12" wire:key="service-{{ $i }}">
                            <div class="md:col-span-4">
                                <select wire:model="serviceRows.{{ $i }}.service_id" class="{{ $input }}">
                                    <option value="">Servicio…</option>
                                    @foreach ($services as $s)
                                        <option value="{{ $s->id }}">{{ $s->name }}</option>
                                    @endforeach
                                </select>
                                @error("serviceRows.$i.service_id") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div class="md:col-span-3">
                                <input type="date" wire:model="serviceRows.{{ $i }}.date" class="{{ $input }}">
                                @error("serviceRows.$i.date") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div class="md:col-span-2"><input type="time" wire:model="serviceRows.{{ $i }}.start_time" class="{{ $input }}"></div>
                            <div class="md:col-span-2"><input type="time" wire:model="serviceRows.{{ $i }}.end_time" class="{{ $input }}"></div>
                            <button type="button" wire:click="removeServiceRow({{ $i }})" class="text-sm font-semibold text-red-600 md:col-span-1">Quitar</button>
                            @error("serviceRows.$i.start_time") <p class="text-xs text-red-600 md:col-span-12">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                </div>

                <button type="button" wire:click="addServiceRow" class="mt-3 text-sm font-semibold text-slate-700 hover:text-slate-900">+ Añadir servicio</button>
                <p class="mt-2 text-xs text-slate-500">Comidas no necesitan horario. Quincho, tinaja, pool, masaje y excursiones sí.</p>
            </section>

            {{-- 5. Pago --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="mb-4 flex items-center gap-3">
                    <span class="grid h-7 w-7 place-items-center rounded bg-slate-900 text-sm font-bold text-white">5</span>
                    <div>
                        <h2 class="font-bold text-slate-900">Pago y comprobante</h2>
                        <p class="text-xs text-slate-500">Registro manual del cobro</p>
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-4">
                    <div>
                        <label class="{{ $lbl }}">Total de la estadía (CLP)</label>
                        <input type="number" min="0" wire:model.live.debounce.400ms="total_amount" class="{{ $input }}">
                        @error('total_amount') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Monto que paga ahora (CLP)</label>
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
                    <div>
                        <label class="{{ $lbl }}">Fecha del pago</label>
                        <input type="date" wire:model="payment_date" class="{{ $input }}">
                    </div>
                </div>

                <div class="mt-4">
                    <label class="{{ $lbl }}">Foto o PDF del comprobante</label>
                    <input type="file" wire:model="receipt" accept="image/*,.pdf" class="block w-full text-sm text-slate-600">
                    <div wire:loading wire:target="receipt" class="mt-1 text-xs text-slate-500">Subiendo archivo…</div>
                    @error('receipt') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    @if ($receipt && str_starts_with((string) $receipt->getMimeType(), 'image/'))
                        <img src="{{ $receipt->temporaryUrl() }}" alt="Comprobante" class="mt-2 max-h-40 rounded-lg border border-slate-200">
                    @endif
                </div>
            </section>

            {{-- Acciones --}}
            <div class="flex flex-wrap gap-3">
                @if (! $checkedIn)
                    <button type="button" wire:click="completeCheckIn" wire:loading.attr="disabled"
                            class="rounded-lg bg-emerald-700 px-6 py-3 text-sm font-bold text-white hover:bg-emerald-800">
                        Completar check-in y entregar llaves
                    </button>
                    <button type="button" wire:click="saveReservation" wire:loading.attr="disabled"
                            class="rounded-lg border border-slate-300 bg-white px-6 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50">
                        Guardar como reserva
                    </button>
                @else
                    <button type="button" wire:click="saveReservation" wire:loading.attr="disabled"
                            class="rounded-lg bg-slate-900 px-6 py-3 text-sm font-bold text-white hover:bg-slate-800">
                        Guardar cambios
                    </button>
                    <a href="{{ route('checkout', ['reservationId' => $reservation->id]) }}"
                       class="rounded-lg border border-slate-300 bg-white px-6 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50">
                        Ir al check-out
                    </a>
                @endif
            </div>
        </div>

        {{-- Tarjeta de registro --}}
        <aside class="xl:sticky xl:top-6 xl:self-start">
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div class="bg-slate-900 p-5 text-white">
                    <p class="text-xs uppercase tracking-wider text-slate-300">Tarjeta de registro</p>
                    <p class="mt-1 text-xl font-bold">{{ $holder_name ?: 'Sin nombre' }}</p>
                    <p class="text-xs text-slate-300">
                        {{ $reservation ? 'Folio ' . $reservation->folio : 'Reserva nueva' }} · {{ (int) $people_count }} {{ (int) $people_count === 1 ? 'persona' : 'personas' }}
                    </p>
                </div>

                <div class="space-y-4 p-5 text-sm">
                    <div>
                        <p class="text-xs font-semibold uppercase text-slate-500">Habitaciones</p>
                        @forelse ($selectedRoomModels as $room)
                            <p class="text-slate-800">
                                {{ substr($room->building->name, -1) }} ·
                                {{ $room->building->naming_type === 'numero' ? 'Hab. ' : '' }}{{ $room->name }}
                                @if (! empty($extraBeds[$room->id])) <span class="text-xs text-slate-500">(+ cama)</span> @endif
                            </p>
                        @empty
                            <p class="text-slate-400">Sin seleccionar</p>
                        @endforelse
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase text-slate-500">Estadía</p>
                        <p class="text-slate-800">
                            {{ $check_in_date ? \Illuminate\Support\Carbon::parse($check_in_date)->translatedFormat('d M') : '—' }}
                            →
                            {{ $check_out_date ? \Illuminate\Support\Carbon::parse($check_out_date)->translatedFormat('d M') : '—' }}
                            · {{ $nights }} {{ $nights === 1 ? 'noche' : 'noches' }}
                        </p>
                        <p class="text-xs text-slate-500">
                            Llegada {{ $arrival_time ?: '—' }} hrs · Salida {{ $departure_time ?: '—' }} hrs
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase text-slate-500">Servicios</p>
                        @php $anyService = false; @endphp
                        @foreach ($serviceRows as $row)
                            @php $svc = $services->firstWhere('id', (int) ($row['service_id'] ?: 0)); @endphp
                            @if ($svc)
                                @php $anyService = true; @endphp
                                <p class="text-slate-800">
                                    {{ $svc->name }}
                                    <span class="text-xs text-slate-500">
                                        {{ $row['date'] ? \Illuminate\Support\Carbon::parse($row['date'])->translatedFormat('d M') : '' }}
                                        {{ $row['start_time'] ?: '' }}
                                    </span>
                                </p>
                            @endif
                        @endforeach
                        @unless ($anyService) <p class="text-slate-400">Ninguno</p> @endunless
                    </div>

                    <div class="rounded-lg bg-slate-50 p-3">
                        <p class="text-xs font-semibold uppercase text-slate-500">Saldo por pagar</p>
                        @if ($balance !== null)
                            <p class="text-2xl font-bold {{ $balance > 0 ? 'text-slate-900' : 'text-emerald-700' }}">{{ $money($balance) }} CLP</p>
                            <p class="text-xs text-slate-500">Total {{ $money($totalInt) }} · pagado {{ $money($paidBefore + (int) $payment_amount) }}</p>
                        @else
                            <p class="text-sm text-slate-400">Ingresa el total de la estadía</p>
                        @endif
                    </div>

                    @if ($reservation && $reservation->payments->isNotEmpty())
                        <div>
                            <p class="text-xs font-semibold uppercase text-slate-500">Pagos registrados</p>
                            @foreach ($reservation->payments as $pay)
                                <p class="flex items-center justify-between text-slate-800">
                                    <span>{{ $pay->paid_on->translatedFormat('d M') }} · {{ str_replace('_', ' ', $pay->method) }}</span>
                                    <span>
                                        {{ $money($pay->amount) }}
                                        @if ($pay->receipt_path)
                                            <a href="{{ asset('storage/' . $pay->receipt_path) }}" target="_blank" class="ml-1 text-xs font-semibold text-blue-700">ver</a>
                                        @endif
                                    </span>
                                </p>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </aside>
    </div>
</div>