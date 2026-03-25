<?php
declare(strict_types=1);
$appRoot = is_dir(__DIR__ . '/libs') ? __DIR__ : dirname(__DIR__);
require_once $appRoot . '/libs/PageAuth.php';
require_once $appRoot . '/config/config.php';

$currentUser = requirePageLogin();
$activeTab = 'movimentos';
$pageTitle = 'Movimentos | ' . APP_NAME;
require __DIR__ . '/partials/header.php';
?>

<section x-data="appMovimentos()" x-init="init()" class="space-y-6">
    <div class="grid grid-cols-1 xl:grid-cols-[280px_minmax(0,1fr)] gap-4 xl:gap-4 items-start">
        <aside>
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden sticky top-24 max-w-[280px]">
                <div class="p-3 text-white font-bold text-[10px] uppercase tracking-widest text-center bg-gradient-to-r from-sky-700 to-cyan-500">Novo Lancamento</div>
                <form class="p-3 space-y-2" @submit.prevent="salvarNovo()" novalidate>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" class="py-2 rounded font-bold text-[10px] uppercase transition" :class="formNovo.natureza === 'entrada' ? 'bg-emerald-500 text-white' : 'bg-slate-100 text-slate-500'" @click="definirNaturezaFormulario(formNovo, 'entrada')">Entrada</button>
                        <button type="button" class="py-2 rounded font-bold text-[10px] uppercase transition" :class="formNovo.natureza === 'saida' ? 'bg-rose-500 text-white' : 'bg-slate-100 text-slate-500'" @click="definirNaturezaFormulario(formNovo, 'saida')">Saida</button>
                    </div>

                    <div class="grid grid-cols-1 gap-2">
                        <div x-show="formNovo.natureza === 'entrada'" x-cloak>
                            <label class="text-[9px] font-black uppercase text-slate-400">Tipo</label>
                            <div class="flex items-center gap-2">
                                <select x-model="formNovo.tipo_categoria" class="w-full border rounded-lg px-2 py-1.5 text-xs bg-white">
                                    <template x-for="tipo in tiposEntrada" :key="`novo-tipo-entrada-${tipo.id}`">
                                        <option :value="tipo.nome" x-text="tipo.nome"></option>
                                    </template>
                                </select>
                                <button x-show="usuarioPerfil === 'admin'" x-cloak type="button" @click="abrirGerenciadorTiposEntrada()" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-sky-200 bg-sky-50 text-sm font-black text-sky-700 hover:bg-sky-100" title="Gerenciar tipos">+</button>
                            </div>
                        </div>
                    </div>

                    <div x-show="formNovo.natureza === 'saida'" x-cloak class="grid grid-cols-1 gap-2">
                        <div>
                            <label class="text-[9px] font-black uppercase text-slate-400">Setor</label>
                            <div class="flex items-center gap-2">
                                <select x-model="formNovo.setor_id" @change="atualizarCategoriaAoTrocarSetor(formNovo)" class="w-full border rounded-lg px-2 py-1.5 text-xs bg-white">
                                    <option value="">Selecione</option>
                                    <template x-for="setor in setoresSaida" :key="`novo-setor-${setor.id}`">
                                        <option :value="setor.id" x-text="setor.nome"></option>
                                    </template>
                                </select>
                                <button x-show="usuarioPerfil === 'admin'" x-cloak type="button" @click="abrirGerenciadorSetores()" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-sky-200 bg-sky-50 text-sm font-black text-sky-700 hover:bg-sky-100" title="Gerenciar setores">+</button>
                            </div>
                        </div>
                        <div>
                            <label class="text-[9px] font-black uppercase text-slate-400">Categoria</label>
                            <div class="flex items-center gap-2">
                                <select x-model="formNovo.categoria_saida_id" class="w-full border rounded-lg px-2 py-1.5 text-xs bg-white">
                                    <option value="">Selecione</option>
                                    <template x-for="categoria in categoriasFiltradasSaida(formNovo)" :key="`novo-categoria-${categoria.id}`">
                                        <option :value="categoria.id" x-text="categoria.nome"></option>
                                    </template>
                                </select>
                                <button x-show="usuarioPerfil === 'admin'" x-cloak type="button" @click="criarCategoriaRapida(formNovo)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-sky-200 bg-sky-50 text-sm font-black text-sky-700 hover:bg-sky-100" title="Nova categoria">+</button>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="text-[9px] font-black uppercase text-slate-400">Descricao</label>
                        <input type="text" x-model="formNovo.descricao" required class="w-full border rounded-lg px-2 py-1.5 text-xs">
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="text-[9px] font-black uppercase text-slate-400">Valor</label>
                            <input type="number" step="0.01" min="0.01" x-model="formNovo.valor" required class="w-full border rounded-lg px-2 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="text-[9px] font-black uppercase text-slate-400">Data</label>
                            <input type="date" x-model="formNovo.data_movimento" required class="w-full border rounded-lg px-2 py-1.5 text-[10px]">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="text-[9px] font-black uppercase text-slate-400">Forma</label>
                            <select x-model="formNovo.forma_pagamento" class="w-full border rounded-lg px-2 py-1.5 text-xs bg-white" @change="if (formNovo.forma_pagamento !== 'Credito') formNovo.parcelado = false">
                                <option>Pix</option>
                                <option>Dinheiro</option>
                                <option>Deposito</option>
                                <option>Debito</option>
                                <option>Credito</option>
                            </select>
                        </div>
                        <div class="flex flex-col justify-end">
                            <div class="flex items-center justify-center border rounded-lg py-1.5 bg-slate-50 h-[33px]">
                                <label class="flex items-center gap-1.5 text-[10px] font-bold text-slate-600 cursor-pointer">
                                    <input type="checkbox" x-model="formNovo.parcelado" :disabled="formNovo.forma_pagamento !== 'Credito' || formNovo.natureza !== 'entrada'" class="rounded text-sky-700">
                                    <span x-show="!formNovo.parcelado">Parcelado</span>
                                    <input x-show="formNovo.parcelado" type="number" min="2" max="24" x-model="formNovo.total_parcelas" class="w-8 border-b border-sky-300 bg-transparent text-center font-black text-sky-800 outline-none">
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="pt-1">
                        <button type="submit" :disabled="salvandoNovo" class="w-full bg-sky-700 text-white font-black py-2.5 rounded-xl text-[10px] uppercase tracking-widest hover:bg-sky-800 disabled:opacity-60 transition-all" x-text="salvandoNovo ? 'Processando...' : 'Salvar Movimento'"></button>
                    </div>
                    
                    <div class="min-h-[12px]">
                        <p x-show="mensagem" x-text="mensagem" class="text-[9px] text-center text-emerald-700 font-bold italic"></p>
                        <p x-show="erro" x-text="erro" class="text-[9px] text-center text-rose-700 font-bold italic"></p>
                    </div>
                </form>
            </div>
        </aside>

        <div class="min-w-0">
            <div class="space-y-4">
                <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200">
                    <div class="flex flex-wrap justify-between items-center gap-3">
                        <label class="text-xs font-bold uppercase text-slate-500">Data:</label>
                        <input type="date" x-model="dataFiltro" @change="alterarFiltroDataCaixa()" class="border rounded-lg px-3 py-2 font-semibold text-sky-700">
                    </div>
                </div>

                <div class="grid grid-cols-1 xl:grid-cols-[minmax(0,1fr)_124px] gap-2 items-start">
                    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                        <table class="w-full text-xs">
                            <thead class="bg-slate-50 text-slate-500 text-[9px] uppercase font-black border-b">
                                <tr>
                                    <th class="px-3 py-3 text-left w-24">Data</th>
                                    <th class="px-3 py-3 text-left w-20">Natureza</th>
                                    <th class="px-3 py-3 text-left w-56">Tipo</th>
                                    <th class="px-3 py-3 text-left">Descricao</th>
                                    <th class="px-3 py-3 text-left w-20">Forma</th>
                                    <th class="px-2 py-3 text-left w-24">Colaborador</th>
                                    <th class="px-3 py-3 text-right w-24">Valor</th>
                                    <th class="px-2 py-3 text-right w-20">Acoes</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="item in movimentos" :key="item.id">
                                    <tr class="hover:bg-slate-50 align-top">
                                        <td class="px-3 py-3 text-slate-700 whitespace-nowrap" x-text="item.data_movimento"></td>
                                        <td class="px-3 py-3 uppercase font-semibold whitespace-nowrap" :class="item.natureza === 'saida' ? 'text-rose-600' : 'text-emerald-700'" x-text="item.natureza"></td>
                                        <td class="px-3 py-3 text-slate-700 whitespace-nowrap">
                                            <div class="flex max-w-[190px] items-center gap-2 overflow-hidden">
                                                <span class="truncate" :title="tipoLancamento(item)" x-text="tipoLancamento(item)"></span>
                                                <span class="inline-flex max-w-[110px] items-center overflow-hidden rounded-full border px-2 py-1 text-[9px] font-black uppercase tracking-[0.14em] whitespace-nowrap text-ellipsis" :class="classesStatusFinanceiro(item)" :title="statusFinanceiro(item)" x-text="statusFinanceiroResumido(item)"></span>
                                            </div>
                                        </td>
                                        <td class="px-3 py-3 overflow-hidden text-ellipsis whitespace-nowrap" :class="classesDescricaoLancamento(item)" :title="descricaoLancamento(item)" x-text="descricaoLancamentoResumida(item)"></td>
                                        <td class="px-3 py-3 text-slate-700 whitespace-nowrap" x-text="item.forma_pagamento"></td>
                                        <td class="px-2 py-3 text-slate-700 whitespace-nowrap max-w-[118px] overflow-hidden text-ellipsis" :title="item.colaborador" x-text="item.colaborador"></td>
                                        <td class="px-3 py-3 text-right font-black whitespace-nowrap text-slate-900" x-text="moeda(parseFloat(item.valor))"></td>
                                        <td class="px-2 py-3 whitespace-nowrap">
                                            <div class="flex justify-end gap-1 whitespace-nowrap">
                                                <button type="button" @click="prepararEdicao(item)" class="inline-flex h-7 w-7 items-center justify-center rounded-full border border-sky-200 bg-sky-50 text-sky-700 transition hover:bg-sky-100 hover:border-sky-300" title="Editar lancamento" aria-label="Editar lancamento">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-3.5 w-3.5">
                                                        <path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zm14.71-9.04a1.003 1.003 0 0 0 0-1.42l-2.5-2.5a1.003 1.003 0 0 0-1.42 0l-1.96 1.96 3.75 3.75 2.13-1.79z"/>
                                                    </svg>
                                                </button>
                                                <button type="button" @click="prepararExclusao(item)" class="inline-flex h-7 w-7 items-center justify-center rounded-full border border-rose-200 bg-rose-50 text-rose-700 transition hover:bg-rose-100 hover:border-rose-300" title="Excluir lancamento" aria-label="Excluir lancamento">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-3.5 w-3.5">
                                                        <path d="M6 7h12l-1 14H7L6 7zm3-3h6l1 2H8l1-2z"/>
                                                    </svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="movimentos.length === 0">
                                    <td colspan="8" class="px-3 py-8 text-center text-slate-400">Sem lancamentos para esta data.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white shadow-lg overflow-hidden self-start xl:sticky xl:top-24 min-w-[124px]">
                        <div class="border-b border-slate-200 bg-slate-50 px-2.5 py-2">
                            <div class="grid grid-cols-2 gap-2">
                                <label class="flex flex-col items-center gap-1 text-center text-[9px] font-bold text-slate-600 cursor-pointer leading-tight">
                                    <input type="checkbox" x-model="incluirCartaoCreditoNoSaldoDiario" @change="salvarPreferenciasSaldoDiario()" class="rounded text-sky-700">
                                    <span>Cartao de Credito</span>
                                </label>
                                <label class="flex flex-col items-center gap-1 text-center text-[9px] font-bold text-slate-600 cursor-pointer leading-tight">
                                    <input type="checkbox" x-model="incluirBaixaCreditoNoSaldoDiario" @change="salvarPreferenciasSaldoDiario()" class="rounded text-sky-700">
                                    <span>Baixa Credito</span>
                                </label>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 divide-y divide-slate-200">
                            <div class="px-2 py-3 bg-sky-50/80">
                                <p class="text-[8px] uppercase font-black tracking-[0.18em] text-sky-600">Entrada</p>
                                <p class="mt-1.5 text-[1.05rem] font-black text-sky-900 leading-none whitespace-nowrap" x-text="moeda(totalEntradasDiarias())"></p>
                            </div>
                            <div class="px-2 py-3 bg-rose-50/80">
                                <p class="text-[8px] uppercase font-black tracking-[0.18em] text-rose-500">Saida</p>
                                <p class="mt-1.5 text-[1.05rem] font-black text-rose-700 leading-none whitespace-nowrap" x-text="moeda(resumo.saidas)"></p>
                            </div>
                            <div class="px-2 py-3 bg-gradient-to-r from-sky-700 to-cyan-500 text-white">
                                <p class="text-[8px] uppercase font-black tracking-[0.18em] opacity-90">Saldo Diario</p>
                                <p class="mt-1.5 text-[1.05rem] font-black leading-none whitespace-nowrap" x-text="moeda(totalSaldoDiario())"></p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <div class="rounded-[28px] border border-slate-200 bg-white shadow-xl overflow-hidden">
        <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,1.45fr)] gap-0 items-stretch">
            <div class="bg-gradient-to-r from-sky-900 via-sky-800 to-cyan-600 px-3 py-3 lg:px-4 lg:py-3 text-white flex flex-col justify-center">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="inline-flex items-center rounded-full border px-4 py-1.5 text-[11px] font-black uppercase tracking-[0.18em]" :class="statusCaixaClasses()" x-text="statusCaixaLabel()"></span>
                    <span class="text-sm font-semibold text-white/90" x-text="turnoSelecionadoLabel()"></span>
                    <template x-if="usuarioPerfil === 'admin'">
                        <select x-model="filtroOperacaoCaixa.turno_codigo" @change="alterarTurnoCaixaSelecionado()" class="rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-[11px] font-bold text-white outline-none">
                            <template x-for="turno in turnosCaixa" :key="`caixa-turno-${turno.codigo}`">
                                <option :value="turno.codigo" class="text-slate-900" x-text="turno.nome"></option>
                            </template>
                        </select>
                    </template>
                </div>
                <div class="mt-3 flex flex-wrap gap-1.5 lg:gap-2">
                    <button type="button" @click="if (podeAbrirCaixa()) abrirModalAberturaCaixa()" :disabled="!podeAbrirCaixa()" class="min-w-[110px] rounded-2xl bg-white px-4 py-3 text-[10px] font-black uppercase leading-tight tracking-[0.18em] text-slate-900 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40">
                        Abrir Caixa
                    </button>
                    <button type="button" @click="if (podeDepositarCaixa()) abrirModalDepositoCaixa()" :disabled="!podeDepositarCaixa()" class="min-w-[110px] rounded-2xl bg-amber-400 px-4 py-3 text-[10px] font-black uppercase leading-tight tracking-[0.18em] text-slate-950 hover:bg-amber-300 disabled:cursor-not-allowed disabled:opacity-40">
                        Fazer Deposito
                    </button>
                    <button type="button" @click="if (podeFecharCaixa()) abrirModalFecharCaixa()" :disabled="!podeFecharCaixa()" class="min-w-[110px] rounded-2xl bg-rose-500 px-4 py-3 text-[10px] font-black uppercase leading-tight tracking-[0.18em] text-white hover:bg-rose-600 disabled:cursor-not-allowed disabled:opacity-40">
                        Fechar Caixa
                    </button>
                    <button type="button" @click="if (podeReabrirCaixa()) reabrirCaixa()" :disabled="!podeReabrirCaixa()" class="min-w-[110px] rounded-2xl bg-slate-900 px-4 py-3 text-[10px] font-black uppercase leading-tight tracking-[0.18em] text-white hover:bg-slate-700 disabled:cursor-not-allowed disabled:opacity-40">
                        Reabrir Correcao
                    </button>
                    <button type="button" @click="abrirModalSaldoEspecie()" class="min-w-[118px] rounded-2xl border border-white/20 bg-white/10 px-4 py-3 text-center text-[10px] font-black uppercase leading-tight tracking-[0.18em] text-white hover:bg-white/20">
                        Ver Saldo em Especie
                    </button>
                </div>
            </div>

            <div class="bg-slate-950 px-3 py-3 lg:px-4 lg:py-3 text-white">
                <div class="grid grid-cols-2 md:grid-cols-5 gap-2">
                    <div class="rounded-2xl border border-white/10 bg-white/5 px-3 py-3">
                        <p class="text-[10px] uppercase font-black tracking-[0.18em] text-cyan-200">Dinheiro</p>
                        <p class="mt-2 text-[1.1rem] lg:text-[1.15rem] font-black leading-tight whitespace-nowrap" x-text="moeda(resumo.detalhado.dinheiro || 0)"></p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 px-3 py-3">
                        <p class="text-[10px] uppercase font-black tracking-[0.18em] text-cyan-200">Pix</p>
                        <p class="mt-2 text-[1.1rem] lg:text-[1.15rem] font-black leading-tight whitespace-nowrap" x-text="moeda(resumo.detalhado.pix || 0)"></p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 px-3 py-3">
                        <p class="text-[10px] uppercase font-black tracking-[0.18em] text-cyan-200">Cartao Debito</p>
                        <p class="mt-2 text-[1.1rem] lg:text-[1.15rem] font-black leading-tight whitespace-nowrap" x-text="moeda(resumo.detalhado.debito || 0)"></p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 px-3 py-3">
                        <p class="text-[10px] uppercase font-black tracking-[0.18em] text-cyan-200">Cartao Credito</p>
                        <p class="mt-2 text-[1.1rem] lg:text-[1.15rem] font-black leading-tight whitespace-nowrap" x-text="moeda(resumo.detalhado.credito || 0)"></p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 px-3 py-3">
                        <p class="text-[10px] uppercase font-black tracking-[0.18em] text-cyan-200">Baixa Credito</p>
                        <p class="mt-2 text-[1.1rem] lg:text-[1.15rem] font-black leading-tight whitespace-nowrap" x-text="moeda(resumo.detalhado.baixa_credito || 0)"></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div x-show="modalEdicaoAberto" x-cloak x-transition.opacity class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4" @keydown.escape.window="cancelarEdicao()">
        <div class="absolute inset-0" @click="cancelarEdicao()"></div>
        <div class="relative w-full max-w-xl rounded-3xl border border-slate-200 bg-white shadow-2xl overflow-hidden">
            <div class="bg-gradient-to-r from-sky-800 to-cyan-500 px-5 py-3 text-white">
                <p class="text-[11px] uppercase tracking-[0.24em] font-black text-cyan-100">Edicao Rapida</p>
                <h3 class="mt-1 text-xl font-black tracking-tight">Atualizar Lancamento</h3>
            </div>
            <form class="p-4 space-y-2.5" @submit.prevent="salvarEdicao()" novalidate>
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-700">
                    Ajuste os dados e confirme a atualizacao deste lancamento.
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" class="py-2 rounded font-bold text-xs" :class="formEdicao.natureza === 'entrada' ? 'bg-emerald-500 text-white' : 'bg-slate-100 text-slate-500'" @click="definirNaturezaFormulario(formEdicao, 'entrada')">Entrada</button>
                    <button type="button" class="py-2 rounded font-bold text-xs" :class="formEdicao.natureza === 'saida' ? 'bg-rose-500 text-white' : 'bg-slate-100 text-slate-500'" @click="definirNaturezaFormulario(formEdicao, 'saida')">Saida</button>
                </div>
                <div x-show="formEdicao.natureza === 'entrada'" x-cloak>
                    <label class="text-[10px] font-black uppercase text-slate-500">Tipo</label>
                    <div class="flex items-center gap-2">
                        <select x-model="formEdicao.tipo_categoria" class="w-full border rounded-lg px-3 py-2 text-sm">
                            <template x-for="tipo in tiposEntrada" :key="`edicao-tipo-entrada-${tipo.id}`">
                                <option :value="tipo.nome" x-text="tipo.nome"></option>
                            </template>
                        </select>
                        <button x-show="usuarioPerfil === 'admin'" x-cloak type="button" @click="abrirGerenciadorTiposEntrada()" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-sky-200 bg-sky-50 text-base font-black text-sky-700 hover:bg-sky-100" title="Gerenciar tipos">+</button>
                    </div>
                </div>
                <div x-show="formEdicao.natureza === 'saida'" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-500">Setor</label>
                        <div class="flex items-center gap-2">
                            <select x-model="formEdicao.setor_id" @change="atualizarCategoriaAoTrocarSetor(formEdicao)" class="w-full border rounded-lg px-3 py-2 text-sm bg-white">
                                <option value="">Selecione</option>
                                <template x-for="setor in setoresSaida" :key="`edicao-setor-${setor.id}`">
                                    <option :value="setor.id" x-text="setor.nome"></option>
                                </template>
                            </select>
                            <button x-show="usuarioPerfil === 'admin'" x-cloak type="button" @click="abrirGerenciadorSetores()" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-sky-200 bg-sky-50 text-base font-black text-sky-700 hover:bg-sky-100" title="Gerenciar setores">+</button>
                        </div>
                    </div>
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-500">Categoria</label>
                        <div class="flex items-center gap-2">
                            <select x-model="formEdicao.categoria_saida_id" class="w-full border rounded-lg px-3 py-2 text-sm bg-white">
                                <option value="">Selecione</option>
                                <template x-for="categoria in categoriasFiltradasSaida(formEdicao)" :key="`edicao-categoria-${categoria.id}`">
                                    <option :value="categoria.id" x-text="categoria.nome"></option>
                                </template>
                            </select>
                            <button x-show="usuarioPerfil === 'admin'" x-cloak type="button" @click="criarCategoriaRapida(formEdicao)" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-sky-200 bg-sky-50 text-base font-black text-sky-700 hover:bg-sky-100" title="Nova categoria">+</button>
                        </div>
                    </div>
                </div>
                <div>
                    <label class="text-[10px] font-black uppercase text-slate-500">Descricao</label>
                    <input type="text" x-model="formEdicao.descricao" required class="w-full border rounded-lg px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-500">Valor</label>
                        <input type="number" step="0.01" min="0.01" x-model="formEdicao.valor" required class="w-full border rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-500">Data</label>
                        <input type="date" x-model="formEdicao.data_movimento" required class="w-full border rounded-lg px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-500">Forma</label>
                        <select x-model="formEdicao.forma_pagamento" class="w-full border rounded-lg px-3 py-2 text-sm" @change="if (formEdicao.forma_pagamento !== 'Credito') formEdicao.parcelado = false">
                            <option>Pix</option>
                            <option>Dinheiro</option>
                            <option>Deposito</option>
                            <option>Debito</option>
                            <option>Credito</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-500">Colaborador</label>
                        <input type="text" :value="usuarioNome" disabled class="w-full border rounded-lg px-3 py-2 text-sm bg-slate-100 text-slate-600">
                    </div>
                </div>
                <div class="rounded-lg border px-3 py-2 bg-slate-50">
                    <label class="flex items-center gap-2 text-xs font-semibold">
                        <input type="checkbox" x-model="formEdicao.parcelado" :disabled="formEdicao.forma_pagamento !== 'Credito' || formEdicao.natureza !== 'entrada'">
                        Parcelado (somente credito)
                    </label>
                    <div x-show="formEdicao.parcelado" x-cloak class="mt-2">
                        <label class="text-[10px] font-black uppercase text-slate-500">Total de parcelas</label>
                        <input type="number" min="2" max="24" x-model="formEdicao.total_parcelas" class="w-full border rounded-lg px-3 py-2 text-sm">
                    </div>
                </div>
                <p x-show="erro" x-text="erro" class="text-sm text-center text-rose-700 font-semibold"></p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                    <button type="button" @click="salvarEdicao()" :disabled="salvandoEdicao" class="w-full bg-sky-700 text-white font-black py-2.5 rounded-xl text-[11px] uppercase tracking-wide hover:bg-sky-800 disabled:opacity-60 disabled:cursor-not-allowed" x-text="salvandoEdicao ? 'Atualizando...' : 'Atualizar Movimento'"></button>
                    <button type="button" @click="cancelarEdicao()" class="w-full bg-slate-100 text-slate-700 font-black py-2.5 rounded-xl text-[11px] uppercase tracking-wide hover:bg-slate-200">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="modalSetoresAberto" x-cloak x-transition.opacity class="fixed inset-0 z-[71] flex items-center justify-center bg-slate-950/50 p-4" @keydown.escape.window="fecharGerenciadorSetores()">
        <div class="absolute inset-0" @click="fecharGerenciadorSetores()"></div>
        <div class="relative w-full max-w-2xl rounded-3xl border border-slate-200 bg-white shadow-2xl overflow-hidden">
            <div class="bg-gradient-to-r from-sky-800 to-cyan-500 px-6 py-4 text-white">
                <p class="text-[11px] uppercase tracking-[0.24em] font-black text-cyan-100">Gerenciador</p>
                <h3 class="mt-1 text-2xl font-black tracking-tight">Setores</h3>
            </div>
            <div class="p-6 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_160px] gap-3">
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-500">Novo setor</label>
                        <input type="text" x-model="novoSetorNome" @keydown.enter.prevent="criarSetorRapido()" class="w-full border rounded p-3" placeholder="Nome do setor">
                    </div>
                    <div class="flex items-end">
                        <button type="button" @click="criarSetorRapido()" :disabled="salvandoSetor" class="w-full rounded-xl bg-sky-700 px-4 py-3 text-[11px] font-black uppercase tracking-[0.18em] text-white hover:bg-sky-800 disabled:opacity-60" x-text="salvandoSetor ? 'Salvando...' : 'Criar Setor'"></button>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 overflow-hidden">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-slate-500 text-[10px] uppercase font-black">
                            <tr>
                                <th class="px-4 py-3 text-left">Setor</th>
                                <th class="px-4 py-3 text-right w-40">Acoes</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="setor in setoresSaida" :key="`ger-setor-${setor.id}`">
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3 font-semibold text-slate-700" x-text="setor.nome"></td>
                                    <td class="px-4 py-3">
                                        <div class="flex justify-end gap-2">
                                            <button type="button" @click="editarSetorRapido(setor)" class="inline-flex items-center rounded-lg border border-sky-200 bg-sky-50 px-3 py-1.5 text-[10px] font-black uppercase tracking-[0.14em] text-sky-700 hover:bg-sky-100">Editar</button>
                                            <button type="button" @click="excluirSetorRapido(setor)" class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-[10px] font-black uppercase tracking-[0.14em] text-rose-700 hover:bg-rose-100">Excluir</button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="setoresSaida.length === 0">
                                <td colspan="2" class="px-4 py-8 text-center text-slate-400">Nenhum setor cadastrado.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <p x-show="erro" x-text="erro" class="text-sm text-center text-rose-700 font-semibold"></p>
                <p x-show="mensagem" x-text="mensagem" class="text-sm text-center text-emerald-700 font-semibold"></p>

                <div class="flex justify-end">
                    <button type="button" @click="fecharGerenciadorSetores()" class="rounded-xl bg-slate-100 px-4 py-3 text-[11px] font-black uppercase tracking-[0.18em] text-slate-700 hover:bg-slate-200">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <div x-show="modalTiposEntradaAberto" x-cloak x-transition.opacity class="fixed inset-0 z-[71] flex items-center justify-center bg-slate-950/50 p-4" @keydown.escape.window="fecharGerenciadorTiposEntrada()">
        <div class="absolute inset-0" @click="fecharGerenciadorTiposEntrada()"></div>
        <div class="relative w-full max-w-xl rounded-3xl border border-slate-200 bg-white shadow-2xl overflow-hidden">
            <div class="bg-gradient-to-r from-sky-800 to-cyan-500 px-5 py-3 text-white">
                <p class="text-[11px] uppercase tracking-[0.24em] font-black text-cyan-100">Gerenciador</p>
                <h3 class="mt-1 text-xl font-black tracking-tight">Tipos de Entrada</h3>
            </div>
            <div class="p-4 space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_135px] gap-2">
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-500">Novo tipo</label>
                        <input type="text" x-model="novoTipoEntradaNome" @keydown.enter.prevent="criarTipoEntradaRapido()" class="w-full border rounded-lg px-3 py-2 text-sm" placeholder="Nome do tipo">
                    </div>
                    <div class="flex items-end">
                        <button type="button" @click="criarTipoEntradaRapido()" :disabled="salvandoTipoEntrada" class="w-full rounded-xl bg-sky-700 px-4 py-2.5 text-[10px] font-black uppercase tracking-[0.16em] text-white hover:bg-sky-800 disabled:opacity-60" x-text="salvandoTipoEntrada ? 'Salvando...' : 'Criar Tipo'"></button>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 overflow-hidden">
                    <div class="max-h-[340px] overflow-y-auto">
                    <table class="w-full text-xs">
                        <thead class="sticky top-0 z-10 bg-slate-50 text-slate-500 text-[10px] uppercase font-black">
                            <tr>
                                <th class="px-4 py-3 text-left">Tipo</th>
                                <th class="px-4 py-3 text-right w-40">Acoes</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="tipo in tiposEntrada" :key="`ger-tipo-entrada-${tipo.id}`">
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-2.5 font-semibold text-slate-700">
                                        <span x-text="tipo.nome"></span>
                                    </td>
                                    <td class="px-4 py-2.5">
                                        <div class="flex justify-end gap-2">
                                            <button type="button" @click="editarTipoEntradaRapido(tipo)" class="inline-flex items-center rounded-lg border border-sky-200 bg-sky-50 px-3 py-1.5 text-[10px] font-black uppercase tracking-[0.14em] text-sky-700 hover:bg-sky-100">Editar</button>
                                            <button type="button" @click="excluirTipoEntradaRapido(tipo)" class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-[10px] font-black uppercase tracking-[0.14em] text-rose-700 hover:bg-rose-100">Excluir</button>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="tiposEntrada.length === 0">
                                <td colspan="2" class="px-4 py-8 text-center text-slate-400">Nenhum tipo cadastrado.</td>
                            </tr>
                        </tbody>
                    </table>
                    </div>
                </div>

                <p x-show="erro" x-text="erro" class="text-sm text-center text-rose-700 font-semibold"></p>
                <p x-show="mensagem" x-text="mensagem" class="text-sm text-center text-emerald-700 font-semibold"></p>

                <div class="flex justify-end">
                    <button type="button" @click="fecharGerenciadorTiposEntrada()" class="rounded-xl bg-slate-100 px-4 py-2.5 text-[10px] font-black uppercase tracking-[0.16em] text-slate-700 hover:bg-slate-200">Fechar</button>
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
                <div class="rounded-xl border px-4 py-3 text-sm font-semibold" :class="destaquePromptCaixa ? 'border-amber-200 bg-amber-50 text-amber-700' : 'border-slate-200 bg-slate-50 text-slate-600'">
                    <span x-show="destaquePromptCaixa">Nao existe caixa aberto para o turno atual. Deseja abrir agora?</span>
                    <span x-show="!destaquePromptCaixa">O caixa usa automaticamente o saldo fisico confirmado no fechamento anterior.</span>
                </div>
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
                        <template x-for="colaborador in colaboradoresDeposito" :key="`deposito-mov-${colaborador}`">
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
                    <button type="button" @click="fecharModalFecharCaixa()" class="w-full rounded-[16px] bg-white py-2.5 text-slate-700 font-black uppercase tracking-wide border border-slate-200 hover:bg-slate-100">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="modalSaldoEspecieAberto" x-cloak x-transition.opacity class="fixed inset-0 z-[75] flex items-center justify-center bg-slate-950/50 p-4" @keydown.escape.window="fecharModalSaldoEspecie()">
        <div class="absolute inset-0" @click="fecharModalSaldoEspecie()"></div>
        <div class="relative w-full max-w-md rounded-3xl border border-slate-200 bg-white shadow-2xl overflow-hidden">
            <div class="bg-gradient-to-r from-sky-800 to-cyan-500 px-6 py-4 text-white">
                <p class="text-[11px] uppercase tracking-[0.24em] font-black text-cyan-100">Saldo em Especie</p>
                <h3 class="mt-1 text-2xl font-black tracking-tight">Saldo Atual do Caixa</h3>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-2 gap-3">
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                        <p class="text-[10px] font-black uppercase tracking-[0.18em] text-slate-500">Abertura</p>
                        <p class="mt-2 text-2xl font-black text-slate-900" x-text="moeda(caixaStatus.resumo.valor_abertura || 0)"></p>
                    </div>
                    <div class="rounded-2xl border border-emerald-100 bg-emerald-50 px-4 py-4">
                        <p class="text-[10px] font-black uppercase tracking-[0.18em] text-emerald-600">Entradas</p>
                        <p class="mt-2 text-2xl font-black text-emerald-700" x-text="moeda(caixaStatus.resumo.entradas_dinheiro || 0)"></p>
                    </div>
                    <div class="rounded-2xl border border-rose-100 bg-rose-50 px-4 py-4">
                        <p class="text-[10px] font-black uppercase tracking-[0.18em] text-rose-500">Saidas</p>
                        <p class="mt-2 text-2xl font-black text-rose-700" x-text="moeda(caixaStatus.resumo.saidas_dinheiro || 0)"></p>
                    </div>
                    <div class="rounded-2xl border border-sky-100 bg-sky-50 px-4 py-4">
                        <p class="text-[10px] font-black uppercase tracking-[0.18em] text-sky-500">Saldo em Dinheiro</p>
                        <p class="mt-2 text-2xl font-black text-sky-900" x-text="moeda(caixaStatus.resumo.saldo_esperado || 0)"></p>
                    </div>
                </div>
                <div class="mt-5">
                    <button type="button" @click="fecharModalSaldoEspecie()" class="w-full rounded-2xl bg-slate-100 py-3 text-xs font-black uppercase tracking-[0.18em] text-slate-700 hover:bg-slate-200">
                        Fechar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div x-show="modalExclusaoAberto" x-cloak x-transition.opacity class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/50 p-4" @keydown.escape.window="cancelarExclusao()">
        <div class="absolute inset-0" @click="cancelarExclusao()"></div>
        <div class="relative w-full max-w-lg rounded-3xl border border-slate-200 bg-white shadow-2xl overflow-hidden">
            <div class="bg-gradient-to-r from-rose-700 to-rose-500 px-6 py-4 text-white">
                <p class="text-[11px] uppercase tracking-[0.24em] font-black text-rose-100">Confirmacao</p>
                <h3 class="mt-1 text-2xl font-black tracking-tight">Excluir Lancamento</h3>
            </div>
            <div class="p-6 space-y-4">
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700" x-text="mensagemExclusao()"></div>
                <div x-show="itemExclusao" class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 space-y-1">
                    <p><span class="font-black uppercase text-[10px] tracking-[0.16em] text-slate-500">Descricao</span></p>
                    <p class="font-semibold" x-text="itemExclusao ? itemExclusao.descricao : ''"></p>
                    <div class="flex items-center justify-between gap-4 pt-2 text-xs font-semibold text-slate-500">
                        <span x-text="itemExclusao ? itemExclusao.data_movimento : ''"></span>
                        <span x-text="itemExclusao ? moeda(itemExclusao.valor) : ''"></span>
                    </div>
                </div>
                <p x-show="erro" x-text="erro" class="text-sm text-center text-rose-700 font-semibold"></p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                    <button type="button" @click="excluirConfirmado()" :disabled="excluindo" class="w-full bg-rose-600 text-white font-black py-3 rounded-xl uppercase tracking-wide hover:bg-rose-700 disabled:opacity-60 disabled:cursor-not-allowed" x-text="excluindo ? 'Excluindo...' : 'Confirmar Exclusao'"></button>
                    <button type="button" @click="cancelarExclusao()" class="w-full bg-slate-100 text-slate-700 font-black py-3 rounded-xl uppercase tracking-wide hover:bg-slate-200">Cancelar</button>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
