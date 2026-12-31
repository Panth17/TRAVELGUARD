<?php
declare(strict_types=1);

/**
 * Minimal .env loader. No Composer, no dependencies.
 * Values are kept in memory only (nothing is written to $_ENV / $_SERVER / putenv).
 */
final class Env
{
    /** @var array<string,string> */
    private static array $vars = [];
    private static bool $loaded = false;

    public static function load(string $file): bool
    {
        if (!is_file($file) || !is_readable($file)) {
            return false;
        }

        $content = file_get_contents($file);
        if ($content === false) {
            return false;
        }

        // Strip a UTF-8 BOM if an editor added one.
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;

        foreach (preg_split('/\R/', $content) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }

            $eq = strpos($line, '=');
            if ($eq === false) {
                continue;
            }

            $key   = trim(substr($line, 0, $eq));
            $value = trim(substr($line, $eq + 1));

            if (preg_match('/^[A-Z][A-Z0-9_]*$/', $key) !== 1) {
                continue;
            }

            $first = $value !== '' ? $value[0] : '';
            if (($first === '"' || $first === "'") && strlen($value) >= 2 && substr($value, -1) === $first) {
                $value = substr($value, 1, -1);
            } else {
                $hash = strpos($value, ' #');
                if ($hash !== false) {
                    $value = rtrim(substr($value, 0, $hash));
                }
            }

            self::$vars[$key] = $value;
        }

        self::$loaded = true;
        return true;
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        if (array_key_exists($key, self::$vars)) {
            return self::$vars[$key];
        }

        // Fall back to real server environment variables (useful on some hosts).
        $real = getenv($key);
        return $real !== false ? $real : $default;
    }

    public static function isLoaded(): bool
    {
        return self::$loaded;
    }
}

function env(string $key, ?string $default = null): ?string
{
    return Env::get($key, $default);
}