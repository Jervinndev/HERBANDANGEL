<?php
declare(strict_types=1);

// Shared formatting and page-heading output helpers.
function money(mixed $amount): string
{
    return '₱' . number_format((float)$amount, 2);
}

function page_heading(string $heading, string $description, string $action = ''): void
{
    echo '<div class="page-heading"><div><h1>' . e($heading) . '</h1><p>' . e($description) . '</p></div>' . $action . '</div>';
}

function status_badge(string $status): string
{
    $class = match (strtolower($status)) {
        'pending', 'scheduled', 'open', 'partially paid', 'in progress' => 'badge-soft-amber',
        'rejected', 'overdue', 'cancelled', 'voided', 'no show' => 'badge-soft-red',
        'approved', 'completed', 'released', 'paid', 'confirmed' => 'badge-soft-green',
        default => 'badge-soft-blue',
    };
    return '<span class="badge ' . $class . '">' . e($status) . '</span>';
}
