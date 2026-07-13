<?php
function formatMoney(float $amount, string $symbol = '৳'): string {
    return $symbol . ' ' . number_format($amount, 2);
}

function formatDate(?string $date): string {
    if (!$date) return '-';
    return date('d M Y', strtotime($date));
}

function formatDateTime(?string $dt): string {
    if (!$dt) return '-';
    return date('d M Y, h:i A', strtotime($dt));
}

function formatMonth(?string $ym): string {
    if (!$ym) return '-';
    return date('M Y', strtotime($ym . '-01'));
}

function sanitize(string $value): string {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function jsonResponse(bool $success, string $message = '', $data = null): void {
    header('Content-Type: application/json');
    echo json_encode(['success' => $success, 'message' => $message, 'data' => $data]);
    exit;
}

function feeBadgeClass(?string $paidDate): string {
    return $paidDate ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger';
}

function attendanceBadgeClass(string $status): string {
    return match ($status) {
        'present' => 'bg-success-subtle text-success',
        'late'    => 'bg-warning-subtle text-warning',
        'absent'  => 'bg-danger-subtle text-danger',
        default   => 'bg-secondary-subtle text-secondary',
    };
}

function studentBadgeClass(string $status): string {
    return $status === 'active' ? 'status-active' : 'bg-secondary-subtle text-secondary';
}
