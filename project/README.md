# ⚗️ Física Lab — Documentação Completa

Plataforma mobile de auxílio para experimentos laboratoriais de Física.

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
│   └── HidraulicoController.php  ← Elevador Hidráulico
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

## 🧪 Exemplos de Requisições RPC

### Login
```json
{
  "controller": "Auth",
  "action"    : "login",
  "payload"   : {
    "matricula": "2024001",
    "senha"    : "password"
  }
}
```

### Pêndulo Simples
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

**Resposta:**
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

### Lei de Hooke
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
    "incert_x": 0.0005
  }
}
```

### Elevador Hidráulico
```json
{
  "controller": "Hidraulico",
  "action"    : "calcular",
  "payload"   : {
    "forca_entrada_N"  : 50.0,
    "diam_entrada_m"   : 0.050,
    "diam_saida_m"     : 0.200,
    "forca_saida_exp_N": 790.0
  }
}
```

---

## 🔬 Física Implementada

### 1. Pêndulo Simples
- **Fórmula:** `g = 4π²L / T²`
- **Propagação de incertezas:**
  `δg/g = √[(δL/L)² + (2δT/T)²]`
- **Saídas:** g calculado, T teórico, incerteza absoluta/relativa, erro vs. CGPM

### 2. Lei de Hooke
- **Fórmula:** `F = k · Δx` com `k = ΣF·Δx / ΣΔx²`
- **Método:** Regressão linear por mínimos quadrados (passando pela origem)
- **Saídas:** constante k, R², incerteza de k, interpretação qualitativa

### 3. Elevador Hidráulico (Pascal)
- **Fórmula:** `F₁/A₁ = F₂/A₂`  →  `A = π(D/2)²`
- **Saídas:** F₂ teórica, pressão P, razão de amplificação, erro experimental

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
         User model         PhysicsService + Experimento model + Resultado model
               │
         Database (PDO Singleton)
               │
           MySQL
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
