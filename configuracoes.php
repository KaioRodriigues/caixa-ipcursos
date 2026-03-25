<?php
declare(strict_types=1);
$appRoot = is_dir(__DIR__ . '/libs') ? __DIR__ : dirname(__DIR__);
require_once $appRoot . '/libs/PageAuth.php';
require_once $appRoot . '/config/config.php';

$currentUser = requirePageLogin();
$activeTab = 'configuracoes';
$pageTitle = 'Configuracoes | ' . APP_NAME;
require __DIR__ . '/partials/header.php';
?>

<section x-data="appConfiguracoes()" x-init="init()" class="space-y-6">
    <div class="rounded-[30px] border border-slate-200 bg-white shadow-xl overflow-hidden">
        <div class="border-b border-slate-200 bg-slate-50 px-5 py-4 md:px-6">
            <div class="grid grid-cols-1 gap-2 sm:flex sm:flex-row sm:flex-wrap">
                    <button
                        type="button"
                        @click="trocarAba('sincronizacao')"
                        :class="abaPainel === 'sincronizacao' ? 'bg-slate-900 text-white shadow-lg' : 'border border-slate-200 bg-white text-slate-700'"
                        class="w-full rounded-2xl px-4 py-3 text-left text-sm font-black uppercase tracking-[0.16em] transition hover:bg-slate-100 sm:w-auto"
                    >
                        Sincronizacao
                    </button>
                    <button
                        x-show="usuarioPerfil === 'admin'"
                        x-cloak
                        type="button"
                        @click="trocarAba('colaboradores')"
                        :class="abaPainel === 'colaboradores' ? 'bg-slate-900 text-white shadow-lg' : 'border border-slate-200 bg-white text-slate-700'"
                        class="w-full rounded-2xl px-4 py-3 text-left text-sm font-black uppercase tracking-[0.16em] transition hover:bg-slate-100 sm:w-auto"
                    >
                        Colaboradores
                    </button>
            </div>
        </div>

        <div class="p-4 md:p-6">
            <div x-show="abaPainel === 'sincronizacao'" class="space-y-6">
                <div class="bg-white border border-slate-200 rounded-3xl shadow-sm p-6 space-y-5">
                    <div class="space-y-2">
                        <h2 class="text-lg font-black uppercase tracking-[0.16em] text-slate-900">Sincronizacao do OneDrive Local</h2>
                        <p class="text-sm text-slate-600">
                            Configure uma vez por computador ou navegador a pasta sincronizada do OneDrive que contem os arquivos
                            <span class="font-bold">Caixa_YYYY.xlsx</span>.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <button @click="configurarPastaOneDrive()" type="button" class="px-4 py-2.5 rounded-xl text-sm font-bold uppercase bg-sky-600 text-white hover:bg-sky-700">
                            Selecionar pasta OneDrive
                        </button>
                        <button
                            x-show="usuarioPerfil === 'admin'"
                            @click="sincronizarDiaAtualNoExcel()"
                            type="button"
                            class="px-4 py-2.5 rounded-xl text-sm font-bold uppercase bg-emerald-600 text-white hover:bg-emerald-700"
                            :disabled="!excelDisponivel || !excelConfigurado || sincronizandoExcelAdmin"
                        >
                            Sincronizar dia atual
                        </button>
                    </div>

                    <div x-show="usuarioPerfil === 'admin'" x-cloak class="rounded-3xl border border-slate-200 p-5 bg-slate-50 space-y-4">
                        <div>
                            <p class="text-[11px] uppercase font-black tracking-[0.16em] text-slate-500">Sincronizacao Administrativa</p>
                            <p class="text-sm text-slate-600">Use um periodo especifico para regravar a planilha local com base no banco, ou reconstrua todas as datas cadastradas.</p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label class="text-[11px] font-black uppercase text-slate-500">Data inicial</label>
                                <input type="date" x-model="filtroSincronizacaoExcel.data_inicio" class="mt-1 w-full border rounded-xl px-3 py-2.5 text-sm">
                            </div>
                            <div>
                                <label class="text-[11px] font-black uppercase text-slate-500">Data final</label>
                                <input type="date" x-model="filtroSincronizacaoExcel.data_fim" class="mt-1 w-full border rounded-xl px-3 py-2.5 text-sm">
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <button
                                @click="sincronizarPeriodoExcel()"
                                type="button"
                                class="px-4 py-2.5 rounded-xl text-sm font-bold uppercase bg-emerald-700 text-white hover:bg-emerald-800"
                                :disabled="!excelDisponivel || !excelConfigurado || sincronizandoExcelAdmin"
                            >
                                Sincronizar periodo
                            </button>
                            <button
                                @click="reconstruirTudoNoExcel()"
                                type="button"
                                class="px-4 py-2.5 rounded-xl text-sm font-bold uppercase bg-amber-600 text-white hover:bg-amber-700"
                                :disabled="!excelDisponivel || !excelConfigurado || sincronizandoExcelAdmin"
                            >
                                Reconstruir tudo do banco
                            </button>
                        </div>
                    </div>

                    <div class="rounded-3xl border border-slate-200 p-5 bg-slate-50 space-y-2">
                        <p class="text-[11px] uppercase font-black tracking-[0.16em] text-slate-500">Status</p>
                        <p class="text-sm font-semibold" :class="excelConfigurado ? 'text-emerald-700' : 'text-amber-700'" x-text="excelStatus"></p>
                        <p x-show="mensagem" x-text="mensagem" class="text-sm text-emerald-700 font-semibold"></p>
                        <p x-show="erro" x-text="erro" class="text-sm text-rose-700 font-semibold"></p>
                    </div>
                </div>
            </div>

            <div x-show="abaPainel === 'colaboradores' && usuarioPerfil === 'admin'" x-cloak class="space-y-6">
                <div class="bg-white border border-slate-200 rounded-3xl shadow-sm p-6 space-y-4">
                    <div class="space-y-2">
                        <h2 class="text-lg font-black uppercase tracking-[0.16em] text-slate-900">Gestao de Colaboradores</h2>
                        <p class="text-sm text-slate-600">Cadastre, edite acessos e controle o status dos usuarios internos do sistema.</p>
                    </div>

                    <form @submit.prevent="salvarColaborador()" class="grid grid-cols-1 md:grid-cols-6 gap-3">
                        <input type="hidden" x-model="formColaborador.id">
                        <div class="md:col-span-3 xl:col-span-2">
                            <label class="text-[10px] font-black uppercase text-slate-500">Nome</label>
                            <input x-model="formColaborador.nome" required class="w-full border rounded-xl p-2.5">
                        </div>
                        <div class="md:col-span-3 xl:col-span-2">
                            <label class="text-[10px] font-black uppercase text-slate-500">Usuario</label>
                            <input type="text" x-model="formColaborador.usuario" required class="w-full border rounded-xl p-2.5" placeholder="Nome do usuario">
                        </div>
                        <div class="md:col-span-3 xl:col-span-1">
                            <label class="text-[10px] font-black uppercase text-slate-500">Perfil</label>
                            <select x-model="formColaborador.perfil" class="w-full border rounded-xl p-2.5">
                                <option value="colaborador">Colaborador</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="md:col-span-3 xl:col-span-1">
                            <label class="text-[10px] font-black uppercase text-slate-500">Ativo</label>
                            <select x-model="formColaborador.ativo" class="w-full border rounded-xl p-2.5">
                                <option :value="1">Sim</option>
                                <option :value="0">Nao</option>
                            </select>
                        </div>
                        <div class="md:col-span-4">
                            <label class="text-[10px] font-black uppercase text-slate-500">Senha (obrigatoria ao criar)</label>
                            <input type="password" x-model="formColaborador.senha" class="w-full border rounded-xl p-2.5">
                        </div>
                        <div class="md:col-span-2 flex items-center gap-2 md:mt-5">
                            <input type="checkbox" x-model="formColaborador.forcar_troca_senha">
                            <span class="text-xs font-semibold text-slate-600">Forcar troca no proximo login</span>
                        </div>
                        <div class="md:col-span-6 xl:col-span-1">
                            <button class="w-full bg-sky-700 text-white py-2.5 rounded-xl font-bold uppercase text-xs md:mt-5 xl:mt-0">Salvar</button>
                        </div>
                    </form>

                    <p x-show="mensagemColaboradores" x-text="mensagemColaboradores" class="text-sm text-emerald-700 font-semibold"></p>
                    <p x-show="erroColaboradores" x-text="erroColaboradores" class="text-sm text-rose-700 font-semibold"></p>
                </div>

                <div class="space-y-3 lg:hidden">
                    <template x-for="u in usuarios" :key="`mobile-${u.id}`">
                        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-sm font-black text-slate-900" x-text="u.nome"></p>
                                    <p class="text-xs font-semibold text-slate-500" x-text="u.usuario || u.email"></p>
                                </div>
                                <span class="rounded-full bg-slate-100 px-3 py-1 text-[10px] font-black uppercase text-slate-600" x-text="u.perfil"></span>
                            </div>

                            <div class="grid grid-cols-2 gap-3 text-xs">
                                <div class="rounded-xl bg-slate-50 px-3 py-2">
                                    <p class="font-black uppercase text-slate-400">Ativo</p>
                                    <p class="mt-1 font-semibold text-slate-700" x-text="Number(u.ativo) === 1 ? 'Sim' : 'Nao'"></p>
                                </div>
                                <div class="rounded-xl bg-slate-50 px-3 py-2">
                                    <p class="font-black uppercase text-slate-400">Troca senha</p>
                                    <p class="mt-1 font-semibold text-slate-700" x-text="Number(u.forcar_troca_senha) === 1 ? 'Sim' : 'Nao'"></p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                                <button @click="editarColaborador(u)" class="rounded-xl border border-sky-200 bg-sky-50 px-3 py-2 text-xs font-black uppercase text-sky-700">Editar</button>
                                <button @click="alternarAtivoColaborador(u)" class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-black uppercase text-amber-700" x-text="Number(u.ativo) === 1 ? 'Desativar' : 'Ativar'"></button>
                                <button @click="excluirColaborador(u)" class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-black uppercase text-rose-700">Excluir</button>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="hidden lg:block bg-white border border-slate-200 rounded-3xl shadow-sm overflow-auto">
                    <table class="w-full min-w-[900px] text-sm">
                        <thead class="bg-slate-50 text-[10px] uppercase font-black text-slate-500 border-b">
                            <tr>
                                <th class="px-3 py-3 text-left">Nome</th>
                                <th class="px-3 py-3 text-left">Usuario</th>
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
                                    <td class="px-3 py-3" x-text="u.usuario || u.email"></td>
                                    <td class="px-3 py-3 uppercase text-xs font-bold" x-text="u.perfil"></td>
                                    <td class="px-3 py-3" x-text="Number(u.ativo) === 1 ? 'Sim' : 'Nao'"></td>
                                    <td class="px-3 py-3" x-text="Number(u.forcar_troca_senha) === 1 ? 'Sim' : 'Nao'"></td>
                                    <td class="px-3 py-3 text-right space-x-2">
                                        <button @click="editarColaborador(u)" class="text-sky-700 font-bold">Editar</button>
                                        <button @click="alternarAtivoColaborador(u)" class="text-amber-700 font-bold" x-text="Number(u.ativo) === 1 ? 'Desativar' : 'Ativar'"></button>
                                        <button @click="excluirColaborador(u)" class="text-rose-700 font-bold">Excluir</button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
