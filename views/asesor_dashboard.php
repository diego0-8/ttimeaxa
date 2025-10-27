<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Asesor - <?php echo APP_NAME; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/admin-dashboard.css">
    <link rel="stylesheet" href="assets/css/coordinador-dashboard.css">
    <style>
        /* Estilos para la barra de búsqueda desplegable */
        .search-bar {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .search-input-group {
            display: flex;
            gap: 8px;
            align-items: center;
        }
        
        .search-input-group input {
            flex: 1;
            padding: 10px 15px;
            border: 1px solid #ced4da;
            border-radius: 6px;
            font-size: 14px;
            outline: none;
            transition: border-color 0.3s ease;
        }
        
        .search-input-group input:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 2px rgba(0,123,255,0.25);
        }
        
        .search-btn, .clear-btn {
            padding: 10px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .search-btn {
            background: #007bff;
            color: white;
        }
        
        .search-btn:hover {
            background: #0056b3;
        }
        
        .clear-btn {
            background: #6c757d;
            color: white;
        }
        
        .clear-btn:hover {
            background: #545b62;
        }
        
        .search-results-quick {
            max-height: 300px;
            overflow-y: auto;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            background: white;
        }
        
        .search-result-item {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        
        .search-result-item:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
            transform: translateY(-2px);
        }
        
        .search-result-content {
            flex: 1;
            margin-bottom: 12px;
        }
        
        .search-result-actions {
            display: flex;
            justify-content: center;
            margin-top: 10px;
        }
        
        .btn-gestionar-search {
            padding: 10px 20px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            width: 100%;
            justify-content: center;
        }
        
        .btn-gestionar-search:hover {
            background: #0056b3;
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0,123,255,0.3);
        }
        
        .btn-gestionar-search i {
            font-size: 14px;
        }
        
        .search-result-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            font-size: 16px;
        }
        
        .search-result-details {
            font-size: 13px;
            color: #666;
            line-height: 1.6;
        }
        
        .no-search-results {
            padding: 20px;
            text-align: center;
            color: #666;
            font-style: italic;
        }
        
        /* Estilos para la barra de búsqueda de clientes */
        .clientes-search-bar {
            margin: 15px 0;
            padding: 15px;
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .clientes-search-bar .search-input-group {
            display: flex;
            gap: 8px;
            align-items: center;
        }
        
        .clientes-search-bar .search-input-group input {
            flex: 1;
            padding: 12px 15px;
            border: 1px solid #ced4da;
            border-radius: 6px;
            font-size: 14px;
            outline: none;
            transition: border-color 0.3s ease;
        }
        
        .clientes-search-bar .search-input-group input:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 2px rgba(0,123,255,0.25);
        }
        
        .clientes-search-bar .search-btn, 
        .clientes-search-bar .clear-btn {
            padding: 12px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        
        .clientes-search-bar .search-btn {
            background: #28a745;
            color: white;
        }
        
        .clientes-search-bar .search-btn:hover {
            background: #218838;
        }
        
        .clientes-search-bar .clear-btn {
            background: #6c757d;
            color: white;
        }
        
        .clientes-search-bar .clear-btn:hover {
            background: #545b62;
        }
        
        /* Estilos para los botones de acción de la tabla */
        .action-buttons {
            display: flex;
            gap: 8px;
            justify-content: center;
            align-items: center;
        }
        
        .btn-action {
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-manage {
            background: #007bff;
            color: white;
        }
        
        .btn-manage:hover {
            background: #0056b3;
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0,123,255,0.3);
        }
        
        .btn-history {
            background: #6c757d;
            color: white;
        }
        
        .btn-history:hover {
            background: #545b62;
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(108,117,125,0.3);
        }
        
        /* Estilos para la información del cliente */
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .user-details strong {
            display: block;
            color: #333;
            font-size: 14px;
            margin-bottom: 2px;
        }
        
        .user-details small {
            color: #666;
            font-size: 11px;
        }
        
        .phone-number {
            color: #007bff;
            font-weight: 500;
            font-size: 14px;
        }
    </style>
</head>
<body data-user-id="<?php echo $_SESSION['usuario_id'] ?? ''; ?>">

    <?php 
    // Incluir navbar compartido
    $action = 'asesor_dashboard';
    include 'views/Navbar.php'; 
    ?>

    <div class="main-container">
        <?php 
        // Incluir header compartido
        include 'views/Header.php'; 
        ?>

        <!-- Sección Principal del Dashboard -->
        <section class="current-call-section">
            <div class="call-details">
                <h3>ESTADÍSTICAS DEL ASESOR</h3>
                <p class="call-info">Sistema <?php echo APP_NAME; ?></p>
                <p class="call-info">Gestión de Clientes</p>
                <small>Resumen de Actividad</small>
                <div class="media-controls">
                    <button class="media-button" onclick="toggleBusqueda()">
                        <i class="fas fa-search"></i> Buscar Cliente
                    </button>
                    <button class="media-button" onclick="openModal('nueva-gestion')">
                        <i class="fas fa-plus"></i> Nueva Gestión
                    </button>
                </div>
                
                <!-- Barra de búsqueda desplegable -->
                <div class="search-bar" id="search-bar" style="display: none; margin-top: 15px;">
                    <div class="search-input-group">
                        <input type="text" id="search-input" placeholder="Buscar por cédula o teléfono..." 
                               onkeyup="buscarClienteRapido(this.value)">
                        <button class="search-btn" onclick="ejecutarBusqueda()">
                            <i class="fas fa-search"></i>
                        </button>
                        <button class="clear-btn" onclick="limpiarBusqueda()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <!-- Resultados de búsqueda rápida -->
                    <div class="search-results-quick" id="search-results-quick" style="margin-top: 10px;"></div>
                </div>
                
                <!-- Bases de Clientes Disponibles -->
                <div class="bases-acceso" style="margin-top: 20px;">
                    <h4 style="margin-bottom: 10px; color: #007bff; font-size: 14px;">
                        <i class="fas fa-database"></i> Bases de Clientes Disponibles
                    </h4>
                    <div id="bases-lista" style="display: flex; flex-direction: column; gap: 8px;">
                        <div class="base-item" style="padding: 10px; background: #f8f9fa; border-left: 3px solid #28a745; border-radius: 4px;">
                            <span style="font-weight: 600; color: #333;">
                                <i class="fas fa-check-circle" style="color: #28a745;"></i> Cargando bases...
                            </span>
                        </div>
                    </div>
                </div>
                
            </div>
            
            <div class="call-main-view">
                <div class="client-info">
                    <i class="fas fa-user-tie"></i>
                    <div>
                        <span class="client-name">Panel de Asesor</span>
                        <span class="client-company"><?php echo APP_NAME; ?> - Gestión de Clientes</span>
                    </div>
                </div>

                <div class="main-tabs">
                    <span class="active" onclick="cambiarTab('estadisticas')">ESTADÍSTICAS</span>
                    <span onclick="cambiarTab('clientes')">CLIENTES</span>
                    <span onclick="cambiarTab('filtros')">FILTROS</span>
                </div>
                
                <div class="content-sections">
                    <!-- PESTAÑA 1: ESTADÍSTICAS -->
                    <div class="tab-content active" id="tab-estadisticas">
                        <div class="left-content">
                            <!-- Widgets de Estadísticas -->
                            <h4 class="section-title">Resumen Personal</h4>
                            <div class="form-section">
                                <div class="input-group">
                                    <label>Clientes Asignados</label>
                                    <input type="text" value="<?php echo $estadisticas['clientes_asignados'] ?? 0; ?>" readonly>
                                </div>
                                <div class="input-group">
                                    <label>Clientes Gestionados</label>
                                    <input type="text" value="<?php echo $estadisticas['clientes_gestionados'] ?? 0; ?>" readonly>
                                </div>
                                <div class="input-group">
                                    <label>Clientes Pendientes</label>
                                    <input type="text" value="<?php echo $estadisticas['clientes_pendientes'] ?? 0; ?>" readonly>
                                </div>
                                <div class="input-group">
                                    <label>Tareas Completadas</label>
                                    <input type="text" value="<?php echo $estadisticas['tareas_completadas'] ?? 0; ?>" readonly>
                                </div>
                            </div>
                            
                            <!-- Segunda fila de estadísticas -->
                            <div class="form-section">
                                <div class="input-group">
                                    <label>Llamadas Realizadas</label>
                                    <input type="text" value="<?php echo $estadisticas['llamadas_realizadas'] ?? 0; ?>" readonly>
                                </div>
                                <div class="input-group">
                                    <label>Contactos Exitosos</label>
                                    <input type="text" value="<?php echo $estadisticas['contactos_exitosos'] ?? 0; ?>" readonly>
                                </div>
                                <div class="input-group">
                                    <label>Promesas de Pago</label>
                                    <input type="text" value="<?php echo $estadisticas['promesas_pago'] ?? 0; ?>" readonly>
                                </div>
                                <div class="input-group">
                                    <label>Eficiencia (%)</label>
                                    <input type="text" value="<?php 
                                        $asignados = $estadisticas['clientes_asignados'] ?? 0;
                                        $gestionados = $estadisticas['clientes_gestionados'] ?? 0;
                                        echo ($asignados > 0) ? round(($gestionados / $asignados) * 100, 1) : 0;
                                    ?>%" readonly>
                                </div>
                            </div>

                            <!-- Tercera fila de estadísticas -->
                            <div class="form-section">
                                <div class="input-group">
                                    <label>Valor Recuperado</label>
                                    <input type="text" value="$<?php echo number_format($estadisticas['valor_recuperado'] ?? 0, 0, ',', '.'); ?>" readonly>
                                </div>
                                <div class="input-group">
                                    <label>Meta Mensual</label>
                                    <input type="text" value="$<?php echo number_format($estadisticas['meta_mensual'] ?? 0, 0, ',', '.'); ?>" readonly>
                                </div>
                                <div class="input-group">
                                    <label>Cumplimiento (%)</label>
                                    <input type="text" value="<?php 
                                        $meta = $estadisticas['meta_mensual'] ?? 0;
                                        $recuperado = $estadisticas['valor_recuperado'] ?? 0;
                                        echo ($meta > 0) ? round(($recuperado / $meta) * 100, 1) : 0;
                                    ?>%" readonly>
                                </div>
                                <div class="input-group">
                                    <label>Promedio por Cliente</label>
                                    <input type="text" value="$<?php 
                                        $gestionados = $estadisticas['clientes_gestionados'] ?? 0;
                                        $recuperado = $estadisticas['valor_recuperado'] ?? 0;
                                        echo ($gestionados > 0) ? number_format($recuperado / $gestionados, 0, ',', '.') : 0;
                                    ?>" readonly>
                                </div>
                            </div>

                            <!-- Porcentajes de Rendimiento -->
                            <h4>Rendimiento Personal</h4>
                            <div class="form-section">
                                <div class="input-group">
                                    <label>Contactabilidad (%)</label>
                                    <input type="text" value="<?php 
                                        $llamadas = $estadisticas['llamadas_realizadas'] ?? 0;
                                        $contactos = $estadisticas['contactos_exitosos'] ?? 0;
                                        echo ($llamadas > 0) ? round(($contactos / $llamadas) * 100, 1) : 0;
                                    ?>%" readonly>
                                </div>
                                <div class="input-group">
                                    <label>Efectividad (%)</label>
                                    <input type="text" value="<?php 
                                        $contactos = $estadisticas['contactos_exitosos'] ?? 0;
                                        $promesas = $estadisticas['promesas_pago'] ?? 0;
                                        echo ($contactos > 0) ? round(($promesas / $contactos) * 100, 1) : 0;
                                    ?>%" readonly>
                                </div>
                                <div class="input-group">
                                    <label>Productividad (%)</label>
                                    <input type="text" value="<?php 
                                        $asignados = $estadisticas['clientes_asignados'] ?? 0;
                                        $gestionados = $estadisticas['clientes_gestionados'] ?? 0;
                                        echo ($asignados > 0) ? round(($gestionados / $asignados) * 100, 1) : 0;
                                    ?>%" readonly>
                                </div>
                                <div class="input-group">
                                    <label>Puntualidad (%)</label>
                                    <input type="text" value="<?php echo $estadisticas['puntualidad'] ?? 0; ?>%" readonly>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- PESTAÑA 2: CLIENTES -->
                    <div class="tab-content" id="tab-clientes">
                        <div class="left-content">
                            <div class="clientes-header">
                                <h4 class="section-title">Lista de Clientes</h4>
                                
                                <!-- Barra de búsqueda específica para la lista de clientes -->
                                <div class="clientes-search-bar">
                                    <div class="search-input-group">
                                        <input type="text" id="clientes-search-input" placeholder="Buscar por nombre, cédula o teléfono..." 
                                               onkeyup="buscarEnListaClientes(this.value)">
                                        <button class="search-btn" onclick="ejecutarBusquedaClientes()">
                                            <i class="fas fa-search"></i>
                                        </button>
                                        <button class="clear-btn" onclick="limpiarBusquedaClientes()">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Tabla de clientes -->
                            <div class="clientes-table-container">
                                <div class="table-responsive">
                                    <table class="clientes-table">
                                        <thead>
                                            <tr>
                                                <th>Cliente</th>
                                                <th>Teléfono</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (isset($clientes) && !empty($clientes) && is_array($clientes)): ?>
                                                <?php foreach ($clientes as $cliente): ?>
                                                    <tr data-cliente-id="<?php echo $cliente['ID_CLIENTE']; ?>">
                                                        <td>
                                                            <div class="user-info">
                                                                <div class="user-details">
                                                                    <strong><?php echo htmlspecialchars($cliente['NOMBRE CONTRATANTE']); ?></strong>
                                                                    <small>ID: <?php echo $cliente['ID_CLIENTE']; ?> | Cédula: <?php echo $cliente['IDENTIFICACION']; ?></small>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <span class="phone-number"><?php echo $cliente['TEL 1']; ?></span>
                                                        </td>
                                                        <td>
                                                            <div class="action-buttons">
                                                                <button class="btn-action btn-manage" onclick="gestionarCliente('<?php echo $cliente['ID_CLIENTE']; ?>')" title="Gestionar Cliente">
                                                                    <i class="fas fa-edit"></i> Gestionar
                                                                </button>
                                                                <button class="btn-action btn-history" onclick="verHistorialCliente('<?php echo $cliente['ID_CLIENTE']; ?>')" title="Ver Historial">
                                                                    <i class="fas fa-history"></i> Historial
                                                                </button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="3" class="no-data">
                                                        <i class="fas fa-users"></i>
                                                        <p>No hay clientes asignados</p>
                                                        <small>Contacte al coordinador para obtener acceso a clientes</small>
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>


                    <!-- PESTAÑA 3: FILTROS -->
                    <div class="tab-content" id="tab-filtros">
                        <div class="left-content">
                            <h4 class="section-title">Filtros y Búsqueda</h4>
                            <div class="form-section">
                                <div class="input-group">
                                    <label>Buscar Cliente</label>
                                    <input type="text" id="search-cliente-filtros" placeholder="Nombre, cédula o teléfono...">
                                </div>
                                <div class="input-group">
                                    <label>Estado</label>
                                    <select id="filter-estado">
                                        <option value="">Todos los estados</option>
                                        <option value="activo">Activo</option>
                                        <option value="inactivo">Inactivo</option>
                                        <option value="pendiente">Pendiente</option>
                                    </select>
                                </div>
                                <div class="input-group">
                                    <label>Rango de Deuda</label>
                                    <select id="filter-deuda">
                                        <option value="">Todos los rangos</option>
                                        <option value="0-100000">$0 - $100,000</option>
                                        <option value="100000-500000">$100,000 - $500,000</option>
                                        <option value="500000-1000000">$500,000 - $1,000,000</option>
                                        <option value="1000000+">Más de $1,000,000</option>
                                    </select>
                                </div>
                                <div class="input-group">
                                    <label>Ordenar por</label>
                                    <select id="sort-by">
                                        <option value="nombre">Nombre</option>
                                        <option value="deuda">Valor Deuda</option>
                                        <option value="estado">Estado</option>
                                        <option value="fecha">Última Gestión</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-section">
                                <button class="btn btn-primary" onclick="aplicarFiltros()">
                                    <i class="fas fa-search"></i> Aplicar Filtros
                                </button>
                                <button class="btn btn-secondary" onclick="limpiarFiltros()">
                                    <i class="fas fa-times"></i> Limpiar Filtros
                                </button>
                            </div>
                        </div>
                    </div>
                    
                </div>
            </div>
        </section>
    </div>

    <!-- Modal de Tiempo de Sesión -->
    <div id="modal-tiempo-sesion" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; justify-content: center; align-items: center;">
        <div style="background: white; padding: 30px; border-radius: 15px; min-width: 400px; box-shadow: 0 10px 40px rgba(0,0,0,0.3);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3 style="margin: 0; color: #007bff;">
                    <i class="fas fa-clock"></i> Tiempo de Sesión
                </h3>
                <button onclick="toggleTiempoModal()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #666;">&times;</button>
            </div>
            
            <div style="display: flex; flex-direction: column; gap: 15px;">
                <div style="background: #f8f9fa; padding: 15px; border-radius: 8px;">
                    <span style="display: block; margin-bottom: 5px; color: #666; font-size: 13px;">Hora Actual</span>
                    <span id="reloj-activo" style="font-size: 20px; font-weight: 700; color: #007bff;">--:-- --</span>
                </div>
                
                <div style="background: #f8f9fa; padding: 15px; border-radius: 8px;">
                    <span style="display: block; margin-bottom: 5px; color: #666; font-size: 13px;">Tiempo de Sesión</span>
                    <span id="tiempo-sesion" style="font-size: 20px; font-weight: 700; color: #28a745;">00:00:00</span>
                </div>
                
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <button id="btn-pausa" onclick="iniciarPausaBreak()" style="padding: 12px; background: #ffc107; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px;">
                        <i class="fas fa-coffee"></i> Break (30 min)
                    </button>
                    <button id="btn-almuerzo" onclick="iniciarPausaAlmuerzo()" style="padding: 12px; background: #fd7e14; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px;">
                        <i class="fas fa-utensils"></i> Almuerzo (1 hr)
                    </button>
                    <button id="btn-bano" onclick="iniciarPausaBano()" style="padding: 12px; background: #17a2b8; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px;">
                        <i class="fas fa-toilet"></i> Baño (15 min)
                    </button>
                    <button id="btn-mantenimiento" onclick="iniciarPausaMantenimiento()" style="padding: 12px; background: #6c757d; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 14px;">
                        <i class="fas fa-tools"></i> Mantenimiento (20 min)
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal de Pausa (cuando está en pausa) -->
    <div id="modal-pausa" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 10001; justify-content: center; align-items: center;">
        <div style="background: white; padding: 30px; border-radius: 15px; text-align: center; max-width: 400px;">
            <i class="fas fa-clock" style="font-size: 48px; color: #ffc107; margin-bottom: 20px;"></i>
            <h3 style="margin: 0 0 10px 0; color: #333;">En Pausa</h3>
            <p style="margin: 0 0 20px 0; color: #666;" id="tipo-pausa-texto">Break de 30 minutos</p>
            <div style="font-size: 32px; font-weight: 700; color: #007bff; margin-bottom: 20px;">
                <span class="tiempo-pausa">30:00</span>
            </div>
            <button onclick="finalizarPausa()" class="btn btn-primary" style="padding: 12px 24px; background: #28a745; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600;">
                <i class="fas fa-play"></i> Continuar Trabajo
            </button>
        </div>
    </div>

    <script src="assets/js/asesor-dashboard.js"></script>
    <script src="assets/js/asesor-clientes.js"></script>
    <script src="assets/js/asesor-tiempos.js"></script>
    <script src="assets/js/hybrid-updater.js"></script>
    
    <script>
        // Función para abrir/cerrar modal de tiempo
        function toggleTiempoModal() {
            const modalTiempo = document.getElementById('modal-tiempo-sesion');
            const modalPausa = document.getElementById('modal-pausa');
            
            // Si está en pausa, mostrar el modal de pausa en vez del de tiempo
            if (window.asesorTiemposGlobal && window.asesorTiemposGlobal.estaPausado) {
                if (modalPausa) {
                    modalPausa.style.display = 'flex';
                }
                // No abrir el modal de tiempo si está en pausa
                return;
            }
            
            // Si no está en pausa, mostrar el modal de tiempo normal
            if (modalTiempo) {
                modalTiempo.style.display = modalTiempo.style.display === 'none' ? 'flex' : 'none';
            }
        }
        
        // Funciones globales para los botones de pausa
        function iniciarPausaBreak() {
            if (window.asesorTiempos) {
                window.asesorTiempos.iniciarPausa('break');
            }
        }
        
        function iniciarPausaAlmuerzo() {
            if (window.asesorTiempos) {
                window.asesorTiempos.iniciarPausa('almuerzo');
            }
        }
        
        function finalizarPausa() {
            if (window.asesorTiempos) {
                window.asesorTiempos.finalizarPausa();
            }
        }
        
        function iniciarPausaBano() {
            if (window.asesorTiempos) {
                window.asesorTiempos.iniciarPausa('bano');
            }
        }
        
        function iniciarPausaMantenimiento() {
            if (window.asesorTiempos) {
                window.asesorTiempos.iniciarPausa('mantenimiento');
            }
        }
    </script>

</body>
</html>
