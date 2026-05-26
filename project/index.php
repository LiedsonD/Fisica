<?php
/**
 * index.php — Ponto de entrada da aplicação Física Lab
 *
 * Responsabilidades:
 *   1. Registrar o autoloader PSR-4 simplificado
 *   2. Iniciar e configurar a sessão PHP
 *   3. Definir constantes globais
 *   4. Redirecionar requisições de API para o router
 *   5. Servir o frontend (app.html) para requisições normais
 */

declare(strict_types=1);

// ----------------------------------------------------------------
// Constantes globais
// ----------------------------------------------------------------
define('APP_ROOT',    __DIR__);
define('APP_VERSION', '1.0.0');
define('APP_ENV',     getenv('APP_ENV') ?: 'development');

// ----------------------------------------------------------------
// Configurações de erro
// ----------------------------------------------------------------
if (APP_ENV === 'development') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
}

// ----------------------------------------------------------------
// Autoloader PSR-4 simplificado
// Mapeia namespaces para diretórios:
//   Controllers\ → /controllers/
//   Models\      → /models/
//   Services\    → /services/
// ----------------------------------------------------------------
spl_autoload_register(function (string $classeCompleta): void {
    // Separar namespace do nome da classe
    $partes     = explode('\\', $classeCompleta);
    $namespace  = $partes[0];              // ex: "Controllers"
    $nomeClasse = end($partes);            // ex: "AuthController"

    $mapeamento = [
        'Controllers' => APP_ROOT . '/controllers',
        'Models'      => APP_ROOT . '/models',
        'Services'    => APP_ROOT . '/services',
    ];

    if (!isset($mapeamento[$namespace])) {
        return; // namespace não mapeado — ignora
    }

    $arquivo = $mapeamento[$namespace] . DIRECTORY_SEPARATOR . $nomeClasse . '.php';

    if (file_exists($arquivo)) {
        require_once $arquivo;
    }
});

// ----------------------------------------------------------------
// Sessão PHP segura
// ----------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 3600,          // 1 hora
        'path'     => '/',
        'secure'   => false,         // true em produção (HTTPS)
        'httponly' => true,          // impede acesso via JS
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ----------------------------------------------------------------
// Roteamento:
//   /router.php (ou ?rpc=1) → API JSON
//   qualquer outra URL      → frontend SPA
// ----------------------------------------------------------------
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if (
    str_ends_with($uri, '/router.php') ||
    isset($_GET['rpc'])
) {
    // Delegado ao router — o router faz require deste arquivo,
    // então não há risco de loop.
    return;
}

// Servir o frontend para qualquer outra rota
$frontend = APP_ROOT . '/views/app.html';
if (file_exists($frontend)) {
    readfile($frontend);
} else {
    http_response_code(404);
    echo 'Frontend não encontrado.';
}
