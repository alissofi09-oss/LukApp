<?php

namespace App\Support;

/**
 * URL de un archivo CSS/JS con "?v=<fecha de modificación>".
 * Cada vez que se sube una versión nueva del archivo cambia la URL, así el navegador
 * no se queda con la copia vieja guardada en caché.
 */
final class Asset
{
    public static function url(string $path): string
    {
        // En el computador los archivos están en public/; en el hosting, en htdocs/ (junto a laravel_app/)
        foreach ([public_path($path), base_path('../'.$path)] as $file) {
            if (is_file($file)) {
                return asset($path).'?v='.filemtime($file);
            }
        }

        return asset($path);
    }

    /**
     * "Import map" con todos los módulos JS versionados. Los módulos se importan entre sí
     * (import ... from './authModel.js'); sin esto el navegador podría usar una copia vieja
     * de esos archivos aunque el principal sea nuevo.
     */
    public static function importMap(): string
    {
        $dir = collect([public_path('js'), base_path('../js')])->first(fn ($d) => is_dir($d));
        $imports = [];
        if ($dir) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if ($file->getExtension() === 'js') {
                    $relative = 'js/'.str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($dir) + 1));
                    $imports[asset($relative)] = asset($relative).'?v='.$file->getMTime();
                }
            }
        }

        return json_encode(['imports' => $imports], JSON_UNESCAPED_SLASHES);
    }
}
