<?php

namespace App\Livewire;

use App\Models\Guest;
use App\Models\Reservation;
use App\Models\Tag;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.hotel')]
#[Title('Huéspedes')]
class GuestDirectory extends Component
{
    #[Url] public string $search = '';
    #[Url] public string $filter = '';   // '' | en_estadia | salida_hoy | proxima
    #[Url] public string $tag = '';
    #[Url] public ?int $guestId = null;

    public bool $editing = false;
    public ?int $editId = null;
    public string $f_name = '';
    public string $f_doc_type = 'rut';
    public string $f_doc_number = '';
    public string $f_country = '';
    public string $f_phone = '';
    public string $f_email = '';
    public string $f_address = '';
    public string $f_notes = '';
    public array $f_tags = [];
    public string $newTag = '';

    public function select(int $id): void
    {
        $this->guestId = $id;
        $this->cancelEdit();
    }

    // ---------- Edición ----------

    public function startEdit(int $id): void
    {
        $guest = Guest::with('tags')->findOrFail($id);

        $this->resetErrorBag();
        $this->editId = $guest->id;
        $this->f_name = $guest->full_name;
        $this->f_doc_type = $guest->document_type ?? 'rut';
        $this->f_doc_number = $guest->document_number ?? '';
        $this->f_country = $guest->country ?? '';
        $this->f_phone = $guest->phone ?? '';
        $this->f_email = $guest->email ?? '';
        $this->f_address = $guest->address ?? '';
        $this->f_notes = $guest->notes ?? '';
        $this->f_tags = $guest->tags->pluck('id')->map(fn ($i) => (string) $i)->all();
        $this->newTag = '';
        $this->editing = true;
    }

    public function startNew(): void
    {
        $this->resetErrorBag();
        $this->reset(['editId', 'f_name', 'f_doc_type', 'f_doc_number', 'f_country', 'f_phone', 'f_email', 'f_address', 'f_notes', 'f_tags', 'newTag']);
        $this->editing = true;
    }

    public function cancelEdit(): void
    {
        $this->editing = false;
        $this->resetErrorBag();
    }

    public function addTag(): void
    {
        $name = trim($this->newTag);

        if ($name === '') {
            return;
        }

        if (mb_strlen($name) > 40) {
            $this->addError('newTag', 'La etiqueta es muy larga (máx. 40 caracteres).');
            return;
        }

        $tag = Tag::firstOrCreate(['name' => $name]);

        if (! in_array((string) $tag->id, $this->f_tags, true)) {
            $this->f_tags[] = (string) $tag->id;
        }

        $this->newTag = '';
        $this->resetErrorBag('newTag');
    }

    public function save(): void
    {
        $this->validate([
            'f_name' => 'required|string|max:255',
            'f_doc_type' => 'required|in:rut,pasaporte,ci',
            'f_doc_number' => ['nullable', 'string', 'max:30', function ($attribute, $value, $fail) {
                if ($value && $this->f_doc_type === 'rut' && ! $this->isValidRut($value)) {
                    $fail('El RUT no es válido.');
                }
            }],
            'f_country' => 'nullable|string|max:100',
            'f_phone' => 'nullable|string|max:30',
            'f_email' => 'nullable|email|max:255',
            'f_address' => 'nullable|string|max:255',
            'f_notes' => 'nullable|string|max:2000',
            'f_tags' => 'array',
        ], [
            'required' => 'Este campo es obligatorio.',
            'email' => 'Ingresa un correo válido.',
            'max' => 'Texto demasiado largo.',
            'in' => 'Valor no permitido.',
        ]);

        $docNumber = trim($this->f_doc_number) !== ''
            ? $this->normalizeDocument($this->f_doc_type, $this->f_doc_number)
            : null;

        if ($docNumber) {
            $duplicate = Guest::where('document_type', $this->f_doc_type)
                ->where('document_number', $docNumber)
                ->when($this->editId, fn ($q) => $q->where('id', '!=', $this->editId))
                ->exists();

            if ($duplicate) {
                $this->addError('f_doc_number', 'Ya existe un huésped con ese documento.');
                return;
            }
        }

        $data = [
            'full_name' => trim($this->f_name),
            'document_type' => $docNumber ? $this->f_doc_type : null,
            'document_number' => $docNumber,
            'country' => $this->f_country ?: null,
            'phone' => $this->f_phone ?: null,
            'email' => $this->f_email ?: null,
            'address' => $this->f_address ?: null,
            'notes' => $this->f_notes ?: null,
        ];

        $guest = $this->editId
            ? tap(Guest::findOrFail($this->editId))->update($data)
            : Guest::create($data);

        $guest->tags()->sync(array_map('intval', $this->f_tags));

        $this->guestId = $guest->id;
        $this->editing = false;
        session()->flash('ok', 'Ficha guardada correctamente.');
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
        $today = today()->toDateString();

        // Directorio: huéspedes con documento o que han sido titulares
        $base = Guest::query()->where(fn ($q) => $q->whereNotNull('document_number')->orWhereHas('reservations'));

        $counts = [
            'todos' => (clone $base)->count(),
            'en_estadia' => (clone $base)->whereHas('reservations', fn ($r) => $r->where('status', 'en_estadia'))->count(),
            'salida_hoy' => (clone $base)->whereHas('reservations', fn ($r) => $r->where('status', 'en_estadia')->whereDate('check_out_date', '<=', $today))->count(),
            'proxima' => (clone $base)->whereHas('reservations', fn ($r) => $r->where('status', 'reservada')->whereDate('check_in_date', '>=', $today))->count(),
        ];

        $query = (clone $base)
            ->with([
                'tags',
                'reservations' => fn ($q) => $q->whereIn('status', ['reservada', 'en_estadia'])->with('rooms.building')->orderBy('check_in_date'),
            ])
            ->withCount(['reservations as visits_count' => fn ($q) => $q->where('status', 'finalizada')]);

        if ($this->search !== '') {
            $term = '%' . $this->search . '%';
            $query->where(fn ($w) => $w->where('full_name', 'like', $term)
                ->orWhere('document_number', 'like', $term)
                ->orWhere('email', 'like', $term)
                ->orWhere('phone', 'like', $term));
        }

        if ($this->tag !== '') {
            $query->whereHas('tags', fn ($t) => $t->where('tags.id', $this->tag));
        }

        if ($this->filter === 'en_estadia') {
            $query->whereHas('reservations', fn ($r) => $r->where('status', 'en_estadia'));
        } elseif ($this->filter === 'salida_hoy') {
            $query->whereHas('reservations', fn ($r) => $r->where('status', 'en_estadia')->whereDate('check_out_date', '<=', $today));
        } elseif ($this->filter === 'proxima') {
            $query->whereHas('reservations', fn ($r) => $r->where('status', 'reservada')->whereDate('check_in_date', '>=', $today));
        }

        $guests = $query->orderBy('full_name')->limit(60)->get();

        // Ficha seleccionada
        $selected = $this->guestId ? Guest::with('tags')->find($this->guestId) : null;
        $selected ??= $guests->first();

        $stay = null;
        $history = collect();

        if ($selected) {
            $stay = $selected->reservations()
                ->with([
                    'rooms.building',
                    'guests',
                    'payments',
                    'serviceBookings' => fn ($q) => $q->where('status', '!=', 'cancelado')->orderBy('date')->orderBy('start_time')->with('service'),
                ])
                ->whereIn('status', ['en_estadia', 'reservada'])
                ->orderByRaw("CASE WHEN status = 'en_estadia' THEN 0 ELSE 1 END")
                ->orderBy('check_in_date')
                ->first();

            $history = $selected->reservations()
                ->with(['rooms.building', 'payments'])
                ->where('status', 'finalizada')
                ->orderByDesc('check_in_date')
                ->get();
        }

        return view('livewire.guest-directory', [
            'guests' => $guests,
            'counts' => $counts,
            'selected' => $selected,
            'stay' => $stay,
            'history' => $history,
            'allTags' => Tag::orderBy('name')->get(),
            'inHouse' => (int) Reservation::where('status', 'en_estadia')->sum('people_count'),
            'departuresToday' => Reservation::where('status', 'en_estadia')->whereDate('check_out_date', '<=', $today)->count(),
            'arrivalsToday' => (int) Reservation::where('status', 'reservada')->whereDate('check_in_date', $today)->sum('people_count'),
        ]);
    }
}