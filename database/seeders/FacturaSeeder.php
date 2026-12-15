<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Factura;
use App\Models\User;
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
        ['Libro técnico «Laravel avanzado»', 34.9, 4],   // IVA superreducido
        ['Catering para jornada de formación', 230, 10], // IVA reducido
    ];

    public function run(): void
    {
        mt_srand(2026);

        $admin = User::factory()->create(['name' => 'Ana Admin', 'email' => 'admin@example.com', 'is_admin' => true]);
        $laura = User::factory()->create(['name' => 'Laura Gómez', 'email' => 'laura@example.com']);
        $carlos = User::factory()->create(['name' => 'Carlos Ruiz', 'email' => 'carlos@example.com']);

        // Cada usuario gestiona sus propios clientes.
        $datos = [
            [$laura, 'Distribuciones Andinas S.A.C.', '20512345678', 'compras@andinas.example', 'Av. Arequipa 1450', 'Lima'],
            [$laura, 'Talleres Martínez e Hijos S.L.', 'B-28456123', 'admin@tallermartinez.example', 'C/ de la Industria 22', 'Valencia'],
            [$laura, 'Café La Montaña', '900123456-7', 'pagos@cafelamontana.example', 'Carrera 7 # 45-10', 'Bogotá'],
            [$carlos, 'Ferretería El Tornillo Feliz', 'FTF-890221', 'contacto@eltornillo.example', 'Calle Hidalgo 310', 'Guadalajara'],
            [$carlos, 'Estudio Creativo Pixel S.L.', 'B-08765432', 'hola@pixel.example', 'Passeig de Gràcia 88', 'Barcelona'],
            [$carlos, 'Academia Ñandú de Idiomas', '76.543.210-K', 'secretaria@nandu.example', 'Av. Providencia 1234', 'Santiago'],
            [$admin, 'Clínica Dental Sonrisas', '30-71234567-9', 'administracion@sonrisas.example', 'Av. Santa Fe 2100', 'Buenos Aires'],
            [$admin, 'Logística Rápida del Norte', '20601234567', 'facturas@lrnorte.example', 'Jr. Bolognesi 455', 'Trujillo'],
        ];
        $clientes = collect($datos)->map(fn ($c) => $c[0]->clientes()->create([
            'nombre' => $c[1], 'documento' => $c[2], 'email' => $c[3], 'direccion' => $c[4], 'ciudad' => $c[5],
        ]))->groupBy('user_id');

        $inicio = Carbon::create(2026, 9, 1);
        $estados = ['pagada', 'pagada', 'pendiente', 'pendiente', 'anulada'];
        $reparto = [$laura, $carlos, $laura, $admin, $carlos, $laura, $carlos, $laura, $admin, $carlos, $laura, $carlos, $admin];

        foreach ($reparto as $i => $usuario) {
            $fecha = $inicio->copy()->addDays($i * 7 + mt_rand(0, 3));
            $lista = $clientes[$usuario->id];
            $this->crear($usuario, $lista[mt_rand(0, $lista->count() - 1)], $fecha, $estados[mt_rand(0, 4)], mt_rand(2, 7));
        }

        // Facturas largas: fuerzan el salto de página y la cabecera de tabla repetida.
        $this->crear($laura, $clientes[$laura->id][0], Carbon::create(2026, 12, 10), 'pendiente', 45,
            'Factura de ejemplo con muchas líneas para ver el salto de página automático.');
        $this->crear($carlos, $clientes[$carlos->id][1], Carbon::create(2026, 12, 12), 'pagada', 30);
    }

    private function crear(User $usuario, Cliente $cliente, Carbon $fecha, string $estado, int $numLineas, ?string $notas = null): void
    {
        $factura = Factura::create([
            'user_id' => $usuario->id,
            'numero' => Factura::siguienteNumero((int) $fecha->format('Y')),
            'cliente_id' => $cliente->id,
            'fecha' => $fecha,
            'vencimiento' => $fecha->copy()->addDays(30),
            'estado' => $estado,
            'notas' => $notas ?? 'Gracias por su confianza.',
        ]);

        for ($n = 0; $n < $numLineas; $n++) {
            $servicio = self::SERVICIOS[mt_rand(0, count(self::SERVICIOS) - 1)];
            [$descripcion, $precio] = $servicio;
            $factura->lineas()->create([
                'descripcion' => $descripcion,
                'cantidad' => mt_rand(1, 10),
                'precio' => $precio,
                'iva' => $servicio[2] ?? 21,
            ]);
        }
    }
}
