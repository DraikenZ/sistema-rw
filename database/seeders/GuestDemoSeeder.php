<?php

namespace Database\Seeders;

use App\Models\Guest;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Tag;
use Illuminate\Database\Seeder;

class GuestDemoSeeder extends Seeder
{
    public function run(): void
    {
        $rooms = Room::orderBy('id')->get()->values();
        $camila = Guest::where('full_name', 'Camila Rojas')->firstOrFail();
        $marta = Guest::where('full_name', 'Marta Tapia')->firstOrFail();

        // Dos estadías anteriores de Camila
        foreach ([[200, 197, 270000], [90, 87, 300000]] as [$daysIn, $daysOut, $total]) {
            $in = today()->subDays($daysIn);
            $out = today()->subDays($daysOut);

            $past = Reservation::create([
                'guest_id' => $camila->id, 'people_count' => 2,
                'check_in_date' => $in, 'check_out_date' => $out,
                'arrival_time' => '15:00', 'departure_time' => '12:00',
                'status' => 'finalizada', 'checked_in_at' => $in, 'checked_out_at' => $out,
                'total_amount' => $total,
            ]);
            $past->rooms()->attach($rooms[0]->id);
            $past->payments()->create(['amount' => $total, 'method' => 'transferencia', 'paid_on' => $in]);
        }

        $camila->tags()->syncWithoutDetaching([Tag::where('name', 'Cliente frecuente')->value('id')]);
        $camila->update(['notes' => 'Prefiere habitaciones tranquilas, lejos del quincho.']);

        // Acompañantes de Marta en su estadía actual
        $stay = Reservation::where('guest_id', $marta->id)->where('status', 'en_estadia')->firstOrFail();
        $stay->guests()->syncWithoutDetaching([
            Guest::create(['full_name' => 'Lucas Tapia'])->id,
            Guest::create(['full_name' => 'Sofía Tapia'])->id,
        ]);
        $marta->update(['notes' => 'Viaja en bicicleta: necesita un lugar seguro para guardarlas.']);
    }
}