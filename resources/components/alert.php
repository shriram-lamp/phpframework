<?php
/**
 * Alert component
 *
 * Props:
 *   type    – 'success' | 'error' | 'warning' | 'info'  (default: 'info')
 *   message – Alert message string
 *   title   – Optional bold heading
 *
 * Slot: additional HTML content rendered inside the alert box.
 *
 * Usage:
 *   echo Component::render('alert', ['type' => 'success', 'message' => 'Saved!']);
 */

$type    = $props['type']    ?? 'info';
$message = $props['message'] ?? '';
$title   = $props['title']   ?? null;

$colors = [
    'success' => ['bg' => '#f0fdf4', 'border' => '#86efac', 'text' => '#166534', 'icon' => '✅'],
    'error'   => ['bg' => '#fef2f2', 'border' => '#fca5a5', 'text' => '#991b1b', 'icon' => '❌'],
    'warning' => ['bg' => '#fffbeb', 'border' => '#fcd34d', 'text' => '#92400e', 'icon' => '⚠️'],
    'info'    => ['bg' => '#eff6ff', 'border' => '#93c5fd', 'text' => '#1e40af', 'icon' => 'ℹ️'],
];

$c = $colors[$type] ?? $colors['info'];
?>
<div style="
    background: <?= $c['bg'] ?>;
    border: 1px solid <?= $c['border'] ?>;
    color: <?= $c['text'] ?>;
    border-radius: 8px;
    padding: 14px 18px;
    margin-bottom: 16px;
    display: flex;
    gap: 12px;
    align-items: flex-start;
">
    <span style="font-size:1.2rem;line-height:1.4"><?= $c['icon'] ?></span>
    <div>
        <?php if ($title): ?>
            <strong style="display:block;margin-bottom:4px"><?= htmlspecialchars($title) ?></strong>
        <?php endif; ?>
        <?php if ($message): ?>
            <span><?= htmlspecialchars($message) ?></span>
        <?php endif; ?>
        <?= $slot ?>
    </div>
</div>
