<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionar Cliente - <?php echo APP_NAME; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/admin-dashboard.css">
    <link rel="stylesheet" href="assets/css/coordinador-dashboard.css">
    <link rel="stylesheet" href="assets/css/asesor_gestionar.css">
</head>
<body data-user-id="<?php echo $_SESSION['usuario_id'] ?? ''; ?>">

    <?php 
    // Incluir navbar compartido
    $action = 'asesor_gestionar';
    include 'views/Navbar.php'; 
    ?>

    <div class="gestion-container">

        <!-- Contenido principal en tres columnas -->
        <div class="gestion-content-tres-columnas">
            
            <!-- COLUMNA 1: INFORMACIÓN DEL CLIENTE Y CONTRATOS -->
            <div class="columna-uno">
                <!-- Información del Cliente -->
                <div class="seccion-info-cliente">
                    <h3><i class="fas fa-user"></i> Información del Cliente</h3>
                    <div class="cliente-detalles">
                        <h4 id="cliente-nombre-completo">Cargando...</h4>
                        <div class="cliente-datos-lista">
                            <div class="cliente-dato">
                                <span class="dato-label"><i class="fas fa-id-card"></i> Cédula:</span>
                                <span id="cliente-cedula">Cargando...</span>
                            </div>
                            <div class="cliente-dato">
                                <span class="dato-label"><i class="fas fa-envelope"></i> Email:</span>
                                <a href="#" id="cliente-email">Cargando...</a>
                            </div>
                            <div class="cliente-dato">
                                <span class="dato-label"><i class="fas fa-map-marker-alt"></i> Ciudad:</span>
                                <span id="cliente-ciudad">Cargando...</span>
                            </div>
                            <div class="cliente-dato">
                                <span class="dato-label"><i class="fas fa-phone"></i> Teléfono:</span>
                                <div class="telefonos-cliente" id="telefonos-cliente">
                                    <span>Cargando...</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contratos -->
                <div class="seccion-contratos">
                    <h3 id="contratos-titulo"><i class="fas fa-file-contract"></i> Contratos</h3>
                    <div class="contratos-container" id="contratos-container">
                        <div class="cargando-contratos">
                            <i class="fas fa-spinner fa-spin"></i>
                            <p>Cargando contratos...</p>
                        </div>
                    </div>
                </div>

                <!-- Botón agregar información -->
                <button class="btn-agregar-info">
                    <i class="fas fa-plus"></i> Agregar más información
                </button>

            </div>

            <!-- COLUMNA 2: ÁRBOL DE TIPIFICACIÓN -->
            <div class="columna-dos">
                <div class="seccion-tipificacion">
                    <h3><i class="fas fa-sitemap"></i> Perfilación del cliente</h3>
                    <div class="tipificacion-form">
                        <div class="form-group">
                            <label><i class="fas fa-phone-alt"></i> Canal de Contacto:</label>
                            <select id="canal-contacto">
                                <option value="">Selecciona una opción</option>
                                <option value="llamada">Llamada</option>
                                <option value="whatsapp">WhatsApp</option>
                                <option value="email">Correo Electrónico</option>
                                <option value="sms">SMS</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-file-contract"></i> Contrato a Gestionar:</label>
                            <select id="contrato-gestionar">
                                <option value="">Selecciona un contrato</option>
                                <!-- Los contratos se cargarán dinámicamente -->
                            </select>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-tag"></i> Nivel 1 - Tipo de Contacto:</label>
                            <select id="tipo-contacto-nivel1" required>
                                <option value="">Selecciona una opción</option>
                                <option value="1">1. CONTACTADO</option>
                                <option value="2">2. NO CONTACTADO</option>
                            </select>
                        </div>
                        <!-- Nivel 2 - Visible solo si hay selección en Nivel 1 -->
                        <div class="form-group" id="nivel2-container" style="display: none;">
                            <label><i class="fas fa-tag"></i> Nivel 2 - Clasificación:</label>
                            <select id="tipo-contacto-nivel2">
                                <option value="">Primero selecciona el Nivel 1</option>
                            </select>
                        </div>
                        <!-- Nivel 3 - Visible solo si hay selección en Nivel 2 -->
                        <div class="form-group" id="nivel3-container" style="display: none;">
                            <label><i class="fas fa-tag"></i> Nivel 3 - Detalle:</label>
                            <select id="tipo-contacto-nivel3">
                                <option value="">Primero selecciona el Nivel 2</option>
                            </select>
                        </div>
                        
                        <!-- Área para Staqueue -->
                        <div class="staqueue-section">
                            <div class="staqueue-banner">
                                <div class="staqueue-texto">
                                    <strong><i class="fas fa-phone-square"></i> Ingrese a Staqueue</strong>
                                    <p>Accede al sistema de marcado automático para realizar llamadas</p>
                                </div>
                                <a href="#" class="staqueue-link"><i class="fas fa-external-link-alt"></i> Dale aquí</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- COLUMNA 3: OBSERVACIONES Y CANALES -->
            <div class="columna-tres">
                <!-- Observaciones -->
                <div class="seccion-observaciones">
                    <h3><i class="fas fa-comment-dots"></i> Observaciones y Comentarios</h3>
                    <p class="instrucciones">Documente las interacciones y seguimientos pertinentes</p>
                    <div class="observaciones-detalladas">
                        <label>Observaciones Detalladas:</label>
                        <textarea id="observaciones-texto" rows="10" placeholder="Describe detalladamente el resultado de la gestión, acuerdos, próximos pasos, objeciones del cliente, etc."></textarea>
                    </div>
                </div>

                <!-- Canales de Comunicación -->
                <div class="seccion-canales">
                    <h3><i class="fas fa-broadcast-tower"></i> Canales de Comunicación Autorizados</h3>
                    <p class="instrucciones">Seleccione los canales autorizados por la empresa para futuras comunicaciones</p>
                    <div class="canales-lista">
                        <div class="canal-item">
                            <input type="checkbox" id="canal-llamada">
                            <label for="canal-llamada">
                                <i class="fas fa-phone"></i>
                                Llamada Telefónica
                            </label>
                        </div>
                        <div class="canal-item">
                            <input type="checkbox" id="canal-whatsapp">
                            <label for="canal-whatsapp">
                                <i class="fab fa-whatsapp"></i>
                                WhatsApp
                            </label>
                        </div>
                        <div class="canal-item">
                            <input type="checkbox" id="canal-email">
                            <label for="canal-email">
                                <i class="fas fa-envelope"></i>
                                Correo Electrónico
                            </label>
                        </div>
                        <div class="canal-item">
                            <input type="checkbox" id="canal-sms">
                            <label for="canal-sms">
                                <i class="fas fa-sms"></i>
                                SMS
                            </label>
                        </div>
                        <div class="canal-item">
                            <input type="checkbox" id="canal-correo">
                            <label for="canal-correo">
                                <i class="fas fa-mail-bulk"></i>
                                Correo Físico
                            </label>
                        </div>
                        <div class="canal-item">
                            <input type="checkbox" id="canal-mensajeria">
                            <label for="canal-mensajeria">
                                <i class="fas fa-comments"></i>
                                Mensajería por Aplicaciones
                            </label>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- Botones de acción principales -->
        <div class="action-buttons">
            <button class="btn-action btn-primary" onclick="guardarGestion()">
                <i class="fas fa-save"></i> Guardar Gestión
            </button>
            <button class="btn-action btn-secondary" onclick="volverTareas()">
                <i class="fas fa-tasks"></i> Volver a Tareas
            </button>
            <button class="btn-action btn-success" onclick="irDashboard()">
                <i class="fas fa-home"></i> Ir al Dashboard
            </button>
        </div>

        <!-- Historial de gestiones (ancho completo) -->
        <div class="seccion-historial-full">
            <h3><i class="fas fa-history"></i> Historial de Gestiones</h3>
            <div id="historial-container">
                <div class="historial-vacio">
                    <i class="fas fa-spinner fa-spin"></i>
                    <p>Cargando historial...</p>
                </div>
            </div>
        </div>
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

    <script src="assets/js/asesor-gestionar.js"></script>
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
