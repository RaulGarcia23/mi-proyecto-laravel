import * as bootstrap from 'bootstrap';
import Chart from 'chart.js/auto';

window.bootstrap = bootstrap;

const aplicarColoresGraficas = () => {
    const estilos = getComputedStyle(document.body);
    Chart.defaults.color = estilos.getPropertyValue('--bs-secondary-color').trim() || '#6c757d';
    Chart.defaults.borderColor = estilos.getPropertyValue('--bs-border-color-translucent').trim() || 'rgba(0,0,0,.1)';
};

const inicializarTema = () => {
    const botones = document.querySelectorAll('[data-alternar-tema]');
    if (!botones.length) return;
    const pintarIcono = () => {
        const oscuro = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        botones.forEach((boton) => {
            boton.querySelector('i').className = oscuro ? 'bi bi-sun' : 'bi bi-moon-stars';
        });
    };
    botones.forEach((boton) => boton.addEventListener('click', () => {
        const nuevo = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-bs-theme', nuevo);
        localStorage.setItem('tema', nuevo);
        pintarIcono();
        aplicarColoresGraficas();
        Object.values(Chart.instances).forEach((grafico) => {
            if (grafico.$paleta) {
                grafico.data.datasets[0].backgroundColor = grafico.config.type === 'bar' ? paleta()[0] : paleta();
            }
            grafico.update();
        });
    }));
    pintarIcono();
};

const inicializarVerContrasena = () => {
    document.querySelectorAll('input[type="password"]').forEach((entrada) => {
        let contenedor = entrada.parentElement;
        if (!contenedor?.classList.contains('form-floating')) {
            contenedor = document.createElement('div');
            entrada.before(contenedor);
            contenedor.appendChild(entrada);
        }
        contenedor.classList.add('campo-contrasena');

        const boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'boton-ojo';
        boton.innerHTML = '<i class="bi bi-eye"></i>';
        const pintar = (visible) => {
            boton.querySelector('i').className = visible ? 'bi bi-eye-slash' : 'bi bi-eye';
            boton.setAttribute('aria-label', visible ? 'Ocultar contraseña' : 'Mostrar contraseña');
            boton.title = boton.getAttribute('aria-label');
        };
        boton.addEventListener('click', () => {
            const visible = entrada.type === 'password';
            entrada.type = visible ? 'text' : 'password';
            pintar(visible);
            entrada.focus();
        });
        entrada.form?.addEventListener('submit', () => {
            entrada.type = 'password';
            pintar(false);
        });
        pintar(false);
        entrada.after(boton);
    });
};

const inicializarEstilo = () => {
    const boton = document.querySelector('[data-alternar-estilo]');
    if (!boton) return;
    const pintarIcono = () => {
        const cristal = document.documentElement.getAttribute('data-estilo') === 'cristal';
        boton.querySelector('i').className = cristal ? 'bi bi-stars' : 'bi bi-square';
    };
    boton.addEventListener('click', () => {
        const nuevo = document.documentElement.getAttribute('data-estilo') === 'cristal' ? 'clasico' : 'cristal';
        document.documentElement.setAttribute('data-estilo', nuevo);
        localStorage.setItem('estilo', nuevo);
        pintarIcono();
    });
    pintarIcono();
};

const inicializarBusqueda = () => {
    const modal = document.getElementById('modal-busqueda');
    const entrada = modal?.querySelector('[data-busqueda-global]');
    const contenedor = modal?.querySelector('[data-resultados-busqueda]');
    if (!modal || !entrada || !contenedor) return;

    const instancia = bootstrap.Modal.getOrCreateInstance(modal);
    let indice = -1;
    let temporizador;
    let peticion;

    const enlaces = () => [...contenedor.querySelectorAll('a.resultado')];
    const marcar = (nuevo) => {
        const lista = enlaces();
        if (!lista.length) return;
        indice = (nuevo + lista.length) % lista.length;
        lista.forEach((a, i) => a.classList.toggle('activo', i === indice));
        lista[indice].scrollIntoView({ block: 'nearest' });
    };

    const mensaje = (texto) => {
        contenedor.replaceChildren();
        const p = document.createElement('p');
        p.className = 'text-muted small px-3 mb-0';
        p.textContent = texto;
        contenedor.appendChild(p);
    };

    const pintar = (resultados) => {
        contenedor.replaceChildren();
        indice = -1;
        if (!resultados.length) {
            mensaje('Sin resultados.');
            return;
        }
        let grupoActual = null;
        resultados.forEach((r) => {
            if (r.grupo !== grupoActual) {
                grupoActual = r.grupo;
                const cabecera = document.createElement('div');
                cabecera.className = 'grupo';
                cabecera.textContent = r.grupo;
                contenedor.appendChild(cabecera);
            }
            const a = document.createElement('a');
            a.className = 'resultado';
            a.href = r.url;
            const icono = document.createElement('i');
            icono.className = `bi bi-${r.icono}`;
            const texto = document.createElement('div');
            const titulo = document.createElement('div');
            titulo.textContent = r.titulo;
            texto.appendChild(titulo);
            if (r.detalle) {
                const detalle = document.createElement('small');
                detalle.textContent = r.detalle;
                texto.appendChild(detalle);
            }
            a.append(icono, texto);
            contenedor.appendChild(a);
        });
        marcar(0);
    };

    entrada.addEventListener('input', () => {
        clearTimeout(temporizador);
        const texto = entrada.value.trim();
        if (texto.length < 2) {
            mostrarRecientes();
            return;
        }
        temporizador = setTimeout(async () => {
            peticion?.abort();
            peticion = new AbortController();
            try {
                const respuesta = await fetch(`${entrada.dataset.url}?q=${encodeURIComponent(texto)}`, {
                    headers: { Accept: 'application/json' },
                    signal: peticion.signal,
                });
                pintar(await respuesta.json());
            } catch (error) {
                if (error.name !== 'AbortError') mensaje('No se pudo completar la búsqueda.');
            }
        }, 200);
    });

    entrada.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown') { e.preventDefault(); marcar(indice + 1); }
        if (e.key === 'ArrowUp') { e.preventDefault(); marcar(indice - 1); }
        if (e.key === 'Enter') {
            e.preventDefault();
            const destino = enlaces()[indice];
            if (destino) window.location.href = destino.href;
        }
    });

    const mostrarRecientes = () => {
        const recientes = leerRecientes();
        if (!recientes.length) {
            mensaje('Escribe al menos 2 caracteres. Usa ↑ ↓ para moverte e Intro para abrir.');
            return;
        }
        pintar(recientes.map((r) => ({ ...r, grupo: 'Visitados recientemente' })));
    };

    modal.addEventListener('show.bs.modal', () => {
        if (entrada.value.trim().length < 2) mostrarRecientes();
    });
    modal.addEventListener('shown.bs.modal', () => entrada.focus());

    document.addEventListener('keydown', (e) => {
        const escribiendo = ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName);
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            instancia.show();
        } else if (e.key === '/' && !escribiendo) {
            e.preventDefault();
            instancia.show();
        }
    });
};

const CLAVE_RECIENTES = 'recientes';

const leerRecientes = () => {
    try {
        const lista = JSON.parse(localStorage.getItem(CLAVE_RECIENTES) || '[]');
        return Array.isArray(lista) ? lista.filter((r) => r && typeof r.url === 'string' && r.url.startsWith('/')) : [];
    } catch {
        return [];
    }
};

const registrarVisita = () => {
    const ruta = window.location.pathname;
    if (ruta === '/gestion' || /\/(editar|nuevo|nueva|revisar)$/.test(ruta) || !document.querySelector('.sidebar')) return;
    const titulo = (document.querySelector('.cabecera-pagina h1')?.textContent || document.title.split(' · ')[0]).trim();
    if (!titulo) return;
    const icono = /^\/hermanos\/\d+$/.test(ruta)
        ? 'person'
        : (document.querySelector('.sidebar .nav-link.active i')?.className.match(/bi-([\w-]+)/)?.[1] || 'clock-history');
    const url = ruta + window.location.search;
    const lista = [{ titulo, url, icono, detalle: null }, ...leerRecientes().filter((r) => r.url !== url)].slice(0, 8);
    localStorage.setItem(CLAVE_RECIENTES, JSON.stringify(lista));
};

const inicializarConfirmaciones = () => {
    let modal;
    let instancia;
    let pendiente = null;

    const crear = () => {
        modal = document.createElement('div');
        modal.className = 'modal fade modal-confirmar';
        modal.tabIndex = -1;
        modal.setAttribute('aria-hidden', 'true');
        modal.innerHTML = `
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body d-flex gap-3 align-items-start">
                        <div class="icono-confirmar"><i class="bi"></i></div>
                        <div class="pt-1">
                            <h5 class="modal-title mb-1" data-titulo></h5>
                            <p class="mb-0 text-body-secondary" data-mensaje></p>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn" data-aceptar></button>
                    </div>
                </div>
            </div>`;
        document.body.appendChild(modal);
        instancia = bootstrap.Modal.getOrCreateInstance(modal);
        modal.querySelector('[data-aceptar]').addEventListener('click', () => {
            const accion = pendiente;
            pendiente = null;
            instancia.hide();
            accion?.();
        });
        modal.addEventListener('shown.bs.modal', () => modal.querySelector('[data-aceptar]').focus());
        modal.addEventListener('hidden.bs.modal', () => { pendiente = null; });
    };

    document.addEventListener('submit', (evento) => {
        const form = evento.target;
        const pulsado = evento.submitter;
        if (!(form instanceof HTMLFormElement) || !(form.hasAttribute('data-confirmar') || pulsado?.hasAttribute('data-confirmar'))) return;
        if (form.dataset.confirmado === '1') {
            delete form.dataset.confirmado;
            return;
        }
        evento.preventDefault();
        if (!modal) crear();

        const borrar = /^delete$/i.test(form.querySelector('input[name="_method"]')?.value || '');
        const peligro = borrar || (pulsado ? pulsado.matches('.btn-danger, .btn-outline-danger') : !!form.querySelector('.btn-danger, .btn-outline-danger'));
        modal.querySelector('[data-titulo]').textContent = borrar ? '¿Eliminar?' : '¿Seguro?';
        modal.querySelector('[data-mensaje]').textContent = pulsado?.dataset.confirmar || form.dataset.confirmar;
        modal.querySelector('.icono-confirmar').classList.toggle('peligro', peligro);
        modal.querySelector('.icono-confirmar i').className = `bi ${peligro ? 'bi-exclamation-triangle' : 'bi-question-circle'}`;
        const aceptar = modal.querySelector('[data-aceptar]');
        aceptar.className = `btn ${peligro ? 'btn-danger' : 'btn-primary'}`;
        aceptar.textContent = pulsado?.dataset.confirmarBoton || form.dataset.confirmarBoton || (borrar ? 'Sí, eliminar' : 'Aceptar');

        const boton = evento.submitter && evento.submitter.form === form ? evento.submitter : undefined;
        pendiente = () => {
            form.dataset.confirmado = '1';
            form.requestSubmit(boton);
        };
        instancia.show();
    }, true);
};

const inicializarCopiar = () => {
    document.querySelectorAll('[data-copiar]').forEach((boton) => {
        boton.addEventListener('click', async () => {
            const origen = document.querySelector(boton.dataset.copiar);
            if (!origen) return;
            await navigator.clipboard.writeText(origen.value ?? origen.textContent);
            const original = boton.innerHTML;
            boton.textContent = '¡Copiado!';
            setTimeout(() => { boton.innerHTML = original; }, 1500);
        });
    });
};

const colores = ['#861117', '#24296b', '#d4a72c', '#2e7d5b', '#8e4a6b', '#c0392b', '#6c757d', '#e07a5f', '#3d405b', '#81b29a', '#f2cc8f'];
const coloresOscuro = ['#d0555d', '#7f88e3', '#e8c45c', '#5fbf8f', '#c27ba0', '#ef7b6c', '#a3a9b1', '#f0a07f', '#9096c9', '#9fd3b8', '#f6d9a6'];
const paleta = () => (document.documentElement.getAttribute('data-bs-theme') === 'dark' ? coloresOscuro : colores);
const equivalentesOscuro = { '#861117': '#d0555d', '#b3261e': '#ef7b6c', '#2e7d5b': '#5fbf8f', '#24296b': '#7f88e3' };
const colorSerie = (color) => (document.documentElement.getAttribute('data-bs-theme') === 'dark' ? equivalentesOscuro[color] || color : color);

const euros = new Intl.NumberFormat('es-ES', { style: 'currency', currency: 'EUR' });
const eurosRedondo = new Intl.NumberFormat('es-ES', { style: 'currency', currency: 'EUR', maximumFractionDigits: 0 });

const inicializarFormularioMovimiento = (formulario) => {
    const tipos = formulario.querySelectorAll('input[name="tipo"]');
    const categoria = formulario.querySelector('#categoria_id');
    const conIva = formulario.querySelector('#con_iva');
    const bloqueIva = formulario.querySelector('[data-bloque-iva]');
    const bloqueSinIva = formulario.querySelector('[data-bloque-sin-iva]');
    const base = formulario.querySelector('#base_imponible');
    const porcentaje = formulario.querySelector('#iva_porcentaje');

    const tipoActual = () => formulario.querySelector('input[name="tipo"]:checked')?.value;

    const filtrarCategorias = () => {
        const tipo = tipoActual();
        categoria.querySelectorAll('option[data-tipo]').forEach((opcion) => {
            const visible = opcion.dataset.tipo === tipo;
            opcion.hidden = !visible;
            opcion.disabled = !visible;
            if (!visible && opcion.selected) {
                categoria.value = '';
            }
        });
    };

    const recalcular = () => {
        const valorBase = parseFloat((base.value || '0').replace(',', '.')) || 0;
        const valorPorcentaje = parseFloat((porcentaje.value || '0').replace(',', '.')) || 0;
        const iva = Math.round(valorBase * valorPorcentaje) / 100;
        formulario.querySelector('[data-iva-calculado]').textContent = euros.format(iva);
        formulario.querySelector('[data-total-calculado]').textContent = euros.format(valorBase + iva);
    };

    const alternarIva = () => {
        bloqueIva.classList.toggle('d-none', !conIva.checked);
        bloqueSinIva.classList.toggle('d-none', conIva.checked);
        recalcular();
    };

    tipos.forEach((radio) => radio.addEventListener('change', filtrarCategorias));
    conIva.addEventListener('change', alternarIva);
    base.addEventListener('input', recalcular);
    porcentaje.addEventListener('input', recalcular);
    filtrarCategorias();
    alternarIva();
};

const inicializarZonaSubida = (zona) => {
    const entrada = zona.querySelector('input[type="file"]');
    const nombre = zona.querySelector('[data-nombre-fichero]');
    const mostrar = () => {
        nombre.textContent = entrada.files.length ? `Seleccionado: ${entrada.files[0].name}` : '';
        zona.classList.toggle('con-fichero', entrada.files.length > 0);
    };

    ['dragenter', 'dragover'].forEach((evento) => zona.addEventListener(evento, (e) => {
        e.preventDefault();
        zona.classList.add('arrastrando');
    }));
    ['dragleave', 'drop'].forEach((evento) => zona.addEventListener(evento, (e) => {
        e.preventDefault();
        zona.classList.remove('arrastrando');
    }));
    zona.addEventListener('drop', (e) => {
        if (e.dataTransfer?.files.length) {
            entrada.files = e.dataTransfer.files;
            mostrar();
        }
    });
    entrada.addEventListener('change', mostrar);
};

const inicializarPlantillasReunion = (formulario) => {
    const plantillas = JSON.parse(formulario.dataset.plantillasReunion || '{}');
    const tipo = formulario.querySelector('#tipo');
    const titulo = formulario.querySelector('#titulo');
    const orden = formulario.querySelector('#orden_del_dia');
    let anterior = tipo.value;

    tipo.addEventListener('change', () => {
        const ordenAnterior = (plantillas.orden?.[anterior] || []).join('\n');
        if (orden.value.trim() === '' || orden.value.trim() === ordenAnterior) {
            orden.value = (plantillas.orden?.[tipo.value] || []).join('\n');
        }
        if (titulo.value.trim() === '' || titulo.value === plantillas.titulos?.[anterior]) {
            titulo.value = plantillas.titulos?.[tipo.value] || '';
        }
        anterior = tipo.value;
    });
};

const inicializarMenuGrupos = () => {
    const menu = document.querySelector('.sidebar');
    const zona = menu?.querySelector('[data-menu-grupos]');
    if (!zona) return;

    let guardado = {};
    try {
        guardado = JSON.parse(localStorage.getItem('menu-grupos') || '{}') || {};
    } catch {
        guardado = {};
    }

    const marcar = (grupo, abierto) => {
        grupo.classList.toggle('abierto', abierto);
        grupo.querySelector('.seccion')?.setAttribute('aria-expanded', abierto ? 'true' : 'false');
    };

    menu.classList.add('sin-transicion');
    zona.querySelectorAll('.grupo-menu').forEach((grupo) => {
        const clave = grupo.dataset.grupo;
        if (!grupo.hasAttribute('data-actual') && typeof guardado[clave] === 'boolean') {
            marcar(grupo, guardado[clave]);
        }
        grupo.querySelector('.seccion')?.addEventListener('click', () => {
            const abierto = !grupo.classList.contains('abierto');
            marcar(grupo, abierto);
            guardado[clave] = abierto;
            localStorage.setItem('menu-grupos', JSON.stringify(guardado));
        });
    });

    const activo = zona.querySelector('.nav-link.active');
    if (activo && activo.offsetTop + activo.offsetHeight > zona.clientHeight) {
        zona.scrollTop = activo.offsetTop - zona.clientHeight / 2;
    }
    requestAnimationFrame(() => requestAnimationFrame(() => menu.classList.remove('sin-transicion')));
};

const inicializarCuentaAtras = () => {
    document.querySelectorAll('[data-cuenta-atras]').forEach((caja) => {
        const objetivo = new Date(caja.dataset.cuentaAtras).getTime();
        if (Number.isNaN(objetivo)) return;
        const pintar = () => {
            const resto = Math.max(0, objetivo - Date.now());
            const valores = {
                dias: Math.floor(resto / 86400000),
                horas: Math.floor(resto / 3600000) % 24,
                minutos: Math.floor(resto / 60000) % 60,
            };
            Object.entries(valores).forEach(([clave, valor]) => {
                const celda = caja.querySelector(`[data-unidad="${clave}"]`);
                if (celda) celda.textContent = String(valor);
            });
        };
        pintar();
        setInterval(pintar, 30000);
    });
};

document.addEventListener('DOMContentLoaded', () => {
    aplicarColoresGraficas();
    inicializarTema();
    inicializarEstilo();
    inicializarVerContrasena();
    inicializarMenuGrupos();
    inicializarConfirmaciones();
    registrarVisita();
    inicializarBusqueda();
    inicializarCopiar();
    inicializarCuentaAtras();
    document.querySelectorAll('form[data-plantillas-reunion]').forEach(inicializarPlantillasReunion);
    document.querySelectorAll('[data-toast-auto]').forEach((el) => bootstrap.Toast.getOrCreateInstance(el, { delay: 4500 }).show());

    document.querySelectorAll('.tarjeta-dato .etiqueta').forEach((etiqueta) => {
        if (etiqueta.scrollWidth > etiqueta.clientWidth && !etiqueta.title) etiqueta.title = etiqueta.textContent.trim();
    });

    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => new bootstrap.Tooltip(el));

    const menu = document.querySelector('.sidebar');
    const velo = document.createElement('div');
    velo.className = 'velo-menu';
    document.body.appendChild(velo);
    const alternarMenu = (abrir) => {
        menu?.classList.toggle('abierta', abrir);
        document.body.classList.toggle('menu-abierto', abrir);
    };
    document.querySelector('[data-alternar-menu]')?.addEventListener('click', () => alternarMenu(!menu?.classList.contains('abierta')));
    velo.addEventListener('click', () => alternarMenu(false));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && menu?.classList.contains('abierta')) alternarMenu(false);
    });

    document.querySelectorAll('[data-autoenviar]').forEach((control) => {
        control.addEventListener('change', () => control.form?.submit());
    });

    document.querySelectorAll('.modal[data-modal-accion]').forEach((modal) => {
        modal.addEventListener('show.bs.modal', (evento) => {
            const boton = evento.relatedTarget;
            const formulario = modal.querySelector('form');
            const titulo = modal.querySelector('[data-modal-titulo]');
            if ('reiniciar' in modal.dataset) {
                formulario?.reset();
            }
            if (boton?.dataset.accion && formulario) {
                formulario.action = boton.dataset.accion;
            }
            if (boton?.dataset.titulo && titulo) {
                titulo.textContent = boton.dataset.titulo;
            }
            if (!boton || !formulario) return;
            if ('marcar' in boton.dataset) {
                formulario.querySelectorAll('input[type="checkbox"][data-marcable]').forEach((casilla) => {
                    casilla.checked = casilla.value === boton.dataset.marcar;
                });
            }
            Object.entries(boton.dataset).filter(([clave]) => clave.startsWith('campo')).forEach(([clave, valor]) => {
                const nombre = clave.slice(5).replace(/^./, (letra) => letra.toLowerCase());
                const campos = [...formulario.querySelectorAll(`[name="${nombre}"]`)];
                campos.forEach((campo) => {
                    if (campo.type === 'checkbox') {
                        campo.checked = valor === '1';
                    } else if (campo.type !== 'hidden' || campos.length === 1) {
                        campo.value = valor;
                    }
                });
            });
        });
    });

    document.querySelectorAll('[data-marcar-todos]').forEach((maestra) => {
        maestra.addEventListener('change', () => {
            document.querySelectorAll(`input[type="checkbox"][name="${maestra.dataset.marcarTodos}"]`).forEach((casilla) => {
                casilla.checked = maestra.checked;
            });
        });
    });

    const costalero = document.querySelector('#costalero');
    const bloqueTrono = document.querySelector('[data-bloque-trono]');
    if (costalero && bloqueTrono) {
        const actualizar = () => bloqueTrono.classList.toggle('d-none', !costalero.checked);
        costalero.addEventListener('change', actualizar);
        actualizar();
    }

    document.querySelectorAll('canvas[data-grafico]').forEach((lienzo) => {
        const datos = JSON.parse(lienzo.dataset.valores || '{}');
        const tipo = lienzo.dataset.grafico;
        const grafico = new Chart(lienzo, {
            type: tipo,
            data: {
                labels: Object.keys(datos),
                datasets: [{
                    label: lienzo.dataset.etiqueta || '',
                    data: Object.values(datos),
                    backgroundColor: tipo === 'bar' ? paleta()[0] : paleta(),
                    borderRadius: tipo === 'bar' ? 6 : 0,
                    borderWidth: tipo === 'bar' ? 0 : 2,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: tipo !== 'bar', position: 'bottom' },
                    tooltip: 'moneda' in lienzo.dataset ? { callbacks: { label: (c) => ` ${c.label}: ${euros.format(c.parsed)}` } } : {},
                },
                scales: tipo === 'bar' ? { y: { beginAtZero: true, ticks: { precision: 0 } } } : {},
            },
        });
        grafico.$paleta = true;
    });

    document.querySelectorAll('canvas[data-grafico-series]').forEach((lienzo) => {
        const datos = JSON.parse(lienzo.dataset.valores || '{}');
        const tipo = lienzo.dataset.graficoSeries;
        const enteros = 'enteros' in lienzo.dataset;
        new Chart(lienzo, {
            type: tipo,
            data: {
                labels: datos.etiquetas || [],
                datasets: (datos.series || []).map((serie) => ({
                    label: serie.nombre,
                    data: serie.valores,
                    backgroundColor: colorSerie(serie.color),
                    borderColor: colorSerie(serie.color),
                    borderRadius: 6,
                    tension: 0.3,
                    fill: false,
                })),
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: { callbacks: { label: (c) => ` ${c.dataset.label}: ${enteros ? c.parsed.y : euros.format(c.parsed.y)}` } },
                },
                scales: { y: { beginAtZero: true, ticks: enteros ? { precision: 0 } : { precision: 0, callback: (v) => eurosRedondo.format(v) } } },
            },
        });
    });

    document.querySelectorAll('form[data-formulario-movimiento]').forEach(inicializarFormularioMovimiento);
    document.querySelectorAll('[data-zona-subida]').forEach(inicializarZonaSubida);

    const normalizar = (texto) => texto.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();

    document.querySelectorAll('[data-filtrar-lista]').forEach((entrada) => {
        const lista = document.querySelector(entrada.dataset.filtrarLista);
        if (!lista) return;
        const elementos = [...lista.querySelectorAll('[data-texto]')];
        const vacio = lista.querySelector('[data-sin-resultados]');
        const filtrar = () => {
            const palabras = normalizar(entrada.value).split(/\s+/).filter(Boolean);
            let visibles = 0;
            elementos.forEach((el) => {
                const coincide = palabras.every((p) => el.dataset.texto.includes(p));
                el.classList.toggle('d-none', !coincide);
                if (coincide) visibles++;
            });
            if (vacio) vacio.hidden = visibles > 0;
        };
        entrada.addEventListener('input', filtrar);
        entrada.addEventListener('keydown', (evento) => {
            if (evento.key !== 'Enter') return;
            evento.preventDefault();
            const primero = elementos.find((el) => !el.classList.contains('d-none'));
            primero?.querySelector('input[type="radio"]')?.click();
        });

        const modal = entrada.closest('.modal');
        modal?.addEventListener('show.bs.modal', () => {
            entrada.value = '';
            filtrar();
            lista.scrollTop = 0;
        });
        modal?.addEventListener('shown.bs.modal', () => entrada.focus());
    });

    document.querySelectorAll('[data-excluye-radio]').forEach((entrada) => {
        const radios = () => [...(entrada.form?.querySelectorAll(`input[type="radio"][name="${entrada.dataset.excluyeRadio}"]`) ?? [])];
        entrada.addEventListener('input', () => {
            if (entrada.value.trim() !== '') radios().forEach((r) => { r.checked = false; });
        });
        radios().forEach((r) => r.addEventListener('change', () => { entrada.value = ''; }));
    });

    document.querySelectorAll('[data-formato]').forEach((boton) => {
        boton.addEventListener('click', () => {
            const area = document.querySelector(boton.dataset.editor);
            if (!(area instanceof HTMLTextAreaElement)) return;
            const { selectionStart: inicio, selectionEnd: fin, value } = area;
            const seleccion = value.slice(inicio, fin);
            const inicioLinea = value.lastIndexOf('\n', inicio - 1) + 1;
            let nuevo;
            let cursor;
            switch (boton.dataset.formato) {
                case 'negrita':
                case 'cursiva': {
                    const marca = boton.dataset.formato === 'negrita' ? '**' : '*';
                    const texto = seleccion || (boton.dataset.formato === 'negrita' ? 'texto en negrita' : 'texto en cursiva');
                    nuevo = value.slice(0, inicio) + marca + texto + marca + value.slice(fin);
                    cursor = [inicio + marca.length, inicio + marca.length + texto.length];
                    break;
                }
                case 'enlace': {
                    const url = window.prompt('Dirección del enlace (https://…)', 'https://');
                    if (!url || !/^https?:\/\/\S+$/i.test(url)) return;
                    const texto = seleccion || 'texto del enlace';
                    nuevo = `${value.slice(0, inicio)}[${texto}](${url})${value.slice(fin)}`;
                    cursor = [inicio + 1, inicio + 1 + texto.length];
                    break;
                }
                case 'titulo':
                case 'lista': {
                    const prefijo = boton.dataset.formato === 'titulo' ? '## ' : '- ';
                    const bloque = value.slice(inicioLinea, fin);
                    const lineas = bloque.split('\n').map((linea) => (linea.startsWith(prefijo) ? linea : prefijo + linea));
                    const resultado = lineas.join('\n');
                    nuevo = value.slice(0, inicioLinea) + resultado + value.slice(fin);
                    cursor = [inicioLinea + resultado.length, inicioLinea + resultado.length];
                    break;
                }
                default:
                    return;
            }
            area.value = nuevo;
            area.focus();
            area.setSelectionRange(...cursor);
        });
    });

    document.querySelectorAll('[data-selector-hermano]').forEach((caja) => {
        const oculto = caja.querySelector('[data-numero-hermano]');
        const entrada = caja.querySelector('[data-texto-hermano]');
        const lista = caja.querySelector('.resultados-hermano');
        let resultados = [];
        let activo = -1;
        let temporizador;
        let peticion = 0;

        const cerrar = () => {
            lista.hidden = true;
            entrada.setAttribute('aria-expanded', 'false');
        };
        const elegir = (hermano) => {
            oculto.value = caja.dataset.valor === 'id' ? hermano.id : hermano.numero;
            entrada.value = hermano.texto;
            entrada.setCustomValidity('');
            cerrar();
            if (caja.hasAttribute('data-enviar-al-elegir')) entrada.form?.requestSubmit();
        };
        const pintar = () => {
            lista.innerHTML = '';
            if (resultados.length === 0) {
                const vacio = document.createElement('div');
                vacio.className = 'list-group-item small text-muted';
                vacio.textContent = 'Ningún hermano activo coincide.';
                lista.appendChild(vacio);
            }
            resultados.forEach((hermano, i) => {
                const boton = document.createElement('button');
                boton.type = 'button';
                boton.className = `list-group-item list-group-item-action${i === activo ? ' active' : ''}`;
                boton.setAttribute('role', 'option');
                boton.textContent = hermano.texto;
                boton.addEventListener('mousedown', (evento) => {
                    evento.preventDefault();
                    elegir(hermano);
                });
                lista.appendChild(boton);
            });
            lista.hidden = false;
            entrada.setAttribute('aria-expanded', 'true');
            lista.querySelector('.active')?.scrollIntoView({ block: 'nearest' });
        };
        const buscar = async () => {
            const texto = entrada.value.trim();
            if (texto === '') {
                resultados = [];
                cerrar();
                return;
            }
            const id = ++peticion;
            const respuesta = await fetch(`${caja.dataset.url}?q=${encodeURIComponent(texto)}`, { headers: { Accept: 'application/json' } });
            if (id !== peticion || !respuesta.ok) return;
            resultados = await respuesta.json();
            activo = resultados.length > 0 ? 0 : -1;
            pintar();
        };

        entrada.addEventListener('input', () => {
            const texto = entrada.value.trim();
            oculto.value = caja.dataset.valor !== 'id' && /^\d+$/.test(texto) ? texto : '';
            entrada.setCustomValidity('');
            clearTimeout(temporizador);
            temporizador = setTimeout(buscar, 200);
        });
        entrada.addEventListener('keydown', (evento) => {
            if (evento.key === 'ArrowDown' || evento.key === 'ArrowUp') {
                if (lista.hidden || resultados.length === 0) return;
                evento.preventDefault();
                activo = (activo + (evento.key === 'ArrowDown' ? 1 : -1) + resultados.length) % resultados.length;
                pintar();
            } else if (evento.key === 'Enter' && !lista.hidden && resultados[activo]) {
                evento.preventDefault();
                elegir(resultados[activo]);
            } else if (evento.key === 'Escape') {
                cerrar();
            }
        });
        entrada.addEventListener('focus', () => {
            if (entrada.value.trim() !== '' && oculto.value === '') buscar();
        });
        entrada.addEventListener('blur', () => setTimeout(cerrar, 150));
        entrada.form?.addEventListener('submit', (evento) => {
            if (entrada.value.trim() !== '' && oculto.value === '') {
                evento.preventDefault();
                evento.stopImmediatePropagation();
                entrada.setCustomValidity('Elige un hermano de la lista (o borra el texto).');
                entrada.reportValidity();
            }
        }, true);
    });
});
