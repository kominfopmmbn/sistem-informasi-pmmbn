<!-- Modal -->
<div class="modal fade" id="member-activation-verification-email-modal"
    tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <form id="member-activation-verification-email-form"
                    action="{{ route('about.member-activation.verify-email') }}" method="post">
                    @csrf
                    <div class="mb-3">
                        <label for="otp" class="form-label">Kode OTP</label>
                        <input type="text" class="form-control form-control-custom" id="otp" name="otp" required maxlength="6"
                            inputmode="numeric" autocomplete="one-time-code">
                        <div class="invalid-feedback">
                            @error('otp')
                                {{ $message }}
                            @enderror
                        </div>
                        <div class="form-text">
                            Silakan masukkan kode OTP yang telah dikirim ke email
                            <span class="fw-bold" id="email-for-verification"></span>.
                        </div>
                        <button type="button" disabled class="btn btn-link btn-sm text-decoration-none p-0 text-brand"
                            id="resend-otp">
                            Kirim ulang OTP
                            <span class="time-remaining"></span>
                        </button>
                    </div>
                    <button id="btn-verify" type="submit" class="btn btn-custom">Verifikasi</button>
                </form>
            </div>
        </div>
    </div>
</div>
