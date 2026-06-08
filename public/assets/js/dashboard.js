let chartVentasMensuales = null;
let chartCategorias = null;
let chartTopProductos = null;
const REQUEST_TIMEOUT_MS = 15000;
let loadingFailSafeTimer = null;
let detalleMode = 'filtrados';
let detallePage = 1;
let latestDashboardState = window.dashboardState || {};

document.addEventListener('DOMContentLoaded', () => {
    initDashboard();
});

function initDashboard() {
    const state = window.dashboardState || {};
    latestDashboardState = state;
    renderCharts(state);
    bindDetalleToggle();
    bindDetallePager();
    bindActions();
}

function bindDetalleToggle() {
    const btnFiltrados = document.getElementById('btn-detalle-filtrados');
    const btnHistorial = document.getElementById('btn-detalle-historial');

    if (btnFiltrados) {
        btnFiltrados.addEventListener('click', () => {
            detalleMode = 'filtrados';
            detallePage = 1;
            syncDetalleButtons();
            actualizarDashboard();
        });
    }

    if (btnHistorial) {
        btnHistorial.addEventListener('click', () => {
            detalleMode = 'historial';
            detallePage = 1;
            syncDetalleButtons();
            actualizarDashboard();
        });
    }

    syncDetalleButtons();
}

function bindDetallePager() {
    const btnPrev = document.getElementById('btn-detalle-prev');
    const btnNext = document.getElementById('btn-detalle-next');

    if (btnPrev) {
        btnPrev.addEventListener('click', () => {
            if (detallePage > 1) {
                detallePage -= 1;
                actualizarDashboard();
            }
        });
    }

    if (btnNext) {
        btnNext.addEventListener('click', () => {
            const totalPages = Number(latestDashboardState.detalle?.total_pages || 1);
            if (detallePage < totalPages) {
                detallePage += 1;
                actualizarDashboard();
            }
        });
    }
}

function syncDetalleButtons() {
    const btnFiltrados = document.getElementById('btn-detalle-filtrados');
    const btnHistorial = document.getElementById('btn-detalle-historial');

    if (btnFiltrados) {
        btnFiltrados.classList.toggle('btn-mini-active', detalleMode === 'filtrados');
    }

    if (btnHistorial) {
        btnHistorial.classList.toggle('btn-mini-active', detalleMode === 'historial');
    }
}

function bindActions() {
    const btnActualizar = document.getElementById('btn-actualizar');
    const btnPdf = document.getElementById('btn-pdf');
    const btnCsv = document.getElementById('btn-csv');

    if (btnActualizar) {
        btnActualizar.addEventListener('click', () => {
            detallePage = 1;
            actualizarDashboard();
        });
    }

    if (btnPdf) {
        btnPdf.addEventListener('click', () => {
            const query = buildQueryString();
            window.location.href = `index.php?controller=reporte&action=pdf${query}`;
        });
    }

    if (btnCsv) {
        btnCsv.addEventListener('click', () => {
            const query = buildQueryString();
            window.location.href = `index.php?controller=dashboard&action=csv${query}`;
        });
    }
}

function buildQueryString() {
    const fechaInicio = document.getElementById('fecha_inicio').value;
    const fechaFin = document.getElementById('fecha_fin').value;
    const categoria = document.getElementById('categoria').value;

    return `&fecha_inicio=${encodeURIComponent(fechaInicio)}&fecha_fin=${encodeURIComponent(fechaFin)}&categoria=${encodeURIComponent(categoria)}&detalle_page=${encodeURIComponent(detallePage)}&detalle_mode=${encodeURIComponent(detalleMode)}`;
}

function renderCharts(state) {
    latestDashboardState = state;
    const ventasPorMes = state.ventasPorMes || [];
    const ventasPorCategoria = state.ventasPorCategoria || [];
    const topProductos = state.topProductos || [];

    crearGraficoVentasMensuales(
        ventasPorMes.map(item => item.label || item.periodo),
        ventasPorMes.map(item => Number(item.total || 0))
    );

    crearGraficoCategorias(
        ventasPorCategoria.map(item => item.categoria),
        ventasPorCategoria.map(item => Number(item.total || 0))
    );

    crearGraficoTopProductos(
        topProductos.map(item => item.producto),
        topProductos.map(item => Number(item.cantidad || 0))
    );

    actualizarTablaVendedores(state.rendimientoVendedores || []);
    actualizarTablaDetalle(state.detalle || { rows: [] });
    updateKpis(state);
}

function crearGraficoVentasMensuales(labels, data) {
    const ctx = document.getElementById('chart-ventas-mensuales');

    if (!ctx) {
        return;
    }

    if (chartVentasMensuales) {
        chartVentasMensuales.destroy();
    }

    chartVentasMensuales = new Chart(ctx, {
        type: 'line',
        data: {
            labels,
            datasets: [{
                label: 'Ventas S/',
                data,
                borderColor: '#60a5fa',
                backgroundColor: 'rgba(96, 165, 250, 0.16)',
                borderWidth: 3,
                tension: 0.35,
                fill: true,
                pointRadius: 4,
                pointBackgroundColor: '#93c5fd'
            }]
        },
        options: optionsBaseChart()
    });
}

function crearGraficoCategorias(labels, data) {
    const ctx = document.getElementById('chart-categorias');

    if (!ctx) {
        return;
    }

    if (chartCategorias) {
        chartCategorias.destroy();
    }

    chartCategorias = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels,
            datasets: [{
                data,
                backgroundColor: [
                    '#2563eb',
                    '#22c55e',
                    '#f59e0b',
                    '#ef4444',
                    '#8b5cf6',
                    '#06b6d4',
                    '#84cc16'
                ],
                borderColor: '#0f172a',
                borderWidth: 2
            }]
        },
        options: {
            ...optionsBaseChart(),
            cutout: '64%'
        }
    });
}

function crearGraficoTopProductos(labels, data) {
    const ctx = document.getElementById('chart-top-productos');

    if (!ctx) {
        return;
    }

    if (chartTopProductos) {
        chartTopProductos.destroy();
    }

    chartTopProductos = new Chart(ctx, {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label: 'Unidades vendidas',
                data,
                backgroundColor: '#22c55e',
                hoverBackgroundColor: '#4ade80',
                borderRadius: 10,
                maxBarThickness: 42
            }]
        },
        options: {
            ...optionsBaseChart(),
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        color: '#94a3b8'
                    },
                    grid: {
                        color: 'rgba(148, 163, 184, 0.12)'
                    }
                },
                x: {
                    ticks: {
                        color: '#94a3b8'
                    },
                    grid: {
                        color: 'rgba(148, 163, 184, 0.06)'
                    }
                }
            }
        }
    });
}

function optionsBaseChart() {
    return {
        responsive: true,
        maintainAspectRatio: false,
        animation: {
            duration: 650,
            easing: 'easeOutQuart'
        },
        plugins: {
            legend: {
                labels: {
                    color: '#cbd5e1'
                }
            },
            tooltip: {
                backgroundColor: '#020617',
                titleColor: '#ffffff',
                bodyColor: '#cbd5e1',
                borderColor: '#334155',
                borderWidth: 1
            }
        }
    };
}

async function actualizarDashboard() {
    const btn = document.getElementById('btn-actualizar');
    const loading = document.getElementById('dashboard-loading');
    let timeoutId = null;
    const timeoutPromise = new Promise((_, reject) => {
        timeoutId = window.setTimeout(() => reject(new Error('timeout')), REQUEST_TIMEOUT_MS);
    });

    setLoadingState(true, btn, loading);
    clearMessage();

    if (loadingFailSafeTimer) {
        window.clearTimeout(loadingFailSafeTimer);
    }
    loadingFailSafeTimer = window.setTimeout(() => {
        setLoadingState(false, btn, loading);
        showMessage('La actualización tardó demasiado y se liberó la pantalla de carga.', 'error');
    }, REQUEST_TIMEOUT_MS + 3000);

    try {
        const fetchPromise = fetch(`index.php?controller=dashboard&action=apiGetKPIs${buildQueryString()}`, {
            headers: {
                Accept: 'application/json'
            }
        });

        const response = await Promise.race([fetchPromise, timeoutPromise]);

        const raw = await response.text();
        let payload;

        try {
            payload = JSON.parse(raw);
        } catch (error) {
            throw new Error(`Respuesta inválida del servidor: ${raw.slice(0, 120)}`);
        }

        if (!response.ok || !payload.success) {
            throw new Error(payload.message || 'No se pudo actualizar el dashboard.');
        }

        const data = payload.data || {};
        latestDashboardState = data;
        updateKpis(data);
        renderCharts(data);
        showMessage(payload.message || 'Filtros aplicados correctamente.', 'success');
    } catch (error) {
        console.error(error);
        const message = error.message === 'timeout'
            ? 'La consulta tardó demasiado. Revisa la conexión o la base de datos.'
            : (error.message || 'Error al actualizar el dashboard.');
        showMessage(message, 'error');
    } finally {
        if (timeoutId) {
            window.clearTimeout(timeoutId);
        }
        if (loadingFailSafeTimer) {
            window.clearTimeout(loadingFailSafeTimer);
            loadingFailSafeTimer = null;
        }
        setLoadingState(false, btn, loading);
    }
}

function updateKpis(data) {
    if (data.totalVentas !== undefined) {
        document.getElementById('total-ventas').textContent = `S/ ${formatCurrency(data.totalVentas)}`;
    }

    if (data.ticketPromedio !== undefined) {
        document.getElementById('ticket-promedio').textContent = `S/ ${formatCurrency(data.ticketPromedio)}`;
    }

    if (data.totalTransacciones !== undefined) {
        document.getElementById('total-transacciones').textContent = Number(data.totalTransacciones).toLocaleString('es-PE');
    }

    if (data.ventasHoy) {
        document.getElementById('ventas-hoy').textContent = `S/ ${formatCurrency(data.ventasHoy.total || 0)}`;
        document.getElementById('ventas-hoy-sub').textContent = `${Number(data.ventasHoy.transacciones || 0).toLocaleString('es-PE')} transacciones`;
    }

    if (data.comparativa) {
        const tendencia = Number(data.comparativa.porcentaje || 0) >= 0 ? '▲' : '▼';
        document.getElementById('trend-ventas').textContent = `${tendencia} ${Math.abs(Number(data.comparativa.porcentaje || 0)).toFixed(1)}% vs mes anterior`;
    }
}

function actualizarTablaVendedores(vendedores) {
    const tbody = document.querySelector('#tabla-vendedores tbody');

    if (!tbody) {
        return;
    }

    tbody.innerHTML = '';

    if (!vendedores.length) {
        const row = document.createElement('tr');
        row.innerHTML = '<td colspan="4" class="empty-state">Sin resultados para los filtros seleccionados.</td>';
        tbody.appendChild(row);
        return;
    }

    vendedores.forEach(v => {
        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td>${escapeHtml(v.vendedor || '')}</td>
            <td>S/ ${formatCurrency(v.total || 0)}</td>
            <td>${Number(v.ventas || 0).toLocaleString('es-PE')}</td>
            <td>S/ ${formatCurrency(v.promedio || 0)}</td>
        `;
        tbody.appendChild(fila);
    });
}

function actualizarTablaDetalle(registros) {
    const tbody = document.querySelector('#tabla-detalle tbody');
    const badge = document.getElementById('detalle-count');
    const pageInfo = document.getElementById('detalle-page-info');
    const btnPrev = document.getElementById('btn-detalle-prev');
    const btnNext = document.getElementById('btn-detalle-next');

    const rows = Array.isArray(registros) ? registros : (registros.rows || []);
    const currentPage = Number(registros.current_page || 1);
    const totalPages = Number(registros.total_pages || 1);
    const totalRecords = Number(registros.total_records || rows.length || 0);

    if (!tbody) {
        return;
    }

    tbody.innerHTML = '';

    if (badge) {
        badge.textContent = `${totalRecords.toLocaleString('es-PE')} registros`;
    }

    if (pageInfo) {
        pageInfo.textContent = `Página ${currentPage} de ${totalPages}`;
    }

    if (btnPrev) {
        btnPrev.disabled = currentPage <= 1;
    }

    if (btnNext) {
        btnNext.disabled = currentPage >= totalPages;
    }

    if (!rows.length) {
        const row = document.createElement('tr');
        row.innerHTML = '<td colspan="9" class="empty-state">No hay registros para los filtros seleccionados.</td>';
        tbody.appendChild(row);
        return;
    }

    rows.forEach(registro => {
        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td>${escapeHtml(String(registro.id || ''))}</td>
            <td>${escapeHtml(registro.cliente || '')}</td>
            <td>${escapeHtml(registro.producto || '')}</td>
            <td>${escapeHtml(registro.categoria || '')}</td>
            <td>${Number(registro.cantidad || 0).toLocaleString('es-PE')}</td>
            <td>S/ ${formatCurrency(registro.precio || 0)}</td>
            <td>S/ ${formatCurrency(registro.total || 0)}</td>
            <td>${escapeHtml(registro.fecha || '')}</td>
            <td>${escapeHtml(registro.vendedor || '')}</td>
        `;
        tbody.appendChild(fila);
    });
}

function formatCurrency(value) {
    return Number(value || 0).toLocaleString('es-PE', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

function setLoadingState(isLoading, btn, overlay) {
    if (btn) {
        btn.disabled = isLoading;
        btn.textContent = isLoading ? 'Cargando...' : 'Aplicar filtros';
    }

    if (overlay) {
        overlay.hidden = !isLoading;
    }
}

function showMessage(message, type) {
    const bar = document.getElementById('dashboard-message');

    if (!bar) {
        return;
    }

    bar.textContent = message;
    bar.className = `message-bar ${type === 'error' ? 'message-error' : 'message-success'}`;
}

function clearMessage() {
    const bar = document.getElementById('dashboard-message');

    if (!bar) {
        return;
    }

    bar.textContent = '';
    bar.className = 'message-bar';
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
