<?php
// Entry point for Vercel only. vercel.json sends every request that isn't an image, CSS, JavaScript
// or font file here, and this file passes it on to the normal pages in the project root.
// It isn't used when running the site locally with: php -S localhost:8000

ini_set('display_errors', '0'); // Errors go to the Vercel logs, not to visitors
ini_set('log_errors', '1');
ob_start(); // Hold the page back so the session cookie can still be sent at the end

chdir(dirname(__DIR__)); // The project's require() paths are relative to the root folder
require_once 'model/Database.php';

/**
 * Keeps the session in an encrypted cookie, because Vercel's servers don't share a disk.
 */
class CookieSessionHandler implements SessionHandlerInterface
{
    private const COOKIE = 'demo_session';
    private const CIPHER = 'aes-256-gcm';
    private const LIFETIME = 86400; // 24 hours

    private string $key;
    private string $saved; // What the visitor's cookie holds now
    private string $data;  // What it should hold after this request

    public function __construct(string $secret)
    {
        $this->key = hash('sha256', $secret, true);
        $this->saved = $this->data = $this->decrypt($_COOKIE[self::COOKIE] ?? '');
    }

    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string { return $this->data; }
    public function write(string $id, string $data): bool { $this->data = $data; return true; }
    public function destroy(string $id): bool { $this->data = ''; return true; }
    public function gc(int $max_lifetime): int { return 0; }

    // Runs once at the end of the request, and only sends a cookie if something changed
    public function sendCookie(): void
    {
        session_write_close(); // PHP would otherwise save the session after this runs
        if ($this->data === $this->saved) {
            return;
        }
        setcookie(self::COOKIE, $this->data === '' ? '' : $this->encrypt($this->data), [
            'expires' => $this->data === '' ? 1 : time() + self::LIFETIME,
            'path' => '/',
            'secure' => getenv('VERCEL') !== false,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function encrypt(string $data): string
    {
        $iv = random_bytes(12);
        $payload = json_encode(['expires' => time() + self::LIFETIME, 'data' => base64_encode($data)]);
        $encrypted = openssl_encrypt($payload, self::CIPHER, $this->key, OPENSSL_RAW_DATA, $iv, $tag);
        return base64_encode($iv . $tag . $encrypted);
    }

    private function decrypt(string $cookie): string
    {
        $raw = base64_decode($cookie, true);
        if ($raw === false || strlen($raw) <= 28) {
            return '';
        }
        $payload = openssl_decrypt(substr($raw, 28), self::CIPHER, $this->key, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        $payload = $payload === false ? null : json_decode($payload, true);
        return isset($payload['expires']) && $payload['expires'] > time() ? base64_decode($payload['data']) : '';
    }
}

$secret = getenv('SESSION_SECRET');
if (!$secret) {
    http_response_code(500);
    exit('Setup needed: add SESSION_SECRET to the Vercel environment variables, then redeploy.');
}

ini_set('session.use_cookies', '0'); // Only the encrypted cookie above is needed
$sessionHandler = new CookieSessionHandler($secret);
session_set_save_handler($sessionHandler, true);
register_shutdown_function([$sessionHandler, 'sendCookie']);

// If the demo database was reset, a visitor may be logged in to an account that is gone. Log them out.
session_start(['read_and_close' => true]);
if (isset($_SESSION['userID'])) {
    $check = Database::getInstance()->getDBConnection()->prepare('SELECT 1 FROM users WHERE id = ?');
    $check->execute([$_SESSION['userID']]);
    if (!$check->fetchColumn()) {
        $sessionHandler->destroy('');
    }
}
$_SESSION = [];

// Only these files can be opened by address
$path = ltrim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
if ($path === '') {
    $path = 'index.php';
}

if (in_array($path, ['index.php', 'search.php', 'profile.php', 'captchaImage.php'], true)) {
    require $path;
} else {
    http_response_code(404);
    echo str_replace('index.php', '/index.php', file_get_contents('view/404.phtml'));
}
