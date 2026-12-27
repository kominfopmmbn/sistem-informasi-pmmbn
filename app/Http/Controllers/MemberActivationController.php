<?php

namespace App\Http\Controllers;

use App\Enums\MemberActivationStatus;
use App\Http\Requests\UpdateMemberRequest;
use App\Models\Member;
use App\Models\MemberActivation;
use App\Notifications\MemberActivationAccepted;
use App\Notifications\MemberActivationRejected;
use App\Support\MemberStatistics;
use App\Support\UploadedMedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Laravolt\Indonesia\Models\Province;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;

class MemberActivationController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(array_column(MemberActivationStatus::cases(), 'value'))],
        ]);

        $q = isset($filters['q']) ? trim((string) $filters['q']) : '';
        $status = isset($filters['status']) && $filters['status'] !== ''
            ? MemberActivationStatus::from((int) $filters['status'])
            : null;

        $query = MemberActivation::query()
            ->with(['placeOfBirthCity', 'currentStatus', 'college', 'member'])
            ->latest('updated_at');

        if ($q !== '') {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $query->where(function ($sub) use ($like): void {
                $sub->where('nim', 'like', $like)
                    ->orWhere('full_name', 'like', $like)
                    ->orWhere('email', 'like', $like);
            });
        }

        if ($status !== null) {
            // Cocokkan status TERAKHIR (log terbaru), bukan sekadar pernah berstatus tsb.
            $query->currentStatusIs($status);
        }

        $members = $query->paginate(15)->withQueryString();

        $filterState = ['q' => $q, 'status' => $status?->value];

        return view('admin.member-activations.index', compact('members', 'filterState'));
    }

    /** Parameter harus selaras dengan `{member_activation}` di definisi rute (implicit binding). */
    public function edit(MemberActivation $member_activation): View
    {
        $member_activation->load([
            'placeOfBirthCity',
            'village.district.city.province',
            'college.city',
            'college.province',
            'media' => fn ($q) => $q->where('collection_name', Member::SUPPORTING_DOCUMENTS_COLLECTION),
            'memberActivationStatusLogs' => fn ($q) => $q->orderBy('id'),
            'memberActivationStatusLogs.createdBy',
        ]);
        $provinces = Province::query()->orderBy('name', 'asc')->get();

        return view('admin.member-activations.edit', [
            'member' => $member_activation,
            'provinces' => $provinces,
            'sameNimActivations' => $member_activation->nim === null ? collect() : MemberActivation::query()
                ->where('nim', $member_activation->nim)
                ->whereKeyNot($member_activation->getKey())
                ->with('currentStatus')
                ->get(),
        ]);
    }

    public function update(UpdateMemberRequest $request, MemberActivation $member_activation): RedirectResponse
    {
        $member_activation->update($request->validatedPersistable());
        $this->attachSupportingDocumentsFromRequest($request, $member_activation);

        return redirect()
            ->back()
            ->with('success', 'Aktivasi Anggota berhasil diperbarui.');
    }

    public function destroy(MemberActivation $member_activation): RedirectResponse
    {
        $member_activation->delete();

        return redirect()
            ->route('admin.member-activations.index')
            ->with('success', 'Aktivasi Anggota berhasil dihapus.');
    }

    /** Buka satu dokumen pendukung dari disk privat. */
    public function showSupportingMedia(MemberActivation $member_activation, Media $media): StreamedResponse
    {
        abort_unless(
            $media->model()->is($member_activation) && $media->collection_name === Member::SUPPORTING_DOCUMENTS_COLLECTION,
            404,
        );

        return UploadedMedia::response($media);
    }

    /** Hapus satu lampiran koleksi pendukung (hanya milik anggota ini). */
    public function destroySupportingMedia(MemberActivation $member_activation, Media $media): RedirectResponse
    {
        $owned = $member_activation->media()
            ->whereKey($media->getKey())
            ->where('collection_name', Member::SUPPORTING_DOCUMENTS_COLLECTION)
            ->first();

        abort_if($owned === null, 404);

        $media->delete();

        return redirect()
            // ->route('admin.member-activations.edit', ['member_activation' => $member_activation])
            ->back()
            ->with('success', 'Dokumen pendukung berhasil dihapus.');
    }

    public static function attachSupportingDocumentsFromRequest(Request $request, Member|MemberActivation $member): void
    {
        $files = $request->file('supporting_documents');
        if ($files === null) {
            return;
        }

        $files = is_array($files) ? $files : [$files];

        foreach ($files as $file) {
            if ($file instanceof UploadedFile && $file->isValid()) {
                UploadedMedia::attach($member, $file, Member::SUPPORTING_DOCUMENTS_COLLECTION);
            }
        }
    }

    public function getSuggestionMember(MemberActivation $member_activation, Request $request)
    {
        // Tanpa izin melihat anggota, pencarian bebas dibatasi ke anggota yang NIM/emailnya cocok.
        $onlyMatches = ! $request->input('search.value') || ! $request->user()->can('members.view');

        $members = Member::query()
            ->with(['college', 'placeOfBirthCity'])
            ->when($onlyMatches, function ($query) use ($member_activation) {
                $query->where(function ($match) use ($member_activation) {
                    $match->whereRaw('1 = 0');
                    foreach (['nim', 'email'] as $column) {
                        if (filled($member_activation->{$column})) {
                            $match->orWhere($column, $member_activation->{$column});
                        }
                    }
                });
            });

        return DataTables::of($members)
            ->addIndexColumn()
            ->editColumn('date_of_birth', function ($member) {
                return $member->date_of_birth ? Carbon::parse($member->date_of_birth)->format('d-m-Y') : '—';
            })
            ->addColumn('gender_name', function ($member) {
                return $member->gender_id?->label() ?? '—';
            })
            ->only([
                'id', 'DT_RowIndex', 'nim', 'email', 'full_name', 'place_of_birth_city.name',
                'date_of_birth', 'gender_name', 'phone_number', 'college.name',
            ])
            ->make(true);
    }

    /**
     * Kunci baris dan pastikan pengajuan masih persis yang ditinjau admin. Tiap pengiriman ulang pemohon
     * membuat log status baru, jadi id log berubah bila datanya berubah. Panggil di dalam transaksi.
     */
    private function isStillReviewable(MemberActivation $activation, Request $request): bool
    {
        MemberActivation::query()->whereKey($activation->getKey())->lockForUpdate()->firstOrFail();
        $activation->refresh();
        $current = $activation->currentStatus()->first();

        return $current !== null
            && $current->isPending()
            && $current->getKey() === $request->integer('status_log_id');
    }

    private function staleReviewResponse(MemberActivation $activation): RedirectResponse
    {
        return redirect()
            ->route('admin.member-activations.edit', $activation)
            ->with('error', 'Pengajuan ini sudah berubah atau sudah diproses. Periksa kembali data terbaru sebelum memutuskan.');
    }

    public function accept(MemberActivation $member_activation, Request $request): RedirectResponse
    {
        $request->validate([
            'notes' => ['nullable', 'string', 'max:255'],
            'member_id' => ['nullable', 'exists:members,id'],
            'status_log_id' => ['required', 'integer'],
        ]);

        $response = DB::transaction(fn (): RedirectResponse => $this->isStillReviewable($member_activation, $request)
            ? $this->acceptLocked($member_activation, $request)
            : $this->staleReviewResponse($member_activation));

        // Invalidasi SETELAH commit: event model `created` sudah forget di dalam transaksi, tapi read
        // konkuren sebelum commit bisa mengisi ulang cache dengan angka basi.
        Cache::forget(Member::HOME_MEMBER_COUNT_CACHE_KEY);
        Cache::forget(MemberStatistics::CACHE_KEY);

        return $response;
    }

    private function acceptLocked(MemberActivation $member_activation, Request $request): RedirectResponse
    {
        // Semua data wajib lengkap (kecuali dokumen pendukung) sebelum aktivasi diterima.
        // Field-nya tidak ikut form "Terima"; jadi divalidasi dari record MemberActivation yang tersimpan.
        $completeness = Validator::make(
            $member_activation->only([
                'nim', 'full_name', 'email', 'place_of_birth_code', 'date_of_birth',
                'gender_id', 'phone_number', 'address', 'village_code', 'college_id',
            ]),
            [
                'nim' => ['required'],
                'full_name' => ['required'],
                'email' => ['required'],
                'place_of_birth_code' => ['required'],
                'date_of_birth' => ['required'],
                'gender_id' => ['required'],
                'phone_number' => ['required'],
                'address' => ['required'],
                'village_code' => ['required'],
                'college_id' => ['required'],
            ],
            ['required' => ':attribute wajib diisi sebelum aktivasi diterima.'],
            [
                'nim' => 'NIM',
                'full_name' => 'Nama lengkap',
                'email' => 'Email',
                'place_of_birth_code' => 'Tempat lahir',
                'date_of_birth' => 'Tanggal lahir',
                'gender_id' => 'Jenis kelamin',
                'phone_number' => 'Nomor telepon',
                'address' => 'Alamat',
                'village_code' => 'Desa / Kelurahan',
                'college_id' => 'Perguruan tinggi',
            ],
        );

        if ($completeness->fails()) {
            return redirect()->back()
                ->withErrors($completeness)
                ->with('error', 'Lengkapi semua data anggota (kecuali dokumen pendukung) terlebih dahulu sebelum menerima aktivasi.');
        }

        $pesanTanpaPw = 'Perguruan tinggi belum punya Pimpinan wilayah — atur di data perguruan tinggi.';
        if ($member_activation->college?->regionalLeader === null) {
            return redirect()->back()
                ->withErrors(['college_id' => $pesanTanpaPw])
                ->with('error', $pesanTanpaPw);
        }

        $duplicate = Member::withTrashed()
            ->where(fn ($query) => $query->where('nim', $member_activation->nim)->orWhere('email', $member_activation->email))
            ->when($request->filled('member_id'), fn ($query) => $query->whereKeyNot($request->input('member_id')))
            ->exists();
        if ($duplicate) {
            $message = 'NIM atau email sudah dipakai anggota lain (termasuk yang terhapus). Pilih anggota tersebut di tabel atau perbaiki datanya.';

            return redirect()->back()->withErrors(['nim' => $message])->with('error', $message);
        }

        if ($request->filled('member_id')) {
            $member = Member::query()->findOrFail($request->input('member_id'));
            // update member
            $member->update([
                'nim' => $member_activation->nim,
                'full_name' => $member_activation->full_name,
                'email' => $member_activation->email,
                'place_of_birth_code' => $member_activation->place_of_birth_code,
                'date_of_birth' => $member_activation->date_of_birth,
                'gender_id' => $member_activation->gender_id,
                'phone_number' => $member_activation->phone_number,
                'address' => $member_activation->address,
                'village_code' => $member_activation->village_code,
                'college_id' => $member_activation->college_id,
                'member_activation_id' => $member_activation->id,
            ]);
        } else {
            $member = Member::query()->create([
                'nim' => $member_activation->nim,
                'full_name' => $member_activation->full_name,
                'email' => $member_activation->email,
                'place_of_birth_code' => $member_activation->place_of_birth_code,
                'date_of_birth' => $member_activation->date_of_birth,
                'gender_id' => $member_activation->gender_id,
                'phone_number' => $member_activation->phone_number,
                'address' => $member_activation->address,
                'village_code' => $member_activation->village_code,
                'college_id' => $member_activation->college_id,
                'member_activation_id' => $member_activation->id,
                'is_created_from_member_activation' => true,
            ]);
        }

        // create member activation status log
        $member_activation->memberActivationStatusLogs()->create([
            'status_id' => MemberActivationStatus::VERIFIED->value,
            'notes' => $request->input('notes'),
        ]);

        // update or create kta
        $member->kta()->updateOrCreate([
            'member_id' => $member->id,
        ]);

        $kta = $member->kta;

        Notification::send(
            $member_activation,
            new MemberActivationAccepted([
                'email' => $member_activation->email,
                'full_name' => $member_activation->full_name,
                'kta_token' => $kta->public_token,
            ])
        );

        // Berkas dipindah paling akhir: perubahan di disk tidak ikut batal bila transaksi gagal.
        // Ganti dokumen lama anggota; dihapus per model agar berkas fisiknya ikut terhapus.
        $member->media()
            ->where('collection_name', Member::SUPPORTING_DOCUMENTS_COLLECTION)
            ->get()
            ->each
            ->delete();

        // if has files supporting documents, attach to member
        $supportingDocuments = $member_activation->media()
            ->where('collection_name', Member::SUPPORTING_DOCUMENTS_COLLECTION)
            ->get();

        foreach ($supportingDocuments as $media) {
            $media->move($member, Member::SUPPORTING_DOCUMENTS_COLLECTION, fileName: $media->file_name);
        }

        return redirect()
            ->route('admin.member-activations.index')
            ->with('success', 'Anggota berhasil diaktivasi.');
    }

    public function reject(MemberActivation $member_activation, Request $request): RedirectResponse
    {
        $request->validate([
            'notes' => ['required', 'string', 'max:255'],
            'status_log_id' => ['required', 'integer'],
        ]);

        return DB::transaction(fn (): RedirectResponse => $this->isStillReviewable($member_activation, $request)
            ? $this->rejectLocked($member_activation, $request)
            : $this->staleReviewResponse($member_activation));
    }

    private function rejectLocked(MemberActivation $member_activation, Request $request): RedirectResponse
    {
        $member_activation->memberActivationStatusLogs()->create([
            'status_id' => MemberActivationStatus::REJECTED->value,
            'notes' => $request->input('notes'),
        ]);

        Notification::send(
            $member_activation,
            new MemberActivationRejected([
                'id' => $member_activation->id,
                'email' => $member_activation->email,
                'full_name' => $member_activation->full_name,
                'notes' => $request->input('notes'),
            ])
        );

        return redirect()
            ->route('admin.member-activations.index')
            ->with('success', 'Anggota berhasil ditolak.');
    }
}
