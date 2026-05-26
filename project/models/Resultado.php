<?php
/**
 * models/Resultado.php
 *
 * Model responsável pelo armazenamento e recuperação
 * dos resultados calculados na tabela `resultados`.
 */

namespace Models;

use Services\Database;

class Resultado
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Persiste um conjunto de resultados calculados vinculados a uma sessão.
     *
     * @param int   $sessao_id
     * @param array $resultados Array de grandezas:
     *   [
     *     'grandeza'      => 'g_calculado',
     *     'valor'         => 9.78,
     *     'unidade'       => 'm/s²',
     *     'erro_absoluto' => 0.05,
     *     'erro_relativo' => 0.51,
     *     'interpretacao' => '...',
     *   ]
     */
    public function salvar(int $sessao_id, array $resultados): void
    {
        foreach ($resultados as $r) {
            $this->db->execute(
                'INSERT INTO resultados
                    (sessao_id, grandeza, valor, unidade, erro_absoluto, erro_relativo, interpretacao)
                 VALUES
                    (:sid, :grandeza, :valor, :unidade, :ea, :er, :interp)',
                [
                    ':sid'     => $sessao_id,
                    ':grandeza'=> $r['grandeza'],
                    ':valor'   => $r['valor'],
                    ':unidade' => $r['unidade']       ?? null,
                    ':ea'      => $r['erro_absoluto'] ?? null,
                    ':er'      => $r['erro_relativo'] ?? null,
                    ':interp'  => $r['interpretacao'] ?? null,
                ]
            );
        }
    }

    /**
     * Retorna todos os resultados de uma sessão.
     */
    public function findBySessao(int $sessao_id): array
    {
        return $this->db->fetchAll(
            'SELECT grandeza, valor, unidade, erro_absoluto, erro_relativo, interpretacao
               FROM resultados
              WHERE sessao_id = :sid
              ORDER BY id',
            [':sid' => $sessao_id]
        );
    }

    /**
     * Retorna o histórico completo de resultados de um usuário
     * para um tipo de experimento.
     */
    public function historicoExperimento(int $usuario_id, string $slug): array
    {
        return $this->db->fetchAll(
            'SELECT r.grandeza, r.valor, r.unidade, r.erro_relativo, s.realizado_em
               FROM resultados r
               JOIN sessoes s     ON s.id = r.sessao_id
               JOIN experimentos e ON e.id = s.experimento_id
              WHERE s.usuario_id = :uid AND e.slug = :slug
              ORDER BY s.realizado_em DESC
              LIMIT 50',
            [':uid' => $usuario_id, ':slug' => $slug]
        );
    }
}
