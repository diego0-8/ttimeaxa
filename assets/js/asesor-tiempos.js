/**
 * Sistema de Medición de Tiempo para Asesores
 * Registra y monitorea el tiempo de operación de los asesores
 * Funciona en todas las vistas del asesor (compartido)
 */

// Variable global para mantener el estado del reloj entre vistas
// Cargar desde localStorage si existe
function cargarEstadoLocalStorage() {
    try {
        const estado = localStorage.getItem('asesorTiemposGlobal');
        if (estado) {
            const parsed = JSON.parse(estado);
            // Convertir inicioSesion de string a Date si existe
            if (parsed.inicioSesion) {
                parsed.inicioSesion = new Date(parsed.inicioSesion);
            }
            return parsed;
        }
    } catch (e) {
        console.error('Error al cargar estado de localStorage:', e);
    }
    
    return {
        inicializado: false,
        sesionId: null,
        inicioSesion: null,
        tiempoTotal: 0,
        tiempoPausas: 0,
        estaPausado: false,
        tipoPausa: null,
        intervaloActualizacion: null,
        intervaloReloj: null
    };
}

// Guardar estado en localStorage
function guardarEstadoLocalStorage(estado) {
    try {
        // No guardar referencias a intervalos
        const estadoSerializable = {
            inicializado: estado.inicializado,
            sesionId: estado.sesionId,
            inicioSesion: estado.inicioSesion,
            tiempoTotal: estado.tiempoTotal,
            tiempoPausas: estado.tiempoPausas,
            estaPausado: estado.estaPausado,
            tipoPausa: estado.tipoPausa
        };
        localStorage.setItem('asesorTiemposGlobal', JSON.stringify(estadoSerializable));
    } catch (e) {
        console.error('Error al guardar estado en localStorage:', e);
    }
}

window.asesorTiemposGlobal = cargarEstadoLocalStorage();

class AsesorTiempos {
    constructor() {
        // Usar estado global si existe
        this.sesionId = window.asesorTiemposGlobal.sesionId;
        
        // Convertir inicioSesion a Date si es string
        if (window.asesorTiemposGlobal.inicioSesion) {
            this.inicioSesion = window.asesorTiemposGlobal.inicioSesion instanceof Date 
                ? window.asesorTiemposGlobal.inicioSesion 
                : new Date(window.asesorTiemposGlobal.inicioSesion);
        } else {
            this.inicioSesion = null;
        }
        
        this.tiempoTotal = window.asesorTiemposGlobal.tiempoTotal || 0;
        this.tiempoPausas = window.asesorTiemposGlobal.tiempoPausas || 0;
        this.estaPausado = window.asesorTiemposGlobal.estaPausado || false;
        this.tipoPausa = window.asesorTiemposGlobal.tipoPausa;
        this.intervaloActualizacion = null;
        this.intervaloReloj = null;
        
        // Referencias a elementos DOM
        this.elementos = {
            reloj: null,
            contador: null,
            btnPausa: null,
            btnResume: null,
            modalPausa: null
        };
        
        this.init();
    }

    /**
     * Inicializar el sistema
     */
    init() {
        console.log('AsesorTiempos: Iniciando sistema de medición de tiempo');
        
        // Obtener elementos DOM (pueden no existir en ciertas vistas)
        this.elementos.reloj = document.getElementById('reloj-activo');
        this.elementos.contador = document.getElementById('tiempo-sesion');
        this.elementos.btnPausa = document.getElementById('btn-pausa');
        this.elementos.btnResume = document.getElementById('btn-resume');
        this.elementos.modalPausa = document.getElementById('modal-pausa');
        
        // Si el sistema ya está inicializado, solo agregar los intervalos
        if (window.asesorTiemposGlobal.inicializado) {
            console.log('AsesorTiempos: Sistema ya inicializado, reanudando intervalos');
            this.iniciarReloj();
            this.iniciarContador();
            return;
        }
        
        // Marcar como inicializado
        window.asesorTiemposGlobal.inicializado = true;
        
        // Cargar sesión existente
        this.cargarSesion().then(() => {
            // Iniciar reloj
            this.iniciarReloj();
            
            // Iniciar contador de sesión
            this.iniciarContador();
            
            // Configurar actualización automática
            this.iniciarActualizacionAutomatica();
            
            // IMPORTANTE: No mostrar el modal de pausa automáticamente
            // El modal solo se mostrará cuando el usuario haga clic en el reloj y esté en pausa
        });
    }

    /**
     * Validar que los elementos DOM existen
     */
    validarElementos() {
        // Los elementos pueden no existir en ciertas vistas, eso está bien
        return true;
    }

    /**
     * Sincronizar estado con el global y guardar en localStorage
     */
    sincronizarEstado() {
        window.asesorTiemposGlobal.sesionId = this.sesionId;
        window.asesorTiemposGlobal.inicioSesion = this.inicioSesion;
        window.asesorTiemposGlobal.tiempoTotal = this.tiempoTotal;
        window.asesorTiemposGlobal.tiempoPausas = this.tiempoPausas;
        window.asesorTiemposGlobal.estaPausado = this.estaPausado;
        window.asesorTiemposGlobal.tipoPausa = this.tipoPausa;
        
        // Guardar en localStorage
        guardarEstadoLocalStorage(window.asesorTiemposGlobal);
    }

    /**
     * Cargar sesión existente o crear una nueva
     */
    async cargarSesion() {
        try {
            console.log('AsesorTiempos: Verificando sesión existente...');
            
            // Primero intentar cargar desde localStorage
            if (this.inicioSesion && this.sesionId) {
                console.log('AsesorTiempos: Sesión encontrada en localStorage');
                // No calcular aquí, dejar que actualizarContador lo haga
                this.sincronizarEstado();
                console.log('AsesorTiempos: Sesión restaurada desde localStorage');
                return;
            }
            
            // Intentar cargar desde el servidor
            const response = await fetch('index.php?action=obtener_sesion_tiempo', {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json'
                }
            });
            
            if (!response.ok) {
                throw new Error('Error al obtener sesión');
            }
            
            const data = await response.json();
            
            if (data.success && data.sesion) {
                this.sesionId = data.sesion.id;
                this.inicioSesion = new Date(data.sesion.created_at);
                this.tiempoTotal = parseInt(data.sesion.tiempo_total_sesion || 0);
                this.tiempoPausas = parseInt(data.sesion.tiempo_pausas || 0);
                this.estaPausado = data.sesion.estado === 'pausada';
                this.tipoPausa = data.sesion.tipo_pausa;
                
                // Sincronizar con estado global y guardar
                this.sincronizarEstado();
                
                console.log('AsesorTiempos: Sesión cargada desde servidor:', data.sesion);
            } else {
                // Crear nueva sesión
                await this.crearSesion();
            }
            
        } catch (error) {
            console.error('AsesorTiempos: Error al cargar sesión:', error);
            await this.crearSesion();
        }
    }

    /**
     * Crear nueva sesión
     */
    async crearSesion() {
        try {
            console.log('AsesorTiempos: Creando nueva sesión...');
            
            const response = await fetch('index.php?action=crear_sesion_tiempo', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                }
            });
            
            if (!response.ok) {
                throw new Error('Error al crear sesión');
            }
            
            const data = await response.json();
            
            if (data.success) {
                this.sesionId = data.sesion_id;
                this.inicioSesion = new Date();
                this.tiempoTotal = 0;
                this.tiempoPausas = 0;
                this.estaPausado = false;
                
                // Sincronizar con estado global
                this.sincronizarEstado();
                
                console.log('AsesorTiempos: Nueva sesión creada:', this.sesionId);
            }
            
        } catch (error) {
            console.error('AsesorTiempos: Error al crear sesión:', error);
        }
    }

    /**
     * Iniciar reloj en tiempo real
     */
    iniciarReloj() {
        if (this.intervaloReloj) {
            clearInterval(this.intervaloReloj);
        }
        
        this.intervaloReloj = setInterval(() => {
            this.actualizarReloj();
        }, 1000);
    }

    /**
     * Actualizar reloj
     */
    actualizarReloj() {
        if (!this.elementos.reloj) {
            return;
        }
        
        const ahora = new Date();
        const horas = ahora.getHours();
        const minutos = ahora.getMinutes();
        const segundos = ahora.getSeconds();
        
        const ampm = horas >= 12 ? 'PM' : 'AM';
        const horas12 = horas % 12 || 12;
        const minutosStr = minutos.toString().padStart(2, '0');
        const segundosStr = segundos.toString().padStart(2, '0');
        
        this.elementos.reloj.textContent = `${horas12}:${minutosStr} ${ampm}`;
    }

    /**
     * Iniciar contador de sesión
     */
    iniciarContador() {
        if (!this.elementos.contador) {
            return;
        }
        
        setInterval(() => {
            this.actualizarContador();
        }, 1000);
    }

    /**
     * Actualizar contador de sesión
     */
    actualizarContador() {
        if (!this.elementos.contador) {
            return;
        }
        
        // Leer del estado global
        const sesion = window.asesorTiemposGlobal;
        
        // Validar que inicioSesion existe y es válido
        if (!sesion.inicioSesion || isNaN(new Date(sesion.inicioSesion).getTime())) {
            console.warn('AsesorTiempos: No hay sesión válida, mostrando 00:00:00');
            this.elementos.contador.textContent = '00:00:00';
            return;
        }
        
        if (sesion.estaPausado) {
            // Si está pausado, mostrar el tiempo hasta ahora
            const ahora = new Date();
            const inicio = new Date(sesion.inicioSesion);
            const tiempoTranscurrido = Math.floor((ahora - inicio) / 1000) - (sesion.tiempoPausas || 0);
            
            const horas = Math.floor(tiempoTranscurrido / 3600);
            const minutos = Math.floor((tiempoTranscurrido % 3600) / 60);
            const segundos = tiempoTranscurrido % 60;
            
            const tiempoFormato = [
                horas.toString().padStart(2, '0'),
                minutos.toString().padStart(2, '0'),
                segundos.toString().padStart(2, '0')
            ].join(':');
            
            this.elementos.contador.textContent = tiempoFormato;
            return;
        }
        
        const ahora = new Date();
        const inicio = new Date(sesion.inicioSesion);
        const tiempoTranscurrido = Math.floor((ahora - inicio) / 1000) - (sesion.tiempoPausas || 0);
        
        // Validar que el tiempo calculado es válido
        if (isNaN(tiempoTranscurrido) || tiempoTranscurrido < 0) {
            console.warn('AsesorTiempos: Tiempo inválido calculado');
            this.elementos.contador.textContent = '00:00:00';
            return;
        }
        
        // Actualizar estado local y global
        this.tiempoTotal = tiempoTranscurrido;
        window.asesorTiemposGlobal.tiempoTotal = tiempoTranscurrido;
        
        const horas = Math.floor(tiempoTranscurrido / 3600);
        const minutos = Math.floor((tiempoTranscurrido % 3600) / 60);
        const segundos = tiempoTranscurrido % 60;
        
        const tiempoFormato = [
            horas.toString().padStart(2, '0'),
            minutos.toString().padStart(2, '0'),
            segundos.toString().padStart(2, '0')
        ].join(':');
        
        this.elementos.contador.textContent = tiempoFormato;
    }

    /**
     * Iniciar actualización automática a la base de datos
     */
    iniciarActualizacionAutomatica() {
        if (this.intervaloActualizacion) {
            clearInterval(this.intervaloActualizacion);
        }
        
        // Actualizar cada minuto
        this.intervaloActualizacion = setInterval(() => {
            this.actualizarTiempoEnBaseDatos();
        }, 60000); // 60 segundos
    }

    /**
     * Actualizar tiempo en la base de datos
     */
    async actualizarTiempoEnBaseDatos() {
        // Usar estado global
        const sesion = window.asesorTiemposGlobal;
        
        if (!sesion.sesionId) {
            return;
        }
        
        try {
            const response = await fetch('index.php?action=actualizar_tiempo', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    sesion_id: sesion.sesionId,
                    tiempo_total: sesion.tiempoTotal,
                    tiempo_pausas: sesion.tiempoPausas,
                    estado: sesion.estaPausado ? 'pausada' : 'activa'
                })
            });
            
            if (!response.ok) {
                throw new Error('Error al actualizar tiempo');
            }
            
            const data = await response.json();
            
            if (data.success) {
                console.log('AsesorTiempos: Tiempo actualizado en BD');
            }
            
        } catch (error) {
            console.error('AsesorTiempos: Error al actualizar tiempo:', error);
        }
    }

    /**
     * Iniciar pausa
     */
    async iniciarPausa(tipoPausa) {
        const sesion = window.asesorTiemposGlobal;
        
        if (!sesion.sesionId) {
            console.error('AsesorTiempos: No hay sesión activa');
            return;
        }
        
        try {
            const response = await fetch('index.php?action=iniciar_pausa', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    sesion_id: sesion.sesionId,
                    tipo_pausa: tipoPausa
                })
            });
            
            if (!response.ok) {
                throw new Error('Error al iniciar pausa');
            }
            
            const data = await response.json();
            
            if (data.success) {
                // Actualizar estado global y local
                sesion.estaPausado = true;
                sesion.tipoPausa = tipoPausa;
                this.estaPausado = true;
                this.tipoPausa = tipoPausa;
                
                // Guardar en localStorage
                this.sincronizarEstado();
                
                this.mostrarModalPausa(tipoPausa);
                console.log('AsesorTiempos: Pausa iniciada:', tipoPausa);
            }
            
        } catch (error) {
            console.error('AsesorTiempos: Error al iniciar pausa:', error);
        }
    }

    /**
     * Finalizar pausa
     */
    async finalizarPausa() {
        const sesion = window.asesorTiemposGlobal;
        
        if (!sesion.sesionId) {
            console.error('AsesorTiempos: No hay sesión activa');
            return;
        }
        
        try {
            const response = await fetch('index.php?action=finalizar_pausa', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    sesion_id: sesion.sesionId
                })
            });
            
            if (!response.ok) {
                throw new Error('Error al finalizar pausa');
            }
            
            const data = await response.json();
            
            if (data.success) {
                // Actualizar estado global y local
                sesion.estaPausado = false;
                sesion.tipoPausa = null;
                this.estaPausado = false;
                this.tipoPausa = null;
                
                // Guardar en localStorage
                this.sincronizarEstado();
                
                this.cerrarModalPausa();
                console.log('AsesorTiempos: Pausa finalizada');
            }
            
        } catch (error) {
            console.error('AsesorTiempos: Error al finalizar pausa:', error);
        }
    }

    /**
     * Mostrar modal de pausa
     */
    mostrarModalPausa(tipoPausa) {
        if (!this.elementos.modalPausa) {
            console.error('AsesorTiempos: Modal de pausa no encontrado');
            return;
        }
        
        this.elementos.modalPausa.style.display = 'flex';
        
        // Configurar texto del tipo de pausa
        const tipoTextoEl = this.elementos.modalPausa.querySelector('#tipo-pausa-texto');
        if (tipoTextoEl) {
            const textos = {
                'break': 'Break de 30 minutos',
                'almuerzo': 'Almuerzo de 1 hora',
                'bano': 'Baño de 15 minutos',
                'mantenimiento': 'Mantenimiento de 20 minutos'
            };
            tipoTextoEl.textContent = textos[tipoPausa] || 'Pausa activa';
        }
        
        // Configurar temporizador según tipo de pausa
        let tiempoPausa;
        switch(tipoPausa) {
            case 'break':
                tiempoPausa = 1800; // 30 minutos
                break;
            case 'almuerzo':
                tiempoPausa = 3600; // 1 hora
                break;
            case 'bano':
                tiempoPausa = 900; // 15 minutos
                break;
            case 'mantenimiento':
                tiempoPausa = 1200; // 20 minutos
                break;
            default:
                tiempoPausa = 1800; // Default 30 minutos
        }
        
        let tiempoRestante = tiempoPausa;
        
        const intervaloPausa = setInterval(() => {
            tiempoRestante--;
            
            const horas = Math.floor(tiempoRestante / 3600);
            const minutos = Math.floor((tiempoRestante % 3600) / 60);
            const segundos = tiempoRestante % 60;
            
            const tiempoFormato = [
                horas.toString().padStart(2, '0'),
                minutos.toString().padStart(2, '0'),
                segundos.toString().padStart(2, '0')
            ].join(':');
            
            const contadorPausa = this.elementos.modalPausa.querySelector('.tiempo-pausa');
            if (contadorPausa) {
                contadorPausa.textContent = tiempoFormato;
            }
            
            if (tiempoRestante <= 0) {
                clearInterval(intervaloPausa);
                this.finalizarPausa();
            }
        }, 1000);
    }

    /**
     * Cerrar modal de pausa
     */
    cerrarModalPausa() {
        if (this.elementos.modalPausa) {
            this.elementos.modalPausa.style.display = 'none';
        }
    }

    /**
     * Finalizar sesión
     */
    async finalizarSesion() {
        if (!this.sesionId) {
            console.warn('AsesorTiempos: No hay sesión para finalizar');
            return;
        }
        
        try {
            // Actualizar tiempo final
            await this.actualizarTiempoEnBaseDatos();
            
            const response = await fetch('index.php?action=finalizar_sesion_tiempo', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    sesion_id: this.sesionId
                })
            });
            
            if (!response.ok) {
                throw new Error('Error al finalizar sesión');
            }
            
            const data = await response.json();
            
            if (data.success) {
                console.log('AsesorTiempos: Sesión finalizada');
                this.limpiar();
            }
            
        } catch (error) {
            console.error('AsesorTiempos: Error al finalizar sesión:', error);
        }
    }

    /**
     * Limpiar intervalos y localStorage
     */
    limpiar() {
        if (this.intervaloReloj) {
            clearInterval(this.intervaloReloj);
        }
        
        if (this.intervaloActualizacion) {
            clearInterval(this.intervaloActualizacion);
        }
        
        // Limpiar localStorage
        try {
            localStorage.removeItem('asesorTiemposGlobal');
            console.log('AsesorTiempos: localStorage limpiado');
        } catch (e) {
            console.error('AsesorTiempos: Error al limpiar localStorage:', e);
        }
    }
}

// Inicializar cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    console.log('AsesorTiempos: Inicializando sistema de medición de tiempo');
    window.asesorTiempos = new AsesorTiempos();
});

// Guardar estado antes de cerrar la ventana
window.addEventListener('beforeunload', function() {
    if (window.asesorTiempos) {
        // Guardar estado actual en localStorage antes de cerrar
        window.asesorTiempos.sincronizarEstado();
        console.log('AsesorTiempos: Estado guardado en localStorage antes de cerrar');
    }
});

