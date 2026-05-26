<?php

/**
 * services/Database.php
 *
 * Serviço de conexão com o banco de dados MySQL via PDO.
 * Implementa o padrão Singleton para reutilizar uma única
 * conexão durante todo o ciclo de vida da requisição.
 */

namespace Services;

use PDO;
use PDOException;

class Database
{
    // ----------------------------------------------------------------
    // Configurações de conexão — ajuste conforme seu ambiente
    // ----------------------------------------------------------------
    private const DB_HOST    = 'localhost';
    private const DB_PORT    = '3307';
    private const DB_NAME    = 'fisica_lab';
    private const DB_USER    = 'root';
    private const DB_PASS    = '';
    private const DB_CHARSET = 'utf8mb4';

    /** @var Database|null Instância única */
    private static ?Database $instance = null;

    /** @var PDO Conexão PDO */
    private PDO $pdo;

    // ----------------------------------------------------------------
    // Construtor privado — usa apenas via getInstance()
    // ----------------------------------------------------------------
    private function __construct()
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            self::DB_HOST,
            self::DB_PORT,
            self::DB_NAME,
            self::DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,   // segurança: prepared statements reais
        ];

        try {
            $this->pdo = new PDO($dsn, self::DB_USER, self::DB_PASS, $options);
        } catch (PDOException $e) {
            // Nunca exponha detalhes de conexão ao cliente
            throw new \RuntimeException('Falha na conexão com o banco de dados.', 500);
        }
    }

    /**
     * Retorna a instância única do serviço.
     */
    public static function getInstance(): static
    {
        if (self::$instance === null) {
            self::$instance = new static();
        }
        return self::$instance;
    }

    /**
     * Expõe o objeto PDO para uso nos Models.
     */
    public function getPdo(): PDO
    {
        return $this->pdo;
    }

    // ----------------------------------------------------------------
    // Métodos utilitários de conveniência
    // ----------------------------------------------------------------

    /**
     * Executa uma query preparada e retorna todas as linhas.
     *
     * @param  string $sql    Query com placeholders nomeados
     * @param  array  $params Valores dos placeholders
     * @return array
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Executa uma query e retorna apenas a primeira linha.
     */
    public function fetchOne(string $sql, array $params = []): array|false
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    /**
     * Executa INSERT / UPDATE / DELETE e retorna o número de linhas afetadas.
     */
    public function execute(string $sql, array $params = []): int
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /**
     * Retorna o último ID inserido.
     */
    public function lastInsertId(): string
    {
        return $this->pdo->lastInsertId();
    }
}
