@php($eager = $eager ?? false)
<div class="directory-photo equipment-photo{{ ($card ?? false) ? ' directory-card-photo' : '' }}" data-equipment-photo>
    <div class="directory-photo-placeholder equipment-photo-placeholder" @if ($item['photo']) hidden @endif>
        <span class="directory-placeholder-icon" aria-hidden="true">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/>
            </svg>
        </span>
        <span>Foto sarana belum tersedia</span>
    </div>
    @if ($item['photo'])
        <img src="{{ $item['photo']['url'] }}" alt="{{ $item['photo']['kind'] === 'reference' ? 'Foto referensi ' : 'Foto ' }}{{ $item['name'] }}"
            loading="{{ $eager ? 'eager' : 'lazy' }}" @if ($eager) fetchpriority="high" @endif decoding="async">
        @if ($item['photo']['kind'] === 'reference')
            <span class="equipment-photo-label">Foto referensi</span>
        @endif
    @endif
</div>
