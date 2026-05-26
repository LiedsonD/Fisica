<?php
/**
 * controllers/PenduloController.php
 *
 * Controller do experimento Pêndulo Simples.
 *
 * Actions disponíveis:
 *   - calcular  → realiza os cálculos e persiste a sessão
 *   - historico → retorna o histórico de cálculos do aluno
 */

namespace Controllers;

use Models\Experimento;
use Models\Resultado;
use Services\PhysicsService;

class PenduloController
{
    private PhysicsService $physics;
    private Experimento    $expModel;
    private Resultado      $resModel;

    public function __construct()
    {
        $this->physics  = new PhysicsService();
        $this->expModel = new Experimento();
        $this->resModel = new Resultado();
    }

    // ----------------------------------------------------------------
    // calcular
    // ----------------------------------------------------------------
    /**
     * Payload esperado:
     * {
     *   "comprimento_m"  : 1.20,      // comprimento do fio em metros
     *   "periodo_s"      : 2.20,      // período medido em segundos
     *   "incert_L"       : 0.001,     // [opcional] incerteza no comprimento
     *   "incert_T"       : 0.01,      // [opcional] incerteza no período
     *   "observacoes"    : "..."      // [opcional] anotações do aluno
     * }
     */
    public function calcular(array $payload): array
    {
        // Verificar autenticação
        $usuario_id = $_SESSION['usuario_id'] ?? null;
        if (!$usuario_id) {
            return $this->erro('Não autenticado.', 401);
        }

        // Validar e extrair dados do payload
        $comprimento = (float) ($payload['comprimento_m'] ?? 0);
        $periodo     = (float) ($payload['periodo_s']     ?? 0);
        $incert_L    = (float) ($payload['incert_L']      ?? 0.001);
        $incert_T    = (float) ($payload['incert_T']      ?? 0.01);
        $observacoes =  (string)($payload['observacoes']  ?? '');

        if ($comprimento <= 0 || $periodo <= 0) {
            return $this->erro('Comprimento e período devem ser maiores que zero.');
        }

        try {
            // Calcular
            $resultado = $this->physics->calcularPendulo($comprimento, $periodo, $incert_L, $incert_T);

            // Obter o ID do experimento no catálogo
            $exp = $this->expModel->findBySlug('pendulo');
            if (!$exp) {
                return $this->erro('Experimento não encontrado no catálogo.', 500);
            }

            // Persistir sessão e dados de entrada
            $sessao_id = $this->expModel->abrirSessao((int)$usuario_id, $exp['id'], $observacoes);

            $this->expModel->salvarDadosEntrada($sessao_id, [
                ['campo' => 'comprimento_m', 'valor' => $comprimento, 'unidade' => 'm'],
                ['campo' => 'periodo_s',     'valor' => $periodo,     'unidade' => 's'],
                ['campo' => 'incert_L',      'valor' => $incert_L,    'unidade' => 'm'],
                ['campo' => 'incert_T',      'valor' => $incert_T,    'unidade' => 's'],
            ]);

            // Persistir resultados
            $this->resModel->salvar($sessao_id, [
                [
                    'grandeza'      => 'g_calculado',
                    'valor'         => $resultado['resultados']['g_calculado_ms2'],
                    'unidade'       => 'm/s²',
                    'erro_absoluto' => $resultado['erros']['incerteza_absoluta_ms2'],
                    'erro_relativo' => $resultado['erros']['incerteza_relativa_pct'],
                    'interpretacao' => $resultado['interpretacao'],
                ],
                [
                    'grandeza' => 'periodo_teorico',
                    'valor'    => $resultado['resultados']['periodo_teorico_s'],
                    'unidade'  => 's',
                ],
            ]);

            return $this->sucesso(array_merge($resultado, ['sessao_id' => $sessao_id]));

        } catch (\InvalidArgumentException $e) {
            return $this->erro($e->getMessage());
        } catch (\Throwable $e) {
            return $this->erro('Erro interno ao realizar o cálculo.', 500);
        }
    }

    // ----------------------------------------------------------------
    // historico
    // ----------------------------------------------------------------
    public function historico(array $payload): array
    {
        $usuario_id = $_SESSION['usuario_id'] ?? null;
        if (!$usuario_id) {
            return $this->erro('Não autenticado.', 401);
        }

        $historico = $this->resModel->historicoExperimento((int)$usuario_id, 'pendulo');
        return $this->sucesso(['historico' => $historico]);
    }

    // ----------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------
    private function sucesso(array $dados, string $msg = 'OK'): array
    {
        return ['status' => 'success', 'mensagem' => $msg, 'dados' => $dados];
    }

    private function erro(string $mensagem, int $codigo = 400): array
    {
        return ['status' => 'error', 'mensagem' => $mensagem, 'codigo' => $codigo, 'dados' => null];
    }
}
