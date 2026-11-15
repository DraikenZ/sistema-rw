<?php

namespace App\Livewire;

use App\Models\Guest;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Service;
use App\Models\ServiceBooking;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.hotel')]
#[Title('Check-in')]
class ReservationForm extends Component
{
    use WithFileUploads;

    public ?int $reservationId = null;

    // 1. Titular
    public string $holder_name = '';
    public string $document_type = 'rut';
    public string $document_number = '';
    public string $country = 'Chile';
    public string $phone = '';
    public string $email = '';
    public string $address = '';
    public string $lookupMessage = '';

    // 2. Grupo
    public $people_count = 1;
    public array $companions = [];

    // 3. Habitaciones y fechas
    public string $check_in_date = '';
    public string $check_out_date = '';
    public string $arrival_time = '15:00';
    public string $departure_time = '12:00';
    public array $selectedRooms = [];
    public array $extraBeds = [];
    public string $notes = '';

    // 4. Servicios
    public array $serviceRows = [];

    // 5. Pago
    public $total_amount = '';
    public $payment_amount = '';
    public string $payment_method = 'efectivo';
    public string $payment_date = '';
    public $receipt = null;

    public function mount(?Reservation $reservation = null): void
    {
        $this->check_in_date = today()->toDateString();
        $this->check_out_date = today()->addDay()->toDateString();
        $this->payment_date = today()->toDateString();

        if ($reservation) {
            abort_if(in_array($reservation->status, ['finalizada', 'cancelada']), 403, 'Esta reserva ya está cerrada.');

            $this->reservationId = $reservation->id;
            $this->fillFrom($reservation->load([
                'holder', 'guests', 'rooms',
                'serviceBookings' => fn ($q) => $q->where('status', '!=', 'cancelado'),
            ]));
        }
    }

    private function fillFrom(Reservation $r): void
    {
        $h = $r->holder;
        $this->holder_name = $h->full_name;
        $this->document_type = $h->document_type ?? 'rut';
        $this->document_number = $h->document_number ?? '';
        $this->country = $h->country ?? '';
        $this->phone = $h->phone ?? '';
        $this->email = $h->email ?? '';
        $this->address = $h->address ?? '';

        $this->people_count = $r->people_count;
        $this->companions = $r->guests->map(fn ($g) => [
            'name' => $g->full_name,
            'document_type' => $g->document_type ?? 'rut',
            'document_number' => $g->document_number ?? '',
        ])->values()->all();

        $this->check_in_date = $r->check_in_date->toDateString();
        $this->check_out_date = $r->check_out_date->toDateString();
        $this->arrival_time = $r->arrival_time ? substr($r->arrival_time, 0, 5) : '';
        $this->departure_time = $r->departure_time ? substr($r->departure_time, 0, 5) : '';
        $this->selectedRooms = $r->rooms->pluck('id')->map(fn ($id) => (string) $id)->all();
        $this->extraBeds = $r->rooms->mapWithKeys(fn ($room) => [$room->id => (bool) $room->pivot->extra_bed])->all();
        $this->notes = $r->notes ?? '';
        $this->total_amount = $r->total_amount !== null ? (string) $r->total_amount : '';

        $this->serviceRows = $r->serviceBookings->map(fn ($b) => [
            'service_id' => (string) $b->service_id,
            'date' => $b->date->toDateString(),
            'start_time' => $b->start_time ? substr($b->start_time, 0, 5) : '',
            'end_time' => $b->end_time ? substr($b->end_time, 0, 5) : '',
            'people_count' => $b->people_count,
            'status' => $b->status,
        ])->all();
    }

    // ---------- Titular ----------

    public function lookupHolder(): void
    {
        $this->lookupMessage = '';

        if (trim($this->document_number) === '') {
            return;
        }

        $this->document_number = $this->normalizeDocument($this->document_type, $this->document_number);

        $guest = Guest::where('document_type', $this->document_type)
            ->where('document_number', $this->document_number)
            ->first();

        if (! $guest) {
            return;
        }

        $this->holder_name = $guest->full_name;
        $this->country = $guest->country ?? $this->country;
        $this->phone = $guest->phone ?? $this->phone;
        $this->email = $guest->email ?? $this->email;
        $this->address = $guest->address ?? $this->address;
        $this->lookupMessage = 'Huésped encontrado: se cargaron sus datos guardados.';
    }

    // ---------- Acompañantes y servicios ----------

    public function addCompanion(): void
    {
        $this->companions[] = ['name' => '', 'document_type' => 'rut', 'document_number' => ''];
        $this->people_count = max((int) $this->people_count, 1 + count($this->companions));
    }

    public function removeCompanion(int $index): void
    {
        unset($this->companions[$index]);
        $this->companions = array_values($this->companions);
    }

    public function addServiceRow(): void
    {
        $this->serviceRows[] = [
            'service_id' => '', 'date' => $this->check_in_date,
            'start_time' => '', 'end_time' => '', 'people_count' => 1,
        ];
    }

    public function removeServiceRow(int $index): void
    {
        unset($this->serviceRows[$index]);
        $this->serviceRows = array_values($this->serviceRows);
    }

    // ---------- Habitaciones ----------

    public function updatedCheckInDate(): void
    {
        $this->pruneRooms();
    }

    public function updatedCheckOutDate(): void
    {
        $this->pruneRooms();
    }

    private function pruneRooms(): void
    {
        $ids = $this->availableRooms()->pluck('id')->map(fn ($i) => (string) $i)->all();
        $this->selectedRooms = array_values(array_intersect($this->selectedRooms, $ids));
    }

    // Habitaciones libres en las fechas elegidas (sin contar esta misma reserva)
    private function availableRooms()
    {
        if (! $this->check_in_date || ! $this->check_out_date || $this->check_out_date <= $this->check_in_date) {
            return collect();
        }

        $in = $this->check_in_date;
        $out = $this->check_out_date;

        return Room::with('building')
            ->where('out_of_service', false)
            ->whereDoesntHave('reservations', function ($q) use ($in, $out) {
                $q->whereIn('reservations.status', ['reservada', 'en_estadia'])
                    ->where('reservations.check_in_date', '<', $out)
                    ->where('reservations.check_out_date', '>', $in)
                    ->when($this->reservationId, fn ($q) => $q->where('reservations.id', '!=', $this->reservationId));
            })
            ->orderBy('building_id')
            ->orderBy('id')
            ->get();
    }

    // ---------- Guardar ----------

    public function saveReservation(): void
    {
        $this->persist(false);
    }

    public function completeCheckIn(): void
    {
        $this->persist(true);
    }

    private function persist(bool $checkIn): void
    {
        $this->validate();

        if ((int) $this->people_count < 1 + count($this->companions)) {
            $this->addError('people_count', 'Hay más acompañantes registrados que personas en el grupo.');
            return;
        }

        $roomIds = array_map('intval', $this->selectedRooms);

        // Disponibilidad en las fechas
        $notAvailable = array_diff($roomIds, $this->availableRooms()->pluck('id')->all());
        if ($notAvailable) {
            $this->addError('selectedRooms', 'Alguna habitación elegida ya no está disponible en esas fechas.');
            return;
        }

        // Capacidad
        $rooms = Room::whereIn('id', $roomIds)->get();
        $capacity = $rooms->sum('capacity') + $rooms->filter(fn ($r) => ! empty($this->extraBeds[$r->id]))->count();
        if ((int) $this->people_count > $capacity) {
            $this->addError('people_count', "Las habitaciones elegidas tienen capacidad para {$capacity} personas.");
            return;
        }

        // Al hacer check-in, la habitación no puede seguir ocupada por otro huésped
        if ($checkIn) {
            $occupied = Room::whereIn('id', $roomIds)->whereHas('reservations', fn ($r) => $r
                ->where('reservations.status', 'en_estadia')
                ->when($this->reservationId, fn ($q) => $q->where('reservations.id', '!=', $this->reservationId))
            )->get();

            if ($occupied->isNotEmpty()) {
                $this->addError('selectedRooms', 'Aún hay huéspedes en: ' . $occupied->pluck('name')->join(', ') . '. Haz primero su check-out.');
                return;
            }
        }

        if ((int) $this->payment_amount > 0 && $this->payment_method === 'transferencia' && ! $this->receipt) {
            $this->addError('receipt', 'Adjunta la foto del comprobante de la transferencia.');
            return;
        }

        $docNumber = $this->normalizeDocument($this->document_type, $this->document_number);

        $reservation = DB::transaction(function () use ($checkIn, $roomIds, $docNumber) {
            $holder = Guest::updateOrCreate(
                ['document_type' => $this->document_type, 'document_number' => $docNumber],
                [
                    'full_name' => trim($this->holder_name),
                    'country' => $this->country,
                    'address' => $this->address,
                    'email' => $this->email,
                    'phone' => $this->phone,
                ]
            );

            $data = [
                'guest_id' => $holder->id,
                'people_count' => (int) $this->people_count,
                'check_in_date' => $this->check_in_date,
                'check_out_date' => $this->check_out_date,
                'arrival_time' => $this->arrival_time ?: null,
                'departure_time' => $this->departure_time ?: null,
                'total_amount' => ($this->total_amount === '' || $this->total_amount === null) ? null : (int) $this->total_amount,
                'notes' => $this->notes ?: null,
            ];

            if ($this->reservationId) {
                $reservation = Reservation::findOrFail($this->reservationId);
                $reservation->update($data);
            } else {
                $reservation = Reservation::create($data + ['status' => 'reservada', 'created_by' => Auth::id()]);
            }

            if ($checkIn) {
                $reservation->update([
                    'status' => 'en_estadia',
                    'checked_in_at' => $reservation->checked_in_at ?? now(),
                ]);
            }

            // Habitaciones (puede ser más de una)
            $sync = [];
            foreach ($roomIds as $id) {
                $sync[$id] = ['extra_bed' => (bool) ($this->extraBeds[$id] ?? false)];
            }
            $reservation->rooms()->sync($sync);

            // Acompañantes
            $guestIds = [];
            foreach ($this->companions as $c) {
                $name = trim($c['name']);
                $doc = trim($c['document_number'] ?? '');

                if ($doc !== '') {
                    $g = Guest::updateOrCreate(
                        ['document_type' => $c['document_type'], 'document_number' => $this->normalizeDocument($c['document_type'], $doc)],
                        ['full_name' => $name]
                    );
                } else {
                    $g = $reservation->guests()->whereNull('document_number')->where('full_name', $name)->first()
                        ?? Guest::create(['full_name' => $name]);
                }
                $guestIds[] = $g->id;
            }
            $reservation->guests()->sync($guestIds);

            // Servicios (se recrean; si hay choque de horario se cancela todo)
            $reservation->serviceBookings()->where('status', '!=', 'cancelado')->delete();
            foreach ($this->serviceRows as $i => $row) {
                $service = Service::findOrFail($row['service_id']);
                $start = $row['start_time'] ?: null;
                $end = $row['end_time'] ?: null;

                if ($service->requires_schedule) {
                    if (! $start || ! $end || $end <= $start) {
                        throw ValidationException::withMessages([
                            "serviceRows.$i.start_time" => "Indica hora de inicio y término para {$service->name}.",
                        ]);
                    }
                    if (ServiceBooking::hasConflict($service->id, $row['date'], $start, $end)) {
                        throw ValidationException::withMessages([
                            "serviceRows.$i.start_time" => "{$service->name} ya está reservado en ese horario.",
                        ]);
                    }
                }

                $reservation->serviceBookings()->create([
                    'service_id' => $service->id,
                    'date' => $row['date'],
                    'start_time' => $start,
                    'end_time' => $end,
                    'people_count' => (int) $row['people_count'],
                    'status' => $row['status'] ?? 'reservado',
                ]);
            }

            // Pago con comprobante
            if ((int) $this->payment_amount > 0) {
                $reservation->payments()->create([
                    'amount' => (int) $this->payment_amount,
                    'method' => $this->payment_method,
                    'paid_on' => $this->payment_date,
                    'receipt_path' => $this->receipt ? $this->receipt->store('receipts', 'public') : null,
                ]);
            }

            return $reservation;
        });

        session()->flash('ok', $checkIn
            ? 'Check-in completado. Entrega las llaves al huésped.'
            : 'Reserva guardada correctamente.');

        $this->redirectRoute('checkin.show', ['reservation' => $reservation->id]);
    }

    // ---------- Validación ----------

    protected function rules(): array
    {
        return [
            'holder_name' => 'required|string|max:255',
            'document_type' => 'required|in:rut,pasaporte,ci',
            'document_number' => ['required', 'string', 'max:30', function ($attribute, $value, $fail) {
                if ($this->document_type === 'rut' && ! $this->isValidRut($value)) {
                    $fail('El RUT no es válido.');
                }
            }],
            'country' => 'required|string|max:100',
            'phone' => 'required|string|max:30',
            'email' => 'required|email|max:255',
            'address' => 'required|string|max:255',
            'people_count' => 'required|integer|min:1|max:30',
            'companions.*.name' => 'required|string|max:255',
            'companions.*.document_type' => 'required|in:rut,pasaporte,ci',
            'companions.*.document_number' => 'nullable|string|max:30',
            'check_in_date' => 'required|date',
            'check_out_date' => 'required|date|after:check_in_date',
            'arrival_time' => 'nullable|date_format:H:i',
            'departure_time' => 'nullable|date_format:H:i',
            'selectedRooms' => 'required|array|min:1',
            'notes' => 'nullable|string|max:1000',
            'serviceRows.*.service_id' => 'required|exists:services,id',
            'serviceRows.*.date' => 'required|date|after_or_equal:check_in_date|before_or_equal:check_out_date',
            'serviceRows.*.start_time' => 'nullable|date_format:H:i',
            'serviceRows.*.end_time' => 'nullable|date_format:H:i',
            'serviceRows.*.people_count' => 'required|integer|min:1',
            'total_amount' => 'nullable|integer|min:0',
            'payment_amount' => 'nullable|integer|min:0',
            'payment_method' => 'required|in:efectivo,transferencia,link_externo,otro',
            'payment_date' => 'required|date',
            'receipt' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ];
    }

    protected function messages(): array
    {
        return [
            'required' => 'Este campo es obligatorio.',
            'email' => 'Ingresa un correo válido.',
            'max' => 'Valor demasiado largo o archivo muy pesado (máx. 5 MB).',
            'min' => 'Valor demasiado bajo.',
            'integer' => 'Debe ser un número entero.',
            'date' => 'Fecha inválida.',
            'date_format' => 'Hora inválida.',
            'in' => 'Valor no permitido.',
            'exists' => 'Selecciona una opción válida.',
            'mimes' => 'Sube una imagen (JPG, PNG, WEBP) o un PDF.',
            'check_out_date.after' => 'La salida debe ser posterior a la llegada.',
            'serviceRows.*.date.after_or_equal' => 'La fecha debe estar dentro de la estadía.',
            'serviceRows.*.date.before_or_equal' => 'La fecha debe estar dentro de la estadía.',
            'selectedRooms.required' => 'Selecciona al menos una habitación.',
            'selectedRooms.min' => 'Selecciona al menos una habitación.',
        ];
    }

    // ---------- Documentos ----------

    private function normalizeDocument(string $type, string $value): string
    {
        $value = trim($value);

        if ($type === 'rut') {
            $clean = strtoupper(preg_replace('/[^0-9kK]/', '', $value));
            if (strlen($clean) < 2) {
                return $value;
            }
            return number_format((int) substr($clean, 0, -1), 0, ',', '.') . '-' . substr($clean, -1);
        }

        return strtoupper($value);
    }

    private function isValidRut(string $value): bool
    {
        $clean = strtoupper(preg_replace('/[^0-9kK]/', '', $value));
        if (strlen($clean) < 2) {
            return false;
        }

        $body = substr($clean, 0, -1);
        $dv = substr($clean, -1);
        $sum = 0;
        $mul = 2;

        foreach (array_reverse(str_split($body)) as $digit) {
            $sum += (int) $digit * $mul;
            $mul = $mul === 7 ? 2 : $mul + 1;
        }

        $r = 11 - ($sum % 11);
        $expected = $r === 11 ? '0' : ($r === 10 ? 'K' : (string) $r);

        return $dv === $expected;
    }

    // ---------- Vista ----------

    public function render()
    {
        $available = $this->availableRooms();
        $selected = Room::with('building')->whereIn('id', array_map('intval', $this->selectedRooms))->get();

        $capacity = $selected->sum('capacity')
            + $selected->filter(fn ($r) => ! empty($this->extraBeds[$r->id]))->count();

        $nights = 0;
        if ($this->check_in_date && $this->check_out_date && $this->check_out_date > $this->check_in_date) {
            $nights = (int) Carbon::parse($this->check_in_date)->diffInDays($this->check_out_date);
        }

        return view('livewire.reservation-form', [
            'reservation' => $this->reservationId
                ? Reservation::with(['payments'])->find($this->reservationId)
                : null,
            'availableByBuilding' => $available->groupBy(fn ($r) => $r->building->name),
            'selectedRoomModels' => $selected,
            'capacity' => $capacity,
            'nights' => $nights,
            'services' => Service::where('active', true)->orderBy('category')->orderBy('id')->get(),
            'pendingList' => $this->reservationId ? collect() : Reservation::with('holder')
                ->where('status', 'reservada')
                ->orderBy('check_in_date')
                ->limit(8)
                ->get(),
        ]);
    }
}