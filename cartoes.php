<?php
declare(strict_types=1);
$appRoot = is_dir(__DIR__ . '/libs') ? __DIR__ : dirname(__DIR__);
require_once $appRoot . '/libs/PageAuth.php';
require_once $appRoot . '/config/config.php';

$currentUser = requirePageLogin();
$activeTab = 'cartoes';
$pageTitle = 'Cartoes | ' . APP_NAME;
require __DIR__ . '/partials/header.php';
?>

<section x-data="appCartoes()" x-init="init()" class="space-y-6">
    <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200 flex justify-end">
        <input type="date" x-model="dataRef" @change="carregar()" class="border rounded-lg px-3 py-2 font-semibold text-sky-700">
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-gradient-to-br from-sky-700 to-cyan-500 p-8 rounded-2xl text-white shadow-xl">
            <p class="text-xs uppercase tracking-widest opacity-90 font-bold">Recorrencia do Mes</p>
            <h3 class="text-5xl font-black mt-2" x-text="moeda(resumo.mes)"></h3>
            <p class="text-xs mt-3 opacity-90">Parcelas de credito previstas no mes selecionado.</p>
        </div>

        <div class="bg-slate-900 p-8 rounded-2xl text-white shadow-xl border-t-8 border-sky-400">
            <p class="text-xs uppercase tracking-widest opacity-80 font-bold text-sky-300">Carteira Total Futura</p>
            <h3 class="text-5xl font-black mt-2" x-text="moeda(resumo.total)"></h3>
            <p class="text-xs mt-3 opacity-80">Total ainda a receber em credito.</p>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-200">
            <p x-show="erro" x-text="erro" class="mt-2 text-xs text-rose-600 font-semibold"></p>
            <h3 class="text-sm font-black uppercase text-slate-700">Historico de Vendas no Cartao</h3>
        </div>
        <table class="w-full text-xs md:text-sm table-fixed">
            <thead class="bg-slate-50 text-[10px] uppercase font-black text-slate-500 border-b">
                <tr>
                    <th class="px-3 py-3 text-left">Data Venda</th>
                    <th class="px-3 py-3 text-left">Data Termino</th>
                    <th class="px-3 py-3 text-left">Parcelas</th>
                    <th class="px-3 py-3 text-left">Valor/Parcela</th>
                    <th class="px-3 py-3 text-left">Valor Total</th>
                    <th class="px-3 py-3 text-left">Valor Recebido</th>
                    <th class="px-3 py-3 text-left">Valor Falta</th>
                    <th class="px-3 py-3 text-left">Tipo</th>
                    <th class="px-3 py-3 text-left">Descricao</th>
                    <th class="px-3 py-3 text-left">Colaborador</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <template x-for="item in historico" :key="`${item.data_venda}-${item.descricao}-${item.colaborador}-${item.valor_total}`">
                    <tr class="hover:bg-slate-50">
                        <td class="px-3 py-3" x-text="formatarData(item.data_venda)"></td>
                        <td class="px-3 py-3" x-text="formatarData(item.data_termino)"></td>
                        <td class="px-3 py-3" x-text="item.total_parcelas"></td>
                        <td class="px-3 py-3 font-semibold" x-text="moeda(item.valor_parcela)"></td>
                        <td class="px-3 py-3 font-semibold" x-text="moeda(item.valor_total)"></td>
                        <td class="px-3 py-3 text-emerald-700 font-semibold" x-text="moeda(item.valor_recebido)"></td>
                        <td class="px-3 py-3 text-rose-700 font-semibold" x-text="moeda(item.valor_falta)"></td>
                        <td class="px-3 py-3" x-text="item.tipo_item"></td>
                        <td class="px-3 py-3 break-words" x-text="item.descricao"></td>
                        <td class="px-3 py-3 break-words" x-text="item.colaborador"></td>
                    </tr>
                </template>
                <tr x-show="!historico || historico.length === 0">
                    <td colspan="10" class="px-4 py-8 text-center text-slate-400">Nenhuma venda em cartao encontrada.</td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
