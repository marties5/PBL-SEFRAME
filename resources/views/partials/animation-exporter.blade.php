@once
<script>
    window.SeframeAnimator = (function () {
        function pickSupportedMime() {
            if (typeof MediaRecorder === 'undefined') {
                return null;
            }
            const candidates = [
                { mime: 'video/mp4;codecs=avc1.42E01E', ext: 'mp4' },
                { mime: 'video/mp4', ext: 'mp4' },
                { mime: 'video/webm;codecs=vp9', ext: 'webm' },
                { mime: 'video/webm;codecs=vp8', ext: 'webm' },
                { mime: 'video/webm', ext: 'webm' },
            ];
            for (const c of candidates) {
                try {
                    if (MediaRecorder.isTypeSupported(c.mime)) {
                        return c;
                    }
                } catch (e) {}
            }
            return { mime: '', ext: 'webm' };
        }

        async function loadImageSafe(src) {
            if (!src) return null;
            const loadDirect = (url, useCors) => new Promise((resolve, reject) => {
                const img = new Image();
                if (useCors) img.crossOrigin = 'anonymous';
                img.onload = () => resolve(img);
                img.onerror = reject;
                img.src = url;
            });

            if (src.startsWith('data:') || src.startsWith('blob:')) {
                try { return await loadDirect(src, false); } catch (e) { return null; }
            }

            try {
                return await loadDirect(src, true);
            } catch (e) {
                try {
                    const res = await fetch(src, { mode: 'cors' });
                    if (res.ok) {
                        const blob = await res.blob();
                        const objUrl = URL.createObjectURL(blob);
                        const img = await loadDirect(objUrl, false);
                        img._revokeUrl = objUrl;
                        return img;
                    }
                } catch (err) {}
                return null;
            }
        }

        function drawCover(ctx, img, x, y, w, h, scaleBoost = 1) {
            const imgRatio = img.naturalWidth / Math.max(1, img.naturalHeight);
            const boxRatio = w / Math.max(1, h);
            let sx = 0, sy = 0, sw = img.naturalWidth, sh = img.naturalHeight;
            if (imgRatio > boxRatio) {
                sw = img.naturalHeight * boxRatio;
                sx = (img.naturalWidth - sw) / 2;
            } else {
                sh = img.naturalWidth / boxRatio;
                sy = (img.naturalHeight - sh) / 2;
            }
            ctx.save();
            ctx.translate(x + w / 2, y + h / 2);
            ctx.scale(scaleBoost, scaleBoost);
            ctx.drawImage(img, sx, sy, sw, sh, -w / 2, -h / 2, w, h);
            ctx.restore();
        }

        async function exportVideo(imageSources, options = {}) {
            const picked = pickSupportedMime();
            if (!picked) {
                throw new Error('Browser Anda belum mendukung perekaman video animasi (MediaRecorder).');
            }

            const validSources = (imageSources || []).filter(Boolean);
            if (!validSources.length) {
                throw new Error('Belum ada foto hasil jepretan untuk dibuat animasi.');
            }

            const loaded = (await Promise.all(validSources.map(loadImageSafe))).filter(Boolean);
            if (!loaded.length) {
                throw new Error('Gagal memuat gambar foto untuk animasi.');
            }

            const fps = options.fps || 30;
            const holdMs = options.holdMs || 200;
            const fadeMs = Math.min(options.fadeMs ?? 45, Math.floor(holdMs * 0.35));
            const maxDim = options.maxDim || 900;
            const boomerang = options.boomerang !== false;
            const cycles = options.cycles || (loaded.length <= 2 ? 5 : 4);
            const onProgress = typeof options.onProgress === 'function' ? options.onProgress : () => {};

            // Susun urutan frame boomerang agar looping terasa halus (1 -> 2 -> 3 -> 2 -> 1)
            const singleCycle = [];
            for (let i = 0; i < loaded.length; i++) singleCycle.push(i);
            if (boomerang && loaded.length >= 3) {
                for (let i = loaded.length - 2; i >= 1; i--) singleCycle.push(i);
            }
            const sequence = [];
            for (let c = 0; c < cycles; c++) {
                sequence.push(...singleCycle);
            }
            if (sequence.length === 1) {
                sequence.push(0, 0, 0);
            }

            // Hitung dimensi genap agar kompatibel dengan encoder H.264 / VP8 / VP9
            const refImg = loaded[0];
            const ratio = refImg.naturalWidth / Math.max(1, refImg.naturalHeight);
            let outW, outH;
            if (ratio >= 1) {
                outW = Math.min(maxDim, refImg.naturalWidth);
                outH = Math.round(outW / ratio);
            } else {
                outH = Math.min(maxDim, refImg.naturalHeight);
                outW = Math.round(outH * ratio);
            }
            outW = Math.max(240, outW - (outW % 2));
            outH = Math.max(240, outH - (outH % 2));

            const canvas = document.createElement('canvas');
            canvas.width = outW;
            canvas.height = outH;
            const ctx = canvas.getContext('2d');
            ctx.imageSmoothingEnabled = true;
            ctx.imageSmoothingQuality = 'high';

            const stream = canvas.captureStream(fps);
            const recorderOpts = picked.mime
                ? { mimeType: picked.mime, videoBitsPerSecond: 2_800_000 }
                : { videoBitsPerSecond: 2_800_000 };
            const recorder = new MediaRecorder(stream, recorderOpts);
            const chunks = [];

            recorder.ondataavailable = (ev) => {
                if (ev.data && ev.data.size > 0) chunks.push(ev.data);
            };

            const stoppedPromise = new Promise((resolve) => {
                recorder.onstop = () => resolve();
            });

            const totalDurationMs = sequence.length * holdMs;
            const startAt = performance.now();
            recorder.start(100);

            await new Promise((resolve) => {
                function drawFrame(now) {
                    const elapsed = now - startAt;
                    const progress = Math.min(1, elapsed / totalDurationMs);
                    onProgress(Math.round(progress * 100));

                    const rawPos = elapsed / holdMs;
                    const stepIdx = Math.min(sequence.length - 1, Math.floor(rawPos));
                    const inStepMs = elapsed - (stepIdx * holdMs);
                    const curImg = loaded[sequence[stepIdx]];
                    const nextImg = loaded[sequence[(stepIdx + 1) % sequence.length]];

                    // Efek halus zoom ringan agar animasi terasa hidup seperti photobooth GIF/Reels
                    const pulse = 1 + 0.018 * Math.sin((inStepMs / holdMs) * Math.PI);

                    ctx.fillStyle = '#000000';
                    ctx.fillRect(0, 0, outW, outH);
                    ctx.globalAlpha = 1;
                    drawCover(ctx, curImg, 0, 0, outW, outH, pulse);

                    if (fadeMs > 0 && inStepMs > (holdMs - fadeMs) && stepIdx < sequence.length - 1 && nextImg !== curImg) {
                        const alpha = Math.min(1, Math.max(0, (inStepMs - (holdMs - fadeMs)) / fadeMs));
                        ctx.globalAlpha = alpha;
                        drawCover(ctx, nextImg, 0, 0, outW, outH, 1);
                        ctx.globalAlpha = 1;
                    }

                    if (elapsed < totalDurationMs) {
                        requestAnimationFrame(drawFrame);
                    } else {
                        resolve();
                    }
                }
                requestAnimationFrame(drawFrame);
            });

            recorder.stop();
            await stoppedPromise;
            stream.getTracks().forEach((t) => t.stop());
            loaded.forEach((img) => {
                if (img._revokeUrl) {
                    try { URL.revokeObjectURL(img._revokeUrl); } catch (e) {}
                }
            });

            const blob = new Blob(chunks, { type: picked.mime || 'video/webm' });
            const downloadUrl = URL.createObjectURL(blob);
            const baseName = options.filename || `SEFRAME-ANIMASI-${Date.now()}`;
            const link = document.createElement('a');
            link.href = downloadUrl;
            link.download = `${baseName}.${picked.ext}`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            setTimeout(() => URL.revokeObjectURL(downloadUrl), 5000);

            return { success: true, ext: picked.ext, bytes: blob.size };
        }

        return { exportVideo };
    })();
</script>
@endonce
