<div class="empty-state">
    @if (! empty($title))
        <strong>{{ $title }}</strong>
    @endif
    <p>{{ $message ?? 'Belum ada data tersedia.' }}</p>
</div>
