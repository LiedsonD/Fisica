<?php
/**
 * services/PhysicsService.php
 *
 * Serviço centralizado de cálculos físicos.
 * Cada método retorna um array padronizado com:
 *   - resultados   → grandezas calculadas
 *   - erros        → intervalos de incerteza
 *   - interpretacao→ texto explicativo
 */

namespace Services;

class PhysicsService
{
    // Constantes físicas
    private const G_REFERENCIA = 9.80665;  // m/s² — valor padrão CGPM
    private const PI           = M_PI;

    // ================================================================
    // 1. PÊNDULO SIMPLES
    //    Princípio: T = 2π √(L/g)  →  g = 4π²L / T²
    // ================================================================

    /**
     * Calcula g a partir de medições do pêndulo simples.
     *
     * @param float $comprimento_m  Comprimento do fio em metros
     * @param float $periodo_s      Período de oscilação em segundos
     * @param float $incert_L       Incerteza no comprimento (m), padrão 0.001 m
     * @param float $incert_T       Incerteza no período (s),      padrão 0.01 s
     */
    public function calcularPendulo(
        float $comprimento_m,
        float $periodo_s,
        float $incert_L = 0.001,
        float $incert_T = 0.01
    ): array {
        // Validações básicas
        if ($comprimento_m <= 0 || $periodo_s <= 0) {
            throw new \InvalidArgumentException('Comprimento e período devem ser positivos.');
        }

        // Cálculo principal: g = 4π²L / T²
        $g_calculado = (4 * self::PI ** 2 * $comprimento_m) / ($periodo_s ** 2);

        // Propagação de incertezas (derivadas parciais)
        // δg/δL = 4π²/T²         → contrib. relativa = δL/L
        // δg/δT = -8π²L/T³       → contrib. relativa = 2·δT/T
        $incert_relativa = sqrt(
            ($incert_L / $comprimento_m) ** 2 +
            (2 * $incert_T / $periodo_s) ** 2
        );
        $incert_absoluta = $g_calculado * $incert_relativa;

        // Erro percentual em relação ao valor de referência
        $erro_percentual = abs($g_calculado - self::G_REFERENCIA) / self::G_REFERENCIA * 100;

        // Período teórico para o comprimento fornecido (usando g de referência)
        $periodo_teorico = 2 * self::PI * sqrt($comprimento_m / self::G_REFERENCIA);

        $interpretacao = $this->interpretarGravidade($g_calculado, $incert_absoluta);

        return [
            'resultados' => [
                'g_calculado_ms2'   => round($g_calculado, 4),
                'g_referencia_ms2'  => self::G_REFERENCIA,
                'periodo_teorico_s' => round($periodo_teorico, 4),
                'periodo_medido_s'  => $periodo_s,
                'comprimento_m'     => $comprimento_m,
            ],
            'erros' => [
                'incerteza_absoluta_ms2' => round($incert_absoluta, 4),
                'incerteza_relativa_pct' => round($incert_relativa * 100, 2),
                'erro_vs_referencia_pct' => round($erro_percentual, 2),
                'intervalo_min'          => round($g_calculado - $incert_absoluta, 4),
                'intervalo_max'          => round($g_calculado + $incert_absoluta, 4),
            ],
            'interpretacao' => $interpretacao,
            'formula'       => 'g = 4π²L / T²',
        ];
    }

    /** Gera interpretação textual do g calculado */
    private function interpretarGravidade(float $g, float $incerteza): string
    {
        $erro_pct = abs($g - self::G_REFERENCIA) / self::G_REFERENCIA * 100;

        if ($erro_pct <= 1.0) {
            return "✅ Excelente resultado! O valor obtido ({$g} m/s²) está dentro de 1% do valor padrão CGPM (9,80665 m/s²), indicando boa precisão experimental.";
        } elseif ($erro_pct <= 3.0) {
            return "✔️ Resultado satisfatório. O desvio de {$erro_pct}% pode ser atribuído a fatores como oscilação não plana, resistência do ar e imprecisão na cronometragem.";
        } elseif ($erro_pct <= 10.0) {
            return "⚠️ Resultado aceitável, mas o desvio de {$erro_pct}% é elevado. Verifique se o ângulo de oscilação foi inferior a 15° e se o período foi medido sobre múltiplas oscilações.";
        } else {
            return "❌ Desvio expressivo de {$erro_pct}%. Revise as medidas de comprimento e período. Certifique-se de que mediu o período completo (ida e volta) e que o fio é inextensível.";
        }
    }

    // ================================================================
    // 2. LEI DE HOOKE
    //    F = k · Δx   →   k = F / Δx   →   F = m · g
    // ================================================================

    /**
     * Calcula a constante elástica k de uma mola.
     *
     * @param array  $massas_kg     Lista de massas aplicadas (kg)
     * @param array  $deformacoes_m Lista de deformações correspondentes (m)
     * @param float  $incert_x      Incerteza na leitura de deformação (m)
     */
    public function calcularHooke(
        array $massas_kg,
        array $deformacoes_m,
        float $incert_x = 0.0005
    ): array {
        if (count($massas_kg) !== count($deformacoes_m) || count($massas_kg) < 2) {
            throw new \InvalidArgumentException('Forneça ao menos 2 pares de (massa, deformação).');
        }

        $n      = count($massas_kg);
        $forcas = array_map(fn($m) => $m * self::G_REFERENCIA, $massas_kg);
        $pontos = [];

        // Regressão linear simples: F = k·Δx  (intercepto = 0 forçado)
        // k = Σ(F·Δx) / Σ(Δx²)
        $soma_fx  = 0.0;
        $soma_xx  = 0.0;
        $soma_f   = 0.0;
        $soma_x   = 0.0;
        $soma_ff  = 0.0;

        foreach ($massas_kg as $i => $m) {
            $f = $forcas[$i];
            $x = $deformacoes_m[$i];

            $pontos[] = ['massa_kg' => $m, 'forca_N' => round($f, 4), 'deformacao_m' => $x];

            $soma_fx += $f * $x;
            $soma_xx += $x * $x;
            $soma_f  += $f;
            $soma_x  += $x;
            $soma_ff += $f * $f;
        }

        // k pela regressão passando pela origem
        $k = ($soma_xx > 0) ? $soma_fx / $soma_xx : 0;

        // Coeficiente de determinação R²
        $f_medio  = $soma_f / $n;
        $ss_tot   = 0.0;
        $ss_res   = 0.0;
        foreach ($massas_kg as $i => $m) {
            $f_obs   = $forcas[$i];
            $f_pred  = $k * $deformacoes_m[$i];
            $ss_tot += ($f_obs - $f_medio) ** 2;
            $ss_res += ($f_obs - $f_pred) ** 2;
        }
        $r2 = ($ss_tot > 0) ? 1 - $ss_res / $ss_tot : 1;

        // Incerteza em k: δk = k · δx / x_medio
        $x_medio      = $soma_x / $n;
        $incert_k     = ($x_medio > 0) ? $k * $incert_x / $x_medio : 0;

        $interpretacao = $this->interpretarHooke($k, $r2);

        return [
            'resultados' => [
                'constante_k_N_m'  => round($k, 4),
                'r_quadrado'       => round($r2, 4),
                'n_medicoes'       => $n,
                'pontos'           => $pontos,
            ],
            'erros' => [
                'incerteza_k_N_m'       => round($incert_k, 4),
                'intervalo_min_N_m'     => round($k - $incert_k, 4),
                'intervalo_max_N_m'     => round($k + $incert_k, 4),
                'incerteza_relativa_pct'=> ($k > 0) ? round($incert_k / $k * 100, 2) : 0,
            ],
            'interpretacao' => $interpretacao,
            'formula'       => 'F = k · Δx  →  k = ΣF·Δx / ΣΔx²',
        ];
    }

    private function interpretarHooke(float $k, float $r2): string
    {
        $r2_pct = round($r2 * 100, 1);

        if ($r2 >= 0.99) {
            return "✅ Excelente linearidade (R² = {$r2_pct}%). A mola obedece à Lei de Hooke com alta fidelidade. Constante k = {$k} N/m.";
        } elseif ($r2 >= 0.95) {
            return "✔️ Boa linearidade (R² = {$r2_pct}%). Pequenos desvios podem indicar deformação plástica leve ou imprecisão de leitura. k = {$k} N/m.";
        } elseif ($r2 >= 0.85) {
            return "⚠️ Linearidade moderada (R² = {$r2_pct}%). Verifique se a mola não ultrapassou seu limite elástico e se as leituras foram feitas com a mola em equilíbrio.";
        } else {
            return "❌ Baixa linearidade (R² = {$r2_pct}%). A mola pode estar além do regime elástico ou há erros sistemáticos nas medições. Repita o experimento.";
        }
    }

    // ================================================================
    // 3. ELEVADOR HIDRÁULICO (Princípio de Pascal)
    //    F₁/A₁ = F₂/A₂  →  F₂ = F₁ · A₂/A₁
    //    A = π · (D/2)²
    // ================================================================

    /**
     * Calcula a força de saída e a relação de amplificação do elevador hidráulico.
     *
     * @param float $forca_entrada_N  Força aplicada no pistão menor (N)
     * @param float $diam_entrada_m   Diâmetro do pistão de entrada (m)
     * @param float $diam_saida_m     Diâmetro do pistão de saída (m)
     * @param float $forca_saida_exp  Força medida experimentalmente na saída (N), opcional
     */
    public function calcularHidraulico(
        float $forca_entrada_N,
        float $diam_entrada_m,
        float $diam_saida_m,
        float $forca_saida_exp = 0.0
    ): array {
        if ($forca_entrada_N <= 0 || $diam_entrada_m <= 0 || $diam_saida_m <= 0) {
            throw new \InvalidArgumentException('Todos os valores devem ser positivos.');
        }

        // Áreas dos pistões
        $area_entrada = self::PI * ($diam_entrada_m / 2) ** 2;
        $area_saida   = self::PI * ($diam_saida_m   / 2) ** 2;

        // Pressão aplicada (Pa)
        $pressao_Pa = $forca_entrada_N / $area_entrada;

        // Força teórica de saída
        $forca_saida_teorica = $pressao_Pa * $area_saida;

        // Razão de amplificação
        $razao_amplificacao = $area_saida / $area_entrada;

        // Deslocamentos (conservação de volume: A₁·d₁ = A₂·d₂)
        $ratio_deslocamento = $area_entrada / $area_saida;

        // Erro experimental (se fornecido)
        $erro_experimental_pct = 0.0;
        if ($forca_saida_exp > 0) {
            $erro_experimental_pct = abs($forca_saida_teorica - $forca_saida_exp)
                                     / $forca_saida_teorica * 100;
        }

        $interpretacao = $this->interpretarHidraulico(
            $razao_amplificacao,
            $forca_saida_teorica,
            $forca_saida_exp,
            $erro_experimental_pct
        );

        return [
            'resultados' => [
                'area_entrada_m2'       => round($area_entrada, 6),
                'area_saida_m2'         => round($area_saida, 6),
                'pressao_Pa'            => round($pressao_Pa, 2),
                'forca_saida_teorica_N' => round($forca_saida_teorica, 4),
                'forca_saida_exp_N'     => $forca_saida_exp > 0 ? round($forca_saida_exp, 4) : null,
                'razao_amplificacao'    => round($razao_amplificacao, 4),
                'ratio_deslocamento'    => round($ratio_deslocamento, 4),
            ],
            'erros' => [
                'erro_experimental_pct' => $forca_saida_exp > 0 ? round($erro_experimental_pct, 2) : null,
            ],
            'interpretacao' => $interpretacao,
            'formula'       => 'F₁/A₁ = F₂/A₂  (Princípio de Pascal)',
        ];
    }

    private function interpretarHidraulico(
        float $razao,
        float $teorica,
        float $experimental,
        float $erro_pct
    ): string {
        $linhas = [];
        $linhas[] = sprintf(
            "🔧 Razão de amplificação: %.2f× — para cada 1 N de força de entrada, obtém-se %.2f N na saída.",
            $razao, $razao
        );

        if ($experimental > 0) {
            if ($erro_pct <= 3.0) {
                $linhas[] = "✅ Concordância excelente com o valor experimental (erro de {$erro_pct}%).";
            } elseif ($erro_pct <= 10.0) {
                $linhas[] = "✔️ Concordância aceitável (erro de {$erro_pct}%). Perdas por atrito e viscosidade do fluido são esperadas.";
            } else {
                $linhas[] = "⚠️ Erro elevado ({$erro_pct}%). Verifique se há vazamentos ou se os diâmetros foram medidos corretamente.";
            }
        }

        $linhas[] = sprintf(
            "📌 Princípio de Pascal: a pressão de %.2f Pa é transmitida igualmente por todo o fluido.",
            $teorica / ($razao > 0 ? $razao : 1)
        );

        return implode(' ', $linhas);
    }
}
