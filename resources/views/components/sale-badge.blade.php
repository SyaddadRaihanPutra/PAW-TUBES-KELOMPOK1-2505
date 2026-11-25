@props(['sale'])
<span class="badge bg-{{ $sale->statusColor() }}-lt">{{ $sale->statusLabel() }}</span>
