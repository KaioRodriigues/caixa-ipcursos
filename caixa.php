<?php
declare(strict_types=1);
$appRoot = is_dir(__DIR__ . '/libs') ? __DIR__ : dirname(__DIR__);
require_once $appRoot . '/libs/PageAuth.php';
require_once $appRoot . '/config/config.php';

$currentUser = requirePageLogin();
$activeTab = 'caixa';
$pageTitle = 'Fechamento de Caixa | ' . APP_NAME;
require __DIR__ . '/partials/header.php';
?>

<section x-data="appCaixa()" x-init="init()" class="space-y-6">
    <div class="rounded-3xl border border-slate-200 bg-white shadow-xl overflow-hidden">
        <div class="p-6 md:p-8 bg-gradient-to-r from-slate-950 via-sky-900 to-cyan-600 text-white">
            <div class="flex flex-col xl:flex-row xl:items-end xl:justify-between gap-5">
                <div>
                    <p class="text-[11px] uppercase tracking-[0.28em] font-black text-cyan-100">Fechamento de Caixa</p>
                    <h2 class="mt-2 text-3xl md:text-4xl font-black tracking-tight">Controle do caixa em especie por turno</h2>
                    <p class="mt-3 max-w-3xl text-sm text-white/85">Abra o caixa, registre transferencias de numerario, acompanhe o saldo esperado e consulte o historico de fechamentos sem impactar o fluxo normal de PIX, cartao e demais lancamentos.</p>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/10 px-5 py-4">
                    <p class="text-[10px] uppercase tracking-[0.18em] font-black text-cyan-100">Status Atual</p>
                    <p class="mt-2 text-2xl font-black" x-text="statusCaixaLabel()"></p>
                    <p class="mt-1 text-sm text-white/80" x-text="turnoCaixaLabel()"></p>
                </div>
            </div>
        </div>

        <div class="p-6 md:p-8 space-y-6">
            <div class="grid grid-cols-1 xl:grid-cols-[1.3fr_1fr] gap-6 items-start">
                <div class="rounded-3xl border border-slate-200 bg-slate-50/80 p-5 md:p-6">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-black text-slate-900">Operacao do Turno</h3>
                            <p class="text-xs uppercase tracking-[0.18em] font-black text-slate-400">Escolha a data, o turno e decida se deseja abrir, depositar ou fechar</p>
                        </div>
                        <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-black uppercase tracking-[0.18em]" :class="statusCaixaClasses()" x-text="statusCaixaLabel()"></span>
                    </div>

                    <div class="mt-5 grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="text-[10px] uppercase font-black tracking-[0.16em] text-slate-500">Data do Caixa</label>
                            <input type="date" x-model="filtroOperacaoCaixa.data_caixa" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700">
                        </div>
                        <div>
                            <label class="text-[10px] uppercase font-black tracking-[0.16em] text-slate-500">Turno</label>
                            <select x-model="filtroOperacaoCaixa.turno_codigo" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700">
                                <option value="">Sugestao automatica</option>
                                <template x-for="turno in turnosCaixa" :key="turno.codigo">
                                    <option :value="turno.codigo" x-text="`${turno.nome} (${turno.inicio.slice(0, 5)} as ${turno.fim.slice(0, 5)})`"></option>
                                </template>
                            </select>
                        </div>
                        <div class="flex items-end">
                            <button type="button" @click="carregarCaixaStatus()" class="w-full rounded-xl bg-sky-700 px-4 py-3 text-xs font-black uppercase tracking-[0.18em] text-white hover:bg-sky-800">
                                Consultar Turno
                            </button>
                        </div>
                    </div>
                    <div class="mt-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600">
                        <span class="font-semibold">Sugestao automatica:</span>
                        <span x-text="turnoSugeridoCaixa ? `${turnoSugeridoCaixa.nome} (${turnoSugeridoCaixa.inicio.slice(0, 5)} as ${turnoSugeridoCaixa.fim.slice(0, 5)})` : 'Aguardando consulta do turno'"></span>
                        <span class="block mt-1 text-xs text-slate-400">Nao e permitido abrir dois caixas simultaneos. Se houver um turno aberto, ele precisa ser fechado antes da abertura do proximo.</span>
                    </div>

                    <div x-show="sessaoReabertaParaCorrecao()" class="mt-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                        <span class="font-black uppercase tracking-[0.16em] text-[10px] text-amber-600">Modo de Correcao</span>
                        <p class="mt-1 font-semibold">Este caixa foi reaberto por um administrador para ajuste. Somente administrador pode finalizar o novo fechamento.</p>
                    </div>

                    <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                        <div class="rounded-2xl border border-slate-200 bg-white p-4">
                            <p class="text-[10px] uppercase tracking-[0.18em] font-black text-slate-400">Valor de Abertura</p>
                            <p class="mt-2 text-2xl font-black text-slate-900" x-text="moeda(caixaStatus.resumo.valor_abertura || 0)"></p>
                        </div>
                        <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4">
                            <p class="text-[10px] uppercase tracking-[0.18em] font-black text-emerald-500">Entradas em Dinheiro</p>
                            <p class="mt-2 text-2xl font-black text-emerald-700" x-text="moeda(caixaStatus.resumo.entradas_dinheiro || 0)"></p>
                        </div>
                        <div class="rounded-2xl border border-rose-100 bg-rose-50 p-4">
                            <p class="text-[10px] uppercase tracking-[0.18em] font-black text-rose-500">Saidas em Dinheiro</p>
                            <p class="mt-2 text-2xl font-black text-rose-700" x-text="moeda(caixaStatus.resumo.saidas_dinheiro || 0)"></p>
                        </div>
                        <div class="rounded-2xl border border-sky-100 bg-sky-50 p-4">
                            <p class="text-[10px] uppercase tracking-[0.18em] font-black text-sky-500">Saldo Esperado</p>
                            <p class="mt-2 text-2xl font-black text-sky-800" x-text="moeda(caixaStatus.resumo.saldo_esperado || 0)"></p>
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="rounded-2xl border border-amber-100 bg-amber-50 p-4">
                            <p class="text-[10px] uppercase tracking-[0.18em] font-black text-amber-500">Depositos</p>
                            <p class="mt-2 text-2xl font-black text-amber-700" x-text="moeda(caixaStatus.resumo.depositos || 0)"></p>
                        </div>
                        <div class="rounded-2xl border border-slate-200 bg-white p-4">
                            <p class="text-[10px] uppercase tracking-[0.18em] font-black text-slate-400">Turno em Consulta</p>
                            <p class="mt-2 text-lg font-black text-slate-900" x-text="turnoCaixaLabel()"></p>
                            <p class="mt-1 text-sm text-slate-500" x-text="caixaStatus.sessao ? `Data: ${formatarDataCaixa(caixaStatus.sessao.data_caixa)}` : 'Aguardando abertura do turno atual'"></p>
                        </div>
                    </div>

                    <div class="mt-5 flex flex-wrap gap-3">
                        <button type="button" @click="abrirModalAberturaCaixa()" x-show="podeAbrirCaixa()" class="rounded-2xl bg-emerald-600 px-4 py-3 text-xs font-black uppercase tracking-[0.18em] text-white hover:bg-emerald-700">
                            Abrir Caixa
                        </button>
                        <button type="button" @click="abrirModalDepositoCaixa()" x-show="podeDepositarCaixa()" class="rounded-2xl bg-amber-500 px-4 py-3 text-xs font-black uppercase tracking-[0.18em] text-slate-950 hover:bg-amber-400">
                            Fazer Deposito
                        </button>
                        <button type="button" @click="abrirModalFecharCaixa()" x-show="podeFecharCaixa()" class="rounded-2xl bg-rose-600 px-4 py-3 text-xs font-black uppercase tracking-[0.18em] text-white hover:bg-rose-700">
                            Fechar Caixa
                        </button>
                        <button type="button" @click="reabrirCaixa()" x-show="podeReabrirCaixa()" class="rounded-2xl bg-slate-900 px-4 py-3 text-xs font-black uppercase tracking-[0.18em] text-white hover:bg-slate-700">
                            Reabrir para Correcao
                        </button>
                    </div>

                    <p x-show="mensagem" x-text="mensagem" class="mt-4 text-sm font-semibold text-emerald-700"></p>
                    <p x-show="erro" x-text="erro" class="mt-2 text-sm font-semibold text-rose-700"></p>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200 bg-slate-50">
                        <h3 class="text-sm font-black uppercase tracking-[0.18em] text-slate-700">Conferencia Atual</h3>
                    </div>
                    <div class="p-5 space-y-4">
                        <div class="flex items-center justify-between gap-4">
                            <span class="text-sm font-semibold text-slate-500">Abertura</span>
                            <span class="text-sm font-black text-slate-900" x-text="moeda(caixaStatus.resumo.valor_abertura || 0)"></span>
                        </div>
                        <div class="flex items-center justify-between gap-4">
                            <span class="text-sm font-semibold text-slate-500">Entradas em dinheiro</span>
                            <span class="text-sm font-black text-emerald-700" x-text="moeda(caixaStatus.resumo.entradas_dinheiro || 0)"></span>
                        </div>
                        <div class="flex items-center justify-between gap-4">
                            <span class="text-sm font-semibold text-slate-500">Saidas em dinheiro</span>
                            <span class="text-sm font-black text-rose-700" x-text="moeda(caixaStatus.resumo.saidas_dinheiro || 0)"></span>
                        </div>
                        <div class="flex items-center justify-between gap-4">
                            <span class="text-sm font-semibold text-slate-500">Depositos</span>
                            <span class="text-sm font-black text-amber-700" x-text="moeda(caixaStatus.resumo.depositos || 0)"></span>
                        </div>
                        <div class="h-px bg-slate-200"></div>
                        <div class="flex items-center justify-between gap-4">
                            <span class="text-sm font-semibold text-slate-500">Saldo esperado</span>
                            <span class="text-lg font-black text-sky-800" x-text="moeda(caixaStatus.resumo.saldo_esperado || 0)"></span>
                        </div>
                        <template x-if="caixaStatus.sessao && caixaStatus.sessao.status === 'fechado'">
                            <div class="space-y-4 pt-2">
                                <div class="flex items-center justify-between gap-4">
                                    <span class="text-sm font-semibold text-slate-500">Valor contado</span>
                                    <span class="text-sm font-black text-slate-900" x-text="moeda(caixaStatus.sessao.valor_contado || 0)"></span>
                                </div>
                                <div class="flex items-center justify-between gap-4">
                                    <span class="text-sm font-semibold text-slate-500">Diferenca</span>
                                    <span class="text-sm font-black" :class="Number(caixaStatus.sessao.diferenca || 0) === 0 ? 'text-slate-900' : (Number(caixaStatus.sessao.diferenca || 0) > 0 ? 'text-emerald-700' : 'text-rose-700')" x-text="moeda(caixaStatus.sessao.diferenca || 0)"></span>
                                </div>
                                <div x-show="caixaStatus.sessao.fechamento_divergente && caixaStatus.sessao.observacao_fechamento" class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3">
                                    <p class="text-[10px] uppercase font-black tracking-[0.16em] text-amber-600">Observacao do Fechamento</p>
                                    <p class="mt-2 text-sm font-semibold text-amber-900" x-text="caixaStatus.sessao.observacao_fechamento"></p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 bg-slate-50 flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
                    <div>
                        <h3 class="text-sm font-black uppercase tracking-[0.18em] text-slate-700">Historico de Fechamentos</h3>
                        <p class="text-xs font-semibold text-slate-400">Turno, status, resumo financeiro e responsaveis pela abertura e fechamento</p>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-5 gap-3 w-full lg:w-auto">
                        <div>
                            <label class="text-[10px] uppercase font-black tracking-[0.16em] text-slate-500">Data Inicial</label>
                            <input type="date" x-model="filtrosHistoricoCaixa.data_inicio" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700">
                        </div>
                        <div>
                            <label class="text-[10px] uppercase font-black tracking-[0.16em] text-slate-500">Data Final</label>
                            <input type="date" x-model="filtrosHistoricoCaixa.data_fim" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700">
                        </div>
                        <div>
                            <label class="text-[10px] uppercase font-black tracking-[0.16em] text-slate-500">Status</label>
                            <select x-model="filtrosHistoricoCaixa.status" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700">
                                <option value="todos">Todos</option>
                                <option value="aberto">Aberto</option>
                                <option value="fechado">Fechado</option>
                            </select>
                        </div>
                        <div class="flex items-end">
                            <button type="button" @click="carregarHistoricoCaixa()" class="w-full rounded-xl bg-sky-700 px-4 py-3 text-xs font-black uppercase tracking-[0.18em] text-white hover:bg-sky-800">
                                Atualizar
                            </button>
                        </div>
                        <div class="flex items-end">
                            <button type="button" @click="imprimirHistoricoCaixa()" class="w-full rounded-xl bg-slate-900 px-4 py-3 text-xs font-black uppercase tracking-[0.18em] text-white hover:bg-slate-700">
                                Imprimir
                            </button>
                        </div>
                    </div>
                </div>
                <div class="overflow-auto">
                    <table class="w-full text-sm min-w-[1400px]">
                        <thead class="bg-white border-b border-slate-200 text-[10px] uppercase font-black text-slate-400">
                            <tr>
                                <th class="px-4 py-3 text-left">Data</th>
                                <th class="px-4 py-3 text-left">Turno</th>
                                <th class="px-4 py-3 text-left">Status</th>
                                <th class="px-4 py-3 text-right">Abertura</th>
                                <th class="px-4 py-3 text-right">Entradas</th>
                                <th class="px-4 py-3 text-right">Saidas</th>
                                <th class="px-4 py-3 text-right">Depositos</th>
                                <th class="px-4 py-3 text-right">Saldo Esperado</th>
                                <th class="px-4 py-3 text-right">Valor Contado</th>
                                <th class="px-4 py-3 text-right">Diferenca</th>
                                <th class="px-4 py-3 text-left">Observacao</th>
                                <th class="px-4 py-3 text-left">Aberto Por</th>
                                <th class="px-4 py-3 text-left">Fechado Por</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="item in historicoCaixa" :key="item.id">
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3" x-text="formatarDataCaixa(item.data_caixa)"></td>
                                    <td class="px-4 py-3 font-semibold text-slate-700" x-text="item.turno_nome"></td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center rounded-full border px-3 py-1 text-[10px] font-black uppercase tracking-[0.16em]" :class="item.status === 'aberto' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-slate-200 bg-slate-100 text-slate-700'" x-text="item.status"></span>
                                    </td>
                                    <td class="px-4 py-3 text-right font-black text-slate-900" x-text="moeda(item.valor_abertura || 0)"></td>
                                    <td class="px-4 py-3 text-right text-emerald-700 font-black" x-text="moeda(item.entradas_dinheiro || 0)"></td>
                                    <td class="px-4 py-3 text-right text-rose-700 font-black" x-text="moeda(item.saidas_dinheiro || 0)"></td>
                                    <td class="px-4 py-3 text-right text-amber-700 font-black" x-text="moeda(item.depositos || 0)"></td>
                                    <td class="px-4 py-3 text-right text-sky-800 font-black" x-text="moeda(item.saldo_esperado || 0)"></td>
                                    <td class="px-4 py-3 text-right font-black text-slate-900" x-text="item.valor_contado === null ? '-' : moeda(item.valor_contado)"></td>
                                    <td class="px-4 py-3 text-right font-black" :class="Number(item.diferenca || 0) === 0 ? 'text-slate-900' : (Number(item.diferenca || 0) > 0 ? 'text-emerald-700' : 'text-rose-700')" x-text="item.diferenca === null ? '-' : moeda(item.diferenca)"></td>
                                    <td class="px-4 py-3 text-slate-600 max-w-[260px]" x-text="item.observacao_fechamento || '-'"></td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-slate-700" x-text="item.aberto_por_nome || '-'"></div>
                                        <div class="text-xs text-slate-400" x-text="formatarDataHoraCaixa(item.aberto_em)"></div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-slate-700" x-text="item.fechado_por_nome || '-'"></div>
                                        <div class="text-xs text-slate-400" x-text="item.fechado_em ? formatarDataHoraCaixa(item.fechado_em) : '-'"></div>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="!historicoCaixa.length && !carregandoHistoricoCaixa">
                                <td colspan="13" class="px-4 py-10 text-center text-slate-400">Nenhum fechamento encontrado para os filtros atuais.</td>
                            </tr>
                            <tr x-show="carregandoHistoricoCaixa">
                                <td colspan="13" class="px-4 py-10 text-center text-slate-400">Carregando historico...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 bg-slate-50 flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
                    <div>
                        <h3 class="text-sm font-black uppercase tracking-[0.18em] text-slate-700">Historico de Depositos</h3>
                        <p class="text-xs font-semibold text-slate-400">Controle dos depositos enviados para loteria com valor, responsavel e turno</p>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3 w-full lg:w-auto">
                        <div>
                            <label class="text-[10px] uppercase font-black tracking-[0.16em] text-slate-500">Data Inicial</label>
                            <input type="date" x-model="filtrosHistoricoDepositos.data_inicio" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700">
                        </div>
                        <div>
                            <label class="text-[10px] uppercase font-black tracking-[0.16em] text-slate-500">Data Final</label>
                            <input type="date" x-model="filtrosHistoricoDepositos.data_fim" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700">
                        </div>
                        <div>
                            <label class="text-[10px] uppercase font-black tracking-[0.16em] text-slate-500">Responsavel</label>
                            <select x-model="filtrosHistoricoDepositos.responsavel_nome" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700">
                                <option value="">Todos</option>
                                <template x-for="colaborador in colaboradoresDeposito" :key="`filtro-${colaborador}`">
                                    <option :value="colaborador" x-text="colaborador"></option>
                                </template>
                            </select>
                        </div>
                        <div class="flex items-end">
                            <button type="button" @click="carregarHistoricoDepositos()" class="w-full rounded-xl bg-sky-700 px-4 py-3 text-xs font-black uppercase tracking-[0.18em] text-white hover:bg-sky-800">
                                Atualizar
                            </button>
                        </div>
                    </div>
                </div>
                <div class="overflow-auto">
                    <table class="w-full text-sm min-w-[980px]">
                        <thead class="bg-white border-b border-slate-200 text-[10px] uppercase font-black text-slate-400">
                            <tr>
                                <th class="px-4 py-3 text-left">Data</th>
                                <th class="px-4 py-3 text-left">Turno</th>
                                <th class="px-4 py-3 text-right">Valor</th>
                                <th class="px-4 py-3 text-left">Responsavel</th>
                                <th class="px-4 py-3 text-left">Registrado Por</th>
                                <th class="px-4 py-3 text-left">Descricao</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="item in historicoDepositos" :key="item.id">
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-slate-700" x-text="formatarDataCaixa(item.data_caixa)"></div>
                                        <div class="text-xs text-slate-400" x-text="formatarDataHoraCaixa(item.data_deposito)"></div>
                                    </td>
                                    <td class="px-4 py-3 font-semibold text-slate-700" x-text="item.turno_nome"></td>
                                    <td class="px-4 py-3 text-right font-black text-amber-700" x-text="moeda(item.valor || 0)"></td>
                                    <td class="px-4 py-3 font-semibold text-slate-700" x-text="item.responsavel_nome || '-'"></td>
                                    <td class="px-4 py-3 font-semibold text-slate-600" x-text="item.registrado_por_nome || '-'"></td>
                                    <td class="px-4 py-3 text-slate-600" x-text="item.descricao || '-'"></td>
                                </tr>
                            </template>
                            <tr x-show="!historicoDepositos.length && !carregandoHistoricoDepositos">
                                <td colspan="6" class="px-4 py-10 text-center text-slate-400">Nenhum deposito encontrado para os filtros atuais.</td>
                            </tr>
                            <tr x-show="carregandoHistoricoDepositos">
                                <td colspan="6" class="px-4 py-10 text-center text-slate-400">Carregando depositos...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div x-show="modalAbrirCaixaAberto" x-cloak x-transition.opacity class="fixed inset-0 z-[72] flex items-center justify-center bg-slate-950/50 p-4" @keydown.escape.window="fecharModalAberturaCaixa()">
        <div class="absolute inset-0" @click="fecharModalAberturaCaixa()"></div>
        <div class="relative w-full max-w-lg rounded-3xl border border-slate-200 bg-white shadow-2xl overflow-hidden">
            <div class="bg-gradient-to-r from-emerald-700 to-cyan-500 px-6 py-4 text-white">
                <p class="text-[11px] uppercase tracking-[0.24em] font-black text-emerald-100">Abertura de Caixa</p>
                <h3 class="mt-1 text-2xl font-black tracking-tight">Abrir Caixa do Turno</h3>
            </div>
            <form class="p-6 space-y-4" @submit.prevent="abrirCaixa()">
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <p class="text-[10px] font-black uppercase tracking-[0.16em] text-slate-500">Saldo Herdado do Caixa Anterior</p>
                    <p class="mt-2 text-2xl font-black text-slate-900" x-text="moeda(caixaStatus.resumo.saldo_anterior_fechamento || 0)"></p>
                </div>
                <label class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-800">
                    <input type="checkbox" x-model="formAbrirCaixa.abertura_divergente" class="mt-0.5 rounded text-amber-600">
                    <span>Na contagem fisica, o dinheiro em especie nao bate com o saldo herdado.</span>
                </label>
                <div x-show="formAbrirCaixa.abertura_divergente" x-cloak class="space-y-4">
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-500">Valor Fisico Encontrado</label>
                        <input type="number" min="0" step="0.01" x-model="formAbrirCaixa.valor_abertura" class="w-full border rounded p-3" placeholder="0,00">
                    </div>
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-500">Observacao da Divergencia</label>
                        <textarea x-model="formAbrirCaixa.observacao" class="w-full border rounded p-3 min-h-24" placeholder="Explique por que o valor fisico esta diferente"></textarea>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <button type="submit" :disabled="abrindoCaixa" class="w-full bg-emerald-600 text-white font-black py-3 rounded-xl uppercase tracking-wide hover:bg-emerald-700 disabled:opacity-60" x-text="abrindoCaixa ? 'Abrindo...' : 'Confirmar Abertura'"></button>
                    <button type="button" @click="fecharModalAberturaCaixa()" class="w-full bg-slate-100 text-slate-700 font-black py-3 rounded-xl uppercase tracking-wide hover:bg-slate-200">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="modalDepositarCaixaAberto" x-cloak x-transition.opacity class="fixed inset-0 z-[73] flex items-center justify-center bg-slate-950/50 p-4" @keydown.escape.window="fecharModalDepositoCaixa()">
        <div class="absolute inset-0" @click="fecharModalDepositoCaixa()"></div>
        <div class="relative w-full max-w-lg rounded-3xl border border-slate-200 bg-white shadow-2xl overflow-hidden">
            <div class="bg-gradient-to-r from-amber-500 to-orange-500 px-6 py-4 text-slate-950">
                <p class="text-[11px] uppercase tracking-[0.24em] font-black text-slate-900/75">Transferencia de Numerario</p>
                <h3 class="mt-1 text-2xl font-black tracking-tight">Registrar Deposito</h3>
            </div>
            <form class="p-6 space-y-4" @submit.prevent="fazerDepositoCaixa()">
                <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-600">
                    Saldo esperado disponivel: <span class="font-black text-slate-900" x-text="moeda(saldoEsperadoAtual())"></span>
                </div>
                <div>
                    <label class="text-[10px] font-black uppercase text-slate-500">Valor do Deposito</label>
                    <input type="number" min="0.01" step="0.01" x-model="formDepositoCaixa.valor" class="w-full border rounded p-3" placeholder="0,00">
                </div>
                <div>
                    <label class="text-[10px] font-black uppercase text-slate-500">Quem Vai na Loteria</label>
                    <select x-model="formDepositoCaixa.responsavel_nome" class="w-full border rounded p-3 bg-white">
                        <option value="">Selecione</option>
                        <template x-for="colaborador in colaboradoresDeposito" :key="`deposito-${colaborador}`">
                            <option :value="colaborador" x-text="colaborador"></option>
                        </template>
                    </select>
                </div>
                <div>
                    <label class="text-[10px] font-black uppercase text-slate-500">Descricao</label>
                    <input type="text" x-model="formDepositoCaixa.descricao" class="w-full border rounded p-3">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <button type="submit" :disabled="depositandoCaixa" class="w-full bg-amber-500 text-slate-950 font-black py-3 rounded-xl uppercase tracking-wide hover:bg-amber-400 disabled:opacity-60" x-text="depositandoCaixa ? 'Registrando...' : 'Confirmar Deposito'"></button>
                    <button type="button" @click="fecharModalDepositoCaixa()" class="w-full bg-slate-100 text-slate-700 font-black py-3 rounded-xl uppercase tracking-wide hover:bg-slate-200">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="modalFecharCaixaAberto" x-cloak x-transition.opacity class="fixed inset-0 z-[74] flex items-center justify-center bg-slate-950/50 p-4" @keydown.escape.window="fecharModalFecharCaixa()">
        <div class="absolute inset-0" @click="fecharModalFecharCaixa()"></div>
        <div class="relative w-full max-w-[540px] max-h-[90vh] overflow-y-auto rounded-[24px] border border-slate-200 bg-white shadow-2xl">
            <div class="border-b border-slate-200 bg-white px-4 py-3">
                <p class="text-[11px] uppercase tracking-[0.24em] font-black text-slate-400">Fechamento do Caixa</p>
                <h3 class="mt-1 text-[1.2rem] font-black tracking-tight leading-none text-slate-900">Conferencia do Turno</h3>
                <p class="mt-1 text-xs text-slate-500">Revise o caixa fisico e confirme a contagem final.</p>
            </div>
            <form class="space-y-3 bg-slate-50/60 p-3.5" @submit.prevent="fecharCaixa()">
                <div class="rounded-[22px] border border-slate-200 bg-white p-3 shadow-sm">
                    <p class="text-[10px] uppercase font-black tracking-[0.22em] text-slate-500">Movimentacao de Caixa Fisico</p>
                    <div class="mt-2.5 grid grid-cols-2 gap-2">
                        <div class="rounded-[18px] border border-slate-200 bg-slate-50 px-2.5 py-2.5">
                            <p class="text-[10px] uppercase font-black tracking-[0.16em] text-amber-500">Abertura</p>
                            <p class="mt-1.5 text-[1rem] font-black leading-tight text-slate-900" x-text="moeda(caixaStatus.resumo.valor_abertura || 0)"></p>
                        </div>
                        <div class="rounded-[18px] border border-slate-200 bg-slate-50 px-2.5 py-2.5">
                            <p class="text-[10px] uppercase font-black tracking-[0.16em] text-emerald-600">Entrada em Dinheiro</p>
                            <p class="mt-1.5 text-[1rem] font-black leading-tight text-slate-900" x-text="moeda(caixaStatus.resumo.entradas_dinheiro || 0)"></p>
                        </div>
                        <div class="rounded-[18px] border border-slate-200 bg-slate-50 px-2.5 py-2.5">
                            <p class="text-[10px] uppercase font-black tracking-[0.16em] text-rose-600">Saida em Dinheiro</p>
                            <p class="mt-1.5 text-[1rem] font-black leading-tight text-slate-900" x-text="moeda(caixaStatus.resumo.saidas_dinheiro || 0)"></p>
                        </div>
                        <div class="rounded-[18px] border border-sky-200 bg-sky-50 px-2.5 py-2.5 shadow-sm">
                            <p class="text-[10px] uppercase font-black tracking-[0.16em] text-sky-600">Saldo Esperado</p>
                            <p class="mt-1.5 text-[1rem] font-black tracking-tight leading-tight text-sky-900" x-text="moeda(caixaStatus.resumo.saldo_esperado || 0)"></p>
                        </div>
                    </div>
                    <div class="mt-2 rounded-[18px] border border-sky-100 bg-sky-50 px-3 py-2 text-[10px] font-semibold text-sky-900 leading-relaxed">
                        <span x-show="caixaStatus.resumo.ultimo_deposito">
                            Foi registrado um deposito de
                            <span class="font-black" x-text="moeda(caixaStatus.resumo.ultimo_deposito?.valor || 0)"></span>.
                            Responsavel:
                            <span class="font-black" x-text="caixaStatus.resumo.ultimo_deposito?.responsavel_nome || '-'"></span>.
                        </span>
                        <span x-show="!caixaStatus.resumo.ultimo_deposito">
                            Nenhum deposito foi registrado neste caixa.
                        </span>
                    </div>
                </div>

                <div class="rounded-[22px] border border-slate-200 bg-white p-3 shadow-sm">
                    <p class="text-[10px] uppercase font-black tracking-[0.22em] text-slate-500">Conferencia Final</p>
                    <div class="mt-2.5 grid grid-cols-1 gap-2">
                        <div class="rounded-[18px] border border-slate-200 bg-slate-50 p-2.5">
                            <label class="text-[10px] font-black uppercase text-slate-500">Valor Fisico Base</label>
                            <div class="mt-1.5 w-full rounded-[14px] border border-slate-200 bg-white p-2.5 font-black text-slate-900" x-text="moeda(caixaStatus.resumo.saldo_esperado || 0)"></div>
                        </div>
                        <div class="rounded-[18px] border border-slate-200 bg-slate-50 p-2.5">
                            <label class="text-[10px] font-black uppercase text-slate-500">Diferenca Prevista</label>
                            <div class="mt-1.5 w-full rounded-[14px] border border-slate-200 bg-white p-2.5 font-black text-slate-900" x-text="moeda((Number((formFecharCaixa.fechamento_divergente ? formFecharCaixa.valor_contado : (caixaStatus.resumo.saldo_esperado || 0)) || 0)) - (Number(caixaStatus.resumo.saldo_esperado || 0)))"></div>
                        </div>
                    </div>
                </div>

                <label class="flex items-start gap-2.5 rounded-[18px] border border-slate-200 bg-white px-3 py-2.5 text-[12px] font-semibold text-slate-700 leading-relaxed">
                    <input type="checkbox" x-model="formFecharCaixa.fechamento_divergente" class="mt-0.5 rounded border-slate-300 text-sky-700">
                    <span>Na contagem fisica final, o dinheiro em especie ficou diferente do saldo esperado.</span>
                </label>
                <div x-show="formFecharCaixa.fechamento_divergente" x-cloak class="space-y-2.5">
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-500">Valor Fisico Contado</label>
                        <input type="number" min="0" step="0.01" x-model="formFecharCaixa.valor_contado" class="mt-1 w-full rounded-[14px] border px-3 py-2.5">
                    </div>
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-500">Observacao da Divergencia</label>
                        <textarea x-model="formFecharCaixa.observacao" class="mt-1 min-h-14 w-full rounded-[14px] border px-3 py-2.5" placeholder="Explique a diferenca encontrada"></textarea>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    <button type="submit" :disabled="fechandoCaixa" class="w-full rounded-[16px] bg-sky-700 py-2.5 text-white font-black uppercase tracking-wide hover:bg-sky-800 disabled:opacity-60" x-text="fechandoCaixa ? 'Fechando...' : 'Confirmar Fechamento'"></button>
                    <button type="button" @click="fecharModalFecharCaixa()" class="w-full rounded-[16px] border border-slate-200 bg-white py-2.5 text-slate-700 font-black uppercase tracking-wide hover:bg-slate-100">Cancelar</button>
                </div>
            </form>
        </div>
    </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
