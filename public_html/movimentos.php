<?php
declare(strict_types=1);
require_once __DIR__ . '/../libs/PageAuth.php';
require_once __DIR__ . '/../config/config.php';

$currentUser = requirePageLogin();
$activeTab = 'movimentos';
$pageTitle = 'Movimentos | ' . APP_NAME;
require __DIR__ . '/partials/header.php';
?>

<section x-data="appMovimentos()" x-init="init()" class="space-y-6">
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <aside class="xl:col-span-4">
            <div class="bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden sticky top-24">
                <div class="p-4 text-white font-bold text-xs uppercase tracking-widest text-center bg-gradient-to-r from-sky-700 to-cyan-500">Novo Lancamento</div>
                <form class="p-5 space-y-3" @submit.prevent="salvarNovo()" novalidate>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" class="py-1 rounded font-bold text-xs" :class="formNovo.natureza === 'entrada' ? 'bg-emerald-500 text-white' : 'bg-slate-100 text-slate-500'" @click="formNovo.natureza='entrada'; if (formNovo.tipo_categoria === '') formNovo.tipo_categoria='Mensalidade'">Entrada</button>
                        <button type="button" class="py-2 rounded font-bold text-xs" :class="formNovo.natureza === 'saida' ? 'bg-rose-500 text-white' : 'bg-slate-100 text-slate-500'" @click="formNovo.natureza='saida'; formNovo.parcelado=false; formNovo.tipo_categoria='Saida'">Saida</button>
                    </div>

                    <div x-show="formNovo.natureza === 'entrada'" x-cloak>
                        <label class="text-[10px] font-black uppercase text-slate-500">Tipo</label>
                        <select x-model="formNovo.tipo_categoria" class="w-full border rounded p-2">
                            <option>Mensalidade</option>
                            <option>Cancelamento</option>
                            <option>Trancamento</option>
                            <option>Plano Flex</option>
                            <option>Matricula</option>
                            <option>Outros</option>
                        </select>
                    </div>

                    <div x-show="formNovo.natureza === 'entrada' && formNovo.tipo_categoria === 'Outros'" x-cloak>
                        <label class="text-[10px] font-black uppercase text-slate-500">Tipo personalizado</label>
                        <input type="text" x-model="formNovo.tipo_personalizado" class="w-full border rounded p-2" placeholder="Informe o tipo">
                    </div>

                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-500">Descricao</label>
                        <input type="text" x-model="formNovo.descricao" required class="w-full border rounded p-2">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="text-[10px] font-black uppercase text-slate-500">Valor</label>
                            <input type="number" step="0.01" min="0.01" x-model="formNovo.valor" required class="w-full border rounded p-2">
                        </div>
                        <div>
                            <label class="text-[10px] font-black uppercase text-slate-500">Data</label>
                            <input type="date" x-model="formNovo.data_movimento" required class="w-full border rounded p-2">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="text-[10px] font-black uppercase text-slate-500">Forma</label>
                            <select x-model="formNovo.forma_pagamento" class="w-full border rounded p-2" @change="if (formNovo.forma_pagamento !== 'Credito') formNovo.parcelado = false">
                                <option>Pix</option>
                                <option>Dinheiro</option>
                                <option>Deposito</option>
                                <option>Debito</option>
                                <option>Credito</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-[10px] font-black uppercase text-slate-500">Colaborador</label>
                            <input type="text" :value="usuarioNome" disabled class="w-full border rounded p-2 bg-slate-100 text-slate-600">
                        </div>
                    </div>

                    <div class="rounded-lg border p-3 bg-slate-50">
                        <label class="flex items-center gap-2 text-xs font-semibold">
                            <input type="checkbox" x-model="formNovo.parcelado" :disabled="formNovo.forma_pagamento !== 'Credito' || formNovo.natureza !== 'entrada'">
                            Parcelado (somente credito)
                        </label>
                        <div x-show="formNovo.parcelado" x-cloak class="mt-2">
                            <label class="text-[10px] font-black uppercase text-slate-500">Total de parcelas</label>
                            <input type="number" min="2" max="24" x-model="formNovo.total_parcelas" class="w-full border rounded p-2">
                        </div>
                    </div>

                    <div class="flex justify-center">
                        <button type="submit" :disabled="salvandoNovo" class="w-full bg-sky-700 text-white font-black py-3 rounded-xl uppercase tracking-wide hover:bg-sky-800 disabled:opacity-60 disabled:cursor-not-allowed" x-text="salvandoNovo ? 'Processando...' : 'Salvar Movimento'"></button>
                    </div>
                    <p x-show="mensagem" x-text="mensagem" class="text-xs text-center text-emerald-700 font-semibold"></p>
                    <p x-show="erro" x-text="erro" class="text-xs text-center text-rose-700 font-semibold"></p>
                </form>
            </div>
        </aside>

        <div class="xl:col-span-8 space-y-4">
            <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200">
                <div class="flex justify-between items-center">
                    <label class="text-xs font-bold uppercase text-slate-500">Data:</label>
                    <input type="date" x-model="dataFiltro" @change="carregar()" class="border rounded-lg px-3 py-2 font-semibold text-sky-700">
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <table class="w-full text-sm table-fixed">
                    <thead class="bg-slate-50 text-slate-500 text-[10px] uppercase font-black border-b">
                        <tr>
                            <th class="px-4 py-3 text-left">Data</th>
                            <th class="px-4 py-3 text-left">Natureza</th>
                            <th class="px-4 py-3 text-left">Tipo</th>
                            <th class="px-4 py-3 text-left">Descricao</th>
                            <th class="px-4 py-3 text-left">Forma</th>
                            <th class="px-4 py-3 text-left">Colaborador</th>
                            <th class="px-4 py-3 text-right">Valor</th>
                            <th class="px-4 py-3 text-right w-28">Acoes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="item in movimentos" :key="item.id">
                            <tr class="hover:bg-slate-50 align-top">
                                <td class="px-4 py-3" x-text="item.data_movimento"></td>
                                <td class="px-4 py-3 uppercase font-semibold" :class="item.natureza === 'saida' ? 'text-rose-600' : 'text-emerald-700'" x-text="item.natureza"></td>
                                <td class="px-4 py-3" x-text="item.tipo_item"></td>
                                <td class="px-4 py-3 break-words" x-text="item.descricao"></td>
                                <td class="px-4 py-3" x-text="item.forma_pagamento"></td>
                                <td class="px-4 py-3 break-words" x-text="item.colaborador"></td>
                                <td class="px-4 py-3 text-right font-black" x-text="moeda(parseFloat(item.valor))"></td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-2">
                                        <button type="button" @click="prepararEdicao(item)" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-sky-200 bg-sky-50 text-sky-700 transition hover:bg-sky-100 hover:border-sky-300" title="Editar lancamento" aria-label="Editar lancamento">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4">
                                                <path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zm14.71-9.04a1.003 1.003 0 0 0 0-1.42l-2.5-2.5a1.003 1.003 0 0 0-1.42 0l-1.96 1.96 3.75 3.75 2.13-1.79z"/>
                                            </svg>
                                        </button>
                                        <button type="button" @click="prepararExclusao(item)" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-rose-200 bg-rose-50 text-rose-700 transition hover:bg-rose-100 hover:border-rose-300" title="Excluir lancamento" aria-label="Excluir lancamento">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4">
                                                <path d="M6 7h12l-1 14H7L6 7zm3-3h6l1 2H8l1-2z"/>
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="movimentos.length === 0">
                            <td colspan="8" class="px-4 py-8 text-center text-slate-400">Sem lancamentos para esta data.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="rounded-3xl border border-slate-200 bg-white shadow-xl overflow-hidden">
        <div class="grid grid-cols-1 md:grid-cols-3">
            <div class="px-6 py-5 border-b md:border-b-0 md:border-r border-slate-200 bg-sky-50/80">
                <p class="text-[10px] uppercase font-black tracking-[0.2em] text-sky-600">Entrada</p>
                <p class="mt-2 text-3xl font-black text-sky-900" x-text="moeda(resumo.entradas)"></p>
            </div>
            <div class="px-6 py-5 border-b md:border-b-0 md:border-r border-slate-200 bg-rose-50/80">
                <p class="text-[10px] uppercase font-black tracking-[0.2em] text-rose-500">Saida</p>
                <p class="mt-2 text-3xl font-black text-rose-700" x-text="moeda(resumo.saidas)"></p>
            </div>
            <div class="px-6 py-5 bg-gradient-to-r from-sky-700 to-cyan-500 text-white">
                <p class="text-[10px] uppercase font-black tracking-[0.2em] opacity-90">Saldo do Dia</p>
                <p class="mt-2 text-3xl font-black" x-text="moeda(resumo.saldo)"></p>
            </div>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-5 bg-slate-950 text-white">
            <div class="px-5 py-4 border-t border-white/10 md:border-r border-white/10">
                <p class="text-[10px] uppercase font-black tracking-[0.18em] text-cyan-200">Dinheiro</p>
                <p class="mt-2 text-xl font-black" x-text="moeda(resumo.detalhado.dinheiro || 0)"></p>
            </div>
            <div class="px-5 py-4 border-t border-white/10 md:border-r border-white/10">
                <p class="text-[10px] uppercase font-black tracking-[0.18em] text-cyan-200">Deposito</p>
                <p class="mt-2 text-xl font-black" x-text="moeda(resumo.detalhado.deposito || 0)"></p>
            </div>
            <div class="px-5 py-4 border-t border-white/10 md:border-r border-white/10">
                <p class="text-[10px] uppercase font-black tracking-[0.18em] text-cyan-200">Pix</p>
                <p class="mt-2 text-xl font-black" x-text="moeda(resumo.detalhado.pix || 0)"></p>
            </div>
            <div class="px-5 py-4 border-t border-white/10 md:border-r border-white/10">
                <p class="text-[10px] uppercase font-black tracking-[0.18em] text-cyan-200">Cartao Debito</p>
                <p class="mt-2 text-xl font-black" x-text="moeda(resumo.detalhado.debito || 0)"></p>
            </div>
            <div class="px-5 py-4 border-t border-white/10">
                <p class="text-[10px] uppercase font-black tracking-[0.18em] text-cyan-200">Cartao Credito</p>
                <p class="mt-2 text-xl font-black" x-text="moeda(resumo.detalhado.credito || 0)"></p>
            </div>
        </div>
    </div>

    <div x-show="modalEdicaoAberto" x-cloak x-transition.opacity class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/50 p-4" @keydown.escape.window="cancelarEdicao()">
        <div class="absolute inset-0" @click="cancelarEdicao()"></div>
        <div class="relative w-full max-w-2xl rounded-3xl border border-slate-200 bg-white shadow-2xl overflow-hidden">
            <div class="bg-gradient-to-r from-sky-800 to-cyan-500 px-6 py-4 text-white">
                <p class="text-[11px] uppercase tracking-[0.24em] font-black text-cyan-100">Edicao Rapida</p>
                <h3 class="mt-1 text-2xl font-black tracking-tight">Atualizar Lancamento</h3>
            </div>
            <form class="p-6 space-y-4" @submit.prevent="salvarEdicao()" novalidate>
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-700">
                    Ajuste os dados e confirme a atualizacao deste lancamento.
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" class="py-2 rounded font-bold text-xs" :class="formEdicao.natureza === 'entrada' ? 'bg-emerald-500 text-white' : 'bg-slate-100 text-slate-500'" @click="formEdicao.natureza='entrada'; if (formEdicao.tipo_categoria === '') formEdicao.tipo_categoria='Mensalidade'">Entrada</button>
                    <button type="button" class="py-2 rounded font-bold text-xs" :class="formEdicao.natureza === 'saida' ? 'bg-rose-500 text-white' : 'bg-slate-100 text-slate-500'" @click="formEdicao.natureza='saida'; formEdicao.parcelado=false; formEdicao.tipo_categoria='Saida'">Saida</button>
                </div>
                <div x-show="formEdicao.natureza === 'entrada'" x-cloak>
                    <label class="text-[10px] font-black uppercase text-slate-500">Tipo</label>
                    <select x-model="formEdicao.tipo_categoria" class="w-full border rounded p-2">
                        <option>Mensalidade</option>
                        <option>Cancelamento</option>
                        <option>Trancamento</option>
                        <option>Plano Flex</option>
                        <option>Matricula</option>
                        <option>Outros</option>
                    </select>
                </div>
                <div x-show="formEdicao.natureza === 'entrada' && formEdicao.tipo_categoria === 'Outros'" x-cloak>
                    <label class="text-[10px] font-black uppercase text-slate-500">Tipo personalizado</label>
                    <input type="text" x-model="formEdicao.tipo_personalizado" class="w-full border rounded p-2" placeholder="Informe o tipo">
                </div>
                <div>
                    <label class="text-[10px] font-black uppercase text-slate-500">Descricao</label>
                    <input type="text" x-model="formEdicao.descricao" required class="w-full border rounded p-2">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-500">Valor</label>
                        <input type="number" step="0.01" min="0.01" x-model="formEdicao.valor" required class="w-full border rounded p-2">
                    </div>
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-500">Data</label>
                        <input type="date" x-model="formEdicao.data_movimento" required class="w-full border rounded p-2">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-500">Forma</label>
                        <select x-model="formEdicao.forma_pagamento" class="w-full border rounded p-2" @change="if (formEdicao.forma_pagamento !== 'Credito') formEdicao.parcelado = false">
                            <option>Pix</option>
                            <option>Dinheiro</option>
                            <option>Deposito</option>
                            <option>Debito</option>
                            <option>Credito</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-[10px] font-black uppercase text-slate-500">Colaborador</label>
                        <input type="text" :value="usuarioNome" disabled class="w-full border rounded p-2 bg-slate-100 text-slate-600">
                    </div>
                </div>
                <div class="rounded-lg border p-3 bg-slate-50">
                    <label class="flex items-center gap-2 text-xs font-semibold">
                        <input type="checkbox" x-model="formEdicao.parcelado" :disabled="formEdicao.forma_pagamento !== 'Credito' || formEdicao.natureza !== 'entrada'">
                        Parcelado (somente credito)
                    </label>
                    <div x-show="formEdicao.parcelado" x-cloak class="mt-2">
                        <label class="text-[10px] font-black uppercase text-slate-500">Total de parcelas</label>
                        <input type="number" min="2" max="24" x-model="formEdicao.total_parcelas" class="w-full border rounded p-2">
                    </div>
                </div>
                <p x-show="erro" x-text="erro" class="text-sm text-center text-rose-700 font-semibold"></p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                    <button type="button" @click="salvarEdicao()" :disabled="salvandoEdicao" class="w-full bg-sky-700 text-white font-black py-3 rounded-xl uppercase tracking-wide hover:bg-sky-800 disabled:opacity-60 disabled:cursor-not-allowed" x-text="salvandoEdicao ? 'Atualizando...' : 'Atualizar Movimento'"></button>
                    <button type="button" @click="cancelarEdicao()" class="w-full bg-slate-100 text-slate-700 font-black py-3 rounded-xl uppercase tracking-wide hover:bg-slate-200">Cancelar</button>
                </div>
            </form>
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
