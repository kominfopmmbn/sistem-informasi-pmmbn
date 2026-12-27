<?php

namespace App\Http\Controllers;

use App\Enums\MemberActivationStatus;
use App\Http\Requests\StoreMemberActivationRequest;
use App\Models\City;
use App\Models\Member;
use App\Models\MemberActivation;
use App\Models\MemberActivationEmailOtpVerification;
use App\Models\Village;
use App\Notifications\MemberActivationEmailVerification;
use App\Support\UploadedMedia;
use App\Support\VerifiedActivationEmail;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\View;
use Laravolt\Indonesia\Models\Province;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MemberActivationPageController extends Controller
{
    public function index(Request $request): View
    {
        $memberActivation = null;
        if ($request->filled('member_activation_id')) {
            abort_unless(
                $request->hasValidSignature(),
                Response::HTTP_FORBIDDEN,
                'Tautan aktivasi ulang tidak berlaku atau sudah kedaluwarsa. Silakan daftar ulang lewat formulir.',
            );

            try {
                $memberActivationId = decrypt($request->input('member_activation_id'));
            } catch (DecryptException $e) {
                abort(Response::HTTP_NOT_FOUND, 'ID aktivasi anggota tidak valid.');
            }

            $memberActivation = MemberActivation::query()->with([
                'placeOfBirthCity.province',
                'village.district.city.province',
                'college',
                'media' => fn ($q) => $q->where('collection_name', Member::SUPPORTING_DOCUMENTS_COLLECTION),
            ])->find($memberActivationId);
            if (! $memberActivation || ! $memberActivation->currentStatus?->isRejected()) {
                abort(Response::HTTP_NOT_FOUND, 'Aktivasi anggota tidak ditemukan.');
            }
        }

        $provinces = Province::query()->orderBy('name', 'asc')->get();

        $placeCode = old('place_of_birth_code', $memberActivation?->place_of_birth_code ?? '');
        $placeName = '';
        if ($placeCode !== '') {
            $placeRow = City::query()->where('code', $placeCode)->first();
            $placeName = $placeRow?->name ?? '';
        }

        $villageCode = old('village_code', $memberActivation?->village_code ?? '');
        $villageName = '';
        if ($villageCode !== '') {
            $villageRow = Village::query()->with('district.city.province')->where('code', $villageCode)->first();
            $villageName = $villageRow?->select_label ?? '';
        }

        $collegeOther = old('college_other', $memberActivation?->college_other ?? '');
        $collegeIdRaw = old('college_id', $memberActivation?->college_id ?? '');
        // "Lainnya" bila sentinel terkirim, atau record tersimpan tanpa college_id tapi punya college_other.
        $collegeIsOther = $collegeIdRaw === 'other'
            || (($collegeIdRaw === '' || $collegeIdRaw === null) && $collegeOther !== '' && $collegeOther !== null);
        $collegeId = $collegeIsOther ? '' : $collegeIdRaw;
        $collegeLabel = '';
        if ($collegeId !== '' && $collegeId !== null) {
            if ($memberActivation?->relationLoaded('college') && $memberActivation->college !== null) {
                $collegeLabel = $memberActivation->college->name;
            }
        }

        $existingSupportingCount = $memberActivation?->media->count() ?? 0;
        $maxNewSupportingFiles = max(
            0,
            min(
                Member::SUPPORTING_DOCUMENTS_MAX_PER_SUBMIT,
                Member::SUPPORTING_DOCUMENTS_MAX_TOTAL - $existingSupportingCount,
            ),
        );
        $supportingMaxFileMb = max(1, (int) ceil(config('media-library.max_file_size') / 1024 / 1024));
        $supportingAccept = Member::supportingDocumentFileInputAccept();
        $supportingAcceptedDropzone = Member::supportingDocumentDropzoneAcceptedFiles();

        $errorBag = $request->session()->get('errors');
        if (! $errorBag instanceof ViewErrorBag) {
            $errorBag = new ViewErrorBag;
        }
        $supportingDocsHasError =
            $errorBag->has('supporting_documents')
            || collect($errorBag->keys())->contains(fn ($key) => str_starts_with((string) $key, 'supporting_documents.'));

        // Setelah gagal validasi, email yang sudah lolos OTP di sesi ini tidak perlu diverifikasi ulang.
        $emailAlreadyVerified = VerifiedActivationEmail::matches(
            $request->session(),
            old('email', $memberActivation?->email),
        );

        return view('front.about.member-activation', compact(
            'emailAlreadyVerified',
            'provinces',
            'placeCode',
            'placeName',
            'villageCode',
            'villageName',
            'collegeId',
            'collegeLabel',
            'collegeOther',
            'collegeIsOther',
            'maxNewSupportingFiles',
            'supportingMaxFileMb',
            'supportingAccept',
            'supportingAcceptedDropzone',
            'supportingDocsHasError',
            'memberActivation',
        ));
    }

    /** Dokumen milik pendaftaran yang ditolak, dibuka lewat URL bertanda tangan dari halaman aktivasi ulang. */
    public function showSupportingMedia(MemberActivation $member_activation, Media $media): StreamedResponse
    {
        $this->assertRejectedOwner($member_activation, $media);

        return UploadedMedia::response($media);
    }

    /** Pemohon menghapus dokumennya sendiri; akses sama dengan showSupportingMedia(). */
    public function destroySupportingMedia(MemberActivation $member_activation, Media $media): RedirectResponse
    {
        $this->assertRejectedOwner($member_activation, $media);
        $media->delete();

        return redirect()->back();
    }

    private function assertRejectedOwner(MemberActivation $activation, Media $media): void
    {
        abort_unless(
            $activation->currentStatus?->isRejected()
                && $media->model()->is($activation)
                && $media->collection_name === Member::SUPPORTING_DOCUMENTS_COLLECTION,
            404,
        );
    }

    public function store(StoreMemberActivationRequest $request): RedirectResponse
    {
        DB::beginTransaction();

        // Identitas pendaftaran adalah email. Pengajuan yang dihapus admin dibuka lagi tanpa dokumen lamanya.
        $memberActivation = MemberActivation::withTrashed()->lockForUpdate()->firstOrNew(['email' => $request->input('email')]);
        if ($memberActivation->trashed()) {
            $memberActivation->clearMediaCollection(Member::SUPPORTING_DOCUMENTS_COLLECTION);
            $memberActivation->restore();
        }
        $memberActivation->fill($request->validatedPersistable())->save();
        MemberController::attachSupportingDocumentsFromRequest($request, $memberActivation);

        $statusLog = $memberActivation->memberActivationStatusLogs()->make([
            'status_id' => MemberActivationStatus::PENDING->value,
        ]);
        $statusLog->stopUserstamping();
        $statusLog->save();

        DB::commit();

        // Satu verifikasi untuk satu pengiriman; perubahan berikutnya perlu OTP baru.
        VerifiedActivationEmail::forget($request->session());

        return redirect()
            ->route('about.member-activation.index')
            ->with('success', 'Pendaftaran berhasil. Silakan tunggu konfirmasi dari pihak kami.');
    }

    public function sendVerificationEmail(Request $request): JsonResponse
    {
        $request->merge(['email' => VerifiedActivationEmail::normalize($request->input('email'))]);
        $request->validate([
            'email' => ['required', ...VerifiedActivationEmail::formatRules()],
        ]);

        [$verification, $otp] = MemberActivationEmailOtpVerification::issue($request->input('email'));

        Notification::send($verification, new MemberActivationEmailVerification([
            'email' => $verification->email,
            'otp' => $otp,
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Email verifikasi berhasil dikirim. Silakan cek email Anda untuk melakukan verifikasi.',
        ], Response::HTTP_OK);
    }

    public function verifyEmail(Request $request): JsonResponse
    {
        $request->merge(['email' => VerifiedActivationEmail::normalize($request->input('email'))]);
        $request->validate([
            'email' => ['required', ...VerifiedActivationEmail::formatRules()],
            'otp' => ['required', 'string', 'max:20'],
        ]);

        if (! MemberActivationEmailOtpVerification::attempt($request->input('email'), $request->input('otp'))) {
            return response()->json([
                'success' => false,
                'message' => 'OTP tidak valid atau sudah kedaluwarsa. Bila sudah beberapa kali gagal, kirim ulang OTP.',
            ], Response::HTTP_BAD_REQUEST);
        }

        VerifiedActivationEmail::remember($request->session(), $request->input('email'));

        return response()->json([
            'success' => true,
            'message' => 'Email berhasil diverifikasi.',
        ], 200);
    }
}
