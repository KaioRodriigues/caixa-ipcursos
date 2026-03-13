<?php
declare(strict_types=1);

require_once __DIR__ . '/../libs/PageAuth.php';
require_once __DIR__ . '/../config/config.php';

$user = requirePageLogin(true);

$activeTab = 'colaboradores';
$pageTitle = 'Colaboradores | ' . APP_NAME;
require __DIR__ . '/partials/header.php';
?>

<section x-data="appColaboradores()" x-init="init()" class="space-y-6">
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 space-y-4">
        <h1 class="text-xl font-black uppercase text-slate-900">Gestao de Colaboradores</h1>

        <form @submit.prevent="salvar()" class="grid grid-cols-1 md:grid-cols-6 gap-3">
            <input type="hidden" x-model="form.id">
            <div class="md:col-span-2">
                <label class="text-[10px] font-black uppercase text-slate-500">Nome</label>
                <input x-model="form.nome" required class="w-full border rounded p-2">
            </div>
            <div class="md:col-span-2">
                <label class="text-[10px] font-black uppercase text-slate-500">Email</label>
                <input type="email" x-model="form.email" required class="w-full border rounded p-2">
            </div>
            <div>
                <label class="text-[10px] font-black uppercase text-slate-500">Perfil</label>
                <select x-model="form.perfil" class="w-full border rounded p-2">
                    <option value="colaborador">Colaborador</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <div>
                <label class="text-[10px] font-black uppercase text-slate-500">Ativo</label>
                <select x-model="form.ativo" class="w-full border rounded p-2">
                    <option :value="1">Sim</option>
                    <option :value="0">Nao</option>
                </select>
            </div>
            <div class="md:col-span-3">
                <label class="text-[10px] font-black uppercase text-slate-500">Senha (obrigatoria ao criar)</label>
                <input type="password" x-model="form.senha" class="w-full border rounded p-2">
            </div>
            <div class="md:col-span-2 flex items-center gap-2 mt-5">
                <input type="checkbox" x-model="form.forcar_troca_senha">
                <span class="text-xs font-semibold text-slate-600">Forcar troca no proximo login</span>
            </div>
            <div class="md:col-span-1">
                <button class="w-full mt-5 bg-sky-700 text-white py-2 rounded font-bold uppercase text-xs">Salvar</button>
            </div>
        </form>

        <p x-show="mensagem" x-text="mensagem" class="text-sm text-emerald-700 font-semibold"></p>
        <p x-show="erro" x-text="erro" class="text-sm text-rose-700 font-semibold"></p>
    </div>

    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-auto">
        <table class="w-full min-w-[900px] text-sm">
            <thead class="bg-slate-50 text-[10px] uppercase font-black text-slate-500 border-b">
                <tr>
                    <th class="px-3 py-3 text-left">Nome</th>
                    <th class="px-3 py-3 text-left">Email</th>
                    <th class="px-3 py-3 text-left">Perfil</th>
                    <th class="px-3 py-3 text-left">Ativo</th>
                    <th class="px-3 py-3 text-left">Troca Senha</th>
                    <th class="px-3 py-3 text-right">Acoes</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <template x-for="u in usuarios" :key="u.id">
                    <tr>
                        <td class="px-3 py-3" x-text="u.nome"></td>
                        <td class="px-3 py-3" x-text="u.email"></td>
                        <td class="px-3 py-3 uppercase text-xs font-bold" x-text="u.perfil"></td>
                        <td class="px-3 py-3" x-text="Number(u.ativo) === 1 ? 'Sim' : 'Nao'"></td>
                        <td class="px-3 py-3" x-text="Number(u.forcar_troca_senha) === 1 ? 'Sim' : 'Nao'"></td>
                        <td class="px-3 py-3 text-right space-x-2">
                            <button @click="editar(u)" class="text-sky-700 font-bold">Editar</button>
                            <button @click="alternarAtivo(u)" class="text-amber-700 font-bold" x-text="Number(u.ativo) === 1 ? 'Desativar' : 'Ativar'"></button>
                            <button @click="excluir(u)" class="text-rose-700 font-bold">Excluir</button>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
