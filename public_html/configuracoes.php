<?php
declare(strict_types=1);
require_once __DIR__ . '/../libs/PageAuth.php';
require_once __DIR__ . '/../config/config.php';

$currentUser = requirePageLogin();
$activeTab = 'configuracoes';
$pageTitle = 'Configuracoes | ' . APP_NAME;
require __DIR__ . '/partials/header.php';
?>

<section x-data="appConfiguracoes()" x-init="init()" class="max-w-4xl mx-auto space-y-6">
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 space-y-4">
        <h1 class="text-xl font-black text-slate-900 uppercase tracking-tight">Configuracao OneDrive Local</h1>
        <p class="text-sm text-slate-600">Configure uma vez por computador/navegador a pasta sincronizada do OneDrive que contem os arquivos <span class="font-bold">Caixa_YYYY.xlsx</span>.</p>

        <div class="flex flex-wrap items-center gap-3">
            <button @click="configurarPastaOneDrive()" type="button" class="px-4 py-2 rounded-lg text-sm font-bold uppercase bg-sky-600 text-white hover:bg-sky-700">Selecionar pasta OneDrive</button>
            <button @click="sincronizarDiaAtualNoExcel()" type="button" class="px-4 py-2 rounded-lg text-sm font-bold uppercase bg-emerald-600 text-white hover:bg-emerald-700" :disabled="!excelDisponivel || !excelConfigurado">Testar sincronizacao do dia</button>
        </div>

        <div class="rounded-xl border p-4 bg-slate-50 space-y-2">
            <p class="text-xs uppercase font-black text-slate-500">Status</p>
            <p class="text-sm font-semibold" :class="excelConfigurado ? 'text-emerald-700' : 'text-amber-700'" x-text="excelStatus"></p>
            <p x-show="mensagem" x-text="mensagem" class="text-sm text-emerald-700 font-semibold"></p>
            <p x-show="erro" x-text="erro" class="text-sm text-rose-700 font-semibold"></p>
        </div>
    </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
