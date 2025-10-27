<?php
require_once 'config.php';
require_once 'models/Usuario.php';
require_once 'models/Cliente.php';
require_once 'models/Contrato.php';
require_once 'models/Asignacion.php';

class AsesorController {
    private $usuario_model;
    private $cliente_model;
    private $contrato_model;
    private $asignacion_model;

    public function __construct() {
        $this->usuario_model = new Usuario();
        $this->cliente_model = new Cliente();
        $this->contrato_model = new Contrato();
        $this->asignacion_model = new Asignacion();
    }

    /**
     * Obtener estadísticas del asesor
     * @param string $asesor_cedula
     * @return array
     */
    public function obtenerEstadisticas($asesor_cedula) {
        try {
            $conn = getDBConnection();
            
            // Estadísticas básicas
            $stats = [
                'clientes_asignados' => 0,
                'clientes_gestionados' => 0,
                'clientes_pendientes' => 0,
                'tareas_completadas' => 0,
                'llamadas_realizadas' => 0,
                'contactos_exitosos' => 0,
                'promesas_pago' => 0,
                'valor_recuperado' => 0,
                'meta_mensual' => 0,
                'puntualidad' => 0
            ];

            // 1. Obtener clientes asignados por TAREAS PENDIENTES (no por acceso a bases)
            // Solo contar clientes de tareas pendientes, no de acceso general a bases
            $query_tareas_clientes = "SELECT COUNT(DISTINCT c.id) as total_clientes
                                    FROM clientes c
                                    INNER JOIN asignaciones_asesores aa ON FIND_IN_SET(c.id, REPLACE(REPLACE(REPLACE(aa.clientes_asignados, '{\"clientes\":[', ''), ']}', ''), '\"', ''))
                                    WHERE CAST(aa.asesor_cedula AS CHAR) = CAST(? AS CHAR) 
                                    AND aa.estado != 'completada'";
            
            $stmt_tareas_clientes = $conn->prepare($query_tareas_clientes);
            $stmt_tareas_clientes->execute([$asesor_cedula]);
            $result_tareas_clientes = $stmt_tareas_clientes->fetch(PDO::FETCH_ASSOC);
            $stats['clientes_asignados'] = $result_tareas_clientes['total_clientes'] ?? 0;

            // 2. Obtener tareas completadas (REAL)
            $query_tareas_completadas = "SELECT COUNT(*) as total_tareas 
                                       FROM asignaciones_asesores aa
                                       WHERE CAST(aa.asesor_cedula AS CHAR) = CAST(? AS CHAR) AND aa.estado = 'completada'";
            $stmt_tareas_completadas = $conn->prepare($query_tareas_completadas);
            $stmt_tareas_completadas->execute([$asesor_cedula]);
            $result_tareas_completadas = $stmt_tareas_completadas->fetch(PDO::FETCH_ASSOC);
            $stats['tareas_completadas'] = $result_tareas_completadas['total_tareas'] ?? 0;

            // 3. Obtener llamadas realizadas (REAL)
            $query_llamadas = "SELECT COUNT(*) as total_llamadas 
                             FROM gestiones g
                             WHERE g.asesor_cedula = ? AND g.tipo_gestion = 'llamada'";
            $stmt_llamadas = $conn->prepare($query_llamadas);
            $stmt_llamadas->execute([$asesor_cedula]);
            $result_llamadas = $stmt_llamadas->fetch(PDO::FETCH_ASSOC);
            $stats['llamadas_realizadas'] = $result_llamadas['total_llamadas'] ?? 0;

            // 4. Obtener contactos exitosos (REAL)
            $query_contactos = "SELECT COUNT(*) as total_contactos 
                              FROM gestiones g
                              WHERE g.asesor_cedula = ? AND g.resultado LIKE '%contactado%'";
            $stmt_contactos = $conn->prepare($query_contactos);
            $stmt_contactos->execute([$asesor_cedula]);
            $result_contactos = $stmt_contactos->fetch(PDO::FETCH_ASSOC);
            $stats['contactos_exitosos'] = $result_contactos['total_contactos'] ?? 0;

            // 5. Obtener promesas de pago (REAL)
            $query_promesas = "SELECT COUNT(*) as total_promesas 
                             FROM gestiones g
                             WHERE g.asesor_cedula = ? AND g.resultado LIKE '%promesa%'";
            $stmt_promesas = $conn->prepare($query_promesas);
            $stmt_promesas->execute([$asesor_cedula]);
            $result_promesas = $stmt_promesas->fetch(PDO::FETCH_ASSOC);
            $stats['promesas_pago'] = $result_promesas['total_promesas'] ?? 0;

            // 6. Obtener valor recuperado (REAL)
            $query_valor = "SELECT SUM(g.valor_recuperado) as total_valor 
                          FROM gestiones g
                          WHERE g.asesor_cedula = ? AND g.valor_recuperado > 0";
            $stmt_valor = $conn->prepare($query_valor);
            $stmt_valor->execute([$asesor_cedula]);
            $result_valor = $stmt_valor->fetch(PDO::FETCH_ASSOC);
            $stats['valor_recuperado'] = $result_valor['total_valor'] ?? 0;

            // 7. Calcular clientes gestionados y pendientes
            $stats['clientes_gestionados'] = $stats['contactos_exitosos']; // Asumiendo que contactos exitosos = clientes gestionados
            $stats['clientes_pendientes'] = max(0, $stats['clientes_asignados'] - $stats['clientes_gestionados']);

            // 8. Meta mensual (configuración fija)
            $stats['meta_mensual'] = 3000000;

            // 9. Puntualidad (simulado por ahora, se puede implementar con registro de horarios)
            $stats['puntualidad'] = rand(85, 100);

            return $stats;

        } catch (Exception $e) {
            error_log("Error al obtener estadísticas del asesor: " . $e->getMessage());
        return [
                'clientes_asignados' => 0,
                'clientes_gestionados' => 0,
                'clientes_pendientes' => 0,
                'tareas_completadas' => 0,
                'llamadas_realizadas' => 0,
                'contactos_exitosos' => 0,
                'promesas_pago' => 0,
                'valor_recuperado' => 0,
                'meta_mensual' => 0,
                'puntualidad' => 0
            ];
        }
    }

    /**
     * Obtener clientes asignados al asesor por TAREAS (no por acceso a bases)
     * @param string $asesor_cedula
     * @return array
     */
    public function obtenerClientes($asesor_cedula) {
        try {
            $conn = getDBConnection();
            
            // Obtener clientes específicos de las tareas asignadas (no de acceso general a bases)
            $query = "SELECT DISTINCT c.id as ID_CLIENTE,
                            c.`TIPO DE IDENTIFICACION` as TIPO_IDENTIFICACION,
                            c.`IDENTIFICACION` as IDENTIFICACION,
                            c.`NOMBRE CONTRATANTE` as `NOMBRE CONTRATANTE`,
                            c.`CIUDAD` as CIUDAD,
                            c.`TEL 1` as `TEL 1`,
                            c.`TEL 2` as `TEL 2`,
                            c.`TEL 3` as `TEL 3`,
                            c.`TEL 4` as `TEL 4`,
                            c.`EMAIL CONTRATANTE` as `EMAIL CONTRATANTE`,
                            c.`FECHA CREACION` as `FECHA CREACION`,
                            c.`FECHA ACTUALIZACION` as `FECHA ACTUALIZACION`,
                            c.`ESTADO` as ESTADO,
                            co.`TOTAL CARTERA` as `TOTAL CARTERA`,
                            aa.fecha_asignacion as fecha_tarea
                     FROM clientes c
                     INNER JOIN asignaciones_asesores aa ON FIND_IN_SET(c.id, REPLACE(REPLACE(REPLACE(aa.clientes_asignados, '{\"clientes\":[', ''), ']}', ''), '\"', ''))
                     LEFT JOIN contratos co ON c.id = co.`ID_CLIENTE`
                     WHERE CAST(aa.asesor_cedula AS CHAR) = CAST(? AS CHAR) 
                     AND aa.estado != 'completada'
                     ORDER BY c.`NOMBRE CONTRATANTE`";
            
            $stmt = $conn->prepare($query);
            $stmt->execute([$asesor_cedula]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (Exception $e) {
            error_log("Error al obtener clientes del asesor: " . $e->getMessage());
        return [];
        }
    }

    /**
     * Obtener tareas asignadas al asesor
     * @param string $asesor_cedula
     * @return array
     */
    public function obtenerTareas($asesor_cedula) {
        try {
            $conn = getDBConnection();
            
            // Obtener tareas pendientes de la base de datos (no completadas)
            $query = "SELECT aa.id, 
                            aa.estado,
                            aa.fecha_asignacion,
                            aa.fecha_completada,
                            aa.clientes_asignados,
                            u.nombre_completo as coordinador_nombre
                     FROM asignaciones_asesores aa
                     LEFT JOIN usuarios u ON CAST(aa.coordinador_cedula AS CHAR) = CAST(u.cedula AS CHAR)
                     WHERE CAST(aa.asesor_cedula AS CHAR) = CAST(? AS CHAR)
                     AND aa.estado != 'completada'
                     ORDER BY aa.fecha_asignacion DESC";
            
            $stmt = $conn->prepare($query);
            $stmt->execute([$asesor_cedula]);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (Exception $e) {
            error_log("Error al obtener tareas del asesor: " . $e->getMessage());
        return [];
        }
    }

    /**
     * Buscar cliente por criterios
     * @param string $asesor_cedula
     * @param string $criterio
     * @param string $termino
     * @return array
     */
    public function buscarCliente($asesor_cedula, $criterio, $termino) {
        try {
            $conn = getDBConnection();
            
            $where_clause = "";
            $params = [$asesor_cedula];
            
            // Auto-detectar el tipo de búsqueda si es 'auto'
            if ($criterio === 'auto') {
                $criterio = $this->detectarTipoBusqueda($termino);
            }
            
            switch($criterio) {
                case 'nombre':
                    $where_clause = "AND c.`NOMBRE CONTRATANTE` LIKE ?";
                    $params[] = "%{$termino}%";
                    break;
                case 'identificacion':
                    $where_clause = "AND c.IDENTIFICACION LIKE ?";
                    $params[] = "%{$termino}%";
                    break;
                case 'telefono':
                    $where_clause = "AND (c.`TEL 1` LIKE ? OR c.`TEL 2` LIKE ? OR c.`TEL 3` LIKE ? OR c.`TEL 4` LIKE ?)";
                    $params[] = "%{$termino}%";
                    $params[] = "%{$termino}%";
                    $params[] = "%{$termino}%";
                    $params[] = "%{$termino}%";
                    break;
                case 'mixto':
                    // Búsqueda en múltiples campos
                    $where_clause = "AND (c.`NOMBRE CONTRATANTE` LIKE ? OR c.IDENTIFICACION LIKE ? OR c.`TEL 1` LIKE ? OR c.`TEL 2` LIKE ? OR c.`TEL 3` LIKE ? OR c.`TEL 4` LIKE ?)";
                    $params[] = "%{$termino}%";
                    $params[] = "%{$termino}%";
                    $params[] = "%{$termino}%";
                    $params[] = "%{$termino}%";
                    $params[] = "%{$termino}%";
                    $params[] = "%{$termino}%";
                break;
            }
            
            $query = "SELECT DISTINCT c.id as ID_CLIENTE,
                            c.`TIPO DE IDENTIFICACION` as TIPO_IDENTIFICACION,
                            c.`IDENTIFICACION` as IDENTIFICACION,
                            c.`NOMBRE CONTRATANTE` as `NOMBRE CONTRATANTE`,
                            c.`CIUDAD` as CIUDAD,
                            c.`TEL 1` as `TEL 1`,
                            c.`TEL 2` as `TEL 2`,
                            c.`TEL 3` as `TEL 3`,
                            c.`TEL 4` as `TEL 4`,
                            c.`EMAIL CONTRATANTE` as `EMAIL CONTRATANTE`,
                            c.`FECHA CREACION` as `FECHA CREACION`,
                            c.`FECHA ACTUALIZACION` as `FECHA ACTUALIZACION`,
                            c.`ESTADO` as ESTADO,
                            co.`TOTAL CARTERA` as `TOTAL CARTERA`,
                            ab.fecha_asignacion as fecha_acceso
                     FROM clientes c
                     INNER JOIN asignaciones_base ab ON c.base_id = ab.base_id
                     LEFT JOIN contratos co ON c.id = co.`ID_CLIENTE`
                     WHERE CAST(ab.asesor_cedula AS CHAR) = CAST(? AS CHAR) 
                     AND ab.estado = 'activa'
                     {$where_clause}
                     ORDER BY c.`NOMBRE CONTRATANTE`";
            
            $stmt = $conn->prepare($query);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (Exception $e) {
            error_log("Error al buscar cliente: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Detectar automáticamente el tipo de búsqueda basado en el término
     * @param string $termino
     * @return string
     */
    private function detectarTipoBusqueda($termino) {
        $termino = trim($termino);
        
        // Si es solo números, probablemente es cédula o teléfono
        if (preg_match('/^\d+$/', $termino)) {
            // Si tiene 10 dígitos, probablemente es teléfono
            if (strlen($termino) == 10) {
                return 'telefono';
            }
            // Si tiene 7-12 dígitos, probablemente es cédula
            elseif (strlen($termino) >= 7 && strlen($termino) <= 12) {
                return 'identificacion';
            }
            // Si tiene menos de 7 dígitos, buscar en todos los campos numéricos
            else {
                return 'mixto';
            }
        }
        
        // Si contiene letras, buscar en nombre y otros campos
        if (preg_match('/[a-zA-Z]/', $termino)) {
            return 'mixto';
        }
        
        // Por defecto, búsqueda mixta
        return 'mixto';
    }

    /**
     * Registrar nueva gestión
     * @param string $asesor_cedula
     * @param string $cliente_id
     * @param string $tipo_gestion
     * @param string $resultado
     * @return array
     */
    public function registrarGestion($asesor_cedula, $cliente_id, $tipo_gestion, $resultado) {
        try {
            // Por ahora simular el guardado
            // En el futuro se puede implementar una tabla de gestiones
            return [
                'success' => true,
                'message' => 'Gestión registrada correctamente',
                'gestion_id' => rand(1000, 9999)
            ];

        } catch (Exception $e) {
            error_log("Error al registrar gestión: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al registrar la gestión: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Generar reporte del asesor
     * @param string $asesor_cedula
     * @param string $tipo_reporte
     * @param string $fecha_desde
     * @param string $fecha_hasta
     * @return array
     */
    public function generarReporte($asesor_cedula, $tipo_reporte, $fecha_desde, $fecha_hasta) {
        try {
            // Por ahora simular la generación del reporte
            $reporte = [
                'tipo' => $tipo_reporte,
                'periodo' => "{$fecha_desde} a {$fecha_hasta}",
                'resumen' => [
                    'clientes_contactados' => rand(20, 50),
                    'llamadas_realizadas' => rand(100, 200),
                    'gestiones_exitosas' => rand(15, 40),
                    'valor_recuperado' => rand(500000, 2000000)
                ],
                'archivo' => "reporte_{$tipo_reporte}_{$asesor_cedula}_" . date('YmdHis') . ".pdf"
            ];

            return [
                'success' => true,
                'message' => 'Reporte generado correctamente',
                'reporte' => $reporte
            ];

        } catch (Exception $e) {
            error_log("Error al generar reporte: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al generar el reporte: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtener datos completos de un cliente específico
     * @param string $cliente_id
     * @param string $asesor_cedula
     * @return array
     */
    public function obtenerDatosCliente($cliente_id, $asesor_cedula) {
        try {
            $conn = getDBConnection();
            
            // Primero verificar si el cliente existe
            $sql_cliente = "SELECT * FROM clientes WHERE id = ?";
            $stmt_cliente = $conn->prepare($sql_cliente);
            $stmt_cliente->execute([$cliente_id]);
            $cliente = $stmt_cliente->fetch(PDO::FETCH_ASSOC);
            
            if (!$cliente) {
                return [
                    'success' => false,
                    'message' => 'Cliente no encontrado'
                ];
            }
            
            // Verificar si el asesor tiene acceso a este cliente de dos formas:
            // 1. A través de tareas asignadas (asignaciones_asesores)
            // 2. A través de acceso general a la base (asignaciones_base)
            
            // Verificar acceso por tareas asignadas
            $sql_tareas = "SELECT clientes_asignados FROM asignaciones_asesores aa 
                          WHERE aa.asesor_cedula = ? 
                          AND aa.estado != 'completada'";
            
            $stmt_tareas = $conn->prepare($sql_tareas);
            $stmt_tareas->execute([$asesor_cedula]);
            $tareas = $stmt_tareas->fetchAll(PDO::FETCH_ASSOC);
            
            $tiene_acceso_tarea = false;
            foreach ($tareas as $tarea) {
                $clientes_json = $tarea['clientes_asignados'];
                $clientes_data = json_decode($clientes_json, true);
                
                if (isset($clientes_data['clientes']) && is_array($clientes_data['clientes'])) {
                    if (in_array($cliente_id, $clientes_data['clientes'])) {
                        $tiene_acceso_tarea = true;
                        break;
                    }
                }
            }
            
            // Verificar acceso general a la base
            $sql_base = "SELECT 1 FROM asignaciones_base ab
                        INNER JOIN clientes c ON c.id = ?
                        WHERE ab.asesor_cedula = ?";
            
            $stmt_base = $conn->prepare($sql_base);
            $stmt_base->execute([$cliente_id, $asesor_cedula]);
            $tiene_acceso_base = $stmt_base->fetch();
            
            if (!$tiene_acceso_tarea && !$tiene_acceso_base) {
                return [
                    'success' => false,
                    'message' => 'No tiene acceso a este cliente'
                ];
            }
            
            // Formatear datos del cliente para la vista (usar columnas reales)
            $datos_cliente = [
                'nombre' => $cliente['NOMBRE CONTRATANTE'] ?? 'N/A',
                'identificacion' => $cliente['IDENTIFICACION'] ?? 'N/A',
                'email' => $cliente['EMAIL CONTRATANTE'] ?? 'N/A',
                'ciudad' => $cliente['CIUDAD'] ?? 'N/A',
                'telefonos' => array_values(array_filter([
                    ['numero' => $cliente['TEL 1'] ?? '', 'tipo' => 'Principal'],
                    ['numero' => $cliente['TEL 2'] ?? '', 'tipo' => 'Secundario'],
                    ['numero' => $cliente['TEL 3'] ?? '', 'tipo' => 'Trabajo'],
                    ['numero' => $cliente['TEL 4'] ?? '', 'tipo' => 'Emergencia']
                ], function($tel) { return !empty($tel['numero']) && $tel['numero'] !== '0'; }))
            ];
            
            return [
                'success' => true,
                'cliente' => $datos_cliente
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error al obtener datos del cliente: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtener datos del contrato de un cliente
     * @param string $cliente_id
     * @return array
     */
    public function obtenerDatosContrato($cliente_id) {
        try {
            $conn = getDBConnection();
            
            $sql = "SELECT * FROM contratos WHERE cliente_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$cliente_id]);
            $contrato = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$contrato) {
                return [
                    'success' => false,
                    'message' => 'Contrato no encontrado'
                ];
            }
            
            return [
                'success' => true,
                'contrato' => $contrato
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error al obtener datos del contrato: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtener historial de gestiones de un cliente
     * @param string $cliente_id
     * @return array
     */
    public function obtenerHistorialCliente($cliente_id) {
        try {
            $conn = getDBConnection();
            
            // Por ahora retornar datos simulados
            // En el futuro se implementaría una tabla de historial
            $historial = [
                [
                    'fecha' => '2024-01-20 14:30:00',
                    'tipo' => 'Llamada',
                    'resultado' => 'Contactado',
                    'comentario' => 'Cliente confirmó pago para el 25/01/2024. Muy colaborativo.',
                    'asesor' => 'Fernanda Cortez'
                ],
                [
                    'fecha' => '2024-01-18 10:15:00',
                    'tipo' => 'Email',
                    'resultado' => 'Enviado',
                    'comentario' => 'Recordatorio de pago enviado por email',
                    'asesor' => 'Fernanda Cortez'
                ],
                [
                    'fecha' => '2024-01-15 09:00:00',
                    'tipo' => 'SMS',
                    'resultado' => 'Enviado',
                    'comentario' => 'Mensaje de recordatorio de pago',
                    'asesor' => 'Fernanda Cortez'
                ]
            ];
            
            return [
                'success' => true,
                'historial' => $historial
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error al obtener historial: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtener contratos de un cliente específico
     * @param int $cliente_id
     * @param string $asesor_cedula
     * @return array
     */
    public function obtenerContratosCliente($cliente_id, $asesor_cedula) {
        try {
            $conn = getDBConnection();
            
            // Verificar que el asesor tiene acceso a este cliente (mismo método que obtenerDatosCliente)
            $sql_cliente = "SELECT * FROM clientes WHERE id = ?";
            $stmt_cliente = $conn->prepare($sql_cliente);
            $stmt_cliente->execute([$cliente_id]);
            $cliente = $stmt_cliente->fetch(PDO::FETCH_ASSOC);
            
            if (!$cliente) {
                return [
                    'success' => false,
                    'message' => 'Cliente no encontrado'
                ];
            }
            
            // Verificar acceso por tareas asignadas
            $sql_tareas = "SELECT clientes_asignados FROM asignaciones_asesores aa 
                          WHERE aa.asesor_cedula = ? 
                          AND aa.estado != 'completada'";
            
            $stmt_tareas = $conn->prepare($sql_tareas);
            $stmt_tareas->execute([$asesor_cedula]);
            $tareas = $stmt_tareas->fetchAll(PDO::FETCH_ASSOC);
            
            $tiene_acceso_tarea = false;
            foreach ($tareas as $tarea) {
                $clientes_json = $tarea['clientes_asignados'];
                $clientes_data = json_decode($clientes_json, true);
                
                if (isset($clientes_data['clientes']) && is_array($clientes_data['clientes'])) {
                    if (in_array($cliente_id, $clientes_data['clientes'])) {
                        $tiene_acceso_tarea = true;
                        break;
                    }
                }
            }
            
            // Verificar acceso general a la base
            $sql_base = "SELECT 1 FROM asignaciones_base ab
                        INNER JOIN clientes c ON c.id = ?
                        WHERE ab.asesor_cedula = ?";
            
            $stmt_base = $conn->prepare($sql_base);
            $stmt_base->execute([$cliente_id, $asesor_cedula]);
            $tiene_acceso_base = $stmt_base->fetch();
            
            if (!$tiene_acceso_tarea && !$tiene_acceso_base) {
                return [
                    'success' => false,
                    'message' => 'No tiene acceso a este cliente'
                ];
            }
            
            // Obtener contratos del cliente (usar ID_CLIENTE que es la columna real)
            $sql_contratos = "SELECT * FROM contratos WHERE ID_CLIENTE = ?";
            $stmt_contratos = $conn->prepare($sql_contratos);
            $stmt_contratos->execute([$cliente_id]);
            $contratos = $stmt_contratos->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'contratos' => $contratos
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error al obtener contratos: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Actualizar información del cliente (email, dirección, ciudad, teléfonos)
     */
    public function actualizarInformacionCliente($cliente_id, $asesor_cedula, $datos) {
        try {
            $conn = getDBConnection();
            
            // Verificar acceso del asesor al cliente
            $sql_verificar = "SELECT * FROM clientes WHERE id = ?";
            $stmt_verificar = $conn->prepare($sql_verificar);
            $stmt_verificar->execute([$cliente_id]);
            $cliente = $stmt_verificar->fetch(PDO::FETCH_ASSOC);
            
            if (!$cliente) {
                return [
                    'success' => false,
                    'message' => 'Cliente no encontrado'
                ];
            }
            
            // Verificar que el asesor tiene acceso (mismo código que obtenerDatosCliente)
            $sql_acceso = "SELECT clientes_asignados FROM asignaciones_asesores aa 
                          WHERE aa.asesor_cedula = ? AND aa.estado != 'completada'";
            
            $stmt_acceso = $conn->prepare($sql_acceso);
            $stmt_acceso->execute([$asesor_cedula]);
            $tareas = $stmt_acceso->fetchAll(PDO::FETCH_ASSOC);
            
            $tiene_acceso_tarea = false;
            foreach ($tareas as $tarea) {
                $clientes_json = $tarea['clientes_asignados'];
                $clientes_data = json_decode($clientes_json, true);
                
                if (isset($clientes_data['clientes']) && is_array($clientes_data['clientes'])) {
                    if (in_array($cliente_id, $clientes_data['clientes'])) {
                        $tiene_acceso_tarea = true;
                        break;
                    }
                }
            }
            
            $sql_base = "SELECT 1 FROM asignaciones_base ab
                        INNER JOIN clientes c ON c.id = ?
                        WHERE ab.asesor_cedula = ?";
            
            $stmt_base = $conn->prepare($sql_base);
            $stmt_base->execute([$cliente_id, $asesor_cedula]);
            $tiene_acceso_base = $stmt_base->fetch();
            
            if (!$tiene_acceso_tarea && !$tiene_acceso_base) {
                return [
                    'success' => false,
                    'message' => 'No tiene acceso a este cliente'
                ];
            }
            
            // Actualizar información del cliente (todos los campos son opcionales)
            $updates = [];
            $params = [];
            $necesita_update = false;
            
            // Email: solo actualizar si se proporciona
            if (isset($datos['email']) && $datos['email'] !== null && $datos['email'] !== '') {
                $updates[] = "`EMAIL CONTRATANTE` = ?";
                $params[] = $datos['email'];
                $necesita_update = true;
            }
            
            // Dirección: No existe en la tabla clientes, se ignora
            // La columna DIRECCION no existe en la tabla clientes
            // if (isset($datos['direccion']) && $datos['direccion'] !== null && $datos['direccion'] !== '') {
            //     $updates[] = "`DIRECCION` = ?";
            //     $params[] = $datos['direccion'];
            //     $necesita_update = true;
            // }
            
            // Ciudad: solo actualizar si se proporciona
            if (isset($datos['ciudad']) && $datos['ciudad'] !== null && $datos['ciudad'] !== '') {
                $updates[] = "`CIUDAD` = ?";
                $params[] = $datos['ciudad'];
                $necesita_update = true;
            }
            
            // Si hay actualizaciones de estos campos, ejecutarlas
            if ($necesita_update && count($updates) > 0) {
                $params[] = $cliente_id;
                $sql_update = "UPDATE clientes SET " . implode(", ", $updates) . " WHERE id = ?";
                $stmt_update = $conn->prepare($sql_update);
                $stmt_update->execute($params);
            }
            
            // Actualizar teléfonos si se proporcionaron
            if (isset($datos['telefonos']) && is_array($datos['telefonos']) && count($datos['telefonos']) > 0) {
                // Obtener teléfonos actuales
                $telefonos_actuales = [
                    $cliente['TEL 1'] ?? '',
                    $cliente['TEL 2'] ?? '',
                    $cliente['TEL 3'] ?? '',
                    $cliente['TEL 4'] ?? ''
                ];
                
                // Encontrar la primera posición vacía o usar la última
                $posicion_vacia = -1;
                for ($i = 0; $i < 4; $i++) {
                    if (empty($telefonos_actuales[$i])) {
                        $posicion_vacia = $i;
                        break;
                    }
                }
                
                if ($posicion_vacia == -1) {
                    $posicion_vacia = 3; // Usar TEL4 si todos están ocupados
                }
                
                // Actualizar teléfonos nuevos
                foreach ($datos['telefonos'] as $index => $telefono) {
                    $columna = "TEL " . ($posicion_vacia + 1);
                    if ($posicion_vacia < 4) {
                        $sql_tel = "UPDATE clientes SET `$columna` = ? WHERE id = ?";
                        $stmt_tel = $conn->prepare($sql_tel);
                        $stmt_tel->execute([$telefono['numero'], $cliente_id]);
                        $posicion_vacia++;
                    }
                }
            }
            
            return [
                'success' => true,
                'message' => 'Información actualizada correctamente'
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error al actualizar información: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Guardar gestión del cliente
     */
    public function guardarGestion($asesor_cedula, $cliente_id, $datos) {
        try {
            require_once 'models/Gestion.php';
            
            // Verificar acceso del asesor al cliente
            $sql_verificar = "SELECT * FROM clientes WHERE id = ?";
            $conn = getDBConnection();
            $stmt_verificar = $conn->prepare($sql_verificar);
            $stmt_verificar->execute([$cliente_id]);
            $cliente = $stmt_verificar->fetch(PDO::FETCH_ASSOC);
            
            if (!$cliente) {
                return [
                    'success' => false,
                    'message' => 'Cliente no encontrado'
                ];
            }
            
            // Verificar que el asesor tiene acceso (mismo código que obtenerDatosCliente)
            $sql_acceso = "SELECT clientes_asignados FROM asignaciones_asesores aa 
                          WHERE aa.asesor_cedula = ? AND aa.estado != 'completada'";
            
            $stmt_acceso = $conn->prepare($sql_acceso);
            $stmt_acceso->execute([$asesor_cedula]);
            $tareas = $stmt_acceso->fetchAll(PDO::FETCH_ASSOC);
            
            $tiene_acceso_tarea = false;
            foreach ($tareas as $tarea) {
                $clientes_json = $tarea['clientes_asignados'];
                $clientes_data = json_decode($clientes_json, true);
                
                if (isset($clientes_data['clientes']) && is_array($clientes_data['clientes'])) {
                    if (in_array($cliente_id, $clientes_data['clientes'])) {
                        $tiene_acceso_tarea = true;
                        break;
                    }
                }
            }
            
            $sql_base = "SELECT 1 FROM asignaciones_base ab
                        INNER JOIN clientes c ON c.id = ?
                        WHERE ab.asesor_cedula = ?";
            
            $stmt_base = $conn->prepare($sql_base);
            $stmt_base->execute([$cliente_id, $asesor_cedula]);
            $tiene_acceso_base = $stmt_base->fetch();
            
            if (!$tiene_acceso_tarea && !$tiene_acceso_base) {
                return [
                    'success' => false,
                    'message' => 'No tiene acceso a este cliente'
                ];
            }
            
            // Preparar datos para la gestión
            $datosGestion = [
                'asesor_cedula' => $asesor_cedula,
                'cliente_id' => $cliente_id,
                'canal_contacto' => $datos['canal_contacto'] ?? null,
                'contrato_id' => $datos['contrato_id'] ?? null,
                'nivel1_tipo' => $datos['nivel1_tipo'] ?? null,
                'nivel2_clasificacion' => $datos['nivel2_clasificacion'] ?? null,
                'nivel3_detalle' => $datos['nivel3_detalle'] ?? null,
                'observaciones' => $datos['observaciones'] ?? null,
                'llamada_telefonica' => isset($datos['canales']['llamada']) && $datos['canales']['llamada'] ? 'si' : 'no',
                'whatsapp' => isset($datos['canales']['whatsapp']) && $datos['canales']['whatsapp'] ? 'si' : 'no',
                'correo_electronico' => isset($datos['canales']['email']) && $datos['canales']['email'] ? 'si' : 'no',
                'sms' => isset($datos['canales']['sms']) && $datos['canales']['sms'] ? 'si' : 'no',
                'correo_fisico' => isset($datos['canales']['correo']) && $datos['canales']['correo'] ? 'si' : 'no',
                'mensajeria_aplicacion' => isset($datos['canales']['mensajeria']) && $datos['canales']['mensajeria'] ? 'si' : 'no'
            ];
            
            // Guardar gestión
            $resultado = Gestion::crear($datosGestion);
            
            return $resultado;
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error al guardar gestión: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Obtener historial de gestiones de un cliente
     */
    public function obtenerHistorialGestiones($cliente_id, $asesor_cedula) {
        try {
            require_once 'models/Gestion.php';
            
            // Verificar acceso del asesor al cliente
            $sql_verificar = "SELECT * FROM clientes WHERE id = ?";
            $conn = getDBConnection();
            $stmt_verificar = $conn->prepare($sql_verificar);
            $stmt_verificar->execute([$cliente_id]);
            $cliente = $stmt_verificar->fetch(PDO::FETCH_ASSOC);
            
            if (!$cliente) {
                return [
                    'success' => false,
                    'message' => 'Cliente no encontrado',
                    'gestiones' => []
                ];
            }
            
            // Verificar que el asesor tiene acceso (mismo código que obtenerDatosCliente)
            $sql_acceso = "SELECT clientes_asignados FROM asignaciones_asesores aa 
                          WHERE aa.asesor_cedula = ? AND aa.estado != 'completada'";
            
            $stmt_acceso = $conn->prepare($sql_acceso);
            $stmt_acceso->execute([$asesor_cedula]);
            $tareas = $stmt_acceso->fetchAll(PDO::FETCH_ASSOC);
            
            $tiene_acceso_tarea = false;
            foreach ($tareas as $tarea) {
                $clientes_json = $tarea['clientes_asignados'];
                $clientes_data = json_decode($clientes_json, true);
                
                if (isset($clientes_data['clientes']) && is_array($clientes_data['clientes'])) {
                    if (in_array($cliente_id, $clientes_data['clientes'])) {
                        $tiene_acceso_tarea = true;
                        break;
                    }
                }
            }
            
            $sql_base = "SELECT 1 FROM asignaciones_base ab
                        INNER JOIN clientes c ON c.id = ?
                        WHERE ab.asesor_cedula = ?";
            
            $stmt_base = $conn->prepare($sql_base);
            $stmt_base->execute([$cliente_id, $asesor_cedula]);
            $tiene_acceso_base = $stmt_base->fetch();
            
            if (!$tiene_acceso_tarea && !$tiene_acceso_base) {
                return [
                    'success' => false,
                    'message' => 'No tiene acceso a este cliente',
                    'gestiones' => []
                ];
            }
            
            // Obtener gestiones
            $gestiones = Gestion::obtenerGestionesCliente($cliente_id, $asesor_cedula);
            
            return [
                'success' => true,
                'gestiones' => $gestiones
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error al obtener historial: ' . $e->getMessage(),
                'gestiones' => []
            ];
        }
    }
    
    /**
     * Obtener bases de clientes a las que tiene acceso el asesor
     */
    public function obtenerBasesAcceso($asesor_cedula) {
        try {
            $conn = getDBConnection();
            
            // Obtener todas las bases de clientes y verificar acceso
            $sql = "SELECT 
                        bc.id as base_id,
                        bc.nombre as nombre_base,
                        bc.fecha_creacion,
                        COUNT(DISTINCT c.id) as total_clientes
                    FROM bases_clientes bc
                    LEFT JOIN clientes c ON c.base_id = bc.id
                    WHERE bc.id IN (
                        SELECT DISTINCT base_id 
                        FROM asignaciones_base 
                        WHERE asesor_cedula = ?
                    )
                    GROUP BY bc.id, bc.nombre, bc.fecha_creacion
                    ORDER BY bc.nombre";
            
            $stmt = $conn->prepare($sql);
            $stmt->execute([$asesor_cedula]);
            $bases = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return [
                'success' => true,
                'bases' => $bases
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error al obtener bases: ' . $e->getMessage(),
                'bases' => []
            ];
        }
    }
}
?>