<?php

namespace App\Livewire;

use App\Models\Reservation;
use App\Models\Room;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.hotel')]
#[Title('Check-out')]
class CheckOut extends Component
{
    use WithFileUploads;

    #[Url] public string $search = '';
    #[Url] public ?int $reservationId = null;

    public $total_amount = '';
    public $payment_amount = '';
    public string $payment_method = 'efectivo';
    public $receipt = null;
    public bool $confirmPending = false;

    public function mount(): void
    {
        if ($this->reservationId) {
            $this->select($this->reservationId);
        }
    }

    public function select(int $id): void
    {
        $reservation = Reservation::where('status', 'en_estadia')->find($id);

        $this->reset(['payment_amount', 'receipt', 'confirmPending']);
        $this->resetErrorBag();
        $this->reservationId = $reservation?->id;
        $this->total_amount = $reservation?->total_amount !== null ? (string) $reservation->total_amount : '';
    }

    public function complete(): void
    {
        $this->validate([
            'total_amount' => 'nullable|integer|min:0',
            'payment_amount' => 'nullable|integer|min:0',
            'payment_method' => 'required|in:efectivo,transferencia,link_externo,otro',
            'receipt' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ], [
            'integer' => 'Debe ser un número entero.',
            'min' => 'Valor demasiado bajo.',
            'mimes' => 'Sube una imagen (JPG, PNG, WEBP) o un PDF.',
            'max' => 'El archivo es muy pesado (máx. 5 MB).',
        ]);

        $reservation = Reservation::with(['payments', 'rooms'])
            ->where('status', 'en_estadia')
            ->findOrFail($this->reservationId);

        $newPayment = (int) $this->payment_amount;
        $total = ($this->total_amount === '' || $this->total_amount === null)
            ? $reservation->total_amount
            : (int) $this->total_amount;
        $pending = $total !== null ? max(0, $total - ($reservation->total_paid + $newPayment)) : 0;

        if ($newPayment > 0 && $this->payment_method === 'transferencia' && ! $this->receipt) {
            $this->addError('receipt', 'Adjunta la foto del comprobante de la transferencia.');
            return;
        }

        if ($pending > 0 && ! $this->confirmPending) {
            $this->addError('confirmPending', 'Queda un saldo pendiente de $' . number_format($pending, 0, ',', '.') . '. Registra el pago o confirma que el huésped sale con saldo.');
            return;
        }

        DB::transaction(function () use ($reservation, $newPayment, $total) {
            if ($newPayment > 0) {
                $reservation->payments()->create([
                    'amount' => $newPayment,
                    'method' => $this->payment_method,
                    'paid_on' => today(),
                    'receipt_path' => $this->receipt ? $this->receipt->store('receipts', 'public') : null,
                ]);
            }

            $update = ['status' => 'finalizada', 'checked_out_at' => now()];

            if ($total !== null) {
                $update['total_amount'] = $total;
            }

            // Salida anticipada: se libera la habitación desde hoy
            if ($reservation->check_out_date->isFuture()) {
                $update['check_out_date'] = today();
            }

            $reservation->update($update);
            $reservation->serviceBookings()->where('status', 'reservado')->update(['status' => 'realizado']);

            // Las habitaciones quedan pendientes de limpieza en el semáforo
            Room::whereIn('id', $reservation->rooms->pluck('id'))->update(['needs_cleaning' => true]);
        });

        session()->flash('ok', 'Check-out completado. Las habitaciones quedaron en limpieza.');

        $this->reset(['reservationId', 'total_amount', 'payment_amount', 'receipt', 'confirmPending']);
    }

    public function render()
    {
        $term = '%' . $this->search . '%';

        $list = Reservation::with(['holder', 'rooms.building'])
            ->where('status', 'en_estadia')
            ->when($this->search !== '', function ($q) use ($term) {
                $q->where(function ($w) use ($term) {
                    $w->whereHas('holder', fn ($h) => $h->where('full_name', 'like', $term)->orWhere('document_number', 'like', $term))
                      ->orWhereHas('rooms', fn ($r) => $r->where('name', 'like', $term));
                });
            })
            ->orderBy('check_out_date')
            ->get();

        $selected = $this->reservationId
            ? Reservation::with(['holder', 'guests', 'rooms.building', 'payments', 'serviceBookings.service'])
                ->where('status', 'en_estadia')
                ->find($this->reservationId)
            : null;

        return view('livewire.check-out', compact('list', 'selected'));
    }
}