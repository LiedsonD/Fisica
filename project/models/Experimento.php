<?php
/**
 * models/Experimento.php
 *
 * Model responsável por sessões de experimento e dados de entrada.
 * Gerencia as tabelas `sessoes` e `dados_entrada`.
 */

namespace Models;

use Services\Database;

class Experimento
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ----------------------------------------------------------------
    // Catálogo de experimentos
    // ----------------------------------------------------------------

    /**
     * Retorna todos os experimentos ativos do catálogo.
     */
    public function listarCatalogo(): array
    {
        return $this->db->fetchAll(
            'SELECT id, slug, nome, descricao FROM experimentos WHERE ativo = 1 ORDER BY id'
        );
    }

    /**
     * Retorna um experimento pelo slug.
     */
    public function findBySlug(string $slug): array|false
    {
        return $this->db->fetchOne(
            'SELECT id, slug, nome, descricao FROM experimentos WHERE slug = :slug AND ativo = 1',
            [':slug' => $slug]
        );
    }

    // ----------------------------------------------------------------
    // Sessões de experimento
    // ----------------------------------------------------------------

    /**
     * Abre uma nova sessão de experimento para um aluno.
     *
     * @param  int    $usuario_id
     * @param  int    $experimento_id
     * @param  string $observacoes
     * @return int    ID da sessão criada
     */
    public function abrirSessao(int $usuario_id, int $experimento_id, string $observacoes = ''): int
    {
        $this->db->execute(
            'INSERT INTO sessoes (usuario_id, experimento_id, observacoes)
             VALUES (:uid, :eid, :obs)',
            [':uid' => $usuario_id, ':eid' => $experimento_id, ':obs' => $observacoes]
        );
        return (int) $this->db->lastInsertId();
    }

    /**
     * Registra os dados de entrada de uma sessão.
     *
     * @param int   $sessao_id
     * @param array $dados  [['campo' => 'comprimento_m', 'valor' => 1.2, 'unidade' => 'm'], ...]
     */
    public function salvarDadosEntrada(int $sessao_id, array $dados): void
    {
        foreach ($dados as $dado) {
            $this->db->execute(
                'INSERT INTO dados_entrada (sessao_id, campo, valor, unidade)
                 VALUES (:sid, :campo, :valor, :unidade)',
                [
                    ':sid'    => $sessao_id,
                    ':campo'  => $dado['campo'],
                    ':valor'  => $dado['valor'],
                    ':unidade'=> $dado['unidade'] ?? null,
                ]
            );
        }
    }

    /**
     * Retorna o histórico de sessões de um usuário com detalhes do experimento.
     */
    public function historicoDoUsuario(int $usuario_id, int $limite = 20): array
    {
        return $this->db->fetchAll(
            'SELECT s.id, s.realizado_em, s.observacoes,
                    e.nome AS experimento, e.slug
               FROM sessoes s
               JOIN experimentos e ON e.id = s.experimento_id
              WHERE s.usuario_id = :uid
              ORDER BY s.realizado_em DESC
              LIMIT :lim',
            [':uid' => $usuario_id, ':lim' => $limite]
        );
    }

    /**
     * Retorna os dados de entrada de uma sessão específica.
     */
    public function dadosDaSessao(int $sessao_id): array
    {
        return $this->db->fetchAll(
            'SELECT campo, valor, unidade FROM dados_entrada WHERE sessao_id = :sid ORDER BY id',
            [':sid' => $sessao_id]
        );
    }
}
