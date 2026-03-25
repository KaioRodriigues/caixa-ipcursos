<?php
declare(strict_types=1);

$appRoot = is_dir(__DIR__ . '/libs') ? __DIR__ : dirname(__DIR__);
require_once $appRoot . '/libs/PageAuth.php';
require_once $appRoot . '/config/config.php';

$user = requirePageLogin();

$activeTab = 'configuracoes';
$pageTitle = 'Trocar Senha | ' . APP_NAME;
require __DIR__ . '/partials/header.php';
?>
<section x-data="appTrocarSenha()" class="max-w-xl mx-auto">
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 space-y-4">
        <h1 class="text-xl font-black uppercase text-slate-900">Troca de Senha Obrigatoria</h1>
        <p class="text-sm text-slate-600">Por seguranca, altere sua senha antes de continuar.</p>

        <form @submit.prevent="salvar()" class="space-y-3">
            <div>
                <label class="text-xs font-black uppercase text-slate-500">Senha Atual</label>
                <input type="password" x-model="senhaAtual" required class="w-full border border-slate-300 rounded-lg p-3">
            </div>
            <div>
                <label class="text-xs font-black uppercase text-slate-500">Nova Senha</label>
                <input type="password" x-model="novaSenha" required class="w-full border border-slate-300 rounded-lg p-3">
            </div>
            <button class="w-full bg-sky-700 text-white py-3 rounded-lg font-black uppercase">Atualizar Senha</button>
            <p x-show="mensagem" x-text="mensagem" class="text-sm text-emerald-700 font-semibold"></p>
            <p x-show="erro" x-text="erro" class="text-sm text-rose-700 font-semibold"></p>
        </form>
    </div>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
