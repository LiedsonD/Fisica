<?php
/**
 * controllers/HidraulicoController.php
 *
 * Controller do experimento Elevador Hidráulico.
 *
 * Actions disponíveis:
 *   - calcular  → calcula forças e amplificação
 *   - historico → histórico do aluno
 */

namespace Controllers;

use Models\Experimento;
use Models\Resultado;
use Services\PhysicsService;

class HidraulicoController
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
     *   "forca_entrada_N"  : 50.0,     // força aplicada no pistão menor (N)
     *   "diam_entrada_m"   : 0.05,     // diâmetro do pistão de entrada (m)
     *   "diam_saida_m"     : 0.20,     // diâmetro do pistão de saída (m)
     *   "forca_saida_exp_N": 790.0,    // [opcional] força medida na saída (N)
     *   "observacoes"      : "..."     // [opcional]
     * }
     */
    public function calcular(array $payload): array
    {
        $usuario_id = $_SESSION['usuario_id'] ?? null;
        if (!$usuario_id) {
            return $this->erro('Não autenticado.', 401);
        }

        $forca_entrada  = (float)($payload['forca_entrada_N']   ?? 0);
        $diam_entrada   = (float)($payload['diam_entrada_m']    ?? 0);
        $diam_saida     = (float)($payload['diam_saida_m']      ?? 0);
        $forca_saida_exp= (float)($payload['forca_saida_exp_N'] ?? 0);
        $observacoes    = (string)($payload['observacoes']       ?? '');

        if ($forca_entrada <= 0 || $diam_entrada <= 0 || $diam_saida <= 0) {
            return $this->erro('Força de entrada e diâmetros devem ser positivos.');
        }

        try {
            $resultado = $this->physics->calcularHidraulico(
                $forca_entrada,
                $diam_entrada,
                $diam_saida,
                $forca_saida_exp
            );

            $exp = $this->expModel->findBySlug('hidraulico');
            if (!$exp) {
                return $this->erro('Experimento não encontrado.', 500);
            }

            $sessao_id = $this->expModel->abrirSessao((int)$usuario_id, $exp['id'], $observacoes);

            $this->expModel->salvarDadosEntrada($sessao_id, [
                ['campo' => 'forca_entrada_N',  'valor' => $forca_entrada,   'unidade' => 'N'],
                ['campo' => 'diam_entrada_m',   'valor' => $diam_entrada,    'unidade' => 'm'],
                ['campo' => 'diam_saida_m',     'valor' => $diam_saida,      'unidade' => 'm'],
                ['campo' => 'forca_saida_exp_N','valor' => $forca_saida_exp, 'unidade' => 'N'],
            ]);

            $this->resModel->salvar($sessao_id, [
                [
                    'grandeza'      => 'forca_saida_teorica',
                    'valor'         => $resultado['resultados']['forca_saida_teorica_N'],
                    'unidade'       => 'N',
                    'interpretacao' => $resultado['interpretacao'],
                ],
                [
                    'grandeza' => 'razao_amplificacao',
                    'valor'    => $resultado['resultados']['razao_amplificacao'],
                    'unidade'  => null,
                ],
                [
                    'grandeza' => 'pressao_Pa',
                    'valor'    => $resultado['resultados']['pressao_Pa'],
                    'unidade'  => 'Pa',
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

        $historico = $this->resModel->historicoExperimento((int)$usuario_id, 'hidraulico');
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
