<?php

declare(strict_types=1);

namespace FrostyMedia\MSFeaturedImage;

use function array_unshift;
use function is_file;
use function rtrim;
use function spl_autoload_register;
use function str_replace;
use function strlen;
use function strncmp;
use function substr;
use function trim;

/**
 * Minimal PSR-4 autoloader, so the plugin can ship without a Composer `vendor/` directory.
 * @package FrostyMedia\MSFeaturedImage
 */
final class Psr4Autoloader
{

    private const string NAMESPACE_SEPARATOR = '\\';
    private const string FILE_EXTENSION = '.php';

    /**
     * Namespace prefix => list of base directories.
     * @var array<string, list<string>> $prefixes
     */
    private array $prefixes = [];

    /**
     * Register the loader with the SPL autoloader stack.
     */
    public function register(): void
    {
        spl_autoload_register($this->loadClass(...));
    }

    /**
     * Adds a base directory for a namespace prefix.
     * @param string $prefix The namespace prefix.
     * @param string $base_dir A base directory for class files in the namespace.
     * @param bool $prepend Search this directory first instead of last.
     * @return $this
     */
    public function addNamespace(string $prefix, string $base_dir, bool $prepend = false): self
    {
        $prefix = trim($prefix, self::NAMESPACE_SEPARATOR) . self::NAMESPACE_SEPARATOR;
        $base_dir = rtrim($base_dir, '/' . DIRECTORY_SEPARATOR) . '/';
        $this->prefixes[$prefix] ??= [];

        if ($prepend) {
            array_unshift($this->prefixes[$prefix], $base_dir);
        } else {
            $this->prefixes[$prefix][] = $base_dir;
        }

        return $this;
    }

    /**
     * Loads the class file for a given class name.
     * @param string $class_name The fully-qualified class name.
     */
    private function loadClass(string $class_name): void
    {
        foreach ($this->prefixes as $prefix => $base_dirs) {
            if (strncmp($prefix, $class_name, strlen($prefix)) !== 0) {
                continue;
            }

            $relative = str_replace(self::NAMESPACE_SEPARATOR, '/', substr($class_name, strlen($prefix)));
            foreach ($base_dirs as $base_dir) {
                $file = $base_dir . $relative . self::FILE_EXTENSION;
                if (is_file($file)) {
                    require $file;
                    return;
                }
            }
        }
    }
}
