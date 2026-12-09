<?php
declare(strict_types=1);

/** Escapa texto para HTML. */
function e(mixed $valor): string
{
    return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL interna respetando la ruta base configurada. */
function url(string $ruta = '/'): string
{
    $base = rtrim((string) config('ruta_base', ''), '/');
    return $base . '/' . ltrim($ruta, '/');
}

function redirigir(string $ruta): never
{
    header('Location: ' . (str_starts_with($ruta, 'http') ? $ruta : url($ruta)), true, 303);
    exit;
}

class ErrorHttp extends RuntimeException
{
    public function __construct(public readonly int $estado, string $mensaje = '')
    {
        parent::__construct($mensaje);
    }
}

function no_encontrado(string $mensaje = 'No existe.'): never
{
    throw new ErrorHttp(404, $mensaje);
}

/** Pinta una vista dentro del layout. */
function vista(string $nombre, array $datos = [], string $layout = 'layout'): void
{
    $contenido = capturar_vista($nombre, $datos);
    if ($layout === '') {
        echo $contenido;
        return;
    }
    echo capturar_vista('partes/' . $layout, $datos + ['contenido' => $contenido]);
}

function capturar_vista(string $nombre, array $datos = []): string
{
    $archivo = __DIR__ . '/vistas/' . $nombre . '.php';
    if (!is_file($archivo)) {
        throw new RuntimeException("Vista inexistente: $nombre");
    }
    // Función aparte para que las variables de la vista no choquen con las de aquí ($datos, $nombre...).
    $pintar = static function (string $__archivo, array $__datos): void {
        extract($__datos, EXTR_SKIP);
        require $__archivo;
    };
    ob_start();
    try {
        $pintar($archivo, $datos);
    } catch (Throwable $e) {
        ob_end_clean();
        throw $e;
    }
    return (string) ob_get_clean();
}

/* ---------- Entrada ---------- */

function entrada(string $clave, string $defecto = ''): string
{
    $v = $_POST[$clave] ?? $defecto;
    return is_string($v) ? trim($v) : $defecto;
}

function entrada_int(string $clave, int $defecto = 0): int
{
    $v = $_POST[$clave] ?? null;
    return is_numeric($v) ? (int) $v : $defecto;
}

function entrada_bool(string $clave): bool
{
    return isset($_POST[$clave]) && $_POST[$clave] !== '0' && $_POST[$clave] !== '';
}

/** Lee horas escritas como "1,5", "1.5", "1:30" o "90 min" y devuelve minutos. */
function leer_horas(string $texto): ?int
{
    $t = mb_strtolower(trim($texto));
    if ($t === '') {
        return null;
    }
    if (preg_match('/^(\d+)\s*min$/', $t, $m)) {
        return (int) $m[1];
    }
    if (preg_match('/^(\d+):(\d{1,2})$/', $t, $m)) {
        return (int) $m[1] * 60 + (int) $m[2];
    }
    $t = str_replace([' ', 'h'], '', $t);
    $t = str_replace(',', '.', $t);
    if (!is_numeric($t) || (float) $t < 0) {
        return null;
    }
    return (int) round((float) $t * 60);
}

/* ---------- Mensajes breves (flash) ---------- */

function aviso(string $texto, string $tipo = 'ok'): void
{
    $_SESSION['avisos'][] = ['texto' => $texto, 'tipo' => $tipo];
}

function tomar_avisos(): array
{
    $a = $_SESSION['avisos'] ?? [];
    unset($_SESSION['avisos']);
    return $a;
}

/** Guarda los datos del formulario y errores para volver a pintarlos tras redirigir. */
function recordar_formulario(array $errores): void
{
    $_SESSION['form_anterior'] = $_POST;
    $_SESSION['form_errores'] = $errores;
}

function valor_anterior(string $clave, mixed $defecto = ''): mixed
{
    return $_SESSION['form_anterior'][$clave] ?? $defecto;
}

function errores_formulario(): array
{
    return $_SESSION['form_errores'] ?? [];
}

function limpiar_formulario(): void
{
    unset($_SESSION['form_anterior'], $_SESSION['form_errores']);
}

/* ---------- Fechas ---------- */

const DIAS_SEMANA = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];
const MESES = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

const FORMATOS_FECHA = [
    'dd/mm/aaaa' => 'd/m/Y',
    'dd-mm-aaaa' => 'd-m-Y',
    'aaaa-mm-dd' => 'Y-m-d',
    'mm/dd/aaaa' => 'm/d/Y',
];

function fecha(DateTimeInterface|string|null $f): string
{
    if ($f === null || $f === '') {
        return '';
    }
    $d = $f instanceof DateTimeInterface ? $f : new DateTimeImmutable($f);
    $formato = FORMATOS_FECHA[ajuste('formato_fecha')] ?? 'd/m/Y';
    return $d->format($formato);
}

function hora(DateTimeInterface|string|null $h): string
{
    if ($h === null || $h === '') {
        return '';
    }
    $d = $h instanceof DateTimeInterface ? $h : new DateTimeImmutable($h);
    return ajuste('formato_hora') === '12' ? $d->format('g:i a') : $d->format('G:i');
}

/** "Miércoles, 9 de diciembre" */
function fecha_larga(DateTimeInterface $d): string
{
    return DIAS_SEMANA[(int) $d->format('N')] . ', ' . $d->format('j') . ' de ' . MESES[(int) $d->format('n')];
}

/** Días de la semana en el orden elegido en los ajustes (lunes o domingo primero). */
function orden_dias_semana(): array
{
    return ajuste('semana_empieza') === 'domingo' ? [7, 1, 2, 3, 4, 5, 6] : [1, 2, 3, 4, 5, 6, 7];
}

function ahora(): DateTimeImmutable
{
    return new DateTimeImmutable('now');
}

/** Ruta de vuelta enviada en el formulario («volver»), solo si es interna de la app. */
function ruta_volver(string $defecto): string
{
    $v = entrada('volver');
    return preg_match('#^/(?!/)[a-z0-9/_-]*(\?[a-z0-9=&_%-]*)?(\#[a-z0-9-]+)?$#', $v) ? $v : $defecto;
}
