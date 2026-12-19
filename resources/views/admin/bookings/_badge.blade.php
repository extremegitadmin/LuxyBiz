@php
    $maps = [
        'status' => [
            'pending' => 'warning', 'availability_pending' => 'warning', 'supplier_pending' => 'warning', 'payment_pending' => 'warning',
            'partially_confirmed' => 'info', 'confirmed' => 'success', 'rejected' => 'dark', 'cancellation_requested' => 'danger',
            'refund_processing' => 'danger', 'cancelled' => 'secondary', 'completed' => 'info',
        ],
        'payment' => ['unpaid' => 'danger', 'partial' => 'warning', 'paid' => 'success', 'refunded' => 'secondary'],
    ];
    $color = $maps[$kind][$value] ?? 'secondary';
    $text = $kind === 'status' ? (\App\Models\Booking::STATUS_LABELS[$value] ?? ucfirst(str_replace('_', ' ', (string) $value))) : ucfirst(str_replace('_', ' ', (string) $value));
@endphp
<span class="badge bg-{{ $color }}">{{ $text }}</span>
