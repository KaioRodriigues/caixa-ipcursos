<?php
declare(strict_types=1);

$appRoot = is_dir(__DIR__ . '/libs') ? __DIR__ : dirname(__DIR__);
require_once $appRoot . '/libs/Auth.php';
Auth::boot();
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Cache-Control: post-check=0, pre-check=0', false);
    header('Pragma: no-cache');
    header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
}
if (Auth::user()) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate, max-age=0">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Login | IP Cursos</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="min-h-screen bg-gradient-to-br from-sky-900 via-sky-700 to-cyan-500 flex items-center justify-center p-4" x-data="appLogin()">
    <div class="w-full max-w-md bg-white/95 rounded-2xl shadow-2xl border border-white/30 p-6 space-y-5">
        <div class="rounded-2xl border border-sky-100 bg-gradient-to-r from-sky-50 via-white to-cyan-50 p-4 shadow-sm">
            <div class="flex items-center gap-3">
                <img src="contents/logo-removebg-preview.png" alt="Logo" class="h-16 w-auto">
                <div class="min-w-0">
                    <h1 class="text-2xl font-black text-slate-900">IP Cursos</h1>
                    <div class="mt-1 flex flex-wrap items-center gap-2 text-sm font-bold uppercase tracking-[0.18em] text-slate-500">
                        <span>Unidade</span>
                        <span class="h-1 w-1 rounded-full bg-sky-400"></span>
                        <span class="text-base text-sky-700">Irece</span>
                    </div>
                </div>
            </div>
        </div>

        <form @submit.prevent="entrar()" class="space-y-4">
            <div>
                <label class="text-xs font-black uppercase text-slate-500">Usuario</label>
                <input type="text" name="usuario" x-model="usuario" @input="email = $event.target.value" required class="w-full border border-slate-300 rounded-lg p-3" placeholder="Digite seu usuario">
            </div>
            <div>
                <label class="text-xs font-black uppercase text-slate-500">Senha</label>
                <div class="relative">
                    <input :type="mostrarSenha ? 'text' : 'password'" name="senha" x-model="senha" required class="w-full border border-slate-300 rounded-lg p-3 pr-16" placeholder="Digite sua senha">
                    <button type="button" @click="mostrarSenha = !mostrarSenha" class="absolute inset-y-0 right-0 px-4 text-xs font-black uppercase text-slate-500 hover:text-sky-700" x-text="mostrarSenha ? 'Ocultar' : 'Ver'"></button>
                </div>
            </div>
            <button class="w-full bg-sky-700 hover:bg-sky-800 text-white py-3 rounded-lg font-black uppercase">Entrar</button>
            <p x-show="erro" x-text="erro" class="text-sm text-rose-700 font-semibold"></p>
        </form>

        <div class="text-xs text-slate-500 border-t pt-4">
            Sistema Financeiro IP Cursos <span class="font-bold">Acesso restrito a usuarios autorizados.</span>
        </div>
    </div>

    <?php
    $appJsPath = __DIR__ . '/assets/js/app.js';
    $appJsVersion = is_file($appJsPath) ? (string)filemtime($appJsPath) : '1';
    ?>
    <script src="assets/js/app.js?v=<?= htmlspecialchars($appJsVersion) ?>"></script>
</body>
</html>
