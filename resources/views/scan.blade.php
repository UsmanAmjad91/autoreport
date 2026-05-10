@extends('layouts.app')
@section('title', 'Scan VIN')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card scanner-card">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <h2 class="fw-bold mb-2">Run a Vehicle Report</h2>
                    <p class="text-muted">Enter a 17-character VIN, or tap the camera to scan it from your vehicle.</p>
                </div>

                {{-- Manual VIN entry --}}
                <form id="vin-form" autocomplete="off">
                    @csrf
                    <label for="vin" class="form-label fw-semibold">Vehicle Identification Number (VIN)</label>
                    <div class="input-group input-group-lg mb-3">
                        <input id="vin" name="vin" type="text" class="form-control vin-input" maxlength="17"
                               placeholder="e.g. 1FA6P8TD5M5100001" required>
                        <button class="btn btn-warning" type="button" id="btn-camera" title="Scan with camera">
                            <i class="bi bi-camera-fill"></i>
                            <span class="d-none d-sm-inline ms-1">Scan</span>
                        </button>
                        <button class="btn btn-primary" type="submit" id="btn-submit">
                            <i class="bi bi-search"></i>
                            <span class="d-none d-sm-inline ms-1">Get Report</span>
                        </button>
                    </div>
                    <div class="form-text">
                        VINs are 17 characters using letters and numbers (the letters I, O, Q are never used).
                    </div>
                </form>

                {{-- Camera scanning area (hidden until activated) --}}
                <div id="camera-block" class="mt-4 d-none">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="mb-0"><i class="bi bi-camera-video"></i> Camera</h6>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-camera-stop">
                            <i class="bi bi-x-lg"></i> Stop
                        </button>
                    </div>
                    <div class="camera-overlay">
                        <video id="camera-stream" autoplay playsinline muted></video>
                        <div class="scan-frame"></div>
                    </div>
                    <p class="text-center text-muted small mt-2 mb-0">
                        <i class="bi bi-info-circle"></i>
                        Position the VIN inside the yellow frame. The VIN is usually on the dashboard near the windshield, on the driver-side door jamb, or in the engine bay.
                    </p>
                    <div class="text-center mt-3">
                        <button type="button" class="btn btn-success" id="btn-capture">
                            <i class="bi bi-camera"></i> Capture Frame
                        </button>
                    </div>
                    <canvas id="camera-canvas" class="d-none"></canvas>
                </div>

                {{-- Status / loading --}}
                <div id="status-block" class="mt-4 d-none">
                    <div class="alert alert-info d-flex align-items-center" role="alert">
                        <div class="spinner-border spinner-border-sm me-2" role="status"></div>
                        <span id="status-text">Looking up VIN…</span>
                    </div>
                </div>

                {{-- Errors --}}
                <div id="error-block" class="mt-4 d-none">
                    <div class="alert alert-danger d-flex align-items-center" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <span id="error-text"></span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tips card --}}
        <div class="card border-0 mt-4 bg-transparent">
            <div class="card-body small text-muted">
                <strong>What you'll get:</strong> Make / model / year &middot; engine &middot; transmission &middot; drive type &middot; manufacturing plant &middot; open NHTSA safety recalls &middot; and more.
                Reports are saved to your history automatically.
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    const $vin = $('#vin');
    const $form = $('#vin-form');
    const $cameraBlock = $('#camera-block');
    const $video = $('#camera-stream');
    const $canvas = $('#camera-canvas');
    const $status = $('#status-block');
    const $statusText = $('#status-text');
    const $error = $('#error-block');
    const $errorText = $('#error-text');

    let stream = null;
    let ocrLoading = false;

    // ---- Auto-uppercase + strip invalid chars while typing ----
    $vin.on('input', function () {
        let v = $(this).val().toUpperCase().replace(/[^A-HJ-NPR-Z0-9]/g, '');
        if (v.length > 17) v = v.slice(0, 17);
        $(this).val(v);
    });

    // ---- Camera open ----
    $('#btn-camera').on('click', async function () {
        $error.addClass('d-none');
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            return showError('Your browser does not support camera access. Please type the VIN manually.');
        }
        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' } }, // back camera on phones
                audio: false
            });
            $video[0].srcObject = stream;
            $cameraBlock.removeClass('d-none');
            $cameraBlock[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
        } catch (err) {
            console.error(err);
            showError('Could not access the camera: ' + (err.message || err.name));
        }
    });

    // ---- Camera stop ----
    $('#btn-camera-stop').on('click', stopCamera);

    function stopCamera() {
        if (stream) {
            stream.getTracks().forEach(t => t.stop());
            stream = null;
        }
        $video[0].srcObject = null;
        $cameraBlock.addClass('d-none');
    }

    // ---- Capture frame & try to extract VIN via Tesseract.js (loaded on demand) ----
    $('#btn-capture').on('click', async function () {
        if (!stream) return;
        const video = $video[0];
        const canvas = $canvas[0];
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(video, 0, 0);

        // Crop to the yellow scan-frame area for better OCR
        const cropW = canvas.width * 0.8;
        const cropH = canvas.height * 0.25;
        const cropX = (canvas.width - cropW) / 2;
        const cropY = (canvas.height - cropH) / 2;

        const cropCanvas = document.createElement('canvas');
        cropCanvas.width = cropW;
        cropCanvas.height = cropH;
        cropCanvas.getContext('2d').drawImage(canvas, cropX, cropY, cropW, cropH, 0, 0, cropW, cropH);

        showStatus('Reading VIN from image…');

        try {
            await ensureTesseract();
            const { data } = await Tesseract.recognize(cropCanvas, 'eng', {
                tessedit_char_whitelist: 'ABCDEFGHJKLMNPRSTUVWXYZ0123456789'
            });
            const raw = (data.text || '').toUpperCase().replace(/[^A-HJ-NPR-Z0-9]/g, '');

            // Find a 17-char window that looks like a VIN
            const match = raw.match(/[A-HJ-NPR-Z0-9]{17}/);
            $status.addClass('d-none');
            if (match) {
                $vin.val(match[0]);
                stopCamera();
                // Auto-submit
                $form.trigger('submit');
            } else {
                showError('Could not read a 17-character VIN. Try better lighting or type it manually.');
            }
        } catch (err) {
            console.error(err);
            $status.addClass('d-none');
            showError('OCR failed: ' + (err.message || err));
        }
    });

    // ---- Form submit ----
    $form.on('submit', function (e) {
        e.preventDefault();
        $error.addClass('d-none');
        const vin = $vin.val().trim();
        if (vin.length !== 17) {
            return showError('VIN must be exactly 17 characters.');
        }

        showStatus('Looking up VIN…');
        $('#btn-submit').prop('disabled', true);

        $.ajax({
            url: '{{ route('reports.generate') }}',
            method: 'POST',
            data: { vin: vin }
        }).done(function (resp) {
            if (resp.ok && resp.redirect) {
                window.location.href = resp.redirect;
            } else {
                $status.addClass('d-none');
                showError(resp.error || 'Could not generate report.');
                $('#btn-submit').prop('disabled', false);
            }
        }).fail(function (xhr) {
            $status.addClass('d-none');
            const err = (xhr.responseJSON && xhr.responseJSON.error) || 'Request failed.';
            showError(err);
            $('#btn-submit').prop('disabled', false);
        });
    });

    function showStatus(msg) {
        $statusText.text(msg);
        $status.removeClass('d-none');
    }
    function showError(msg) {
        $errorText.text(msg);
        $error.removeClass('d-none');
    }

    // Lazy-load Tesseract.js
    function ensureTesseract() {
        return new Promise(function (resolve, reject) {
            if (window.Tesseract) return resolve();
            if (ocrLoading) {
                const wait = setInterval(() => {
                    if (window.Tesseract) { clearInterval(wait); resolve(); }
                }, 100);
                return;
            }
            ocrLoading = true;
            const s = document.createElement('script');
            s.src = 'https://cdn.jsdelivr.net/npm/tesseract.js@5.1.1/dist/tesseract.min.js';
            s.onload = () => resolve();
            s.onerror = () => reject(new Error('Could not load OCR library'));
            document.head.appendChild(s);
        });
    }

    // Stop camera if user leaves the page
    $(window).on('beforeunload', stopCamera);
});
</script>
@endpush
