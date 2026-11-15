<?php

namespace App\Livewire;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\Service;
use App\Models\ServiceBooking;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.hotel')]
#[Title('Servicios y reservas')]
class ServiceBoard extends Component
{
    #[Url] public string $date = '';
    #[Url] public string $category = '';

    public bool $showForm = false;
    public $form_reservation_id = '';
    public $form_service_id = '';
    public string $form_date = '';
    public string $form_start = '';
    public string $form_end = '';
    public $form_people = 1;
    public string $form_notes = '';

    public function mount(): void
    {
        $this->date = $this->date ?: today()->toDateString();
    }

    public function previousDay(): void
    {
        $this->date = Carbon::parse($this->date)->subDay()->toDateString();
    }

    public function nextDay(): void
    {
        $this->date = Carbon::parse($this->date)->addDay()->toDateString();
    }

    public function goToday(): void
    {
        $this->date = today()->toDateString();
    }

    // ---------- Formulario de reserva ----------

    public function openForm(?int $serviceId = null): void
    {
        $this->resetErrorBag();
        $this->form_reservation_id = '';
        $this->form_service_id = $serviceId ? (string) $serviceId : '';
        $this->form_date = $this->date;
        $this->form_start = '';
        $this->form_end = '';
        $this->form_people = 1;
        $this->form_notes = '';
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetErrorBag();
    }

    public function save(): void
    {
        $this->validate([
            'form_reservation_id' => 'required|exists:reservations,id',
            'form_service_id' => 'required|exists:services,id',
            'form_date' => 'required|date',
            'form_start' => 'nullable|date_format:H:i',
            'form_end' => 'nullable|date_format:H:i',
            'form_people' => 'required|integer|min:1|max:30',
            'form_notes' => 'nullable|string|max:500',
        ], [
            'required' => 'Este campo es obligatorio.',
            'exists' => 'Selecciona una opción válida.',
            'date' => 'Fecha inválida.',
            'date_format' => 'Hora inválida.',
            'integer' => 'Debe ser un número entero.',
            'min' => 'Valor demasiado bajo.',
            'max' => 'Valor demasiado alto.',
        ]);

        $reservation = Reservation::findOrFail($this->form_reservation_id);
        $service = Service::findOrFail($this->form_service_id);

        if (! in_array($reservation->status, ['reservada', 'en_estadia'])) {
            $this->addError('form_reservation_id', 'Esa reserva ya no está activa.');
            return;
        }

        if ($this->form_date < $reservation->check_in_date->toDateString()
            || $this->form_date > $reservation->check_out_date->toDateString()) {
            $this->addError('form_date', 'La fecha debe estar dentro de la estadía del huésped.');
            return;
        }

        if ((int) $this->form_people > $reservation->people_count) {
            $this->addError('form_people', "El grupo tiene {$reservation->people_count} personas.");
            return;
        }

        $start = $this->form_start ?: null;
        $end = $this->form_end ?: null;

        if ($service->requires_schedule) {
            if (! $start || ! $end || $end <= $start) {
                $this->addError('form_start', 'Indica una hora de inicio y una de término válidas.');
                return;
            }

            if (ServiceBooking::hasConflict($service->id, $this->form_date, $start, $end)) {
                $this->addError('form_start', "{$service->name} ya está reservado en ese horario.");
                return;
            }
        }

        $reservation->serviceBookings()->create([
            'service_id' => $service->id,
            'date' => $this->form_date,
            'start_time' => $start,
            'end_time' => $end,
            'people_count' => (int) $this->form_people,
            'notes' => $this->form_notes ?: null,
        ]);

        $this->showForm = false;
        $this->date = $this->form_date;
        session()->flash('ok', "Reserva de {$service->name} guardada.");
    }

    public function setStatus(int $bookingId, string $status): void
    {
        abort_unless(in_array($status, ['realizado', 'cancelado'], true), 422);

        ServiceBooking::findOrFail($bookingId)->update(['status' => $status]);
    }

    // ---------- Vista ----------

    public function render()
    {
        $date = Carbon::parse($this->date)->toDateString();

        $services = Service::where('active', true)->orderBy('id')->get();

        $bookings = ServiceBooking::with(['reservation.holder', 'reservation.rooms.building'])
            ->whereDate('date', $date)
            ->orderBy('start_time')
            ->get()
            ->groupBy('service_id');

        $activeFor = fn ($serviceId) => $bookings->get($serviceId, collect())->where('status', '!=', 'cancelado');

        // Tarjetas de resumen
        $cards = [];
        $meals = [];

        foreach ($services as $s) {
            $list = $activeFor($s->id);

            if ($s->category === 'comida') {
                $meals[] = $s->name . ' ' . $list->sum('people_count');
                continue;
            }

            if ($s->category === 'instalacion') {
                $first = $list->first();
                $cards[] = [
                    'title' => $s->name,
                    'value' => $first ? 'Reservado' : 'Libre',
                    'sub' => $first
                        ? $first->time_range . ($list->count() > 1 ? ' (+' . ($list->count() - 1) . ' más)' : '')
                        : 'Sin reservas hoy',
                    'tone' => $first ? 'amber' : 'emerald',
                ];
                continue;
            }

            $noun = $s->category === 'masaje'
                ? ($list->count() === 1 ? 'sesión' : 'sesiones')
                : ($list->count() === 1 ? 'salida' : 'salidas');

            $cards[] = [
                'title' => $s->name,
                'value' => $list->count() . ' ' . $noun,
                'sub' => $list->sum('people_count') . ' personas',
                'tone' => 'slate',
            ];
        }

        if ($meals) {
            $mealGuests = $services->where('category', 'comida')->sum(fn ($s) => $activeFor($s->id)->sum('people_count'));
            $cards[] = [
                'title' => 'Gastronomía',
                'value' => $mealGuests . ' cubiertos',
                'sub' => implode(' · ', $meals),
                'tone' => 'slate',
            ];
        }

        // Ocupación y total de reservas del día
        $rooms = Room::withStayOn($date)->get();
        $occupancy = $rooms->count()
            ? (int) round($rooms->filter(fn ($r) => $r->boardStatus(false) === 'ocupada')->count() / $rooms->count() * 100)
            : 0;
        $totalBookings = $bookings->flatten()->where('status', '!=', 'cancelado')->count();

        // Reservas de hospedaje elegibles para el formulario
        $reservationOptions = collect();
        if ($this->showForm && $this->form_date) {
            $reservationOptions = Reservation::with(['holder', 'rooms.building'])
                ->whereIn('status', ['reservada', 'en_estadia'])
                ->whereDate('check_in_date', '<=', $this->form_date)
                ->whereDate('check_out_date', '>=', $this->form_date)
                ->orderBy('check_in_date')
                ->get();
        }

        $visible = $services
            ->when($this->category !== '', fn ($c) => $c->where('category', $this->category))
            ->groupBy('category');

        return view('livewire.service-board', [
            'services' => $services,
            'visible' => $visible,
            'bookings' => $bookings,
            'cards' => $cards,
            'occupancy' => $occupancy,
            'totalBookings' => $totalBookings,
            'reservationOptions' => $reservationOptions,
            'dateLabel' => Carbon::parse($date)->translatedFormat('l, d F Y'),
        ]);
    }
}