<ul style="list-style: none; margin: 0; padding: 0; display: grid; gap: 0.65rem;">
    @foreach ($items as $contactItem)
        <li style="display: flex; flex-wrap: wrap; align-items: baseline; gap: 0.5rem 0.65rem; padding: 0.78rem 1rem; background: var(--white); border: 1px solid var(--border-200); border-left: 4px solid var(--gold-500); border-radius: var(--radius-sm);">
            <span class="badge badge--navy">Kontak</span>
            <div>
                <strong style="color: var(--navy-900);">{{ $contactItem->judul }}:</strong>
                <span style="color: var(--ink-700); white-space: pre-line;">{{ $contactItem->isi_konten }}</span>
            </div>
        </li>
    @endforeach
</ul>
