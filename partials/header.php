<?php
declare(strict_types=1);

if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Cache-Control: post-check=0, pre-check=0', false);
    header('Pragma: no-cache');
    header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
}

$activeTab = $activeTab ?? 'movimentos';
$pageTitle = $pageTitle ?? APP_NAME;
$currentUser = $currentUser ?? null;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate, max-age=0">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --brand-900: #0f4f8f;
            --brand-700: #1a6fb6;
            --brand-600: #2a90d6;
            --brand-500: #42ace8;
            --brand-400: #78c9f3;
        }
        [x-cloak] { display: none !important; }
        .active-menu { border-bottom: 4px solid #37aceb; color: #fff !important; background: rgba(255,255,255,0.10); }
        .bg-caixa { background: linear-gradient(120deg, var(--brand-700), var(--brand-500), var(--brand-400)); }
        body {
            background:
                radial-gradient(circle at 10% 10%, rgba(28,132,214,0.12), transparent 30%),
                radial-gradient(circle at 90% 5%, rgba(55,172,235,0.15), transparent 26%),
                #f4f8fc;
        }
        .logo-chip {
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255,255,255,0.34);
            backdrop-filter: blur(6px);
        }
    </style>
</head>
<body class="text-slate-800" data-page="<?= htmlspecialchars($activeTab) ?>">
<header class="bg-caixa text-white shadow-lg" x-data="appHeader()" x-init="init()">
    <div class="max-w-[1600px] mx-auto px-4 py-3 flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
        <a href="movimentos.php" class="flex items-center gap-3 logo-chip rounded-xl px-3 py-2">
            <img src="contents/logo-removebg-preview.png" alt="Logo IP Cursos" class="h-12 w-auto" onerror="this.style.display='none'">
            <div class="leading-tight">
                <div class="font-black text-lg tracking-tight text-white drop-shadow-[0_1px_1px_rgba(0,0,0,0.35)]">IP Cursos Profissionalizante</div>
                <div class="text-[11px] uppercase tracking-widest text-white/95">Unidade - Irece</div>
            </div>
        </a>

        <div class="flex w-full flex-col gap-2 xl:w-auto xl:items-end">
            <div class="w-full overflow-x-auto xl:overflow-visible">
                <nav class="flex min-w-max items-center text-xs font-bold uppercase gap-1 pb-1 xl:min-w-0 xl:flex-wrap">
                <a href="movimentos.php" class="px-3 h-10 rounded-lg flex items-center hover:bg-white/10 <?= $activeTab === 'movimentos' ? 'active-menu' : '' ?>">Movimentos</a>
                <a href="caixa.php" class="px-3 h-10 rounded-lg flex items-center hover:bg-white/10 <?= $activeTab === 'caixa' ? 'active-menu' : '' ?>">Fechamento de Caixa</a>
                <a href="cartoes.php" class="px-3 h-10 rounded-lg flex items-center hover:bg-white/10 <?= $activeTab === 'cartoes' ? 'active-menu' : '' ?>">Cartoes</a>
                <a href="relatorios.php" class="px-3 h-10 rounded-lg flex items-center hover:bg-white/10 <?= $activeTab === 'relatorios' ? 'active-menu' : '' ?>">Relatorios</a>
                <?php if (($currentUser['perfil'] ?? '') === 'admin'): ?>
                    <a href="financeiro.php" class="px-3 h-10 rounded-lg flex items-center hover:bg-white/10 <?= $activeTab === 'financeiro' ? 'active-menu' : '' ?>">Gerenciamento Financeiro</a>
                <?php endif; ?>
                <a href="configuracoes.php" class="px-3 h-10 rounded-lg flex items-center hover:bg-white/10 <?= $activeTab === 'configuracoes' ? 'active-menu' : '' ?>">Configuracoes</a>
                <a href="logout.php" class="px-3 h-10 rounded-lg bg-white/10 hover:bg-white/20 flex items-center text-xs font-bold uppercase">Sair</a>
                </nav>
            </div>
        </div>
    </div>
    <?php if ($currentUser): ?>
    <div class="max-w-[1600px] mx-auto px-4 pb-3 flex flex-col md:flex-row md:items-center md:justify-between gap-2 text-xs opacity-95">
        <div>
            Logado como <span class="font-bold"><?= htmlspecialchars((string)$currentUser['nome']) ?></span> (<?= htmlspecialchars((string)$currentUser['perfil']) ?>)
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-[11px] font-bold uppercase tracking-[0.18em]" :class="statusCaixaClasses()">
                <span x-text="turnoCaixaLabel()"></span>
                <span class="opacity-70">|</span>
                <span x-text="statusCaixaLabel()"></span>
            </div>
            <button
                type="button"
                @click="abrirCaixaHeader()"
                :disabled="carregandoAcaoCaixa || !podeAbrirCaixaHeader()"
                :class="!podeAbrirCaixaHeader() ? 'opacity-40 cursor-not-allowed' : ''"
                class="rounded-full border border-emerald-300/40 bg-emerald-500 px-3 py-1.5 text-[11px] font-bold uppercase tracking-[0.16em] text-white hover:bg-emerald-600 disabled:opacity-60"
            >
                Abrir Caixa
            </button>
            <button
                type="button"
                @click="fecharCaixaHeader()"
                :disabled="carregandoAcaoCaixa || !podeFecharCaixaHeader()"
                :class="!podeFecharCaixaHeader() ? 'opacity-40 cursor-not-allowed' : ''"
                class="rounded-full border border-rose-300/40 bg-rose-500 px-3 py-1.5 text-[11px] font-bold uppercase tracking-[0.16em] text-white hover:bg-rose-600 disabled:opacity-60"
            >
                Fechar Caixa
            </button>
        </div>
    </div>
    <?php endif; ?>
</header>
<main class="max-w-[1600px] mx-auto px-3 py-4 lg:px-4 lg:py-6">
