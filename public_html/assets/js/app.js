(function () {
    const API_BASE = '../api';
    const GRAFICO_PREF_KEY = 'ip_cursos_grafico_modo';
    const GRAFICO_MODOS_VALIDOS = ['entradas_saidas', 'saldo', 'completo'];

    const hoje = () => new Date().toISOString().slice(0, 10);
    const moeda = (valor) => new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(Number(valor || 0));

    const excelLocal = (() => {
        const DB_NAME = 'ip_cursos_fs';
        const STORE = 'handles';
        const KEY = 'onedrive_folder';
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
                return Array.isArray(arr) ? arr : [];
            } catch (_e) {
                return [];
            }
        }

        function setPendingDates(dates) {
            localStorage.setItem(PENDING_KEY, JSON.stringify([...new Set(dates.filter(Boolean))]));
        }

        function appendPendingDates(dates) {
            setPendingDates([...getPendingDates(), ...(dates || [])]);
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

        async function configureDirectory() {
            if (!supported()) return { ok: false, message: 'Use Chrome/Edge atualizado para manter formatacao da planilha.' };
            const handle = await window.showDirectoryPicker({ mode: 'readwrite' });
            const allowed = await ensurePermission(handle);
            if (!allowed) return { ok: false, message: 'Permissao negada para pasta.' };
            await setHandle(handle);
            return { ok: true, message: `Pasta configurada: ${handle.name}` };
        }

        async function status() {
            if (!supported()) return { supported: false, configured: false, message: 'Navegador sem suporte.' };
            const handle = await getHandle();
            if (!handle) return { supported: true, configured: false, message: 'Pasta OneDrive nao configurada.' };
            const allowed = await ensurePermission(handle);
            if (!allowed) return { supported: true, configured: false, message: 'Permissao da pasta pendente.' };
            return { supported: true, configured: true, handle, message: `Pasta ativa: ${handle.name}` };
        }

        async function getConsolidado(data) {
            const resp = await fetch(`${API_BASE}/get_consolidado_excel.php?data=${encodeURIComponent(data)}`);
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

        function writeConsolidado(sheet, row, c) {
            const formulas = c.formulas || {};
            setCellFormulaOrValue(sheet.cell(`B${row}`), formulas.dinheiro, c.dinheiro);
            setCellFormulaOrValue(sheet.cell(`C${row}`), formulas.deposito, c.deposito);
            setCellFormulaOrValue(sheet.cell(`D${row}`), formulas.pix, c.pix);
            setCellFormulaOrValue(sheet.cell(`E${row}`), formulas.debito, c.debito);
            setCellFormulaOrValue(sheet.cell(`F${row}`), formulas.credito, c.credito);
            setCellFormulaOrValue(sheet.cell(`G${row}`), formulas.saida, c.saida);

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

        async function syncDates(dates) {
            try {
                const st = await status();
                if (!st.supported || !st.configured) return { ok: false, message: st.message };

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
                    const fileName = `Caixa_${year}.xlsx`;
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

                return { ok: true, message: `Planilha existente atualizada (${unique.length} dia(s)).` };
            } catch (e) {
                return { ok: false, message: e && e.message ? e.message : 'Falha ao atualizar planilha.' };
            }
        }

        async function syncPendingDates() {
            const pending = getPendingDates();
            if (!pending.length) return { ok: true, message: '' };
            const res = await syncDates(pending);
            if (res.ok) setPendingDates([]);
            return res;
        }

        return { supported, configureDirectory, status, syncDates, appendPendingDates, syncPendingDates };
    })();

    async function apiGet(url) {
        try {
            const resp = await fetch(url, { credentials: 'same-origin' });
            if (resp.status === 401) {
                window.location.href = 'login.php';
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
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload || {})
            });
            if (resp.status === 401) {
                window.location.href = 'login.php';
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
            dataFiltro: hoje(),
            movimentos: [],
            resumo: {
                entradas: 0,
                saidas: 0,
                saldo: 0,
                detalhado: { dinheiro: 0, deposito: 0, pix: 0, debito: 0, credito: 0 }
            },
            mensagem: '',
            erro: '',
            usuarioNome: '',
            excelDisponivel: false,
            excelConfigurado: false,
            excelStatus: 'Verificando...',
            salvandoNovo: false,
            salvandoEdicao: false,
            excluindo: false,
            modalEdicaoAberto: false,
            modalExclusaoAberto: false,
            itemExclusao: null,
            formNovo: {
                id: 0,
                data_movimento: hoje(),
                natureza: 'entrada',
                tipo_categoria: 'Mensalidade',
                tipo_personalizado: '',
                descricao: '',
                valor: '',
                forma_pagamento: 'Pix',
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
                valor: '',
                forma_pagamento: 'Pix',
                parcelado: false,
                total_parcelas: 2
            },
            moeda,

            novoFormulario(dataMovimento = null) {
                return {
                    id: 0,
                    data_movimento: dataMovimento || this.dataFiltro || hoje(),
                    natureza: 'entrada',
                    tipo_categoria: 'Mensalidade',
                    tipo_personalizado: '',
                    descricao: '',
                    valor: '',
                    forma_pagamento: 'Pix',
                    parcelado: false,
                    total_parcelas: 2
                };
            },

            resetNovoFormulario() {
                this.formNovo = this.novoFormulario();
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
                await this.atualizarStatusExcel();
                this.formNovo = this.novoFormulario();
                this.formEdicao = this.novoFormulario();
                await this.carregar();
                await this.processarPendencias();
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
                const data = await apiGet(`${API_BASE}/get_movimentos.php?data=${encodeURIComponent(this.dataFiltro)}`);
                if (!data) return;

                if (!data.ok) {
                    this.erro = data.erro || 'Falha ao carregar movimentos.';
                    return;
                }

                this.usuarioNome = data.usuario?.nome || '';
                this.movimentos = data.movimentos || [];
                this.resumo = data.resumo_dia || this.resumo;
                this.formNovo.data_movimento = this.dataFiltro;
            },

            dataBaseParcelada(item) {
                const base = new Date(`${item.data_movimento}T12:00:00`);
                const parcelaAtual = Math.max(1, Number(item.parcela_atual || 1));
                base.setMonth(base.getMonth() - (parcelaAtual - 1));
                return base.toISOString().slice(0, 10);
            },

            montarFormularioEdicao(item) {
                const parcelado = Number(item.parcelado) === 1 && Number(item.total_parcelas || 1) > 1;
                const valor = parcelado
                    ? Number((Number(item.valor || 0) * Number(item.total_parcelas || 1)).toFixed(2))
                    : Number(item.valor || 0);

                return {
                    id: Number(item.id || 0),
                    data_movimento: parcelado ? this.dataBaseParcelada(item) : item.data_movimento,
                    natureza: item.natureza || 'entrada',
                    tipo_categoria: item.natureza === 'entrada' ? (item.tipo_categoria || item.tipo_item || 'Mensalidade') : (item.tipo_item || 'Saida'),
                    tipo_personalizado: item.natureza === 'entrada' && item.tipo_categoria === 'Outros' ? (item.tipo_item || '') : '',
                    descricao: item.descricao || '',
                    valor,
                    forma_pagamento: item.forma_pagamento || 'Pix',
                    parcelado,
                    total_parcelas: Number(item.total_parcelas || 2)
                };
            },

            prepararEdicao(item) {
                const parcelado = Number(item.parcelado) === 1 && Number(item.total_parcelas || 1) > 1;
                this.mensagem = parcelado ? 'Edicao de credito parcelado atualiza todas as parcelas da venda.' : '';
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

                if (formulario.natureza === 'entrada' && formulario.tipo_categoria === 'Outros' && !String(formulario.tipo_personalizado || '').trim()) {
                    return 'Informe o tipo personalizado para Outros.';
                }

                const valor = parseFloat(formulario.valor);
                if (!Number.isFinite(valor) || valor <= 0) {
                    return 'Informe um valor valido maior que zero.';
                }

                const parcelado = formulario.natureza === 'entrada' && formulario.forma_pagamento === 'Credito' && !!formulario.parcelado;
                if (parcelado && Number(formulario.total_parcelas || 0) < 2) {
                    return 'Informe ao menos 2 parcelas para vendas no credito.';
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
                    valor,
                    forma_pagamento: formulario.forma_pagamento,
                    parcelado,
                    total_parcelas: parcelado ? Math.max(2, Number(formulario.total_parcelas || 2)) : 1
                };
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

    window.appConfiguracoes = function appConfiguracoes() {
        const model = baseMovimentosModel();
        return {
            ...model,
            async carregar() {
                const data = await apiGet(`${API_BASE}/me.php`);
                if (!data || !data.ok) return;
                this.usuarioNome = data.usuario?.nome || '';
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
            email: '',
            senha: '',
            erro: '',
            async entrar() {
                this.erro = '';
                const data = await apiPost(`${API_BASE}/login.php`, { email: this.email, senha: this.senha });
                if (!data) return;
                if (!data.ok) {
                    this.erro = data.erro || 'Falha no login.';
                    return;
                }
                window.location.href = 'index.php';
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
                setTimeout(() => { window.location.href = 'index.php'; }, 900);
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
                email: '',
                perfil: 'colaborador',
                ativo: 1,
                senha: '',
                forcar_troca_senha: false
            },

            async init() {
                await this.carregar();
            },

            resetForm() {
                this.form = { id: 0, nome: '', email: '', perfil: 'colaborador', ativo: 1, senha: '', forcar_troca_senha: false };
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
                    email: u.email || '',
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
