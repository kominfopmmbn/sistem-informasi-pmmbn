@php
    /** @var \Illuminate\Support\Collection<int, \Laravolt\Indonesia\Models\Province> $provinces */
    $provinceCode = old('province_code', isset($college) ? $college->province_code : '');
    $cityCode = old('city_code', isset($college) ? $college->city_code : '');
    $regionalLeaderId = old('regional_leader_id', isset($college) ? $college->regional_leader_id : '');
    $cityName = '';
    if (isset($college) && $college->relationLoaded('city') && $college->city !== null) {
        $cityName = $college->city->name;
    } elseif ($cityCode !== null && $cityCode !== '') {
        $cityRow = \Laravolt\Indonesia\Models\City::query()->where('code', $cityCode)->first();
        $cityName = $cityRow?->name ?? '';
    }
@endphp

<div class="row g-6">
    <div class="col-12">
        <label class="form-label" for="college_name">Nama perguruan tinggi</label>
        <input type="text" name="name" id="college_name"
            class="form-control @error('name') is-invalid @enderror"
            value="{{ old('name', isset($college) ? $college->name : '') }}" required maxlength="255"
            autocomplete="organization">
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-12 col-md-6">
        <label class="form-label" for="college_province_code">Provinsi</label>
        <div class="select2-primary @error('province_code') is-invalid @enderror">
            <div class="position-relative w-100">
                <select name="province_code" id="college_province_code"
                    class="select2 form-select @error('province_code') is-invalid @enderror" required
                    data-placeholder="Pilih provinsi">
                    <option value=""></option>
                    @foreach ($provinces as $province)
                        <option value="{{ $province->code }}" @selected((string) $provinceCode === (string) $province->code)>
                            {{ $province->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        @error('province_code')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-12 col-md-6">
        <label class="form-label" for="college_city_code">Kota / Kabupaten</label>
        <div class="select2-primary @error('city_code') is-invalid @enderror">
            <div class="position-relative w-100">
                <select name="city_code" id="college_city_code"
                    class="select2 form-select @error('city_code') is-invalid @enderror"
                    data-search-url="{{ route('select.cities') }}"
                    data-placeholder="Pilih kota/kabupaten" @if ($cityCode !== null && $cityCode !== '') data-initial-code="{{ $cityCode }}" data-initial-name="{{ $cityName }}" @endif
                    @if (! filled($provinceCode)) disabled @endif required>
                    @if ($cityCode !== null && $cityCode !== '')
                        <option value="{{ $cityCode }}" selected>{{ $cityName }}</option>
                    @else
                        <option value=""></option>
                    @endif
                </select>
            </div>
        </div>
        <p id="college_city_hint"
            class="form-text text-body-secondary mb-0 @if (filled($provinceCode)) d-none @endif">
            Pilih provinsi terlebih dahulu untuk memilih kota/kabupaten.
        </p>
        @error('city_code')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-12">
        <label class="form-label" for="college_regional_leader_id">Pimpinan wilayah</label>
        <div class="select2-primary @error('regional_leader_id') is-invalid @enderror">
            <div class="position-relative w-100">
                <select name="regional_leader_id" id="college_regional_leader_id"
                    class="select2 form-select @error('regional_leader_id') is-invalid @enderror" required
                    data-placeholder="Pilih pimpinan wilayah">
                    <option value=""></option>
                    @foreach ($regionalLeaders as $rl)
                        <option value="{{ $rl->id }}" @selected((string) $regionalLeaderId === (string) $rl->id)>{{ $rl->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        @error('regional_leader_id')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-12 col-md-6">
        <label class="form-label" for="college_lat">Latitude (lintang)</label>
        <input type="number" name="lat" id="college_lat"
            class="form-control @error('lat') is-invalid @enderror"
            value="{{ old('lat', isset($college) ? $college->lat : '') }}" required step="any"
            min="-90" max="90">
        @error('lat')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-12 col-md-6">
        <label class="form-label" for="college_long">Longitude (bujur)</label>
        <input type="number" name="long" id="college_long"
            class="form-control @error('long') is-invalid @enderror"
            value="{{ old('long', isset($college) ? $college->long : '') }}" required step="any"
            min="-180" max="180">
        @error('long')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-12">
        <label class="form-label" for="college_map_search">Lokasi di peta</label>
        <div class="position-relative mb-2">
            <div class="input-group">
                <input type="text" id="college_map_search" class="form-control"
                    placeholder="Cari lokasi (nama kampus / alamat) lalu tekan Enter…" autocomplete="off">
                <button type="button" id="college_map_search_btn" class="btn btn-outline-primary">Cari</button>
            </div>
            <ul id="college_map_search_results" class="list-group position-absolute w-100 shadow d-none"
                style="z-index: 1100; max-height: 220px; overflow-y: auto; background-color: var(--bs-body-bg);"></ul>
        </div>
        <div id="college_map" class="border" style="height: 360px; border-radius: .375rem;"></div>
        <p class="form-text text-body-secondary mb-0">
            Cari lokasi, klik pada peta, atau geser marker untuk mengisi latitude &amp; longitude.
        </p>
    </div>
</div>

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/leaflet/leaflet.css') }}" />
@endpush

@push('scripts')
    <script src="{{ asset('assets/vendor/libs/select2/select2.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/leaflet/leaflet.js') }}"></script>
    <script src="{{ asset('assets/js/admin-college-form.js') }}"></script>
@endpush
