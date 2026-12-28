@extends('admin.layouts.app')

@section('title', 'Aktivasi Anggota')

@section('content')
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <h4 class="fw-bold mb-0 py-3">Aktivasi Anggota</h4>
    </div>

    <form method="get" action="{{ route('admin.member-activations.index') }}" class="card mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-md-5">
                    <label class="form-label" for="filter_q">NIM / nama / email</label>
                    <input type="search" name="q" id="filter_q" class="form-control" placeholder="Cari…"
                        value="{{ $filterState['q'] }}">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label" for="filter_status">Status</label>
                    <div class="select2-primary">
                        <div class="position-relative w-100">
                            <select name="status" id="filter_status" class="select2 form-select"
                                data-placeholder="Semua status">
                                <option value=""></option>
                                @foreach (\App\Enums\MemberActivationStatus::cases() as $status)
                                    <option value="{{ $status->value }}"
                                        @selected($filterState['status'] !== null && (int) $filterState['status'] === $status->value)>
                                        {{ $status->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-3 d-flex flex-wrap justify-content-end gap-2">
                    <button type="submit" class="btn btn-primary">Terapkan</button>
                    <a href="{{ route('admin.member-activations.index') }}" class="btn btn-label-secondary">Reset</a>
                </div>
            </div>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive text-nowrap">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>NIM</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Jenis kelamin</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @forelse ($members as $item)
                        <tr>
                            <td>{{ $members->firstItem() + $loop->index }}</td>
                            <td>
                                @if ($item->nim)
                                    <code class="text-body">{{ $item->nim }}</code>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td><span class="fw-medium">{{ $item->full_name ?: '—' }}</span></td>
                            <td>{{ $item->email ?: '—' }}</td>
                            <td>{{ $item->gender_id?->label() ?? '—' }}</td>
                            <td>
                                <div class="d-flex flex-column gap-2">
                                    {!! $item->currentStatus?->status_badge ?? '—' !!}
                                    @if ($item->currentStatus?->isAccepted() && $item->member && auth()->user()->can('members.update'))
                                        <a href="{{ route('admin.members.edit', ['member' => $item->member]) }}"
                                            class="btn btn-sm p-0m-0" title="Lihat Anggota">
                                            Master Anggota
                                            <i class="icon-base bx bx-edit-alt"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                            <td class="text-end">
                                @can('member-activations.update')
                                    <a href="{{ route('admin.member-activations.edit', ['member_activation' => $item]) }}"
                                        class="btn btn-sm btn-icon btn-text-secondary" title="Edit">
                                        <i class="icon-base bx bx-edit-alt"></i>
                                    </a>
                                @endcan
                                @can('member-activations.delete')
                                    <form action="{{ route('admin.member-activations.destroy', ['member_activation' => $item]) }}" method="POST"
                                        class="d-inline" onsubmit="return confirm('Hapus Aktivasi Anggota Ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-icon btn-text-danger" title="Hapus">
                                            <i class="icon-base bx bx-trash"></i>
                                        </button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                Belum ada Aktivasi Anggota.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($members->hasPages())
            <div class="card-footer py-3 border-top">
                {{ $members->links() }}
            </div>
        @endif
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}" />
@endpush

@push('scripts')
    <script src="{{ asset('assets/vendor/libs/select2/select2.js') }}"></script>
    <script src="{{ asset('assets/js/admin-member-activations-index.js') }}"></script>
@endpush
