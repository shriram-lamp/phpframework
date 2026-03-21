<?php

/**
 * Component – Reusable HTML component renderer
 *
 * Provides a simple slot-based component system similar to Laravel Blade
 * components. Components are PHP files stored in resources/components/.
 *
 * Inside a component template the following variables are available:
 *   $props  – all key-value props passed to render()
 *   $slot   – the default slot content (HTML string)
 *
 * Usage:
 *   // Render an alert component
 *   echo Component::render('alert', ['type' => 'success', 'message' => 'Saved!']);
 *
 *   // Render with a default slot
 *   echo Component::render('card', ['title' => 'Hello'], '<p>Card body here</p>');
 *
 *   // Inside component file (resources/components/alert.php):
 *   //   <div class="alert alert-<?= $props['type'] ?>">
 *   //       <?= htmlspecialchars($props['message']) ?>
 *   //   </div>
 */

declare(strict_types=1);

namespace Core;

/**
 * Class Component
 */
class Component
{
    /**
     * Render a component by name and return the output as a string.
     *
     * @param  string              $name  Component file name without extension
     *                                    (e.g. 'alert', 'card', 'button').
     * @param  array<string,mixed> $props Key-value props passed to the template.
     * @param  string              $slot  Default slot HTML content.
     * @return string Rendered HTML.
     * @throws \RuntimeException When the component file does not exist.
     */
    public static function render(string $name, array $props = [], string $slot = ''): string
    {
        $file = base_path("resources/components/{$name}.php");

        if (!file_exists($file)) {
            throw new \RuntimeException("Component [{$name}] not found at [{$file}].");
        }

        // Use output buffering to capture the component's output
        ob_start();

        // Expose $props and $slot to the component template
        /** @psalm-suppress PossiblyUnusedVariable */
        $slot  = $slot;
        /** @psalm-suppress PossiblyUnusedVariable */
        $props = $props;

        require $file;

        return ob_get_clean() ?: '';
    }

    /**
     * Echo a component directly (convenience wrapper around render()).
     *
     * @param  string              $name
     * @param  array<string,mixed> $props
     * @param  string              $slot
     * @return void
     */
    public static function echo(string $name, array $props = [], string $slot = ''): void
    {
        echo self::render($name, $props, $slot);
    }

    /**
     * Check whether a component file exists.
     *
     * @param  string $name Component name.
     * @return bool
     */
    public static function exists(string $name): bool
    {
        return file_exists(base_path("resources/components/{$name}.php"));
    }
}
