@php
    $provinceValue = $provinceName !== '' ? (string) old($provinceName, '') : '';
    $cityValue = $cityName !== '' ? (string) old($cityName, '') : '';
    $districtValue = $districtName !== '' ? (string) old($districtName, '') : '';
    $subdistrictValue = ($subdistrictName ?? '') !== '' ? (string) old($subdistrictName, '') : '';
    $labelName = $districtName !== '' ? str_replace('district_id', 'destination_label', $districtName) : '';
    $oldLabel = $labelName !== '' ? (string) old($labelName, '') : '';
    $districtText = $oldLabel !== '' ? trim(explode(',', $oldLabel)[0]) : '';
@endphp

<div class="space-y-2.5">
    <div class="relative" data-combobox data-level="province">
        <label for="{{ $idPrefix }}ProvinceText" class="block text-[11px] font-semibold text-gray-700 mb-1">1 &middot; Provinsi *</label>
        <input type="text" id="{{ $idPrefix }}ProvinceText" data-combobox-text autocomplete="off" spellcheck="false" placeholder="Ketik untuk cari provinsi…" disabled
               class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-white focus:outline-none focus:ring-2 focus:ring-[#111827] text-xs disabled:bg-gray-50 disabled:text-gray-400">
        <input type="hidden" id="{{ $idPrefix }}Province" @if($provinceName !== '') name="{{ $provinceName }}" @endif data-location-province value="{{ $provinceValue }}">
        <ul data-combobox-list class="hidden absolute inset-x-0 top-full z-30 mt-1 max-h-52 overflow-auto rounded-xl border border-gray-200 bg-white py-1 shadow-lg"></ul>
    </div>

    <div class="relative" data-combobox data-level="city">
        <label for="{{ $idPrefix }}CityText" class="block text-[11px] font-semibold text-gray-700 mb-1">2 &middot; Kota / Kabupaten *</label>
        <input type="text" id="{{ $idPrefix }}CityText" data-combobox-text autocomplete="off" spellcheck="false" placeholder="Pilih provinsi dulu" disabled
               class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-white focus:outline-none focus:ring-2 focus:ring-[#111827] text-xs disabled:bg-gray-50 disabled:text-gray-400">
        <input type="hidden" id="{{ $idPrefix }}City" @if($cityName !== '') name="{{ $cityName }}" @endif data-location-city value="{{ $cityValue }}">
        <ul data-combobox-list class="hidden absolute inset-x-0 top-full z-30 mt-1 max-h-52 overflow-auto rounded-xl border border-gray-200 bg-white py-1 shadow-lg"></ul>
    </div>

    <div class="relative" data-combobox data-level="district">
        <label for="{{ $idPrefix }}DistrictText" class="block text-[11px] font-semibold text-gray-700 mb-1">3 &middot; Kecamatan *</label>
        <input type="text" id="{{ $idPrefix }}DistrictText" data-combobox-text autocomplete="off" spellcheck="false" placeholder="Pilih kota dulu" value="{{ $districtText }}" disabled
               class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-white focus:outline-none focus:ring-2 focus:ring-[#111827] text-xs disabled:bg-gray-50 disabled:text-gray-400">
        <input type="hidden" id="{{ $idPrefix }}District" @if($districtName !== '') name="{{ $districtName }}" @endif data-location-district data-name="{{ $districtText }}" value="{{ $districtValue }}">
        <ul data-combobox-list class="hidden absolute inset-x-0 top-full z-30 mt-1 max-h-52 overflow-auto rounded-xl border border-gray-200 bg-white py-1 shadow-lg"></ul>
    </div>

    <div class="relative" data-combobox data-level="subdistrict">
        <label for="{{ $idPrefix }}SubdistrictText" class="block text-[11px] font-semibold text-gray-700 mb-1">4 &middot; Kelurahan / Desa (opsional)</label>
        <input type="text" id="{{ $idPrefix }}SubdistrictText" data-combobox-text autocomplete="off" spellcheck="false" placeholder="Pilih kecamatan dulu" disabled
               class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-white focus:outline-none focus:ring-2 focus:ring-[#111827] text-xs disabled:bg-gray-50 disabled:text-gray-400">
        <input type="hidden" id="{{ $idPrefix }}Subdistrict" @if(($subdistrictName ?? '') !== '') name="{{ $subdistrictName }}" @endif data-location-subdistrict value="{{ $subdistrictValue }}">
        <ul data-combobox-list class="hidden absolute inset-x-0 top-full z-30 mt-1 max-h-52 overflow-auto rounded-xl border border-gray-200 bg-white py-1 shadow-lg"></ul>
    </div>

    <div data-location-chip class="hidden items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px] font-semibold text-emerald-700">
        <span data-chip-text></span>
    </div>
</div>
