@props(['nodes', 'children'])
{{-- Daftar bawahan bertingkat dengan garis penghubung (tingkat 3 ke bawah), rekursif.
     Garis vertikal turun langsung dari tepi bawah kartu atasan. --}}
<ul class="relative w-full space-y-3 pl-10 pt-3 before:absolute before:bottom-7 before:left-6 before:top-0 before:w-px before:bg-slate-300 dark:before:bg-navy-700">
    @foreach ($nodes as $node)
        <li class="relative before:absolute before:-left-4 before:top-7 before:h-px before:w-4 before:bg-slate-300 dark:before:bg-navy-700">
            <x-struktur-card :employee="$node" variant="member" />
            @if ($children->has($node->id))
                <x-struktur-branch :nodes="$children->get($node->id)" :children="$children" />
            @endif
        </li>
    @endforeach
</ul>
