<?php
/**
 * controllers/HookeController.php
 *
 * Controller do experimento Lei de Hooke.
 *
 * Actions disponíveis:
 *   - calcular  → realiza regressão linear e persiste
 *   - historico → histórico do aluno
 */

namespace Controllers;

use Models\Experimento;
use Models\Resultado;
use Services\PhysicsService;

class HookeController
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
     *   "medicoes": [
     *     { "massa_kg": 0.100, "deformacao_m": 0.020 },
     *     { "massa_kg": 0.200, "deformacao_m": 0.041 },
     *     { "massa_kg": 0.300, "deformacao_m": 0.062 }
     *   ],
     *   "incert_x"   : 0.0005,   // [opcional] incerteza na leitura (m)
     *   "observacoes": "..."      // [opcional]
     * }
     */
    public function calcular(array $payload): array
    {
        $usuario_id = $_SESSION['usuario_id'] ?? null;
        if (!$usuario_id) {
            return $this->erro('Não autenticado.', 401);
        }

        $medicoes    = $payload['medicoes']    ?? [];
        $incert_x    = (float)($payload['incert_x']    ?? 0.0005);
        $observacoes = (string)($payload['observacoes'] ?? '');

        if (!is_array($medicoes) || count($medicoes) < 2) {
            return $this->erro('Forneça ao menos 2 medições (massa, deformação).');
        }

        // Separar os arrays
        $massas      = array_column($medicoes, 'massa_kg');
        $deformacoes = array_column($medicoes, 'deformacao_m');

        if (count($massas) !== count($deformacoes)) {
            return $this->erro('Número de massas e deformações não coincide.');
        }

        try {
            $resultado = $this->physics->calcularHooke(
                array_map('floatval', $massas),
                array_map('floatval', $deformacoes),
                $incert_x
            );

            $exp = $this->expModel->findBySlug('hooke');
            if (!$exp) {
                return $this->erro('Experimento não encontrado.', 500);
            }

            $sessao_id = $this->expModel->abrirSessao((int)$usuario_id, $exp['id'], $observacoes);

            // Salvar cada par de medição como dado de entrada
            $dadosEntrada = [];
            foreach ($medicoes as $i => $par) {
                $dadosEntrada[] = [
                    'campo'  => "massa_kg_{$i}",
                    'valor'  => (float)$par['massa_kg'],
                    'unidade'=> 'kg',
                ];
                $dadosEntrada[] = [
                    'campo'  => "deformacao_m_{$i}",
                    'valor'  => (float)$par['deformacao_m'],
                    'unidade'=> 'm',
                ];
            }
            $this->expModel->salvarDadosEntrada($sessao_id, $dadosEntrada);

            $this->resModel->salvar($sessao_id, [
                [
                    'grandeza'      => 'constante_k',
                    'valor'         => $resultado['resultados']['constante_k_N_m'],
                    'unidade'       => 'N/m',
                    'erro_absoluto' => $resultado['erros']['incerteza_k_N_m'],
                    'erro_relativo' => $resultado['erros']['incerteza_relativa_pct'],
                    'interpretacao' => $resultado['interpretacao'],
                ],
                [
                    'grandeza' => 'r_quadrado',
                    'valor'    => $resultado['resultados']['r_quadrado'],
                    'unidade'  => null,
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

        $historico = $this->resModel->historicoExperimento((int)$usuario_id, 'hooke');
        return $this->sucesso(['historico' => $historico]);
    }

    private function sucesso(array $dados, string $msg = 'OK'): array
    {
        return ['status' => 'success', 'mensagem' => $msg, 'dados' => $dados];
    }

    private function erro(string $mensagem, int $codigo = 400): array
    {
        return ['status' => 'error', 'mensagem' => $mensagem, 'codigo' => $codigo, 'dados' => null];
    }
}
