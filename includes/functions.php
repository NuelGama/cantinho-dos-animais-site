<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . $path, true, 303);
    exit;
}

function app_url(string $path = ''): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
    $base = rtrim(dirname($script), '/');
    if (str_ends_with($base, '/admin')) {
        $base = substr($base, 0, -6);
    }
    return $base . '/' . ltrim($path, '/');
}

function icon_svg(string $name, string $class = ''): string
{
    $paths = [
        'food' => '<path d="M4 9h16l-1.3 10H5.3L4 9Z"/><path d="M8 9a4 4 0 0 1 8 0M9 14h.01M15 14h.01"/>',
        'health' => '<path d="M12 21s-8-4.4-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 10c0 6.6-8 11-8 11Z"/><path d="M9 12h6M12 9v6"/>',
        'collar' => '<path d="M5 5c2.3 3.3 4.7 5 7 5s4.7-1.7 7-5M5 19c2.3-3.3 4.7-5 7-5s4.7 1.7 7 5M12 10v4"/><circle cx="12" cy="12" r="1.2"/>',
        'toy' => '<path d="M8 8 5 5m11 3 3-3M8 16l-3 3m11-3 3 3"/><circle cx="12" cy="12" r="5"/>',
        'sparkle' => '<path d="m12 3 1.6 6.4L20 11l-6.4 1.6L12 19l-1.6-6.4L4 11l6.4-1.6L12 3Z"/><path d="m19 14 .8 2.2L22 17l-2.2.8L19 20l-.8-2.2L16 17l2.2-.8L19 14Z"/>',
        'bed' => '<path d="M4 18V7m0 7h16v4M7 14v-4h4a3 3 0 0 1 3 3v1m-3-4v4m6-3h3a2 2 0 0 1 2 2"/>',
        'store' => '<path d="M4 10v10h16V10M3 10l2-6h14l2 6M3 10a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/><path d="M9 20v-6h6v6"/>',
        'delivery' => '<path d="M3 7h11v10H3zM14 11h4l3 3v3h-7z"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>',
        'pickup' => '<path d="M4 20V8l8-5 8 5v12M9 20v-7h6v7M2 20h20"/>',
        'pin' => '<path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
        'search' => '<circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/>',
        'bag' => '<path d="M4 8h16l-1.3 12H5.3L4 8Z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/>',
        'person' => '<circle cx="12" cy="8" r="3.5"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/>',
        'star' => '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3Z"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
        'whatsapp' => '<path d="M20.4 11.8a8.5 8.5 0 0 1-12.6 7.4L3 20.5l1.3-4.8a8.5 8.5 0 1 1 16.1-3.9Z"/><path d="M8.7 8.2c.2-.4.4-.4.7-.4h.4c.2 0 .3.1.4.4l.7 1.7c.1.2.1.4-.1.6l-.5.6c-.2.2-.2.3 0 .6.7 1.1 1.5 1.8 2.6 2.4.3.1.4.1.6-.1l.8-1c.2-.2.4-.3.7-.2l1.7.8c.3.1.4.3.4.5-.1 1-.6 1.7-1.4 2.1-.7.3-1.5.5-2.4.2-1.1-.3-2.4-.9-3.8-2.2-1.2-1.1-2.1-2.4-2.3-3.4-.2-1 .3-2 .8-2.6Z"/>',
    ];
    $paths['menu'] = '<path d="M4 7h16M4 12h16M4 17h16"/>';
    $paths['paw'] = '<circle cx="7" cy="8" r="2"/><circle cx="12" cy="6" r="2"/><circle cx="17" cy="8" r="2"/><path d="M5 16c0-2.5 3.1-4.5 7-4.5s7 2 7 4.5-2 3.5-4.5 2.5c-1.7-.7-3.3-.7-5 0C7 19.5 5 18.5 5 16Z"/>';
    $paths[$name] ??= $paths['food'];
    $class = ' class="' . e($class !== '' ? $class : 'icon') . '"';
    return '<svg' . $class . ' viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[$name] . '</svg>';
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['_csrf'] ?? '';
    $knownToken = $_SESSION['_csrf'] ?? null;
    if (!is_string($token) || !is_string($knownToken) || $knownToken === '' || !hash_equals($knownToken, $token)) {
        http_response_code(419);
        exit('A sessão expirou. Volte à página anterior e tente novamente.');
    }
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return $value;
}

function default_settings(): array
{
    return [
        'store_name' => 'Cantinho dos Animais',
        'store_subtitle' => 'Casa de Ração · Bazar Agro Pet',
        'address' => 'Estr. Latino Melo Palmital, 9 - Rio da Areia, Saquarema - RJ, 28990-000',
        'whatsapp' => '5522999409967',
        'instagram' => 'https://www.instagram.com/cantinhodosanimaisaqua/',
        'google_rating' => '4.8',
        'google_review_count' => '99',
        'business_hours' => '',
        'delivery_areas' => 'Saquarema e Bacaxá',
        'delivery_threshold' => '50',
        'delivery_fee' => '',
        'closed_days' => 'Domingos e feriados não realizamos entregas',
        'service_store' => '1',
        'service_pickup' => '1',
        'service_delivery' => '1',
        'hero_title' => 'Alimento, saúde e diversão para o seu pet!',
        'hero_description' => 'Rações, medicamentos, acessórios e muito mais para o bem-estar do seu melhor amigo.',
        'hero_image' => 'https://images.unsplash.com/photo-1552053831-71594a27632d?auto=format&fit=crop&w=1800&q=85',
        'top_notice' => 'Entrega grátis em Saquarema e Bacaxá em compras acima de R$ 50',
    ];
}

function settings(): array
{
    static $settings = null;
    if (is_array($settings)) {
        return $settings;
    }
    $settings = default_settings();
    try {
        $rows = db()->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
        foreach ($rows as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Throwable) {
    }
    return $settings;
}

function setting(string $key, ?string $fallback = null): ?string
{
    $all = settings();
    return isset($all[$key]) ? (string) $all[$key] : $fallback;
}

function whatsapp_link(string $message = ''): string
{
    $number = preg_replace('/\D+/', '', setting('whatsapp', '5522999409967') ?? '5522999409967');
    return 'https://wa.me/' . $number . ($message !== '' ? '?text=' . rawurlencode($message) : '');
}

function money(string|float|int|null $amount): string
{
    if ($amount === null || $amount === '') {
        return 'Consulte';
    }
    return 'R$ ' . number_format((float) $amount, 2, ',', '.');
}

function normalize_text(string $value): string
{
    return strtr(mb_strtolower(trim($value), 'UTF-8'), [
        'á'=>'a','à'=>'a','â'=>'a','ã'=>'a','ä'=>'a','å'=>'a',
        'é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','í'=>'i','ì'=>'i','î'=>'i','ï'=>'i',
        'ó'=>'o','ò'=>'o','ô'=>'o','õ'=>'o','ö'=>'o','ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u',
        'ç'=>'c','ñ'=>'n','ý'=>'y','ÿ'=>'y',
    ]);
}

function slugify(string $value): string
{
    $value = normalize_text($value);
    $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
    return trim($value, '-') ?: 'item';
}

function product_image(?string $path): string
{
    if ($path && preg_match('~^(https://|/|assets/uploads/[a-zA-Z0-9._-]+$)~', $path)) {
        return $path;
    }
    return 'assets/logo-cantinho.png';
}

function upload_image(string $field, ?string $current = null): ?string
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return $current;
    }
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('A imagem deve ter até 5 MB.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime]) || @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Envie uma imagem JPG, PNG ou WebP válida.');
    }
    $directory = dirname(__DIR__) . '/assets/uploads';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Não foi possível preparar a pasta de imagens.');
    }
    $name = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $name)) {
        throw new RuntimeException('Não foi possível salvar a imagem. Verifique a permissão da pasta assets/uploads.');
    }
    return 'assets/uploads/' . $name;
}

function format_date(?string $date): string
{
    if (!$date) {
        return '—';
    }
    return date('d/m/Y H:i', strtotime($date));
}

function order_status_label(string $status): string
{
    return [
        'pending' => 'Aguardando confirmação',
        'confirmed' => 'Confirmado',
        'preparing' => 'Em preparação',
        'ready' => 'Pronto para retirada',
        'out_for_delivery' => 'Saiu para entrega',
        'completed' => 'Concluído',
        'cancelled' => 'Cancelado',
    ][$status] ?? 'Aguardando confirmação';
}
