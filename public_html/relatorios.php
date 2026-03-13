<?php
declare(strict_types=1);
require_once __DIR__ . '/../libs/PageAuth.php';
require_once __DIR__ . '/../config/config.php';

$currentUser = requirePageLogin();
$activeTab = 'relatorios';
$pageTitle = 'Relatorios | ' . APP_NAME;
require __DIR__ . '/partials/header.php';
?>

<section x-data="appRelatorios('<?= htmlspecialchars((string)$currentUser['perfil']) ?>', '<?= htmlspecialchars((string)$currentUser['nome']) ?>')" x-init="init()" class="space-y-6">
    <div class="bg-white rounded-3xl border border-slate-200 shadow-xl overflow-hidden">
        <div class="p-6 md:p-8 bg-gradient-to-r from-sky-900 via-sky-700 to-cyan-500 text-white">
            <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
                <div>
                    <p class="text-[11px] font-black uppercase tracking-[0.28em] text-cyan-100">Modulo de Relatorios</p>
                    <h2 class="mt-2 text-3xl md:text-4xl font-black tracking-tight">Analise Financeira, Auditoria e Exportacao</h2>
                    <p class="mt-2 text-sm text-white/85 max-w-3xl">Filtre lancamentos, acompanhe vendas e despesas, imprima relatorios e exporte as visoes resumida e detalhada para o Excel.</p>
                </div>
                <div class="grid grid-cols-2 gap-3 text-xs uppercase font-black tracking-[0.18em]">
                    <div class="rounded-2xl bg-white/10 border border-white/15 px-4 py-3">Controle Financeiro</div>
                    <div class="rounded-2xl bg-white/10 border border-white/15 px-4 py-3">Auditoria</div>
                    <div class="rounded-2xl bg-white/10 border border-white/15 px-4 py-3">Graficos</div>
                    <div class="rounded-2xl bg-white/10 border border-white/15 px-4 py-3">Exportacao</div>
                </div>
            </div>
        </div>

        <div class="p-6 md:p-8 space-y-6">
            <div class="grid grid-cols-1 xl:grid-cols-[320px_minmax(0,1fr)] gap-6 items-start">
                <aside class="rounded-3xl border border-slate-200 bg-slate-50/90 p-5 md:p-6 xl:sticky xl:top-6">
                    <div class="mb-5">
                        <h3 class="text-lg font-black text-slate-900">Filtros da Tabela</h3>
                        <p class="text-xs uppercase tracking-[0.18em] font-black text-slate-400">Periodo, colaborador, natureza, forma, categoria e busca</p>
                    </div>

                    <div class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-1 gap-4">
                            <div>
                                <label class="text-[10px] uppercase font-black tracking-[0.16em] text-slate-500">Data Inicial</label>
                                <input type="date" x-model="filtros.data_inicio" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-sky-800">
                            </div>
                            <div>
                                <label class="text-[10px] uppercase font-black tracking-[0.16em] text-slate-500">Data Final</label>
                                <input type="date" x-model="filtros.data_fim" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-sky-800">
                            </div>
                        </div>

                        <div>
                            <label class="text-[10px] uppercase font-black tracking-[0.16em] text-slate-500">Colaborador</label>
                            <select x-model="filtros.colaborador" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700">
                                <option value="todos">Todos</option>
                                <template x-for="colaborador in opcoes.colaboradores" :key="colaborador">
                                    <option :value="colaborador" x-text="colaborador"></option>
                                </template>
                            </select>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-1 gap-4">
                            <div>
                                <label class="text-[10px] uppercase font-black tracking-[0.16em] text-slate-500">Natureza</label>
                                <select x-model="filtros.natureza" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700">
                                    <option value="todos">Todos</option>
                                    <option value="entrada">Entradas</option>
                                    <option value="saida">Saidas</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-[10px] uppercase font-black tracking-[0.16em] text-slate-500">Parcelado</label>
                                <select x-model="filtros.parcelado" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700">
                                    <option value="todos">Todos</option>
                                    <option value="parcelado">Apenas parcelados</option>
                                    <option value="avista">Apenas a vista</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="text-[10px] uppercase font-black tracking-[0.16em] text-slate-500">Forma de Pagamento</label>
                            <select x-model="filtros.forma_pagamento" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700">
                                <option value="todas">Todas</option>
                                <option value="Pix">Pix</option>
                                <option value="Dinheiro">Dinheiro</option>
                                <option value="Debito">Debito</option>
                                <option value="Credito">Credito</option>
                                <option value="Deposito">Deposito</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-1 gap-4">
                            <div>
                                <label class="text-[10px] uppercase font-black tracking-[0.16em] text-slate-500">Categoria</label>
                                <select x-model="filtros.categoria" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700">
                                    <option value="todas">Todas</option>
                                    <template x-for="categoria in opcoes.categorias" :key="categoria">
                                        <option :value="categoria" x-text="categoria"></option>
                                    </template>
                                </select>
                            </div>
                            <div>
                                <label class="text-[10px] uppercase font-black tracking-[0.16em] text-slate-500">Tipo do Item</label>
                                <select x-model="filtros.tipo_item" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700">
                                    <option value="todos">Todos</option>
                                    <template x-for="tipo in opcoes.tipos_item" :key="tipo">
                                        <option :value="tipo" x-text="tipo"></option>
                                    </template>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="text-[10px] uppercase font-black tracking-[0.16em] text-slate-500">Busca por Descricao</label>
                            <input type="text" x-model="filtros.busca" placeholder="Digite parte da descricao..." class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700">
                        </div>

                        <div>
                            <label class="text-[10px] uppercase font-black tracking-[0.16em] text-slate-500">Itens por Pagina</label>
                            <select x-model.number="filtros.limite" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700">
                                <option :value="50">50 itens</option>
                                <option :value="100">100 itens</option>
                                <option :value="150">150 itens</option>
                                <option :value="200">200 itens</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-1 gap-3">
                        <button type="button" @click="aplicarFiltros()" class="rounded-xl bg-sky-700 px-4 py-3 text-xs font-black uppercase tracking-[0.18em] text-white hover:bg-sky-800">Aplicar Filtros</button>
                        <button type="button" @click="limparFiltros()" class="rounded-xl bg-white px-4 py-3 text-xs font-black uppercase tracking-[0.18em] text-slate-700 border border-slate-200 hover:bg-slate-100">Limpar</button>
                        <button type="button" @click="exportar('detalhado')" class="rounded-xl bg-emerald-600 px-4 py-3 text-xs font-black uppercase tracking-[0.18em] text-white hover:bg-emerald-700" :disabled="carregando || !podeExportar">Exportar Excel</button>
                        <button type="button" @click="imprimirRelatorio()" class="rounded-xl bg-slate-900 px-4 py-3 text-xs font-black uppercase tracking-[0.18em] text-white hover:bg-slate-700">Imprimir Relatorio</button>
                    </div>

                    <p x-show="erro" x-text="erro" class="mt-4 text-sm font-semibold text-rose-600"></p>
                </aside>

                <div class="space-y-6">
                    <div class="rounded-3xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-200 bg-slate-50 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                            <div>
                                <h3 class="text-sm font-black uppercase tracking-[0.18em] text-slate-700">Tabela Detalhada</h3>
                                <p class="text-xs font-semibold text-slate-400">Auditoria completa dos lancamentos filtrados</p>
                            </div>
                            <div class="text-xs font-black uppercase tracking-[0.18em] text-slate-500">
                                <span x-text="`Pagina ${detalhes.pagina} de ${detalhes.total_paginas}`"></span>
                            </div>
                        </div>
                        <div class="overflow-auto">
                            <table class="w-full text-sm min-w-[1080px]">
                                <thead class="text-[10px] uppercase font-black text-slate-400 border-b border-slate-200 bg-white sticky top-0">
                                    <tr>
                                        <th class="px-4 py-3 text-left">Data</th>
                                        <th class="px-4 py-3 text-left">Natureza</th>
                                        <th class="px-4 py-3 text-left">Categoria</th>
                                        <th class="px-4 py-3 text-left">Tipo</th>
                                        <th class="px-4 py-3 text-left">Descricao</th>
                                        <th class="px-4 py-3 text-right">Valor</th>
                                        <th class="px-4 py-3 text-left">Forma</th>
                                        <th class="px-4 py-3 text-left">Parcelado</th>
                                        <th class="px-4 py-3 text-left">Parcela</th>
                                        <th class="px-4 py-3 text-left">Colaborador</th>
                                        <th class="px-4 py-3 text-left">Criado em</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template x-for="item in detalhes.registros" :key="item.id">
                                        <tr class="hover:bg-slate-50">
                                            <td class="px-4 py-3" x-text="formatarData(item.data_movimento)"></td>
                                            <td class="px-4 py-3 uppercase font-bold" :class="item.natureza === 'saida' ? 'text-rose-600' : 'text-emerald-700'" x-text="item.natureza"></td>
                                            <td class="px-4 py-3" x-text="item.tipo_categoria"></td>
                                            <td class="px-4 py-3" x-text="item.tipo_item"></td>
                                            <td class="px-4 py-3 break-words max-w-[280px]" x-text="item.descricao"></td>
                                            <td class="px-4 py-3 text-right font-black" x-text="moeda(item.valor)"></td>
                                            <td class="px-4 py-3" x-text="item.forma_pagamento"></td>
                                            <td class="px-4 py-3" x-text="item.parcelado ? 'Sim' : 'Nao'"></td>
                                            <td class="px-4 py-3" x-text="item.parcela_label"></td>
                                            <td class="px-4 py-3" x-text="item.colaborador"></td>
                                            <td class="px-4 py-3" x-text="formatarDataHora(item.data_criacao)"></td>
                                        </tr>
                                    </template>
                                    <tr x-show="!detalhes.registros.length">
                                        <td colspan="11" class="px-4 py-10 text-center text-slate-400">Nenhum lancamento encontrado para os filtros atuais.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="px-5 py-4 border-t border-slate-200 bg-slate-50 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                            <div class="text-sm font-semibold text-slate-500">
                                Total filtrado: <span class="font-black text-slate-900" x-text="detalhes.total"></span> registros
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" @click="exportar('resumido')" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-black uppercase tracking-[0.18em] text-white hover:bg-emerald-700" :disabled="carregando || !podeExportar">Excel Resumido</button>
                                <button type="button" @click="mudarPagina(detalhes.pagina - 1)" :disabled="detalhes.pagina <= 1" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-black uppercase tracking-[0.18em] text-slate-700 disabled:opacity-40">Anterior</button>
                                <button type="button" @click="mudarPagina(detalhes.pagina + 1)" :disabled="detalhes.pagina >= detalhes.total_paginas" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-black uppercase tracking-[0.18em] text-slate-700 disabled:opacity-40">Proxima</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-slate-50/80 p-5 md:p-6">
                <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3 mb-5">
                    <div>
                        <h3 class="text-lg font-black text-slate-900">Resumo do Periodo</h3>
                        <p class="text-xs uppercase tracking-[0.18em] font-black text-slate-400">Visao compacta para entendimento rapido</p>
                    </div>
                    <div class="text-xs font-black uppercase tracking-[0.18em] text-slate-500">
                        <span x-text="`${formatarData(filtros.data_inicio)} ate ${formatarData(filtros.data_fim)}`"></span>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                    <div class="rounded-2xl bg-white border border-sky-100 p-4 shadow-sm">
                        <p class="text-[10px] uppercase font-black tracking-[0.18em] text-sky-500">Total de Entradas</p>
                        <p class="mt-2 text-2xl font-black text-sky-900" x-text="moeda(resumo.entradas)"></p>
                    </div>
                    <div class="rounded-2xl bg-white border border-rose-100 p-4 shadow-sm">
                        <p class="text-[10px] uppercase font-black tracking-[0.18em] text-rose-400">Total de Saidas</p>
                        <p class="mt-2 text-2xl font-black text-rose-700" x-text="moeda(resumo.saidas)"></p>
                    </div>
                    <div class="rounded-2xl bg-white border border-emerald-100 p-4 shadow-sm">
                        <p class="text-[10px] uppercase font-black tracking-[0.18em] text-emerald-500">Saldo</p>
                        <p class="mt-2 text-2xl font-black text-emerald-700" x-text="moeda(resumo.saldo)"></p>
                    </div>
                    <div class="rounded-2xl bg-slate-900 text-white p-4 shadow-sm">
                        <p class="text-[10px] uppercase font-black tracking-[0.18em] text-cyan-200">Qtd. Lancamentos</p>
                        <p class="mt-2 text-2xl font-black" x-text="resumo.quantidade"></p>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-4">
                    <template x-for="forma in cardsForma" :key="forma.id">
                        <div class="rounded-2xl border border-slate-200 bg-white px-4 py-4 shadow-sm">
                            <p class="text-[10px] uppercase font-black tracking-[0.18em] text-slate-400" x-text="forma.label"></p>
                            <p class="mt-2 text-lg font-black text-slate-900" x-text="moeda(resumo.formas[forma.id] || 0)"></p>
                        </div>
                    </template>
                </div>

                <div class="mt-4 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-4">
                    <div class="rounded-2xl border border-amber-100 bg-amber-50 p-4">
                        <p class="text-[10px] uppercase font-black tracking-[0.18em] text-amber-500">Maior Entrada</p>
                        <p class="mt-2 text-lg font-black text-amber-900" x-text="moeda(resumo.indicadores.maior_entrada || 0)"></p>
                    </div>
                    <div class="rounded-2xl border border-rose-100 bg-rose-50 p-4">
                        <p class="text-[10px] uppercase font-black tracking-[0.18em] text-rose-400">Maior Saida</p>
                        <p class="mt-2 text-lg font-black text-rose-700" x-text="moeda(resumo.indicadores.maior_saida || 0)"></p>
                    </div>
                    <div class="rounded-2xl border border-sky-100 bg-sky-50 p-4">
                        <p class="text-[10px] uppercase font-black tracking-[0.18em] text-sky-500">Dia de Maior Faturamento</p>
                        <p class="mt-2 text-sm font-black text-sky-900" x-text="formatarIndicadorDia()"></p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-4">
                        <p class="text-[10px] uppercase font-black tracking-[0.18em] text-slate-500">Forma Mais Utilizada</p>
                        <p class="mt-2 text-sm font-black text-slate-900" x-text="formatarIndicadorForma()"></p>
                    </div>
                    <div class="rounded-2xl border border-emerald-100 bg-emerald-50 p-4">
                        <p class="text-[10px] uppercase font-black tracking-[0.18em] text-emerald-500">Colaborador em Destaque</p>
                        <p class="mt-2 text-sm font-black text-emerald-800" x-text="formatarIndicadorColaborador()"></p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200 bg-slate-50">
                        <h3 class="text-sm font-black uppercase tracking-[0.18em] text-slate-700">Resumo por Colaborador</h3>
                    </div>
                    <div class="overflow-auto">
                        <table class="w-full text-sm">
                            <thead class="text-[10px] uppercase font-black text-slate-400">
                                <tr>
                                    <th class="px-4 py-3 text-left">Colaborador</th>
                                    <th class="px-4 py-3 text-right">Entradas</th>
                                    <th class="px-4 py-3 text-right">Saidas</th>
                                    <th class="px-4 py-3 text-right">Saldo</th>
                                    <th class="px-4 py-3 text-right">Qtd</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="item in resumoColaborador" :key="item.colaborador">
                                    <tr>
                                        <td class="px-4 py-3 font-semibold text-slate-700" x-text="item.colaborador"></td>
                                        <td class="px-4 py-3 text-right" x-text="moeda(item.entradas)"></td>
                                        <td class="px-4 py-3 text-right" x-text="moeda(item.saidas)"></td>
                                        <td class="px-4 py-3 text-right font-bold" x-text="moeda(item.saldo)"></td>
                                        <td class="px-4 py-3 text-right" x-text="item.quantidade"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200 bg-slate-50">
                        <h3 class="text-sm font-black uppercase tracking-[0.18em] text-slate-700">Resumo por Forma</h3>
                    </div>
                    <div class="overflow-auto">
                        <table class="w-full text-sm">
                            <thead class="text-[10px] uppercase font-black text-slate-400">
                                <tr>
                                    <th class="px-4 py-3 text-left">Forma</th>
                                    <th class="px-4 py-3 text-right">Entradas</th>
                                    <th class="px-4 py-3 text-right">Saidas</th>
                                    <th class="px-4 py-3 text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="item in resumoForma" :key="item.forma_pagamento">
                                    <tr>
                                        <td class="px-4 py-3 font-semibold text-slate-700" x-text="item.forma_pagamento"></td>
                                        <td class="px-4 py-3 text-right" x-text="moeda(item.entradas)"></td>
                                        <td class="px-4 py-3 text-right" x-text="moeda(item.saidas)"></td>
                                        <td class="px-4 py-3 text-right font-bold" x-text="moeda(item.total)"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="rounded-3xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200 bg-slate-50">
                        <h3 class="text-sm font-black uppercase tracking-[0.18em] text-slate-700">Resumo por Categoria</h3>
                    </div>
                    <div class="overflow-auto">
                        <table class="w-full text-sm">
                            <thead class="text-[10px] uppercase font-black text-slate-400">
                                <tr>
                                    <th class="px-4 py-3 text-left">Categoria</th>
                                    <th class="px-4 py-3 text-left">Tipo</th>
                                    <th class="px-4 py-3 text-right">Total</th>
                                    <th class="px-4 py-3 text-right">Qtd</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="item in resumoCategoria" :key="`${item.tipo_categoria}-${item.tipo_item}`">
                                    <tr>
                                        <td class="px-4 py-3 font-semibold text-slate-700" x-text="item.tipo_categoria"></td>
                                        <td class="px-4 py-3" x-text="item.tipo_item"></td>
                                        <td class="px-4 py-3 text-right font-bold" x-text="moeda(item.total)"></td>
                                        <td class="px-4 py-3 text-right" x-text="item.quantidade"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="rounded-3xl border border-slate-200 bg-slate-50 p-5 md:p-6">
                <div class="flex flex-col xl:flex-row xl:items-end xl:justify-between gap-4 mb-5">
                    <div>
                        <h3 class="text-lg font-black text-slate-900">Visualizacao Grafica</h3>
                        <p class="text-xs uppercase tracking-[0.18em] font-black text-slate-400">Ultimo bloco da pagina com filtro proprio</p>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 w-full xl:w-auto xl:min-w-[720px]">
                        <div>
                            <label class="text-[10px] uppercase font-black tracking-[0.16em] text-slate-500">Grafico</label>
                            <select x-model="filtros.tipo_grafico" @change="aplicarFiltrosGrafico()" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700">
                                <option value="entradas_saidas">Entradas vs Saidas</option>
                                <option value="saldo">Saldo Liquido</option>
                                <option value="formas_entrada">Entradas por Forma</option>
                                <option value="colaborador_entradas">Entradas por Colaborador</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-[10px] uppercase font-black tracking-[0.16em] text-slate-500">Periodo do Grafico</label>
                            <select x-model="filtros.grafico_agrupamento" @change="aplicarFiltrosGrafico()" :disabled="!graficoAceitaAgrupamento()" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700 disabled:bg-slate-100 disabled:text-slate-400">
                                <option value="dia">Dia</option>
                                <option value="mes">Mes</option>
                                <option value="ano">Ano</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-[10px] uppercase font-black tracking-[0.16em] text-slate-500">Leitura Atual</label>
                            <div class="mt-1 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700">
                                <span x-text="tituloGrafico()"></span>
                            </div>
                        </div>
                    </div>
                </div>
                <p x-show="!graficoAceitaAgrupamento()" class="mb-4 text-xs font-semibold text-slate-500">O filtro Dia, Mes e Ano funciona nos graficos por periodo. Nos graficos por forma e colaborador, a comparacao usa apenas os lancamentos filtrados.</p>
                <div class="mx-auto w-full max-w-[960px] rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="relative w-full overflow-hidden" style="height: 380px; min-height: 380px; max-height: 380px;">
                        <canvas id="graficoEntradas" class="block w-full h-full"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>

