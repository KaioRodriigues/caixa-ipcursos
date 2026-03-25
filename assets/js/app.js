(function () {
    const APP_BASE = new URL('.', window.location.href).pathname;
    const API_BASE = `${APP_BASE.replace(/\/$/, '')}/api`;
    const GRAFICO_PREF_KEY = 'ip_cursos_grafico_modo';
    const GRAFICO_MODOS_VALIDOS = ['entradas_saidas', 'saldo', 'completo'];
    const LOGIN_CAIXA_PROMPT_KEY = 'ip_cursos_caixa_login_prompt';
    const SALDO_DIARIO_CREDITO_KEY = 'ip_cursos_saldo_diario_incluir_credito';
    const SALDO_DIARIO_BAIXA_CREDITO_KEY = 'ip_cursos_saldo_diario_incluir_baixa_credito';

    const dataLocalISO = (valor = new Date()) => {
        const data = valor instanceof Date ? new Date(valor.getTime()) : new Date(valor);
        if (Number.isNaN(data.getTime())) return '';
        const ano = data.getFullYear();
        const mes = String(data.getMonth() + 1).padStart(2, '0');
        const dia = String(data.getDate()).padStart(2, '0');
        return `${ano}-${mes}-${dia}`;
    };
    const hoje = () => dataLocalISO(new Date());
    const normalizarDataFiltro = (valor) => {
        const data = String(valor || '').slice(0, 10);
        return data || hoje();
    };
    const moeda = (valor) => new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(Number(valor || 0));
    const numeroPtBr = (valor) => new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(valor || 0));
    const primeiroDiaDoMes = (dataIso = hoje()) => {
        const data = new Date(`${String(dataIso).slice(0, 10)}T12:00:00`);
        data.setDate(1);
        return dataLocalISO(data);
    };

    function formatarData(dataIso) {
        if (!dataIso) return '-';
        const s = String(dataIso).slice(0, 10);
        const p = s.split('-');
        if (p.length !== 3) return s;
        return `${p[2]}/${p[1]}/${p[0]}`;
    }

    function formatarDataHora(dataIso) {
        if (!dataIso) return '-';
        const data = new Date(String(dataIso).replace(' ', 'T'));
        if (Number.isNaN(data.getTime())) return String(dataIso);
        return data.toLocaleString('pt-BR', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    function escaparHtml(valor) {
        return String(valor ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function normalizarTextoComparacao(valor) {
        return String(valor || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .trim()
            .toLowerCase();
    }

    function nomeEhAdministracao(valor) {
        return normalizarTextoComparacao(valor) === 'administracao';
    }

    function normalizarChaveFormaPagamento(valor) {
        const texto = normalizarTextoComparacao(valor).replace(/\s+/g, '_');
        if (texto === 'baixa_credito') return 'baixa_credito';
        if (texto === 'credito') return 'credito';
        if (texto === 'debito') return 'debito';
        if (texto === 'pix') return 'pix';
        if (texto === 'dinheiro') return 'dinheiro';
        if (texto === 'deposito') return 'deposito';
        return texto;
    }

    function paginaAtual() {
        return document.body?.dataset?.page || '';
    }

    function notificarStatusCaixa(raw) {
        const status = normalizarCaixaStatus(raw);
        window.dispatchEvent(new CustomEvent('caixa-status-atualizado', {
            detail: { caixa_status: status }
        }));
        return status;
    }

    function solicitarAcaoCaixa(acao) {
        window.dispatchEvent(new CustomEvent('caixa-acao-solicitada', {
            detail: { acao }
        }));
    }

    function caixaStatusPadrao() {
        return {
            caixa_aberto: false,
            status: 'fechado',
            pode_lancar_dinheiro: false,
            sugerir_abertura: false,
            admin_pode_reabrir: false,
            turno_atual: null,
            sessao: null,
            resumo: {
                saldo_anterior_fechamento: 0,
                valor_abertura: 0,
                entradas_dinheiro: 0,
                saidas_dinheiro: 0,
                depositos: 0,
                ultimo_deposito: null,
                saldo_esperado: 0,
                valor_contado: null,
                diferenca: null,
                abertura_divergente: false,
                observacao_abertura: null,
                fechamento_divergente: false,
                observacao_fechamento: null
            }
        };
    }

    function normalizarCaixaStatus(raw) {
        const base = caixaStatusPadrao();
        if (!raw || typeof raw !== 'object') return base;

        const resumo = raw.resumo || {};
        const sessao = raw.sessao && typeof raw.sessao === 'object' ? {
            ...raw.sessao,
            saldo_anterior_fechamento: Number(raw.sessao.saldo_anterior_fechamento || resumo.saldo_anterior_fechamento || 0),
            valor_abertura: Number(raw.sessao.valor_abertura || resumo.valor_abertura || 0),
            entradas_dinheiro: Number(raw.sessao.entradas_dinheiro || resumo.entradas_dinheiro || 0),
            saidas_dinheiro: Number(raw.sessao.saidas_dinheiro || resumo.saidas_dinheiro || 0),
            depositos: Number(raw.sessao.depositos || resumo.depositos || 0),
            ultimo_deposito: raw.sessao.ultimo_deposito || resumo.ultimo_deposito || null,
            saldo_esperado: Number(raw.sessao.saldo_esperado || resumo.saldo_esperado || 0),
            reaberto_para_correcao: !!raw.sessao.reaberto_para_correcao,
            abertura_divergente: !!raw.sessao.abertura_divergente,
            observacao_abertura: raw.sessao.observacao_abertura || null,
            fechamento_divergente: !!raw.sessao.fechamento_divergente,
            observacao_fechamento: raw.sessao.observacao_fechamento || null,
            valor_contado: raw.sessao.valor_contado === null || typeof raw.sessao.valor_contado === 'undefined'
                ? null
                : Number(raw.sessao.valor_contado),
            diferenca: raw.sessao.diferenca === null || typeof raw.sessao.diferenca === 'undefined'
                ? null
                : Number(raw.sessao.diferenca)
        } : null;

        return {
            caixa_aberto: !!raw.caixa_aberto,
            status: raw.status || (sessao ? sessao.status : 'fechado'),
            pode_lancar_dinheiro: !!raw.pode_lancar_dinheiro,
            sugerir_abertura: !!raw.sugerir_abertura,
            admin_pode_reabrir: !!raw.admin_pode_reabrir,
            turno_atual: raw.turno_atual || null,
            sessao,
            resumo: {
                saldo_anterior_fechamento: Number(resumo.saldo_anterior_fechamento || sessao?.saldo_anterior_fechamento || 0),
                valor_abertura: Number(resumo.valor_abertura || sessao?.valor_abertura || 0),
                entradas_dinheiro: Number(resumo.entradas_dinheiro || sessao?.entradas_dinheiro || 0),
                saidas_dinheiro: Number(resumo.saidas_dinheiro || sessao?.saidas_dinheiro || 0),
                depositos: Number(resumo.depositos || sessao?.depositos || 0),
                ultimo_deposito: resumo.ultimo_deposito || sessao?.ultimo_deposito || null,
                saldo_esperado: Number(resumo.saldo_esperado || sessao?.saldo_esperado || 0),
                valor_contado: resumo.valor_contado === null || typeof resumo.valor_contado === 'undefined'
                    ? (sessao?.valor_contado ?? null)
                    : Number(resumo.valor_contado),
                diferenca: resumo.diferenca === null || typeof resumo.diferenca === 'undefined'
                    ? (sessao?.diferenca ?? null)
                    : Number(resumo.diferenca),
                abertura_divergente: typeof resumo.abertura_divergente === 'undefined'
                    ? !!sessao?.abertura_divergente
                    : !!resumo.abertura_divergente,
                observacao_abertura: typeof resumo.observacao_abertura === 'undefined'
                    ? (sessao?.observacao_abertura ?? null)
                    : (resumo.observacao_abertura || null),
                fechamento_divergente: typeof resumo.fechamento_divergente === 'undefined'
                    ? !!sessao?.fechamento_divergente
                    : !!resumo.fechamento_divergente,
                observacao_fechamento: typeof resumo.observacao_fechamento === 'undefined'
                    ? (sessao?.observacao_fechamento ?? null)
                    : (resumo.observacao_fechamento || null)
            }
        };
    }

    function baseCaixaModel() {
        return {
            usuarioPerfil: '',
            caixaStatus: caixaStatusPadrao(),
            modalAbrirCaixaAberto: false,
            modalDepositarCaixaAberto: false,
            modalFecharCaixaAberto: false,
            modalSaldoEspecieAberto: false,
            destaquePromptCaixa: false,
            abrindoCaixa: false,
            depositandoCaixa: false,
            fechandoCaixa: false,
            carregandoHistoricoCaixa: false,
            carregandoHistoricoDepositos: false,
            historicoCaixa: [],
            historicoDepositos: [],
            colaboradoresDeposito: [],
            usarHistoricoCaixa: false,
            recarregarMovimentosAposCaixa: false,
            formAbrirCaixa: {
                valor_abertura: '',
                abertura_divergente: false,
                observacao: ''
            },
            formDepositoCaixa: {
                valor: '',
                descricao: 'Transferencia de numerario',
                responsavel_nome: ''
            },
            formFecharCaixa: {
                valor_contado: '',
                fechamento_divergente: false,
                observacao: ''
            },
            filtrosHistoricoCaixa: {
                data_inicio: primeiroDiaDoMes(),
                data_fim: hoje(),
                status: 'todos'
            },
            filtrosHistoricoDepositos: {
                data_inicio: primeiroDiaDoMes(),
                data_fim: hoje(),
                responsavel_nome: ''
            },
            filtroOperacaoCaixa: {
                data_caixa: hoje(),
                turno_codigo: ''
            },
            turnosCaixa: [],
            turnoSugeridoCaixa: null,
            promptAberturaExibido: false,

            aplicarCaixaStatus(raw) {
                this.caixaStatus = notificarStatusCaixa(raw);
                const turnoRef = raw?.turno_atual?.codigo || raw?.sessao?.turno_codigo || '';
                const dataRef = raw?.turno_atual?.data_caixa || raw?.sessao?.data_caixa || this.filtroOperacaoCaixa.data_caixa || hoje();
                this.filtroOperacaoCaixa = {
                    data_caixa: dataRef,
                    turno_codigo: turnoRef
                };
            },

            turnoCaixaLabel() {
                const turnoAtual = this.caixaStatus.turno_atual;
                if (turnoAtual && turnoAtual.nome) {
                    return `${turnoAtual.nome} (${turnoAtual.inicio.slice(0, 5)} as ${turnoAtual.fim.slice(0, 5)})`;
                }

                const sessao = this.caixaStatus.sessao;
                if (sessao && sessao.turno_nome) {
                    return sessao.turno_nome;
                }

                return 'Fora dos turnos configurados';
            },

            turnoSelecionadoLabel() {
                const codigoSelecionado = Number(this.filtroOperacaoCaixa.turno_codigo || 0);
                if (!codigoSelecionado) {
                    return this.turnoCaixaLabel();
                }

                const turno = (this.turnosCaixa || []).find((item) => Number(item.codigo) === codigoSelecionado);
                if (turno) {
                    return `${turno.nome} (${String(turno.inicio || '').slice(0, 5)} as ${String(turno.fim || '').slice(0, 5)})`;
                }

                return this.turnoCaixaLabel();
            },

            statusCaixaLabel() {
                if (this.caixaStatus.caixa_aberto) return 'Caixa aberto';
                if (this.caixaStatus.sessao && this.caixaStatus.status === 'fechado') return 'Caixa fechado';
                if (this.caixaStatus.turno_atual) return 'Caixa nao aberto';
                return 'Sem turno ativo';
            },

            statusCaixaClasses() {
                if (this.caixaStatus.caixa_aberto) {
                    return 'border-emerald-200 bg-emerald-50 text-emerald-700';
                }
                if (this.caixaStatus.sessao && this.caixaStatus.status === 'fechado') {
                    return 'border-slate-200 bg-slate-100 text-slate-700';
                }
                if (this.caixaStatus.turno_atual) {
                    return 'border-amber-200 bg-amber-50 text-amber-700';
                }
                return 'border-slate-200 bg-white text-slate-600';
            },

            podeAbrirCaixa() {
                return !!(
                    !this.caixaStatus.caixa_aberto
                    && this.caixaStatus.sugerir_abertura
                    && (
                        this.caixaStatus.turno_atual
                        || (this.usuarioPerfil === 'admin' && this.turnoSugeridoCaixa)
                    )
                );
            },

            podeDepositarCaixa() {
                return !!this.caixaStatus.caixa_aberto;
            },

            podeFecharCaixa() {
                if (!this.caixaStatus.caixa_aberto) return false;
                if (this.caixaStatus.sessao?.reaberto_para_correcao && this.usuarioPerfil !== 'admin') {
                    return false;
                }
                return !!this.caixaStatus.caixa_aberto;
            },

            podeReabrirCaixa() {
                return !!(
                    this.caixaStatus.admin_pode_reabrir
                    || (this.usuarioPerfil === 'admin'
                        && this.caixaStatus.sessao
                        && this.caixaStatus.sessao.status === 'fechado')
                );
            },

            sessaoReabertaParaCorrecao() {
                return !!this.caixaStatus.sessao?.reaberto_para_correcao;
            },

            podeUsarDinheiroNoFrontend() {
                return !!this.caixaStatus.pode_lancar_dinheiro;
            },

            saldoEsperadoAtual() {
                return Number(this.caixaStatus.resumo?.saldo_esperado || 0);
            },

            formatarDataCaixa(dataIso) {
                return formatarData(dataIso);
            },

            formatarDataHoraCaixa(dataIso) {
                return formatarDataHora(dataIso);
            },

            async alterarFiltroDataCaixa() {
                this.filtroOperacaoCaixa.data_caixa = this.dataFiltro;
                await this.carregar();
            },

            async alterarTurnoCaixaSelecionado() {
                await this.carregar();
            },

            abrirModalAberturaCaixa(prompt = false) {
                if (!this.filtroOperacaoCaixa.turno_codigo && this.turnoSugeridoCaixa?.codigo) {
                    this.filtroOperacaoCaixa.turno_codigo = this.turnoSugeridoCaixa.codigo;
                }
                this.modalAbrirCaixaAberto = true;
                this.destaquePromptCaixa = !!prompt;
                this.formAbrirCaixa = {
                    valor_abertura: this.caixaStatus.resumo?.saldo_anterior_fechamento || 0,
                    abertura_divergente: false,
                    observacao: ''
                };
                this.erro = '';
                this.mensagem = '';
            },

            fecharModalAberturaCaixa(forcar = false) {
                if (this.abrindoCaixa && !forcar) return;
                this.modalAbrirCaixaAberto = false;
                this.destaquePromptCaixa = false;
                this.formAbrirCaixa = { valor_abertura: '', abertura_divergente: false, observacao: '' };
            },

            abrirModalDepositoCaixa() {
                this.modalDepositarCaixaAberto = true;
                this.erro = '';
                this.mensagem = '';
                if (!this.colaboradoresDeposito.length) {
                    this.carregarColaboradoresDeposito();
                }
            },

            fecharModalDepositoCaixa(forcar = false) {
                if (this.depositandoCaixa && !forcar) return;
                this.modalDepositarCaixaAberto = false;
                this.formDepositoCaixa = { valor: '', descricao: 'Transferencia de numerario', responsavel_nome: '' };
            },

            abrirModalFecharCaixa() {
                this.modalFecharCaixaAberto = true;
                this.formFecharCaixa = {
                    valor_contado: this.caixaStatus.resumo?.saldo_esperado || 0,
                    fechamento_divergente: false,
                    observacao: ''
                };
                this.erro = '';
                this.mensagem = '';
            },

            fecharModalFecharCaixa(forcar = false) {
                if (this.fechandoCaixa && !forcar) return;
                this.modalFecharCaixaAberto = false;
                this.formFecharCaixa = { valor_contado: '', fechamento_divergente: false, observacao: '' };
            },

            abrirModalSaldoEspecie() {
                this.modalSaldoEspecieAberto = true;
                this.erro = '';
                this.mensagem = '';
            },

            fecharModalSaldoEspecie() {
                this.modalSaldoEspecieAberto = false;
            },

            parametrosOperacaoCaixa() {
                const params = {};
                if (this.filtroOperacaoCaixa.data_caixa) {
                    params.data_caixa = this.filtroOperacaoCaixa.data_caixa;
                }
                if (this.filtroOperacaoCaixa.turno_codigo) {
                    params.turno_codigo = Number(this.filtroOperacaoCaixa.turno_codigo);
                }
                return params;
            },

            async carregarCaixaStatus() {
                const params = new URLSearchParams();
                const filtros = this.parametrosOperacaoCaixa();
                if (filtros.data_caixa) params.set('data_caixa', filtros.data_caixa);
                if (filtros.turno_codigo) params.set('turno_codigo', String(filtros.turno_codigo));

                const sufixo = params.toString();
                const data = await apiGet(`${API_BASE}/get_caixa_status.php${sufixo ? `?${sufixo}` : ''}`);
                if (!data) return;
                if (!data.ok) {
                    this.erro = data.erro || 'Falha ao carregar status do caixa.';
                    return;
                }
                this.turnosCaixa = Array.isArray(data.turnos) ? data.turnos : this.turnosCaixa;
                this.turnoSugeridoCaixa = data.caixa_status?.turno_sugerido || null;
                this.aplicarCaixaStatus(data.caixa_status);
            },

            consumirPromptCaixaPosLogin() {
                try {
                    const raw = sessionStorage.getItem(LOGIN_CAIXA_PROMPT_KEY);
                    if (!raw) return;
                    sessionStorage.removeItem(LOGIN_CAIXA_PROMPT_KEY);
                    const payload = JSON.parse(raw);
                    if (payload && payload.caixa_status) {
                        this.aplicarCaixaStatus(payload.caixa_status);
                    }
                } catch (_e) {
                    sessionStorage.removeItem(LOGIN_CAIXA_PROMPT_KEY);
                }
            },

            avaliarPromptAberturaAutomatica() {
                if (this.promptAberturaExibido) return;
                if (!this.caixaStatus.sugerir_abertura) return;
                if (!this.caixaStatus.turno_atual) return;
                if (this.caixaStatus.caixa_aberto) return;

                this.promptAberturaExibido = true;
                setTimeout(() => {
                    if (!this.modalAbrirCaixaAberto && !this.modalDepositarCaixaAberto && !this.modalFecharCaixaAberto) {
                        this.abrirModalAberturaCaixa(true);
                    }
                }, 200);
            },

            async abrirCaixa() {
                const divergente = !!this.formAbrirCaixa.abertura_divergente;
                const valor = Number(this.formAbrirCaixa.valor_abertura || 0);
                if (divergente) {
                    if (!Number.isFinite(valor) || valor < 0) {
                        this.erro = 'Informe o valor fisico encontrado na abertura.';
                        return;
                    }
                    if (!String(this.formAbrirCaixa.observacao || '').trim()) {
                        this.erro = 'Informe a observacao da divergencia na abertura.';
                        return;
                    }
                }

                if (this.abrindoCaixa) return;
                this.abrindoCaixa = true;
                this.erro = '';
                this.mensagem = '';

                try {
                    const data = await apiPost(`${API_BASE}/abrir_caixa.php`, {
                        ...this.formAbrirCaixa,
                        ...this.parametrosOperacaoCaixa()
                    });
                    if (!data) return;
                    if (!data.ok) {
                        this.erro = data.erro || 'Falha ao abrir caixa.';
                        return;
                    }

                    this.aplicarCaixaStatus(data.caixa_status);
                    this.mensagem = data.mensagem || 'Caixa aberto com sucesso.';
                    this.abrindoCaixa = false;
                    this.fecharModalAberturaCaixa(true);
                    if (this.recarregarMovimentosAposCaixa && typeof this.carregar === 'function') {
                        await this.carregar();
                    } else {
                        await this.carregarCaixaStatus();
                    }
                    if (this.usarHistoricoCaixa) {
                        await this.carregarHistoricoCaixa();
                    }
                } finally {
                    this.abrindoCaixa = false;
                }
            },

            async fazerDepositoCaixa() {
                const valor = Number(this.formDepositoCaixa.valor || 0);
                if (!Number.isFinite(valor) || valor <= 0) {
                    this.erro = 'Informe um valor de deposito maior que zero.';
                    return;
                }
                if (!String(this.formDepositoCaixa.responsavel_nome || '').trim()) {
                    this.erro = 'Selecione quem foi fazer o deposito na loteria.';
                    return;
                }

                if (this.depositandoCaixa) return;
                this.depositandoCaixa = true;
                this.erro = '';
                this.mensagem = '';

                try {
                    const data = await apiPost(`${API_BASE}/fazer_deposito_caixa.php`, {
                        ...this.formDepositoCaixa,
                        ...this.parametrosOperacaoCaixa()
                    });
                    if (!data) return;
                    if (!data.ok) {
                        this.erro = data.erro || 'Falha ao registrar deposito.';
                        return;
                    }

                    this.aplicarCaixaStatus(data.caixa_status);
                    const mensagemBase = data.mensagem || 'Deposito registrado com sucesso.';
                    const dataDeposito = data.deposito?.deposito?.data_caixa
                        || data.deposito?.sessao?.data_caixa
                        || this.filtroOperacaoCaixa.data_caixa
                        || hoje();

                    const syncLocal = await excelLocal.markDepositDate(dataDeposito);
                    if (syncLocal.ok) {
                        this.mensagem = `${mensagemBase} ${syncLocal.message}`;
                        this.erro = '';
                    } else if (data.excel && data.excel.ok === false) {
                        this.mensagem = mensagemBase;
                        this.erro = `Planilha pendente: ${syncLocal.message}. Graph: ${data.excel.message || 'falha ao marcar deposito.'}`;
                    } else {
                        this.mensagem = mensagemBase;
                        this.erro = `Planilha pendente: ${syncLocal.message}`;
                    }
                    this.depositandoCaixa = false;
                    this.fecharModalDepositoCaixa(true);
                    if (this.recarregarMovimentosAposCaixa && typeof this.carregar === 'function') {
                        await this.carregar();
                    } else {
                        await this.carregarCaixaStatus();
                    }
                    if (this.usarHistoricoCaixa) {
                        await this.carregarHistoricoCaixa();
                        await this.carregarHistoricoDepositos();
                    }
                } finally {
                    this.depositandoCaixa = false;
                }
            },

            async fecharCaixa() {
                const divergente = !!this.formFecharCaixa.fechamento_divergente;
                const valor = Number(this.formFecharCaixa.valor_contado || 0);
                if (divergente) {
                    if (!Number.isFinite(valor) || valor < 0) {
                        this.erro = 'Informe o valor fisico contado no fechamento.';
                        return;
                    }
                    if (!String(this.formFecharCaixa.observacao || '').trim()) {
                        this.erro = 'Informe a observacao da divergencia no fechamento.';
                        return;
                    }
                }

                if (this.fechandoCaixa) return;
                this.fechandoCaixa = true;
                this.erro = '';
                this.mensagem = '';

                try {
                    const data = await apiPost(`${API_BASE}/fechar_caixa.php`, {
                        ...this.formFecharCaixa,
                        ...this.parametrosOperacaoCaixa()
                    });
                    if (!data) return;
                    if (!data.ok) {
                        this.erro = data.erro || 'Falha ao fechar caixa.';
                        return;
                    }

                    this.aplicarCaixaStatus(data.caixa_status);
                    this.mensagem = data.mensagem || 'Caixa fechado com sucesso.';
                    this.fechandoCaixa = false;
                    this.fecharModalFecharCaixa(true);
                    if (this.recarregarMovimentosAposCaixa && typeof this.carregar === 'function') {
                        await this.carregar();
                    } else {
                        await this.carregarCaixaStatus();
                    }
                    if (this.usarHistoricoCaixa) {
                        await this.carregarHistoricoCaixa();
                    }
                } finally {
                    this.fechandoCaixa = false;
                }
            },

            async reabrirCaixa() {
                if (!this.podeReabrirCaixa()) {
                    this.erro = 'Somente administradores podem reabrir um caixa fechado.';
                    return;
                }

                const sessao = this.caixaStatus.sessao;
                const descricaoTurno = sessao
                    ? `${sessao.turno_nome} em ${this.formatarDataCaixa(sessao.data_caixa)}`
                    : 'o caixa selecionado';

                if (!confirm(`Reabrir ${descricaoTurno} para correcao? Somente administrador podera fechar novamente.`)) {
                    return;
                }

                this.erro = '';
                this.mensagem = '';

                const data = await apiPost(`${API_BASE}/reabrir_caixa.php`, this.parametrosOperacaoCaixa());
                if (!data) return;
                if (!data.ok) {
                    this.erro = data.erro || 'Falha ao reabrir caixa.';
                    return;
                }

                this.aplicarCaixaStatus(data.caixa_status);
                this.mensagem = data.mensagem || 'Caixa reaberto com sucesso.';
                if (this.recarregarMovimentosAposCaixa && typeof this.carregar === 'function') {
                    await this.carregar();
                } else {
                    await this.carregarCaixaStatus();
                }
                if (this.usarHistoricoCaixa) {
                    await this.carregarHistoricoCaixa();
                }
            },

            async carregarHistoricoCaixa() {
                const params = new URLSearchParams();
                if (this.filtrosHistoricoCaixa.data_inicio) params.set('data_inicio', this.filtrosHistoricoCaixa.data_inicio);
                if (this.filtrosHistoricoCaixa.data_fim) params.set('data_fim', this.filtrosHistoricoCaixa.data_fim);
                if (this.filtrosHistoricoCaixa.status && this.filtrosHistoricoCaixa.status !== 'todos') {
                    params.set('status', this.filtrosHistoricoCaixa.status);
                }

                this.carregandoHistoricoCaixa = true;
                try {
                    const data = await apiGet(`${API_BASE}/get_historico_fechamento_caixa.php?${params.toString()}`);
                    if (!data) return;
                    if (!data.ok) {
                        this.erro = data.erro || 'Falha ao carregar historico do caixa.';
                        return;
                    }

                    this.historicoCaixa = Array.isArray(data.historico) ? data.historico : [];
                } finally {
                    this.carregandoHistoricoCaixa = false;
                }
            },

            async carregarColaboradoresDeposito() {
                const data = await apiGet(`${API_BASE}/get_colaboradores_caixa.php`);
                if (!data) return;
                if (!data.ok) {
                    this.erro = data.erro || 'Falha ao carregar colaboradores.';
                    return;
                }

                this.colaboradoresDeposito = Array.isArray(data.colaboradores) ? data.colaboradores : [];
                if (!this.formDepositoCaixa.responsavel_nome && this.colaboradoresDeposito.length) {
                    this.formDepositoCaixa.responsavel_nome = this.colaboradoresDeposito[0];
                }
            },

            async carregarHistoricoDepositos() {
                const params = new URLSearchParams();
                if (this.filtrosHistoricoDepositos.data_inicio) params.set('data_inicio', this.filtrosHistoricoDepositos.data_inicio);
                if (this.filtrosHistoricoDepositos.data_fim) params.set('data_fim', this.filtrosHistoricoDepositos.data_fim);
                if (this.filtrosHistoricoDepositos.responsavel_nome) params.set('responsavel_nome', this.filtrosHistoricoDepositos.responsavel_nome);

                this.carregandoHistoricoDepositos = true;
                try {
                    const data = await apiGet(`${API_BASE}/get_historico_depositos_caixa.php?${params.toString()}`);
                    if (!data) return;
                    if (!data.ok) {
                        this.erro = data.erro || 'Falha ao carregar historico de depositos.';
                        return;
                    }

                    this.historicoDepositos = Array.isArray(data.depositos) ? data.depositos : [];
                } finally {
                    this.carregandoHistoricoDepositos = false;
                }
            },

            imprimirHistoricoCaixa() {
                const periodo = `${this.formatarDataCaixa(this.filtrosHistoricoCaixa.data_inicio)} ate ${this.formatarDataCaixa(this.filtrosHistoricoCaixa.data_fim)}`;
                const filtrosAplicados = [
                    'Periodo: ' + periodo,
                    'Status: ' + (this.filtrosHistoricoCaixa.status === 'todos' ? 'Todos' : this.filtrosHistoricoCaixa.status),
                ];

                const totalAbertura = this.historicoCaixa.reduce((acc, item) => acc + Number(item.valor_abertura || 0), 0);
                const totalEntradas = this.historicoCaixa.reduce((acc, item) => acc + Number(item.entradas_dinheiro || 0), 0);
                const totalSaidas = this.historicoCaixa.reduce((acc, item) => acc + Number(item.saidas_dinheiro || 0), 0);
                const totalDepositos = this.historicoCaixa.reduce((acc, item) => acc + Number(item.depositos || 0), 0);

                const linhasDetalhes = this.historicoCaixa.map((item) => '<tr>' +
                    '<td>' + escaparHtml(this.formatarDataCaixa(item.data_caixa)) + '</td>' +
                    '<td>' + escaparHtml(item.turno_nome || '-') + '</td>' +
                    '<td>' + escaparHtml(item.status || '-') + '</td>' +
                    '<td style="text-align:right">' + escaparHtml(moeda(item.valor_abertura || 0)) + '</td>' +
                    '<td style="text-align:right">' + escaparHtml(moeda(item.entradas_dinheiro || 0)) + '</td>' +
                    '<td style="text-align:right">' + escaparHtml(moeda(item.saidas_dinheiro || 0)) + '</td>' +
                    '<td style="text-align:right">' + escaparHtml(moeda(item.depositos || 0)) + '</td>' +
                    '<td style="text-align:right">' + escaparHtml(moeda(item.saldo_esperado || 0)) + '</td>' +
                    '<td style="text-align:right">' + escaparHtml(item.valor_contado === null ? '-' : moeda(item.valor_contado)) + '</td>' +
                    '<td style="text-align:right">' + escaparHtml(item.diferenca === null ? '-' : moeda(item.diferenca)) + '</td>' +
                    '<td>' + escaparHtml(item.observacao_fechamento || '-') + '</td>' +
                    '<td>' + escaparHtml(item.aberto_por_nome || '-') + '<br><span style="color:#64748b">' + escaparHtml(this.formatarDataHoraCaixa(item.aberto_em)) + '</span></td>' +
                    '<td>' + escaparHtml(item.fechado_por_nome || '-') + '<br><span style="color:#64748b">' + escaparHtml(item.fechado_em ? this.formatarDataHoraCaixa(item.fechado_em) : '-') + '</span></td>' +
                '</tr>').join('');

                const html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Historico de Fechamentos</title>' +
                    '<style>' +
                    'body{font-family:Arial,sans-serif;color:#0f172a;padding:24px;margin:0;}h1{margin:0 0 8px;}h2{margin:28px 0 12px;font-size:18px;}p{margin:4px 0;}ul{margin:8px 0 16px 18px;}table{width:100%;border-collapse:collapse;margin-top:12px;}th,td{border:1px solid #cbd5e1;padding:8px;font-size:12px;vertical-align:top;}th{background:#e2e8f0;text-align:left;} .cards{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:16px 0;} .card{border:1px solid #cbd5e1;border-radius:14px;padding:14px;background:#fff;} .card strong{display:block;margin-top:8px;font-size:18px;} .muted{color:#475569;font-size:12px;text-transform:uppercase;font-weight:700;letter-spacing:0.08em;} @media print{@page{size:A4 landscape;margin:10mm;} body{padding:0;}}' +
                    '</style></head><body>' +
                    '<h1>Relatorio de Fechamento de Caixa - IP Cursos</h1>' +
                    '<p><strong>Emitido por:</strong> ' + escaparHtml(this.usuarioNome || 'Usuario') + ' em ' + escaparHtml(new Date().toLocaleString('pt-BR')) + '</p>' +
                    '<ul>' + filtrosAplicados.map((item) => '<li>' + escaparHtml(item) + '</li>').join('') + '</ul>' +
                    '<div class="cards">' +
                    '<div class="card"><div class="muted">Abertura</div><strong>' + escaparHtml(moeda(totalAbertura)) + '</strong></div>' +
                    '<div class="card"><div class="muted">Entradas</div><strong>' + escaparHtml(moeda(totalEntradas)) + '</strong></div>' +
                    '<div class="card"><div class="muted">Saidas</div><strong>' + escaparHtml(moeda(totalSaidas)) + '</strong></div>' +
                    '<div class="card"><div class="muted">Depositos</div><strong>' + escaparHtml(moeda(totalDepositos)) + '</strong></div>' +
                    '</div>' +
                    '<h2>Tabela Detalhada</h2>' +
                    '<table><thead><tr><th>Data</th><th>Turno</th><th>Status</th><th>Abertura</th><th>Entradas</th><th>Saidas</th><th>Depositos</th><th>Saldo Esperado</th><th>Valor Contado</th><th>Diferenca</th><th>Observacao</th><th>Aberto Por</th><th>Fechado Por</th></tr></thead><tbody>' +
                    (linhasDetalhes || '<tr><td colspan="13" style="text-align:center;color:#64748b">Nenhum fechamento encontrado para os filtros aplicados.</td></tr>') +
                    '</tbody></table>' +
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

            registrarEscutaAcaoCaixa() {
                if (this._escutaAcaoCaixaRegistrada) return;
                this._escutaAcaoCaixaRegistrada = true;
                window.addEventListener('caixa-acao-solicitada', (event) => {
                    const acao = event.detail?.acao;
                    if (acao === 'abrir' && this.podeAbrirCaixa()) {
                        this.abrirModalAberturaCaixa(true);
                    }
                    if (acao === 'fechar' && this.podeFecharCaixa()) {
                        this.abrirModalFecharCaixa();
                    }
                });
            }
        };
    }

    const excelLocal = (() => {
        const DB_NAME = 'ip_cursos_fs';
        const STORE = 'handles';
        const KEY = 'onedrive_folder';
        const HANDLE_NAME_KEY = 'onedrive_folder_name';
        const PENDING_KEY = 'ip_cursos_sync_pending_dates';

        const supported = () => (
            typeof window.showDirectoryPicker === 'function'
            && typeof indexedDB !== 'undefined'
            && typeof XlsxPopulate !== 'undefined'
        );

        function normalize(v) {
            return (v || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
        }

        function openDb() {
            return new Promise((resolve, reject) => {
                const req = indexedDB.open(DB_NAME, 1);
                req.onupgradeneeded = () => {
                    const db = req.result;
                    if (!db.objectStoreNames.contains(STORE)) db.createObjectStore(STORE);
                };
                req.onsuccess = () => resolve(req.result);
                req.onerror = () => reject(req.error);
            });
        }

        function getPendingDates() {
            try {
                const raw = localStorage.getItem(PENDING_KEY);
                const arr = raw ? JSON.parse(raw) : [];
                if (!Array.isArray(arr)) return [];
                return arr.map((item) => {
                    if (typeof item === 'string') {
                        return { data: item, somenteAdministradores: false };
                    }
                    return {
                        data: String(item?.data || ''),
                        somenteAdministradores: !!item?.somenteAdministradores,
                    };
                }).filter((item) => item.data);
            } catch (_e) {
                return [];
            }
        }

        function setPendingDates(entries) {
            const normalizado = [];
            const vistos = new Set();
            (entries || []).forEach((item) => {
                const entry = typeof item === 'string'
                    ? { data: item, somenteAdministradores: false }
                    : {
                        data: String(item?.data || ''),
                        somenteAdministradores: !!item?.somenteAdministradores,
                    };
                if (!entry.data) return;
                const chave = `${entry.data}|${entry.somenteAdministradores ? '1' : '0'}`;
                if (vistos.has(chave)) return;
                vistos.add(chave);
                normalizado.push(entry);
            });
            localStorage.setItem(PENDING_KEY, JSON.stringify(normalizado));
        }

        function appendPendingDates(dates, options = {}) {
            const somenteAdministradores = !!options.somenteAdministradores;
            const novas = (dates || []).filter(Boolean).map((data) => ({
                data,
                somenteAdministradores,
            }));
            setPendingDates([...getPendingDates(), ...novas]);
        }

        function fileNamesForYear(year, options = {}) {
            if (options.somenteAdministradores) {
                return [`Caixa_${year} - Administradores.xlsx`];
            }
            return [
                `Caixa_${year}.xlsx`,
                `Caixa_${year} - Administradores.xlsx`
            ];
        }

        async function setHandle(handle) {
            const db = await openDb();
            return new Promise((resolve, reject) => {
                const tx = db.transaction(STORE, 'readwrite');
                tx.objectStore(STORE).put(handle, KEY);
                tx.oncomplete = () => resolve();
                tx.onerror = () => reject(tx.error);
            });
        }

        async function getHandle() {
            const db = await openDb();
            return new Promise((resolve, reject) => {
                const tx = db.transaction(STORE, 'readonly');
                const req = tx.objectStore(STORE).get(KEY);
                req.onsuccess = () => resolve(req.result || null);
                req.onerror = () => reject(req.error);
            });
        }

        async function ensurePermission(handle) {
            const opts = { mode: 'readwrite' };
            if ((await handle.queryPermission(opts)) === 'granted') return true;
            return (await handle.requestPermission(opts)) === 'granted';
        }

        async function getDirectoryState(requestAccess = false) {
            if (!supported()) {
                return { supported: false, configured: false, permission: 'unsupported', handle: null, name: '', message: 'Navegador sem suporte.' };
            }

            const handle = await getHandle();
            const savedName = localStorage.getItem(HANDLE_NAME_KEY) || '';
            if (!handle) {
                return { supported: true, configured: false, permission: 'missing', handle: null, name: savedName, message: 'Pasta OneDrive nao configurada.' };
            }

            const opts = { mode: 'readwrite' };
            let permission = await handle.queryPermission(opts);
            if (permission !== 'granted' && requestAccess) {
                permission = (await handle.requestPermission(opts)) === 'granted' ? 'granted' : 'denied';
            }

            const name = handle.name || savedName || 'pasta selecionada';
            if (permission === 'granted') {
                localStorage.setItem(HANDLE_NAME_KEY, name);
                return { supported: true, configured: true, permission, handle, name, message: `Pasta ativa: ${name}` };
            }

            return {
                supported: true,
                configured: true,
                permission,
                handle,
                name,
                message: `Pasta salva: ${name}. Clique em sincronizar para liberar acesso novamente, se necessario.`
            };
        }

        async function configureDirectory() {
            if (!supported()) return { ok: false, message: 'Use Chrome/Edge atualizado para manter formatacao da planilha.' };
            const handle = await window.showDirectoryPicker({ mode: 'readwrite' });
            const allowed = await ensurePermission(handle);
            if (!allowed) return { ok: false, message: 'Permissao negada para pasta.' };
            await setHandle(handle);
            localStorage.setItem(HANDLE_NAME_KEY, handle.name || 'pasta selecionada');
            return { ok: true, message: `Pasta configurada: ${handle.name}` };
        }

        async function status() {
            return getDirectoryState(false);
        }

        async function getConsolidado(data) {
            const resp = await fetch(`${API_BASE}/get_consolidado_excel.php?data=${encodeURIComponent(data)}`, {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    'Cache-Control': 'no-cache',
                    'Pragma': 'no-cache'
                }
            });
            const json = await resp.json();
            if (!json.ok) throw new Error(json.erro || 'Falha ao buscar consolidado.');
            return json.consolidado;
        }

        function findSheet(workbook, targetName) {
            const target = normalize(targetName);
            return workbook.sheets().find((s) => normalize(s.name()) === target) || null;
        }

        function findDayRow(sheet, dia) {
            for (let row = 1; row <= 300; row += 1) {
                const value = sheet.cell(`A${row}`).value();
                if (Number(value) === Number(dia)) return row;
            }
            return null;
        }

        function setCellFormulaOrValue(cell, formulaExpression, value) {
            if (formulaExpression && String(formulaExpression).startsWith('=')) {
                cell.formula(String(formulaExpression).slice(1));
            } else {
                cell.formula(null);
                cell.value(Number(value || 0));
            }
        }

        function normalizeRichTextColor(color) {
            const sanitized = String(color || '000000').trim().replace(/^#/, '');
            if (/^[0-9a-fA-F]{8}$/.test(sanitized)) {
                return sanitized.slice(2).toUpperCase();
            }
            if (/^[0-9a-fA-F]{6}$/.test(sanitized)) {
                return sanitized.toUpperCase();
            }
            return '000000';
        }

        function styleSaidaCell(cell) {
            try {
                cell.style('fontColor', 'FF0000');
            } catch (_e) {
                try {
                    cell.style({ fontColor: 'FF0000' });
                } catch (_e2) {
                    // Mantem a escrita mesmo se a biblioteca nao aceitar o estilo.
                }
            }
        }

        function writeConsolidado(sheet, row, c) {
            const formulas = c.formulas || {};
            setCellFormulaOrValue(sheet.cell(`B${row}`), formulas.dinheiro, c.dinheiro);
            setCellFormulaOrValue(sheet.cell(`C${row}`), formulas.pix, c.pix);
            setCellFormulaOrValue(sheet.cell(`D${row}`), formulas.debito, c.debito);
            setCellFormulaOrValue(sheet.cell(`E${row}`), formulas.cartao_credito, c.cartao_credito);
            setCellFormulaOrValue(sheet.cell(`F${row}`), formulas.baixa_credito, c.baixa_credito);
            const saidaCell = sheet.cell(`G${row}`);
            setCellFormulaOrValue(saidaCell, formulas.saida, c.saida);
            styleSaidaCell(saidaCell);

            const totalCell = sheet.cell(`H${row}`);
            if (!totalCell.formula()) {
                totalCell.value(Number(c.total || 0));
            }

            const descricaoCell = sheet.cell(`I${row}`);
            try {
                if (
                    typeof XlsxPopulate !== 'undefined'
                    && XlsxPopulate.RichText
                    && Array.isArray(c.descricao_itens)
                    && c.descricao_itens.length
                ) {
                    descricaoCell.value(new XlsxPopulate.RichText());
                    c.descricao_itens.forEach((item, index) => {
                        if (index > 0) {
                            descricaoCell.value().add(', ', { fontColor: '000000' });
                        }
                        descricaoCell.value().add(String(item.texto || ''), {
                            fontColor: normalizeRichTextColor(item.cor)
                        });
                    });
                } else {
                    descricaoCell.value(String(c.descricao || ''));
                    descricaoCell.style('fontColor', '000000');
                }
            } catch (_e) {
                descricaoCell.value(String(c.descricao || ''));
                descricaoCell.style('fontColor', '000000');
            }
        }

        function markDepositRow(sheet, row) {
            ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'].forEach((col) => {
                const cell = sheet.cell(`${col}${row}`);
                const fillStyle = {
                    type: 'solid',
                    patternType: 'solid',
                    color: 'FFFF00',
                    fgColor: 'FFFF00',
                    bgColor: 'FFFF00'
                };

                try {
                    cell.style('fill', fillStyle);
                } catch (_e) {
                    try {
                        cell.style({
                            fill: fillStyle
                        });
                    } catch (_e2) {
                        cell.style('fill', {
                            type: 'solid',
                            color: 'FFFF00'
                        });
                    }
                }
            });
        }

        async function syncDates(dates, options = {}) {
            try {
                const st = await getDirectoryState(true);
                if (!st.supported || !st.configured) return { ok: false, message: st.message };
                if (st.permission !== 'granted') return { ok: false, message: 'Permissao da pasta nao foi concedida.' };

                const unique = [...new Set((dates || []).filter(Boolean))];
                if (!unique.length) return { ok: true, message: 'Nenhuma data para sincronizar.' };

                const byYear = {};
                for (const d of unique) {
                    const c = await getConsolidado(d);
                    const year = String(c.data_movimento || d).slice(0, 4);
                    if (!byYear[year]) byYear[year] = [];
                    byYear[year].push(c);
                }

                for (const year of Object.keys(byYear)) {
                    for (const fileName of fileNamesForYear(year, options)) {
                        let fileHandle;
                        try {
                            fileHandle = await st.handle.getFileHandle(fileName, { create: false });
                        } catch (_e) {
                            return { ok: false, message: `Arquivo ${fileName} nao encontrado na pasta selecionada.` };
                        }

                        const file = await fileHandle.getFile();
                        const buffer = await file.arrayBuffer();
                        const workbook = await XlsxPopulate.fromDataAsync(buffer);

                        for (const c of byYear[year]) {
                            const sheet = findSheet(workbook, c.aba);
                            if (!sheet) return { ok: false, message: `Aba ${c.aba} nao encontrada no arquivo ${fileName}.` };

                            const row = findDayRow(sheet, c.dia);
                            if (!row) return { ok: false, message: `Dia ${c.dia} nao encontrado na coluna A da aba ${c.aba}.` };

                            writeConsolidado(sheet, row, c);
                        }

                        const out = await workbook.outputAsync();
                        const writable = await fileHandle.createWritable();
                        await writable.write(out);
                        await writable.close();
                    }
                }

                const totalArquivos = options.somenteAdministradores ? 1 : 2;
                return { ok: true, message: `Planilhas atualizadas (${unique.length} dia(s) em ${totalArquivos} arquivo(s)).` };
            } catch (e) {
                return { ok: false, message: e && e.message ? e.message : 'Falha ao atualizar planilha.' };
            }
        }

        async function syncPendingDates() {
            const pending = getPendingDates();
            if (!pending.length) return { ok: true, message: '' };

            const grupos = [
                {
                    datas: pending.filter((item) => !item.somenteAdministradores).map((item) => item.data),
                    options: { somenteAdministradores: false },
                },
                {
                    datas: pending.filter((item) => item.somenteAdministradores).map((item) => item.data),
                    options: { somenteAdministradores: true },
                }
            ].filter((grupo) => grupo.datas.length);

            for (const grupo of grupos) {
                const res = await syncDates(grupo.datas, grupo.options);
                if (!res.ok) return res;
            }

            setPendingDates([]);
            return { ok: true, message: 'Pendencias de planilha sincronizadas.' };
        }

        async function markDepositDate(data) {
            try {
                const st = await getDirectoryState(true);
                if (!st.supported || !st.configured) return { ok: false, message: st.message };
                if (st.permission !== 'granted') return { ok: false, message: 'Permissao da pasta nao foi concedida.' };

                const c = await getConsolidado(data);
                const year = String(c.data_movimento || data).slice(0, 4);
                for (const fileName of fileNamesForYear(year)) {
                    let fileHandle;
                    try {
                        fileHandle = await st.handle.getFileHandle(fileName, { create: false });
                    } catch (_e) {
                        return { ok: false, message: `Arquivo ${fileName} nao encontrado na pasta selecionada.` };
                    }

                    const file = await fileHandle.getFile();
                    const buffer = await file.arrayBuffer();
                    const workbook = await XlsxPopulate.fromDataAsync(buffer);
                    const sheet = findSheet(workbook, c.aba);
                    if (!sheet) return { ok: false, message: `Aba ${c.aba} nao encontrada no arquivo ${fileName}.` };

                    const row = findDayRow(sheet, c.dia);
                    if (!row) return { ok: false, message: `Dia ${c.dia} nao encontrado na coluna A da aba ${c.aba}.` };

                    writeConsolidado(sheet, row, c);
                    markDepositRow(sheet, row);

                    const out = await workbook.outputAsync();
                    const writable = await fileHandle.createWritable();
                    await writable.write(out);
                    await writable.close();
                }

                return { ok: true, message: `Planilhas locais OK!` };
            } catch (e) {
                return { ok: false, message: e && e.message ? e.message : 'Falha ao pintar deposito na planilha local.' };
            }
        }

        return { supported, configureDirectory, status, syncDates, appendPendingDates, syncPendingDates, markDepositDate };
    })();

    async function apiGet(url) {
        try {
            const resp = await fetch(url, {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    'Cache-Control': 'no-cache',
                    'Pragma': 'no-cache'
                }
            });
            if (resp.status === 401) {
                window.location.href = `${APP_BASE}login.php`;
                return null;
            }
            const texto = await resp.text();
            try {
                return JSON.parse(texto);
            } catch (_e) {
                return { ok: false, erro: 'Resposta invalida ao carregar dados.' };
            }
        } catch (_e) {
            return { ok: false, erro: 'Falha de comunicacao com o servidor.' };
        }
    }

    async function apiPost(url, payload) {
        try {
            const resp = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    'Content-Type': 'application/json',
                    'Cache-Control': 'no-cache',
                    'Pragma': 'no-cache'
                },
                body: JSON.stringify(payload || {})
            });
            if (resp.status === 401 && !String(url || '').includes('/login.php')) {
                window.location.href = `${APP_BASE}login.php`;
                return null;
            }
            const texto = await resp.text();
            try {
                return JSON.parse(texto);
            } catch (_e) {
                return { ok: false, erro: 'Resposta invalida do servidor ao salvar.' };
            }
        } catch (_e) {
            return { ok: false, erro: 'Falha de comunicacao com o servidor.' };
        }
    }

    function baseMovimentosModel() {
        return {
            ...baseCaixaModel(),
            dataFiltro: hoje(),
            movimentos: [],
            resumo: {
                entradas: 0,
                entradas_base: 0,
                saidas: 0,
                saldo: 0,
                saldo_base: 0,
                detalhado: { dinheiro: 0, pix: 0, debito: 0, credito: 0, baixa_credito: 0, deposito: 0 }
            },
            mensagem: '',
            erro: '',
            usuarioNome: '',
            usuarioPerfil: '',
            tiposEntrada: [],
            setoresSaida: [],
            categoriasSaida: [],
            excelDisponivel: false,
            excelConfigurado: false,
            excelStatus: 'Verificando...',
            incluirCartaoCreditoNoSaldoDiario: localStorage.getItem(SALDO_DIARIO_CREDITO_KEY) !== '0',
            incluirBaixaCreditoNoSaldoDiario: localStorage.getItem(SALDO_DIARIO_BAIXA_CREDITO_KEY) === '1',
            versaoMovimentos: '',
            autoRefreshTimer: null,
            autoRefreshIntervalMs: 5000,
            atualizandoAutomaticamente: false,
            salvandoNovo: false,
            salvandoEdicao: false,
            excluindo: false,
            modalEdicaoAberto: false,
            modalExclusaoAberto: false,
            modalSetoresAberto: false,
            modalTiposEntradaAberto: false,
            itemExclusao: null,
            salvandoSetor: false,
            novoSetorNome: '',
            salvandoTipoEntrada: false,
            novoTipoEntradaNome: '',
            formNovo: {
                id: 0,
                data_movimento: hoje(),
                natureza: 'entrada',
                tipo_categoria: 'Mensalidade',
                tipo_personalizado: '',
                descricao: '',
                observacao: '',
                valor: '',
                forma_pagamento: 'Pix',
                setor_id: '',
                categoria_saida_id: '',
                subcategoria_financeira_id: '',
                parcelado: false,
                total_parcelas: 2
            },
            formEdicao: {
                id: 0,
                data_movimento: hoje(),
                natureza: 'entrada',
                tipo_categoria: 'Mensalidade',
                tipo_personalizado: '',
                descricao: '',
                observacao: '',
                valor: '',
                forma_pagamento: 'Pix',
                setor_id: '',
                categoria_saida_id: '',
                subcategoria_financeira_id: '',
                parcelado: false,
                total_parcelas: 2
            },
            moeda,

            tipoEntradaPadrao() {
                return this.tiposEntrada.some((item) => item.nome === 'Mensalidade')
                    ? 'Mensalidade'
                    : (this.tiposEntrada[0]?.nome || 'Mensalidade');
            },

            novoFormulario(dataMovimento = null) {
                return {
                    id: 0,
                    data_movimento: dataMovimento || this.dataFiltro || hoje(),
                    natureza: 'entrada',
                    tipo_categoria: this.tipoEntradaPadrao(),
                    tipo_personalizado: '',
                    descricao: '',
                    observacao: '',
                    valor: '',
                    forma_pagamento: 'Pix',
                    setor_id: '',
                    categoria_saida_id: '',
                    subcategoria_financeira_id: '',
                    parcelado: false,
                    total_parcelas: 2
                };
            },

            resetNovoFormulario() {
                this.formNovo = this.novoFormulario();
            },

            definirNaturezaFormulario(formulario, natureza) {
                formulario.natureza = natureza;
                if (natureza === 'entrada') {
                    if (!String(formulario.tipo_categoria || '').trim() || formulario.tipo_categoria === 'Saida') {
                    formulario.tipo_categoria = this.tipoEntradaPadrao();
                    }
                    formulario.tipo_personalizado = '';
                    formulario.setor_id = '';
                    formulario.categoria_saida_id = '';
                    formulario.subcategoria_financeira_id = '';
                    return;
                }

                formulario.tipo_categoria = 'Saida';
                formulario.tipo_personalizado = '';
                formulario.subcategoria_financeira_id = '';
                formulario.parcelado = false;
            },

            categoriasFiltradasSaida(formulario) {
                const setorId = Number(formulario?.setor_id || 0);
                if (!setorId) return [];
                return (this.categoriasSaida || []).filter((item) => Number(item.setor_id) === setorId);
            },

            atualizarCategoriaAoTrocarSetor(formulario) {
                const categoriaId = Number(formulario?.categoria_saida_id || 0);
                if (!categoriaId) return;

                const categoriaValida = this.categoriasFiltradasSaida(formulario)
                    .some((item) => Number(item.id) === categoriaId);

                if (!categoriaValida) {
                    formulario.categoria_saida_id = '';
                }
            },

            garantirTipoEntradaValido(formulario) {
                if (!formulario || formulario.natureza !== 'entrada') return;
                const tipoAtual = String(formulario.tipo_categoria || '').trim();
                const existe = this.tiposEntrada.some((item) => item.nome === tipoAtual);
                if (!existe) {
                    formulario.tipo_categoria = this.tipoEntradaPadrao();
                }
            },

            totalEntradasDiarias() {
                const base = Number(this.resumo.entradas_base ?? this.resumo.entradas ?? 0);
                const credito = Number(this.resumo?.detalhado?.credito || 0);
                const baixaCredito = Number(this.resumo?.detalhado?.baixa_credito || 0);
                let total = base;

                if (this.incluirCartaoCreditoNoSaldoDiario) {
                    total += credito;
                }

                if (this.incluirBaixaCreditoNoSaldoDiario) {
                    total += baixaCredito;
                }

                return total;
            },

            totalSaldoDiario() {
                return this.totalEntradasDiarias() - Number(this.resumo.saidas || 0);
            },

            salvarPreferenciasSaldoDiario() {
                localStorage.setItem(
                    SALDO_DIARIO_CREDITO_KEY,
                    this.incluirCartaoCreditoNoSaldoDiario ? '1' : '0'
                );
                localStorage.setItem(
                    SALDO_DIARIO_BAIXA_CREDITO_KEY,
                    this.incluirBaixaCreditoNoSaldoDiario ? '1' : '0'
                );
            },

            resetFormularioEdicao() {
                this.formEdicao = this.novoFormulario();
            },

            fecharEdicao() {
                this.modalEdicaoAberto = false;
                this.resetFormularioEdicao();
            },

            cancelarEdicao() {
                if (this.salvandoEdicao) return;
                this.fecharEdicao();
                this.erro = '';
                this.mensagem = '';
            },

            prepararExclusao(item) {
                if (this.bloquearAcaoMovimentoAdministrativo(item)) {
                    return;
                }
                const parcelado = Number(item.parcelado) === 1 && Number(item.total_parcelas || 1) > 1;
                this.mensagem = '';
                this.erro = '';
                this.itemExclusao = {
                    id: Number(item.id || 0),
                    descricao: item.descricao || 'Sem descricao',
                    natureza: item.natureza || '',
                    data_movimento: item.data_movimento || '',
                    valor: Number(item.valor || 0),
                    parcelado,
                    total_parcelas: Number(item.total_parcelas || 1)
                };
                this.modalExclusaoAberto = true;
            },

            cancelarExclusao() {
                if (this.excluindo) return;
                this.modalExclusaoAberto = false;
                this.itemExclusao = null;
                this.erro = '';
            },

            ordenarSetoresSaida() {
                this.setoresSaida = [...(this.setoresSaida || [])].sort((a, b) =>
                    String(a.nome || '').localeCompare(String(b.nome || ''), 'pt-BR')
                );
            },

            setorEhAdministracao(setor) {
                return nomeEhAdministracao(setor?.nome || '');
            },

            movimentoEhAdministracao(item) {
                return this.setorEhAdministracao({ nome: item?.setor_nome || '' });
            },

            bloquearAcaoMovimentoAdministrativo(item) {
                if (!this.movimentoEhAdministracao(item) || paginaAtual() !== 'movimentos') {
                    return false;
                }

                this.mensagem = '';
                this.erro = 'Saidas administrativas devem ser gerenciadas na aba Gerenciamento Financeiro.';
                if (this.usuarioPerfil === 'admin') {
                    window.setTimeout(() => {
                        window.location.href = `${APP_BASE}financeiro.php`;
                    }, 150);
                }
                return true;
            },

            ordenarTiposEntrada() {
                this.tiposEntrada = [...(this.tiposEntrada || [])].sort((a, b) =>
                    String(a.nome || '').localeCompare(String(b.nome || ''), 'pt-BR')
                );
            },

            abrirGerenciadorSetores() {
                if (this.usuarioPerfil !== 'admin') return;
                this.modalSetoresAberto = true;
                this.novoSetorNome = '';
                this.mensagem = '';
                this.erro = '';
            },

            fecharGerenciadorSetores() {
                if (this.salvandoSetor) return;
                this.modalSetoresAberto = false;
                this.novoSetorNome = '';
            },

            abrirGerenciadorTiposEntrada() {
                if (this.usuarioPerfil !== 'admin') return;
                this.modalTiposEntradaAberto = true;
                this.novoTipoEntradaNome = '';
                this.mensagem = '';
                this.erro = '';
            },

            fecharGerenciadorTiposEntrada() {
                if (this.salvandoTipoEntrada) return;
                this.modalTiposEntradaAberto = false;
                this.novoTipoEntradaNome = '';
            },

            mensagemExclusao() {
                if (!this.itemExclusao) {
                    return 'Deseja excluir este lancamento?';
                }

                if (this.itemExclusao.parcelado) {
                    return 'Este lancamento e parcelado. Excluir vai remover todas as parcelas dessa venda. Deseja continuar?';
                }

                return 'Deseja excluir este lancamento?';
            },

            async init() {
                const dadosUsuario = await apiGet(`${API_BASE}/me.php`);
                if (dadosUsuario && dadosUsuario.ok) {
                    this.usuarioNome = dadosUsuario.usuario?.nome || '';
                    this.usuarioPerfil = dadosUsuario.usuario?.perfil || '';
                    this.aplicarCaixaStatus(dadosUsuario.caixa_status);
                    const dataInicialCaixa = dadosUsuario.caixa_status?.turno_atual?.data_caixa
                        || dadosUsuario.caixa_status?.sessao?.data_caixa
                        || '';
                    this.dataFiltro = normalizarDataFiltro(dataInicialCaixa || this.dataFiltro);
                    this.filtroOperacaoCaixa.data_caixa = this.dataFiltro;
                    this.formNovo.data_movimento = this.dataFiltro;
                    this.formEdicao.data_movimento = this.dataFiltro;
                }
                await this.atualizarStatusExcel();
                this.recarregarMovimentosAposCaixa = true;
                this.registrarEscutaAcaoCaixa();
                this.formNovo = this.novoFormulario();
                this.formEdicao = this.novoFormulario();
                await this.carregar();
                await this.carregarCaixaStatus();
                this.iniciarAtualizacaoAutomatica();
                this.consumirPromptCaixaPosLogin();
                await this.processarPendencias();
            },

            destruirAtualizacaoAutomatica() {
                if (this.autoRefreshTimer) {
                    window.clearInterval(this.autoRefreshTimer);
                    this.autoRefreshTimer = null;
                }
            },

            iniciarAtualizacaoAutomatica() {
                this.destruirAtualizacaoAutomatica();

                document.addEventListener('visibilitychange', async () => {
                    if (!document.hidden) {
                        await this.verificarAtualizacaoAutomatica();
                    }
                });
                window.addEventListener('beforeunload', () => this.destruirAtualizacaoAutomatica(), { once: true });

                this.autoRefreshTimer = window.setInterval(() => {
                    this.verificarAtualizacaoAutomatica();
                }, this.autoRefreshIntervalMs);
            },

            podeAtualizarAutomaticamente() {
                return !document.hidden
                    && !this.salvandoNovo
                    && !this.salvandoEdicao
                    && !this.excluindo
                    && !this.modalEdicaoAberto
                    && !this.modalExclusaoAberto
                    && !this.atualizandoAutomaticamente;
            },

            async buscarVersaoMovimentos() {
                const params = new URLSearchParams();
                params.set('data', this.dataFiltro);
                if (this.filtroOperacaoCaixa.turno_codigo) {
                    params.set('turno_codigo', String(this.filtroOperacaoCaixa.turno_codigo));
                }

                const data = await apiGet(`${API_BASE}/get_movimentos_version.php?${params.toString()}`);
                if (!data || !data.ok) return '';
                return String(data.versao || '');
            },

            async verificarAtualizacaoAutomatica() {
                if (!this.podeAtualizarAutomaticamente()) return;

                this.atualizandoAutomaticamente = true;
                try {
                    const novaVersao = await this.buscarVersaoMovimentos();
                    if (!novaVersao) return;

                    if (!this.versaoMovimentos) {
                        this.versaoMovimentos = novaVersao;
                        return;
                    }

                    if (novaVersao !== this.versaoMovimentos) {
                        await this.carregar();
                    }
                } finally {
                    this.atualizandoAutomaticamente = false;
                }
            },

            async atualizarStatusExcel() {
                const st = await excelLocal.status();
                this.excelDisponivel = !!st.supported;
                this.excelConfigurado = !!st.configured;
                this.excelStatus = st.message;
            },

            async configurarPastaOneDrive() {
                this.mensagem = '';
                this.erro = '';
                const res = await excelLocal.configureDirectory();
                if (res.ok) this.mensagem = res.message;
                else this.erro = res.message;
                await this.atualizarStatusExcel();
                await this.processarPendencias();
            },

            async sincronizarDiaAtualNoExcel() {
                this.mensagem = '';
                this.erro = '';
                const res = await excelLocal.syncDates([this.dataFiltro]);
                if (res.ok) this.mensagem = res.message;
                else this.erro = res.message;
                await this.atualizarStatusExcel();
            },

            async processarPendencias() {
                const res = await excelLocal.syncPendingDates();
                if (res.ok && res.message) this.mensagem = res.message;
            },

            async carregar() {
                this.dataFiltro = normalizarDataFiltro(this.dataFiltro);
                this.filtroOperacaoCaixa.data_caixa = this.dataFiltro;
                const params = new URLSearchParams();
                params.set('data', this.dataFiltro);
                if (this.filtroOperacaoCaixa.turno_codigo) {
                    params.set('turno_codigo', String(this.filtroOperacaoCaixa.turno_codigo));
                }

                const data = await apiGet(`${API_BASE}/get_movimentos.php?${params.toString()}`);
                if (!data) return;

                if (!data.ok) {
                    this.erro = data.erro || 'Falha ao carregar movimentos.';
                    return;
                }

                if (data.data_filtro) {
                    this.dataFiltro = normalizarDataFiltro(data.data_filtro);
                }
                this.usuarioNome = data.usuario?.nome || '';
                this.usuarioPerfil = data.usuario?.perfil || '';
                this.tiposEntrada = Array.isArray(data.tipos_entrada) ? data.tipos_entrada : [];
                this.ordenarTiposEntrada();
                this.garantirTipoEntradaValido(this.formNovo);
                this.garantirTipoEntradaValido(this.formEdicao);
                this.setoresSaida = Array.isArray(data.setores) ? data.setores : [];
                this.setoresSaida = this.setoresSaida.filter((item) => !this.setorEhAdministracao(item));
                this.categoriasSaida = Array.isArray(data.categorias_saida) ? data.categorias_saida : [];
                this.ordenarSetoresSaida();
                this.turnosCaixa = Array.isArray(data.turnos) ? data.turnos : this.turnosCaixa;
                this.turnoSugeridoCaixa = data.caixa_status?.turno_sugerido || this.turnoSugeridoCaixa;
                if (!this.filtroOperacaoCaixa.turno_codigo && this.turnoSugeridoCaixa?.codigo) {
                    this.filtroOperacaoCaixa.turno_codigo = this.turnoSugeridoCaixa.codigo;
                }
                this.aplicarCaixaStatus(data.caixa_status);
                this.movimentos = (data.movimentos || []).filter((item) => !this.movimentoEhBaixaCreditoVisual(item));
                this.resumo = data.resumo_dia || this.resumo;
                this.versaoMovimentos = String(data.versao || '');
                this.formNovo.data_movimento = this.dataFiltro;
                this.formEdicao.data_movimento = this.dataFiltro;
                this.avaliarPromptAberturaAutomatica();
            },

            dataBaseParcelada(item) {
                if (item.data_venda_origem) {
                    return String(item.data_venda_origem).slice(0, 10);
                }
                const base = new Date(`${item.data_movimento}T12:00:00`);
                const parcelaAtual = Math.max(1, Number(item.parcela_atual || 1));
                base.setMonth(base.getMonth() - (parcelaAtual - 1));
                return dataLocalISO(base);
            },

            movimentoEhBaixaCreditoVisual(item) {
                return ['recebimento_parcela', 'recebimento_credito_avista'].includes(String(item?.tipo_registro || ''));
            },

            montarFormularioEdicao(item) {
                const parcelado = Number(item.parcelado) === 1 && Number(item.total_parcelas || 1) > 1;
                const ehVendaVisual = ['venda_parcelada', 'venda_credito_avista'].includes(item.tipo_registro);
                const valor = parcelado
                    ? (ehVendaVisual
                        ? Number(item.valor || 0)
                        : Number((Number(item.valor || 0) * Number(item.total_parcelas || 1)).toFixed(2)))
                    : Number(item.valor || 0);

                return {
                    id: Number(item.id || 0),
                    data_movimento: parcelado ? this.dataBaseParcelada(item) : item.data_movimento,
                    natureza: item.natureza || 'entrada',
                    tipo_categoria: item.natureza === 'entrada' ? (item.tipo_categoria || item.tipo_item || 'Mensalidade') : (item.tipo_item || 'Saida'),
                    tipo_personalizado: '',
                    descricao: item.descricao || '',
                    observacao: item.observacao || '',
                    valor,
                    forma_pagamento: item.forma_pagamento || 'Pix',
                    setor_id: item.setor_id ? Number(item.setor_id) : '',
                    categoria_saida_id: item.categoria_saida_id ? Number(item.categoria_saida_id) : '',
                    subcategoria_financeira_id: item.subcategoria_financeira_id ? Number(item.subcategoria_financeira_id) : '',
                    parcelado,
                    total_parcelas: Number(item.total_parcelas || 2)
                };
            },

            descricaoLancamento(item) {
                return String(item.descricao || 'Sem descricao').trim() || 'Sem descricao';
            },

            descricaoLancamentoResumida(item) {
                const descricao = this.descricaoLancamento(item);
                const limite = 32;
                if (descricao.length <= limite) {
                    return descricao;
                }
                return `${descricao.slice(0, limite).trimEnd()}...`;
            },

            tipoLancamento(item) {
                if (item.natureza === 'saida' && item.setor_nome) {
                    return String(item.setor_nome);
                }
                return item.tipo_item || '-';
            },

            statusFinanceiro(item) {
                const forma = String(item.forma_pagamento || '');
                const totalParcelas = Math.max(1, Number(item.total_parcelas || 1));
                const parcelaAtual = Math.max(1, Number(item.parcela_atual || 1));

                if (item.natureza === 'saida' && item.categoria_saida_nome) {
                    return String(item.categoria_saida_nome);
                }

                if (forma === 'Credito' && item.tipo_registro === 'venda_parcelada') {
                    return `Parcelado ${totalParcelas}x`;
                }

                if (forma === 'Credito' && item.tipo_registro === 'recebimento_parcela') {
                    return `Parcela ${parcelaAtual}/${totalParcelas}`;
                }

                if (forma === 'Credito' && item.tipo_registro === 'venda_credito_avista') {
                    return 'A vista D+30';
                }

                if (forma === 'Credito' && item.tipo_registro === 'recebimento_credito_avista') {
                    return 'Receb. D+30';
                }

                if (forma === 'Credito') {
                    return 'A vista';
                }

                return forma || 'Padrao';
            },

            statusFinanceiroResumido(item) {
                const status = String(this.statusFinanceiro(item) || 'Padrao').trim();
                const limite = 14;
                if (status.length <= limite) {
                    return status;
                }
                return `${status.slice(0, limite).trimEnd()}...`;
            },

            classesStatusFinanceiro(item) {
                if (item.tipo_registro === 'venda_parcelada') {
                    return 'border-amber-200 bg-amber-50 text-amber-700';
                }
                if (item.tipo_registro === 'recebimento_parcela') {
                    return 'border-sky-200 bg-sky-50 text-sky-700';
                }
                if (item.tipo_registro === 'venda_credito_avista') {
                    return 'border-orange-200 bg-orange-50 text-orange-700';
                }
                if (item.tipo_registro === 'recebimento_credito_avista') {
                    return 'border-cyan-200 bg-cyan-50 text-cyan-700';
                }
                if (String(item.forma_pagamento || '') === 'Credito') {
                    return 'border-emerald-200 bg-emerald-50 text-emerald-700';
                }
                return 'border-slate-200 bg-slate-50 text-slate-600';
            },

            classesDescricaoLancamento(item) {
                if (item.tipo_registro === 'venda_parcelada') {
                    return 'text-amber-700 font-semibold';
                }
                if (item.tipo_registro === 'recebimento_parcela') {
                    return 'text-sky-700 font-semibold';
                }
                if (item.tipo_registro === 'venda_credito_avista') {
                    return 'text-orange-700 font-semibold';
                }
                if (item.tipo_registro === 'recebimento_credito_avista') {
                    return 'text-cyan-700 font-semibold';
                }
                return 'text-slate-700';
            },

            prepararEdicao(item) {
                if (this.bloquearAcaoMovimentoAdministrativo(item)) {
                    return;
                }
                const parcelado = Number(item.parcelado) === 1 && Number(item.total_parcelas || 1) > 1;
                const creditoAvistaDiferido = ['venda_credito_avista', 'recebimento_credito_avista'].includes(item.tipo_registro);
                this.mensagem = parcelado
                    ? 'Edicao de credito parcelado atualiza todas as parcelas da venda.'
                    : (creditoAvistaDiferido ? 'Edicao de credito a vista D+30 atualiza a venda visual e o recebimento futuro.' : '');
                this.erro = '';
                this.formEdicao = this.montarFormularioEdicao(item);
                this.modalEdicaoAberto = true;
            },

            validarFormulario(formulario, emEdicao = false) {
                if (emEdicao && Number(formulario.id || 0) <= 0) {
                    return 'Nao foi possivel identificar o lancamento em edicao.';
                }

                if (!String(formulario.data_movimento || '').trim()) {
                    return 'Informe a data do movimento.';
                }

                if (!['entrada', 'saida'].includes(String(formulario.natureza || ''))) {
                    return 'Natureza invalida.';
                }

                if (!String(formulario.descricao || '').trim()) {
                    return 'Informe a descricao do lancamento.';
                }

                if (formulario.natureza === 'saida') {
                    const setorId = Number(formulario.setor_id || 0);
                    const categoriaId = Number(formulario.categoria_saida_id || 0);

                    if ((setorId > 0 && categoriaId <= 0) || (setorId <= 0 && categoriaId > 0)) {
                        return 'Para saidas, selecione setor e categoria juntos.';
                    }
                }

                const valor = parseFloat(formulario.valor);
                if (!Number.isFinite(valor) || valor <= 0) {
                    return 'Informe um valor valido maior que zero.';
                }

                const parcelado = formulario.natureza === 'entrada' && formulario.forma_pagamento === 'Credito' && !!formulario.parcelado;
                if (parcelado && Number(formulario.total_parcelas || 0) < 2) {
                    return 'Informe ao menos 2 parcelas para vendas no credito.';
                }

                if (String(formulario.forma_pagamento || '') === 'Dinheiro' && !this.podeUsarDinheiroNoFrontend()) {
                    return 'Lancamentos em dinheiro exigem caixa aberto para o turno atual.';
                }

                return '';
            },

            montarPayloadFormulario(formulario) {
                const valor = parseFloat(formulario.valor);
                const parcelado = formulario.natureza === 'entrada' && formulario.forma_pagamento === 'Credito' && !!formulario.parcelado;

                return {
                    ...formulario,
                    id: Number(formulario.id || 0),
                    data_movimento: String(formulario.data_movimento || '').trim(),
                    natureza: formulario.natureza,
                    tipo_categoria: formulario.natureza === 'saida' ? 'Saida' : formulario.tipo_categoria,
                    tipo_personalizado: formulario.natureza === 'saida' ? '' : String(formulario.tipo_personalizado || '').trim(),
                    descricao: String(formulario.descricao || '').trim(),
                    observacao: String(formulario.observacao || '').trim(),
                    valor,
                    forma_pagamento: formulario.forma_pagamento,
                    setor_id: formulario.natureza === 'saida' ? (Number(formulario.setor_id || 0) || null) : null,
                    categoria_saida_id: formulario.natureza === 'saida' ? (Number(formulario.categoria_saida_id || 0) || null) : null,
                    subcategoria_financeira_id: formulario.natureza === 'saida' ? (Number(formulario.subcategoria_financeira_id || 0) || null) : null,
                    parcelado,
                    total_parcelas: parcelado ? Math.max(2, Number(formulario.total_parcelas || 2)) : 1
                };
            },

            async criarCategoriaRapida(formulario) {
                if (this.usuarioPerfil !== 'admin') {
                    return;
                }

                const setorId = Number(formulario?.setor_id || 0);
                if (setorId <= 0) {
                    this.mensagem = '';
                    this.erro = 'Selecione um setor antes de criar a categoria.';
                    return;
                }

                const nome = window.prompt('Nome da categoria:');
                if (nome === null) {
                    return;
                }

                this.mensagem = '';
                this.erro = '';

                const data = await apiPost(`${API_BASE}/criar_categoria_saida.php`, {
                    nome: String(nome || '').trim(),
                    setor_id: setorId
                });
                if (!data) return;

                if (!data.ok) {
                    this.erro = data.erro || 'Falha ao criar categoria.';
                    return;
                }

                if (data.categoria && !this.categoriasSaida.some((item) => Number(item.id) === Number(data.categoria.id))) {
                    this.categoriasSaida.push(data.categoria);
                }

                formulario.categoria_saida_id = data.categoria?.id ? Number(data.categoria.id) : '';
                this.mensagem = data.mensagem || 'Categoria criada com sucesso.';
            },

            async criarSetorRapido() {
                if (this.usuarioPerfil !== 'admin') return;

                const nome = String(this.novoSetorNome || '').trim();
                if (!nome) {
                    this.erro = 'Informe o nome do setor.';
                    this.mensagem = '';
                    return;
                }

                this.salvandoSetor = true;
                this.erro = '';
                this.mensagem = '';

                try {
                    const data = await apiPost(`${API_BASE}/criar_setor.php`, { nome });
                    if (!data) return;
                    if (!data.ok) {
                        this.erro = data.erro || 'Falha ao salvar setor.';
                        return;
                    }

                    const setor = data.setor || null;
                    if (setor) {
                        const index = this.setoresSaida.findIndex((item) => Number(item.id) === Number(setor.id));
                        if (index >= 0) {
                            this.setoresSaida.splice(index, 1, setor);
                        } else {
                            this.setoresSaida.push(setor);
                        }
                        this.ordenarSetoresSaida();
                    }

                    this.novoSetorNome = '';
                    this.mensagem = data.mensagem || 'Setor salvo com sucesso.';
                } finally {
                    this.salvandoSetor = false;
                }
            },

            async editarSetorRapido(setor) {
                if (this.usuarioPerfil !== 'admin') return;

                const nome = window.prompt('Editar nome do setor:', String(setor?.nome || ''));
                if (nome === null) return;

                this.salvandoSetor = true;
                this.erro = '';
                this.mensagem = '';

                try {
                    const data = await apiPost(`${API_BASE}/atualizar_setor.php`, {
                        id: Number(setor?.id || 0),
                        nome: String(nome || '').trim()
                    });
                    if (!data) return;
                    if (!data.ok) {
                        this.erro = data.erro || 'Falha ao atualizar setor.';
                        return;
                    }

                    const setorAtualizado = data.setor || null;
                    if (setorAtualizado) {
                        const index = this.setoresSaida.findIndex((item) => Number(item.id) === Number(setorAtualizado.id));
                        if (index >= 0) {
                            this.setoresSaida.splice(index, 1, setorAtualizado);
                            this.ordenarSetoresSaida();
                        }

                        this.movimentos = (this.movimentos || []).map((item) => (
                            Number(item.setor_id || 0) === Number(setorAtualizado.id)
                                ? { ...item, setor_nome: setorAtualizado.nome }
                                : item
                        ));
                    }

                    this.mensagem = data.mensagem || 'Setor atualizado com sucesso.';
                } finally {
                    this.salvandoSetor = false;
                }
            },

            async excluirSetorRapido(setor) {
                if (this.usuarioPerfil !== 'admin') return;

                if (!window.confirm(`Excluir o setor "${String(setor?.nome || '')}"?`)) {
                    return;
                }

                this.salvandoSetor = true;
                this.erro = '';
                this.mensagem = '';

                try {
                    const data = await apiPost(`${API_BASE}/excluir_setor.php`, {
                        id: Number(setor?.id || 0)
                    });
                    if (!data) return;
                    if (!data.ok) {
                        this.erro = data.erro || 'Falha ao excluir setor.';
                        return;
                    }

                    const setorId = Number(setor?.id || 0);
                    this.setoresSaida = (this.setoresSaida || []).filter((item) => Number(item.id) !== setorId);

                    if (Number(this.formNovo.setor_id || 0) === setorId) {
                        this.formNovo.setor_id = '';
                        this.formNovo.categoria_saida_id = '';
                    }
                    if (Number(this.formEdicao.setor_id || 0) === setorId) {
                        this.formEdicao.setor_id = '';
                        this.formEdicao.categoria_saida_id = '';
                    }

                    this.mensagem = data.mensagem || 'Setor excluido com sucesso.';
                } finally {
                    this.salvandoSetor = false;
                }
            },

            async criarTipoEntradaRapido() {
                if (this.usuarioPerfil !== 'admin') return;

                const nome = String(this.novoTipoEntradaNome || '').trim();
                if (!nome) {
                    this.erro = 'Informe o nome do tipo.';
                    this.mensagem = '';
                    return;
                }

                this.salvandoTipoEntrada = true;
                this.erro = '';
                this.mensagem = '';

                try {
                    const data = await apiPost(`${API_BASE}/criar_tipo_entrada.php`, { nome });
                    if (!data) return;
                    if (!data.ok) {
                        this.erro = data.erro || 'Falha ao salvar tipo.';
                        return;
                    }

                    const tipo = data.tipo || null;
                    if (tipo) {
                        const index = this.tiposEntrada.findIndex((item) => Number(item.id) === Number(tipo.id));
                        if (index >= 0) {
                            this.tiposEntrada.splice(index, 1, tipo);
                        } else {
                            this.tiposEntrada.push(tipo);
                        }
                        this.ordenarTiposEntrada();
                    }

                    this.novoTipoEntradaNome = '';
                    this.mensagem = data.mensagem || 'Tipo salvo com sucesso.';
                } finally {
                    this.salvandoTipoEntrada = false;
                }
            },

            async editarTipoEntradaRapido(tipo) {
                if (this.usuarioPerfil !== 'admin') return;

                const nome = window.prompt('Editar nome do tipo:', String(tipo?.nome || ''));
                if (nome === null) return;

                this.salvandoTipoEntrada = true;
                this.erro = '';
                this.mensagem = '';

                try {
                    const data = await apiPost(`${API_BASE}/atualizar_tipo_entrada.php`, {
                        id: Number(tipo?.id || 0),
                        nome: String(nome || '').trim()
                    });
                    if (!data) return;
                    if (!data.ok) {
                        this.erro = data.erro || 'Falha ao atualizar tipo.';
                        return;
                    }

                    const tipoAtualizado = data.tipo || null;
                    if (tipoAtualizado) {
                        const nomeAntigo = String(tipo?.nome || '');
                        const index = this.tiposEntrada.findIndex((item) => Number(item.id) === Number(tipoAtualizado.id));
                        if (index >= 0) {
                            this.tiposEntrada.splice(index, 1, tipoAtualizado);
                            this.ordenarTiposEntrada();
                        }

                        if (this.formNovo.natureza === 'entrada' && this.formNovo.tipo_categoria === nomeAntigo) {
                            this.formNovo.tipo_categoria = tipoAtualizado.nome;
                        }
                        if (this.formEdicao.natureza === 'entrada' && this.formEdicao.tipo_categoria === nomeAntigo) {
                            this.formEdicao.tipo_categoria = tipoAtualizado.nome;
                        }

                        this.movimentos = (this.movimentos || []).map((item) => (
                            item.natureza === 'entrada' && item.tipo_categoria === nomeAntigo
                                ? { ...item, tipo_categoria: tipoAtualizado.nome, tipo_item: item.tipo_item === nomeAntigo ? tipoAtualizado.nome : item.tipo_item }
                                : item
                        ));
                    }

                    this.mensagem = data.mensagem || 'Tipo atualizado com sucesso.';
                } finally {
                    this.salvandoTipoEntrada = false;
                }
            },

            async excluirTipoEntradaRapido(tipo) {
                if (this.usuarioPerfil !== 'admin') return;

                if (!window.confirm(`Excluir o tipo "${String(tipo?.nome || '')}"?`)) {
                    return;
                }

                this.salvandoTipoEntrada = true;
                this.erro = '';
                this.mensagem = '';

                try {
                    const data = await apiPost(`${API_BASE}/excluir_tipo_entrada.php`, {
                        id: Number(tipo?.id || 0)
                    });
                    if (!data) return;
                    if (!data.ok) {
                        this.erro = data.erro || 'Falha ao excluir tipo.';
                        return;
                    }

                    const nomeTipo = String(tipo?.nome || '');
                    const tipoId = Number(tipo?.id || 0);
                    this.tiposEntrada = (this.tiposEntrada || []).filter((item) => Number(item.id) !== tipoId);

                    if (this.formNovo.natureza === 'entrada' && this.formNovo.tipo_categoria === nomeTipo) {
                        this.formNovo.tipo_categoria = this.tipoEntradaPadrao();
                    }
                    if (this.formEdicao.natureza === 'entrada' && this.formEdicao.tipo_categoria === nomeTipo) {
                        this.formEdicao.tipo_categoria = this.tipoEntradaPadrao();
                    }

                    this.mensagem = data.mensagem || 'Tipo excluido com sucesso.';
                } finally {
                    this.salvandoTipoEntrada = false;
                }
            },

            async sincronizarRetorno(datas, mensagemBase) {
                const unicas = Array.isArray(datas) && datas.length ? datas : [this.dataFiltro];
                try {
                    const sync = await excelLocal.syncDates(unicas);
                    if (sync.ok) {
                        this.mensagem = `${mensagemBase} ${sync.message}`;
                        this.erro = '';
                    } else {
                        excelLocal.appendPendingDates(unicas);
                        this.mensagem = mensagemBase;
                        this.erro = `Sincronizacao local pendente: ${sync.message}`;
                    }
                } catch (_e) {
                    excelLocal.appendPendingDates(unicas);
                    this.mensagem = mensagemBase;
                    this.erro = 'Sincronizacao local pendente: falha inesperada ao atualizar a planilha.';
                }
                await this.atualizarStatusExcel();
            },

            async salvarNovo() {
                await this.salvarFormulario(false);
            },

            async salvarEdicao() {
                await this.salvarFormulario(true);
            },

            async salvarFormulario(emEdicao) {
                const formulario = emEdicao ? this.formEdicao : this.formNovo;
                const erroValidacao = this.validarFormulario(formulario, emEdicao);
                if (erroValidacao) {
                    this.mensagem = '';
                    this.erro = erroValidacao;
                    return;
                }

                if (emEdicao) {
                    if (this.salvandoEdicao) return;
                    this.salvandoEdicao = true;
                } else {
                    if (this.salvandoNovo) return;
                    this.salvandoNovo = true;
                }

                this.mensagem = '';
                this.erro = '';

                try {
                    const payload = this.montarPayloadFormulario(formulario);
                    const endpoint = emEdicao ? 'atualizar_movimento.php' : 'salvar_movimento.php';
                    const data = await apiPost(`${API_BASE}/${endpoint}`, payload);
                    if (!data) return;

                    if (!data.ok) {
                        this.erro = (data.erros && data.erros.join(' | ')) || data.erro || (emEdicao ? 'Falha ao atualizar.' : 'Falha ao salvar.');
                        return;
                    }

                    await this.sincronizarRetorno(data.datas_sincronizadas, emEdicao ? 'Movimento atualizado no sistema.' : 'Movimento salvo no sistema.');
                      if (emEdicao) {
                          this.fecharEdicao();
                      } else {
                          this.resetNovoFormulario();
                      }
                        await this.carregar();
                      if (typeof this.carregarConsultaFinanceira === 'function') {
                          await this.carregarConsultaFinanceira();
                      }
                    } catch (_e) {
                        this.erro = emEdicao ? 'Falha inesperada ao atualizar o movimento.' : 'Falha inesperada ao salvar o movimento.';
                    } finally {
                    if (emEdicao) this.salvandoEdicao = false;
                    else this.salvandoNovo = false;
                }
            },

            async excluirConfirmado() {
                if (this.excluindo || !this.itemExclusao) return;

                const id = Number(this.itemExclusao.id || 0);
                if (id <= 0) {
                    this.erro = 'Nao foi possivel identificar o lancamento para exclusao.';
                    return;
                }

                this.excluindo = true;
                this.mensagem = '';
                this.erro = '';

                try {
                    const data = await apiPost(`${API_BASE}/excluir_movimento.php`, { id });
                    if (!data) return;
                    if (!data.ok) {
                        this.erro = data.erro || 'Falha ao excluir movimento.';
                        return;
                    }

                    if (this.modalEdicaoAberto && Number(this.formEdicao.id || 0) === id) {
                        this.fecharEdicao();
                    }

                      this.modalExclusaoAberto = false;
                      this.itemExclusao = null;
                        await this.sincronizarRetorno(data.datas_sincronizadas, 'Movimento excluido do sistema.');
                        await this.carregar();
                      if (typeof this.carregarConsultaFinanceira === 'function') {
                          await this.carregarConsultaFinanceira();
                      }
                    } catch (_e) {
                        this.erro = 'Falha inesperada ao excluir o movimento.';
                    } finally {
                    this.excluindo = false;
                }
            }
        };
    }

    window.appMovimentos = function appMovimentos() {
        return baseMovimentosModel();
    };

      window.appFinanceiro = function appFinanceiro() {
          const model = baseMovimentosModel();
            return {
                ...model,
              abaPainel: 'saidas',
                filtroMes: hoje().slice(0, 7),
                setorAdministracao: null,
              categoriasFinanceiras: [],
              subcategoriasFinanceiras: [],
              setoresConsultaFinanceira: [],
              categoriasConsultaFinanceira: [],
              subcategoriasConsultaFinanceira: [],
              movimentosConsultaFinanceira: [],
              resumoConsultaFinanceira: {
                  entradas: 0,
                  saidas: 0,
                  saldo: 0,
                  quantidade: 0,
                  formas: {}
              },
              resumoEntradasFiltradasConsultaFinanceira: {
                  entradas: 0,
                  saidas: 0,
                  saldo: 0,
                  quantidade: 0,
                  formas: {}
              },
              resumoSaidasFiltradasConsultaFinanceira: {
                  entradas: 0,
                  saidas: 0,
                  saldo: 0,
                  quantidade: 0,
                  formas: {}
              },
                filtrosConsultaFinanceira: {
                    data_inicio: primeiroDiaDoMes(),
                    data_fim: hoje(),
                    natureza: 'saida',
                    setor_id: '0',
                    categoria_saida_id: '0',
                    subcategoria_financeira_id: '0',
                  forma_pagamento: 'todas',
                  busca: ''
              },
              formasMarcadasConsultaFinanceira: ['dinheiro', 'pix', 'debito'],
              carregandoConsultaFinanceira: false,
              resumoFinanceiro: {
                  quantidade: 0,
                  total: 0,
                  ticket_medio: 0,
                  top_categorias: []
            },
            salvandoEstruturaAdministracao: false,
            salvandoCategoriaFinanceira: false,
            salvandoSubcategoriaFinanceira: false,
            modalCategoriasAberto: false,
            modalSubcategoriasAberto: false,
            categoriaSelecionadaGerenciadorSubcategorias: '',

            labelMesSelecionado() {
                const valor = String(this.filtroMes || '');
                if (!/^\d{4}-\d{2}$/.test(valor)) return '-';
                const [ano, mes] = valor.split('-');
                return new Date(`${ano}-${mes}-01T12:00:00`).toLocaleDateString('pt-BR', {
                    month: 'long',
                    year: 'numeric'
                });
            },

            baixarArquivoFinanceiro(nomeArquivo, html) {
                const blob = new Blob(['\ufeff', html], { type: 'application/vnd.ms-excel;charset=utf-8;' });
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = url;
                link.download = nomeArquivo;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                URL.revokeObjectURL(url);
            },

            abrirJanelaImpressaoFinanceiro(titulo, html) {
                const janela = window.open('', '_blank', 'width=1280,height=900');
                if (!janela) {
                    this.erro = 'O navegador bloqueou a janela de impressao.';
                    return;
                }

                janela.document.open();
                janela.document.write('<!DOCTYPE html><html><head><meta charset="UTF-8"><title>' + escaparHtml(titulo) + '</title>' +
                    '<style>' +
                    'body{font-family:Arial,sans-serif;color:#0f172a;padding:24px;margin:0;background:#fff;}' +
                    'h1{margin:0 0 6px;font-size:28px;}h2{margin:28px 0 12px;font-size:18px;}' +
                    'p{margin:4px 0;}ul{margin:10px 0 18px 18px;}table{width:100%;border-collapse:collapse;margin-top:12px;}' +
                    'th,td{border:1px solid #cbd5e1;padding:8px;font-size:12px;vertical-align:top;}th{background:#e2e8f0;text-align:left;}' +
                    '.cards{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin:18px 0;}' +
                    '.card{border:1px solid #cbd5e1;border-radius:16px;padding:14px;background:#fff;}' +
                    '.card strong{display:block;margin-top:8px;font-size:22px;}.muted{color:#475569;font-size:12px;text-transform:uppercase;font-weight:700;letter-spacing:.08em;}' +
                    '.topline{color:#475569;font-size:13px;}.badge{display:inline-block;padding:6px 10px;border-radius:999px;background:#e2e8f0;font-size:11px;font-weight:700;margin:4px 6px 0 0;}' +
                    '@media print{@page{size:A4 landscape;margin:10mm;} body{padding:0;}}' +
                    '</style></head><body>' + html + '</body></html>');
                janela.document.close();
                janela.focus();
                setTimeout(() => janela.print(), 250);
            },

            exportarPainelFinanceiro() {
                if (this.abaPainel === 'relatorios') {
                    this.exportarConsultaFinanceira();
                    return;
                }
                this.exportarSaidasAdministrativas();
            },

            imprimirPainelFinanceiro() {
                if (this.abaPainel === 'relatorios') {
                    this.imprimirConsultaFinanceira();
                    return;
                }
                this.imprimirSaidasAdministrativas();
            },

            filtrosTextoConsultaFinanceira() {
                return [
                    'Periodo: ' + formatarData(this.filtrosConsultaFinanceira.data_inicio) + ' ate ' + formatarData(this.filtrosConsultaFinanceira.data_fim),
                    'Natureza: ' + this.consultaNaturezaLabel(),
                    'Forma: ' + (this.filtrosConsultaFinanceira.forma_pagamento === 'todas' ? 'Todas' : this.filtrosConsultaFinanceira.forma_pagamento),
                    'Setor: ' + (this.setoresConsultaFinanceira.find((item) => String(item.id) === String(this.filtrosConsultaFinanceira.setor_id || '0'))?.nome || 'Todos'),
                    'Categoria: ' + (this.categoriasConsultaFiltradas().find((item) => String(item.id) === String(this.filtrosConsultaFinanceira.categoria_saida_id || '0'))?.nome || 'Todas'),
                    'Subcategoria: ' + (this.subcategoriasConsultaFiltradas().find((item) => String(item.id) === String(this.filtrosConsultaFinanceira.subcategoria_financeira_id || '0'))?.nome || 'Todas'),
                    'Busca: ' + (this.filtrosConsultaFinanceira.busca || 'Sem filtro'),
                ];
            },

            gerarLinhasTabelaFinanceira(colunas, linhas) {
                const cabecalho = '<tr>' + colunas.map((coluna) => '<th>' + escaparHtml(coluna) + '</th>').join('') + '</tr>';
                const corpo = linhas.length
                    ? linhas.map((linha) => '<tr>' + linha.map((celula) => '<td>' + escaparHtml(String(celula ?? '-')) + '</td>').join('') + '</tr>').join('')
                    : '<tr><td colspan="' + colunas.length + '" style="text-align:center;color:#64748b">Nenhum dado encontrado.</td></tr>';

                return '<table><thead>' + cabecalho + '</thead><tbody>' + corpo + '</tbody></table>';
            },

            imprimirSaidasAdministrativas() {
                const cards = [
                    ['Quantidade', String(this.resumoFinanceiro?.quantidade || 0)],
                    ['Total', moeda(this.resumoFinanceiro?.total || 0)],
                    ['Mes', this.labelMesSelecionado()],
                ];
                const linhas = (this.movimentos || []).map((item) => [
                    formatarData(item.data_movimento),
                    item.categoria_saida_nome || '-',
                    item.subcategoria_financeira_nome || '-',
                    item.descricao || '-',
                    item.observacao || '-',
                    item.forma_pagamento || '-',
                    item.colaborador || '-',
                    moeda(item.valor || 0),
                ]);

                const html = '<h1>Gerenciamento Financeiro</h1>' +
                    '<p class="topline"><strong>Painel:</strong> Saidas Administrativas</p>' +
                    '<p class="topline"><strong>Setor fixo:</strong> Administracao</p>' +
                    '<p class="topline"><strong>Emitido por:</strong> ' + escaparHtml(this.usuarioNome || 'Usuario') + ' em ' + escaparHtml(new Date().toLocaleString('pt-BR')) + '</p>' +
                    '<div class="cards">' + cards.map((item) => '<div class="card"><div class="muted">' + escaparHtml(item[0]) + '</div><strong>' + escaparHtml(item[1]) + '</strong></div>').join('') + '</div>' +
                    '<h2>Lancamentos do Periodo</h2>' +
                    this.gerarLinhasTabelaFinanceira(['Data', 'Categoria', 'Subcategoria', 'Descricao', 'Observacao', 'Forma', 'Colaborador', 'Valor'], linhas);

                this.abrirJanelaImpressaoFinanceiro('Saidas Administrativas', html);
            },

            exportarSaidasAdministrativas() {
                const linhas = (this.movimentos || []).map((item) => [
                    formatarData(item.data_movimento),
                    item.categoria_saida_nome || '-',
                    item.subcategoria_financeira_nome || '-',
                    item.descricao || '-',
                    item.observacao || '-',
                    item.forma_pagamento || '-',
                    item.colaborador || '-',
                    moeda(item.valor || 0),
                ]);

                const html = '<html><head><meta charset="UTF-8"></head><body>' +
                    '<h1>Gerenciamento Financeiro - Saidas Administrativas</h1>' +
                    '<p>Setor fixo: Administracao</p>' +
                    '<p>Mes: ' + escaparHtml(this.labelMesSelecionado()) + '</p>' +
                    '<p>Gerado por: ' + escaparHtml(this.usuarioNome || 'Usuario') + ' em ' + escaparHtml(new Date().toLocaleString('pt-BR')) + '</p>' +
                    this.gerarLinhasTabelaFinanceira(['Data', 'Categoria', 'Subcategoria', 'Descricao', 'Observacao', 'Forma', 'Colaborador', 'Valor'], linhas) +
                    '</body></html>';

                this.baixarArquivoFinanceiro('gerenciamento-financeiro-saidas-administrativas.xls', html);
            },

            imprimirConsultaFinanceira() {
                const resumo = this.resumoCardsConsultaFinanceira();
                const linhas = this.movimentosConsultaDetalhados().map((item) => [
                    formatarData(item.data_movimento),
                    item.natureza || '-',
                    item.setor_nome || '-',
                    item.categoria_nome || '-',
                    item.subcategoria_nome || '-',
                    item.descricao || '-',
                    item.forma_pagamento || '-',
                    item.colaborador || '-',
                    moeda(item.valor || 0),
                ]);

                const html = '<h1>Gerenciamento Financeiro</h1>' +
                    '<p class="topline"><strong>Painel:</strong> Relatorios / Filtros</p>' +
                    '<p class="topline"><strong>Emitido por:</strong> ' + escaparHtml(this.usuarioNome || 'Usuario') + ' em ' + escaparHtml(new Date().toLocaleString('pt-BR')) + '</p>' +
                    '<ul>' + this.filtrosTextoConsultaFinanceira().map((item) => '<li>' + escaparHtml(item) + '</li>').join('') + '</ul>' +
                    '<div>' + this.linhasResumoFormaFinanceira().map((item) => '<span class="badge">' + escaparHtml(item.label + ': ' + moeda(item.movimentado || 0)) + '</span>').join('') + '</div>' +
                    '<div class="cards">' +
                    '<div class="card"><div class="muted">Entradas</div><strong>' + escaparHtml(moeda(resumo.entradas || 0)) + '</strong></div>' +
                    '<div class="card"><div class="muted">Saidas</div><strong>' + escaparHtml(moeda(resumo.saidas || 0)) + '</strong></div>' +
                    '<div class="card"><div class="muted">Saldo</div><strong>' + escaparHtml(moeda(resumo.saldo || 0)) + '</strong></div>' +
                    '</div>' +
                    '<h2>' + escaparHtml(this.consultaNaturezaLabel() + ' Detalhadas') + '</h2>' +
                    this.gerarLinhasTabelaFinanceira(['Data', 'Natureza', 'Setor', 'Categoria', 'Subcategoria', 'Descricao', 'Forma', 'Colaborador', 'Valor'], linhas);

                this.abrirJanelaImpressaoFinanceiro('Consulta Financeira', html);
            },

            exportarConsultaFinanceira() {
                const resumo = this.resumoCardsConsultaFinanceira();
                const linhas = this.movimentosConsultaDetalhados().map((item) => [
                    formatarData(item.data_movimento),
                    item.natureza || '-',
                    item.setor_nome || '-',
                    item.categoria_nome || '-',
                    item.subcategoria_nome || '-',
                    item.descricao || '-',
                    item.forma_pagamento || '-',
                    item.colaborador || '-',
                    moeda(item.valor || 0),
                ]);

                const html = '<html><head><meta charset="UTF-8"></head><body>' +
                    '<h1>Gerenciamento Financeiro - Relatorios / Filtros</h1>' +
                    '<p>Gerado por: ' + escaparHtml(this.usuarioNome || 'Usuario') + ' em ' + escaparHtml(new Date().toLocaleString('pt-BR')) + '</p>' +
                    '<ul>' + this.filtrosTextoConsultaFinanceira().map((item) => '<li>' + escaparHtml(item) + '</li>').join('') + '</ul>' +
                    '<p>Entradas: ' + escaparHtml(moeda(resumo.entradas || 0)) + ' | Saidas: ' + escaparHtml(moeda(resumo.saidas || 0)) + ' | Saldo: ' + escaparHtml(moeda(resumo.saldo || 0)) + '</p>' +
                    this.gerarLinhasTabelaFinanceira(['Data', 'Natureza', 'Setor', 'Categoria', 'Subcategoria', 'Descricao', 'Forma', 'Colaborador', 'Valor'], linhas) +
                    '</body></html>';

                this.baixarArquivoFinanceiro('gerenciamento-financeiro-relatorios.xls', html);
            },

            categoriasAdministrativas() {
                return [...(this.categoriasFinanceiras || [])].sort((a, b) =>
                    String(a.nome || '').localeCompare(String(b.nome || ''), 'pt-BR')
                );
            },

              subcategoriasDaCategoria(categoriaId) {
                  const id = Number(categoriaId || 0);
                  if (!id) return [];
                  return (this.subcategoriasFinanceiras || [])
                      .filter((item) => Number(item.categoria_saida_id) === id)
                      .sort((a, b) => String(a.nome || '').localeCompare(String(b.nome || ''), 'pt-BR'));
              },

              categoriasConsultaFiltradas() {
                  const setorId = Number(this.filtrosConsultaFinanceira.setor_id || 0);
                  if (!setorId) {
                      return [...(this.categoriasConsultaFinanceira || [])].sort((a, b) =>
                          String(a.nome || '').localeCompare(String(b.nome || ''), 'pt-BR')
                      );
                  }
                  return (this.categoriasConsultaFinanceira || [])
                      .filter((item) => Number(item.setor_id) === setorId)
                      .sort((a, b) => String(a.nome || '').localeCompare(String(b.nome || ''), 'pt-BR'));
              },

              subcategoriasConsultaFiltradas() {
                  const categoriaId = Number(this.filtrosConsultaFinanceira.categoria_saida_id || 0);
                  if (!categoriaId) return [];
                  return (this.subcategoriasConsultaFinanceira || [])
                      .filter((item) => Number(item.categoria_saida_id) === categoriaId)
                      .sort((a, b) => String(a.nome || '').localeCompare(String(b.nome || ''), 'pt-BR'));
              },

              aoAlterarSetorConsultaFinanceira() {
                  const categoriaId = Number(this.filtrosConsultaFinanceira.categoria_saida_id || 0);
                  const categoriaValida = this.categoriasConsultaFiltradas()
                      .some((item) => Number(item.id) === categoriaId);
                  if (!categoriaValida) {
                      this.filtrosConsultaFinanceira.categoria_saida_id = '0';
                      this.filtrosConsultaFinanceira.subcategoria_financeira_id = '0';
                  }
              },

              aoAlterarCategoriaConsultaFinanceira() {
                  const subcategoriaId = Number(this.filtrosConsultaFinanceira.subcategoria_financeira_id || 0);
                  const subcategoriaValida = this.subcategoriasConsultaFiltradas()
                      .some((item) => Number(item.id) === subcategoriaId);
                  if (!subcategoriaValida) {
                      this.filtrosConsultaFinanceira.subcategoria_financeira_id = '0';
                  }
              },

              limparFiltrosConsultaFinanceira() {
                    this.filtrosConsultaFinanceira = {
                        data_inicio: primeiroDiaDoMes(),
                        data_fim: hoje(),
                      natureza: 'saida',
                        setor_id: '0',
                        categoria_saida_id: '0',
                        subcategoria_financeira_id: '0',
                      forma_pagamento: 'todas',
                      busca: ''
                  };
              },

              sincronizarFormasMarcadasConsultaFinanceira() {
                  const disponiveis = this.linhasResumoFormaFinanceira().map((item) => String(item.chave || ''));
                  const atuais = (this.formasMarcadasConsultaFinanceira || [])
                      .map((item) => String(item || ''))
                      .filter((item) => disponiveis.includes(item));

                  if (atuais.length) {
                      this.formasMarcadasConsultaFinanceira = atuais;
                      return;
                  }

                  const padrao = ['dinheiro', 'pix', 'debito'].filter((item) => disponiveis.includes(item));
                  this.formasMarcadasConsultaFinanceira = padrao.length ? padrao : disponiveis.slice(0, 3);
              },

              async carregarConsultaFinanceira() {
                  if (this.carregandoConsultaFinanceira) return;
                  this.carregandoConsultaFinanceira = true;
                  this.erro = '';

                  try {
                      const params = new URLSearchParams();
                      Object.entries(this.filtrosConsultaFinanceira).forEach(([chave, valor]) => {
                          params.set(chave, String(valor ?? ''));
                      });

                      const data = await apiGet(`${API_BASE}/get_financeiro_relatorios.php?${params.toString()}`);
                      if (!data) return;
                      if (!data.ok) {
                          this.erro = data.erro || 'Falha ao carregar a consulta financeira.';
                          return;
                      }

                      this.setoresConsultaFinanceira = Array.isArray(data.setores) ? data.setores : [];
                      this.categoriasConsultaFinanceira = Array.isArray(data.categorias) ? data.categorias : [];
                      this.subcategoriasConsultaFinanceira = Array.isArray(data.subcategorias) ? data.subcategorias : [];
                      this.movimentosConsultaFinanceira = Array.isArray(data.movimentos) ? data.movimentos : [];
                      this.resumoConsultaFinanceira = data.resumo || this.resumoConsultaFinanceira;
                      this.resumoEntradasFiltradasConsultaFinanceira = data.resumo_entradas_filtradas || this.resumoEntradasFiltradasConsultaFinanceira;
                      this.resumoSaidasFiltradasConsultaFinanceira = data.resumo_saidas_filtradas || this.resumoSaidasFiltradasConsultaFinanceira;
                      this.sincronizarFormasMarcadasConsultaFinanceira();
                      this.aoAlterarSetorConsultaFinanceira();
                      this.aoAlterarCategoriaConsultaFinanceira();
                  } finally {
                      this.carregandoConsultaFinanceira = false;
                  }
              },

              linhasResumoFormaFinanceira() {
                  const formas = this.resumoEntradasFiltradasConsultaFinanceira?.formas || {};
                  const ordem = ['dinheiro', 'pix', 'debito', 'credito', 'baixa_credito'];
                  return ordem
                      .filter((chave) => Object.prototype.hasOwnProperty.call(formas, chave))
                      .map((chave) => ({
                          chave,
                          label: formas[chave]?.label || chave,
                          entradas: Number(formas[chave]?.entradas || 0),
                          saidas: Number(formas[chave]?.saidas || 0),
                          total: Number(formas[chave]?.total || 0),
                          movimentado: Number(formas[chave]?.entradas || 0),
                      }));
              },

              formaEstaMarcadaConsultaFinanceira(chave) {
                  return this.formasMarcadasConsultaFinanceira.includes(String(chave || ''));
              },

              alternarFormaConsultaFinanceira(chave) {
                  const valor = String(chave || '');
                  if (!valor) return;
                  if (this.formaEstaMarcadaConsultaFinanceira(valor)) {
                      this.formasMarcadasConsultaFinanceira = this.formasMarcadasConsultaFinanceira
                          .filter((item) => item !== valor);
                      return;
                  }
                  this.formasMarcadasConsultaFinanceira = [...this.formasMarcadasConsultaFinanceira, valor];
              },

              resumoConsultaMarcado() {
                  const base = {
                      entradas: 0,
                      saidas: 0,
                      saldo: 0,
                      quantidade_formas: 0,
                  };

                  this.linhasResumoFormaFinanceira().forEach((item) => {
                      if (!this.formaEstaMarcadaConsultaFinanceira(item.chave)) {
                          return;
                      }
                      base.entradas += Number(item.entradas || 0);
                      base.saidas += Number(item.saidas || 0);
                      base.saldo += Number(item.total || 0);
                      base.quantidade_formas += 1;
                  });

                  return base;
              },

              resumoCardsConsultaFinanceira() {
                  const entradasFiltradas = this.linhasResumoFormaFinanceira()
                      .reduce((total, item) => {
                          if (!this.formaEstaMarcadaConsultaFinanceira(item.chave)) {
                              return total;
                          }
                          return total + Number(item.entradas || 0);
                      }, 0);
                  const saidasFiltradas = this.movimentosConsultaDetalhados()
                      .filter((item) => item.natureza === 'saida')
                      .reduce((total, item) => total + Number(item.valor || 0), 0);

                  return {
                      entradas: entradasFiltradas,
                      saidas: saidasFiltradas,
                      saldo: entradasFiltradas - saidasFiltradas,
                  };
              },

              movimentosConsultaDetalhados() {
                  return Array.isArray(this.movimentosConsultaFinanceira) ? this.movimentosConsultaFinanceira : [];
              },

              consultaNaturezaLabel() {
                  return String(this.filtrosConsultaFinanceira.natureza || 'saida') === 'entrada' ? 'Entradas' : 'Saidas';
              },

              novoFormulario(dataMovimento = null) {
                  return {
                      id: 0,
                      data_movimento: dataMovimento || hoje(),
                    natureza: 'saida',
                    tipo_categoria: 'Saida',
                    tipo_personalizado: '',
                    descricao: '',
                    observacao: '',
                    valor: '',
                    forma_pagamento: 'Pix',
                    setor_id: this.setorAdministracao?.id ? Number(this.setorAdministracao.id) : '',
                    categoria_saida_id: '',
                    subcategoria_financeira_id: '',
                    parcelado: false,
                    total_parcelas: 1
                };
            },

            resetNovoFormulario() {
                this.formNovo = this.novoFormulario();
            },

            aoTrocarCategoria(formulario) {
                const categoriaId = Number(formulario?.categoria_saida_id || 0);
                const subcategoriaId = Number(formulario?.subcategoria_financeira_id || 0);
                if (!categoriaId || !subcategoriaId) {
                    formulario.subcategoria_financeira_id = '';
                    return;
                }

                const valida = this.subcategoriasDaCategoria(categoriaId)
                    .some((item) => Number(item.id) === subcategoriaId);
                if (!valida) {
                    formulario.subcategoria_financeira_id = '';
                }
            },

            montarFormularioEdicao(item) {
                return {
                    id: Number(item.id || 0),
                    data_movimento: item.data_movimento || hoje(),
                    natureza: 'saida',
                    tipo_categoria: 'Saida',
                    tipo_personalizado: '',
                    descricao: item.descricao || '',
                    observacao: item.observacao || '',
                    valor: Number(item.valor || 0),
                    forma_pagamento: item.forma_pagamento || 'Pix',
                    setor_id: this.setorAdministracao?.id ? Number(this.setorAdministracao.id) : (item.setor_id ? Number(item.setor_id) : ''),
                    categoria_saida_id: item.categoria_saida_id ? Number(item.categoria_saida_id) : '',
                    subcategoria_financeira_id: item.subcategoria_financeira_id ? Number(item.subcategoria_financeira_id) : '',
                    parcelado: false,
                    total_parcelas: 1
                };
            },

            validarFormulario(formulario, emEdicao = false) {
                if (!this.setorAdministracao?.id) {
                    return 'Crie primeiro a estrutura de Administracao.';
                }

                const categoriaId = Number(formulario.categoria_saida_id || 0);
                const subcategoriaId = Number(formulario.subcategoria_financeira_id || 0);
                if (categoriaId <= 0) {
                    return 'Selecione a categoria.';
                }
                if (subcategoriaId <= 0) {
                    return 'Selecione a subcategoria.';
                }

                return model.validarFormulario.call(this, {
                    ...formulario,
                    natureza: 'saida',
                    setor_id: Number(this.setorAdministracao.id)
                }, emEdicao);
            },

            montarPayloadFormulario(formulario) {
                return {
                    ...model.montarPayloadFormulario.call(this, {
                        ...formulario,
                        natureza: 'saida',
                        setor_id: Number(this.setorAdministracao?.id || 0),
                        parcelado: false,
                        total_parcelas: 1
                    }),
                    natureza: 'saida',
                    setor_id: Number(this.setorAdministracao?.id || 0),
                    categoria_saida_id: Number(formulario.categoria_saida_id || 0) || null,
                    subcategoria_financeira_id: Number(formulario.subcategoria_financeira_id || 0) || null,
                    parcelado: false,
                    total_parcelas: 1
                };
            },

                async init() {
                    await this.atualizarStatusExcel();
                    this.formNovo = this.novoFormulario();
                    this.formEdicao = this.novoFormulario();
                    await this.carregar();
                    await this.carregarConsultaFinanceira();
                    await this.processarPendencias();
                },

              async sincronizarRetorno(datas, mensagemBase) {
                  const unicas = Array.isArray(datas) && datas.length ? datas : [this.formNovo?.data_movimento || hoje()];
                  try {
                      const sync = await excelLocal.syncDates(unicas, { somenteAdministradores: true });
                      if (sync.ok) {
                          this.mensagem = `${mensagemBase} ${sync.message}`;
                          this.erro = '';
                      } else {
                          excelLocal.appendPendingDates(unicas, { somenteAdministradores: true });
                          this.mensagem = mensagemBase;
                          this.erro = `Sincronizacao local pendente: ${sync.message}`;
                      }
                  } catch (_e) {
                      excelLocal.appendPendingDates(unicas, { somenteAdministradores: true });
                      this.mensagem = mensagemBase;
                      this.erro = 'Sincronizacao local pendente: falha inesperada ao atualizar a planilha.';
                  }
                  await this.atualizarStatusExcel();
              },

              abrirGerenciadorCategorias() {
                  this.modalCategoriasAberto = true;
                  this.mensagem = '';
                this.erro = '';
            },

            fecharGerenciadorCategorias() {
                this.modalCategoriasAberto = false;
            },

            abrirGerenciadorSubcategorias() {
                this.categoriaSelecionadaGerenciadorSubcategorias = String(
                    this.formNovo.categoria_saida_id
                    || this.formEdicao.categoria_saida_id
                    || this.categoriaSelecionadaGerenciadorSubcategorias
                    || ''
                );
                this.modalSubcategoriasAberto = true;
                this.mensagem = '';
                this.erro = '';
            },

            fecharGerenciadorSubcategorias() {
                this.modalSubcategoriasAberto = false;
            },

              async carregar() {
                  const data = await apiGet(`${API_BASE}/get_financeiro_admin.php?mes=${encodeURIComponent(this.filtroMes)}`);
                  if (!data) return;
                  if (!data.ok) {
                      this.erro = data.erro || 'Falha ao carregar o gerenciamento financeiro.';
                    return;
                }

                this.usuarioNome = data.usuario?.nome || '';
                this.usuarioPerfil = data.usuario?.perfil || '';
                this.setorAdministracao = data.setor_administracao || null;
                this.categoriasFinanceiras = Array.isArray(data.categorias) ? data.categorias : [];
                this.subcategoriasFinanceiras = Array.isArray(data.subcategorias) ? data.subcategorias : [];
                this.movimentos = Array.isArray(data.movimentos) ? data.movimentos : [];
                this.resumoFinanceiro = data.resumo || this.resumoFinanceiro;
                this.resetNovoFormulario();
                this.resetFormularioEdicao();
            },

            async criarEstruturaAdministracao() {
                if (this.salvandoEstruturaAdministracao) return;
                this.salvandoEstruturaAdministracao = true;
                this.mensagem = '';
                this.erro = '';

                try {
                    const data = await apiPost(`${API_BASE}/criar_setor.php`, { nome: 'Administracao' });
                    if (!data) return;
                    if (!data.ok) {
                        this.erro = data.erro || 'Falha ao criar a estrutura administrativa.';
                        return;
                    }

                    this.mensagem = 'Estrutura de Administracao criada com sucesso.';
                    await this.carregar();
                } finally {
                    this.salvandoEstruturaAdministracao = false;
                }
            },

            async criarCategoriaAdministrativa() {
                if (!this.setorAdministracao?.id || this.salvandoCategoriaFinanceira) return;

                const nome = window.prompt('Nome da categoria:');
                if (nome === null) return;

                this.salvandoCategoriaFinanceira = true;
                this.mensagem = '';
                this.erro = '';

                try {
                    const data = await apiPost(`${API_BASE}/criar_categoria_saida.php`, {
                        nome: String(nome || '').trim(),
                        setor_id: Number(this.setorAdministracao.id)
                    });
                    if (!data) return;
                    if (!data.ok) {
                        this.erro = data.erro || 'Falha ao criar a categoria.';
                        return;
                    }

                    if (data.categoria) {
                        this.categoriasFinanceiras = [...(this.categoriasFinanceiras || []), data.categoria]
                            .filter((item, index, arr) => arr.findIndex((ref) => Number(ref.id) === Number(item.id)) === index);
                        this.formNovo.categoria_saida_id = Number(data.categoria.id);
                        this.formNovo.subcategoria_financeira_id = '';
                    }
                    this.mensagem = data.mensagem || 'Categoria criada com sucesso.';
                } finally {
                    this.salvandoCategoriaFinanceira = false;
                }
            },

            async editarCategoriaAdministrativa(categoria) {
                const nome = window.prompt('Editar categoria:', String(categoria?.nome || ''));
                if (nome === null) return;

                this.mensagem = '';
                this.erro = '';
                const data = await apiPost(`${API_BASE}/atualizar_categoria_saida.php`, {
                    id: Number(categoria?.id || 0),
                    nome: String(nome || '').trim(),
                    setor_id: Number(this.setorAdministracao?.id || 0)
                });
                if (!data) return;
                if (!data.ok) {
                    this.erro = data.erro || 'Falha ao atualizar a categoria.';
                    return;
                }

                const atualizada = data.categoria || null;
                if (atualizada) {
                    this.categoriasFinanceiras = (this.categoriasFinanceiras || []).map((item) => (
                        Number(item.id) === Number(atualizada.id) ? atualizada : item
                    ));
                    this.movimentos = (this.movimentos || []).map((item) => (
                        Number(item.categoria_saida_id) === Number(atualizada.id)
                            ? { ...item, categoria_saida_nome: atualizada.nome }
                            : item
                    ));
                }
                this.mensagem = data.mensagem || 'Categoria atualizada com sucesso.';
            },

            async excluirCategoriaAdministrativa(categoria) {
                if (!window.confirm(`Excluir a categoria "${String(categoria?.nome || '')}"?`)) {
                    return;
                }

                this.mensagem = '';
                this.erro = '';
                const data = await apiPost(`${API_BASE}/excluir_categoria_saida.php`, {
                    id: Number(categoria?.id || 0)
                });
                if (!data) return;
                if (!data.ok) {
                    this.erro = data.erro || 'Falha ao excluir a categoria.';
                    return;
                }

                const categoriaId = Number(categoria?.id || 0);
                this.categoriasFinanceiras = (this.categoriasFinanceiras || []).filter((item) => Number(item.id) !== categoriaId);
                this.subcategoriasFinanceiras = (this.subcategoriasFinanceiras || []).filter((item) => Number(item.categoria_saida_id) !== categoriaId);
                if (Number(this.formNovo.categoria_saida_id || 0) === categoriaId) {
                    this.formNovo.categoria_saida_id = '';
                    this.formNovo.subcategoria_financeira_id = '';
                }
                if (Number(this.formEdicao.categoria_saida_id || 0) === categoriaId) {
                    this.formEdicao.categoria_saida_id = '';
                    this.formEdicao.subcategoria_financeira_id = '';
                }
                this.mensagem = data.mensagem || 'Categoria excluida com sucesso.';
            },

            async criarSubcategoriaAdministrativa() {
                if (!this.setorAdministracao?.id || this.salvandoSubcategoriaFinanceira) return;

                const categoriaId = Number(
                    this.categoriaSelecionadaGerenciadorSubcategorias
                    || this.formNovo.categoria_saida_id
                    || this.formEdicao.categoria_saida_id
                    || 0
                );
                if (!categoriaId) {
                    this.erro = 'Selecione a categoria antes de criar a subcategoria.';
                    this.mensagem = '';
                    return;
                }

                const nome = window.prompt('Nome da subcategoria:');
                if (nome === null) return;

                this.salvandoSubcategoriaFinanceira = true;
                this.mensagem = '';
                this.erro = '';

                try {
                    const data = await apiPost(`${API_BASE}/criar_subcategoria_financeira.php`, {
                        nome: String(nome || '').trim(),
                        categoria_saida_id: categoriaId
                    });
                    if (!data) return;
                    if (!data.ok) {
                        this.erro = data.erro || 'Falha ao criar a subcategoria.';
                        return;
                    }

                    if (data.subcategoria) {
                        this.subcategoriasFinanceiras = [...(this.subcategoriasFinanceiras || []), data.subcategoria]
                            .filter((item, index, arr) => arr.findIndex((ref) => Number(ref.id) === Number(item.id)) === index);
                        this.formNovo.subcategoria_financeira_id = Number(data.subcategoria.id);
                    }
                    this.mensagem = data.mensagem || 'Subcategoria criada com sucesso.';
                } finally {
                    this.salvandoSubcategoriaFinanceira = false;
                }
            },

            async editarSubcategoriaAdministrativa(subcategoria) {
                const nome = window.prompt('Editar subcategoria:', String(subcategoria?.nome || ''));
                if (nome === null) return;

                this.mensagem = '';
                this.erro = '';
                const data = await apiPost(`${API_BASE}/atualizar_subcategoria_financeira.php`, {
                    id: Number(subcategoria?.id || 0),
                    nome: String(nome || '').trim(),
                    categoria_saida_id: Number(subcategoria?.categoria_saida_id || 0)
                });
                if (!data) return;
                if (!data.ok) {
                    this.erro = data.erro || 'Falha ao atualizar a subcategoria.';
                    return;
                }

                const atualizada = data.subcategoria || null;
                if (atualizada) {
                    this.subcategoriasFinanceiras = (this.subcategoriasFinanceiras || []).map((item) => (
                        Number(item.id) === Number(atualizada.id) ? atualizada : item
                    ));
                    this.movimentos = (this.movimentos || []).map((item) => (
                        Number(item.subcategoria_financeira_id) === Number(atualizada.id)
                            ? { ...item, subcategoria_financeira_nome: atualizada.nome }
                            : item
                    ));
                }
                this.mensagem = data.mensagem || 'Subcategoria atualizada com sucesso.';
            },

            async excluirSubcategoriaAdministrativa(subcategoria) {
                if (!window.confirm(`Excluir a subcategoria "${String(subcategoria?.nome || '')}"?`)) {
                    return;
                }

                this.mensagem = '';
                this.erro = '';
                const data = await apiPost(`${API_BASE}/excluir_subcategoria_financeira.php`, {
                    id: Number(subcategoria?.id || 0)
                });
                if (!data) return;
                if (!data.ok) {
                    this.erro = data.erro || 'Falha ao excluir a subcategoria.';
                    return;
                }

                const subcategoriaId = Number(subcategoria?.id || 0);
                this.subcategoriasFinanceiras = (this.subcategoriasFinanceiras || []).filter((item) => Number(item.id) !== subcategoriaId);
                if (Number(this.formNovo.subcategoria_financeira_id || 0) === subcategoriaId) {
                    this.formNovo.subcategoria_financeira_id = '';
                }
                if (Number(this.formEdicao.subcategoria_financeira_id || 0) === subcategoriaId) {
                    this.formEdicao.subcategoria_financeira_id = '';
                }
                this.mensagem = data.mensagem || 'Subcategoria excluida com sucesso.';
            }
        };
    };

    window.appConfiguracoes = function appConfiguracoes() {
        const model = baseMovimentosModel();
        return {
            ...model,
            abaPainel: 'sincronizacao',
            sincronizandoExcelAdmin: false,
            filtroSincronizacaoExcel: {
                data_inicio: '',
                data_fim: ''
            },
            usuarios: [],
            mensagemColaboradores: '',
            erroColaboradores: '',
            formColaborador: {
                id: 0,
                nome: '',
                usuario: '',
                perfil: 'colaborador',
                ativo: 1,
                senha: '',
                forcar_troca_senha: false
            },

            trocarAba(aba) {
                const abaNormalizada = aba === 'colaboradores' && this.usuarioPerfil === 'admin'
                    ? 'colaboradores'
                    : 'sincronizacao';
                this.abaPainel = abaNormalizada;

                const url = new URL(window.location.href);
                url.searchParams.set('aba', abaNormalizada);
                window.history.replaceState({}, '', url.toString());
            },

            resetFormColaborador() {
                this.formColaborador = {
                    id: 0,
                    nome: '',
                    usuario: '',
                    perfil: 'colaborador',
                    ativo: 1,
                    senha: '',
                    forcar_troca_senha: false
                };
            },

            async carregarColaboradores() {
                const data = await apiGet(`${API_BASE}/usuarios_list.php`);
                if (!data) return;
                if (!data.ok) {
                    this.erroColaboradores = data.erro || 'Falha ao listar usuarios.';
                    return;
                }
                this.usuarios = data.usuarios || [];
            },

            editarColaborador(u) {
                this.formColaborador = {
                    id: Number(u.id),
                    nome: u.nome || '',
                    usuario: u.usuario || u.email || '',
                    perfil: u.perfil || 'colaborador',
                    ativo: Number(u.ativo) === 1 ? 1 : 0,
                    senha: '',
                    forcar_troca_senha: Number(u.forcar_troca_senha) === 1,
                };
                window.scrollTo({ top: 0, behavior: 'smooth' });
            },

            async salvarColaborador() {
                this.erroColaboradores = '';
                this.mensagemColaboradores = '';
                const payload = {
                    ...this.formColaborador,
                    ativo: Number(this.formColaborador.ativo) === 1,
                    forcar_troca_senha: !!this.formColaborador.forcar_troca_senha,
                };
                const data = await apiPost(`${API_BASE}/usuarios_salvar.php`, payload);
                if (!data) return;
                if (!data.ok) {
                    this.erroColaboradores = data.erro || 'Falha ao salvar usuario.';
                    return;
                }
                this.mensagemColaboradores = 'Usuario salvo com sucesso.';
                this.resetFormColaborador();
                await this.carregarColaboradores();
            },

            async alternarAtivoColaborador(u) {
                this.erroColaboradores = '';
                this.mensagemColaboradores = '';
                const data = await apiPost(`${API_BASE}/usuarios_toggle.php`, { id: u.id, ativo: Number(u.ativo) !== 1 });
                if (!data) return;
                if (!data.ok) {
                    this.erroColaboradores = data.erro || 'Falha ao alterar status.';
                    return;
                }
                this.mensagemColaboradores = 'Status atualizado.';
                await this.carregarColaboradores();
            },

            async excluirColaborador(u) {
                if (!confirm(`Excluir usuario ${u.nome}?`)) return;
                this.erroColaboradores = '';
                this.mensagemColaboradores = '';
                const data = await apiPost(`${API_BASE}/usuarios_delete.php`, { id: u.id });
                if (!data) return;
                if (!data.ok) {
                    this.erroColaboradores = data.erro || 'Falha ao excluir usuario.';
                    return;
                }
                this.mensagemColaboradores = 'Usuario excluido.';
                await this.carregarColaboradores();
            },

            async buscarDatasSincronizacaoExcel(dataInicio = '', dataFim = '') {
                const params = new URLSearchParams();
                if (dataInicio) params.set('data_inicio', dataInicio);
                if (dataFim) params.set('data_fim', dataFim);

                const sufixo = params.toString() ? `?${params.toString()}` : '';
                const data = await apiGet(`${API_BASE}/get_datas_sincronizacao_excel.php${sufixo}`);
                if (!data) return null;
                if (!data.ok) {
                    throw new Error(data.erro || 'Falha ao buscar datas para sincronizacao.');
                }

                return Array.isArray(data.datas) ? data.datas : [];
            },

            async sincronizarDatasAdmin(datas, mensagemSucesso) {
                this.mensagem = '';
                this.erro = '';
                this.sincronizandoExcelAdmin = true;

                try {
                    if (!Array.isArray(datas) || !datas.length) {
                        this.mensagem = 'Nenhuma data encontrada no banco para sincronizar.';
                        return;
                    }

                    const res = await excelLocal.syncDates(datas);
                    if (!res.ok) {
                        this.erro = res.message;
                        return;
                    }

                    this.mensagem = mensagemSucesso || res.message;
                } catch (e) {
                    this.erro = e && e.message ? e.message : 'Falha ao sincronizar planilha local.';
                } finally {
                    this.sincronizandoExcelAdmin = false;
                    await this.atualizarStatusExcel();
                }
            },

            async sincronizarPeriodoExcel() {
                if (this.usuarioPerfil !== 'admin') {
                    this.erro = 'Somente administrador pode sincronizar por periodo.';
                    return;
                }

                const dataInicio = String(this.filtroSincronizacaoExcel.data_inicio || '').trim();
                const dataFim = String(this.filtroSincronizacaoExcel.data_fim || '').trim();
                if (!dataInicio || !dataFim) {
                    this.erro = 'Informe a data inicial e a data final.';
                    return;
                }

                this.erro = '';
                this.mensagem = '';

                try {
                    const datas = await this.buscarDatasSincronizacaoExcel(dataInicio, dataFim);
                    await this.sincronizarDatasAdmin(
                        datas,
                        `Planilha local sincronizada para ${datas.length} dia(s) entre ${dataInicio} e ${dataFim}.`
                    );
                } catch (e) {
                    this.erro = e && e.message ? e.message : 'Falha ao preparar sincronizacao por periodo.';
                }
            },

            async reconstruirTudoNoExcel() {
                if (this.usuarioPerfil !== 'admin') {
                    this.erro = 'Somente administrador pode reconstruir a planilha.';
                    return;
                }

                const confirmado = window.confirm(
                    'Reconstruir tudo do banco vai reler todos os movimentos salvos e regravar na planilha local todas as datas encontradas. ' +
                    'Os valores e descricoes dessas datas serao substituidos pelo que esta no banco. Deseja continuar?'
                );
                if (!confirmado) return;

                this.erro = '';
                this.mensagem = '';

                try {
                    const datas = await this.buscarDatasSincronizacaoExcel();
                    await this.sincronizarDatasAdmin(
                        datas,
                        `Reconstrucao concluida: ${datas.length} dia(s) foram regravados na planilha local com base no banco.`
                    );
                } catch (e) {
                    this.erro = e && e.message ? e.message : 'Falha ao preparar reconstrucao total da planilha.';
                }
            },

            async carregar() {
                const data = await apiGet(`${API_BASE}/me.php`);
                if (!data || !data.ok) return;
                this.usuarioNome = data.usuario?.nome || '';
                this.usuarioPerfil = data.usuario?.perfil || '';
                const abaInicial = new URLSearchParams(window.location.search).get('aba');
                this.abaPainel = (abaInicial === 'colaboradores' && this.usuarioPerfil === 'admin')
                    ? 'colaboradores'
                    : 'sincronizacao';
                this.filtroSincronizacaoExcel.data_inicio = this.filtroSincronizacaoExcel.data_inicio || this.dataFiltro;
                this.filtroSincronizacaoExcel.data_fim = this.filtroSincronizacaoExcel.data_fim || this.dataFiltro;
                this.aplicarCaixaStatus(data.caixa_status);
                if (this.usuarioPerfil === 'admin') {
                    await this.carregarColaboradores();
                }
            }
        };
    };

    window.appCaixa = function appCaixa() {
        return {
            ...baseCaixaModel(),
            mensagem: '',
            erro: '',
            usuarioNome: '',
            usuarioPerfil: '',
            moeda,

            async init() {
                this.usarHistoricoCaixa = true;
                this.registrarEscutaAcaoCaixa();
                const data = await apiGet(`${API_BASE}/me.php`);
                if (data && data.ok) {
                    this.usuarioNome = data.usuario?.nome || '';
                    this.usuarioPerfil = data.usuario?.perfil || '';
                    this.aplicarCaixaStatus(data.caixa_status);
                }
                await this.carregarCaixaStatus();
                if (!this.caixaStatus.turno_atual && !this.caixaStatus.sessao && this.turnoSugeridoCaixa?.codigo) {
                    this.filtroOperacaoCaixa.turno_codigo = this.turnoSugeridoCaixa.codigo;
                    this.filtroOperacaoCaixa.data_caixa = this.turnoSugeridoCaixa.data_caixa || this.filtroOperacaoCaixa.data_caixa;
                    await this.carregarCaixaStatus();
                }
                await this.carregarColaboradoresDeposito();
                await this.carregarHistoricoCaixa();
                await this.carregarHistoricoDepositos();
            }
        };
    };

    window.appHeader = function appHeader() {
        return {
            caixaStatus: caixaStatusPadrao(),
            carregandoAcaoCaixa: false,

            async init() {
                window.addEventListener('caixa-status-atualizado', (event) => {
                    if (event.detail?.caixa_status) {
                        this.caixaStatus = normalizarCaixaStatus(event.detail.caixa_status);
                    }
                });
                await this.atualizarStatusCaixa();
            },

            statusCaixaLabel() {
                if (this.caixaStatus.caixa_aberto) return 'Caixa aberto';
                if (this.caixaStatus.sessao && this.caixaStatus.status === 'fechado') return 'Caixa fechado';
                if (this.caixaStatus.turno_atual) return 'Sem abertura';
                return 'Fora do turno';
            },

            turnoCaixaLabel() {
                const turnoAtual = this.caixaStatus.turno_atual;
                if (turnoAtual && turnoAtual.nome) return turnoAtual.nome;
                if (this.caixaStatus.sessao?.turno_nome) return this.caixaStatus.sessao.turno_nome;
                return 'Caixa';
            },

            statusCaixaClasses() {
                if (this.caixaStatus.caixa_aberto) return 'bg-emerald-500/15 border-emerald-200/40 text-emerald-50';
                if (this.caixaStatus.sessao && this.caixaStatus.status === 'fechado') return 'bg-slate-900/25 border-white/20 text-white';
                if (this.caixaStatus.turno_atual) return 'bg-amber-400/20 border-amber-200/40 text-amber-50';
                return 'bg-white/10 border-white/20 text-white';
            },

            podeAbrirCaixaHeader() {
                return !!(this.caixaStatus.turno_atual && this.caixaStatus.sugerir_abertura && !this.caixaStatus.caixa_aberto);
            },

            podeFecharCaixaHeader() {
                return !!this.caixaStatus.caixa_aberto;
            },

            async atualizarStatusCaixa() {
                const data = await apiGet(`${API_BASE}/me.php`);
                if (!data || !data.ok) return;
                this.caixaStatus = notificarStatusCaixa(data.caixa_status);
            },

            async abrirCaixaHeader() {
                if (this.carregandoAcaoCaixa || !this.podeAbrirCaixaHeader()) return;
                const pagina = document.body?.dataset?.page || '';
                if (pagina === 'movimentos' || pagina === 'caixa') {
                    solicitarAcaoCaixa('abrir');
                    return;
                }
                        window.location.href = `${APP_BASE}caixa.php`;
            },

            async fecharCaixaHeader() {
                if (this.carregandoAcaoCaixa || !this.podeFecharCaixaHeader()) return;
                const pagina = document.body?.dataset?.page || '';
                if (pagina === 'movimentos' || pagina === 'caixa') {
                    solicitarAcaoCaixa('fechar');
                    return;
                }
                        window.location.href = `${APP_BASE}caixa.php`;
            }
        };
    };

        window.appCartoes = function appCartoes() {
        return {
            dataRef: hoje(),
            resumo: { mes: 0, total: 0 },
            historico: [],
            erro: '',
            moeda,

            formatarData(dataIso) {
                if (!dataIso) return '-';
                const s = String(dataIso).slice(0, 10);
                const p = s.split('-');
                if (p.length !== 3) return s;
                return `${p[2]}/${p[1]}/${p[0]}`;
            },

            normalizarHistorico(raw) {
                if (Array.isArray(raw)) return raw;
                if (raw && typeof raw === 'object') return Object.values(raw);
                return [];
            },

            async init() {
                await this.carregar();
            },

            async carregar() {
                this.erro = '';
                const data = await apiGet(`${API_BASE}/get_historico_cartoes.php?data=${encodeURIComponent(this.dataRef)}`);
                if (!data) return;
                if (!data.ok) {
                    this.erro = data.erro || 'Falha ao carregar cartoes.';
                    this.historico = [];
                    return;
                }

                this.resumo = data.resumo_cartoes || this.resumo;
                this.historico = this.normalizarHistorico(data.historico_vendas).map((item) => ({
                    data_venda: item.data_venda || '',
                    data_termino: item.data_termino || '',
                    total_parcelas: Number(item.total_parcelas || 1),
                    valor_parcela: Number(item.valor_parcela || 0),
                    valor_total: Number(item.valor_total || 0),
                    valor_recebido: Number(item.valor_recebido || 0),
                    valor_falta: Number(item.valor_falta || 0),
                    tipo_item: item.tipo_item || '-',
                    descricao: item.descricao || '-',
                    colaborador: item.colaborador || '-'
                }));
            }
        };
    };
        window.appRelatorios = function appRelatorios() {
        return {
            dataRef: hoje(),
            visao: 'mes',
            modoGrafico: localStorage.getItem(GRAFICO_PREF_KEY) || 'entradas_saidas',
            resumoMes: { entradas: 0, saidas: 0 },
            chart: null,
            erro: '',
            ultimoGrafico: { labels: [], entradas: [], saidas: [], saldo: [] },
            moeda,

            async init() {
                if (!GRAFICO_MODOS_VALIDOS.includes(this.modoGrafico)) {
                    this.modoGrafico = 'entradas_saidas';
                    localStorage.setItem(GRAFICO_PREF_KEY, this.modoGrafico);
                }
                await this.carregar();

                // Garante desenho apos layout final (incluindo diferentes niveis de zoom).
                setTimeout(() => this.render(this.ultimoGrafico), 120);
                setTimeout(() => this.render(this.ultimoGrafico), 320);

                const redraw = () => this.render(this.ultimoGrafico);
                window.addEventListener('resize', redraw);
                window.addEventListener('load', redraw, { once: true });
                if (window.visualViewport) {
                    window.visualViewport.addEventListener('resize', redraw);
                }
            },

            alterarModoGrafico() {
                if (!GRAFICO_MODOS_VALIDOS.includes(this.modoGrafico)) {
                    this.modoGrafico = 'entradas_saidas';
                }
                localStorage.setItem(GRAFICO_PREF_KEY, this.modoGrafico);
                this.render(this.ultimoGrafico);
            },

            async carregar() {
                this.erro = '';
                const url = `${API_BASE}/get_dados_grafico.php?data=${encodeURIComponent(this.dataRef)}&visao=${encodeURIComponent(this.visao)}`;
                const data = await apiGet(url);
                if (!data) return;
                if (!data.ok) {
                    this.erro = data.erro || 'Falha ao carregar relatorio.';
                    return;
                }

                this.resumoMes = data.resumo_mes || this.resumoMes;
                this.ultimoGrafico = data.grafico || { labels: [], entradas: [], saidas: [], saldo: [] };
                this.render(this.ultimoGrafico);
            },

            render(grafico, tentativa = 0) {
                const canvas = document.getElementById('graficoEntradas');
                if (!canvas || typeof Chart === 'undefined') return;

                const box = canvas.parentElement;
                if (box) {
                    const w = box.clientWidth || 0;
                    const h = box.clientHeight || 0;
                    if ((w < 20 || h < 20) && tentativa < 6) {
                        setTimeout(() => this.render(grafico, tentativa + 1), 120);
                        return;
                    }
                }

                const ctx = canvas.getContext('2d');
                if (!ctx) return;

                if (!GRAFICO_MODOS_VALIDOS.includes(this.modoGrafico)) {
                    this.modoGrafico = 'entradas_saidas';
                }

                if (this.chart) {
                    this.chart.destroy();
                    this.chart = null;
                }

                const datasets = [];
                if (this.modoGrafico === 'entradas_saidas' || this.modoGrafico === 'completo') {
                    datasets.push({
                        label: 'Entradas',
                        data: grafico.entradas || [],
                        type: 'bar',
                        backgroundColor: '#1c84d6',
                        borderRadius: 6,
                        barPercentage: 0.8,
                        categoryPercentage: 0.9
                    });
                    datasets.push({
                        label: 'Saidas',
                        data: grafico.saidas || [],
                        type: 'bar',
                        backgroundColor: '#f43f5e',
                        borderRadius: 6,
                        barPercentage: 0.8,
                        categoryPercentage: 0.9
                    });
                }

                if (this.modoGrafico === 'saldo' || this.modoGrafico === 'completo') {
                    datasets.push({
                        label: 'Saldo',
                        data: grafico.saldo || [],
                        type: this.modoGrafico === 'saldo' ? 'bar' : 'line',
                        borderColor: '#10b981',
                        backgroundColor: this.modoGrafico === 'saldo' ? '#10b981' : 'rgba(16,185,129,0.2)',
                        borderWidth: 2,
                        tension: 0.3,
                        pointRadius: this.modoGrafico === 'completo' ? 3 : 0,
                        borderRadius: this.modoGrafico === 'saldo' ? 6 : 0
                    });
                }

                if (datasets.length === 0) {
                    datasets.push({
                        label: 'Entradas',
                        data: grafico.entradas || [],
                        type: 'bar',
                        backgroundColor: '#1c84d6',
                        borderRadius: 6,
                        barPercentage: 0.8,
                        categoryPercentage: 0.9
                    });
                }

                requestAnimationFrame(() => {
                    this.chart = new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: grafico.labels || [],
                            datasets
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { display: true, position: 'bottom' }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    grid: { color: '#e2e8f0' },
                                    ticks: {
                                        callback: (value) => new Intl.NumberFormat('pt-BR', {
                                            style: 'currency',
                                            currency: 'BRL',
                                            maximumFractionDigits: 0
                                        }).format(value)
                                    }
                                },
                                x: { grid: { display: false } }
                            }
                        }
                    });
                });
            }
        };
    };
    window.appLogin = function appLogin() {
        return {
            usuario: '',
            email: '',
            senha: '',
            mostrarSenha: false,
            erro: '',
            async entrar() {
                this.erro = '';
                const usuarioLogin = String(this.usuario || this.email || '').trim();
                const data = await apiPost(`${API_BASE}/login.php`, {
                    usuario: usuarioLogin,
                    email: usuarioLogin,
                    senha: this.senha
                });
                if (!data) return;
                if (!data.ok) {
                    this.erro = data.erro || 'Falha no login.';
                    return;
                }
                try {
                    sessionStorage.removeItem(LOGIN_CAIXA_PROMPT_KEY);
                } catch (_e) {
                    // Ignora falhas de sessionStorage para nao bloquear o login.
                }
                window.location.href = `${APP_BASE}index.php`;
            }
        };
    };

    window.appTrocarSenha = function appTrocarSenha() {
        return {
            senhaAtual: '',
            novaSenha: '',
            erro: '',
            mensagem: '',
            async salvar() {
                this.erro = '';
                this.mensagem = '';

                const data = await apiPost(`${API_BASE}/alterar_senha.php`, {
                    senha_atual: this.senhaAtual,
                    nova_senha: this.novaSenha,
                });
                if (!data) return;
                if (!data.ok) {
                    this.erro = data.erro || 'Falha ao atualizar senha.';
                    return;
                }
                this.mensagem = 'Senha atualizada com sucesso. Redirecionando...';
                setTimeout(() => { window.location.href = `${APP_BASE}index.php`; }, 900);
            }
        };
    };

    window.appColaboradores = function appColaboradores() {
        return {
            usuarios: [],
            mensagem: '',
            erro: '',
            form: {
                id: 0,
                nome: '',
                usuario: '',
                perfil: 'colaborador',
                ativo: 1,
                senha: '',
                forcar_troca_senha: false
            },

            async init() {
                await this.carregar();
            },

            resetForm() {
                this.form = { id: 0, nome: '', usuario: '', perfil: 'colaborador', ativo: 1, senha: '', forcar_troca_senha: false };
            },

            async carregar() {
                const data = await apiGet(`${API_BASE}/usuarios_list.php`);
                if (!data) return;
                if (!data.ok) {
                    this.erro = data.erro || 'Falha ao listar usuarios.';
                    return;
                }
                this.usuarios = data.usuarios || [];
            },

            editar(u) {
                this.form = {
                    id: Number(u.id),
                    nome: u.nome || '',
                    usuario: u.usuario || u.email || '',
                    perfil: u.perfil || 'colaborador',
                    ativo: Number(u.ativo) === 1 ? 1 : 0,
                    senha: '',
                    forcar_troca_senha: Number(u.forcar_troca_senha) === 1,
                };
                window.scrollTo({ top: 0, behavior: 'smooth' });
            },

            async salvar() {
                this.erro = '';
                this.mensagem = '';
                const payload = {
                    ...this.form,
                    ativo: Number(this.form.ativo) === 1,
                    forcar_troca_senha: !!this.form.forcar_troca_senha,
                };
                const data = await apiPost(`${API_BASE}/usuarios_salvar.php`, payload);
                if (!data) return;
                if (!data.ok) {
                    this.erro = data.erro || 'Falha ao salvar usuario.';
                    return;
                }
                this.mensagem = 'Usuario salvo com sucesso.';
                this.resetForm();
                await this.carregar();
            },

            async alternarAtivo(u) {
                const data = await apiPost(`${API_BASE}/usuarios_toggle.php`, { id: u.id, ativo: Number(u.ativo) !== 1 });
                if (!data) return;
                if (!data.ok) {
                    this.erro = data.erro || 'Falha ao alterar status.';
                    return;
                }
                this.mensagem = 'Status atualizado.';
                await this.carregar();
            },

            async excluir(u) {
                if (!confirm(`Excluir usuario ${u.nome}?`)) return;
                const data = await apiPost(`${API_BASE}/usuarios_delete.php`, { id: u.id });
                if (!data) return;
                if (!data.ok) {
                    this.erro = data.erro || 'Falha ao excluir usuario.';
                    return;
                }
                this.mensagem = 'Usuario excluido.';
                await this.carregar();
            }
        };
    };
})();
