<?php
/**
 * routes/router.php
 *
 * Router RPC principal da aplicação Física Lab.
 *
 * Fluxo de uma requisição:
 *   1. Frontend envia POST com JSON  { controller, action, payload }
 *   2. Router valida e decodifica o JSON
 *   3. Router localiza o controller no namespace \Controllers\
 *   4. Router instancia o controller e chama a action com o payload
 *   5. Router serializa a resposta em JSON e a devolve
 *
 * Formato da requisição:
 * ┌──────────────────────────────────────────────────────────┐
 * │  POST /router.php                                        │
 * │  Content-Type: application/json                          │
 * │                                                          │
 * │  {                                                       │
 * │    "controller": "Auth",        ← sem sufixo Controller  │
 * │    "action"    : "login",                                │
 * │    "payload"   : { "matricula": "2024001", "senha": "x" }│
 * │  }                                                       │
 * └──────────────────────────────────────────────────────────┘
 *
 * Formato da resposta (sempre JSON):
 * ┌──────────────────────────────────────────────────────────┐
 * │  {                                                       │
 * │    "status"  : "success" | "error",                      │
 * │    "mensagem": "...",                                     │
 * │    "dados"   : { ... } | null,                           │
 * │    "codigo"  : 200 | 400 | 401 | 404 | 500              │
 * │  }                                                       │
 * └──────────────────────────────────────────────────────────┘
 */

// ----------------------------------------------------------------
// 1. Bootstrap — autoload e sessão
// ----------------------------------------------------------------
require_once __DIR__ . '/../index.php';

// ----------------------------------------------------------------
// 2. Cabeçalhos da resposta
// ----------------------------------------------------------------
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');                        // Ajuste em produção
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Responde ao preflight CORS sem processar mais nada
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ----------------------------------------------------------------
// 3. Aceitar somente POST
// ----------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Método não permitido. Use POST.', 405);
}

// ----------------------------------------------------------------
// 4. Ler e decodificar o corpo JSON
// ----------------------------------------------------------------
$corpo = file_get_contents('php://input');

if (empty($corpo)) {
    jsonError('Corpo da requisição vazio.', 400);
}

$dados = json_decode($corpo, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    jsonError('JSON inválido: ' . json_last_error_msg(), 400);
}

// ----------------------------------------------------------------
// 5. Extrair campos obrigatórios
// ----------------------------------------------------------------
$controllerNome = trim($dados['controller'] ?? '');
$actionNome     = trim($dados['action']     ?? '');
$payload        = $dados['payload']         ?? [];

if (empty($controllerNome) || empty($actionNome)) {
    jsonError('Os campos "controller" e "action" são obrigatórios.', 400);
}

// ----------------------------------------------------------------
// 6. Resolver o controller
//    Segurança: aceitar apenas identificadores alfanuméricos
// ----------------------------------------------------------------
if (!preg_match('/^[A-Za-z][A-Za-z0-9]*$/', $controllerNome)) {
    jsonError('Nome de controller inválido.', 400);
}

$classeCompleta = "Controllers\\{$controllerNome}Controller";

if (!class_exists($classeCompleta)) {
    jsonError("Controller \"{$controllerNome}\" não encontrado.", 404);
}

// ----------------------------------------------------------------
// 7. Resolver a action
//    Segurança: aceitar apenas identificadores camelCase / snake_case
// ----------------------------------------------------------------
if (!preg_match('/^[a-z][A-Za-z0-9_]*$/', $actionNome)) {
    jsonError('Nome de action inválido.', 400);
}

$controller = new $classeCompleta();

if (!method_exists($controller, $actionNome)) {
    jsonError("Action \"{$actionNome}\" não encontrada no controller \"{$controllerNome}\".", 404);
}

// ----------------------------------------------------------------
// 8. Executar a action e retornar a resposta
// ----------------------------------------------------------------
try {
    $resposta = $controller->{$actionNome}(is_array($payload) ? $payload : []);

    // Garantir que a resposta seja serializável
    $httpStatus = ($resposta['status'] ?? 'error') === 'success'
        ? 200
        : ($resposta['codigo'] ?? 400);

    http_response_code($httpStatus);
    echo json_encode($resposta, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (\Throwable $e) {
    jsonError('Erro interno do servidor: ' . $e->getMessage(), 500);
}

// ----------------------------------------------------------------
// 9. Helper de resposta de erro
// ----------------------------------------------------------------
function jsonError(string $mensagem, int $codigo = 400): never
{
    http_response_code($codigo);
    echo json_encode([
        'status'   => 'error',
        'mensagem' => $mensagem,
        'codigo'   => $codigo,
        'dados'    => null,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
