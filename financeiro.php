<?php
declare(strict_types=1);
$appRoot = is_dir(__DIR__ . '/libs') ? __DIR__ : dirname(__DIR__);
require_once $appRoot . '/libs/PageAuth.php';
require_once $appRoot . '/config/config.php';

$currentUser = requirePageLogin(true);
$activeTab = 'financeiro';
$pageTitle = 'Gerenciamento Financeiro | ' . APP_NAME;
require __DIR__ . '/partials/header.php';
?>

<section x-data="appFinanceiro()" x-init="init()" class="space-y-6">
    <div class="rounded-[30px] border border-slate-200 bg-white shadow-xl overflow-hidden">
        <div class="bg-[radial-gradient(circle_at_top_left,_rgba(56,189,248,0.22),_transparent_35%),linear-gradient(125deg,_#082f49,_#0f766e,_#164e63)] px-5 py-4 text-white md:px-6">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-col gap-2">
                    <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                        <button type="button" @click="abaPainel = 'saidas'" :class="abaPainel === 'saidas' ? 'bg-white text-slate-900 shadow-lg' : 'bg-white/10 text-white border border-white/20'" class="rounded-2xl px-4 py-3 text-left text-sm font-black uppercase tracking-[0.16em] transition hover:bg-white/20">
                            Saidas Administrativas
                        </button>
                        <button type="button" @click="abaPainel = 'relatorios'" :class="abaPainel === 'relatorios' ? 'bg-white text-slate-900 shadow-lg' : 'bg-white/10 text-white border border-white/20'" class="rounded-2xl px-4 py-3 text-left text-sm font-black uppercase tracking-[0.16em] transition hover:bg-white/20">
                            Relatorios / Filtros
                        </button>
                    </div>
                    <p x-show="abaPainel === 'saidas'" class="text-[11px] font-black uppercase tracking-[0.18em] text-cyan-100">Setor fixo: Administracao</p>
                </div>
                <div x-show="abaPainel === 'saidas'" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <input type="month" x-model="filtroMes" @change="carregar()" class="w-full rounded-2xl border border-white/20 bg-white px-4 py-3 text-sm font-semibold text-slate-900 shadow-sm sm:w-[210px]">
                    <button type="button" @click="carregar()" class="rounded-2xl bg-white px-4 py-3 text-[11px] font-black uppercase tracking-[0.18em] text-slate-900 hover:bg-slate-100">
                        Atualizar
                    </button>
                </div>
            </div>
        </div>

        <div class="p-4 md:p-6">
            <div x-show="abaPainel === 'saidas'" class="grid grid-cols-1 xl:grid-cols-12 gap-4 xl:gap-5 items-start">
                <aside class="xl:col-span-3 2xl:col-span-2">
                    <div class="bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden sticky top-24 max-w-[300px]">
                        <div class="p-3 text-white font-bold text-[10px] uppercase tracking-widest text-center bg-gradient-to-r from-sky-700 to-cyan-500">Saidas Administrativas</div>
                        <div x-show="!setorAdministracao" x-cloak class="m-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-amber-900">
                            <p class="text-[10px] font-black uppercase tracking-[0.18em] text-amber-600">Estrutura base</p>
                            <p class="mt-2 text-xs font-semibold">A categoria principal Administracao ainda nao existe.</p>
                            <button type="button" @click="criarEstruturaAdministracao()" :disabled="salvandoEstruturaAdministracao" class="mt-3 w-full rounded-xl bg-amber-500 px-4 py-2.5 text-[10px] font-black uppercase tracking-[0.18em] text-slate-950 hover:bg-amber-400 disabled:opacity-60" x-text="salvandoEstruturaAdministracao ? 'Criando...' : 'Criar Estrutura Base'"></button>
                        </div>

                        <form x-show="setorAdministracao" x-cloak class="p-3 space-y-2" @submit.prevent="salvarNovo()">
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="text-[9px] font-black uppercase text-slate-400">Data</label>
                                    <input type="date" x-model="formNovo.data_movimento" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[10px] font-semibold text-slate-700">
                                </div>
                                <div>
                                    <label class="text-[9px] font-black uppercase text-slate-400">Forma</label>
                                    <select x-model="formNovo.forma_pagamento" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs font-semibold text-slate-700">
                                        <option>Pix</option>
                                        <option>Dinheiro</option>
                                        <option>Deposito</option>
                                        <option>Debito</option>
                                        <option>Credito</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label class="text-[9px] font-black uppercase text-slate-400">Categoria</label>
                                <div class="mt-1 flex items-center gap-2">
                                    <select x-model="formNovo.categoria_saida_id" @change="aoTrocarCategoria(formNovo)" class="w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs font-semibold text-slate-700">
                                        <option value="">Selecione</option>
                                        <template x-for="categoria in categoriasAdministrativas()" :key="`fin-cat-${categoria.id}`">
                                            <option :value="categoria.id" x-text="categoria.nome"></option>
                                        </template>
                                    </select>
                                    <button type="button" @click="abrirGerenciadorCategorias()" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-sky-200 bg-sky-50 text-sm font-black text-sky-700 hover:bg-sky-100" title="Gerenciar categorias">+</button>
                                </div>
                            </div>

                            <div>
                                <label class="text-[9px] font-black uppercase text-slate-400">Subcategoria</label>
                                <div class="mt-1 flex items-center gap-2">
                                    <select x-model="formNovo.subcategoria_financeira_id" class="w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs font-semibold text-slate-700">
                                        <option value="">Selecione</option>
                                        <template x-for="subcategoria in subcategoriasDaCategoria(formNovo.categoria_saida_id)" :key="`fin-subcat-${subcategoria.id}`">
                                            <option :value="subcategoria.id" x-text="subcategoria.nome"></option>
                                        </template>
                                    </select>
                                    <button type="button" @click="abrirGerenciadorSubcategorias()" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-sky-200 bg-sky-50 text-sm font-black text-sky-700 hover:bg-sky-100" title="Gerenciar subcategorias">+</button>
                                </div>
                            </div>

                            <div>
                                <label class="text-[9px] font-black uppercase text-slate-400">Descricao</label>
                                <input type="text" x-model="formNovo.descricao" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs font-semibold text-slate-700" placeholder="Ex.: Folha de pagamento">
                            </div>

                            <div>
                                <label class="text-[9px] font-black uppercase text-slate-400">Observacao</label>
                                <input type="text" x-model="formNovo.observacao" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs font-semibold text-slate-700" placeholder="Opcional">
                            </div>

                            <div>
                                <label class="text-[9px] font-black uppercase text-slate-400">Valor</label>
                                <input type="number" min="0.01" step="0.01" x-model="formNovo.valor" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs font-semibold text-slate-700">
                            </div>

                            <div class="grid grid-cols-1 gap-2 pt-1">
                                <button type="submit" :disabled="salvandoNovo" class="w-full rounded-xl bg-sky-700 py-2.5 text-[10px] font-black uppercase tracking-[0.18em] text-white hover:bg-sky-800 disabled:opacity-60" x-text="salvandoNovo ? 'Salvando...' : 'Salvar Saida'"></button>
                                <button type="button" @click="resetNovoFormulario()" class="w-full rounded-xl bg-slate-100 py-2.5 text-[10px] font-black uppercase tracking-[0.18em] text-slate-700 hover:bg-slate-200">Limpar</button>
                            </div>
                        </form>
                    </div>
                </aside>

                <div class="xl:col-span-9 2xl:col-span-10 space-y-4">
                    <div class="rounded-3xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                        <div class="border-b border-slate-200 bg-slate-50 px-5 py-4">
                            <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                                <div>
                                    <h3 class="text-sm font-black uppercase tracking-[0.18em] text-slate-700">Lancamentos do Periodo</h3>
                                    <p class="text-xs font-semibold text-slate-400">Saidas administrativas registradas no mes selecionado</p>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" @click="imprimirPainelFinanceiro()" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-[11px] font-black uppercase tracking-[0.18em] text-slate-700 hover:bg-slate-100">
                                        Imprimir
                                    </button>
                                    <button type="button" @click="exportarPainelFinanceiro()" class="rounded-xl bg-slate-900 px-4 py-2 text-[11px] font-black uppercase tracking-[0.18em] text-white hover:bg-slate-700">
                                        Exportar
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead class="bg-white text-[10px] font-black uppercase tracking-[0.16em] text-slate-400">
                                    <tr>
                                        <th class="w-[110px] px-4 py-3 text-left">Data</th>
                                        <th class="px-4 py-3 text-left">Classificacao</th>
                                        <th class="px-4 py-3 text-left">Detalhes</th>
                                        <th class="w-[220px] px-4 py-3 text-left">Responsavel</th>
                                        <th class="w-[120px] px-4 py-3 text-right">Valor</th>
                                        <th class="w-[96px] px-4 py-3 text-right">Acoes</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template x-for="item in movimentos" :key="item.id">
                                        <tr class="hover:bg-slate-50">
                                            <td class="px-4 py-3 align-top font-semibold text-slate-700 whitespace-nowrap" x-text="item.data_movimento"></td>
                                            <td class="px-4 py-3 align-top">
                                                <p class="font-semibold text-slate-800 break-words whitespace-normal" x-text="item.categoria_saida_nome || '-'"></p>
                                                <p class="mt-1 text-xs font-semibold text-slate-500 break-words whitespace-normal" x-text="item.subcategoria_financeira_nome || 'Sem subcategoria'"></p>
                                            </td>
                                            <td class="px-4 py-3 align-top">
                                                <p class="font-semibold text-slate-700 break-words whitespace-normal" x-text="item.descricao"></p>
                                                <p class="mt-1 text-xs text-slate-500 break-words whitespace-normal" x-show="item.observacao" x-text="item.observacao"></p>
                                            </td>
                                            <td class="px-4 py-3 align-top">
                                                <p class="font-semibold text-slate-700 break-words whitespace-normal" x-text="item.colaborador || '-'"></p>
                                                <p class="mt-1 text-xs font-semibold uppercase tracking-[0.14em] text-slate-400" x-text="item.forma_pagamento"></p>
                                            </td>
                                            <td class="px-4 py-3 align-top text-right font-black text-rose-700 whitespace-nowrap" x-text="moeda(item.valor)"></td>
                                            <td class="px-4 py-3 align-top">
                                                <div class="flex justify-end gap-2">
                                                    <button type="button" @click="prepararEdicao(item)" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-sky-200 bg-sky-50 text-sky-700 hover:bg-sky-100" title="Editar">
                                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4">
                                                            <path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zm14.71-9.04a1.003 1.003 0 0 0 0-1.42l-2.5-2.5a1.003 1.003 0 0 0-1.42 0l-1.96 1.96 3.75 3.75 2.13-1.79z"/>
                                                        </svg>
                                                    </button>
                                                    <button type="button" @click="prepararExclusao(item)" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100" title="Excluir">
                                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4">
                                                            <path d="M6 7h12l-1 14H7L6 7zm3-3h6l1 2H8l1-2z"/>
                                                        </svg>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                    <tr x-show="movimentos.length === 0">
                                        <td colspan="6" class="px-4 py-10 text-center text-slate-400">Nenhum lancamento administrativo encontrado neste periodo.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <p x-show="mensagem" x-text="mensagem" class="text-sm font-semibold text-emerald-700"></p>
                    <p x-show="erro" x-text="erro" class="text-sm font-semibold text-rose-700"></p>
                </div>
            </div>

            <div x-show="abaPainel === 'relatorios'" x-cloak class="space-y-4">
                <div class="rounded-3xl border border-slate-200 bg-slate-50/80 p-4 shadow-sm md:p-5">
                    <div class="flex flex-col gap-4">
                        <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                            <div>
                                <h3 class="text-lg font-black text-slate-900">Consulta Financeira</h3>
                                <p class="text-xs font-semibold text-slate-400">Filtre o periodo e os campos desejados para comparar entradas e saidas com a mesma base de consulta.</p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button type="button" @click="imprimirPainelFinanceiro()" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[11px] font-black uppercase tracking-[0.18em] text-slate-700 hover:bg-slate-100">
                                    Imprimir
                                </button>
                                <button type="button" @click="exportarPainelFinanceiro()" class="rounded-xl bg-slate-900 px-4 py-2.5 text-[11px] font-black uppercase tracking-[0.18em] text-white hover:bg-slate-700">
                                    Exportar
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
                            <div>
                                <label class="text-[10px] font-black uppercase tracking-[0.16em] text-slate-500">Data Inicial</label>
                                <input type="date" x-model="filtrosConsultaFinanceira.data_inicio" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700">
                            </div>
                            <div>
                                <label class="text-[10px] font-black uppercase tracking-[0.16em] text-slate-500">Data Final</label>
                                <input type="date" x-model="filtrosConsultaFinanceira.data_fim" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700">
                            </div>
                            <div>
                                <label class="text-[10px] font-black uppercase tracking-[0.16em] text-slate-500">Natureza</label>
                                <select x-model="filtrosConsultaFinanceira.natureza" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-black uppercase tracking-[0.16em] text-slate-700">
                                    <option value="saida">Saidas</option>
                                    <option value="entrada">Entradas</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-[10px] font-black uppercase tracking-[0.16em] text-slate-500">Forma de Pagamento</label>
                                <select x-model="filtrosConsultaFinanceira.forma_pagamento" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700">
                                    <option value="todas">Todas</option>
                                    <option value="Pix">Pix</option>
                                    <option value="Dinheiro">Dinheiro</option>
                                    <option value="Deposito">Deposito</option>
                                    <option value="Debito">Debito</option>
                                    <option value="Credito">Credito</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
                            <div>
                                <label class="text-[10px] font-black uppercase tracking-[0.16em] text-slate-500">Setor</label>
                                <select x-model="filtrosConsultaFinanceira.setor_id" @change="aoAlterarSetorConsultaFinanceira()" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700">
                                    <option value="0">Todos</option>
                                    <template x-for="setor in setoresConsultaFinanceira" :key="`consulta-setor-${setor.id}`">
                                        <option :value="String(setor.id)" x-text="setor.nome"></option>
                                    </template>
                                </select>
                            </div>
                            <div>
                                <label class="text-[10px] font-black uppercase tracking-[0.16em] text-slate-500">Categoria</label>
                                <select x-model="filtrosConsultaFinanceira.categoria_saida_id" @change="aoAlterarCategoriaConsultaFinanceira()" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700">
                                    <option value="0">Todas</option>
                                    <template x-for="categoria in categoriasConsultaFiltradas()" :key="`consulta-cat-${categoria.id}`">
                                        <option :value="String(categoria.id)" x-text="categoria.nome"></option>
                                    </template>
                                </select>
                            </div>
                            <div>
                                <label class="text-[10px] font-black uppercase tracking-[0.16em] text-slate-500">Subcategoria</label>
                                <select x-model="filtrosConsultaFinanceira.subcategoria_financeira_id" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700">
                                    <option value="0">Todas</option>
                                    <template x-for="subcategoria in subcategoriasConsultaFiltradas()" :key="`consulta-sub-${subcategoria.id}`">
                                        <option :value="String(subcategoria.id)" x-text="subcategoria.nome"></option>
                                    </template>
                                </select>
                            </div>
                            <div>
                                <label class="text-[10px] font-black uppercase tracking-[0.16em] text-slate-500">Busca por Descricao</label>
                                <input type="text" x-model="filtrosConsultaFinanceira.busca" placeholder="Ex.: salario, aluguel..." class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700">
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <button type="button" @click="carregarConsultaFinanceira()" :disabled="carregandoConsultaFinanceira" class="rounded-xl bg-sky-700 px-4 py-2.5 text-[11px] font-black uppercase tracking-[0.18em] text-white hover:bg-sky-800 disabled:opacity-60" x-text="carregandoConsultaFinanceira ? 'Aplicando...' : 'Aplicar Filtros'"></button>
                            <button type="button" @click="limparFiltrosConsultaFinanceira(); carregarConsultaFinanceira();" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-[11px] font-black uppercase tracking-[0.18em] text-slate-700 hover:bg-slate-100">Limpar</button>
                        </div>
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                    <div class="border-b border-slate-200 bg-slate-50 px-5 py-4">
                        <h3 class="text-sm font-black uppercase tracking-[0.18em] text-slate-700">Controle por Forma de Pagamento</h3>
                        <p class="text-xs font-semibold text-slate-400">Marque as formas desejadas e os totais acima vao somando automaticamente.</p>
                    </div>
                    <div class="space-y-5 p-5">
                        <div class="flex flex-wrap gap-2">
                            <template x-for="item in linhasResumoFormaFinanceira()" :key="`chip-forma-${item.chave}`">
                                <button type="button" @click="alternarFormaConsultaFinanceira(item.chave)" :class="formaEstaMarcadaConsultaFinanceira(item.chave) ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200'" class="rounded-full border px-4 py-2 text-[11px] font-black uppercase tracking-[0.16em] transition hover:border-slate-400">
                                    <span class="inline-flex items-center gap-2">
                                        <span x-text="item.label"></span>
                                        <span :class="formaEstaMarcadaConsultaFinanceira(item.chave) ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-700'" class="rounded-full px-2 py-1 text-[10px] font-black normal-case tracking-normal" x-text="moeda(item.movimentado)"></span>
                                    </span>
                                </button>
                            </template>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                            <div class="rounded-3xl border border-sky-100 bg-white p-5 shadow-sm">
                                <p class="text-[10px] font-black uppercase tracking-[0.18em] text-sky-500">Entradas</p>
                                <p class="mt-2 text-2xl font-black text-sky-900" x-text="moeda(resumoCardsConsultaFinanceira().entradas || 0)"></p>
                            </div>
                            <div class="rounded-3xl border border-rose-100 bg-white p-5 shadow-sm">
                                <p class="text-[10px] font-black uppercase tracking-[0.18em] text-rose-400">Saidas</p>
                                <p class="mt-2 text-2xl font-black text-rose-700" x-text="moeda(resumoCardsConsultaFinanceira().saidas || 0)"></p>
                            </div>
                            <div class="rounded-3xl border border-emerald-100 bg-white p-5 shadow-sm">
                                <p class="text-[10px] font-black uppercase tracking-[0.18em] text-emerald-500">Saldo</p>
                                <p class="mt-2 text-2xl font-black text-emerald-700" x-text="moeda(resumoCardsConsultaFinanceira().saldo || 0)"></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                    <div class="border-b border-slate-200 bg-slate-50 px-5 py-4">
                        <h3 class="text-sm font-black uppercase tracking-[0.18em] text-slate-700" x-text="`${consultaNaturezaLabel()} Detalhadas`"></h3>
                        <p class="text-xs font-semibold text-slate-400">A listagem abaixo segue exatamente a natureza escolhida no filtro atual.</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-white text-[10px] font-black uppercase tracking-[0.16em] text-slate-400">
                                <tr>
                                    <th class="px-4 py-3 text-left">Data</th>
                                    <th class="px-4 py-3 text-left">Setor</th>
                                    <th class="px-4 py-3 text-left">Categoria</th>
                                    <th class="px-4 py-3 text-left">Subcategoria</th>
                                    <th class="px-4 py-3 text-left">Descricao</th>
                                    <th class="px-4 py-3 text-left">Forma</th>
                                    <th class="px-4 py-3 text-left">Colaborador</th>
                                    <th class="px-4 py-3 text-right">Valor</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="item in movimentosConsultaDetalhados()" :key="`consulta-detalhe-${item.id}`">
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-4 py-3 whitespace-nowrap font-semibold text-slate-700" x-text="formatarData(item.data_movimento)"></td>
                                        <td class="px-4 py-3 text-slate-700 break-words whitespace-normal" x-text="item.setor_nome || '-'"></td>
                                        <td class="px-4 py-3 text-slate-700 break-words whitespace-normal" x-text="item.categoria_nome || '-'"></td>
                                        <td class="px-4 py-3 text-slate-500 break-words whitespace-normal" x-text="item.subcategoria_nome || '-'"></td>
                                        <td class="px-4 py-3">
                                            <p class="font-semibold text-slate-700 break-words whitespace-normal" x-text="item.descricao || '-'"></p>
                                            <p class="mt-1 text-xs text-slate-500 break-words whitespace-normal" x-show="item.observacao" x-text="item.observacao"></p>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-slate-500" x-text="item.forma_pagamento || '-'"></td>
                                        <td class="px-4 py-3 text-slate-500 break-words whitespace-normal" x-text="item.colaborador || '-'"></td>
                                        <td class="px-4 py-3 text-right font-black whitespace-nowrap" :class="item.natureza === 'saida' ? 'text-rose-700' : 'text-emerald-700'" x-text="moeda(item.valor)"></td>
                                    </tr>
                                </template>
                                <tr x-show="!movimentosConsultaDetalhados().length">
                                    <td colspan="8" class="px-4 py-10 text-center text-slate-400" x-text="`Nenhuma ${consultaNaturezaLabel().toLowerCase().slice(0, -1)} encontrada para os filtros informados.`"></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <p x-show="erro" x-text="erro" class="text-sm font-semibold text-rose-700"></p>
            </div>
        </div>
    </div>

    <div x-show="modalEdicaoAberto" x-cloak x-transition.opacity class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4" @keydown.escape.window="cancelarEdicao()">
        <div class="absolute inset-0" @click="cancelarEdicao()"></div>
        <div class="relative w-full max-w-2xl rounded-3xl border border-slate-200 bg-white shadow-2xl overflow-hidden">
            <div class="bg-gradient-to-r from-slate-900 to-sky-700 px-6 py-4 text-white">
                <p class="text-[11px] font-black uppercase tracking-[0.24em] text-cyan-100">Edicao</p>
                <h3 class="mt-1 text-2xl font-black tracking-tight">Atualizar saida administrativa</h3>
            </div>
            <form class="p-6 space-y-4" @submit.prevent="salvarEdicao()">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="text-[10px] font-black uppercase tracking-[0.16em] text-slate-500">Categoria</label>
                        <select x-model="formEdicao.categoria_saida_id" @change="aoTrocarCategoria(formEdicao)" class="mt-1 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700">
                            <option value="">Selecione</option>
                            <template x-for="categoria in categoriasAdministrativas()" :key="`edit-cat-${categoria.id}`">
                                <option :value="categoria.id" x-text="categoria.nome"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-black uppercase tracking-[0.16em] text-slate-500">Subcategoria</label>
                        <select x-model="formEdicao.subcategoria_financeira_id" class="mt-1 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700">
                            <option value="">Selecione</option>
                            <template x-for="subcategoria in subcategoriasDaCategoria(formEdicao.categoria_saida_id)" :key="`edit-sub-${subcategoria.id}`">
                                <option :value="subcategoria.id" x-text="subcategoria.nome"></option>
                            </template>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="text-[10px] font-black uppercase tracking-[0.16em] text-slate-500">Data</label>
                        <input type="date" x-model="formEdicao.data_movimento" class="mt-1 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700">
                    </div>
                    <div>
                        <label class="text-[10px] font-black uppercase tracking-[0.16em] text-slate-500">Forma de Pagamento</label>
                        <select x-model="formEdicao.forma_pagamento" class="mt-1 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700">
                            <option>Pix</option>
                            <option>Dinheiro</option>
                            <option>Deposito</option>
                            <option>Debito</option>
                            <option>Credito</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="text-[10px] font-black uppercase tracking-[0.16em] text-slate-500">Descricao</label>
                    <input type="text" x-model="formEdicao.descricao" class="mt-1 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700">
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="text-[10px] font-black uppercase tracking-[0.16em] text-slate-500">Valor</label>
                        <input type="number" min="0.01" step="0.01" x-model="formEdicao.valor" class="mt-1 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700">
                    </div>
                    <div>
                        <label class="text-[10px] font-black uppercase tracking-[0.16em] text-slate-500">Observacao</label>
                        <input type="text" x-model="formEdicao.observacao" class="mt-1 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700">
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <button type="submit" :disabled="salvandoEdicao" class="rounded-2xl bg-sky-700 px-5 py-3 text-[11px] font-black uppercase tracking-[0.18em] text-white hover:bg-sky-800 disabled:opacity-60" x-text="salvandoEdicao ? 'Atualizando...' : 'Salvar Alteracoes'"></button>
                    <button type="button" @click="cancelarEdicao()" class="rounded-2xl border border-slate-200 bg-white px-5 py-3 text-[11px] font-black uppercase tracking-[0.18em] text-slate-700 hover:bg-slate-100">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="modalExclusaoAberto" x-cloak x-transition.opacity class="fixed inset-0 z-[71] flex items-center justify-center bg-slate-950/50 p-4" @keydown.escape.window="cancelarExclusao()">
        <div class="absolute inset-0" @click="cancelarExclusao()"></div>
        <div class="relative w-full max-w-lg rounded-3xl border border-slate-200 bg-white shadow-2xl overflow-hidden">
            <div class="bg-gradient-to-r from-rose-700 to-rose-500 px-6 py-4 text-white">
                <p class="text-[11px] font-black uppercase tracking-[0.24em] text-rose-100">Confirmacao</p>
                <h3 class="mt-1 text-2xl font-black tracking-tight">Excluir saida administrativa</h3>
            </div>
            <div class="p-6 space-y-4">
                <p class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-4 text-sm font-semibold text-rose-700" x-text="mensagemExclusao()"></p>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <button type="button" @click="excluirConfirmado()" :disabled="excluindo" class="rounded-2xl bg-rose-600 px-5 py-3 text-[11px] font-black uppercase tracking-[0.18em] text-white hover:bg-rose-700 disabled:opacity-60" x-text="excluindo ? 'Excluindo...' : 'Confirmar Exclusao'"></button>
                    <button type="button" @click="cancelarExclusao()" class="rounded-2xl border border-slate-200 bg-white px-5 py-3 text-[11px] font-black uppercase tracking-[0.18em] text-slate-700 hover:bg-slate-100">Cancelar</button>
                </div>
            </div>
        </div>
    </div>

    <div x-show="modalCategoriasAberto" x-cloak x-transition.opacity class="fixed inset-0 z-[72] flex items-center justify-center bg-slate-950/50 p-4" @keydown.escape.window="fecharGerenciadorCategorias()">
        <div class="absolute inset-0" @click="fecharGerenciadorCategorias()"></div>
        <div class="relative w-full max-w-3xl rounded-3xl border border-slate-200 bg-white shadow-2xl overflow-hidden">
            <div class="bg-gradient-to-r from-slate-900 to-sky-700 px-6 py-4 text-white">
                <p class="text-[11px] font-black uppercase tracking-[0.24em] text-cyan-100">Gerenciador</p>
                <h3 class="mt-1 text-2xl font-black tracking-tight">Categorias</h3>
                <p class="mt-2 text-sm text-white/80">Adicione, edite ou exclua as categorias administrativas.</p>
            </div>
            <div class="max-h-[80vh] overflow-y-auto p-6">
                <div class="mb-5">
                    <button type="button" @click="criarCategoriaAdministrativa()" class="rounded-2xl bg-slate-900 px-4 py-3 text-[11px] font-black uppercase tracking-[0.18em] text-white hover:bg-slate-700">
                        Nova Categoria
                    </button>
                </div>
                <div class="space-y-3">
                    <template x-for="categoria in categoriasAdministrativas()" :key="`painel-cat-${categoria.id}`">
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <span class="text-sm font-black text-slate-800" x-text="categoria.nome"></span>
                                    <span class="rounded-full border border-slate-200 bg-white px-3 py-1 text-[10px] font-black uppercase tracking-[0.18em] text-slate-500" x-text="`${subcategoriasDaCategoria(categoria.id).length} subcategorias`"></span>
                                </div>
                                <div class="flex gap-2">
                                    <button type="button" @click="editarCategoriaAdministrativa(categoria)" class="rounded-xl border border-sky-200 bg-sky-50 px-3 py-1.5 text-[10px] font-black uppercase tracking-[0.14em] text-sky-700 hover:bg-sky-100">Editar</button>
                                    <button type="button" @click="excluirCategoriaAdministrativa(categoria)" class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-1.5 text-[10px] font-black uppercase tracking-[0.14em] text-rose-700 hover:bg-rose-100">Excluir</button>
                                </div>
                            </div>
                        </div>
                    </template>
                    <p x-show="!categoriasAdministrativas().length" class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4 text-sm text-slate-500">Nenhuma categoria administrativa cadastrada ainda.</p>
                </div>
                <div class="mt-6 flex justify-end">
                    <button type="button" @click="fecharGerenciadorCategorias()" class="rounded-2xl border border-slate-200 bg-white px-5 py-3 text-[11px] font-black uppercase tracking-[0.18em] text-slate-700 hover:bg-slate-100">
                        Fechar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div x-show="modalSubcategoriasAberto" x-cloak x-transition.opacity class="fixed inset-0 z-[73] flex items-center justify-center bg-slate-950/50 p-4" @keydown.escape.window="fecharGerenciadorSubcategorias()">
        <div class="absolute inset-0" @click="fecharGerenciadorSubcategorias()"></div>
        <div class="relative w-full max-w-4xl rounded-3xl border border-slate-200 bg-white shadow-2xl overflow-hidden">
            <div class="bg-gradient-to-r from-slate-900 to-sky-700 px-6 py-4 text-white">
                <p class="text-[11px] font-black uppercase tracking-[0.24em] text-cyan-100">Gerenciador</p>
                <h3 class="mt-1 text-2xl font-black tracking-tight">Subcategorias</h3>
                <p class="mt-2 text-sm text-white/80">Escolha uma categoria e gerencie as subcategorias vinculadas.</p>
            </div>
            <div class="max-h-[80vh] overflow-y-auto p-6">
                <div class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_220px]">
                    <select x-model="categoriaSelecionadaGerenciadorSubcategorias" class="rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700">
                        <option value="">Selecione a categoria</option>
                        <template x-for="categoria in categoriasAdministrativas()" :key="`ger-sub-cat-${categoria.id}`">
                            <option :value="categoria.id" x-text="categoria.nome"></option>
                        </template>
                    </select>
                    <button type="button" @click="criarSubcategoriaAdministrativa()" class="rounded-2xl bg-slate-900 px-4 py-3 text-[11px] font-black uppercase tracking-[0.18em] text-white hover:bg-slate-700">
                        Nova Subcategoria
                    </button>
                </div>

                <div class="space-y-3">
                    <template x-for="subcategoria in subcategoriasDaCategoria(categoriaSelecionadaGerenciadorSubcategorias)" :key="`ger-sub-${subcategoria.id}`">
                        <div class="flex items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4">
                            <span class="text-sm font-black text-slate-800" x-text="subcategoria.nome"></span>
                            <div class="flex gap-2">
                                <button type="button" @click="editarSubcategoriaAdministrativa(subcategoria)" class="rounded-xl border border-sky-200 bg-sky-50 px-3 py-1.5 text-[10px] font-black uppercase tracking-[0.14em] text-sky-700 hover:bg-sky-100">Editar</button>
                                <button type="button" @click="excluirSubcategoriaAdministrativa(subcategoria)" class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-1.5 text-[10px] font-black uppercase tracking-[0.14em] text-rose-700 hover:bg-rose-100">Excluir</button>
                            </div>
                        </div>
                    </template>
                    <p x-show="!categoriaSelecionadaGerenciadorSubcategorias" class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4 text-sm text-slate-500">Selecione uma categoria para visualizar as subcategorias.</p>
                    <p x-show="categoriaSelecionadaGerenciadorSubcategorias && !subcategoriasDaCategoria(categoriaSelecionadaGerenciadorSubcategorias).length" class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-4 text-sm text-slate-500">Nenhuma subcategoria cadastrada para esta categoria.</p>
                </div>

                <div class="mt-6 flex justify-end">
                    <button type="button" @click="fecharGerenciadorSubcategorias()" class="rounded-2xl border border-slate-200 bg-white px-5 py-3 text-[11px] font-black uppercase tracking-[0.18em] text-slate-700 hover:bg-slate-100">
                        Fechar
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
