import * as bootstrap from 'bootstrap';
import Chart from 'chart.js/auto';

window.bootstrap = bootstrap;

const aplicarColoresGraficas = () => {
    const estilos = getComputedStyle(document.body);
    Chart.defaults.color = estilos.getPropertyValue('--bs-secondary-color').trim() || '#6c757d';
    Chart.defaults.borderColor = estilos.getPropertyValue('--bs-border-color-translucent').trim() || 'rgba(0,0,0,.1)';
};

const inicializarTema = () => {
    const boton = document.querySelector('[data-alternar-tema]');
    if (!boton) return;
    const pintarIcono = () => {
        const oscuro = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        boton.querySelector('i').className = oscuro ? 'bi bi-sun' : 'bi bi-moon-stars';
    };
    boton.addEventListener('click', () => {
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
    });
    pintarIcono();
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
    if (ruta === '/' || /\/(editar|nuevo|nueva|revisar)$/.test(ruta) || !document.querySelector('.sidebar')) return;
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

document.addEventListener('DOMContentLoaded', () => {
    aplicarColoresGraficas();
    inicializarTema();
    inicializarEstilo();
    inicializarMenuGrupos();
    inicializarConfirmaciones();
    registrarVisita();
    inicializarBusqueda();
    inicializarCopiar();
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
            if (boton?.dataset.accion && formulario) {
                formulario.action = boton.dataset.accion;
            }
            if (boton?.dataset.titulo && titulo) {
                titulo.textContent = boton.dataset.titulo;
            }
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

    document.querySelectorAll('[data-buscar-hermano]').forEach((entrada) => {
        const destino = document.querySelector(entrada.dataset.buscarHermano);
        const lista = document.querySelector(entrada.dataset.lista);
        let temporizador;
        entrada.addEventListener('input', () => {
            clearTimeout(temporizador);
            if (destino) destino.value = '';
            const texto = entrada.value.trim();
            if (texto.length < 2) {
                lista.innerHTML = '';
                return;
            }
            temporizador = setTimeout(async () => {
                const respuesta = await fetch(`${entrada.dataset.url}?q=${encodeURIComponent(texto)}`, {
                    headers: { Accept: 'application/json' },
                });
                const hermanos = await respuesta.json();
                lista.innerHTML = '';
                hermanos.forEach((h) => {
                    const boton = document.createElement('button');
                    boton.type = 'button';
                    boton.className = 'list-group-item list-group-item-action';
                    boton.textContent = h.texto;
                    boton.addEventListener('click', () => {
                        entrada.value = h.texto;
                        if (destino) destino.value = h.id;
                        lista.innerHTML = '';
                    });
                    lista.appendChild(boton);
                });
            }, 250);
        });
    });
});
