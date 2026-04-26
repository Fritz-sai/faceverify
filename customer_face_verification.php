<?php
$pageTitle = 'Scan Face';
require_once 'config/config.php';

// Must be in the registration flow (email+phone verified)
if (empty($_SESSION['reg_email_verified'])) {
    header('Location: email_verification.php');
    exit;
}
if (empty($_SESSION['reg_phone_verified'])) {
    header('Location: phone_verification.php');
    exit;
}

$pending = $_SESSION['pending_customer_registration'] ?? null;
if (!$pending) {
    header('Location: register.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_face') {
    if (empty($_FILES['face_image']['tmp_name'])) {
        $error = 'Face image is required.';
    } else {
        $dir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'customer_faces';
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        $safeName = 'customer_' . time() . '_' . bin2hex(random_bytes(4)) . '.jpg';
        $destAbs = $dir . DIRECTORY_SEPARATOR . $safeName;
        $destRel = 'uploads/customer_faces/' . $safeName;

        if (move_uploaded_file($_FILES['face_image']['tmp_name'], $destAbs)) {
            $_SESSION['reg_face_verified'] = true;
            $_SESSION['pending_customer_registration']['face_path'] = $destRel;
            header('Location: register.php?finish=1');
            exit;
        } else {
            $error = 'Failed to save face image. Please try again.';
        }
    }
}

require_once 'includes/header.php';
?>

<style>
.scan-wrap{
  max-width: 520px;
  margin: 2rem auto;
  padding: 1.5rem;
}
.scan-top{
  display:flex;
  align-items:center;
  gap:.75rem;
  margin-bottom:1rem;
}
.scan-back{
  display:inline-flex;
  align-items:center;
  justify-content:center;
  width:36px;height:36px;
  border-radius:10px;
  border:1px solid var(--border-color);
  background:var(--bg-white);
  cursor:pointer;
}
.scan-title{
  font-weight:700;
  font-size:1.05rem;
}
.scan-sub{
  color:var(--text-muted);
  margin:.25rem 0 1.25rem;
  text-align:center;
}
.scan-center{
  display:flex;
  flex-direction:column;
  align-items:center;
  gap:.85rem;
}
.scan-ring{
  width: 240px;
  height: 240px;
  border-radius: 999px;
  border: 4px solid rgba(58, 134, 255, .35);
  box-shadow: 0 0 0 10px rgba(58, 134, 255, .10);
  overflow:hidden;
  background: #0b1220;
  position:relative;
}
.scan-guide{
  position:absolute;
  inset:0;
  pointer-events:none;
}
.scan-guide::before{
  content:"";
  position:absolute;
  inset: 16px;
  border-radius: 999px;
  border: 2px dashed rgba(255,255,255,.55);
  box-shadow: 0 0 0 999px rgba(0,0,0,.18) inset;
}
.scan-guide::after{
  content:"";
  position:absolute;
  left:50%;
  top:50%;
  width: 84%;
  height: 84%;
  transform: translate(-50%, -50%);
  border-radius: 999px;
  border: 1px solid rgba(255,255,255,.25);
}
.scan-video{
  width:100%;
  height:100%;
  object-fit:cover;
  transform: scaleX(-1);
}
.scan-overlay{
  position:absolute;
  inset:0;
  display:flex;
  align-items:center;
  justify-content:center;
  color:#fff;
  text-align:center;
  padding:1rem;
  background: rgba(0,0,0,.35);
}
.scan-status{
  font-size:.95rem;
  color: var(--text-soft);
  text-align:center;
}
.scan-status strong{ color: var(--text-dark); }
.scan-actions{
  display:flex;
  justify-content:center;
  gap:.6rem;
  margin-top:1rem;
}
.scan-preview{
  display:none;
  text-align:center;
  margin-top:.5rem;
}
.scan-preview img{
  width: 120px;
  height: 120px;
  border-radius: 50%;
  object-fit: cover;
  border: 2px solid var(--border-color);
  background: #fff;
}
.cam-prompt{
  width: 100%;
  max-width: 420px;
  border: 1px solid var(--border-color);
  border-radius: 12px;
  background: var(--bg-light);
  padding: 1rem;
  text-align: center;
}
.cam-prompt p{
  color: var(--text-muted);
  font-size: 0.95rem;
  margin: 0 0 0.85rem;
}
</style>

<div class="scan-wrap">
  <div class="scan-top">
    <button class="scan-back" type="button" onclick="window.location.href='register.php'">←</button>
    <div class="scan-title">Scan Face</div>
  </div>

  <div class="card" style="padding: 1.5rem;">
    <div class="scan-sub">Please blink your eyes</div>
    <?php if ($error): ?><p class="error-message"><?= htmlspecialchars($error) ?></p><?php endif; ?>

    <div class="scan-center">
      <div class="scan-ring">
        <video id="scanVideo" class="scan-video" autoplay playsinline muted></video>
        <div class="scan-guide" aria-hidden="true"></div>
        <div id="scanOverlay" class="scan-overlay">Allow camera to continue</div>
      </div>

      <div class="cam-prompt" id="camPrompt">
        <p>We need access to your camera to verify your face.<br>Tap the button below to continue.</p>
        <button type="button" class="btn btn-primary" id="allowCameraBtn">Allow Camera</button>
        <button type="button" class="btn btn-outline" id="denyCameraBtn" style="margin-left:.5rem;">Not now</button>
      </div>

      <div class="scan-status" id="scanStatus">Waiting for camera permission…</div>

      <form id="saveForm" method="POST" enctype="multipart/form-data" style="display:none;">
        <input type="hidden" name="action" value="save_face">
        <input type="file" name="face_image" id="faceImageInput" accept="image/jpeg,image/jpg,image/png" required style="display:none;">
        <button type="submit" class="btn btn-primary">Save as Profile Picture</button>
      </form>

      <div class="scan-preview" id="scanPreview">
        <img id="previewImg" alt="Face preview">
        <div style="margin-top:.6rem; color:var(--text-muted); font-size:.9rem;">Preview (will be your profile picture)</div>
      </div>

      <div class="scan-actions">
        <button class="btn btn-outline" type="button" id="retryBtn" style="display:none;">Retry</button>
      </div>
    </div>
  </div>
</div>

<script>
(() => {
  const video = document.getElementById('scanVideo');
  const overlay = document.getElementById('scanOverlay');
  const statusEl = document.getElementById('scanStatus');
  const retryBtn = document.getElementById('retryBtn');
  const saveForm = document.getElementById('saveForm');
  const faceInput = document.getElementById('faceImageInput');
  const camPrompt = document.getElementById('camPrompt');
  const allowCameraBtn = document.getElementById('allowCameraBtn');
  const denyCameraBtn = document.getElementById('denyCameraBtn');
  const scanPreview = document.getElementById('scanPreview');
  const previewImg = document.getElementById('previewImg');

  let stream = null;
  let running = false;
  let blinked = false;
  let eyesClosedFrames = 0;
  let eyesOpenFrames = 0;
  let modelsLoaded = false;
  let alignedFrames = 0;
  let step = 1; // 1=blink first, 2=turn head, 3=align face, 4=hold steady then capture
  let captured = false;
  let turnedLeft = false;
  let turnedRight = false;

  // Alignment tuning (relative to video frame)
  const MIN_FACE_WIDTH_RATIO = 0.32;  // face not too small
  const MAX_FACE_WIDTH_RATIO = 0.72;  // face not too large
  const CENTER_RADIUS_RATIO = 0.22;   // how close to center (smaller = stricter)
  const ALIGN_FRAMES_REQUIRED = 3;
  const STEADY_FRAMES_REQUIRED = 10; // hold steady ~1s depending on throttle
  const STEADY_CENTER_DELTA = 0.012; // normalized center movement threshold
  const STEADY_SIZE_DELTA = 0.025;   // normalized size change threshold

  let steadyFrames = 0;
  let lastCx = null;
  let lastCy = null;
  let lastWRatio = null;

  // Blink detection is calibrated per user/camera.
  const EAR_FALLBACK_THRESHOLD = 0.23;  // used until calibrated
  const EAR_DROP_RATIO = 0.78;          // threshold = baseline * ratio
  const CLOSED_FRAMES = 1;              // easier blink detection
  const OPEN_FRAMES_AFTER = 1;
  const CALIBRATION_SAMPLES = 18;       // ~1-2 seconds depending on FPS

  let earBaseline = null;
  let earThreshold = EAR_FALLBACK_THRESHOLD;
  let calibrating = true;
  let calibrationSamples = [];
  let lastDetectAt = 0;
  const DETECT_INTERVAL_MS = 90; // throttle detection for stability

  function dist(a, b) {
    const dx = a.x - b.x;
    const dy = a.y - b.y;
    return Math.hypot(dx, dy);
  }

  function ear(eye) {
    // eye is array of 6 points
    const A = dist(eye[1], eye[5]);
    const B = dist(eye[2], eye[4]);
    const C = dist(eye[0], eye[3]);
    return (A + B) / (2.0 * C);
  }

  function clamp(n, min, max) { return Math.max(min, Math.min(max, n)); }

  // Rough yaw estimate using nose position relative to eyes.
  // Returns value in [-1, +1] where negative = looking left, positive = looking right.
  function estimateYaw(landmarks) {
    const leftEye = landmarks.getLeftEye();
    const rightEye = landmarks.getRightEye();
    const nose = landmarks.getNose();
    if (!leftEye?.length || !rightEye?.length || !nose?.length) return 0;

    const leftCenterX = (leftEye[0].x + leftEye[3].x) / 2;
    const rightCenterX = (rightEye[0].x + rightEye[3].x) / 2;
    const eyeMidX = (leftCenterX + rightCenterX) / 2;
    const eyeDist = Math.max(1, Math.abs(rightCenterX - leftCenterX));
    const noseX = nose[3]?.x ?? nose[0].x;
    const yaw = (noseX - eyeMidX) / eyeDist; // ~[-0.5..0.5] typical
    return clamp(yaw * 2, -1, 1);
  }

  async function loadModels() {
    // Try local models first, then CDN (note trailing slash)
    try {
      await faceapi.nets.tinyFaceDetector.loadFromUri('models/');
      await faceapi.nets.faceLandmark68TinyNet.loadFromUri('models/');
    } catch (e) {
      // npm package doesn't ship weights; use GitHub weights via jsDelivr
      const base = 'https://cdn.jsdelivr.net/gh/cgarciagl/face-api.js@0.22.2/weights/';
      await faceapi.nets.tinyFaceDetector.loadFromUri(base);
      await faceapi.nets.faceLandmark68TinyNet.loadFromUri(base);
    }
    modelsLoaded = true;
  }

  async function startCamera() {
    statusEl.textContent = 'Requesting camera permission…';
    overlay.style.display = 'flex';
    overlay.textContent = 'Allow camera to continue';

    // Try preferred constraints first, then fall back to plain video:true for stricter browsers.
    try {
      stream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
        audio: false
      });
    } catch (e) {
      stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
    }
    video.srcObject = stream;
    await video.play();
    overlay.style.display = 'none';
    if (camPrompt) camPrompt.style.display = 'none';
  }

  function stopCamera() {
    if (stream) {
      stream.getTracks().forEach(t => t.stop());
      stream = null;
    }
  }

  async function captureRoundPreview() {
    const vw = video.videoWidth || 640;
    const vh = video.videoHeight || 480;
    const size = Math.min(vw, vh);
    const sx = (vw - size) / 2;
    const sy = (vh - size) / 2;

    const out = 512;
    const canvas = document.createElement('canvas');
    canvas.width = out;
    canvas.height = out;
    const ctx = canvas.getContext('2d');

    // mirror like the preview
    ctx.translate(out, 0);
    ctx.scale(-1, 1);

    // circular clip
    ctx.beginPath();
    ctx.arc(out / 2, out / 2, out / 2, 0, Math.PI * 2);
    ctx.closePath();
    ctx.clip();

    ctx.drawImage(video, sx, sy, size, size, 0, 0, out, out);

    const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/png', 0.95));
    const file = new File([blob], 'profile.png', { type: 'image/png' });
    const dt = new DataTransfer();
    dt.items.add(file);
    faceInput.files = dt.files;

    if (previewImg) previewImg.src = canvas.toDataURL('image/png');
    if (scanPreview) scanPreview.style.display = 'block';
    saveForm.style.display = 'block';
    retryBtn.style.display = 'inline-flex';
    statusEl.innerHTML = '<strong>Ready.</strong> Save your profile picture.';
    captured = true;
    stopCamera();
  }

  async function loop() {
    if (!running) return;
    try {
      const now = Date.now();
      if (now - lastDetectAt < DETECT_INTERVAL_MS) {
        requestAnimationFrame(loop);
        return;
      }
      lastDetectAt = now;

      const detection = await faceapi
        .detectSingleFace(video, new faceapi.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: 0.5 }))
        .withFaceLandmarks(true);

      if (captured) return;

      if (!detection) {
        statusEl.textContent = step === 1
          ? 'No face detected. Face the camera.'
          : step === 2
            ? 'No face detected. Face the camera.'
            : step === 3
              ? 'No face detected. Center your face in the circle.'
              : 'No face detected. Hold still inside the circle.';
        eyesClosedFrames = 0;
        eyesOpenFrames = 0;
        alignedFrames = 0;
        steadyFrames = 0;
        lastCx = null;
        lastCy = null;
        lastWRatio = null;
        requestAnimationFrame(loop);
        return;
      }

      // Require face centered + reasonable size inside the round guide
      const box = detection.detection.box;
      const vw = video.videoWidth || 640;
      const vh = video.videoHeight || 480;
      const cx = box.x + box.width / 2;
      const cy = box.y + box.height / 2;
      const dx = (cx - vw / 2) / vw;
      const dy = (cy - vh / 2) / vh;
      const centerDist = Math.hypot(dx, dy);
      const wRatio = box.width / vw;
      const sizeOk = wRatio >= MIN_FACE_WIDTH_RATIO && wRatio <= MAX_FACE_WIDTH_RATIO;
      const centerOk = centerDist <= CENTER_RADIUS_RATIO;

      const lm = detection.landmarks;
      const left = lm.getLeftEye();
      const right = lm.getRightEye();
      const earAvg = (ear(left) + ear(right)) / 2;

      if (step === 1) {
        // Step 1: detect blink first (no alignment requirement)
        if (calibrating) {
          calibrationSamples.push(earAvg);
          if (calibrationSamples.length >= CALIBRATION_SAMPLES) {
            const sorted = calibrationSamples.slice().sort((a, b) => a - b);
            const mid = Math.floor(sorted.length / 2);
            earBaseline = sorted.length % 2 ? sorted[mid] : (sorted[mid - 1] + sorted[mid]) / 2;
            earThreshold = Math.max(0.12, earBaseline * EAR_DROP_RATIO);
            calibrating = false;
          }
          statusEl.textContent = 'Calibrating… look at the camera normally.';
          eyesClosedFrames = 0;
          eyesOpenFrames = 0;
          requestAnimationFrame(loop);
          return;
        }

        if (earAvg < earThreshold) {
          eyesClosedFrames++;
          eyesOpenFrames = 0;
          statusEl.textContent = 'Eyes closed…';
        } else {
          eyesOpenFrames++;
          if (eyesClosedFrames >= CLOSED_FRAMES && eyesOpenFrames >= OPEN_FRAMES_AFTER) {
            blinked = true;
          }
          statusEl.textContent = 'Step 1/4: Please blink your eyes.';
          if (eyesOpenFrames > 10) eyesClosedFrames = 0;
        }

        if (blinked) {
          step = 2;
          alignedFrames = 0;
          steadyFrames = 0;
          lastCx = null;
          lastCy = null;
          lastWRatio = null;
          turnedLeft = false;
          turnedRight = false;
          eyesClosedFrames = 0;
          eyesOpenFrames = 0;
          statusEl.innerHTML = '<strong>Blink detected.</strong> Step 2/4: Turn your head left, then right.';
        }
      } else if (step === 2) {
        // Step 2: head turn (liveness)
        const yaw = estimateYaw(lm);
        if (yaw < -0.35) turnedLeft = true;
        if (yaw > 0.35) turnedRight = true;

        statusEl.innerHTML =
          `Step 2/4: Turn your head left, then right.<br>` +
          `<span style="color:${turnedLeft ? '#27ae60' : '#6c757d'}">Left: ${turnedLeft ? '✓' : '—'}</span> ` +
          `<span style="color:${turnedRight ? '#27ae60' : '#6c757d'}; margin-left:.6rem;">Right: ${turnedRight ? '✓' : '—'}</span>`;

        if (turnedLeft && turnedRight) {
          step = 3;
          alignedFrames = 0;
          steadyFrames = 0;
          lastCx = null;
          lastCy = null;
          lastWRatio = null;
          statusEl.innerHTML = '<strong>Great.</strong> Step 3/4: Align your face inside the circle.';
        }
      } else if (step === 3) {
        // Step 3: require alignment in the circle
        if (sizeOk && centerOk) {
          alignedFrames++;
        } else {
          alignedFrames = 0;
        }

        if (alignedFrames < ALIGN_FRAMES_REQUIRED) {
          if (!sizeOk) {
            statusEl.textContent = wRatio < MIN_FACE_WIDTH_RATIO
              ? 'Step 3/4: Move closer (face too small).'
              : 'Step 3/4: Move slightly away (face too close).';
          } else {
            statusEl.textContent = 'Step 3/4: Center your face inside the circle.';
          }
        } else {
          step = 4;
          steadyFrames = 0;
          lastCx = cx;
          lastCy = cy;
          lastWRatio = wRatio;
          statusEl.textContent = 'Step 4/4: Hold still… capturing soon.';
        }
      } else {
        // Step 4: require steadiness before capture
        const dCx = lastCx == null ? 0 : Math.abs(cx - lastCx) / vw;
        const dCy = lastCy == null ? 0 : Math.abs(cy - lastCy) / vh;
        const dW = lastWRatio == null ? 0 : Math.abs(wRatio - lastWRatio);

        const steadyOk = centerOk && sizeOk && dCx <= STEADY_CENTER_DELTA && dCy <= STEADY_CENTER_DELTA && dW <= STEADY_SIZE_DELTA;
        if (steadyOk) {
          steadyFrames++;
          statusEl.textContent = `Step 4/4: Hold still… (${Math.min(100, Math.round((steadyFrames / STEADY_FRAMES_REQUIRED) * 100))}%)`;
        } else {
          steadyFrames = 0;
          statusEl.textContent = 'Step 4/4: Hold still and keep your face centered.';
        }

        lastCx = cx;
        lastCy = cy;
        lastWRatio = wRatio;

        if (steadyFrames >= STEADY_FRAMES_REQUIRED) {
          running = false;
          await captureRoundPreview();
          return;
        }
      }
    } catch (e) {
      console.error(e);
      statusEl.textContent = 'Face scan error. Please retry.';
      retryBtn.style.display = 'inline-flex';
      running = false;
      return;
    }

    requestAnimationFrame(loop);
  }

  async function init() {
    try {
      statusEl.textContent = 'Loading face scan…';
      if (!modelsLoaded) {
        await loadModels();
      }

      // If permission already granted, start immediately; otherwise wait for user action.
      let permissionState = 'prompt';
      if (navigator.permissions && navigator.permissions.query) {
        try {
          const p = await navigator.permissions.query({ name: 'camera' });
          permissionState = p.state || 'prompt';
        } catch (e) {
          permissionState = 'prompt';
        }
      }

      if (permissionState === 'granted') {
        await startCamera();
        step = 1;
        blinked = false;
        alignedFrames = 0;
        steadyFrames = 0;
        lastCx = null;
        lastCy = null;
        lastWRatio = null;
        captured = false;
        turnedLeft = false;
        turnedRight = false;
        calibrating = true;
        calibrationSamples = [];
        earBaseline = null;
        earThreshold = EAR_FALLBACK_THRESHOLD;
        if (scanPreview) scanPreview.style.display = 'none';
        saveForm.style.display = 'none';
        statusEl.textContent = 'Step 1/4: Please blink your eyes.';
        retryBtn.style.display = 'none';
        eyesClosedFrames = 0;
        eyesOpenFrames = 0;
        running = true;
        loop();
      } else {
        overlay.style.display = 'flex';
        overlay.textContent = 'Camera permission required';
        statusEl.textContent = 'Waiting for camera permission…';
        if (camPrompt) camPrompt.style.display = 'block';
      }
    } catch (e) {
      console.error(e);
      statusEl.textContent = 'Face scan unavailable. Please check your connection and retry.';
      overlay.style.display = 'flex';
      overlay.textContent = 'Scan unavailable';
      retryBtn.style.display = 'inline-flex';
      stopCamera();
    }
  }

  async function beginScan() {
    try {
      if (!modelsLoaded) {
        statusEl.textContent = 'Loading face scan…';
        await loadModels();
      }
      await startCamera();
      step = 1;
      blinked = false;
      alignedFrames = 0;
      steadyFrames = 0;
      lastCx = null;
      lastCy = null;
      lastWRatio = null;
      captured = false;
      turnedLeft = false;
      turnedRight = false;
      calibrating = true;
      calibrationSamples = [];
      earBaseline = null;
      earThreshold = EAR_FALLBACK_THRESHOLD;
      if (scanPreview) scanPreview.style.display = 'none';
      saveForm.style.display = 'none';
      statusEl.textContent = 'Step 1/4: Please blink your eyes.';
      retryBtn.style.display = 'none';
      eyesClosedFrames = 0;
      eyesOpenFrames = 0;
      running = true;
      loop();
    } catch (e) {
      console.error(e);
      const name = e && e.name ? String(e.name) : 'CameraError';
      const msg = e && e.message ? String(e.message) : '';
      let hint = 'Please allow camera and retry.';
      if (name === 'NotAllowedError' || name === 'PermissionDeniedError') {
        hint = 'Permission denied. Click the lock icon near the address bar → Site settings → Camera → Allow. Also check Brave Shields for this site.';
      } else if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
        hint = 'No camera device found. Plug in / enable a camera and retry.';
      } else if (name === 'NotReadableError' || name === 'TrackStartError') {
        hint = 'Camera is in use by another app/tab. Close other apps using the camera and retry.';
      } else if (name === 'OverconstrainedError') {
        hint = 'Camera constraints not supported. Retry will use a fallback mode.';
      } else if (name === 'SecurityError') {
        hint = 'Browser blocked camera for security. Use `localhost` and ensure the site is not opened as a local file.';
      }

      statusEl.textContent = `${name}${msg ? ': ' + msg : ''} — ${hint}`;
      overlay.style.display = 'flex';
      overlay.textContent = 'Camera blocked';
      retryBtn.style.display = 'inline-flex';
      if (camPrompt) camPrompt.style.display = 'block';
      stopCamera();
    }
  }

  allowCameraBtn?.addEventListener('click', () => beginScan());
  denyCameraBtn?.addEventListener('click', () => {
    statusEl.textContent = 'Camera access is required to verify. You can allow it anytime.';
    overlay.style.display = 'flex';
    overlay.textContent = 'Camera required';
  });

  retryBtn.addEventListener('click', () => {
    captured = false;
    step = 1;
    blinked = false;
    alignedFrames = 0;
    calibrating = true;
    calibrationSamples = [];
    earBaseline = null;
    earThreshold = EAR_FALLBACK_THRESHOLD;
    turnedLeft = false;
    turnedRight = false;
    eyesClosedFrames = 0;
    eyesOpenFrames = 0;
    if (scanPreview) scanPreview.style.display = 'none';
    saveForm.style.display = 'none';
    init();
  });
  window.addEventListener('beforeunload', () => stopCamera());
  init();
})();
</script>

<?php require_once 'includes/footer.php'; ?>

