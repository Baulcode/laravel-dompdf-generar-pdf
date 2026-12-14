<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Factura;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class FacturaSeeder extends Seeder
{
    private const SERVICIOS = [
        ['Desarrollo de módulo a medida en Laravel', 45],
        ['Mantenimiento mensual del sitio web', 120],
        ['Hosting anual con SSL', 89.9],
        ['Diseño de plantilla de factura PDF', 150],
        ['Integración con pasarela de pago', 380],
        ['Consultoría técnica (hora)', 55],
        ['Migración de base de datos MySQL', 240],
        ['Optimización SEO on-page', 199],
        ['Soporte técnico prioritario', 75],
        ['Licencia de plugin premium', 49],
        ['Copia de seguridad en la nube', 15.5],
        ['Formación del equipo (sesión)', 180],
    ];

    public function run(): void
    {
        mt_srand(2026);

        $clientes = collect([
            ['Distribuciones Andinas S.A.C.', '20512345678', 'compras@andinas.example', 'Av. Arequipa 1450', 'Lima'],
            ['Talleres Martínez e Hijos S.L.', 'B-28456123', 'admin@tallermartinez.example', 'C/ de la Industria 22', 'Valencia'],
            ['Café La Montaña', '900123456-7', 'pagos@cafelamontana.example', 'Carrera 7 # 45-10', 'Bogotá'],
            ['Ferretería El Tornillo Feliz', 'FTF-890221', 'contacto@eltornillo.example', 'Calle Hidalgo 310', 'Guadalajara'],
            ['Estudio Creativo Pixel S.L.', 'B-08765432', 'hola@pixel.example', 'Passeig de Gràcia 88', 'Barcelona'],
            ['Clínica Dental Sonrisas', '30-71234567-9', 'administracion@sonrisas.example', 'Av. Santa Fe 2100', 'Buenos Aires'],
            ['Academia Ñandú de Idiomas', '76.543.210-K', 'secretaria@nandu.example', 'Av. Providencia 1234', 'Santiago'],
            ['Logística Rápida del Norte', '20601234567', 'facturas@lrnorte.example', 'Jr. Bolognesi 455', 'Trujillo'],
        ])->map(fn ($c) => Cliente::create([
            'nombre' => $c[0], 'documento' => $c[1], 'email' => $c[2], 'direccion' => $c[3], 'ciudad' => $c[4],
        ]));

        $inicio = Carbon::create(2026, 6, 1);
        $estados = ['pagada', 'pagada', 'pagada', 'pendiente', 'pendiente', 'anulada'];

        for ($i = 0; $i < 30; $i++) {
            $fecha = $inicio->copy()->addDays($i * 6 + mt_rand(0, 4));
            $this->crear($clientes[mt_rand(0, $clientes->count() - 1)], $fecha, $estados[mt_rand(0, 5)], mt_rand(1, 6));
        }

        // Factura larga: sirve para comprobar el salto de página y la cabecera de tabla repetida.
        $this->crear($clientes[0], Carbon::create(2026, 12, 10), 'pendiente', 45,
            'Factura de ejemplo con muchas líneas para ver el salto de página automático.');
    }

    private function crear(Cliente $cliente, Carbon $fecha, string $estado, int $numLineas, ?string $notas = null): void
    {
        $factura = Factura::create([
            'numero' => Factura::siguienteNumero((int) $fecha->format('Y')),
            'cliente_id' => $cliente->id,
            'fecha' => $fecha,
            'vencimiento' => $fecha->copy()->addDays(30),
            'estado' => $estado,
            'impuesto_porcentaje' => 21,
            'notas' => $notas ?? 'Gracias por su confianza.',
        ]);

        for ($n = 0; $n < $numLineas; $n++) {
            [$descripcion, $precio] = self::SERVICIOS[mt_rand(0, count(self::SERVICIOS) - 1)];
            $factura->lineas()->create([
                'descripcion' => $descripcion,
                'cantidad' => mt_rand(1, 10),
                'precio' => $precio,
            ]);
        }
    }
}
