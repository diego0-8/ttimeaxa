<?php
require_once 'config.php';
require_once 'models/Usuario.php';
require_once 'models/Asignacion.php';
require_once 'models/Cliente.php';
require_once 'models/Contrato.php';
require_once 'models/AsignacionAsesor.php';

/**
 * Controlador de Coordinador
 * Maneja todas las operaciones específicas del rol coordinador
 */
class CoordinadorController {
    private $usuario_model;
    private $asignacion_model;
    private $cliente_model;
    private $contrato_model;
    private $asignacion_asesor_model;

    public function __construct() {
        $this->usuario_model = new Usuario();
        $this->asignacion_model = new Asignacion();
        $this->cliente_model = new Cliente();
        $this->contrato_model = new Contrato();
        $this->asignacion_asesor_model = new AsignacionAsesor();
    }

    /**
     * Obtener estadísticas del coordinador
     * @param string $coordinador_cedula
     * @return array
     */
    public function obtenerEstadisticas($coordinador_cedula) {
        try {
            // Obtener asesores asignados
            $asesores = $this->asignacion_model->obtenerAsesoresPorCoordinador($coordinador_cedula);
            
            // Obtener estadísticas de clientes
            $clientes_stats = $this->cliente_model->obtenerEstadisticas();
            $contratos_stats = $this->contrato_model->obtenerEstadisticas();
            
            // Obtener número de bases de clientes (por fecha de creación)
            $bases_clientes = $this->obtenerNumeroBases();
            
            // Obtener estadísticas de tareas
            $tareas_stats = $this->obtenerEstadisticasTareas($coordinador_cedula);
            
            // Calcular eficiencia
            $total_clientes = $clientes_stats['total_clientes'] ?? 0;
            $clientes_gestionados = $clientes_stats['clientes_gestionados'] ?? 0;
            $eficiencia = $total_clientes > 0 ? round(($clientes_gestionados / $total_clientes) * 100, 1) : 0;
            
            return [
                'asesores_asignados' => count($asesores),
                'asesores_activos' => count(array_filter($asesores, function($a) { return $a['estado'] === 'activo'; })),
                'bases_clientes' => $bases_clientes,
                'tareas_realizadas' => $tareas_stats['tareas_completadas'] ?? 0,
                'total_clientes' => $total_clientes,
                'clientes_gestionados' => $clientes_gestionados,
                'clientes_pendientes' => $clientes_stats['clientes_pendientes'] ?? 0,
                'tareas_pendientes' => $tareas_stats['tareas_pendientes'] ?? 0,
                'clientes_nuevos' => $clientes_stats['clientes_nuevos'] ?? 0,
                'tareas_en_progreso' => $tareas_stats['tareas_pendientes'] ?? 0,
                'total_contratos' => $contratos_stats['total_contratos'] ?? 0,
                'total_cartera' => $contratos_stats['total_cartera'] ?? 0,
                'eficiencia' => $eficiencia
            ];
        } catch (Exception $e) {
            error_log("Error al obtener estadísticas del coordinador: " . $e->getMessage());
            return [
                'asesores_asignados' => 0,
                'asesores_activos' => 0,
                'bases_clientes' => 0,
                'tareas_realizadas' => 0,
                'total_clientes' => 0,
                'clientes_gestionados' => 0,
                'clientes_pendientes' => 0,
                'tareas_pendientes' => 0,
                'clientes_nuevos' => 0,
                'tareas_en_progreso' => 0,
                'total_contratos' => 0,
                'total_cartera' => '0,00'
            ];
        }
    }

    /**
     * Obtener número de bases de clientes (por fecha de creación)
     * @return int
     */
    private function obtenerNumeroBases() {
        try {
            $conn = getDBConnection();
            $query = "SELECT COUNT(*) as total_bases FROM bases_clientes";
            $stmt = $conn->prepare($query);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total_bases'] ?? 0;
        } catch (Exception $e) {
            error_log("Error al obtener número de bases: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Obtener asesores asignados al coordinador
     * @param string $coordinador_cedula
     * @return array
     */
    public function obtenerAsesores($coordinador_cedula) {
        return $this->asignacion_model->obtenerAsesoresPorCoordinador($coordinador_cedula);
    }

    /**
     * Obtener clientes del coordinador
     * @param string $coordinador_cedula
     * @return array
     */
    public function obtenerClientes($coordinador_cedula) {
        try {
            return $this->cliente_model->obtenerTodos();
        } catch (Exception $e) {
            error_log("Error al obtener clientes: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener tareas del coordinador
     * @param string $coordinador_cedula
     * @return array
     */
    public function obtenerTareas($coordinador_cedula) {
        try {
            return $this->asignacion_asesor_model->obtenerPorCoordinador($coordinador_cedula);
        } catch (Exception $e) {
            error_log("Error al obtener tareas del coordinador: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener bases de clientes del coordinador
     * @param string $coordinador_cedula
     * @return array
     */
    public function obtenerBasesClientes($coordinador_cedula) {
        // Tabla de bases de clientes no existe aún
        return [];
    }

    /**
     * Asignar cliente a un asesor
     * @param array $datos_asignacion
     * @return array
     */
    public function asignarCliente($datos_asignacion) {
        // Validar datos requeridos
        $campos_requeridos = ['cliente_id', 'asesor_cedula', 'coordinador_cedula'];
        foreach ($campos_requeridos as $campo) {
            if (empty($datos_asignacion[$campo])) {
                return ['success' => false, 'message' => "El campo {$campo} es requerido"];
            }
        }

        // Verificar que el asesor esté asignado al coordinador
        $asesores = $this->asignacion_model->obtenerAsesoresPorCoordinador($datos_asignacion['coordinador_cedula']);
        $asesor_valido = false;
        foreach ($asesores as $asesor) {
            if ($asesor['cedula'] === $datos_asignacion['asesor_cedula']) {
                $asesor_valido = true;
                break;
            }
        }

        if (!$asesor_valido) {
            return ['success' => false, 'message' => 'El asesor no está asignado a este coordinador'];
        }

        // Asignar cliente (implementar según la lógica de negocio)
        // Por ahora retornamos éxito
        return ['success' => true, 'message' => 'Cliente asignado exitosamente'];
    }


    /**
     * Generar reporte del coordinador
     * @param string $coordinador_cedula
     * @param string $tipo_reporte
     * @return array
     */
    public function generarReporte($coordinador_cedula, $tipo_reporte = 'general') {
        $estadisticas = $this->obtenerEstadisticas($coordinador_cedula);
        $asesores = $this->obtenerAsesores($coordinador_cedula);
        
        return [
            'success' => true,
            'data' => [
                'estadisticas' => $estadisticas,
                'asesores' => $asesores,
                'fecha_generacion' => date('Y-m-d H:i:s'),
                'tipo_reporte' => $tipo_reporte
            ]
        ];
    }

    /**
     * Guardar asignaciones de asesores a una base de datos
     * @param string $baseId ID de la base de datos
     * @param array $asesorIds Array de IDs de asesores
     * @return array
     */
    public function guardarAsignacionesBase($baseId, $asesorIds) {
        try {
            $conn = getDBConnection();
            
            // Iniciar transacción
            $conn->beginTransaction();
            
            // Primero, eliminar asignaciones existentes para esta base
            $deleteQuery = "DELETE FROM asignaciones_base WHERE base_id = ?";
            $deleteStmt = $conn->prepare($deleteQuery);
            $deleteStmt->execute([$baseId]);
            
            // Insertar nuevas asignaciones
            $insertQuery = "INSERT INTO asignaciones_base (base_id, asesor_cedula, fecha_asignacion, estado) VALUES (?, ?, NOW(), 'activa')";
            $insertStmt = $conn->prepare($insertQuery);
            
            $asignacionesGuardadas = 0;
            $asesoresNombres = [];
            
            foreach ($asesorIds as $asesorId) {
                if ($insertStmt->execute([$baseId, $asesorId])) {
                    $asignacionesGuardadas++;
                    
                    // Obtener nombre del asesor para el historial
                    $query_asesor = "SELECT nombre_completo FROM usuarios WHERE cedula = ?";
                    $stmt_asesor = $conn->prepare($query_asesor);
                    $stmt_asesor->execute([$asesorId]);
                    $asesor = $stmt_asesor->fetch(PDO::FETCH_ASSOC);
                    if ($asesor) {
                        $asesoresNombres[] = $asesor['nombre_completo'];
                    }
                }
            }
            
            // Obtener nombre de la base para el historial
            $query_base = "SELECT nombre FROM bases_clientes WHERE id = ?";
            $stmt_base = $conn->prepare($query_base);
            $stmt_base->execute([$baseId]);
            $base = $stmt_base->fetch(PDO::FETCH_ASSOC);
            $baseNombre = $base ? $base['nombre'] : "Base ID: {$baseId}";
            
            // Confirmar transacción
            $conn->commit();
            
            // Registrar en historial
            $this->registrarHistorialActividad('acceso_base', 
                "Acceso otorgado a {$asignacionesGuardadas} asesores para la base '{$baseNombre}'", 
                $baseNombre, 
                $baseId, 
                'exitoso',
                json_encode([
                    'asesores_asignados' => $asesoresNombres,
                    'total_asesores' => $asignacionesGuardadas
                ])
            );
            
            return [
                'success' => true,
                'message' => "Se otorgó acceso completo a {$asignacionesGuardadas} asesores para la base de clientes exitosamente.",
                'asignaciones_guardadas' => $asignacionesGuardadas
            ];
            
        } catch (Exception $e) {
            // Revertir transacción en caso de error
            if ($conn->inTransaction()) {
                $conn->rollback();
            }
            
            error_log("Error al guardar asignaciones de base: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al otorgar acceso a la base de clientes: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtener asesores que tienen acceso a una base específica
     */
    public function obtenerAsesoresConAccesoBase($base_id) {
        try {
            $conn = getDBConnection();
            
            // Obtener todos los asesores que tienen acceso a la base específica
            $query = "SELECT DISTINCT u.cedula, u.nombre_completo, u.usuario, u.estado,
                             ab.fecha_asignacion as fecha_acceso_base, ab.estado as asignacion_estado
                      FROM usuarios u
                      INNER JOIN asignaciones_base ab ON u.cedula = ab.asesor_cedula
                      WHERE ab.base_id = ? AND ab.estado = 'activa'
                      ORDER BY u.nombre_completo";
            
            error_log("CoordinadorController: Obteniendo asesores con acceso a base ID: $base_id");
            
            $stmt = $conn->prepare($query);
            $stmt->execute([$base_id]);
            $asesores = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            error_log("CoordinadorController: Asesores encontrados: " . count($asesores));
            
            return [
                'success' => true,
                'asesores' => $asesores
            ];
        } catch (Exception $e) {
            error_log("Error al obtener asesores con acceso a base: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al obtener asesores: ' . $e->getMessage(),
                'asesores' => []
            ];
        }
    }

    /**
     * Crear una nueva tarea para un asesor
     * @param array $datos_tarea
     * @return array
     */
    public function crearTarea($datos_tarea) {
        try {
            // Validar que el asesor esté asignado al coordinador
            $asesores = $this->asignacion_model->obtenerAsesoresPorCoordinador($datos_tarea['coordinador_cedula']);
            $asesor_valido = false;
            $asesor_nombre = '';
            
            foreach ($asesores as $asesor) {
                if ($asesor['cedula'] === $datos_tarea['asesor_cedula']) {
                    $asesor_valido = true;
                    $asesor_nombre = $asesor['nombre_completo'];
                    break;
                }
            }

            if (!$asesor_valido) {
                return [
                    'success' => false,
                    'message' => 'El asesor no está asignado a este coordinador'
                ];
            }

            $resultado = $this->asignacion_asesor_model->crear($datos_tarea);
            
            // Si la tarea se creó exitosamente, registrar en historial
            if ($resultado['success']) {
                $clientes_asignados = json_decode($datos_tarea['clientes_asignados'], true);
                $total_clientes = isset($clientes_asignados['clientes']) ? count($clientes_asignados['clientes']) : 0;
                
                $this->registrarHistorialActividad('asignacion_tarea', 
                    "Tarea asignada a {$asesor_nombre} con {$total_clientes} clientes", 
                    'Tarea de Asignación', 
                    null, 
                    'exitoso',
                    json_encode([
                        'asesor_cedula' => $datos_tarea['asesor_cedula'],
                        'asesor_nombre' => $asesor_nombre,
                        'total_clientes' => $total_clientes,
                        'estado' => $datos_tarea['estado']
                    ])
                );
            }
            
            return $resultado;

        } catch (Exception $e) {
            error_log("Error al crear tarea: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al crear tarea: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Actualizar una tarea existente
     * @param int $tarea_id
     * @param array $datos_actualizacion
     * @return array
     */
    public function actualizarTarea($tarea_id, $datos_actualizacion) {
        try {
            return $this->asignacion_asesor_model->actualizar($tarea_id, $datos_actualizacion);
        } catch (Exception $e) {
            error_log("Error al actualizar tarea: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al actualizar tarea: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Eliminar una tarea
     * @param int $tarea_id
     * @return array
     */
    public function eliminarTarea($tarea_id) {
        try {
            return $this->asignacion_asesor_model->eliminar($tarea_id);
        } catch (Exception $e) {
            error_log("Error al eliminar tarea: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al eliminar tarea: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Cambiar estado de una tarea
     * @param int $tarea_id
     * @param string $nuevo_estado
     * @param string $resultado Opcional
     * @return array
     */
    public function cambiarEstadoTarea($tarea_id, $nuevo_estado, $resultado = null) {
        try {
            return $this->asignacion_asesor_model->cambiarEstado($tarea_id, $nuevo_estado, $resultado);
        } catch (Exception $e) {
            error_log("Error al cambiar estado de tarea: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al cambiar estado: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtener estadísticas de tareas del coordinador
     * @param string $coordinador_cedula
     * @return array
     */
    public function obtenerEstadisticasTareas($coordinador_cedula) {
        try {
            return $this->asignacion_asesor_model->obtenerEstadisticas($coordinador_cedula);
        } catch (Exception $e) {
            error_log("Error al obtener estadísticas de tareas: " . $e->getMessage());
            return [
                'total_tareas' => 0,
                'tareas_pendientes' => 0,
                'tareas_en_progreso' => 0,
                'tareas_completadas' => 0,
                'tareas_canceladas' => 0,
                'tareas_pausadas' => 0,
                'tareas_vencidas' => 0,
                'tareas_por_vencer' => 0,
                'tiempo_promedio_minutos' => 0,
                'valor_total_logrado' => 0,
                'valor_total_objetivo' => 0
            ];
        }
    }

    /**
     * Obtener una tarea específica por ID
     * @param int $tarea_id
     * @return array|null
     */
    public function obtenerTareaPorId($tarea_id) {
        try {
            return $this->asignacion_asesor_model->obtenerPorId($tarea_id);
        } catch (Exception $e) {
            error_log("Error al obtener tarea por ID: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Liberar acceso de un asesor a una base de clientes
     * @param string $asesor_cedula
     * @param string $base_id
     * @return array
     */
    public function liberarAccesoBase($asesor_cedula, $base_id) {
        try {
            $conn = getDBConnection();
            
            // Verificar que el asesor tenga acceso a la base
            $query_verificar = "SELECT id FROM asignaciones_base 
                              WHERE asesor_cedula = ? AND base_id = ? AND estado = 'activa'";
            $stmt_verificar = $conn->prepare($query_verificar);
            $stmt_verificar->execute([$asesor_cedula, $base_id]);
            $asignacion = $stmt_verificar->fetch(PDO::FETCH_ASSOC);
            
            if (!$asignacion) {
                return [
                    'success' => false,
                    'message' => 'El asesor no tiene acceso activo a esta base'
                ];
            }
            
            // Cambiar estado de la asignación a 'inactiva'
            $query_liberar = "UPDATE asignaciones_base 
                             SET estado = 'inactiva', 
                                 fecha_actualizacion = NOW() 
                             WHERE asesor_cedula = ? AND base_id = ? AND estado = 'activa'";
            $stmt_liberar = $conn->prepare($query_liberar);
            $resultado = $stmt_liberar->execute([$asesor_cedula, $base_id]);
            
            if ($resultado && $stmt_liberar->rowCount() > 0) {
                // Obtener nombre del asesor para el mensaje
                $query_asesor = "SELECT nombre_completo FROM usuarios WHERE cedula = ?";
                $stmt_asesor = $conn->prepare($query_asesor);
                $stmt_asesor->execute([$asesor_cedula]);
                $asesor = $stmt_asesor->fetch(PDO::FETCH_ASSOC);
                $nombre_asesor = $asesor['nombre_completo'] ?? 'Asesor';
                
                // Obtener nombre de la base para el historial
                $query_base = "SELECT nombre FROM bases_clientes WHERE id = ?";
                $stmt_base = $conn->prepare($query_base);
                $stmt_base->execute([$base_id]);
                $base = $stmt_base->fetch(PDO::FETCH_ASSOC);
                $baseNombre = $base ? $base['nombre'] : "Base ID: {$base_id}";
                
                // Registrar en historial
                $this->registrarHistorialActividad('liberar_acceso_base', 
                    "Acceso liberado para {$nombre_asesor} de la base '{$baseNombre}'", 
                    $baseNombre, 
                    $base_id, 
                    'exitoso',
                    json_encode([
                        'asesor_cedula' => $asesor_cedula,
                        'asesor_nombre' => $nombre_asesor
                    ])
                );
                
                return [
                    'success' => true,
                    'message' => "Acceso de {$nombre_asesor} liberado exitosamente de la base de clientes"
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'No se pudo liberar el acceso del asesor'
                ];
            }
            
        } catch (Exception $e) {
            error_log("Error al liberar acceso de asesor a base: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error de base de datos: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtener todas las tareas asignadas por el coordinador
     * @param string $coordinador_cedula
     * @return array
     */
    public function obtenerTareasCoordinador($coordinador_cedula) {
        try {
            return $this->asignacion_asesor_model->obtenerPorCoordinador($coordinador_cedula);
        } catch (Exception $e) {
            error_log("Error al obtener tareas del coordinador: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error de base de datos: ' . $e->getMessage(),
                'asignaciones' => []
            ];
        }
    }
    
    /**
     * Completar una asignación de tarea
     */
    public function completarAsignacion($asignacion_id) {
        try {
            // Obtener información de la asignación antes de completarla
            $asignacion_info = $this->asignacion_asesor_model->obtenerPorId($asignacion_id);
            
            $resultado = $this->asignacion_asesor_model->completar($asignacion_id);
            
            // Si se completó exitosamente, registrar en historial
            if ($resultado['success'] && $asignacion_info['success']) {
                $asignacion = $asignacion_info['asignacion'];
                
                // Obtener nombre del asesor
                $query_asesor = "SELECT nombre_completo FROM usuarios WHERE cedula = ?";
                $stmt_asesor = getDBConnection()->prepare($query_asesor);
                $stmt_asesor->execute([$asignacion['asesor_cedula']]);
                $asesor = $stmt_asesor->fetch(PDO::FETCH_ASSOC);
                $asesor_nombre = $asesor ? $asesor['nombre_completo'] : 'Asesor';
                
                $this->registrarHistorialActividad('completar_tarea', 
                    "Tarea completada por {$asesor_nombre}", 
                    'Tarea Completada', 
                    null, 
                    'exitoso',
                    json_encode([
                        'asignacion_id' => $asignacion_id,
                        'asesor_cedula' => $asignacion['asesor_cedula'],
                        'asesor_nombre' => $asesor_nombre,
                        'fecha_completada' => date('Y-m-d H:i:s')
                    ])
                );
            }
            
            return $resultado;
        } catch (Exception $e) {
            error_log("Error al completar asignación: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error de base de datos: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Registrar actividad en el historial
     * @param string $tipo_actividad
     * @param string $descripcion
     * @param string $archivo_tarea
     * @param int $base_id
     * @param string $estado
     * @param string $detalles
     */
    private function registrarHistorialActividad($tipo_actividad, $descripcion, $archivo_tarea = '', $base_id = null, $estado = 'exitoso', $detalles = '') {
        try {
            require_once 'models/Historial.php';
            $historial_model = new Historial();
            
            $historial_data = [
                'tipo_actividad' => $tipo_actividad,
                'descripcion' => $descripcion,
                'archivo_tarea' => $archivo_tarea,
                'usuario_id' => $_SESSION['usuario_id'] ?? 'sistema',
                'base_id' => $base_id,
                'estado' => $estado,
                'detalles' => $detalles
            ];
            
            $historial_model->registrar($historial_data);
        } catch (Exception $e) {
            error_log("Error al registrar historial: " . $e->getMessage());
        }
    }

    /**
     * Obtener detalles completos de un asesor asignado al coordinador
     * @param string $asesor_cedula
     * @return array
     */
    public function obtenerDetallesAsesor($asesor_cedula) {
        try {
            $conn = getDBConnection();
            
            // Obtener datos del asesor
            $stmt = $conn->prepare("SELECT * FROM usuarios WHERE cedula = ?");
            $stmt->execute([$asesor_cedula]);
            $asesor = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$asesor) {
                return ['success' => false, 'message' => 'Asesor no encontrado'];
            }
            
            // Obtener clientes asignados
            $stmt = $conn->prepare("SELECT COUNT(DISTINCT c.id) as total 
                                   FROM asignaciones_base ab
                                   INNER JOIN clientes c ON c.base_id = ab.base_id
                                   WHERE ab.asesor_cedula = ? AND ab.estado = 'activa'");
            $stmt->execute([$asesor_cedula]);
            $clientes_asignados = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Obtener clientes gestionados
            $stmt = $conn->prepare("SELECT COUNT(DISTINCT cliente_id) as total FROM gestiones WHERE asesor_cedula = ?");
            $stmt->execute([$asesor_cedula]);
            $clientes_gestionados = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Obtener gestiones recientes (últimas 20) con información del cliente
            $stmt = $conn->prepare("SELECT g.*, c.`NOMBRE CONTRATANTE` as cliente_nombre, c.`IDENTIFICACION` as cliente_identificacion
                                   FROM gestiones g
                                   LEFT JOIN clientes c ON c.id = g.cliente_id
                                   WHERE CAST(g.asesor_cedula AS CHAR) = CAST(? AS CHAR)
                                   ORDER BY g.fecha_creacion DESC 
                                   LIMIT 20");
            $stmt->execute([$asesor_cedula]);
            $gestiones = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Preparar gestión con información del cliente
            foreach ($gestiones as &$gestion) {
                $gestion['cliente_info'] = [
                    'nombre' => $gestion['cliente_nombre'] ?? null,
                    'identificacion' => $gestion['cliente_identificacion'] ?? null
                ];
                unset($gestion['cliente_nombre']);
                unset($gestion['cliente_identificacion']);
            }
            
            return [
                'success' => true,
                'asesor' => [
                    'cedula' => $asesor['cedula'],
                    'nombre_completo' => $asesor['nombre_completo'],
                    'usuario' => $asesor['usuario'],
                    'estado' => $asesor['estado'],
                    'clientes_asignados' => $clientes_asignados,
                    'clientes_gestionados' => $clientes_gestionados,
                    'ultima_actividad' => isset($asesor['fecha_actualizacion']) ? date('d/m/Y H:i', strtotime($asesor['fecha_actualizacion'])) : 'N/A'
                ],
                'gestiones' => $gestiones
            ];
        } catch (Exception $e) {
            error_log("Error al obtener detalles del asesor: " . $e->getMessage());
            return ['success' => false, 'message' => 'Error al obtener detalles: ' . $e->getMessage()];
        }
    }
    
    /**
     * Generar reporte CSV de gestiones
     * @param string $fecha_inicio
     * @param string $fecha_fin
     * @return void
     */
    public function generarReporteGestiones($fecha_inicio, $fecha_fin) {
        try {
            $conn = getDBConnection();
            
            // Query para obtener gestiones con todos los datos requeridos
            $query = "SELECT 
                        g.fecha_creacion as fecha_hora,
                        u.nombre_completo as asesor,
                        c.`TIPO DE IDENTIFICACION` as tipo_identificacion,
                        c.`IDENTIFICACION` as identificacion,
                        c.`NOMBRE CONTRATANTE` as nombre_cliente,
                        contrato.`CONTRATO` as numero_contrato,
                        contrato.`TOTAL CARTERA` as saldo_contrato,
                        contrato.`DIAS EN MORA` as dias_mora,
                        CASE 
                            WHEN g.nivel1_tipo = '1' THEN 'Contactado'
                            WHEN g.nivel1_tipo = '2' THEN 'No Contactado'
                            ELSE 'No Contactado'
                        END as contactado,
                        CONCAT(
                            COALESCE(niveles.nivel1_texto, ''),
                            COALESCE(CONCAT(' > ', niveles.nivel2_texto), ''),
                            COALESCE(CONCAT(' > ', niveles.nivel3_texto), '')
                        ) as resultado_tipificacion,
                        g.observaciones
                    FROM gestiones g
                    INNER JOIN usuarios u ON g.asesor_cedula = u.cedula
                    INNER JOIN clientes c ON g.cliente_id = c.id
                    LEFT JOIN contratos contrato ON g.contrato_id = contrato.`CONTRATO`
                    LEFT JOIN (
                        SELECT 
                            id,
                            CASE nivel1_tipo
                                WHEN '1' THEN 'Contactado'
                                WHEN '2' THEN 'No Contactado'
                                ELSE 'N/A'
                            END as nivel1_texto,
                            CASE nivel2_clasificacion
                                WHEN '1.1' THEN 'Con intención de pago'
                                WHEN '1.2' THEN 'Sin intención de pago'
                                WHEN '1.3' THEN 'Requiere más información'
                                WHEN '2.1' THEN 'Número incorrecto'
                                WHEN '2.2' THEN 'No contestó'
                                WHEN '2.3' THEN 'Ocupado'
                                ELSE nivel2_clasificacion
                            END as nivel2_texto,
                            CASE nivel3_detalle
                                WHEN '1.1.1' THEN 'Acuerdo de pago establecido'
                                WHEN '1.1.2' THEN 'Compromiso de pago'
                                WHEN '1.2.1' THEN 'Rechazo directo'
                                ELSE nivel3_detalle
                            END as nivel3_texto
                        FROM gestiones
                    ) niveles ON g.id = niveles.id
                    WHERE DATE(g.fecha_creacion) BETWEEN ? AND ?
                    ORDER BY g.fecha_creacion DESC";
            
            $stmt = $conn->prepare($query);
            $stmt->execute([$fecha_inicio, $fecha_fin]);
            $gestiones = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Generar nombre del archivo
            $nombre_archivo = 'reporte_gestiones_' . date('Y-m-d_His') . '.csv';
            
            // Configurar headers para descarga
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $nombre_archivo . '"');
            header('Pragma: no-cache');
            header('Expires: 0');
            
            // Abrir salida para CSV
            $output = fopen('php://output', 'w');
            
            // Agregar BOM para Excel
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Encabezados del CSV
            $encabezados = [
                'Fecha y Hora',
                'Asesor',
                'Tipo de Documento',
                'Número de Documento',
                'Nombre del Cliente',
                'Número de Contrato',
                'Saldo del Contrato',
                'Días en Mora',
                'Contactado/No Contactado',
                'Resultado de Tipificación',
                'Observaciones'
            ];
            fputcsv($output, $encabezados);
            
            // Datos
            foreach ($gestiones as $gestion) {
                // Formatear saldo del contrato
                $saldo = 0;
                if (isset($gestion['saldo_contrato']) && !empty($gestion['saldo_contrato'])) {
                    $saldo = number_format((float)$gestion['saldo_contrato'], 2, '.', '');
                }
                
                // Formatear días en mora
                $dias_mora = 0;
                if (isset($gestion['dias_mora']) && !empty($gestion['dias_mora'])) {
                    $dias_mora = (int)$gestion['dias_mora'];
                }
                
                fputcsv($output, [
                    date('Y-m-d H:i:s', strtotime($gestion['fecha_hora'])),
                    $gestion['asesor'] ?? '',
                    $gestion['tipo_identificacion'] ?? '',
                    $gestion['identificacion'] ?? '',
                    $gestion['nombre_cliente'] ?? '',
                    $gestion['numero_contrato'] ?? '',
                    $saldo,
                    $dias_mora,
                    $gestion['contactado'] ?? 'No Contactado',
                    $gestion['resultado_tipificacion'] ?? '',
                    $gestion['observaciones'] ?? ''
                ]);
            }
            
            fclose($output);
            exit();
            
        } catch (Exception $e) {
            error_log("Error al generar reporte: " . $e->getMessage());
            echo "Error al generar reporte: " . $e->getMessage();
        }
    }
    
    /**
     * Generar reporte CSV de TMO (Tiempos de Operación)
     * @param string $fecha_inicio
     * @param string $fecha_fin
     * @return void
     */
    public function generarReporteTMO($fecha_inicio, $fecha_fin) {
        try {
            $conn = getDBConnection();
            
            // Query para obtener tiempos con gestiones y pausas
            $query = "SELECT 
                        t.fecha,
                        t.hora_inicio_sesion as hora_inicio,
                        t.hora_fin_sesion as hora_fin,
                        u.nombre_completo as asesor,
                        c.`TIPO DE IDENTIFICACION` as tipo_identificacion,
                        c.`IDENTIFICACION` as identificacion,
                        c.`NOMBRE CONTRATANTE` as nombre_cliente,
                        t.tiempo_total_sesion as tiempo_sesion_segundos,
                        t.tiempo_pausas as tiempo_pausas_segundos,
                        t.tiempo_activo as tiempo_activo_segundos,
                        t.tiempo_gestion as tiempo_gestion_segundos,
                        t.tipo_pausa,
                        t.estado,
                        CASE 
                            WHEN t.tipo_pausa = 'break' THEN 'Break'
                            WHEN t.tipo_pausa = 'almuerzo' THEN 'Almuerzo'
                            WHEN t.tipo_pausa = 'bano' THEN 'Baño'
                            WHEN t.tipo_pausa = 'mantenimiento' THEN 'Mantenimiento'
                            ELSE ''
                        END as tipo_pausa_texto,
                        SEC_TO_TIME(t.tiempo_total_sesion) as tiempo_sesion_formato,
                        SEC_TO_TIME(t.tiempo_pausas) as tiempo_pausas_formato,
                        SEC_TO_TIME(t.tiempo_activo) as tiempo_activo_formato,
                        SEC_TO_TIME(t.tiempo_gestion) as tiempo_gestion_formato,
                        t.hora_inicio_gestion,
                        t.hora_fin_gestion
                    FROM tiempos t
                    INNER JOIN usuarios u ON t.asesor_cedula = u.cedula
                    LEFT JOIN clientes c ON t.cliente_id = c.id
                    WHERE DATE(t.fecha) BETWEEN ? AND ?
                    ORDER BY t.fecha DESC, t.hora_inicio_sesion DESC";
            
            $stmt = $conn->prepare($query);
            $stmt->execute([$fecha_inicio, $fecha_fin]);
            $tiempos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Generar nombre del archivo
            $nombre_archivo = 'reporte_tmo_' . date('Y-m-d_His') . '.csv';
            
            // Configurar headers para descarga
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $nombre_archivo . '"');
            header('Pragma: no-cache');
            header('Expires: 0');
            
            // Abrir salida para CSV
            $output = fopen('php://output', 'w');
            
            // Agregar BOM para Excel
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Encabezados del CSV
            $encabezados = [
                'Fecha',
                'Hora Inicio Sesión',
                'Hora Fin Sesión',
                'Asesor',
                'Tipo de Documento',
                'Número de Documento',
                'Nombre del Cliente',
                'Tiempo Sesión (seg)',
                'Tiempo Sesión',
                'Tiempo Pausas (seg)',
                'Tiempo Pausas',
                'Tiempo Activo (seg)',
                'Tiempo Activo',
                'Tiempo Gestión (seg)',
                'Tiempo Gestión',
                'Tipo de Pausa',
                'Estado Sesión',
                'Hora Inicio Gestión',
                'Hora Fin Gestión'
            ];
            fputcsv($output, $encabezados);
            
            // Datos
            foreach ($tiempos as $tiempo) {
                fputcsv($output, [
                    $tiempo['fecha'] ?? '',
                    $tiempo['hora_inicio'] ?? '',
                    $tiempo['hora_fin'] ?? '',
                    $tiempo['asesor'] ?? '',
                    $tiempo['tipo_identificacion'] ?? '',
                    $tiempo['identificacion'] ?? '',
                    $tiempo['nombre_cliente'] ?? '',
                    $tiempo['tiempo_sesion_segundos'] ?? 0,
                    $tiempo['tiempo_sesion_formato'] ?? '00:00:00',
                    $tiempo['tiempo_pausas_segundos'] ?? 0,
                    $tiempo['tiempo_pausas_formato'] ?? '00:00:00',
                    $tiempo['tiempo_activo_segundos'] ?? 0,
                    $tiempo['tiempo_activo_formato'] ?? '00:00:00',
                    $tiempo['tiempo_gestion_segundos'] ?? 0,
                    $tiempo['tiempo_gestion_formato'] ?? '00:00:00',
                    $tiempo['tipo_pausa_texto'] ?? '',
                    $tiempo['estado'] ?? '',
                    $tiempo['hora_inicio_gestion'] ?? '',
                    $tiempo['hora_fin_gestion'] ?? ''
                ]);
            }
            
            fclose($output);
            exit();
            
        } catch (Exception $e) {
            error_log("Error al generar reporte TMO: " . $e->getMessage());
            echo "Error al generar reporte TMO: " . $e->getMessage();
        }
    }
}
?>
