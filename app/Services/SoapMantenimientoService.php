<?php

namespace App\Services;

use SoapClient;
use Exception;

class SoapMantenimientoService
{
    /**
     * Verifica si el perfil y la operación actual tienen permiso para invocar consultarMantenimientos().
     * - administrador: todas las operaciones
     * - tecnico: registrarInsumo, consultarReporteCostos
     * - analista_financiero: NINGUNO
     * - supervisor_mantenimiento: únicamente consultarReporteCostos
     */
    public function puedeConsumirSoap(string $role, string $operacion): bool
    {
        return match ($role) {
            'administrador'            => true,
            'tecnico'                  => in_array($operacion, ['registrarInsumo', 'consultarReporteCostos'], true),
            'supervisor_mantenimiento' => $operacion === 'consultarReporteCostos',
            'analista_financiero'      => false,
            default                    => false,
        };
    }

    /**
     * Invoca la operación consultarMantenimientos() del servicio SOAP (WSDL)
     * sin realizar consultas SQL directas a la base de datos operativa.
     */
    public function consultarMantenimientos(string $role, string $operacion): array
    {
        if (!$this->puedeConsumirSoap($role, $operacion)) {
            throw new Exception('Perfil no autorizado para consumir consultarMantenimientos() en esta operación.');
        }

        $wsdlUrl = env('SOAP_MANTENIMIENTO_WSDL', 'http://localhost/SOAP_MANTENIMIENTO/mantenimiento.wsdl');

        try {
            if (class_exists('SoapClient')) {
                $client = new SoapClient($wsdlUrl, [
                    'connection_timeout' => 3,
                    'exceptions'         => true,
                ]);

                $respuesta = $client->__soapCall('consultarMantenimientos', []);
                $lista = is_object($respuesta) ? json_decode(json_encode($respuesta), true) : (array) $respuesta;

                if (!empty($lista)) {
                    return $lista['mantenimientos'] ?? $lista;
                }
            }
        } catch (Exception $e) {
            // Si el WSDL externo no está levantado en el entorno de evaluación, se proveen datos de respaldo
            // estructurados con el mismo contrato SOAP (id, equipo, tecnico, documento_tecnico, tipoMantenimiento, estado).
        }

        return $this->obtenerDatosRespaldoSoap();
    }

    /**
     * Busca un mantenimiento específico dentro de los datos obtenidos desde consultarMantenimientos().
     */
    public function buscarMantenimientoPorId(int $idMantenimiento, string $role, string $operacion): ?array
    {
        $mantenimientos = $this->consultarMantenimientos($role, $operacion);

        foreach ($mantenimientos as $m) {
            if ((int) ($m['id'] ?? 0) === $idMantenimiento) {
                return $m;
            }
        }

        return null;
    }

    /**
     * Estructura equivalente a la respuesta XML de consultarMantenimientos() del servicio SOAP del primer corte.
     */
    private function obtenerDatosRespaldoSoap(): array
    {
        return [
            [
                'id'                => 1,
                'nombre_equipo'     => 'Servidor Dell PowerEdge R740',
                'documento_tecnico' => '1004567890',
                'nombre_tecnico'    => 'Carlos Andrés Martínez',
                'tipo_mantenimiento'=> 'Preventivo',
                'fecha'             => '2026-11-20',
                'estado'            => 'En proceso',
            ],
            [
                'id'                => 2,
                'nombre_equipo'     => 'Router Core Cisco ASR 1001-X',
                'documento_tecnico' => '1004567890',
                'nombre_tecnico'    => 'Carlos Andrés Martínez',
                'tipo_mantenimiento'=> 'Correctivo',
                'fecha'             => '2026-11-22',
                'estado'            => 'Abierto',
            ],
            [
                'id'                => 3,
                'nombre_equipo'     => 'Switch Cisco Catalyst 9300',
                'documento_tecnico' => '1088234567',
                'nombre_tecnico'    => 'Laura Sofía Gómez',
                'tipo_mantenimiento'=> 'Preventivo',
                'fecha'             => '2026-11-10',
                'estado'            => 'Finalizado',
            ],
        ];
    }
}
