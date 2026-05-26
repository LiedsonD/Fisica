# ⚗️ Física Lab — Documentação Completa

Plataforma mobile de auxílio para experimentos laboratoriais de Física, estruturada conforme os guiões oficiais.

---

## 📁 Estrutura do Projeto

```
/project
├── index.php                     ← Entry point + autoloader PSR-4
│
├── /routes
│   └── router.php                ← Dispatcher RPC único
│
├── /controllers
│   ├── AuthController.php        ← Login / Logout / Me
│   ├── PenduloController.php     ← Pêndulo Simples
│   ├── HookeController.php       ← Lei de Hooke
│   └── HidraulicoController.php  ← Elevador Hidráulico (Pressão)
│
├── /models
│   ├── User.php                  ← CRUD de usuários
│   ├── Experimento.php           ← Sessões e dados de entrada
│   └── Resultado.php             ← Resultados calculados
│
├── /services
│   ├── Database.php              ← Singleton PDO
│   └── PhysicsService.php        ← Todos os cálculos físicos
│
├── /views
│   └── app.html                  ← SPA mobile-first (HTML/CSS/JS)
│
└── /database
    └── schema.sql                ← DDL completo + dados iniciais
```

---

## 🚀 Instalação

### 1. Banco de dados

```sql
-- No MySQL/MariaDB:
source /caminho/para/project/database/schema.sql
```

### 2. Configuração

Edite `services/Database.php` e ajuste as constantes:

```php
private const DB_HOST = 'localhost';
private const DB_PORT = '3306';
private const DB_NAME = 'fisica_lab';
private const DB_USER = 'seu_usuario';
private const DB_PASS = 'sua_senha';
```

### 3. Servidor

**PHP Built-in (desenvolvimento):**
```bash
cd /caminho/para/project
php -S localhost:8080
```

**Apache:** aponte o DocumentRoot para `/project`. Certifique-se de que `mod_rewrite` está ativo.

**Nginx:** aponte o root para `/project` e configure `try_files $uri $uri/ /index.php`.

### 4. Usuário demo

```
Matrícula : 2024001
Senha     : password
```

> Para produção, gere um hash real:
> ```php
> echo password_hash('sua_senha', PASSWORD_BCRYPT);
> ```
> e atualize a tabela `usuarios`.

---

## 🔌 Protocolo RPC

Toda comunicação entre frontend e backend usa um único endpoint:

```
POST /routes/router.php
Content-Type: application/json
```

### Formato da Requisição

```json
{
  "controller": "NomeDoController",
  "action"    : "nomeDoMetodo",
  "payload"   : { "chave": "valor" }
}
```

### Formato da Resposta

```json
{
  "status"  : "success",
  "mensagem": "OK",
  "dados"   : { ... }
}
```

Ou em caso de erro:

```json
{
  "status"  : "error",
  "mensagem": "Descrição do erro",
  "codigo"  : 400,
  "dados"   : null
}
```

---

## 🧪 Experimentos Implementados

### 1️⃣ Pêndulo Simples

**Guião Base:**
- **Revisão Teórica:** Lei de Hooke e movimento harmónico simples
- **Objetivos:** Determinar g mediante o período de oscilação
- **Material:** Pêndulo simples, cronómetro, régua graduada
- **Procedimentos:** 5 medições com comprimentos diferentes (diferença ≥ 10 cm)
- **Orientações:** Gráfico L vs T², regressão linear, cálculo de g

**Requisição RPC:**
```json
{
  "controller": "Pendulo",
  "action"    : "calcular",
  "payload"   : {
    "comprimento_m": 1.200,
    "periodo_s"    : 2.197,
    "incert_L"     : 0.001,
    "incert_T"     : 0.01,
    "observacoes"  : "Ângulo ~5°, 10 oscilações"
  }
}
```

**Saída:**
```json
{
  "status": "success",
  "dados" : {
    "resultados": {
      "g_calculado_ms2"  : 9.8012,
      "g_referencia_ms2" : 9.80665,
      "periodo_teorico_s": 2.198,
      "periodo_medido_s" : 2.197,
      "comprimento_m"    : 1.2
    },
    "erros": {
      "incerteza_absoluta_ms2": 0.0162,
      "incerteza_relativa_pct": 0.165,
      "erro_vs_referencia_pct": 0.056,
      "intervalo_min"         : 9.785,
      "intervalo_max"         : 9.8174
    },
    "interpretacao": "✅ Excelente resultado!...",
    "formula"      : "g = 4π²L / T²"
  }
}
```

**Fórmulas Aplicadas:**
- `g = 4π²L / T²`
- Propagação de incertezas: `δg/g = √[(δL/L)² + (2δT/T)²]`

---

### 2️⃣ Lei de Hooke (Constante Elástica)

**Guião Base:**
- **Revisão Teórica:** Deformação elástica, Lei de Hooke (F = k·Δx)
- **Objetivos:** Determinar k para várias molas; verificar equações para sistemas em série/paralelo
- **Material:** Trípode, molas, gancho, pesos, régua
- **Procedimentos:** Anotar posição inicial (x₀), aplicar mais de 5 pesos, anotar posição final (xf)
- **Orientações:** Calcular média de k, gráfico F vs Δx, regressão por mínimos quadrados, comparar valores

**Requisição RPC:**
```json
{
  "controller": "Hooke",
  "action"    : "calcular",
  "payload"   : {
    "medicoes": [
      { "massa_kg": 0.100, "deformacao_m": 0.020 },
      { "massa_kg": 0.200, "deformacao_m": 0.041 },
      { "massa_kg": 0.300, "deformacao_m": 0.062 },
      { "massa_kg": 0.400, "deformacao_m": 0.082 }
    ],
    "incert_x": 0.0005,
    "observacoes": "Mola de aço"
  }
}
```

**Saída:**
```json
{
  "status": "success",
  "dados" : {
    "resultados": {
      "constante_k_N_m": 49.5,
      "r_quadrado"     : 0.9987,
      "n_medicoes"     : 4
    },
    "erros": {
      "incerteza_k_N_m"       : 0.25,
      "intervalo_min_N_m"     : 49.25,
      "intervalo_max_N_m"     : 49.75,
      "incerteza_relativa_pct": 0.50
    },
    "interpretacao": "✅ Excelente linearidade (R² = 99.87%)...",
    "formula"      : "F = k · Δx  →  k = ΣF·Δx / ΣΔx²"
  }
}
```

**Fórmulas Aplicadas:**
- Lei de Hooke: `F = k·Δx`
- Força elástica: `Fe = P = m·g`
- Regressão linear: `k = ΣF·Δx / ΣΔx²`
- Coeficiente determinação: `R²`
- Incerteza: `δk = k · δx / x_médio`

---

### 3️⃣ Elevador Hidráulico (Princípio de Pascal - Pressão)

**Guião Base:**
- **Revisão Teórica:** Pressão em fluidos, Princípio de Pascal, amplificação de força
- **Objetivos:** Verificar o Princípio de Pascal; calcular pressão e força amplificada
- **Material:** Sistema de pistões, fluido (água), dinamómetros
- **Procedimentos:** Medir diâmetros dos pistões, aplicar força no pistão menor, medir força na saída
- **Orientações:** Calcular pressão teórica, razão de amplificação, comparar com experimental

**Requisição RPC:**
```json
{
  "controller": "Hidraulico",
  "action"    : "calcular",
  "payload"   : {
    "forca_entrada_N"  : 50.0,
    "diam_entrada_m"   : 0.050,
    "diam_saida_m"     : 0.200,
    "forca_saida_exp_N": 790.0,
    "observacoes"      : "Fluido: água destilada"
  }
}
```

**Saída:**
```json
{
  "status": "success",
  "dados" : {
    "resultados": {
      "pressao_Pa"            : 25464.79,
      "forca_saida_teorica_N" : 800.0,
      "forca_saida_exp_N"     : 790.0,
      "razao_amplificacao"    : 16.0,
      "area_entrada_m2"       : 0.001963,
      "area_saida_m2"         : 0.031416
    },
    "erros": {
      "erro_experimental_pct" : 1.25
    },
    "interpretacao": "🔧 Razão de amplificação: 16.00×...",
    "formula"      : "F₁/A₁ = F₂/A₂ (Princípio de Pascal)"
  }
}
```

**Fórmulas Aplicadas:**
- Princípio de Pascal: `P = F/A` (pressão constante)
- Força de saída: `F₂ = P·A₂ = (F₁/A₁)·A₂`
- Áreas dos pistões: `A = π·(D/2)²`
- Razão de amplificação: `A₂/A₁`
- Razão de deslocamento: `A₁/A₂` (conservação de volume)

---

## 🏗 Arquitetura MVC + RPC

```
Frontend (app.html)
       │
       │  POST JSON { controller, action, payload }
       ▼
 router.php ──→ Valida ──→ Instancia Controller ──→ Chama action(payload)
                                │
           ┌────────────────────┼────────────────────┐
           ▼                    ▼                    ▼
     AuthController    PenduloController    HookeController
           │                    │
       User model      PhysicsService + Experimento model + Resultado model
           │
       Database (PDO Singleton)
           │
         MySQL
```

---

## 🔬 Algoritmos de Cálculo

### Pêndulo Simples

1. **Cálculo principal:**
   ```
   g = 4π²L / T²
   ```

2. **Propagação de incertezas:**
   ```
   δg/g = √[(δL/L)² + (2·δT/T)²]
   δg_absoluta = g · (δg/g)
   ```

3. **Erro percentual vs referência:**
   ```
   erro% = |g_calc - g_ref| / g_ref × 100
   ```

4. **Período teórico (para análise):**
   ```
   T_teórico = 2π√(L / g_ref)
   ```

---

### Lei de Hooke

1. **Conversão de massa para força:**
   ```
   F = m·g  (g = 9.80665 m/s²)
   ```

2. **Regressão linear (passando pela origem):**
   ```
   k = Σ(F·Δx) / Σ(Δx²)
   ```

3. **Coeficiente de determinação:**
   ```
   SS_tot = Σ(F_obs - F_médio)²
   SS_res = Σ(F_obs - F_pred)²
   R² = 1 - SS_res / SS_tot
   ```

4. **Incerteza em k:**
   ```
   δk = k · δx / x_médio
   ```

---

### Elevador Hidráulico (Pressão)

1. **Áreas dos pistões:**
   ```
   A = π·(D/2)²
   ```

2. **Pressão aplicada:**
   ```
   P = F₁ / A₁
   ```

3. **Força teórica de saída:**
   ```
   F₂ = P·A₂ = F₁·(A₂/A₁)
   ```

4. **Razão de amplificação:**
   ```
   Amp = A₂/A₁
   ```

5. **Erro experimental (se fornecido):**
   ```
   erro% = |F₂_teórica - F₂_exp| / F₂_teórica × 100
   ```

6. **Princípio de Pascal:**
   ```
   P₁ = P₂ → F₁/A₁ = F₂/A₂
   Pressão transmitida igualmente por todo o fluido
   ```

---

## 🔐 Segurança

- Senhas armazenadas com `password_hash(BCRYPT)`
- Sessões com `httponly=true` e `samesite=Lax`
- Nomes de controller/action validados por regex antes da instanciação
- PDO com `EMULATE_PREPARES=false` (prepared statements reais)
- Erros de BD nunca expostos ao cliente

---

## 📱 Frontend

- Mobile-first, sem frameworks externos
- Estética "Scientific Terminal / Blueprint"
- Fontes: **Syne** (sans) + **Space Mono** (monospace)
- SPA com navegação por telas via JavaScript puro
- Comunicação assíncrona com `fetch` + JSON
- Feedback visual: loader, toast de erro/sucesso
- Tabs para alternar entre "Calcular" e "Histórico"
- Formulários dinâmicos (ex: adicionar medições em Lei de Hooke)

---

## 📊 Fluxo de um Experimento

1. **Aluno faz login** → tela de menu com 3 experimentos
2. **Aluno escolhe experimento** → tela com abas "Calcular" e "Histórico"
3. **Aba Calcular:**
   - Preenche dados do experimento
   - Clica "CALCULAR"
   - Backend realiza cálculos (PhysicsService)
   - Resultados aparecem dinamicamente
   - Dados são persistidos na BD (Experimento + Resultado)
4. **Aba Histórico:**
   - Lista todos os cálculos anteriores do aluno para este experimento

---

## 🛠 Dependências

- **PHP 7.4+** com PDO para MySQL
- **MySQL/MariaDB 5.7+**
- **Navegador moderno** (Chrome, Safari, Firefox, Edge)

---

## 📝 Licença

Projeto educacional — ISUTC 2026
