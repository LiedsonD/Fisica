<?php
/**
 * models/User.php
 *
 * Model responsável pelo acesso e manipulação dos dados
 * da tabela `usuarios`.
 */

namespace Models;

use Services\Database;

class User
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Busca um usuário pela matrícula.
     *
     * @param  string $matricula
     * @return array|false
     */
    public function findByMatricula(string $matricula): array|false
    {
        return $this->db->fetchOne(
            'SELECT id, nome, matricula, senha_hash, turma, criado_em
               FROM usuarios
              WHERE matricula = :matricula
              LIMIT 1',
            [':matricula' => $matricula]
        );
    }

    /**
     * Busca um usuário pelo ID.
     */
    public function findById(int $id): array|false
    {
        return $this->db->fetchOne(
            'SELECT id, nome, matricula, turma, criado_em, ultimo_acesso
               FROM usuarios
              WHERE id = :id
              LIMIT 1',
            [':id' => $id]
        );
    }

    /**
     * Atualiza o timestamp de último acesso.
     */
    public function atualizarUltimoAcesso(int $id): void
    {
        $this->db->execute(
            'UPDATE usuarios SET ultimo_acesso = NOW() WHERE id = :id',
            [':id' => $id]
        );
    }

    /**
     * Cria um novo usuário.
     *
     * @param  string $nome
     * @param  string $matricula
     * @param  string $senha      Senha em texto puro (será hasheada)
     * @param  string $turma
     * @return int    ID do novo usuário
     */
    public function create(string $nome, string $matricula, string $senha, string $turma = ''): int
    {
        $hash = password_hash($senha, PASSWORD_BCRYPT);

        $this->db->execute(
            'INSERT INTO usuarios (nome, matricula, senha_hash, turma)
             VALUES (:nome, :matricula, :hash, :turma)',
            [
                ':nome'      => $nome,
                ':matricula' => $matricula,
                ':hash'      => $hash,
                ':turma'     => $turma,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * Verifica a senha informada contra o hash armazenado.
     */
    public function verificarSenha(string $senha, string $hash): bool
    {
        return password_verify($senha, $hash);
    }
}
