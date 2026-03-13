(function () {
    const API_BASE = '../api';
    const GRAFICO_PREF_PREFIX = 'ipcursos_relatorios_pref_';
    const FORMAS_CARDS = [
        { id: 'pix', label: 'Pix' },
        { id: 'dinheiro', label: 'Dinheiro' },
        { id: 'debito', label: 'Debito' },
        { id: 'credito', label: 'Credito' },
        { id: 'deposito', label: 'Deposito' }
    ];

    function dataLocalISO(data) {
        const ano = data.getFullYear();
        const mes = String(data.getMonth() + 1).padStart(2, '0');
        const dia = String(data.getDate()).padStart(2, '0');
        return ano + '-' + mes + '-' + dia;
    }

    function hoje() {
        return dataLocalISO(new Date());
    }

    function primeiroDiaDoMes(data) {
        const base = data ? new Date(data + 'T00:00:00') : new Date();
        base.setDate(1);
        return dataLocalISO(base);
    }

    function moeda(valor) {
        const numero = Number(valor || 0);
        return numero.toLocaleString('pt-BR', {
            style: 'currency',
            currency: 'BRL'
        });
    }

    function escaparHtml(valor) {
        return String(valor ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    async function apiGet(url) {
        try {
            const resposta = await fetch(url, {
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (resposta.status === 401) {
                window.location.href = 'login.php';
                return null;
            }

            return await resposta.json();
        } catch (erro) {
            return {
                ok: false,
                erro: 'Nao foi possivel carregar os dados do relatorio.'
            };
        }
    }

    function normalizarNumero(valor) {
        const numero = Number(valor || 0);
        return Number.isFinite(numero) ? numero : 0;
    }

    function preferenciasKey(userNome) {
        return GRAFICO_PREF_PREFIX + (userNome || 'geral').toLowerCase().replace(/[^a-z0-9]+/g, '_');
    }

    window.appRelatorios = function appRelatorios(userPerfil, userNome) {
        return {
            userPerfil,
            userNome,
            moeda,
            podeExportar: userPerfil === 'admin',
            carregando: false,
            erro: '',
            chart: null,
            resizeObserver: null,
            resizeTimer: null,
            graficoTimer: null,
            opcoes: {
                colaboradores: [],
                categorias: [],
                tipos_item: []
            },
            resumo: {
                entradas: 0,
                saidas: 0,
                saldo: 0,
                quantidade: 0,
                formas: {
                    pix: 0,
                    dinheiro: 0,
                    debito: 0,
                    credito: 0,
                    deposito: 0
                },
                indicadores: {
                    maior_entrada: 0,
                    maior_saida: 0,
                    dia_maior_faturamento: null,
                    forma_mais_utilizada: null,
                    colaborador_mais_lancamentos: null
                }
            },
            resumoColaborador: [],
            resumoForma: [],
            resumoCategoria: [],
            detalhes: {
                registros: [],
                total: 0,
                pagina: 1,
                limite: 100,
                total_paginas: 1
            },
            ultimoGrafico: {
                chart_type: 'bar',
                labels: [],
                entradas: [],
                saidas: [],
                saldo: []
            },
            cardsForma: FORMAS_CARDS,
            filtros: {
                data_inicio: primeiroDiaDoMes(hoje()),
                data_fim: hoje(),
                colaborador: 'todos',
                natureza: 'todos',
                forma_pagamento: 'todas',
                categoria: 'todas',
                tipo_item: 'todos',
                parcelado: 'todos',
                busca: '',
                tipo_grafico: 'entradas_saidas',
                grafico_agrupamento: 'dia',
                pagina: 1,
                limite: 100
            },

            init() {
                this.restaurarPreferencias();
                this.configurarRedimensionamento();
                this.carregar(true);
            },

            restaurarPreferencias() {
                try {
                    const salvo = JSON.parse(localStorage.getItem(preferenciasKey(this.userNome)) || '{}');
                    if (salvo && typeof salvo === 'object') {
                        if (typeof salvo.tipo_grafico === 'string') {
                            let tipoGrafico = salvo.tipo_grafico;
                            if (tipoGrafico === 'evolucao_diaria' || tipoGrafico === 'evolucao_mensal') {
                                tipoGrafico = 'entradas_saidas';
                            }
                            this.filtros.tipo_grafico = tipoGrafico;
                        }
                        const agrupamentoSalvo = typeof salvo.grafico_agrupamento === 'string'
                            ? salvo.grafico_agrupamento
                            : (typeof salvo.agrupamento === 'string' ? salvo.agrupamento : '');
                        if (agrupamentoSalvo) {
                            this.filtros.grafico_agrupamento = agrupamentoSalvo;
                        }
                        if (typeof salvo.limite === 'number') {
                            this.filtros.limite = salvo.limite;
                        }
                    }
                } catch (erro) {
                    localStorage.removeItem(preferenciasKey(this.userNome));
                }
            },

            persistirPreferencias() {
                localStorage.setItem(preferenciasKey(this.userNome), JSON.stringify({
                    tipo_grafico: this.filtros.tipo_grafico,
                    grafico_agrupamento: this.filtros.grafico_agrupamento,
                    limite: this.filtros.limite
                }));
            },

            configurarRedimensionamento() {
                const observar = () => {
                    const canvas = document.getElementById('graficoEntradas');
                    const box = canvas ? canvas.parentElement : null;
                    if (!box) {
                        return;
                    }

                    const redesenhar = () => {
                        window.clearTimeout(this.resizeTimer);
                        this.resizeTimer = window.setTimeout(() => this.render(this.ultimoGrafico), 90);
                    };

                    if ('ResizeObserver' in window && !this.resizeObserver) {
                        this.resizeObserver = new ResizeObserver(redesenhar);
                        this.resizeObserver.observe(box);
                    }

                    window.addEventListener('resize', redesenhar);
                    window.addEventListener('pageshow', redesenhar);
                    if (window.visualViewport) {
                        window.visualViewport.addEventListener('resize', redesenhar);
                    }
                };

                if (window.requestAnimationFrame) {
                    window.requestAnimationFrame(observar);
                } else {
                    setTimeout(observar, 40);
                }
            },

            buildQuery(extra = {}) {
                const params = new URLSearchParams();
                const payload = { ...this.filtros, ...extra };
                Object.entries(payload).forEach(([chave, valor]) => {
                    if (valor === undefined || valor === null) {
                        return;
                    }
                    params.set(chave, String(valor));
                });
                return params.toString();
            },

            formatarData(data) {
                if (!data) {
                    return '-';
                }
                const partes = String(data).split('-');
                if (partes.length !== 3) {
                    return data;
                }
                return [partes[2], partes[1], partes[0]].join('/');
            },

            formatarDataHora(dataHora) {
                if (!dataHora) {
                    return '-';
                }
                const partes = String(dataHora).split(' ');
                if (partes.length < 2) {
                    return this.formatarData(partes[0]);
                }
                return this.formatarData(partes[0]) + ' ' + partes[1].slice(0, 5);
            },

            formatarIndicadorDia() {
                const indicador = this.resumo.indicadores?.dia_maior_faturamento;
                if (!indicador || !indicador.data) {
                    return 'Sem dados';
                }
                return this.formatarData(indicador.data) + ' (' + moeda(indicador.valor || 0) + ')';
            },

            formatarIndicadorForma() {
                const indicador = this.resumo.indicadores?.forma_mais_utilizada;
                if (!indicador || !indicador.forma) {
                    return 'Sem dados';
                }
                return indicador.forma + ' (' + indicador.quantidade + ' lanc.)';
            },

            formatarIndicadorColaborador() {
                const indicador = this.resumo.indicadores?.colaborador_mais_lancamentos;
                if (!indicador || !indicador.colaborador) {
                    return 'Sem dados';
                }
                return indicador.colaborador + ' (' + indicador.quantidade + ' lanc.)';
            },

            tituloGrafico() {
                const titulos = {
                    entradas_saidas: 'Entradas x Saidas',
                    saldo: 'Saldo liquido do periodo',
                    formas_entrada: 'Entradas por forma de pagamento',
                    colaborador_entradas: 'Entradas por colaborador'
                };
                return titulos[this.filtros.tipo_grafico] || 'Analise grafica';
            },

            tituloPeriodoGrafico() {
                const titulos = {
                    dia: 'Dia',
                    mes: 'Mes',
                    ano: 'Ano'
                };
                return titulos[this.filtros.grafico_agrupamento] || 'Dia';
            },

            graficoAceitaAgrupamento() {
                return this.filtros.tipo_grafico === 'entradas_saidas' || this.filtros.tipo_grafico === 'saldo';
            },

            normalizarResumo(resumo) {
                const base = resumo || {};
                const formas = base.formas || {};
                const indicadores = base.indicadores || {};
                return {
                    entradas: normalizarNumero(base.entradas),
                    saidas: normalizarNumero(base.saidas),
                    saldo: normalizarNumero(base.saldo),
                    quantidade: Number(base.quantidade || 0),
                    formas: {
                        pix: normalizarNumero(formas.pix),
                        dinheiro: normalizarNumero(formas.dinheiro),
                        debito: normalizarNumero(formas.debito),
                        credito: normalizarNumero(formas.credito),
                        deposito: normalizarNumero(formas.deposito)
                    },
                    indicadores: {
                        maior_entrada: normalizarNumero(indicadores.maior_entrada),
                        maior_saida: normalizarNumero(indicadores.maior_saida),
                        dia_maior_faturamento: indicadores.dia_maior_faturamento || null,
                        forma_mais_utilizada: indicadores.forma_mais_utilizada || null,
                        colaborador_mais_lancamentos: indicadores.colaborador_mais_lancamentos || null
                    }
                };
            },

            normalizarDetalhes(detalhes) {
                const base = detalhes || {};
                return {
                    registros: Array.isArray(base.registros) ? base.registros : [],
                    total: Number(base.total || 0),
                    pagina: Number(base.pagina || 1),
                    limite: Number(base.limite || 100),
                    total_paginas: Math.max(1, Number(base.total_paginas || 1))
                };
            },

            async carregar(resetPage = false) {
                if (resetPage) {
                    this.filtros.pagina = 1;
                }

                this.persistirPreferencias();
                this.carregando = true;
                this.erro = '';

                const resposta = await apiGet(API_BASE + '/get_relatorio_financeiro.php?' + this.buildQuery());
                this.carregando = false;

                if (!resposta) {
                    return;
                }

                if (!resposta.ok || !resposta.relatorio) {
                    this.erro = resposta.erro || 'Falha ao carregar o relatorio financeiro.';
                    return;
                }

                const relatorio = resposta.relatorio;
                if (relatorio.filtros) {
                    this.filtros.tipo_grafico = relatorio.filtros.tipo_grafico || this.filtros.tipo_grafico;
                    this.filtros.grafico_agrupamento = relatorio.filtros.grafico_agrupamento || this.filtros.grafico_agrupamento;
                    this.filtros.limite = Number(relatorio.filtros.limite || this.filtros.limite);
                }
                this.opcoes = relatorio.opcoes || this.opcoes;
                this.resumo = this.normalizarResumo(relatorio.resumo);
                this.resumoColaborador = Array.isArray(relatorio.resumo_colaborador) ? relatorio.resumo_colaborador : [];
                this.resumoForma = Array.isArray(relatorio.resumo_forma) ? relatorio.resumo_forma : [];
                this.resumoCategoria = Array.isArray(relatorio.resumo_categoria) ? relatorio.resumo_categoria : [];
                this.detalhes = this.normalizarDetalhes(relatorio.detalhes);
                this.ultimoGrafico = relatorio.grafico || this.ultimoGrafico;

                window.clearTimeout(this.graficoTimer);
                this.graficoTimer = window.setTimeout(() => this.render(this.ultimoGrafico), 80);
            },

            aplicarFiltros() {
                this.carregar(true);
            },

            aplicarFiltrosGrafico() {
                this.carregar(false);
            },

            limparFiltros() {
                const tipoGrafico = this.filtros.tipo_grafico;
                const graficoAgrupamento = this.filtros.grafico_agrupamento;
                const limite = this.filtros.limite;
                this.filtros = {
                    data_inicio: primeiroDiaDoMes(hoje()),
                    data_fim: hoje(),
                    colaborador: 'todos',
                    natureza: 'todos',
                    forma_pagamento: 'todas',
                    categoria: 'todas',
                    tipo_item: 'todos',
                    parcelado: 'todos',
                    busca: '',
                    tipo_grafico: tipoGrafico,
                    grafico_agrupamento: graficoAgrupamento,
                    pagina: 1,
                    limite: limite
                };
                this.carregar(true);
            },

            mudarPagina(pagina) {
                const destino = Number(pagina || 1);
                if (destino < 1 || destino > this.detalhes.total_paginas || destino === this.detalhes.pagina) {
                    return;
                }
                this.filtros.pagina = destino;
                this.carregar(false);
            },

            exportar(modo) {
                if (!this.podeExportar) {
                    this.erro = 'Apenas administradores podem exportar relatorios.';
                    return;
                }
                const url = API_BASE + '/exportar_relatorio_excel.php?modo=' + encodeURIComponent(modo) + '&' + this.buildQuery();
                window.open(url, '_blank');
            },

            imprimirRelatorio() {
                const periodo = this.formatarData(this.filtros.data_inicio) + ' ate ' + this.formatarData(this.filtros.data_fim);
                const filtrosAplicados = [
                    'Colaborador: ' + (this.filtros.colaborador === 'todos' ? 'Todos' : this.filtros.colaborador),
                    'Natureza: ' + this.filtros.natureza,
                    'Forma: ' + this.filtros.forma_pagamento,
                    'Categoria: ' + this.filtros.categoria,
                    'Tipo: ' + this.filtros.tipo_item,
                    'Parcelado: ' + this.filtros.parcelado,
                    'Busca: ' + (this.filtros.busca || '-')
                ];

                const cardsForma = this.cardsForma.map((forma) => '<div class="card card-forma">' +
                    '<div class="muted">' + escaparHtml(forma.label) + '</div>' +
                    '<strong>' + escaparHtml(moeda(this.resumo.formas?.[forma.id] || 0)) + '</strong>' +
                '</div>').join('');

                const linhasDetalhes = this.detalhes.registros.map((item) => '<tr>' +
                    '<td>' + escaparHtml(this.formatarData(item.data_movimento)) + '</td>' +
                    '<td>' + escaparHtml(item.natureza) + '</td>' +
                    '<td>' + escaparHtml(item.tipo_categoria) + '</td>' +
                    '<td>' + escaparHtml(item.tipo_item) + '</td>' +
                    '<td>' + escaparHtml(item.descricao) + '</td>' +
                    '<td style="text-align:right">' + escaparHtml(moeda(item.valor)) + '</td>' +
                    '<td>' + escaparHtml(item.forma_pagamento) + '</td>' +
                    '<td>' + escaparHtml(item.parcelado ? 'Sim' : 'Nao') + '</td>' +
                    '<td>' + escaparHtml(item.parcela_label) + '</td>' +
                    '<td>' + escaparHtml(item.colaborador) + '</td>' +
                    '<td>' + escaparHtml(this.formatarDataHora(item.data_criacao)) + '</td>' +
                '</tr>').join('');

                const html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Relatorio Financeiro</title>' +
                    '<style>' +
                    'body{font-family:Arial,sans-serif;color:#0f172a;padding:24px;margin:0;}h1{margin:0 0 8px;}h2{margin:28px 0 12px;font-size:18px;}p{margin:4px 0;}ul{margin:8px 0 16px 18px;}table{width:100%;border-collapse:collapse;margin-top:12px;}th,td{border:1px solid #cbd5e1;padding:8px;font-size:12px;vertical-align:top;}th{background:#e2e8f0;text-align:left;} .cards{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:16px 0;} .cards-forma{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px;margin:16px 0 0;} .card{border:1px solid #cbd5e1;border-radius:14px;padding:14px;background:#fff;} .card strong{display:block;margin-top:8px;font-size:18px;} .muted{color:#475569;font-size:12px;text-transform:uppercase;font-weight:700;letter-spacing:0.08em;} @media print{@page{size:A4 landscape;margin:10mm;} body{padding:0;}}' +
                    '</style></head><body>' +
                    '<h1>Relatorio Financeiro - IP Cursos</h1>' +
                    '<p><strong>Periodo:</strong> ' + escaparHtml(periodo) + '</p>' +
                    '<p><strong>Emitido por:</strong> ' + escaparHtml(this.userNome || 'Usuario') + ' em ' + escaparHtml(new Date().toLocaleString('pt-BR')) + '</p>' +
                    '<ul>' + filtrosAplicados.map((item) => '<li>' + escaparHtml(item) + '</li>').join('') + '</ul>' +
                    '<div class="cards">' +
                    '<div class="card"><div class="muted">Entradas</div><strong>' + escaparHtml(moeda(this.resumo.entradas)) + '</strong></div>' +
                    '<div class="card"><div class="muted">Saidas</div><strong>' + escaparHtml(moeda(this.resumo.saidas)) + '</strong></div>' +
                    '<div class="card"><div class="muted">Saldo</div><strong>' + escaparHtml(moeda(this.resumo.saldo)) + '</strong></div>' +
                    '<div class="card"><div class="muted">Lancamentos</div><strong>' + escaparHtml(String(this.resumo.quantidade)) + '</strong></div>' +
                    '</div>' +
                    '<h2>Entradas por Forma</h2>' +
                    '<div class="cards-forma">' + cardsForma + '</div>' +
                    '<h2>Tabela Detalhada</h2>' +
                    '<table><thead><tr><th>Data</th><th>Natureza</th><th>Categoria</th><th>Tipo</th><th>Descricao</th><th>Valor</th><th>Forma</th><th>Parcelado</th><th>Parcela</th><th>Colaborador</th><th>Criado em</th></tr></thead><tbody>' + linhasDetalhes + '</tbody></table>' +
                    '</body></html>';

                const janela = window.open('', '_blank', 'width=1280,height=900');
                if (!janela) {
                    this.erro = 'O navegador bloqueou a janela de impressao.';
                    return;
                }
                janela.document.open();
                janela.document.write(html);
                janela.document.close();
                janela.focus();
                setTimeout(() => janela.print(), 250);
            },

            render(grafico, tentativa = 0) {
                const canvas = document.getElementById('graficoEntradas');
                if (!canvas || typeof Chart === 'undefined') {
                    return;
                }

                const box = canvas.parentElement;
                if (!box) {
                    return;
                }

                const largura = Math.floor(box.clientWidth || 0);
                const altura = Math.floor(box.clientHeight || 0);
                if ((largura < 80 || altura < 80) && tentativa < 10) {
                    window.clearTimeout(this.graficoTimer);
                    this.graficoTimer = window.setTimeout(() => this.render(grafico, tentativa + 1), 120);
                    return;
                }

                canvas.width = largura || 960;
                canvas.height = altura || 380;

                if (this.chart) {
                    this.chart.destroy();
                    this.chart = null;
                }

                const labels = Array.isArray(grafico?.labels) ? grafico.labels : [];
                const entradaColor = '#0ea5e9';
                const saidaColor = '#ef4444';
                const saldoColor = '#0f766e';
                const palette = ['#0ea5e9', '#1d4ed8', '#22c55e', '#f59e0b', '#8b5cf6', '#ef4444', '#06b6d4', '#0f172a'];

                let type = 'bar';
                let datasets = [];

                if (this.filtros.tipo_grafico === 'formas_entrada') {
                    type = 'pie';
                    datasets = [{
                        label: grafico?.series?.label || 'Entradas por forma',
                        data: Array.isArray(grafico?.series?.data) ? grafico.series.data.map(normalizarNumero) : [],
                        backgroundColor: palette,
                        borderColor: '#ffffff',
                        borderWidth: 2
                    }];
                } else if (this.filtros.tipo_grafico === 'colaborador_entradas') {
                    type = 'bar';
                    datasets = [{
                        label: grafico?.series?.label || 'Entradas por colaborador',
                        data: Array.isArray(grafico?.series?.data) ? grafico.series.data.map(normalizarNumero) : [],
                        backgroundColor: 'rgba(14, 165, 233, 0.82)',
                        borderColor: '#0369a1',
                        borderWidth: 2,
                        borderRadius: 12,
                        maxBarThickness: 52
                    }];
                } else if (this.filtros.tipo_grafico === 'saldo') {
                    type = 'line';
                    datasets = [{
                        label: 'Saldo',
                        data: Array.isArray(grafico?.saldo) ? grafico.saldo.map(normalizarNumero) : [],
                        borderColor: saldoColor,
                        backgroundColor: 'rgba(15, 118, 110, 0.18)',
                        fill: true,
                        tension: 0.28,
                        borderWidth: 3,
                        pointRadius: 3,
                        pointHoverRadius: 5
                    }];
                } else if (this.filtros.tipo_grafico === 'evolucao_diaria' || this.filtros.tipo_grafico === 'evolucao_mensal') {
                    type = 'line';
                    datasets = [{
                        label: 'Faturamento',
                        data: Array.isArray(grafico?.entradas) ? grafico.entradas.map(normalizarNumero) : [],
                        borderColor: '#0284c7',
                        backgroundColor: 'rgba(14, 165, 233, 0.14)',
                        fill: true,
                        tension: 0.3,
                        borderWidth: 3,
                        pointRadius: 2,
                        pointHoverRadius: 4
                    }];
                } else {
                    type = 'bar';
                    datasets = [
                        {
                            label: 'Entradas',
                            data: Array.isArray(grafico?.entradas) ? grafico.entradas.map(normalizarNumero) : [],
                            backgroundColor: 'rgba(14, 165, 233, 0.86)',
                            borderColor: '#0369a1',
                            borderWidth: 2,
                            borderRadius: 10,
                            maxBarThickness: 44
                        },
                        {
                            label: 'Saidas',
                            data: Array.isArray(grafico?.saidas) ? grafico.saidas.map(normalizarNumero) : [],
                            backgroundColor: 'rgba(239, 68, 68, 0.86)',
                            borderColor: '#be123c',
                            borderWidth: 2,
                            borderRadius: 10,
                            maxBarThickness: 44
                        }
                    ];
                }

                const options = {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'top',
                            labels: {
                                usePointStyle: true,
                                boxWidth: 10,
                                color: '#334155',
                                font: {
                                    size: 12,
                                    weight: '700'
                                }
                            }
                        },
                        tooltip: {
                            callbacks: {
                                label(context) {
                                    const raw = Array.isArray(context.dataset.data) ? context.dataset.data[context.dataIndex] : context.raw;
                                    return context.dataset.label + ': ' + moeda(raw);
                                }
                            }
                        }
                    },
                    scales: type === 'pie' ? {} : {
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                color: '#475569',
                                maxRotation: 0,
                                autoSkip: true,
                                maxTicksLimit: 14,
                                font: {
                                    size: 11,
                                    weight: '700'
                                }
                            }
                        },
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(148, 163, 184, 0.2)'
                            },
                            ticks: {
                                color: '#475569',
                                callback(value) {
                                    return moeda(value);
                                },
                                font: {
                                    size: 11,
                                    weight: '700'
                                }
                            }
                        }
                    }
                };

                this.chart = new Chart(canvas.getContext('2d'), {
                    type,
                    data: { labels, datasets },
                    options
                });
            }
        };
    };
})();


