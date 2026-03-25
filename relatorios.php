<?php
declare(strict_types=1);
$appRoot = is_dir(__DIR__ . '/libs') ? __DIR__ : dirname(__DIR__);
require_once $appRoot . '/libs/PageAuth.php';
require_once $appRoot . '/config/config.php';

$currentUser = requirePageLogin();
$activeTab = 'relatorios';
$pageTitle = 'Relatorios | ' . APP_NAME;
require __DIR__ . '/partials/header.php';
?>

<section x-data="appRelatorios('<?= htmlspecialchars((string)$currentUser['perfil']) ?>', '<?= htmlspecialchars((string)$currentUser['nome']) ?>')" x-init="init()" class="space-y-1">
    <div class="bg-white rounded-3xl border border-slate-200 shadow-xl overflow-hidden">
        <div class="p-0.5 md:p-1 space-y-1.5">
            <div class="space-y-1.5">
                <div class="rounded-[18px] border border-slate-200 bg-slate-50/85 px-3 py-2.5">
                    <div class="flex flex-col gap-2 xl:flex-row xl:items-center xl:justify-between">
                        <div class="min-w-0">
                            <p class="text-[9px] font-black uppercase tracking-[0.18em] text-slate-500">Controle por Forma</p>
                            <div class="mt-1 flex flex-wrap gap-1.5">
                                <template x-for="item in linhasResumoFormaRelatorio()" :key="`relatorio-chip-forma-${item.chave}`">
                                    <button type="button" @click="alternarFormaRelatorio(item.chave)" :class="formaEstaMarcadaRelatorio(item.chave) ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200'" class="rounded-full border px-2.5 py-1.5 text-[10px] font-black uppercase tracking-[0.12em] transition hover:border-slate-400">
                                        <span class="inline-flex items-center gap-1.5">
                                            <span x-text="item.label"></span>
                                            <span :class="formaEstaMarcadaRelatorio(item.chave) ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-700'" class="rounded-full px-1.5 py-0.5 text-[9px] font-black normal-case tracking-normal" x-text="moeda(item.movimentado)"></span>
                                        </span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-1.5 xl:min-w-[420px]">
                            <div class="rounded-2xl border border-sky-100 bg-white px-3 py-2 shadow-sm">
                                <p class="text-[9px] font-black uppercase tracking-[0.16em] text-sky-500">Entradas</p>
                                <p class="mt-1 text-lg font-black leading-none text-sky-900" x-text="moeda(resumoCardsRelatorio().entradas || 0)"></p>
                            </div>
                            <div class="rounded-2xl border border-rose-100 bg-white px-3 py-2 shadow-sm">
                                <p class="text-[9px] font-black uppercase tracking-[0.16em] text-rose-400">Saidas</p>
                                <p class="mt-1 text-lg font-black leading-none text-rose-700" x-text="moeda(resumoCardsRelatorio().saidas || 0)"></p>
                            </div>
                            <div class="rounded-2xl border border-emerald-100 bg-white px-3 py-2 shadow-sm">
                                <p class="text-[9px] font-black uppercase tracking-[0.16em] text-emerald-500">Saldo</p>
                                <p class="mt-1 text-lg font-black leading-none text-emerald-700" x-text="moeda(resumoCardsRelatorio().saldo || 0)"></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="rounded-[22px] border border-slate-200 bg-slate-50/90 p-3">
                    <div class="mb-2">
                        <h3 class="text-lg font-black text-slate-900">Filtros da Tabela</h3>
                    </div>

                    <div class="space-y-1.5">
                        <div class="grid grid-cols-[90px_90px_176px_88px_88px_96px_114px_122px_120px_94px_94px] gap-1.5 items-end">
                            <div><label class="text-[9px] uppercase font-black tracking-[0.06em] text-slate-500">Data Inicial</label><input type="date" x-model="filtros.data_inicio" class="mt-0.5 w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[12px] font-semibold text-sky-800"></div>
                            <div><label class="text-[9px] uppercase font-black tracking-[0.06em] text-slate-500">Data Final</label><input type="date" x-model="filtros.data_fim" class="mt-0.5 w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[12px] font-semibold text-sky-800"></div>
                            <div><label class="text-[9px] uppercase font-black tracking-[0.05em] text-slate-500 whitespace-nowrap">Colaborador</label><select x-model="filtros.colaborador" class="mt-0.5 w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[11px] font-semibold text-slate-700"><option value="todos">Todos</option><template x-for="colaborador in opcoes.colaboradores" :key="colaborador"><option :value="colaborador" x-text="colaborador"></option></template></select></div>
                            <div><label class="text-[9px] uppercase font-black tracking-[0.06em] text-slate-500">Natureza</label><select x-model="filtros.natureza" class="mt-0.5 w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[12px] font-semibold text-slate-700"><option value="todos">Todos</option><option value="entrada">Entradas</option><option value="saida">Saidas</option></select></div>
                            <div><label class="text-[9px] uppercase font-black tracking-[0.06em] text-slate-500">Parcelado</label><select x-model="filtros.parcelado" class="mt-0.5 w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[12px] font-semibold text-slate-700"><option value="todos">Todos</option><option value="parcelado">Parcelado</option><option value="avista">A vista</option></select></div>
                            <div><label class="text-[9px] uppercase font-black tracking-[0.06em] text-slate-500">Setor</label><select x-model="filtros.setor_id" @change="aoAlterarSetorRelatorio()" class="mt-0.5 w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[12px] font-semibold text-slate-700"><option value="0">Todos</option><template x-for="setor in (opcoes.setores || [])" :key="setor.id"><option :value="String(setor.id)" x-text="setor.nome"></option></template></select></div>
                            <div><label class="text-[9px] uppercase font-black tracking-[0.06em] text-slate-500">Categoria Saida</label><select x-model="filtros.categoria_saida_id" class="mt-0.5 w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[12px] font-semibold text-slate-700"><option value="0">Todas</option><template x-for="categoriaSaida in categoriasSaidaFiltradas()" :key="categoriaSaida.id"><option :value="String(categoriaSaida.id)" x-text="categoriaSaida.nome"></option></template></select></div>
                            <div><label class="text-[9px] uppercase font-black tracking-[0.05em] text-slate-500 whitespace-nowrap">Exibicao do Credito</label><select x-model="filtros.exibicao_credito" class="mt-0.5 w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[12px] font-semibold text-slate-700"><option value="baixa_credito">Baixa credito</option><option value="venda_total">Venda total</option><option value="vendas_parcelas">Vendas + parcelas</option></select></div>
                            <div><label class="text-[8px] uppercase font-black tracking-[0.04em] text-slate-500 whitespace-nowrap">Forma de Pagamento</label><select x-model="filtros.forma_pagamento" class="mt-0.5 w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[12px] font-semibold text-slate-700"><option value="todas">Todas</option><option value="Pix">Pix</option><option value="Dinheiro">Dinheiro</option><option value="Debito">Debito</option><option value="Credito">Credito</option><option value="Deposito">Deposito</option></select></div>
                            <div><label class="text-[9px] uppercase font-black tracking-[0.06em] text-slate-500">Categoria</label><select x-model="filtros.categoria" class="mt-0.5 w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[12px] font-semibold text-slate-700"><option value="todas">Todas</option><template x-for="categoria in opcoes.categorias" :key="categoria"><option :value="categoria" x-text="categoria"></option></template></select></div>
                            <div><label class="text-[9px] uppercase font-black tracking-[0.06em] text-slate-500">Tipo do Item</label><select x-model="filtros.tipo_item" class="mt-0.5 w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[12px] font-semibold text-slate-700"><option value="todos">Todos</option><template x-for="tipo in opcoes.tipos_item" :key="tipo"><option :value="tipo" x-text="tipo"></option></template></select></div>
                        </div>

                        <div class="grid grid-cols-[minmax(0,1.7fr)_96px_96px_96px_auto] gap-1.5 items-end">
                            <div><label class="text-[9px] uppercase font-black tracking-[0.06em] text-slate-500">Busca por Descricao</label><input type="text" x-model="filtros.busca" placeholder="Digite parte da descricao..." class="mt-0.5 w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[12px] font-semibold text-slate-700"></div>
                            <div><label class="text-[9px] uppercase font-black tracking-[0.06em] text-slate-500">Itens por Pagina</label><select x-model.number="filtros.limite" class="mt-0.5 w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[12px] font-semibold text-slate-700"><option :value="50">50</option><option :value="100">100</option><option :value="150">150</option><option :value="200">200</option></select></div>
                            <div><label class="text-[9px] uppercase font-black tracking-[0.06em] text-slate-500">Valor Minimo</label><input type="number" step="0.01" min="0" x-model="filtros.valor_min" class="mt-0.5 w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[12px] font-semibold text-slate-700"></div>
                            <div><label class="text-[9px] uppercase font-black tracking-[0.06em] text-slate-500">Valor Maximo</label><input type="number" step="0.01" min="0" x-model="filtros.valor_max" class="mt-0.5 w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[12px] font-semibold text-slate-700"></div>
                            <div class="flex flex-wrap gap-2 md:justify-end">
                                <button type="button" @click="imprimirRelatorio()" class="rounded-lg bg-slate-900 px-2.5 py-2 text-[11px] font-black uppercase tracking-[0.06em] text-white hover:bg-slate-700">Imprimir Relatorio</button>
                                <button type="button" @click="aplicarFiltros()" class="rounded-lg bg-sky-700 px-2.5 py-2 text-[11px] font-black uppercase tracking-[0.06em] text-white hover:bg-sky-800">Aplicar Filtros</button>
                                <button type="button" @click="limparFiltros()" class="rounded-lg bg-white px-2.5 py-2 text-[11px] font-black uppercase tracking-[0.06em] text-slate-700 border border-slate-200 hover:bg-slate-100">Limpar</button>
                                <button type="button" @click="exportar('detalhado')" class="rounded-lg bg-emerald-600 px-2.5 py-2 text-[11px] font-black uppercase tracking-[0.06em] text-white hover:bg-emerald-700" :disabled="carregando || !podeExportar">Exportar Excel</button>
                            </div>
                        </div>
                    </div>

                    <p x-show="erro" x-text="erro" class="mt-4 text-sm font-semibold text-rose-600"></p>
                </div>

                    <div class="rounded-[22px] border border-slate-200 bg-white shadow-sm overflow-hidden">
                        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex flex-col md:flex-row md:items-center md:justify-between gap-2">
                            <div>
                                <h3 class="text-base font-black uppercase tracking-[0.08em] text-slate-700">Tabela Detalhada</h3>
                                <p class="text-[13px] font-semibold text-slate-400">Auditoria completa dos lancamentos filtrados</p>
                            </div>
                            <div class="text-[13px] font-black uppercase tracking-[0.06em] text-slate-500">
                                <span x-text="`Pagina ${detalhes.pagina} de ${detalhes.total_paginas}`"></span>
                            </div>
                        </div>
                        <div class="max-h-[430px] overflow-auto">
                            <table class="w-full min-w-[900px] table-fixed text-[12px]">
                                <thead class="text-[9px] uppercase font-black tracking-[0.08em] text-slate-400 border-b border-slate-200 bg-white sticky top-0 z-10">
                                    <tr>
                                        <th class="px-2 py-2 text-left w-[68px]">Data</th>
                                        <th class="px-2 py-2 text-left w-[74px]">Natureza</th>
                                        <th class="px-2 py-2 text-left w-[84px]">Categoria</th>
                                        <th class="px-2 py-2 text-left w-[110px]">Tipo</th>
                                        <th class="px-2 py-2 text-left">Descricao</th>
                                        <th class="px-2 py-2 text-right w-[84px]">Valor</th>
                                        <th class="px-2 py-2 text-left w-[64px]">Forma</th>
                                        <th class="px-2 py-2 text-left w-[56px]">Parcel.</th>
                                        <th class="px-2 py-2 text-left w-[62px]">Parcela</th>
                                        <th class="px-2 py-2 text-left w-[102px]">Colaborador</th>
                                        <th class="px-2 py-2 text-left w-[98px]">Criado em</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <template x-for="item in detalhes.registros" :key="item.id">
                                        <tr class="hover:bg-slate-50">
                                            <td class="px-1.5 py-1.5 whitespace-nowrap text-[12px]" x-text="formatarData(item.data_movimento)"></td>
                                            <td class="px-1.5 py-1.5 uppercase font-bold truncate text-[12px]" :class="item.natureza === 'saida' ? 'text-rose-600' : 'text-emerald-700'" x-text="item.natureza"></td>
                                            <td class="px-1.5 py-1.5 truncate text-[12px]" :title="item.tipo_categoria" x-text="item.tipo_categoria"></td>
                                            <td class="px-1.5 py-1.5 truncate text-[12px]" :title="item.tipo_item" x-text="item.tipo_item"></td>
                                            <td class="px-1.5 py-1.5 text-[12px]" :title="item.descricao">
                                                <div class="line-clamp-1 overflow-hidden text-ellipsis whitespace-nowrap" x-text="item.descricao"></div>
                                            </td>
                                            <td class="px-1.5 py-1.5 text-right font-black whitespace-nowrap text-[12px]" x-text="moeda(item.valor)"></td>
                                            <td class="px-1.5 py-1.5 truncate text-[12px]" x-text="item.forma_pagamento"></td>
                                            <td class="px-1.5 py-1.5 text-[12px]" x-text="item.parcelado ? 'Sim' : 'Nao'"></td>
                                            <td class="px-1.5 py-1.5 whitespace-nowrap text-[12px]" x-text="item.parcela_label"></td>
                                            <td class="px-1.5 py-1.5 truncate text-[12px]" :title="item.colaborador" x-text="item.colaborador"></td>
                                            <td class="px-1.5 py-1.5 whitespace-nowrap text-[12px]" x-text="formatarDataHora(item.data_criacao)"></td>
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

                <div class="grid grid-cols-1 gap-2 items-start">
                        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                            <div class="px-4 py-3 border-b border-slate-200 bg-slate-50">
                                <h3 class="text-xs font-black uppercase tracking-[0.08em] text-slate-700">Resumo por Forma</h3>
                            </div>
                            <div class="max-h-[220px] overflow-auto">
                                <table class="w-full text-[12px]">
                                    <thead class="text-[9px] uppercase font-black tracking-[0.14em] text-slate-400">
                                        <tr>
                                            <th class="px-3 py-2 text-left">Forma</th>
                                            <th class="px-3 py-2 text-right">Entradas</th>
                                            <th class="px-3 py-2 text-right">Saidas</th>
                                            <th class="px-3 py-2 text-right">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <template x-for="item in resumoForma" :key="item.forma_pagamento">
                                            <tr>
                                                <td class="px-3 py-2 font-semibold text-slate-700" x-text="item.forma_pagamento"></td>
                                                <td class="px-3 py-2 text-right" x-text="moeda(item.entradas)"></td>
                                                <td class="px-3 py-2 text-right" x-text="moeda(item.saidas)"></td>
                                                <td class="px-3 py-2 text-right font-bold" x-text="moeda(item.total)"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="rounded-[22px] border border-slate-200 bg-slate-50 p-3 md:p-4">
                <div class="flex flex-col xl:flex-row xl:items-end xl:justify-between gap-3 mb-3">
                    <div>
                        <h3 class="text-xl font-black text-slate-900">Visualizacao Grafica</h3>
                        <p class="text-[9px] uppercase tracking-[0.06em] font-black text-slate-400">Ultimo bloco da pagina com filtro proprio</p>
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

            <div x-show="mostrarResumoPeriodo" x-cloak class="fixed inset-0 z-[90] flex items-center justify-center bg-slate-950/55 px-4 py-6">
                <div @click.outside="mostrarResumoPeriodo = false" class="w-full max-w-[920px] rounded-3xl border border-slate-200 bg-white shadow-2xl">
                    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                        <div>
                            <h3 class="text-base font-black text-slate-900">Resumo do Periodo</h3>
                            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-400" x-text="`${formatarData(filtros.data_inicio)} ate ${formatarData(filtros.data_fim)}`"></p>
                        </div>
                        <button type="button" @click="mostrarResumoPeriodo = false" class="rounded-xl border border-slate-200 px-3 py-2 text-[11px] font-black uppercase tracking-[0.16em] text-slate-700">Fechar</button>
                    </div>
                    <div class="space-y-4 p-5">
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

                        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-4">
                            <template x-for="forma in cardsForma" :key="forma.id">
                                <div class="rounded-2xl border border-slate-200 bg-white px-4 py-4 shadow-sm">
                                    <p class="text-[10px] uppercase font-black tracking-[0.18em] text-slate-400" x-text="forma.label"></p>
                                    <p class="mt-2 text-lg font-black text-slate-900" x-text="moeda(resumo.formas[forma.id] || 0)"></p>
                                </div>
                            </template>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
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
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>

