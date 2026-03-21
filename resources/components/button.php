<?php
/**
 * Button component
 *
 * Props:
 *   label   – Button text (default: 'Submit')
 *   type    – HTML button type: 'button' | 'submit' | 'reset' (default: 'button')
 *   variant – 'primary' | 'secondary' | 'danger' | 'outline'  (default: 'primary')
 *   href    – When set, renders an <a> tag instead of <button>
 *   id      – Optional HTML id attribute
 *   class   – Additional CSS class names
 *   disabled – When truthy, button is disabled
 *
 * Slot: Overrides the label when provided.
 *
 * Usage:
 *   echo Component::render('button', ['label' => 'Save', 'variant' => 'primary', 'type' => 'submit']);
 *   echo Component::render('button', ['label' => 'Delete', 'variant' => 'danger']);
 *   echo Component::render('button', ['href' => '/dashboard', 'label' => 'Go to Dashboard']);
 */

$label   = $props['label']    ?? 'Submit';
$type    = $props['type']     ?? 'button';
$variant = $props['variant']  ?? 'primary';
$href    = $props['href']     ?? null;
$id      = $props['id']       ?? '';
$extra   = $props['class']    ?? '';
$disabled = !empty($props['disabled']);

$content = $slot ?: htmlspecialchars($label);

$styles = [
    'primary'   => 'background:#2563eb;color:#fff;border:none;',
    'secondary' => 'background:#e2e8f0;color:#334155;border:none;',
    'danger'    => 'background:#dc2626;color:#fff;border:none;',
    'outline'   => 'background:transparent;color:#2563eb;border:2px solid #2563eb;',
];

$baseStyle = 'display:inline-block;padding:10px 22px;border-radius:8px;font-size:.95rem;'
           . 'font-weight:600;cursor:pointer;text-decoration:none;transition:opacity .2s;';
$varStyle  = $styles[$variant] ?? $styles['primary'];
$fullStyle = $baseStyle . $varStyle . ($disabled ? 'opacity:.55;cursor:not-allowed;' : '');

$idAttr = $id ? " id=\"{$id}\"" : '';
$cls    = trim("phpfw-btn {$extra}");
?>
<?php if ($href): ?>
<a href="<?= htmlspecialchars($href) ?>"
   class="<?= $cls ?>"
   style="<?= $fullStyle ?>"
    <?= $idAttr ?>
    <?= $disabled ? 'aria-disabled="true"' : '' ?>
>
    <?= $content ?>
</a>
<?php else: ?>
<button type="<?= htmlspecialchars($type) ?>"
        class="<?= $cls ?>"
        style="<?= $fullStyle ?>"
        <?= $idAttr ?>
        <?= $disabled ? 'disabled' : '' ?>
>
    <?= $content ?>
</button>
<?php endif; ?>
