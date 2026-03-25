<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

final class Auth
{
    public static function boot(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_name('ip_cursos_sess');
        session_start();
    }

    public static function user(): ?array
    {
        self::boot();

        if (empty($_SESSION['user_id'])) {
            return null;
        }

        return [
            'id' => (int)$_SESSION['user_id'],
            'nome' => (string)$_SESSION['user_nome'],
            'email' => (string)($_SESSION['user_email'] ?? ''),
            'perfil' => (string)($_SESSION['user_perfil'] ?? 'colaborador'),
            'forcar_troca_senha' => !empty($_SESSION['forcar_troca_senha']),
        ];
    }

    public static function login(string $usuario, string $senha): array
    {
        self::boot();

        $pdo = db();
        $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => mb_strtolower(trim($usuario))]);
        $user = $stmt->fetch();

        if (!$user) {
            throw new RuntimeException('Usuario ou senha invalidos.');
        }

        if ((int)$user['ativo'] !== 1) {
            throw new RuntimeException('Usuario inativo. Procure o administrador.');
        }

        if (!password_verify($senha, (string)$user['senha_hash'])) {
            throw new RuntimeException('Usuario ou senha invalidos.');
        }

        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_nome'] = (string)$user['nome'];
        $_SESSION['user_email'] = (string)$user['email'];
        $_SESSION['user_perfil'] = (string)$user['perfil'];
        $_SESSION['forcar_troca_senha'] = ((int)$user['forcar_troca_senha'] === 1);

        return self::user() ?? [];
    }

    public static function logout(): void
    {
        self::boot();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool)$params['secure'], (bool)$params['httponly']);
        }
        session_destroy();
    }

    public static function requireLogin(): array
    {
        $u = self::user();
        if (!$u) {
            throw new RuntimeException('Nao autenticado.');
        }
        return $u;
    }

    public static function requireAdmin(): array
    {
        $u = self::requireLogin();
        if (($u['perfil'] ?? '') !== 'admin') {
            throw new RuntimeException('Acesso restrito para administrador.');
        }
        return $u;
    }

    public static function changePassword(int $userId, string $senhaAtual, string $novaSenha): void
    {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT senha_hash FROM usuarios WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($senhaAtual, (string)$row['senha_hash'])) {
            throw new RuntimeException('Senha atual invalida.');
        }

        if (mb_strlen($novaSenha) < 6) {
            throw new RuntimeException('Nova senha deve ter no minimo 6 caracteres.');
        }

        $stmt = $pdo->prepare('UPDATE usuarios SET senha_hash = :senha, forcar_troca_senha = 0 WHERE id = :id');
        $stmt->execute([
            ':senha' => password_hash($novaSenha, PASSWORD_DEFAULT),
            ':id' => $userId,
        ]);

        $_SESSION['forcar_troca_senha'] = false;
    }
}
