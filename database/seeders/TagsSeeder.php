<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Tags;
use Illuminate\Support\Str;

class TagsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
      $tags = [

            // Atributos del lugar
            ['name' => 'WiFi Gratis', 'type' => 'atributo'],
            ['name' => 'Pet Friendly', 'type' => 'atributo'],
            ['name' => 'Accesible', 'type' => 'atributo'],
            ['name' => 'Aire Acondicionado', 'type' => 'atributo'],
            ['name' => 'Estacionamiento', 'type' => 'atributo'],

            // Servicios
            ['name' => 'Delivery', 'type' => 'servicio'],
            ['name' => 'Domicilio', 'type' => 'servicio'],
            ['name' => 'Reserva Online', 'type' => 'servicio'],
            ['name' => 'Soporte Técnico', 'type' => 'servicio'],
            ['name' => 'Instalación', 'type' => 'servicio'],

            // Métodos de pago
            ['name' => 'Efectivo', 'type' => 'pago'],
            ['name' => 'Tarjetas', 'type' => 'pago'],
            ['name' => 'Transferencia', 'type' => 'pago'],
            ['name' => 'PayPal', 'type' => 'pago'],
            ['name' => 'Crypto', 'type' => 'pago'],

            // Ambiente o estilo
            ['name' => 'Familiar', 'type' => 'estilo'],
            ['name' => 'Romántico', 'type' => 'estilo'],
            ['name' => 'Casual', 'type' => 'estilo'],
            ['name' => 'Elegante', 'type' => 'estilo'],

            // Popularidad o estado
            ['name' => 'Popular', 'type' => 'estado'],
            ['name' => 'Nuevo', 'type' => 'estado'],
            ['name' => 'Destacado', 'type' => 'estado'],
        ];

        foreach ($tags as $tag) {
            Tags::create([
                'name'  => $tag['name'],
                'slug'  => Str::slug($tag['name']),
                'type'  => $tag['type'],
            ]);
        }
    }
}
