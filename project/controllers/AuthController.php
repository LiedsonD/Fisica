<?php
/**
 * controllers/AuthController.php
 *
 * Gerencia autenticação de alunos via sessão PHP.
 *
 * Actions disponíveis:
 *   - login   → autentica e cria sessão
 *   - logout  → encerra sessão
 *   - me      → retorna dados do usuário logado
 */

namespace Controllers;

use Models\User;

class AuthController
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    // ----------------------------------------------------------------
    // login
    // ----------------------------------------------------------------
    /**
     * Payload esperado:
     *   { "matricula": "2024001", "senha": "demo1234" }
     */
    public function login(array $payload): array
    {
        $matricula = trim($payload['matricula'] ?? '');
        $senha     = $payload['senha']     ?? '';

        if (empty($matricula) || empty($senha)) {
            return $this->erro('Matrícula e senha são obrigatórias.', 400);
        }

        $usuario = $this->userModel->findByMatricula($matricula);

        if (!$usuario || !$this->userModel->verificarSenha($senha, $usuario['senha_hash'])) {
            return $this->erro('Matrícula ou senha incorretos.', 401);
        }

        // Registra acesso e inicia sessão
        $this->userModel->atualizarUltimoAcesso($usuario['id']);

        $_SESSION['usuario_id']   = $usuario['id'];
        $_SESSION['usuario_nome'] = $usuario['nome'];
        $_SESSION['usuario_mat']  = $usuario['matricula'];

        return $this->sucesso([
            'id'        => $usuario['id'],
            'nome'      => $usuario['nome'],
            'matricula' => $usuario['matricula'],
            'turma'     => $usuario['turma'],
        ], 'Login realizado com sucesso.');
    }

    // ----------------------------------------------------------------
    // logout
    // ----------------------------------------------------------------
    public function logout(array $payload): array
    {
        $_SESSION = [];
        session_destroy();
        return $this->sucesso([], 'Sessão encerrada.');
    }

    // ----------------------------------------------------------------
    // me — retorna dados do usuário autenticado
    // ----------------------------------------------------------------
    public function me(array $payload): array
    {
        $id = $_SESSION['usuario_id'] ?? null;

        if (!$id) {
            return $this->erro('Não autenticado.', 401);
        }

        $usuario = $this->userModel->findById((int) $id);

        if (!$usuario) {
            return $this->erro('Usuário não encontrado.', 404);
        }

        return $this->sucesso([
            'id'             => $usuario['id'],
            'nome'           => $usuario['nome'],
            'matricula'      => $usuario['matricula'],
            'turma'          => $usuario['turma'],
            'ultimo_acesso'  => $usuario['ultimo_acesso'],
        ]);
    }

    // ----------------------------------------------------------------
    // Helpers de resposta
    // ----------------------------------------------------------------

    private function sucesso(array $dados, string $mensagem = 'OK'): array
    {
        return ['status' => 'success', 'mensagem' => $mensagem, 'dados' => $dados];
    }

    private function erro(string $mensagem, int $codigo = 400): array
    {
        return ['status' => 'error', 'mensagem' => $mensagem, 'codigo' => $codigo, 'dados' => null];
    }
}
