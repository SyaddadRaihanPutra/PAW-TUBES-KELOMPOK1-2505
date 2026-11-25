@props(['product'])
@php($s = $product->stockStatus())
<span class="badge {{ ['aman' => 'bg-green-lt', 'menipis' => 'bg-yellow-lt', 'habis' => 'bg-red-lt'][$s] }}">{{ ucfirst($s) }}</span>
