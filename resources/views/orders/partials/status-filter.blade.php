<nav aria-label="Filter status pesanan" class="space-y-2">
    <p class="text-xs font-semibold text-gray-700">Filter Status Pesanan</p>
    <div class="flex flex-wrap gap-2" role="group" aria-label="Pilihan status pesanan">
        <a href="{{ route($filterRoute) }}"
           @if(!$selectedStatus) aria-current="page" @endif
           class="inline-flex items-center rounded-full border px-3.5 py-2 text-xs font-semibold transition
               {{ !$selectedStatus ? 'border-[#111827] bg-[#111827] text-white' : 'border-gray-200 bg-white text-gray-600 hover:border-[#111827] hover:text-[#344054]' }}">
            Semua
        </a>
        @foreach($statusOptions as $statusValue => $statusLabel)
            <a href="{{ route($filterRoute, ['status' => $statusValue]) }}"
               @if($selectedStatus === $statusValue) aria-current="page" @endif
               class="inline-flex items-center rounded-full border px-3.5 py-2 text-xs font-semibold transition
                   {{ $selectedStatus === $statusValue ? 'border-[#111827] bg-[#111827] text-white' : 'border-gray-200 bg-white text-gray-600 hover:border-[#111827] hover:text-[#344054]' }}">
                {{ $statusLabel }}
            </a>
        @endforeach
    </div>
</nav>
