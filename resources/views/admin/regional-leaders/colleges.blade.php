@extends('admin.layouts.app')

@section('title', 'Kampus di '.$regionalLeader->name)

@section('content')
    <div class="d-flex flex-column flex-md-row align-items-md-start justify-content-between gap-3 mb-4 pt-2">
        <div>
            <h4 class="fw-bold mb-1">Kampus di {{ $regionalLeader->name }}</h4>
            <p class="mb-0 pw-colleges-lead">Centang kampus yang masuk PW ini. Satu kampus hanya bisa berada di satu PW.</p>
        </div>
        @can('regional-leaders.view')
            <a href="{{ route('admin.regional-leaders.index') }}"
                class="btn btn-label-secondary flex-shrink-0 align-self-start">
                <i class="icon-base bx bx-arrow-back me-1"></i> Daftar PW
            </a>
        @endcan
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    @if ($colleges->isEmpty())
        <div class="card">
            <div class="pw-colleges-empty border-top-0">
                <p class="fw-medium mb-1">Belum ada perguruan tinggi.</p>
                <p class="mb-3">Tambahkan perguruan tinggi dulu, lalu kembali ke halaman ini untuk memasukkannya ke PW.</p>
                @can('colleges.create')
                    <a href="{{ route('admin.colleges.create') }}" class="btn btn-primary">Tambah perguruan tinggi</a>
                @endcan
            </div>
        </div>
    @else
        <form action="{{ route('admin.regional-leaders.colleges.update', $regionalLeader) }}" method="POST"
            id="pw-colleges-form" data-leader-name="{{ $regionalLeader->name }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="changes" id="pw-colleges-changes">

            <div class="card">
                <div class="card-body pb-4">
                    <div class="row g-3">
                        <div class="col-12 col-md-7">
                            <label class="form-label" for="pw-colleges-q">Kampus atau kota</label>
                            <input type="search" id="pw-colleges-q" class="form-control" autocomplete="off"
                                placeholder="Cari nama kampus atau kota…">
                        </div>
                        <div class="col-12 col-md-5">
                            <label class="form-label" for="pw-colleges-province">Provinsi</label>
                            <div class="select2-primary">
                                <div class="position-relative">
                                    <select id="pw-colleges-province" class="select2 form-select"
                                        data-placeholder="Semua provinsi">
                                        <option value=""></option>
                                        @foreach ($provinces as $provinceName)
                                            <option value="{{ $provinceName }}">{{ $provinceName }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="pw-colleges-status" role="group" aria-label="Saring menurut PW">
                        @foreach (['all' => 'Semua', 'own' => 'Di PW ini', 'none' => 'Belum ada PW', 'other' => 'Di PW lain', 'changed' => 'Diubah'] as $value => $label)
                            <button type="button" data-status="{{ $value }}"
                                aria-pressed="{{ $value === 'all' ? 'true' : 'false' }}">{{ $label }} <span></span></button>
                        @endforeach
                    </div>
                </div>

                <table class="pw-colleges-table" aria-label="Daftar kampus">
                    <thead>
                        <tr>
                            <th class="col-check">
                                <input type="checkbox" class="form-check-input" id="pw-colleges-all" autocomplete="off">
                            </th>
                            <th class="col-name">
                                <label for="pw-colleges-all">Pilih semua yang tampil (<span id="pw-colleges-shown"></span>)</label>
                            </th>
                            <th class="col-city">Kota / Kabupaten</th>
                            <th class="col-province">Provinsi</th>
                            <th class="col-leader">PW saat ini</th>
                            <th class="col-change">Perubahan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($colleges as $college)
                            <tr class="is-college" data-id="{{ $college->id }}" data-name="{{ $college->name }}"
                                data-city="{{ $college->city?->name }}" data-province="{{ $college->province_label }}"
                                data-leader-id="{{ (int) $college->regional_leader_id }}"
                                data-leader-name="{{ $college->regionalLeader?->name }}"
                                data-status="{{ $college->is_own ? 'own' : ($college->regionalLeader ? 'other' : 'none') }}">
                                <td class="col-check">
                                    <input type="checkbox" class="form-check-input" id="pw-college-{{ $college->id }}"
                                        data-college autocomplete="off" @checked($college->is_checked)>
                                </td>
                                <td class="col-name">
                                    <label for="pw-college-{{ $college->id }}">{{ $college->name }}</label>
                                </td>
                                <td class="col-city">{{ $college->city ? Str::title($college->city->name) : '—' }}<span class="city-province">, {{ $college->province_label }}</span></td>
                                <td class="col-province">{{ $college->province_label }}</td>
                                <td class="col-leader">
                                    @if ($college->is_own)
                                        <span class="fw-medium">PW ini</span>
                                    @elseif ($college->regionalLeader)
                                        {{ $college->regionalLeader->name }}
                                    @else
                                        <span class="is-none">Belum ada PW</span>
                                    @endif
                                </td>
                                <td class="col-change"></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="pw-colleges-empty" id="pw-colleges-empty" hidden>
                    <p class="fw-medium mb-1">Tidak ada kampus yang cocok.</p>
                    <p class="mb-3">Ubah pencarian atau penyaring untuk melihat kampus lain. Centang yang sudah dibuat
                        tetap ada.</p>
                    <button type="button" class="btn btn-label-secondary" id="pw-colleges-reset">Hapus penyaring</button>
                </div>
            </div>

            <div class="pw-colleges-bar">
                <div class="summary" id="pw-colleges-summary" aria-live="polite"></div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-label-secondary" id="pw-colleges-undo" disabled>Batalkan</button>
                    <button type="submit" class="btn btn-primary" id="pw-colleges-save" disabled>Simpan</button>
                </div>
            </div>
        </form>

        <div class="modal fade" id="pw-colleges-confirm" tabindex="-1" aria-labelledby="pw-colleges-confirm-title"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="pw-colleges-confirm-title">Simpan perubahan kampus?</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body" id="pw-colleges-confirm-body"></div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Periksa lagi</button>
                        <button type="button" class="btn btn-primary" id="pw-colleges-confirm-save"></button>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/admin-regional-leader-colleges.css') }}" />
@endpush

@push('scripts')
    <script src="{{ asset('assets/vendor/libs/select2/select2.js') }}"></script>
    <script src="{{ asset('assets/js/admin-regional-leader-colleges.js') }}"></script>
@endpush
