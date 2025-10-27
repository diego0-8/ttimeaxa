<?php
require_once 'config.php';

class Asignacion {
    private $conn;
    private $table_name = "asignaciones";

    public function __construct() {
        $this->conn = getDBConnection();
    }

    /**
     * Crear una nueva asignación de asesor a coordinador
     * @param string $asesor_cedula
     * @param string $coordinador_cedula
     * @param string $creado_por
     * @param string $notas
     * @return array
     */
    public function crear($asesor_cedula, $coordinador_cedula, $creado_por, $notas = '') {
        try {
            // Verificar que el asesor existe y es de rol 'asesor'
            $stmt = $this->conn->prepare("SELECT cedula FROM usuarios WHERE cedula = ? AND rol = 'asesor' AND estado = 'activo'");
            $stmt->execute([$asesor_cedula]);
            if ($stmt->rowCount() == 0) {
                return ['success' => false, 'message' => 'El asesor no existe o no está activo'];
            }

            // Verificar que el coordinador existe y es de rol 'coordinador'
            $stmt = $this->conn->prepare("SELECT cedula FROM usuarios WHERE cedula = ? AND rol = 'coordinador' AND estado = 'activo'");
            $stmt->execute([$coordinador_cedula]);
            if ($stmt->rowCount() == 0) {
                return ['success' => false, 'message' => 'El coordinador no existe o no está activo'];
            }

            // Verificar que el asesor no tenga una asignación activa
            $stmt = $this->conn->prepare("SELECT id FROM asignaciones WHERE asesor_cedula = ? AND estado = 'activa'");
            $stmt->execute([$asesor_cedula]);
            if ($stmt->rowCount() > 0) {
                return ['success' => false, 'message' => 'El asesor ya tiene una asignación activa'];
            }

            // Crear la asignación
            $query = "INSERT INTO " . $this->table_name . " 
                     (asesor_cedula, coordinador_cedula, creado_por, notas) 
                     VALUES (?, ?, ?, ?)";
            
            $stmt = $this->conn->prepare($query);
            $result = $stmt->execute([$asesor_cedula, $coordinador_cedula, $creado_por, $notas]);

            if ($result) {
                return ['success' => true, 'message' => 'Asignación creada exitosamente'];
            } else {
                return ['success' => false, 'message' => 'Error al crear la asignación'];
            }

        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error de base de datos: ' . $e->getMessage()];
        }
    }

    /**
     * Obtener todas las asignaciones con información de usuarios
     * @return array
     */
    public function obtenerTodas() {
        try {
            // Obtener las últimas asignaciones únicas de cada asesor-coordinador
            $query = "SELECT aa.id,
                            aa.asesor_cedula,
                            aa.coordinador_cedula,
                            aa.estado,
                            aa.fecha_asignacion,
                            aa.created_at,
                            aa.updated_at,
                            ua.nombre_completo as asesor_nombre,
                            uc.nombre_completo as coordinador_nombre,
                            'Sistema' as creador_nombre
                     FROM asignaciones_asesores aa
                     INNER JOIN usuarios ua ON CAST(aa.asesor_cedula AS CHAR) = CAST(ua.cedula AS CHAR)
                     INNER JOIN usuarios uc ON CAST(aa.coordinador_cedula AS CHAR) = CAST(uc.cedula AS CHAR)
                     WHERE ua.rol = 'asesor'
                     AND uc.rol = 'coordinador'
                     AND (
                         aa.id IN (
                             SELECT MAX(aa2.id)
                             FROM asignaciones_asesores aa2
                             WHERE CAST(aa2.asesor_cedula AS CHAR) = CAST(aa.asesor_cedula AS CHAR)
                             AND CAST(aa2.coordinador_cedula AS CHAR) = CAST(aa.coordinador_cedula AS CHAR)
                             GROUP BY aa2.asesor_cedula, aa2.coordinador_cedula
                         )
                     )
                     ORDER BY aa.fecha_asignacion DESC";

            $stmt = $this->conn->prepare($query);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error al obtener todas las asignaciones: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener asignaciones activas
     * @return array
     */
    public function obtenerActivas() {
        try {
            $query = "SELECT a.*, 
                            ua.nombre_completo as asesor_nombre,
                            uc.nombre_completo as coordinador_nombre
                     FROM " . $this->table_name . " a
                     LEFT JOIN usuarios ua ON a.asesor_cedula = ua.cedula
                     LEFT JOIN usuarios uc ON a.coordinador_cedula = uc.cedula
                     WHERE a.estado = 'activa'
                     ORDER BY a.fecha_creacion DESC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Obtener asesores sin asignación
     * @return array
     */
    public function obtenerAsesoresSinAsignacion() {
        try {
            // Obtener asesores que NO tienen una asignación activa en asignaciones_asesores
            $query = "SELECT DISTINCT u.cedula, u.nombre_completo, u.usuario
                     FROM usuarios u
                     LEFT JOIN asignaciones_asesores aa ON CAST(u.cedula AS CHAR) = CAST(aa.asesor_cedula AS CHAR) AND aa.estado != 'completada'
                     WHERE u.rol = 'asesor' 
                     AND u.estado = 'activo'
                     AND aa.id IS NULL
                     ORDER BY u.nombre_completo";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error al obtener asesores sin asignación: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener coordinadores disponibles
     * @return array
     */
    public function obtenerCoordinadores() {
        try {
            $query = "SELECT cedula, nombre_completo, usuario
                     FROM usuarios 
                     WHERE rol = 'coordinador' 
                     AND estado = 'activo'
                     ORDER BY nombre_completo";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Desactivar una asignación
     * @param int $id
     * @param string $usuario_cedula
     * @return array
     */
    public function desactivar($id, $usuario_cedula) {
        try {
            $query = "UPDATE " . $this->table_name . " 
                     SET estado = 'inactiva', 
                         fecha_actualizacion = CURRENT_TIMESTAMP
                     WHERE id = ?";
            
            $stmt = $this->conn->prepare($query);
            $result = $stmt->execute([$id]);

            if ($result) {
                return ['success' => true, 'message' => 'Asignación desactivada exitosamente'];
            } else {
                return ['success' => false, 'message' => 'Error al desactivar la asignación'];
            }

        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Error de base de datos: ' . $e->getMessage()];
        }
    }

    /**
     * Obtener asesores asignados a un coordinador específico
     * @param string $coordinador_cedula
     * @return array
     */
    public function obtenerAsesoresPorCoordinador($coordinador_cedula) {
        try {
            // Obtener asesores asignados al coordinador desde asignaciones_asesores
            // Usamos MAX para obtener solo un registro por asesor (más reciente)
            $query = "SELECT u.cedula, u.nombre_completo, u.usuario, u.estado, 
                            u.fecha_actualizacion as ultima_actividad,
                            MAX(aa.fecha_asignacion) as fecha_asignacion, 
                            MAX(aa.estado) as asignacion_estado
                     FROM usuarios u
                     INNER JOIN asignaciones_asesores aa ON CAST(aa.asesor_cedula AS CHAR) = CAST(u.cedula AS CHAR)
                     WHERE CAST(aa.coordinador_cedula AS CHAR) = CAST(? AS CHAR)
                     AND u.rol = 'asesor'
                     GROUP BY u.cedula, u.nombre_completo, u.usuario, u.estado, u.fecha_actualizacion
                     ORDER BY u.nombre_completo";
            
            $stmt = $this->conn->prepare($query);
            $stmt->execute([$coordinador_cedula]);
            
            $asesores = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Obtener datos reales de clientes asignados por asesor
            foreach ($asesores as &$asesor) {
                // Contar clientes asignados basado en asignaciones_base
                $query_clientes = "SELECT COUNT(DISTINCT c.id) as total_clientes 
                                 FROM asignaciones_base ab
                                 INNER JOIN clientes c ON c.base_id = ab.base_id
                                 WHERE ab.asesor_cedula = ? AND ab.estado = 'activa'";
                $stmt_clientes = $this->conn->prepare($query_clientes);
                $stmt_clientes->execute([$asesor['cedula']]);
                $result_clientes = $stmt_clientes->fetch(PDO::FETCH_ASSOC);
                
                $asesor['clientes_asignados'] = $result_clientes['total_clientes'] ?? 0;
                
                // Contar clientes gestionados (clientes con gestiones registradas)
                $query_gestionados = "SELECT COUNT(DISTINCT cliente_id) as total 
                                     FROM gestiones 
                                     WHERE asesor_cedula = ?";
                $stmt_gestionados = $this->conn->prepare($query_gestionados);
                $stmt_gestionados->execute([$asesor['cedula']]);
                $result_gestionados = $stmt_gestionados->fetch(PDO::FETCH_ASSOC);
                
                $asesor['clientes_gestionados'] = $result_gestionados['total'] ?? 0;
            }
            
            return $asesores;
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Obtener estadísticas de asignaciones
     * @return array
     */
    public function obtenerEstadisticas() {
        try {
            $stats = [];

            // Total de asignaciones activas (desde asignaciones_asesores)
            $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM asignaciones_asesores WHERE estado != 'completada'");
            $stmt->execute();
            $stats['asignaciones_activas'] = $stmt->fetchColumn();

            // Total de asesores asignados (únicos desde asignaciones_asesores)
            $stmt = $this->conn->prepare("SELECT COUNT(DISTINCT asesor_cedula) as total FROM asignaciones_asesores WHERE estado != 'completada'");
            $stmt->execute();
            $stats['asesores_asignados'] = $stmt->fetchColumn();

            // Total de asesores sin asignar (diferencia entre total y asignados)
            $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM usuarios WHERE rol = 'asesor' AND estado = 'activo'");
            $stmt->execute();
            $total_asesores = $stmt->fetchColumn();
            
            $stmt = $this->conn->prepare("SELECT COUNT(DISTINCT asesor_cedula) as total FROM asignaciones_asesores WHERE estado != 'completada'");
            $stmt->execute();
            $asesores_asignados = $stmt->fetchColumn();
            
            $stats['asesores_sin_asignar'] = max(0, $total_asesores - $asesores_asignados);

            // Total de coordinadores con asesores asignados
            $stmt = $this->conn->prepare("SELECT COUNT(DISTINCT coordinador_cedula) as total FROM asignaciones_asesores WHERE estado != 'completada'");
            $stmt->execute();
            $stats['coordinadores_con_asesores'] = $stmt->fetchColumn();

            return $stats;

        } catch (PDOException $e) {
            error_log("Error al obtener estadísticas de asignaciones: " . $e->getMessage());
            return [
                'asignaciones_activas' => 0,
                'asesores_asignados' => 0,
                'asesores_sin_asignar' => 0,
                'coordinadores_con_asesores' => 0
            ];
        }
    }

    /**
     * Eliminar una asignación por ID
     * @param int $asignacion_id
     * @return bool
     */
    public function eliminar($asignacion_id) {
        try {
            $query = "DELETE FROM asignaciones WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            $resultado = $stmt->execute([$asignacion_id]);
            
            return $resultado && $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Error al eliminar asignación: " . $e->getMessage());
            return false;
        }
    }
}
?>
