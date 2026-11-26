<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Insumo;
use App\Models\PagoInsumo;
use App\Http\Requests\StoreInsumoRequest;
use App\Http\Requests\PagarInsumoRequest;
use App\Services\SoapMantenimientoService;

class InsumoController extends Controller
{
    protected SoapMantenimientoService $soapService;

    public function __construct(SoapMantenimientoService $soapService)
    {
        $this->soapService = $soapService;
    }

    /**
     * 1. POST /api/insumos (registrarInsumo)
     * - Valida contra el SOAP (consultarMantenimientos()) que el id_mantenimiento exista,
     *   que corresponda al documento_tecnico enviado y que esté Abierto o En proceso.
     * - Retorna 400 Bad Request o 404 Not Found si la validación SOAP falla.
     */
    public function registrarInsumo(StoreInsumoRequest $request)
    {
        $datos = $request->validated();
        $role = $request->user()->role;

        // Invocar servicio SOAP consultarMantenimientos()
        $mantenimiento = $this->soapService->buscarMantenimientoPorId(
            (int) $datos['id_mantenimiento'],
            $role,
            'registrarInsumo'
        );

        // Validar que el id_mantenimiento exista en el servicio SOAP
        if (!$mantenimiento) {
            return response()->json([
                'error' => 'El mantenimiento con ID ' . $datos['id_mantenimiento'] . ' no existe en el sistema SOAP.'
            ], 404);
        }

        // Validar que corresponda al documento_tecnico enviado
        if ((string) $mantenimiento['documento_tecnico'] !== (string) $datos['documento_tecnico']) {
            return response()->json([
                'error' => 'El documento_tecnico no corresponde al técnico asignado al mantenimiento en el sistema SOAP.'
            ], 400);
        }

        // Validar que el mantenimiento esté abierto o en proceso
        $estadoMantenimiento = strtolower(trim($mantenimiento['estado'] ?? ''));
        if (!in_array($estadoMantenimiento, ['abierto', 'en proceso'], true)) {
            return response()->json([
                'error' => 'No se pueden cargar insumos a un mantenimiento en estado: ' . $mantenimiento['estado']
            ], 400);
        }

        $insumo = Insumo::create([
            'id_mantenimiento'  => $datos['id_mantenimiento'],
            'documento_tecnico' => $datos['documento_tecnico'],
            'descripcion'       => $datos['descripcion'],
            'costo'             => $datos['costo'],
            'estado'            => 'Pendiente',
            'fecha_registro'    => now(),
        ]);

        return response()->json([
            'mensaje'             => 'Insumo registrado correctamente',
            'data'                => $insumo,
            'validacion_soap'     => [
                'equipo'              => $mantenimiento['nombre_equipo'],
                'tecnico'             => $mantenimiento['nombre_tecnico'],
                'tipo_mantenimiento'  => $mantenimiento['tipo_mantenimiento'],
                'estado_mantenimiento'=> $mantenimiento['estado'],
            ]
        ], 201);
    }

    /**
     * 2. GET /api/insumos/mantenimiento/{id_mantenimiento} (consultarReporteCostos)
     * - Consulta insumos en Laravel y los fusiona (Data Fetching) con los datos operativos
     *   del SOAP (Nombre del Equipo, Tipo de Mantenimiento y Nombre del Técnico).
     */
    public function consultarReporteCostos(Request $request, $id_mantenimiento)
    {
        $role = $request->user()->role;

        // Obtener información operativa desde el servicio SOAP consultarMantenimientos()
        $mantenimientoSoap = $this->soapService->buscarMantenimientoPorId(
            (int) $id_mantenimiento,
            $role,
            'consultarReporteCostos'
        );

        if (!$mantenimientoSoap) {
            return response()->json([
                'error' => 'El mantenimiento con ID ' . $id_mantenimiento . ' no fue encontrado en el servicio SOAP.'
            ], 404);
        }

        $insumos = Insumo::with('pagos')
            ->where('id_mantenimiento', $id_mantenimiento)
            ->get();

        $totalPendiente = $insumos->where('estado', 'Pendiente')->sum('costo');
        $totalPagado    = $insumos->where('estado', 'Aprobado/Pagado')->sum('costo');

        return response()->json([
            'id_mantenimiento'   => (int) $id_mantenimiento,
            'nombre_equipo'      => $mantenimientoSoap['nombre_equipo'],
            'tipo_mantenimiento' => $mantenimientoSoap['tipo_mantenimiento'],
            'nombre_tecnico'     => $mantenimientoSoap['nombre_tecnico'],
            'documento_tecnico'  => $mantenimientoSoap['documento_tecnico'],
            'estado_operativo'   => $mantenimientoSoap['estado'],
            'resumen_financiero' => [
                'total_insumos'   => $insumos->count(),
                'costo_pendiente' => $totalPendiente,
                'costo_pagado'    => $totalPagado,
                'costo_total'     => $totalPendiente + $totalPagado,
            ],
            'insumos'            => $insumos,
        ], 200);
    }

    /**
     * 3. POST /api/insumos/{id}/pagar (pagarInsumo)
     * - Recibe metodo_pago, cambia el estado del insumo a "Aprobado/Pagado" y registra en pagos_insumos.
     * - Nota: analista_financiero NO tiene permiso SOAP; si es administrador, puede consultar SOAP.
     */
    public function pagarInsumo(PagarInsumoRequest $request, $id)
    {
        $insumo = Insumo::find($id);

        if (!$insumo) {
            return response()->json([
                'error' => 'Insumo no encontrado'
            ], 404);
        }

        if ($insumo->estado === 'Aprobado/Pagado') {
            return response()->json([
                'error' => 'Este insumo ya fue pagado o aprobado previamente.'
            ], 400);
        }

        $insumo->estado = 'Aprobado/Pagado';
        $insumo->save();

        $pago = PagoInsumo::create([
            'insumo_id'   => $insumo->id,
            'metodo_pago' => $request->validated()['metodo_pago'],
            'fecha_pago'  => now(),
        ]);

        // Solo el administrador tiene permiso SOAP en todas las operaciones; analista_financiero NO consume SOAP
        if ($request->user()->role === 'administrador') {
            $this->soapService->consultarMantenimientos('administrador', 'pagarInsumo');
        }

        return response()->json([
            'mensaje' => 'Insumo pagado/aprobado exitosamente',
            'insumo'  => $insumo,
            'pago'    => $pago,
        ], 200);
    }

    /**
     * 4. GET /api/autorizacion-cierre/{id_mantenimiento} (verificarAutorizacionCierre)
     * - Verifica si quedan insumos en estado "Pendiente" para ese mantenimiento.
     */
    public function verificarAutorizacionCierre(Request $request, $id_mantenimiento)
    {
        $insumos = Insumo::where('id_mantenimiento', $id_mantenimiento)->get();

        if ($insumos->isEmpty()) {
            return response()->json([
                'error' => 'No existen insumos registrados para el mantenimiento con ID ' . $id_mantenimiento
            ], 404);
        }

        // Solo el administrador está autorizado a consumir SOAP en esta operación
        if ($request->user()->role === 'administrador') {
            $this->soapService->consultarMantenimientos('administrador', 'verificarAutorizacionCierre');
        }

        $pendientes = $insumos->where('estado', 'Pendiente')->count();

        if ($pendientes > 0) {
            return response()->json([
                'cierre_autorizado'  => false,
                'insumos_pendientes' => $pendientes,
                'mensaje'            => 'El mantenimiento tiene insumos pendientes de pago o aprobación'
            ], 200);
        }

        return response()->json([
            'cierre_autorizado'  => true,
            'insumos_pendientes' => 0,
            'mensaje'            => 'Todos los insumos están saldados/aprobados. El técnico puede finalizar la orden.'
        ], 200);
    }
}
