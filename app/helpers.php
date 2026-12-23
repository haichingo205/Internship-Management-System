<?php
declare(strict_types=1);

/** Escape dữ liệu đầu ra HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Thư mục gốc web của public/, ví dụ "/TieuLuan/public" (tự nhận diện, không cần cấu hình). */
function base_url(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    return rtrim($dir, '/');
}

function asset(string $path): string
{
    return base_url() . '/assets/' . ltrim($path, '/');
}

function route_url(string $slug): string
{
    return base_url() . '/?page=' . rawurlencode($slug);
}

/** Nạp một file template với biến cục bộ, không làm rò biến ra ngoài. */
function include_template(string $file, array $data = []): void
{
    (static function (string $__file, array $__data): void {
        extract($__data, EXTR_SKIP);
        require $__file;
    })($file, $data);
}

function partial(string $name, array $data = []): void
{
    include_template(APP_PATH . '/view/partials/' . $name . '.php', $data);
}

/** Render view trang con vào layout master. */
function render_page(string $view, array $data = []): void
{
    ob_start();
    include_template(APP_PATH . '/view/' . $view . '.php', $data);
    $data['content'] = (string) ob_get_clean();
    include_template(APP_PATH . '/view/layout/master.php', $data);
}


/** Render view Giảng viên bằng Master Lecturer Layout riêng. */
function render_lecturer_page(string $view, array $data = []): void
{
    ob_start();
    include_template(APP_PATH . '/view/' . $view . '.php', $data);
    $data['content'] = (string) ob_get_clean();
    include_template(APP_PATH . '/view/layout/master_lecturer.php', $data);
}
