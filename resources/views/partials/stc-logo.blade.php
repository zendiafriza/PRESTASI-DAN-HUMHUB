@php
  $size = (int) ($size ?? 32);
  $withText = (bool) ($withText ?? false);
  $onDark = (bool) ($onDark ?? false);
  $ringFill = $onDark ? '#FFFFFF' : '#DA291C';
  $innerCut = $onDark ? '#DA291C' : '#FFFFFF';
@endphp
<span class="stc-logo-lockup {{ $onDark ? 'is-on-dark' : '' }}" style="display:inline-flex;align-items:center;gap:{{ max(6, intval($size * 0.24)) }}px;flex-shrink:0;">
  <svg viewBox="0 0 100 100" width="{{ $size }}" height="{{ $size }}" role="img" aria-label="Save the Children" style="display:block;flex-shrink:0;">
    <!-- Red circular badge (or White on dark/red) -->
    <circle cx="50" cy="50" r="48" fill="{{ $ringFill }}"/>
    <!-- Inner white ring cutout (matching Save the Children emblem) -->
    <circle cx="50" cy="50" r="40" fill="none" stroke="{{ $innerCut }}" stroke-width="4.2" stroke-dasharray="198 54" stroke-dashoffset="-128"/>
    <!-- Raised arms & child body silhouette (matching Brand Guideline p.1 & p.2) -->
    <path d="M16 28 C23 23 30 27 36 33 C41 37.5 45.2 39.2 50 39.2 C54.8 39.2 59 37.5 64 33 C70 27 77 23 84 28 C78 34.5 70 40 65 47 C61.2 52 61.5 58 63 65 C64.8 73 67.5 80 71 86.5 C64.8 90.2 57.6 92.2 50 92.2 C42.4 92.2 35.2 90.2 29 86.5 C32.5 80 35.2 73 37 65 C38.5 58 38.8 52 35 47 C30 40 22 34.5 16 28 Z" fill="{{ $innerCut }}"/>
    <!-- Head -->
    <circle cx="50" cy="23.5" r="11.2" fill="{{ $innerCut }}"/>
    <!-- Thin collar curve separating head and arms -->
    <path d="M35.5 29 C39.5 34.8 44.5 37.5 50 37.5 C55.5 37.5 60.5 34.8 64.5 29" fill="none" stroke="{{ $ringFill }}" stroke-width="3.6" stroke-linecap="round"/>
  </svg>
  @if ($withText)
    <span class="stc-wordmark" style="font-family:'Lato',Arial,sans-serif;font-weight:900;font-size:{{ max(13, intval($size * 0.48)) }}px;letter-spacing:-0.015em;line-height:1;white-space:nowrap;">Save the Children</span>
  @endif
</span>
