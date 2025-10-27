// ========================================
// GESTIÓN DE CLIENTES - ASESOR (DATOS REALES)
// ========================================

let clienteId = null;
let clienteData = null;
let inicioGestion = null; // Registro de inicio de gestión
let sesionIdGestion = null; // ID de sesión para esta gestión

// Inicializar la vista cuando se carga la página
document.addEventListener('DOMContentLoaded', function() {
    console.log('Asesor_gestionar.js: Inicializando vista de gestión');
    
    // Obtener ID del cliente desde la URL
    const urlParams = new URLSearchParams(window.location.search);
    clienteId = urlParams.get('cliente_id');
    
    if (!clienteId) {
        console.error('Asesor_gestionar.js: No se encontró ID del cliente');
        mostrarError('No se encontró el ID del cliente');
        return;
    }
    
    console.log('Asesor_gestionar.js: Cargando datos del cliente:', clienteId);
    
    // Registrar inicio de gestión del cliente
    iniciarGestionCliente();
    
    // Cargar datos del cliente
    cargarDatosCliente();
    
    // Cargar contratos
    cargarContratos();
    
    // Cargar historial
    cargarHistorial();
});

// ========================================
// CARGA DE DATOS REALES
// ========================================

function cargarDatosCliente() {
    console.log('Asesor_gestionar.js: Cargando datos del cliente:', clienteId);
    
    // Hacer petición AJAX para obtener datos reales
    fetch(`index.php?action=obtener_datos_cliente&cliente_id=${clienteId}`)
        .then(response => {
            console.log('Asesor_gestionar.js: Respuesta recibida:', response.status, response.statusText);
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            return response.json();
        })
        .then(data => {
            console.log('Asesor_gestionar.js: Datos recibidos:', data);
            
            if (data.success) {
                console.log('Asesor_gestionar.js: Datos del cliente obtenidos:', data.cliente);
                const datosCliente = data.cliente;
                
                // Validar que datosCliente existe y tiene las propiedades necesarias
                if (!datosCliente) {
                    throw new Error('Datos del cliente no válidos');
                }
                
                // Actualizar datos personales con validaciones
                document.getElementById('cliente-nombre-completo').textContent = datosCliente.nombre || 'N/A';
                document.getElementById('cliente-cedula').textContent = datosCliente.identificacion || 'N/A';
                document.getElementById('cliente-email').textContent = datosCliente.email || 'N/A';
                document.getElementById('cliente-email').href = datosCliente.email ? `mailto:${datosCliente.email}` : '#';
                document.getElementById('cliente-ciudad').textContent = datosCliente.ciudad || 'N/A';
                
                // Configurar teléfonos con validación
                configurarTelefonos(datosCliente);
                
                clienteData = datosCliente;
                console.log('Asesor_gestionar.js: Datos del cliente cargados exitosamente');
            } else {
                console.error('Asesor_gestionar.js: Error al cargar datos:', data.message);
                mostrarError('Error al cargar datos del cliente: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Asesor_gestionar.js: Error en la petición:', error);
            mostrarError('Error de conexión al cargar datos del cliente: ' + error.message);
        });
}

function cargarContratos() {
    console.log('Asesor_gestionar.js: Cargando contratos del cliente:', clienteId);
    
    // Hacer petición AJAX para obtener contratos reales
    fetch(`index.php?action=obtener_contratos_cliente&cliente_id=${clienteId}`)
        .then(response => {
            console.log('Asesor_gestionar.js: Respuesta de contratos recibida:', response.status, response.statusText);
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            return response.json();
        })
        .then(data => {
            console.log('Asesor_gestionar.js: Datos de contratos recibidos:', data);
            
            if (data.success) {
                console.log('Asesor_gestionar.js: Contratos obtenidos:', data.contratos);
                mostrarContratos(data.contratos);
            } else {
                console.error('Asesor_gestionar.js: Error al cargar contratos:', data.message);
                mostrarErrorContratos('Error al cargar contratos: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Asesor_gestionar.js: Error en la petición de contratos:', error);
            mostrarErrorContratos('Error de conexión al cargar contratos: ' + error.message);
        });
}

function mostrarContratos(contratos) {
    const container = document.getElementById('contratos-container');
    const titulo = document.getElementById('contratos-titulo');
    
    // Validar que los elementos existen
    if (!container) {
        console.error('Asesor_gestionar.js: No se encontró el contenedor de contratos');
        return;
    }
    
    if (!titulo) {
        console.error('Asesor_gestionar.js: No se encontró el título de contratos');
        return;
    }
    
    if (contratos.length === 0) {
        titulo.textContent = 'Contratos (0)';
        container.innerHTML = `
            <div class="sin-contratos">
                <i class="fas fa-file-contract"></i>
                <p>No hay contratos registrados para este cliente</p>
            </div>
        `;
        return;
    }
    
    // Calcular total usando TOTAL CARTERA (con espacio)
    const total = contratos.reduce((sum, contrato) => sum + parseFloat(contrato['TOTAL CARTERA'] || 0), 0);
    titulo.textContent = `Contratos (${contratos.length}) - Total: $${total.toLocaleString()}`;
    
    // Generar HTML de contratos (en una sola columna)
    let html = '';
    contratos.forEach((contrato, index) => {
        const diasMora = contrato['DIAS EN MORA'] || 0;
        const franja = contrato.FRANJA || 'N/A';
        const totalCartera = parseFloat(contrato['TOTAL CARTERA'] || 0);
        
        html += `
            <div class="contrato-item">
                <div class="contrato-header">
                    <h4><i class="fas fa-file-contract"></i> Contrato #${index + 1}</h4>
                </div>
                <div class="contrato-info">
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-hashtag"></i> Número:</span>
                        <span class="info-value">${contrato.CONTRATO || 'N/A'}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-coins"></i> Total:</span>
                        <span class="info-value total-cartera">$${totalCartera.toLocaleString()}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-calendar-times"></i> Días en Mora:</span>
                        <span class="dias-mora">${diasMora} días</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-tag"></i> Franja:</span>
                        <span class="franja">${franja}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-calendar-alt"></i> Modalidad:</span>
                        <span class="info-value">${contrato['MODALIDAD DE PAGO'] || 'N/A'}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fas fa-check-circle"></i> Estado:</span>
                        <span class="estado-activo">${contrato.ESTADO || 'N/A'}</span>
                    </div>
                </div>
            </div>
        `;
    });
    
    container.innerHTML = html;
    
    // Llenar el selector de contratos en el árbol de tipificación
    llenarSelectorContratos(contratos);
}

function llenarSelectorContratos(contratos) {
    const select = document.getElementById('contrato-gestionar');
    
    if (!select) {
        console.error('Asesor_gestionar.js: No se encontró el selector de contratos');
        return;
    }
    
    // Limpiar opciones existentes excepto la primera
    select.innerHTML = '<option value="">Selecciona un contrato</option>';
    
    // Agregar opciones para cada contrato
    contratos.forEach((contrato, index) => {
        const numero = contrato.CONTRATO || 'N/A';
        const total = parseFloat(contrato['TOTAL CARTERA'] || 0);
        const diasMora = contrato['DIAS EN MORA'] || 0;
        
        const option = document.createElement('option');
        option.value = numero;
        option.textContent = `${numero} - $${total.toLocaleString()} (${diasMora} días mora)`;
        select.appendChild(option);
    });
    
    console.log('Asesor_gestionar.js: Selector de contratos llenado con', contratos.length, 'contratos');
}

function mostrarErrorContratos(mensaje) {
    const container = document.getElementById('contratos-container');
    const titulo = document.getElementById('contratos-titulo');
    
    // Validar que los elementos existen
    if (!container) {
        console.error('Asesor_gestionar.js: No se encontró el contenedor de contratos (error)');
        return;
    }
    
    if (titulo) {
        titulo.textContent = 'Contratos - Error';
    }
    
    container.innerHTML = `
        <div class="error-contratos">
            <i class="fas fa-exclamation-triangle"></i>
            <p>${mensaje}</p>
        </div>
    `;
}

// ========================================
// FUNCIONES DE TELÉFONOS
// ========================================

function configurarTelefonos(datosCliente) {
    console.log('Asesor_gestionar.js: Configurando teléfonos');
    console.log('Asesor_gestionar.js: datosCliente:', datosCliente);
    console.log('Asesor_gestionar.js: datosCliente.telefonos:', datosCliente.telefonos);
    console.log('Asesor_gestionar.js: Tipo de telefonos:', typeof datosCliente.telefonos);
    console.log('Asesor_gestionar.js: Es array:', Array.isArray(datosCliente.telefonos));
    
    const container = document.getElementById('telefonos-cliente');
    
    // Validar que datosCliente existe
    if (!datosCliente) {
        console.error('Asesor_gestionar.js: datosCliente es null o undefined');
        container.innerHTML = '<span>Error: Datos del cliente no disponibles</span>';
        return;
    }
    
    // Validar que telefonos existe
    if (!datosCliente.telefonos) {
        console.warn('Asesor_gestionar.js: datosCliente.telefonos es null o undefined');
        container.innerHTML = '<span>No hay teléfonos registrados</span>';
        return;
    }
    
    // Convertir objeto a array si es necesario
    let telefonosArray = [];
    
    if (Array.isArray(datosCliente.telefonos)) {
        console.log('Asesor_gestionar.js: telefonos ya es un array');
        telefonosArray = datosCliente.telefonos;
    } else if (typeof datosCliente.telefonos === 'object') {
        console.log('Asesor_gestionar.js: telefonos es un objeto, convirtiendo a array');
        // Convertir objeto a array
        telefonosArray = Object.values(datosCliente.telefonos);
    } else {
        console.error('Asesor_gestionar.js: formato de telefonos no válido:', datosCliente.telefonos);
        container.innerHTML = '<span>Error: Formato de teléfonos inválido</span>';
        return;
    }
    
    // Filtrar teléfonos válidos
    const telefonosValidos = telefonosArray.filter(telefono => {
        return telefono && telefono.numero && telefono.numero.trim() !== '' && telefono.numero !== '0';
    });
    
    console.log('Asesor_gestionar.js: Teléfonos válidos encontrados:', telefonosValidos.length);
    
    if (telefonosValidos.length === 0) {
        container.innerHTML = '<span>No hay teléfonos válidos registrados</span>';
        return;
    }
    
    // Crear desplegable de teléfonos con campo de texto
    let html = '<div style="display: flex; gap: 10px; align-items: center;">';
    html += '<select id="telefono-select" style="flex: 1; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">';
    html += '<option value="">Seleccione un teléfono</option>';
    
    telefonosValidos.forEach((telefono, index) => {
        console.log(`Asesor_gestionar.js: Procesando teléfono ${index}:`, telefono);
        const tipo = telefono.tipo || `Teléfono ${index + 1}`;
        html += `<option value="${telefono.numero}">${telefono.numero} (${tipo})</option>`;
    });
    
    html += '</select>';
    html += '<input type="text" id="telefono-mostrar" readonly style="flex: 1; padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; background: #f8f9fa;" placeholder="Número seleccionado aparecerá aquí">';
    html += '</div>';
    
    container.innerHTML = html;
    
    // Agregar evento al desplegable
    const select = document.getElementById('telefono-select');
    const campoTexto = document.getElementById('telefono-mostrar');
    
    if (select && campoTexto) {
        select.addEventListener('change', function() {
            const telefonoSeleccionado = this.value;
            if (telefonoSeleccionado) {
                console.log('Asesor_gestionar.js: Teléfono seleccionado:', telefonoSeleccionado);
                campoTexto.value = telefonoSeleccionado;
            } else {
                campoTexto.value = '';
            }
        });
    }
    
    console.log('Asesor_gestionar.js: Desplegable de teléfonos configurado exitosamente');
}

// ========================================
// FUNCIONES DE UTILIDAD
// ========================================

function calcularDiasMora(fechaVencimiento) {
    if (!fechaVencimiento) return 0;
    
    const hoy = new Date();
    const vencimiento = new Date(fechaVencimiento);
    const diffTime = hoy - vencimiento;
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    
    return Math.max(0, diffDays);
}

function obtenerFranja(diasMora) {
    if (diasMora <= 30) return 'MENOR A 30';
    if (diasMora <= 60) return '30 A 60';
    if (diasMora <= 90) return '60 A 90';
    return 'MAYOR A 90';
}

function formatearFecha(fecha) {
    if (!fecha) return 'N/A';
    
    const date = new Date(fecha);
    return date.toLocaleDateString('es-CO', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function cargarHistorial() {
    console.log('Asesor_gestionar.js: Cargando historial del cliente:', clienteId);
    
    // Hacer petición AJAX para obtener historial
    fetch(`index.php?action=obtener_historial_gestiones&cliente_id=${clienteId}`)
        .then(response => {
            console.log('Asesor_gestionar.js: Respuesta de historial recibida:', response.status, response.statusText);
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            return response.json();
        })
        .then(data => {
            console.log('Asesor_gestionar.js: Datos de historial recibidos:', data);
            
            if (data.success) {
                console.log('Asesor_gestionar.js: Gestiones obtenidas:', data.gestiones);
                mostrarHistorial(data.gestiones);
            } else {
                console.error('Asesor_gestionar.js: Error al cargar historial:', data.message);
                mostrarErrorHistorial('Error al cargar historial: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Asesor_gestionar.js: Error en la petición de historial:', error);
            mostrarErrorHistorial('Error de conexión al cargar historial: ' + error.message);
        });
}

function mostrarHistorial(gestiones) {
    const container = document.getElementById('historial-container');
    
    if (!container) {
        console.error('Asesor_gestionar.js: No se encontró el contenedor de historial');
        return;
    }
    
    if (gestiones.length === 0) {
        container.innerHTML = `
            <div class="historial-vacio">
                <i class="fas fa-info-circle"></i>
                <p>Sin historial: Este cliente no tiene gestiones registradas aún.</p>
            </div>
        `;
        return;
    }
    
    // Generar HTML del historial
    let html = '<div class="historial-lista">';
    
    gestiones.forEach((gestion, index) => {
        const fecha = formatearFecha(gestion.fecha_creacion);
        const canal = gestion.canal_contacto || 'No especificado';
        const tipificacion = obtenerTipificacionCompleta(gestion);
        const canalesAuth = obtenerCanalesAutorizados(gestion);
        
        html += `
            <div class="historial-item">
                <div class="historial-fecha">
                    <i class="fas fa-calendar"></i> ${fecha}
                </div>
                <div class="historial-detalle">
                    <div class="detalle-columna">
                        <p><strong>Canal:</strong> ${canal}</p>
                        <p><strong>Tipificación:</strong> ${tipificacion}</p>
                    </div>
                    <div class="detalle-columna">
                        <p><strong>Canales autorizados:</strong> ${canalesAuth}</p>
                        <p><strong>Contrato:</strong> ${gestion.contrato_id || 'N/A'}</p>
                    </div>
                </div>
                ${gestion.observaciones ? `
                <div class="historial-observaciones">
                    <p><strong>Observaciones:</strong></p>
                    <p>${gestion.observaciones}</p>
                </div>
                ` : ''}
            </div>
        `;
    });
    
    html += '</div>';
    container.innerHTML = html;
}

function obtenerTipificacionCompleta(gestion) {
    if (!gestion.nivel1_tipo) return 'No tipificado';
    
    // Mapear Nivel 1 a texto
    let resultado = gestion.nivel1_tipo === '1' ? 'CONTACTADO' : 'NO CONTACTADO';
    
    // Mapear Nivel 2 a texto
    if (gestion.nivel2_clasificacion) {
        const nivel2Textos = {
            '1.1': 'CON INTENCIÓN DE PAGO',
            '1.2': 'SIN INTENCIÓN DE PAGO',
            '1.3': 'NO COLABORA',
            '1.4': 'YA PAGÓ',
            '2.1': 'Llamada no contestada',
            '2.2': 'Mensaje con tercero',
            '2.3': 'Buzón de voz',
            '2.4': 'Datos inconsistentes'
        };
        
        resultado += ' > ' + (nivel2Textos[gestion.nivel2_clasificacion] || gestion.nivel2_clasificacion);
    }
    
    // Mapear Nivel 3 a texto
    if (gestion.nivel3_detalle) {
        const nivel3Textos = {
            '1.1.1': 'Informa fecha probable de pago',
            '1.1.2': 'Pagos parciales',
            '1.1.3': 'Inconvenientes plataforma de pago',
            '1.1.4': 'Débito automático no realizado',
            '1.1.5': 'Problemas en facturación',
            '1.1.6': 'Espera ingreso de dinero',
            '1.1.7': 'Paga un Tercero',
            '1.1.8': 'Solicitará cambio modalidad de pago',
            '1.1.9': 'No informa fecha probable',
            '1.2.1': 'Entregó dinero al asesor',
            '1.2.2': 'Económico',
            '1.2.3': 'No informa motivo',
            '1.2.4': 'Desacuerdo con valor cobrado',
            '1.2.5': 'Tarifas',
            '1.2.6': 'No utilización del servicio',
            '1.2.7': 'Solicitó cancelación',
            '1.2.8': 'Servicio administrativo',
            '1.2.9': 'Servicio del asesor',
            '1.2.10': 'Desistimiento',
            '1.2.11': 'Viaje',
            '1.2.12': 'Titular fallecido',
            '1.2.13': 'Calidad del servicio o no prestación del servicio',
            '1.2.14': 'Falta de cobertura',
            '1.2.15': 'Falsa promesa comercial',
            '1.2.16': 'Posible fraude',
            '1.3.1': 'No informa motivo',
            '1.3.2': 'Solicita comunicación posterior',
            '1.3.3': 'Solo se comunica con su asesor',
            '1.3.4': 'Cuelga la llamada',
            '1.4.1': 'Validación en portal de pagos',
            '1.4.2': 'Pago por confirmar',
            '1.4.3': 'Pago en Reporte de Recaudo Diario',
            '2.1.1': 'Llamada no contestada',
            '2.2.1': 'Mensaje con tercero',
            '2.3.1': 'Buzón de voz',
            '2.4.1': 'Datos inconsistentes'
        };
        
        resultado += ' > ' + (nivel3Textos[gestion.nivel3_detalle] || gestion.nivel3_detalle);
    }
    
    return resultado;
}

function obtenerCanalesAutorizados(gestion) {
    const canales = [];
    
    if (gestion.llamada_telefonica === 'si') canales.push('Llamada');
    if (gestion.whatsapp === 'si') canales.push('WhatsApp');
    if (gestion.correo_electronico === 'si') canales.push('Email');
    if (gestion.sms === 'si') canales.push('SMS');
    if (gestion.correo_fisico === 'si') canales.push('Correo Físico');
    if (gestion.mensajeria_aplicacion === 'si') canales.push('Mensajería');
    
    return canales.length > 0 ? canales.join(', ') : 'Ninguno';
}

function mostrarErrorHistorial(mensaje) {
    const container = document.getElementById('historial-container');
    
    if (!container) {
        console.error('Asesor_gestionar.js: No se encontró el contenedor de historial (error)');
        return;
    }
    
    container.innerHTML = `
        <div class="error-historial">
            <i class="fas fa-exclamation-triangle"></i>
            <p>${mensaje}</p>
        </div>
    `;
}

function mostrarError(mensaje) {
    console.error('Asesor_gestionar.js: Error:', mensaje);
    alert('Error: ' + mensaje);
}

// ========================================
// FUNCIONES DE NAVEGACIÓN
// ========================================

function volverTareas() {
    console.log('Asesor_gestionar.js: Volviendo a tareas');
    window.location.href = 'index.php?action=asesor_dashboard';
}

function irDashboard() {
    console.log('Asesor_gestionar.js: Yendo al dashboard');
    window.location.href = 'index.php?action=asesor_dashboard';
}

function guardarGestion() {
    console.log('Asesor_gestionar.js: Guardando gestión');
    
    // Obtener datos del formulario
    const canalContacto = document.getElementById('canal-contacto').value;
    const contratoGestionar = document.getElementById('contrato-gestionar').value;
    const nivel1 = document.getElementById('tipo-contacto-nivel1').value;
    const nivel2 = document.getElementById('tipo-contacto-nivel2').value;
    const nivel3 = document.getElementById('tipo-contacto-nivel3').value;
    const observaciones = document.getElementById('observaciones-texto').value;
    
    // Obtener canales de comunicación autorizados
    const canales = {
        llamada: document.getElementById('canal-llamada')?.checked || false,
        whatsapp: document.getElementById('canal-whatsapp')?.checked || false,
        email: document.getElementById('canal-email')?.checked || false,
        sms: document.getElementById('canal-sms')?.checked || false,
        correo: document.getElementById('canal-correo')?.checked || false,
        mensajeria: document.getElementById('canal-mensajeria')?.checked || false
    };
    
    // Validar campos obligatorios
    if (!nivel1) {
        alert('Por favor seleccione el Tipo de Contacto (Nivel 1)');
        return;
    }
    
    // Preparar datos para enviar
    const datosGestion = {
        canal_contacto: canalContacto || null,
        contrato_id: contratoGestionar || null,
        nivel1_tipo: nivel1 || null,
        nivel2_clasificacion: nivel2 || null,
        nivel3_detalle: nivel3 || null,
        observaciones: observaciones || null,
        canales: canales
    };
    
    console.log('Datos de gestión a enviar:', datosGestion);
    
    // Enviar petición AJAX
    fetch('index.php?action=guardar_gestion', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            cliente_id: clienteId,
            datos: datosGestion
        })
    })
    .then(response => response.json())
    .then(async data => {
        console.log('Respuesta del servidor:', data);
        
        if (data.success) {
            // Finalizar el tiempo de gestión antes de mostrar el alert
            await finalizarGestionCliente();
            
            alert('Gestión guardada exitosamente');
            
            // Recargar historial después de guardar
            cargarHistorial();
        } else {
            alert('Error al guardar: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error al guardar gestión:', error);
        alert('Error al conectar con el servidor');
    });
}

// ========================================
// FUNCIONES PARA AGREGAR MÁS INFORMACIÓN
// ========================================

// Agregar event listener al botón cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    // Botón agregar información
    const btnAgregarInfo = document.querySelector('.btn-agregar-info');
    if (btnAgregarInfo) {
        btnAgregarInfo.addEventListener('click', function() {
            mostrarModalAgregarInfo();
        });
    }
    
    // Árbol de tipificación
    configurarArbolTipificacion();
});

// ========================================
// ÁRBOL DE TIPIFICACIÓN
// ========================================

function configurarArbolTipificacion() {
    const nivel1 = document.getElementById('tipo-contacto-nivel1');
    const nivel2 = document.getElementById('tipo-contacto-nivel2');
    const nivel3 = document.getElementById('tipo-contacto-nivel3');
    const nivel2Container = document.getElementById('nivel2-container');
    const nivel3Container = document.getElementById('nivel3-container');
    
    if (nivel1) {
        nivel1.addEventListener('change', function() {
            const valor = this.value;
            
            if (valor) {
                // Mostrar Nivel 2
                if (nivel2Container) nivel2Container.style.display = 'block';
                
                // Limpiar y actualizar Nivel 2
                if (nivel2) {
                    nivel2.innerHTML = '<option value="">Cargando...</option>';
                    actualizarNivel2(valor);
                }
                
                // Ocultar y limpiar Nivel 3
                if (nivel3Container) nivel3Container.style.display = 'none';
                if (nivel3) {
                    nivel3.innerHTML = '<option value="">Primero selecciona el Nivel 2</option>';
                }
            } else {
                // Ocultar ambos niveles
                if (nivel2Container) nivel2Container.style.display = 'none';
                if (nivel3Container) nivel3Container.style.display = 'none';
            }
        });
    }
    
    if (nivel2) {
        nivel2.addEventListener('change', function() {
            const valor = this.value;
            
            if (valor) {
                // Mostrar Nivel 3
                if (nivel3Container) nivel3Container.style.display = 'block';
                
                // Limpiar y actualizar Nivel 3
                if (nivel3) {
                    nivel3.innerHTML = '<option value="">Cargando...</option>';
                    actualizarNivel3(valor);
                }
            } else {
                // Ocultar Nivel 3
                if (nivel3Container) nivel3Container.style.display = 'none';
            }
        });
    }
}

function actualizarNivel2(valorNivel1) {
    const nivel2 = document.getElementById('tipo-contacto-nivel2');
    
    if (!nivel2) return;
    
    // Limpiar opciones
    nivel2.innerHTML = '<option value="">Selecciona una opción</option>';
    
    if (!valorNivel1) {
        nivel2.innerHTML = '<option value="">Primero selecciona el Nivel 1</option>';
        return;
    }
    
    if (valorNivel1 === '1') {
        // 1. CONTACTADO - Nivel 2
        const opciones = [
            { value: '1.1', text: 'CON INTENCIÓN DE PAGO' },
            { value: '1.2', text: 'SIN INTENCIÓN DE PAGO' },
            { value: '1.3', text: 'NO COLABORA' },
            { value: '1.4', text: 'YA PAGÓ' }
        ];
        
        opciones.forEach(opcion => {
            const option = document.createElement('option');
            option.value = opcion.value;
            option.textContent = opcion.text;
            nivel2.appendChild(option);
        });
    } else if (valorNivel1 === '2') {
        // 2. NO CONTACTADO - Nivel 2
        const opciones = [
            { value: '2.1', text: 'Llamada no contestada' },
            { value: '2.2', text: 'Mensaje con tercero' },
            { value: '2.3', text: 'Buzón de voz' },
            { value: '2.4', text: 'Datos inconsistentes' }
        ];
        
        opciones.forEach(opcion => {
            const option = document.createElement('option');
            option.value = opcion.value;
            option.textContent = opcion.text;
            nivel2.appendChild(option);
        });
    }
}

function actualizarNivel3(valorNivel2) {
    const nivel3 = document.getElementById('tipo-contacto-nivel3');
    
    if (!nivel3) return;
    
    // Limpiar opciones
    nivel3.innerHTML = '<option value="">Selecciona una opción</option>';
    
    if (!valorNivel2) {
        nivel3.innerHTML = '<option value="">Primero selecciona el Nivel 2</option>';
        return;
    }
    
    // Opciones según el nivel 2
    const opciones = getOpcionesNivel3(valorNivel2);
    
    opciones.forEach(opcion => {
        const option = document.createElement('option');
        option.value = opcion.value;
        option.textContent = opcion.text;
        nivel3.appendChild(option);
    });
}

function getOpcionesNivel3(valorNivel2) {
    const opciones = {
        // 1.1 CON INTENCIÓN DE PAGO
        '1.1': [
            { value: '1.1.1', text: 'Informa fecha probable de pago' },
            { value: '1.1.2', text: 'Pagos parciales' },
            { value: '1.1.3', text: 'Inconvenientes plataforma de pago' },
            { value: '1.1.4', text: 'Débito automático no realizado' },
            { value: '1.1.5', text: 'Problemas en facturación' },
            { value: '1.1.6', text: 'Espera ingreso de dinero' },
            { value: '1.1.7', text: 'Paga un Tercero' },
            { value: '1.1.8', text: 'Solicitará cambio modalidad de pago' },
            { value: '1.1.9', text: 'No informa fecha probable' }
        ],
        // 1.2 SIN INTENCIÓN DE PAGO
        '1.2': [
            { value: '1.2.1', text: 'Entregó dinero al asesor' },
            { value: '1.2.2', text: 'Económico' },
            { value: '1.2.3', text: 'No informa motivo' },
            { value: '1.2.4', text: 'Desacuerdo con valor cobrado' },
            { value: '1.2.5', text: 'Tarifas' },
            { value: '1.2.6', text: 'No utilización del servicio' },
            { value: '1.2.7', text: 'Solicitó cancelación' },
            { value: '1.2.8', text: 'Servicio administrativo' },
            { value: '1.2.9', text: 'Servicio del asesor' },
            { value: '1.2.10', text: 'Desistimiento' },
            { value: '1.2.11', text: 'Viaje' },
            { value: '1.2.12', text: 'Titular fallecido' },
            { value: '1.2.13', text: 'Calidad del servicio o no prestación del servicio' },
            { value: '1.2.14', text: 'Falta de cobertura' },
            { value: '1.2.15', text: 'Falsa promesa comercial' },
            { value: '1.2.16', text: 'Posible fraude' }
        ],
        // 1.3 NO COLABORA
        '1.3': [
            { value: '1.3.1', text: 'No informa motivo' },
            { value: '1.3.2', text: 'Solicita comunicación posterior' },
            { value: '1.3.3', text: 'Solo se comunica con su asesor' },
            { value: '1.3.4', text: 'Cuelga la llamada' }
        ],
        // 1.4 YA PAGÓ
        '1.4': [
            { value: '1.4.1', text: 'Validación en portal de pagos' },
            { value: '1.4.2', text: 'Pago por confirmar' },
            { value: '1.4.3', text: 'Pago en Reporte de Recaudo Diario' }
        ],
        // 2.1 Llamada no contestada
        '2.1': [
            { value: '2.1.1', text: 'Mensaje con tercero - volver a llamar' },
            { value: '2.1.2', text: 'Buzón de voz' }
        ],
        // 2.4 Datos inconsistentes
        '2.4': [
            { value: '2.4.1', text: 'No contesta' },
            { value: '2.4.2', text: 'Datos inconsistentes' }
        ]
    };
    
    return opciones[valorNivel2] || [];
}

function mostrarModalAgregarInfo() {
    // Crear el modal
    const modalHTML = `
        <div id="modal-agregar-info" style="display: block; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5);">
            <div style="background-color: #fefefe; margin: 5% auto; padding: 30px; border: 1px solid #888; width: 80%; max-width: 600px; border-radius: 12px; box-shadow: 0 4px 8px rgba(0,0,0,0.2);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h2 style="margin: 0; color: #333;"><i class="fas fa-plus"></i> Agregar Más Información</h2>
                    <span style="color: #aaa; font-size: 28px; font-weight: bold; cursor: pointer; line-height: 20px;" onclick="cerrarModalAgregarInfo()">&times;</span>
                </div>
                
                <form id="form-agregar-info">
                    <div style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 5px; font-weight: 500; color: #333;">
                            <i class="fas fa-envelope"></i> Correo Electrónico:
                        </label>
                        <input type="email" name="nuevo-email" placeholder="ejemplo@correo.com" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; box-sizing: border-box;">
                    </div>
                    
                    <div style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 5px; font-weight: 500; color: #333;">
                            <i class="fas fa-map-marker-alt"></i> Nueva Ciudad:
                        </label>
                        <input type="text" name="nueva-ciudad" placeholder="Ingrese la ciudad" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; box-sizing: border-box;">
                    </div>
                    
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 10px; font-weight: 500; color: #333;">
                            <i class="fas fa-phone"></i> Nuevos Teléfonos:
                        </label>
                        <div id="telefonos-contenedor">
                            <div class="telefono-input-group" style="display: flex; gap: 10px; margin-bottom: 10px; align-items: center;">
                                <input type="text" name="nuevo-telefono[]" placeholder="Número de teléfono (opcional)" style="flex: 1; padding: 10px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; box-sizing: border-box;">
                                <input type="radio" name="telefono-principal" value="0" checked onchange="actualizarTelefonoPrincipal(this)" style="cursor: pointer;">
                                <label style="margin: 0; cursor: pointer;" onclick="event.preventDefault(); this.previousElementSibling.click();">Principal</label>
                                <button type="button" onclick="eliminarTelefono(this)" style="background: #dc3545; color: white; border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer;" disabled><i class="fas fa-trash"></i></button>
                            </div>
                        </div>
                        <button type="button" onclick="agregarTelefono()" style="background: #28a745; color: white; border: none; padding: 10px 15px; border-radius: 6px; cursor: pointer; font-size: 14px; width: 100%;">
                            <i class="fas fa-plus"></i> Agregar otro teléfono
                        </button>
                    </div>
                    
                    <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 30px;">
                        <button type="button" onclick="cerrarModalAgregarInfo()" style="padding: 10px 20px; border: 1px solid #ddd; border-radius: 6px; background: white; cursor: pointer; font-size: 14px;">
                            Cancelar
                        </button>
                        <button type="submit" style="padding: 10px 20px; border: none; border-radius: 6px; background: #007bff; color: white; cursor: pointer; font-size: 14px;">
                            <i class="fas fa-save"></i> Guardar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    `;
    
    // Insertar el modal en el body
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    
    // Agregar event listener al formulario
    document.getElementById('form-agregar-info').addEventListener('submit', function(e) {
        e.preventDefault();
        guardarNuevaInformacion();
    });
}

function cerrarModalAgregarInfo() {
    const modal = document.getElementById('modal-agregar-info');
    if (modal) {
        modal.remove();
    }
}

function agregarTelefono() {
    const contenedor = document.getElementById('telefonos-contenedor');
    const numTelefonos = contenedor.children.length;
    
    const nuevoTelefono = document.createElement('div');
    nuevoTelefono.className = 'telefono-input-group';
    nuevoTelefono.style.cssText = 'display: flex; gap: 10px; margin-bottom: 10px; align-items: center;';
    nuevoTelefono.innerHTML = `
        <input type="text" name="nuevo-telefono[]" placeholder="Número de teléfono (opcional)" style="flex: 1; padding: 10px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; box-sizing: border-box;">
        <input type="radio" name="telefono-principal" value="${numTelefonos}" onchange="actualizarTelefonoPrincipal(this)" style="cursor: pointer;">
        <label style="margin: 0; cursor: pointer;" onclick="event.preventDefault(); this.previousElementSibling.click();">Principal</label>
        <button type="button" onclick="eliminarTelefono(this)" style="background: #dc3545; color: white; border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer;"><i class="fas fa-trash"></i></button>
    `;
    
    contenedor.appendChild(nuevoTelefono);
    
    // Habilitar botones de eliminar en todos
    actualizarBotonesEliminar();
}

function actualizarTelefonoPrincipal(radio) {
    // Deseleccionar todos los demás radio buttons
    const todosRadios = document.querySelectorAll('input[name="telefono-principal"]');
    todosRadios.forEach(r => {
        if (r !== radio) {
            r.checked = false;
        }
    });
    console.log('Teléfono principal actualizado:', radio.value);
}

function eliminarTelefono(btn) {
    const contenedor = document.getElementById('telefonos-contenedor');
    const grupo = btn.closest('.telefono-input-group');
    
    // No permitir eliminar si es el último o si hay solo uno
    if (contenedor.children.length <= 1) {
        alert('Debe tener al menos un teléfono');
        return;
    }
    
    if (grupo) {
        grupo.remove();
        
        // Actualizar los valores de los radio buttons para mantener consistencia
        const grupos = contenedor.querySelectorAll('.telefono-input-group');
        grupos.forEach((g, index) => {
            const radio = g.querySelector('input[type="radio"]');
            if (radio) {
                radio.value = index;
            }
        });
        
        // Si solo queda uno, deshabilitar su botón de eliminar
        if (contenedor.children.length === 1) {
            const eliminarBtn = contenedor.querySelector('.telefono-input-group button');
            if (eliminarBtn) {
                eliminarBtn.disabled = true;
            }
        }
    }
}

// Habilitar botón de eliminar en los teléfonos adicionales
function actualizarBotonesEliminar() {
    const contenedor = document.getElementById('telefonos-contenedor');
    if (!contenedor) return;
    
    const grupos = contenedor.querySelectorAll('.telefono-input-group');
    grupos.forEach((grupo, index) => {
        const btnEliminar = grupo.querySelector('button');
        if (btnEliminar) {
            btnEliminar.disabled = grupos.length === 1;
        }
    });
}

function guardarNuevaInformacion() {
    const form = document.getElementById('form-agregar-info');
    const formData = new FormData(form);
    
    // Obtener datos del formulario
    const email = formData.get('nuevo-email');
    const ciudad = formData.get('nueva-ciudad');
    const telefonos = formData.getAll('nuevo-telefono[]');
    
    // Construir objeto de datos solo con campos que tienen valor
    const datosToSend = {};
    
    if (email && email.trim() !== '') {
        datosToSend.email = email.trim();
    }
    
    if (ciudad && ciudad.trim() !== '') {
        datosToSend.ciudad = ciudad.trim();
    }
    
    // Procesar teléfonos solo si se ingresaron
    if (telefonos.some(tel => tel && tel.trim() !== '')) {
        const telefonoPrincipalIndex = parseInt(formData.get('telefono-principal') || '0');
        datosToSend.telefonos = [];
        
        telefonos.forEach((tel, index) => {
            if (tel && tel.trim() !== '') {
                datosToSend.telefonos.push({
                    numero: tel.trim(),
                    index: index,
                    esPrincipal: index === telefonoPrincipalIndex
                });
            }
        });
    }
    
    console.log('Teléfonos ingresados:', telefonos);
    console.log('Datos a enviar:', datosToSend);
    
    console.log('Enviando datos a actualizar:', datosToSend);
    
    // Validar que hay datos para actualizar (todos los campos son opcionales)
    const tieneDatos = datosToSend.email || datosToSend.ciudad || (datosToSend.telefonos && datosToSend.telefonos.length > 0);
    
    if (!tieneDatos) {
        alert('Por favor ingrese al menos un dato para actualizar');
        return;
    }
    
    // Hacer petición AJAX para guardar en la base de datos
    fetch('index.php?action=actualizar_info_cliente', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            cliente_id: clienteId,
            datos: datosToSend
        })
    })
    .then(response => response.json())
    .then(data => {
        console.log('Respuesta del servidor:', data);
        
        if (data.success) {
            alert('Información actualizada exitosamente');
            
            // Cerrar el modal
            cerrarModalAgregarInfo();
            
            // Recargar datos del cliente para reflejar cambios (siempre, porque puede haber actualizado cualquier campo)
            if (datosToSend.email || datosToSend.ciudad || (datosToSend.telefonos && datosToSend.telefonos.length > 0)) {
                cargarDatosCliente();
            }
            
            // Si se agregaron o modificaron teléfonos, recargar también los contratos (que incluyen el selector)
            if (datosToSend.telefonos && datosToSend.telefonos.length > 0) {
                cargarContratos();
            }
        } else {
            alert('Error al actualizar: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error al actualizar información:', error);
        alert('Error al conectar con el servidor');
    });
}

// ========================================
// FUNCIONES DE TIEMPO DE GESTIÓN
// ========================================

function iniciarGestionCliente() {
    console.log('Asesor_gestionar.js: Iniciando gestión del cliente:', clienteId);
    
    // Registrar hora de inicio
    inicioGestion = new Date();
    
    // Enviar petición al servidor para iniciar el tiempo de gestión
    fetch('index.php?action=iniciar_gestion_tiempo', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            cliente_id: clienteId
        })
    })
    .then(response => response.json())
    .then(data => {
        console.log('Respuesta inicio gestión:', data);
        if (data.success) {
            sesionIdGestion = data.sesion_id;
            console.log('Asesor_gestionar.js: Gestión iniciada - Sesión ID:', sesionIdGestion);
        }
    })
    .catch(error => {
        console.error('Error al iniciar gestión:', error);
    });
}

function finalizarGestionCliente() {
    if (!inicioGestion || !sesionIdGestion) {
        console.warn('Asesor_gestionar.js: No hay registro de inicio de gestión');
        return Promise.resolve();
    }
    
    console.log('Asesor_gestionar.js: Finalizando gestión del cliente');
    
    const finGestion = new Date();
    
    // Enviar petición al servidor para finalizar el tiempo de gestión
    return fetch('index.php?action=finalizar_gestion_tiempo', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            sesion_id: sesionIdGestion,
            hora_inicio: inicioGestion.toISOString(),
            hora_fin: finGestion.toISOString()
        })
    })
    .then(response => response.json())
    .then(data => {
        console.log('Respuesta finalización gestión:', data);
        if (data.success) {
            console.log('Asesor_gestionar.js: Gestión finalizada - Tiempo:', data.tiempo_gestion, 'segundos');
        }
    })
    .catch(error => {
        console.error('Error al finalizar gestión:', error);
    });
}
