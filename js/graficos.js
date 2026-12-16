// Gráficas del panel general (requiere Chart.js)
document.addEventListener('DOMContentLoaded', function () {
    var fuente = document.getElementById('datosGraficos');
    if (!fuente) return;
    var datos = JSON.parse(fuente.textContent);

    // Sin la librería se muestran directamente las tablas de datos
    if (typeof Chart === 'undefined') {
        document.querySelectorAll('[data-alternar-tabla]').forEach(function (boton) {
            boton.click();
            boton.hidden = true;
        });
        return;
    }

    var graficos = [];
    var escalaNotas = { 1: 'C', 2: 'B', 3: 'A', 4: 'AD' };

    function variable(nombre) {
        return getComputedStyle(document.documentElement).getPropertyValue(nombre).trim();
    }

    function conAlfa(hex, alfa) {
        var h = hex.replace('#', '');
        var r = parseInt(h.substring(0, 2), 16);
        var g = parseInt(h.substring(2, 4), 16);
        var b = parseInt(h.substring(4, 6), 16);
        return 'rgba(' + r + ', ' + g + ', ' + b + ', ' + alfa + ')';
    }

    // Escribe el valor al final de cada barra (gráfica de una sola serie)
    var valorEnPunta = {
        id: 'valorEnPunta',
        afterDatasetsDraw: function (chart) {
            var ctx = chart.ctx;
            var meta = chart.getDatasetMeta(0);
            ctx.save();
            ctx.font = '600 12px Inter, system-ui, sans-serif';
            ctx.fillStyle = variable('--texto-2');
            ctx.textBaseline = 'middle';
            meta.data.forEach(function (barra, i) {
                var valor = chart.data.datasets[0].data[i];
                ctx.fillText(valor.toFixed(2), barra.x + 8, barra.y);
            });
            ctx.restore();
        }
    };

    function crear() {
        graficos.forEach(function (g) { g.destroy(); });
        graficos = [];

        var colores = {
            AD: variable('--g-ad'), A: variable('--g-a'), B: variable('--g-b'), C: variable('--g-c')
        };
        var superficie = variable('--g-superficie');
        var texto = variable('--texto-2');
        var textoSuave = variable('--texto-3');
        var rejilla = variable('--g-rejilla');
        var serie = variable('--g-serie');

        Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
        Chart.defaults.font.size = 12;
        Chart.defaults.color = textoSuave;
        Chart.defaults.animation.duration = 900;
        Chart.defaults.animation.easing = 'easeOutQuart';

        var tooltip = {
            backgroundColor: variable('--glass-fuerte') || '#ffffff',
            titleColor: variable('--texto'),
            bodyColor: texto,
            borderColor: rejilla,
            borderWidth: 1,
            padding: 12,
            cornerRadius: 10,
            boxPadding: 6,
            usePointStyle: true,
            titleFont: { weight: '700' }
        };
        var leyenda = {
            position: 'bottom',
            labels: { color: texto, usePointStyle: true, pointStyle: 'rectRounded', boxWidth: 10, boxHeight: 10, padding: 16 }
        };
        var ejeNotas = {
            min: 1,
            max: 4,
            ticks: { stepSize: 1, color: textoSuave, callback: function (v) { return escalaNotas[v] ? escalaNotas[v] + ' (' + v + ')' : ''; } },
            grid: { color: rejilla, drawTicks: false },
            border: { display: false }
        };

        // Distribución de calificaciones
        var canvas = document.getElementById('graficoDistribucion');
        if (canvas) {
            graficos.push(new Chart(canvas, {
                type: 'doughnut',
                data: {
                    labels: datos.distribucion.etiquetas,
                    datasets: [{
                        data: datos.distribucion.valores,
                        backgroundColor: datos.distribucion.claves.map(function (k) { return colores[k]; }),
                        borderColor: superficie,
                        borderWidth: 2,
                        hoverOffset: 8
                    }]
                },
                options: {
                    maintainAspectRatio: false,
                    cutout: '70%',
                    layout: { padding: 6 },
                    plugins: {
                        legend: leyenda,
                        tooltip: Object.assign({}, tooltip, {
                            callbacks: {
                                label: function (c) {
                                    var total = c.dataset.data.reduce(function (a, b) { return a + b; }, 0);
                                    return ' ' + c.raw + ' notas (' + Math.round(c.raw / total * 100) + '%)';
                                }
                            }
                        })
                    }
                }
            }));
        }

        // Promedio por curso
        canvas = document.getElementById('graficoPromedioCursos');
        if (canvas) {
            graficos.push(new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: datos.promedioCursos.etiquetas,
                    datasets: [{
                        label: 'Promedio',
                        data: datos.promedioCursos.valores,
                        backgroundColor: serie,
                        hoverBackgroundColor: variable('--primario-fuerte') || serie,
                        borderRadius: 4,
                        borderSkipped: 'start',
                        maxBarThickness: 22,
                        base: 1
                    }]
                },
                options: {
                    indexAxis: 'y',
                    maintainAspectRatio: false,
                    layout: { padding: { right: 44 } },
                    scales: {
                        x: ejeNotas,
                        y: { grid: { display: false }, border: { display: false }, ticks: { color: texto } }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: Object.assign({}, tooltip, {
                            callbacks: {
                                label: function (c) {
                                    var v = c.raw;
                                    var letra = v >= 3.5 ? 'AD' : v >= 2.5 ? 'A' : v >= 1.5 ? 'B' : 'C';
                                    return ' Promedio: ' + v.toFixed(2) + ' (' + letra + ')';
                                }
                            }
                        })
                    }
                },
                plugins: [valorEnPunta]
            }));
        }

        // Evolución mensual del promedio
        canvas = document.getElementById('graficoEvolucion');
        if (canvas) {
            var ctx = canvas.getContext('2d');
            var degradado = ctx.createLinearGradient(0, 0, 0, 280);
            degradado.addColorStop(0, conAlfa(serie, 0.18));
            degradado.addColorStop(1, conAlfa(serie, 0));
            graficos.push(new Chart(canvas, {
                type: 'line',
                data: {
                    labels: datos.evolucion.etiquetas,
                    datasets: [{
                        label: 'Promedio',
                        data: datos.evolucion.valores,
                        borderColor: serie,
                        backgroundColor: degradado,
                        fill: true,
                        borderWidth: 2,
                        tension: 0.35,
                        pointRadius: 5,
                        pointHoverRadius: 7,
                        pointBackgroundColor: serie,
                        pointBorderColor: superficie,
                        pointBorderWidth: 2
                    }]
                },
                options: {
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    scales: {
                        y: ejeNotas,
                        x: { grid: { display: false }, border: { color: rejilla }, ticks: { color: texto } }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: Object.assign({}, tooltip, {
                            callbacks: {
                                label: function (c) {
                                    return ' Promedio: ' + c.raw.toFixed(2) + ' - ' + datos.evolucion.notas[c.dataIndex] + ' notas';
                                }
                            }
                        })
                    }
                }
            }));
        }

        // Calificaciones por curso (barras apiladas al 100 %)
        canvas = document.getElementById('graficoPorCurso');
        if (canvas) {
            var series = datos.porCurso.series;
            var totales = datos.porCurso.etiquetas.map(function (_, i) {
                return ['AD', 'A', 'B', 'C'].reduce(function (s, k) { return s + series[k][i]; }, 0);
            });
            graficos.push(new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: datos.porCurso.etiquetas,
                    datasets: ['AD', 'A', 'B', 'C'].map(function (k, posicion) {
                        return {
                            label: k,
                            data: series[k].map(function (v, i) { return totales[i] ? Math.round(v / totales[i] * 1000) / 10 : 0; }),
                            cantidades: series[k],
                            backgroundColor: colores[k],
                            borderColor: superficie,
                            borderWidth: { left: posicion === 0 ? 0 : 1, right: posicion === 3 ? 0 : 1, top: 0, bottom: 0 },
                            borderSkipped: false,
                            borderRadius: posicion === 0 ? { topLeft: 4, bottomLeft: 4 } : posicion === 3 ? { topRight: 4, bottomRight: 4 } : 0,
                            maxBarThickness: 22
                        };
                    })
                },
                options: {
                    indexAxis: 'y',
                    maintainAspectRatio: false,
                    scales: {
                        x: {
                            stacked: true, min: 0, max: 100,
                            ticks: { color: textoSuave, callback: function (v) { return v + '%'; } },
                            grid: { color: rejilla, drawTicks: false },
                            border: { display: false }
                        },
                        y: { stacked: true, grid: { display: false }, border: { display: false }, ticks: { color: texto } }
                    },
                    plugins: {
                        legend: Object.assign({}, leyenda, { position: 'top', align: 'end' }),
                        tooltip: Object.assign({}, tooltip, {
                            callbacks: {
                                label: function (c) {
                                    return ' ' + c.dataset.label + ': ' + c.dataset.cantidades[c.dataIndex] + ' notas (' + c.raw + '%)';
                                }
                            }
                        })
                    }
                }
            }));
        }
    }

    crear();
    document.addEventListener('cambio-tema', crear);
});
