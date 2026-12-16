document.addEventListener('DOMContentLoaded', function () {
    var body = document.body;
    var raiz = document.documentElement;

    // Modo claro / oscuro (claro por defecto, se recuerda la elección)
    document.querySelectorAll('[data-cambiar-tema]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            var tema = raiz.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            raiz.setAttribute('data-theme', tema);
            document.dispatchEvent(new CustomEvent('cambio-tema', { detail: tema }));
            try { localStorage.setItem('tema', tema); } catch (e) {}
        });
    });

    // Menú lateral en pantallas pequeñas
    var menuToggle = document.getElementById('menuToggle');
    var sidebar = document.getElementById('sidebar');
    var velo = document.getElementById('sidebarVelo');

    function alternarMenu(abrir) {
        if (!sidebar) return;
        sidebar.classList.toggle('abierto', abrir);
        if (velo) velo.classList.toggle('visible', abrir);
        if (menuToggle) menuToggle.setAttribute('aria-expanded', abrir ? 'true' : 'false');
    }

    if (menuToggle) {
        menuToggle.addEventListener('click', function () {
            alternarMenu(!sidebar.classList.contains('abierto'));
        });
    }
    if (velo) {
        velo.addEventListener('click', function () { alternarMenu(false); });
    }
    document.querySelectorAll('[data-cerrar-menu]').forEach(function (boton) {
        boton.addEventListener('click', function () { alternarMenu(false); });
    });

    // Submenús del menú lateral
    document.querySelectorAll('[data-submenu]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            var bloque = boton.closest('.nav-bloque');
            var abrir = !bloque.classList.contains('abierto');
            bloque.classList.toggle('abierto', abrir);
            boton.setAttribute('aria-expanded', abrir ? 'true' : 'false');
        });
    });

    // Curso elegido visible en la lista horizontal de cursos
    var cursoActivo = document.querySelector('.cursos-lista .curso-opcion.activo');
    if (cursoActivo) {
        var listaCursos = cursoActivo.parentElement;
        if (listaCursos.scrollWidth > listaCursos.clientWidth) {
            listaCursos.scrollLeft = cursoActivo.offsetLeft - listaCursos.offsetLeft - 12;
        }
    }

    // Fecha actual en la barra superior
    var fechaHoy = document.querySelector('[data-fecha-hoy]');
    if (fechaHoy) {
        var texto = new Date().toLocaleDateString('es-PE', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        fechaHoy.textContent = texto.charAt(0).toUpperCase() + texto.slice(1);
    }

    // Números que cuentan desde cero
    var sinMovimiento = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.querySelectorAll('[data-contar]').forEach(function (el) {
        var destino = parseFloat(el.getAttribute('data-contar'));
        var decimales = parseInt(el.getAttribute('data-decimales') || '0', 10);
        if (isNaN(destino) || sinMovimiento) return;
        var inicio = null;
        var duracion = 1100;
        function paso(t) {
            if (inicio === null) inicio = t;
            var avance = Math.min((t - inicio) / duracion, 1);
            var suave = 1 - Math.pow(1 - avance, 3);
            el.textContent = (destino * suave).toFixed(decimales);
            if (avance < 1) requestAnimationFrame(paso);
        }
        el.textContent = (0).toFixed(decimales);
        requestAnimationFrame(paso);
    });

    // Alternar entre gráfica y tabla de datos
    document.querySelectorAll('[data-alternar-tabla]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            var tabla = document.getElementById(boton.getAttribute('data-alternar-tabla'));
            var grafico = document.querySelector('[data-grafico-de="' + boton.getAttribute('data-alternar-tabla') + '"]');
            if (!tabla) return;
            var verTabla = tabla.hidden;
            tabla.hidden = !verTabla;
            if (grafico) grafico.hidden = verTabla;
            boton.setAttribute('aria-pressed', verTabla ? 'true' : 'false');
            boton.innerHTML = verTabla ? '<i class="fas fa-chart-simple"></i> Ver gráfica' : '<i class="fas fa-table"></i> Ver tabla';
        });
    });

    // Avisos
    document.querySelectorAll('.alerta-cerrar').forEach(function (boton) {
        boton.addEventListener('click', function () {
            boton.closest('.alerta').remove();
        });
    });

    // Modales: el botón que abre copia sus data-* en los campos [data-valor] y [data-texto]
    var modalAbierto = null;
    var ultimoFoco = null;

    function hoyISO() {
        var d = new Date();
        d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
        return d.toISOString().slice(0, 10);
    }

    function abrirModal(modal, origen) {
        var form = modal.querySelector('form');
        if (form) form.reset();

        modal.querySelectorAll('[data-hoy]').forEach(function (campo) { campo.value = hoyISO(); });

        if (origen) {
            modal.querySelectorAll('[data-valor]').forEach(function (campo) {
                var clave = campo.getAttribute('data-valor');
                if (origen.dataset[clave] !== undefined) campo.value = origen.dataset[clave];
            });
            modal.querySelectorAll('[data-texto]').forEach(function (el) {
                var clave = el.getAttribute('data-texto');
                if (origen.dataset[clave] !== undefined) el.textContent = origen.dataset[clave];
            });
        }

        ultimoFoco = document.activeElement;
        modal.hidden = false;
        body.classList.add('sin-scroll');
        modalAbierto = modal;
        var primero = modal.querySelector('input:not([type="hidden"]), select, textarea');
        if (primero) primero.focus();
    }

    function cerrarModal() {
        if (!modalAbierto) return;
        modalAbierto.hidden = true;
        modalAbierto = null;
        body.classList.remove('sin-scroll');
        if (ultimoFoco) ultimoFoco.focus();
    }

    document.querySelectorAll('.modal[data-abrir-al-cargar]').forEach(function (modal) {
        abrirModal(modal, null);
    });

    document.querySelectorAll('[data-abrir-modal]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            var modal = document.getElementById(boton.getAttribute('data-abrir-modal'));
            if (modal) abrirModal(modal, boton);
        });
    });

    document.querySelectorAll('.modal').forEach(function (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal || e.target.closest('[data-cerrar-modal]')) cerrarModal();
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            cerrarModal();
            alternarMenu(false);
        }
    });

    // Selectores que envían su formulario al cambiar
    document.querySelectorAll('[data-enviar-al-cambiar]').forEach(function (select) {
        select.addEventListener('change', function () {
            // Al cambiar de curso se descarta la selección dependiente
            if (select.name === 'curso') {
                select.form.querySelectorAll('select:not([name="curso"])').forEach(function (s) { s.disabled = true; });
            }
            select.form.submit();
        });
    });

    // Confirmación antes de enviar
    var modalConfirmar = null;
    var formPendiente = null;

    function crearModalConfirmar() {
        modalConfirmar = document.createElement('div');
        modalConfirmar.className = 'modal';
        modalConfirmar.hidden = true;
        modalConfirmar.setAttribute('role', 'alertdialog');
        modalConfirmar.setAttribute('aria-modal', 'true');
        modalConfirmar.setAttribute('aria-labelledby', 'confirmarTitulo');
        modalConfirmar.innerHTML =
            '<div class="modal-caja glass modal-confirmar">' +
                '<span class="confirmar-icono"><i class="fas fa-triangle-exclamation"></i></span>' +
                '<h3 id="confirmarTitulo"></h3>' +
                '<p class="confirmar-texto"></p>' +
                '<div class="botones">' +
                    '<button type="button" class="btn btn-secundario" data-cerrar-modal>Cancelar</button>' +
                    '<button type="button" class="btn btn-peligro" data-aceptar><i class="fas fa-trash"></i> <span></span></button>' +
                '</div>' +
            '</div>';
        document.body.appendChild(modalConfirmar);

        modalConfirmar.addEventListener('click', function (e) {
            if (e.target === modalConfirmar || e.target.closest('[data-cerrar-modal]')) {
                formPendiente = null;
                cerrarModal();
            }
        });
        modalConfirmar.querySelector('[data-aceptar]').addEventListener('click', function () {
            var form = formPendiente;
            formPendiente = null;
            cerrarModal();
            if (form) form.submit();
        });
    }

    document.querySelectorAll('form[data-confirmar]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!modalConfirmar) crearModalConfirmar();
            formPendiente = form;
            modalConfirmar.querySelector('h3').textContent = form.getAttribute('data-confirmar-titulo') || 'Confirmar acción';
            modalConfirmar.querySelector('.confirmar-texto').textContent = form.getAttribute('data-confirmar');
            modalConfirmar.querySelector('[data-aceptar] span').textContent = form.getAttribute('data-confirmar-boton') || 'Eliminar';
            abrirModal(modalConfirmar, null);
            modalConfirmar.querySelector('[data-cerrar-modal]').focus();
        });
    });

    // Aviso al salir con cambios sin guardar
    var hayCambios = false;
    document.querySelectorAll('form[data-avisar-cambios]').forEach(function (form) {
        var marcarCambio = function (e) {
            if (!e.target.closest('[data-filtrar-tabla]')) hayCambios = true;
        };
        form.addEventListener('input', marcarCambio);
        form.addEventListener('change', marcarCambio);
        form.addEventListener('submit', function () { hayCambios = false; });
    });
    window.addEventListener('beforeunload', function (e) {
        if (hayCambios) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    // Evita envíos duplicados
    document.querySelectorAll('form[data-enviar-una-vez]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.enviando) {
                e.preventDefault();
                return;
            }
            form.dataset.enviando = '1';
            form.querySelectorAll('button[type="submit"]').forEach(function (b) {
                b.disabled = true;
                b.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
            });
        });
    });

    // Registro de notas con botones AD / A / B / C
    var filasNota = document.querySelectorAll('[data-fila-nota]');
    var contador = document.getElementById('contadorNotas');
    var avisoCambios = document.getElementById('avisoCambios');

    function notaElegida(fila) {
        var marcado = fila.querySelector('.pildora-radio:checked');
        return marcado ? marcado.value : '';
    }

    function actualizarFilaNota(fila) {
        var estado = fila.querySelector('[data-estado-nota]');
        if (!estado) return;
        var guardado = estado.getAttribute('data-guardado');
        var actual = notaElegida(fila);
        if (actual === guardado) {
            estado.className = 'estado ' + (actual ? 'estado-ok' : 'estado-neutro');
            estado.innerHTML = actual ? '<i class="fas fa-circle-check"></i> Calificado' : '<i class="fas fa-clock"></i> Pendiente';
        } else {
            estado.className = 'estado estado-alerta';
            estado.innerHTML = '<i class="fas fa-pen"></i> Sin guardar';
        }
    }

    function actualizarResumenNotas() {
        if (contador) {
            var conNota = Array.prototype.filter.call(filasNota, function (f) { return notaElegida(f) !== ''; }).length;
            contador.textContent = conNota + ' de ' + filasNota.length + ' con nota';
        }
        if (avisoCambios) {
            var cambios = Array.prototype.some.call(filasNota, function (f) {
                var estado = f.querySelector('[data-estado-nota]');
                return estado && notaElegida(f) !== estado.getAttribute('data-guardado');
            });
            avisoCambios.hidden = !cambios;
        }
    }

    filasNota.forEach(function (fila) {
        fila.addEventListener('change', function () {
            actualizarFilaNota(fila);
            actualizarResumenNotas();
        });
    });
    actualizarResumenNotas();

    document.querySelectorAll('[data-completar-nota]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            var nota = boton.getAttribute('data-completar-nota');
            var cambiadas = 0;
            filasNota.forEach(function (fila) {
                if (fila.hidden || notaElegida(fila) !== '') return;
                var radio = fila.querySelector('.pildora-radio[value="' + nota + '"]');
                if (radio) {
                    radio.checked = true;
                    actualizarFilaNota(fila);
                    cambiadas++;
                }
            });
            if (cambiadas) hayCambios = true;
            actualizarResumenNotas();
        });
    });

    // Filtro de filas por texto
    // Quita tildes para que la búsqueda no dependa de ellas
    var marcasTilde = new RegExp('[' + String.fromCharCode(0x300) + '-' + String.fromCharCode(0x36f) + ']', 'g');
    var normalizar = function (texto) {
        return texto.toLowerCase().normalize('NFD').replace(marcasTilde, '');
    };
    document.querySelectorAll('[data-filtrar-tabla]').forEach(function (campo) {
        var tablas = campo.getAttribute('data-filtrar-tabla').split(' ').map(function (id) {
            return document.getElementById(id);
        }).filter(Boolean);
        if (!tablas.length) return;
        campo.addEventListener('input', function () {
            var buscado = normalizar(campo.value.trim());
            tablas.forEach(function (tabla) {
                var sinResultados = tabla.querySelector('.fila-sin-resultados');
                var visibles = 0;
                tabla.querySelectorAll('tbody tr').forEach(function (fila) {
                    if (fila === sinResultados) return;
                    var coincide = buscado === '' || normalizar(fila.textContent).indexOf(buscado) !== -1;
                    fila.hidden = !coincide;
                    if (coincide) visibles++;
                });
                if (sinResultados) sinResultados.hidden = visibles > 0;
            });
        });
        // Evita que Enter en el buscador envíe el formulario
        campo.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') e.preventDefault();
        });
    });

    // Los avisos de éxito se ocultan solos
    document.querySelectorAll('.alerta-exito').forEach(function (alerta) {
        setTimeout(function () {
            alerta.classList.add('alerta-saliendo');
            setTimeout(function () { alerta.remove(); }, 300);
        }, 6000);
    });

    // Lista de cotejo
    function actualizarFila(fila) {
        var casillas = fila.querySelectorAll('input[type="checkbox"]');
        var marcadas = Array.prototype.filter.call(casillas, function (c) { return c.checked; }).length;
        var total = casillas.length;
        var porcentaje = total ? Math.round(marcadas / total * 100) : 0;
        var etiqueta = fila.querySelector('[data-resultado-porcentaje]');
        var barra = fila.querySelector('[data-resultado-barra]');
        var texto = fila.querySelector('[data-resultado-texto]');

        if (etiqueta) {
            etiqueta.textContent = porcentaje + '%';
            etiqueta.className = 'estado ' + (porcentaje >= 90 ? 'estado-ok' : porcentaje >= 50 ? 'estado-alerta' : 'estado-peligro');
        }
        if (barra) barra.style.width = porcentaje + '%';
        if (texto) texto.textContent = marcadas + '/' + total;
    }

    function marcarFila(fila, valor) {
        fila.querySelectorAll('input[type="checkbox"]').forEach(function (c) { c.checked = valor; });
        actualizarFila(fila);
        hayCambios = true;
    }

    document.querySelectorAll('[data-fila-cotejo]').forEach(function (fila) {
        fila.addEventListener('change', function () { actualizarFila(fila); });
        fila.querySelectorAll('[data-marcar-fila]').forEach(function (boton) {
            boton.addEventListener('click', function () {
                marcarFila(fila, boton.getAttribute('data-marcar-fila') === '1');
            });
        });
    });

    document.querySelectorAll('[data-marcar-todo]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            var valor = boton.getAttribute('data-marcar-todo') === '1';
            document.querySelectorAll('[data-fila-cotejo]').forEach(function (fila) {
                if (!fila.hidden) marcarFila(fila, valor);
            });
        });
    });

    // Vistas del reporte
    var botonesVista = document.querySelectorAll('[data-vista]');
    botonesVista.forEach(function (boton) {
        boton.addEventListener('click', function () {
            botonesVista.forEach(function (b) {
                var activo = b === boton;
                b.classList.toggle('activo', activo);
                b.setAttribute('aria-selected', activo ? 'true' : 'false');
                var vista = document.getElementById(b.getAttribute('data-vista'));
                if (vista) vista.hidden = !activo;
            });
        });
    });

    document.querySelectorAll('[data-imprimir]').forEach(function (boton) {
        boton.addEventListener('click', function () { window.print(); });
    });

    // Login: mostrar contraseña y copiar datos de prueba
    document.querySelectorAll('[data-ver-clave]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            var campo = document.getElementById(boton.getAttribute('data-ver-clave'));
            if (!campo) return;
            var mostrar = campo.type === 'password';
            campo.type = mostrar ? 'text' : 'password';
            boton.innerHTML = '<i class="fas ' + (mostrar ? 'fa-eye-slash' : 'fa-eye') + '"></i>';
            boton.setAttribute('aria-label', mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña');
        });
    });

    document.querySelectorAll('[data-copiar]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            var texto = boton.getAttribute('data-copiar');
            var listo = function () {
                boton.innerHTML = '<i class="fas fa-check"></i>';
                boton.classList.add('copiado');
                setTimeout(function () {
                    boton.innerHTML = '<i class="fas fa-copy"></i>';
                    boton.classList.remove('copiado');
                }, 1500);
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(texto).then(listo);
            } else {
                var campo = document.createElement('textarea');
                campo.value = texto;
                document.body.appendChild(campo);
                campo.select();
                document.execCommand('copy');
                campo.remove();
                listo();
            }
        });
    });
});
