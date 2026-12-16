<?php

namespace Database\Seeders;

use App\Models\Administradora;
use App\Models\Categoria;
use App\Models\Condominio;
use App\Models\Encomienda;
use App\Models\EspacioComun;
use App\Models\Estacionamiento;
use App\Models\Tarea;
use App\Models\Unidad;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoCondominioSeeder extends Seeder
{
    public function run(): void
    {
        $administradora = Administradora::firstOrCreate(
            ['rut' => '76.123.456-7'],
            ['nombre' => 'Administradora Demo', 'email_contacto' => 'contacto@edificios.test', 'activo' => true],
        );
        $condominio = Condominio::firstOrCreate(
            ['administradora_id' => $administradora->id, 'nombre' => 'Edificio Parque Central'],
            ['direccion' => 'Av. Principal 123', 'comuna' => 'Santiago', 'ciudad' => 'Santiago', 'activo' => true],
        );

        $unidades = collect([
            ['numero' => '101', 'torre' => 'A'],
            ['numero' => '202', 'torre' => 'A'],
            ['numero' => '301', 'torre' => 'B'],
        ])->map(fn (array $data) => Unidad::firstOrCreate(['condominio_id' => $condominio->id, ...$data], ['prorrateo' => 1]));

        foreach ([['nombre' => 'Quincho', 'capacidad' => 20], ['nombre' => 'Salón multiuso', 'capacidad' => 50]] as $espacio) {
            EspacioComun::firstOrCreate(['condominio_id' => $condominio->id, 'nombre' => $espacio['nombre']], [
                'capacidad' => $espacio['capacidad'], 'duracion_maxima_horas' => 4, 'anticipacion_minima_horas' => 1, 'requiere_aprobacion' => true, 'activo' => true,
            ]);
        }

        foreach (['E-01', 'E-02', 'E-03', 'V-01', 'V-02'] as $index => $codigo) {
            Estacionamiento::firstOrCreate(['condominio_id' => $condominio->id, 'codigo' => $codigo], [
                'tipo' => str_starts_with($codigo, 'V-') ? 'visita' : 'fijo',
                'unidad_id' => str_starts_with($codigo, 'V-') ? null : $unidades[$index % $unidades->count()]->id,
                'disponible' => true,
            ]);
        }

        $admin = User::where('email', 'admin@edificios.test')->first();
        $conserje = User::where('email', 'conserje@edificios.test')->first();
        $residente = User::where('email', 'residente@edificios.test')->first();
        $aseo = User::firstOrCreate(['email' => 'aseo@edificios.test'], ['name' => 'Aseo Demo', 'password' => bcrypt('aseo1234'), 'rol' => 'personal_aseo', 'activo' => true]);

        $condominio->staff()->syncWithoutDetaching([$admin->id, $conserje->id, $aseo->id]);
        $residente->unidades()->syncWithoutDetaching([$unidades->first()->id => ['tipo' => 'propietario']]);
        $conserje->unidades()->syncWithoutDetaching([]);

        if (! $condominio->mensaje_bienvenida) {
            $condominio->update([
                'mensaje_bienvenida' => 'Buen turno, equipo. Recuerden registrar visitas, entregas de llaves y encomiendas en la bitácora antes del cambio de turno.',
                'mensaje_bienvenida_residente' => 'Bienvenido a Edificio Parque Central. Revisa tus gastos comunes, reservas de espacios y novedades de la comunidad.',
            ]);
        }

        $arbolNovedades = [
            ['nombre' => 'Administrativa', 'color' => 'sky', 'hijas' => ['Inicio / Término de turno', 'Entrega de llaves', 'Entrega de insumos', 'Actas y comunicados']],
            ['nombre' => 'Encomiendas', 'color' => 'amber', 'hijas' => ['Paquete recibido', 'Paquete entregado', 'Correspondencia certificada']],
            ['nombre' => 'Copropietarios', 'color' => 'violet', 'hijas' => ['Sugerencias', 'Reclamos', 'Felicitaciones', 'Consultas gastos comunes']],
            ['nombre' => 'Mantención', 'color' => 'orange', 'hijas' => ['Ascensores', 'Iluminación', 'Portón vehicular', 'Plomería y bombas']],
            ['nombre' => 'Seguridad', 'color' => 'rose', 'hijas' => ['Acceso no autorizado', 'Cámaras / CCTV', 'Ruidos molestos', 'Emergencia']],
            ['nombre' => 'Limpieza', 'color' => 'emerald', 'hijas' => ['Áreas comunes', 'Salas de basura', 'Estacionamientos']],
        ];

        foreach ($arbolNovedades as $raiz) {
            $padre = Categoria::firstOrCreate(
                ['condominio_id' => $condominio->id, 'modulo' => 'novedades', 'nombre' => $raiz['nombre']],
                ['color' => $raiz['color'], 'parent_id' => null, 'activo' => true],
            );

            foreach ($raiz['hijas'] as $subNombre) {
                Categoria::firstOrCreate(
                    ['condominio_id' => $condominio->id, 'modulo' => 'novedades', 'nombre' => $subNombre],
                    ['color' => $raiz['color'], 'parent_id' => $padre->id, 'activo' => true],
                );
            }
        }

        foreach ([
            ['modulo' => 'proveedores', 'nombre' => 'Ascensores y Equipos', 'color' => 'sky'],
            ['modulo' => 'proveedores', 'nombre' => 'Aseo y Jardines', 'color' => 'emerald'],
            ['modulo' => 'inventario', 'nombre' => 'Insumos de Aseo', 'color' => 'sky'],
        ] as $cat) {
            Categoria::firstOrCreate(
                ['condominio_id' => $condominio->id, 'modulo' => $cat['modulo'], 'nombre' => $cat['nombre']],
                ['color' => $cat['color'], 'parent_id' => null, 'activo' => true],
            );
        }

        if (Encomienda::where('condominio_id', $condominio->id)->doesntExist() && $conserje) {
            Encomienda::create([
                'condominio_id' => $condominio->id,
                'unidad_id' => $unidades->first()->id,
                'recibido_por' => $conserje->id,
                'destinatario' => $residente?->name ?? 'Residente Depto 101',
                'courier' => 'Mercado Libre',
                'descripcion' => 'Caja mediana sellada',
                'codigo_retiro' => '4829',
                'estado' => 'recibida',
            ]);

            Encomienda::create([
                'condominio_id' => $condominio->id,
                'unidad_id' => $unidades[1]->id,
                'recibido_por' => $conserje->id,
                'destinatario' => 'Propietario Depto 202',
                'courier' => 'Chilexpress',
                'descripcion' => 'Sobre certificado',
                'codigo_retiro' => '7310',
                'estado' => 'entregada',
                'entregada_a' => 'Titular unidad 202',
                'entregada_at' => now()->subHours(3),
            ]);
        }

        if (Tarea::where('condominio_id', $condominio->id)->doesntExist() && $admin) {
            Tarea::create([
                'condominio_id' => $condominio->id,
                'asignado_a' => $aseo->id,
                'creado_por' => $admin->id,
                'rol_objetivo' => 'personal_aseo',
                'titulo' => 'Limpieza hall principal y ascensores Torre A',
                'descripcion' => 'Higienizar espejos, botoneras, pisos y accesos principales.',
                'zona' => 'Torre A · Piso 1',
                'prioridad' => 'alta',
                'estado' => 'en_curso',
                'fecha_limite' => now()->toDateString(),
            ]);

            Tarea::create([
                'condominio_id' => $condominio->id,
                'asignado_a' => $aseo->id,
                'creado_por' => $admin->id,
                'rol_objetivo' => 'personal_aseo',
                'titulo' => 'Revisión y retiro en salas de basura pisos 1 al 5',
                'descripcion' => 'Verificar bolsas de repuesto y limpieza de ductos.',
                'zona' => 'Salas de basura',
                'prioridad' => 'media',
                'estado' => 'pendiente',
                'fecha_limite' => now()->toDateString(),
            ]);

            Tarea::create([
                'condominio_id' => $condominio->id,
                'asignado_a' => $conserje?->id,
                'creado_por' => $admin->id,
                'rol_objetivo' => 'conserje',
                'titulo' => 'Ronda de cierre de portón y luminarias subterráneo -1',
                'descripcion' => 'Confirmar funcionamiento de sensores y cierre automático.',
                'zona' => 'Subterráneo -1',
                'prioridad' => 'alta',
                'estado' => 'completada',
                'fecha_limite' => now()->toDateString(),
                'completada_at' => now()->subHour(),
            ]);
        }

        $this->command->info('Demo creado: Edificio Parque Central, categorías, encomiendas, tareas y personal de prueba.');
    }
}
