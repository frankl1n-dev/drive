@php($paths = [
    'file' => 'M6 3h8l4 4v14H6zM14 3v4h4M9 12h6M9 16h6',
    'documents' => 'M6 3h8l4 4v14H6zM14 3v4h4M9 12h6M9 16h6',
    'pdf' => 'M6 3h8l4 4v14H6zM14 3v4h4M9 17v-5h2a1.5 1.5 0 0 1 0 3H9',
    'spreadsheets' => 'M4 5h16v14H4zM4 10h16M4 14.5h16M10 5v14',
    'images' => 'M4 5h16v14H4zM4 16l5-5 4 4 2-2 5 5M15 9h.01',
    'folder' => 'M3 6h6l2 2h10v11H3z',
    'trash' => 'M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v5M14 11v5',
    'upload' => 'M12 16V4M7 9l5-5 5 5M4 16v4h16v-4',
    'search' => 'M11 5a6 6 0 1 0 0 12 6 6 0 0 0 0-12M20 20l-4.5-4.5',
    'plus' => 'M12 5v14M5 12h14',
    'dots' => 'M12 5.5v.01M12 12v.01M12 18.5v.01',
    'chevron' => 'M9 6l6 6-6 6',
])
<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $icon === 'dots' ? 3 : 1.7 }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $paths[$icon] }}"/></svg>
