{{-- Countdown mundur sampai event berakhir. $target: Carbon instance (waktu berakhir event). --}}
@php
    $countdownUnits = [
        'days' => 'Hari',
        'hours' => 'Jam',
        'minutes' => 'Menit',
        'seconds' => 'Detik',
    ];
@endphp
<div class="flex flex-wrap items-center gap-3" data-countdown-target="{{ $target->toIso8601String() }}">
    <span class="text-xs font-semibold uppercase tracking-wider text-current opacity-80">⏳ Berakhir dalam</span>
    <div class="flex items-center gap-1.5">
        @foreach($countdownUnits as $unit => $label)
            <div class="flex flex-col items-center px-2 py-1.5 rounded-xl bg-white/20 border border-white/25 min-w-[2.75rem]">
                <span class="text-sm sm:text-base font-bold leading-none tabular-nums" data-cd="{{ $unit }}">00</span>
                <span class="text-[9px] uppercase leading-tight mt-1 opacity-80">{{ $label }}</span>
            </div>
        @endforeach
    </div>

</div>

@pushOnce('scripts')
    <script>
        (function () {
            if (window.__maelaniCountdownBound) return;
            window.__maelaniCountdownBound = true;

            const pad = (value) => String(value).padStart(2, '0');

            function tick() {
                document.querySelectorAll('[data-countdown-target]').forEach((el) => {
                    const target = new Date(el.dataset.countdownTarget).getTime();
                    let diff = Math.max(0, target - Date.now());

                    const units = {
                        days: Math.floor(diff / 86400000),
                        hours: 0,
                        minutes: 0,
                        seconds: 0,
                    };

                    diff -= units.days * 86400000;
                    units.hours = Math.floor(diff / 3600000);
                    diff -= units.hours * 3600000;
                    units.minutes = Math.floor(diff / 60000);
                    diff -= units.minutes * 60000;
                    units.seconds = Math.floor(diff / 1000);

                    Object.keys(units).forEach((unit) => {
                        const node = el.querySelector('[data-cd="' + unit + '"]');
                        if (node) node.innerText = pad(units[unit]);
                    });
                });
            }

            tick();
            setInterval(tick, 1000);
        })();
    </script>
@endpushOnce
