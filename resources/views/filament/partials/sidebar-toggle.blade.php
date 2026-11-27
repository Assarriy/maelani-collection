@php
    use Filament\Support\Icons\Heroicon;
@endphp
<div 
    x-cloak
    x-data="{
        hidden: localStorage.getItem('rag:sidebar:fully-hidden') === '1',
        toggle() {
            this.hidden = !this.hidden;
            localStorage.setItem('rag:sidebar:fully-hidden', this.hidden ? '1' : '0');
            document.documentElement.classList.toggle('rag-sidebar-fully-hidden', this.hidden);
        },
        init() {
            document.documentElement.classList.toggle('rag-sidebar-fully-hidden', this.hidden);
        }
    }"
    x-init="init()"
    class="flex items-center gap-1"
>
    <x-filament::icon-button
        :icon="Heroicon::OutlinedEyeSlash"
        :label="'Sembunyikan sidebar total'"
        icon-size="lg"
        color="gray"
        x-show="!hidden"
        x-on:click="toggle()"
    />
    <x-filament::icon-button
        :icon="Heroicon::OutlinedEye"
        :label="'Tampilkan sidebar'"
        icon-size="lg"
        color="gray"
        x-show="hidden"
        x-on:click="toggle()"
    />
</div>