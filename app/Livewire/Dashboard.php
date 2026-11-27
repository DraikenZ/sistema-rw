<?php

namespace App\Livewire;

use App\Models\Reservation;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.hotel')]
#[Title('Dashboard')]
class Dashboard extends Component
{
    public string $selected = '';   // día elegido en el calendario (Y-m-d)
    public string $month = '';      // mes visible (Y-m)

    public function mount(): void
    {
        $this->selected = today()->toDateString();
        $this->month = today()->format('Y-m');
    }

    public function selectDay(string $date): void
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return;
        }
        $this->selected = $date;
        $this->month = substr($date, 0, 7);
    }

    public function shiftMonth(int $step): void
    {
        $this->month = Carbon::createFromFormat('Y-m-d', $this->month . '-01')
            ->addMonths($step > 0 ? 1 : -1)
            ->format('Y-m');
    }

    public function goToday(): void
    {
        $this->selected = today()->toDateString();
        $this->month = today()->format('Y-m');
    }

    /** Reservas que cuentan como llegada */
    private function arriving(): Builder
    {
        return Reservation::query()->where('status', '!=', 'cancelada');
    }

    /** Reservas que cuentan como salida (excluye reservas vencidas que nunca hicieron check-in) */
    private function departing(): Builder
    {
        return Reservation::query()
            ->where('status', '!=', 'cancelada')
            ->where(fn ($q) => $q->where('status', '!=', 'reservada')
                ->orWhere('check_out_date', '>', today()->toDateString()));
    }

    private function dayReservations(string $date): array
    {
        $relations = [
            'holder',
            'rooms.building',
            'payments',
            'serviceBookings' => fn ($s) => $s->whereDate('date', $date)
                ->where('status', '!=', 'cancelado')
                ->orderBy('start_time')
                ->with('service'),
        ];

        return [
            $this->arriving()->with($relations)->whereDate('check_in_date', $date)->get(),
            $this->departing()->with($relations)->whereDate('check_out_date', $date)->get(),
        ];
    }

    public function render()
    {
        $today = today()->toDateString();

        // ---------- Habitaciones y su estado de hoy ----------
        $rooms = Room::withStayOn($today)
            ->with('building')
            ->orderBy('building_id')
            ->orderBy('id')
            ->get();

        $statuses = $rooms->mapWithKeys(fn ($r) => [$r->id => $r->boardStatus()]);

        $counts = array_merge(
            ['libre' => 0, 'reservada' => 0, 'ocupada' => 0, 'limpieza' => 0, 'mantencion' => 0],
            $statuses->countBy()->all()
        );

        $totalRooms = $rooms->count();
        $occupancy = $totalRooms ? (int) round($counts['ocupada'] / $totalRooms * 100) : 0;

        $byBuilding = $rooms->groupBy('building_id')->map(fn ($group) => [
            'total' => $group->count(),
            'occupied' => $group->filter(fn ($r) => $statuses[$r->id] === 'ocupada')->count(),
        ]);

        // ---------- Tarjetas: siempre de hoy ----------
        [$arrivals, $departures] = $this->dayReservations($today);
        $pendingArrivals = $arrivals->where('status', 'reservada');
        $pendingDepartures = $departures->where('status', 'en_estadia');

        // ---------- Cuadro de movimientos: del día elegido en el calendario ----------
        $isToday = $this->selected === $today;
        [$selArrivals, $selDepartures] = $isToday ? [$arrivals, $departures] : $this->dayReservations($this->selected);

        $movements = $selArrivals
            ->map(fn ($r) => ['type' => 'checkin', 'time' => $r->arrival_time, 'done' => in_array($r->status, ['en_estadia', 'finalizada']), 'reservation' => $r])
            ->concat($selDepartures->map(fn ($r) => ['type' => 'checkout', 'time' => $r->departure_time, 'done' => $r->status === 'finalizada', 'reservation' => $r]))
            ->sortBy(fn ($m) => $m['time'] ?? '99:99')
            ->values();

        // ---------- Calendario mensual ----------
        $first = Carbon::createFromFormat('Y-m-d', $this->month . '-01')->startOfDay();
        $gridStart = $first->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $first->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        $range = [$gridStart->toDateString(), $gridEnd->toDateString()];

        $inCounts = $this->arriving()->whereBetween('check_in_date', $range)
            ->selectRaw('check_in_date as d, count(*) as n')->groupBy('check_in_date')
            ->pluck('n', 'd')->mapWithKeys(fn ($n, $d) => [substr((string) $d, 0, 10) => $n]);

        $outCounts = $this->departing()->whereBetween('check_out_date', $range)
            ->selectRaw('check_out_date as d, count(*) as n')->groupBy('check_out_date')
            ->pluck('n', 'd')->mapWithKeys(fn ($n, $d) => [substr((string) $d, 0, 10) => $n]);

        $days = collect();
        for ($d = $gridStart->copy(); $d <= $gridEnd; $d->addDay()) {
            $key = $d->toDateString();
            $days->push([
                'date' => $key,
                'day' => $d->day,
                'inMonth' => $d->month === $first->month,
                'isToday' => $key === $today,
                'in' => $inCounts[$key] ?? 0,
                'out' => $outCounts[$key] ?? 0,
                'label' => $d->translatedFormat('j \d\e F'),
            ]);
        }

        $hour = now()->hour;
        $greeting = $hour < 12 ? '¡Buenos días' : ($hour < 20 ? '¡Buenas tardes' : '¡Buenas noches');

        return view('livewire.dashboard', [
            'greeting' => $greeting,
            'firstName' => explode(' ', trim(Auth::user()->name))[0],
            'dateLabel' => today()->translatedFormat('l, d \d\e F Y'),
            'rooms' => $rooms,
            'statuses' => $statuses,
            'counts' => $counts,
            'totalRooms' => $totalRooms,
            'occupancy' => $occupancy,
            'byBuilding' => $byBuilding,
            'roomsByBuilding' => $rooms->groupBy('building_id'),
            'movements' => $movements,
            'arrivalsCount' => $arrivals->count(),
            'pendingArrivalsCount' => $pendingArrivals->count(),
            'firstArrival' => $pendingArrivals->pluck('arrival_time')->filter()->sort()->first(),
            'departuresCount' => $departures->count(),
            'departuresWithBalance' => $departures->filter(fn ($r) => $r->total_amount !== null && $r->total_paid < $r->total_amount)->count(),
            'firstDeparture' => $pendingDepartures->pluck('departure_time')->filter()->sort()->first(),
            'guestsInHotel' => (int) Reservation::where('status', 'en_estadia')->sum('people_count'),
            // calendario
            'weeks' => $days->chunk(7),
            'monthLabel' => ucfirst($first->translatedFormat('F Y')),
            'isToday' => $isToday,
            'selectedLabel' => Carbon::parse($this->selected)->translatedFormat('l j \d\e F'),
        ]);
    }
}