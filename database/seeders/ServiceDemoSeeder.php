<?php

namespace Database\Seeders;

use App\Models\Reservation;
use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceDemoSeeder extends Seeder
{
    public function run(): void
    {
        $reservation = fn (string $name) => Reservation::whereHas('holder', fn ($q) => $q->where('full_name', $name))->firstOrFail();
        $service = fn (string $name) => Service::where('name', $name)->value('id');

        $camila = $reservation('Camila Rojas');
        $marta = $reservation('Marta Tapia');
        $andres = $reservation('Andrés Silva');

        $camila->serviceBookings()->createMany([
            ['service_id' => $service('Masaje'), 'date' => today(), 'start_time' => '16:00', 'end_time' => '17:00', 'people_count' => 1],
            ['service_id' => $service('Desayuno'), 'date' => today(), 'people_count' => 2],
            ['service_id' => $service('Cena'), 'date' => today(), 'people_count' => 2],
        ]);

        $marta->serviceBookings()->createMany([
            ['service_id' => $service('Masaje'), 'date' => today(), 'start_time' => '17:00', 'end_time' => '18:00', 'people_count' => 1],
            ['service_id' => $service('Desayuno'), 'date' => today(), 'people_count' => 4],
            ['service_id' => $service('Almuerzo'), 'date' => today(), 'people_count' => 4],
            ['service_id' => $service('Guía de excursiones'), 'date' => today(), 'start_time' => '09:00', 'end_time' => '13:00', 'people_count' => 4, 'status' => 'realizado'],
        ]);

        $andres->serviceBookings()->createMany([
            ['service_id' => $service('Pool'), 'date' => today(), 'start_time' => '15:00', 'end_time' => '17:00', 'people_count' => 2],
            ['service_id' => $service('Desayuno'), 'date' => today(), 'people_count' => 2],
        ]);
    }
}