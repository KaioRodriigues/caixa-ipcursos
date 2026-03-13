<?php
declare(strict_types=1);

require_once __DIR__ . '/../libs/Auth.php';
Auth::boot();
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
    <title>Login | IP Cursos</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="min-h-screen bg-gradient-to-br from-sky-900 via-sky-700 to-cyan-500 flex items-center justify-center p-4" x-data="appLogin()">
    <div class="w-full max-w-md bg-white/95 rounded-2xl shadow-2xl border border-white/30 p-6 space-y-5">
        <div class="flex items-center gap-3">
            <img src="contents/logo-removebg-preview.png" alt="Logo" class="h-16 w-auto">
            <div>
                <h1 class="text-2xl font-black text-slate-900">IP Cursos</h1>
                <p class="text-xs uppercase tracking-widest text-slate-500">Acesso ao Sistema Financeiro</p>
            </div>
        </div>

        <form @submit.prevent="entrar()" class="space-y-4">
            <div>
                <label class="text-xs font-black uppercase text-slate-500">E-mail</label>
                <input type="email" x-model="email" required class="w-full border border-slate-300 rounded-lg p-3" placeholder="Colaborador@Ipcursos.com.br">
            </div>
            <div>
                <label class="text-xs font-black uppercase text-slate-500">Senha</label>
                <input type="password" x-model="senha" required class="w-full border border-slate-300 rounded-lg p-3" placeholder="••••••••">
            </div>
            <button class="w-full bg-sky-700 hover:bg-sky-800 text-white py-3 rounded-lg font-black uppercase">Entrar</button>
            <p x-show="erro" x-text="erro" class="text-sm text-rose-700 font-semibold"></p>
        </form>

        <div class="text-xs text-slate-500 border-t pt-4">
            Sistema Financeiro IP Cursos <span class="font-bold">Acesso restrito a usuários autorizados.</span>  <span class="font-bold"> </span>
        </div>
    </div>

    <script src="assets/js/app.js"></script>
</body>
</html>
