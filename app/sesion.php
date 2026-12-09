<?php
declare(strict_types=1);

const MAX_INTENTOS = 5;          // intentos fallidos permitidos...
const VENTANA_INTENTOS = 900;    // ...en 15 minutos por IP
const DURACION_SESION = 60 * 60 * 24 * 30; // 30 días: es una app personal en dispositivos propios

function iniciar_sesion_php(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('planner_sesion');
    session_set_cookie_params([
        'lifetime' => DURACION_SESION,
        'path' => (rtrim((string) config('ruta_base', ''), '/') ?: '') . '/',
        'secure' => (bool) config('https', true),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.gc_maxlifetime', (string) DURACION_SESION);
    ini_set('session.use_strict_mode', '1');
    $ruta = RAIZ . '/storage/sesiones';
    if (!is_dir($ruta)) {
        @mkdir($ruta, 0700, true);
        @file_put_contents($ruta . '/.htaccess', "Require all denied\nDeny from all\n");
    }
    if (is_dir($ruta) && is_writable($ruta)) {
        session_save_path($ruta);
    }
    session_start();
}

function usuaria_actual(): ?array
{
    $id = $_SESSION['usuaria_id'] ?? null;
    if (!$id) {
        return null;
    }
    static $cache = null;
    if ($cache === null || (int) $cache['id'] !== (int) $id) {
        $cache = fila('SELECT id, usuario FROM usuarias WHERE id = ?', [$id]);
    }
    return $cache;
}

function exigir_acceso(): void
{
    if (!usuaria_actual()) {
        $_SESSION['volver_a'] = $_SERVER['REQUEST_URI'] ?? '/';
        redirigir('/entrar');
    }
}

/* ---------- CSRF ---------- */

function token_csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function campo_csrf(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(token_csrf()) . '">';
}

function comprobar_csrf(): void
{
    $enviado = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!is_string($enviado) || !hash_equals(token_csrf(), $enviado)) {
        throw new ErrorHttp(419, 'La página ha caducado. Vuelve atrás, recarga y repite la acción.');
    }
}

/* ---------- Acceso ---------- */

function ip_cliente(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'desconocida'), 0, 45);
}

function demasiados_intentos(): bool
{
    $n = (int) valor(
        'SELECT COUNT(*) FROM intentos_acceso WHERE ip = ? AND momento > ?',
        [ip_cliente(), date('Y-m-d H:i:s', time() - VENTANA_INTENTOS)]
    );
    return $n >= MAX_INTENTOS;
}

function registrar_intento_fallido(): void
{
    insertar('intentos_acceso', ['ip' => ip_cliente(), 'momento' => date('Y-m-d H:i:s')]);
    consulta('DELETE FROM intentos_acceso WHERE momento < ?', [date('Y-m-d H:i:s', time() - 86400)]);
}

function intentar_entrar(string $usuario, string $clave): bool
{
    $u = fila('SELECT id, hash FROM usuarias WHERE usuario = ?', [$usuario]);
    // Verificamos siempre un hash para no revelar por el tiempo de respuesta si el usuario existe.
    $hash = $u['hash'] ?? '$2y$10$65e1AxZNtaXORzAZiLMLh.W4/seMvtR.NN9DjDktn0EhEgARKq0BG';
    $ok = password_verify($clave, $hash) && $u !== null;
    if (!$ok) {
        registrar_intento_fallido();
        return false;
    }
    if (password_needs_rehash($u['hash'], PASSWORD_DEFAULT)) {
        consulta('UPDATE usuarias SET hash = ? WHERE id = ?', [password_hash($clave, PASSWORD_DEFAULT), $u['id']]);
    }
    session_regenerate_id(true);
    $_SESSION['usuaria_id'] = (int) $u['id'];
    consulta('DELETE FROM intentos_acceso WHERE ip = ?', [ip_cliente()]);
    return true;
}

function salir(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

/** Requisitos de contraseña fuerte. Devuelve el error o null si vale. */
function validar_clave(string $clave, string $usuario = ''): ?string
{
    if (mb_strlen($clave) < 12) {
        return 'La contraseña debe tener al menos 12 caracteres.';
    }
    if ($usuario !== '' && mb_stripos($clave, $usuario) !== false) {
        return 'La contraseña no puede contener el nombre de usuario.';
    }
    $tipos = (int) preg_match('/[a-záéíóúñ]/u', $clave)
        + (int) preg_match('/[A-ZÁÉÍÓÚÑ]/u', $clave)
        + (int) preg_match('/\d/', $clave)
        + (int) preg_match('/[^\p{L}\d]/u', $clave);
    if ($tipos < 3 && mb_strlen($clave) < 20) {
        return 'Usa al menos tres de estos: minúsculas, mayúsculas, números y símbolos (o una frase de 20 caracteres o más).';
    }
    return null;
}
