@extends('layouts.app')
@section('title', 'Session Management - Super Admin')

@section('content')
<div class="space-y-8 sm:space-y-10">
    <!-- Header Banner Editorial Style (DESIGN.md: Serif-Sans Split & Asymmetric Breathing Room) -->
    <div class="border border-black bg-white p-6 sm:p-8 lg:p-10 shadow-none">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
            <div class="max-w-2xl">
                <div class="flex items-center gap-2.5 mb-3 flex-wrap">
                    <span class="badge-mint text-[11px] font-medium py-1 px-3">SESSION</span>
                    <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider">SYSTEM ADMINISTRATION</span>
                </div>
                <h1 class="text-3xl sm:text-4xl text-black tracking-tight mb-2">
                    <span class="font-sans font-light">Session</span>
                    <span class="font-serif italic font-normal ml-1">Management.</span>
                </h1>
                <p class="font-sans font-light text-neutral-600 text-sm sm:text-base leading-relaxed">
                    Pantau sesi aktif pengguna, kelola akses perangkat, dan jaga keamanan sistem.
                </p>
            </div>

            <div class="flex items-center gap-3 flex-shrink-0">
                <span class="badge-mint text-xs font-medium py-1.5 px-3.5">
                    <span class="inline-block w-1.5 h-1.5 rounded-full bg-teal-500 animate-pulse mr-1"></span>
                    SISTEM BERJALAN NORMAL
                </span>
            </div>
        </div>
    </div>

    <!-- 4 Key Session Metrics Cards (Flat Hairline Cards per DESIGN.md & Screenshot Mockup) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
        <!-- 1. Total Sesi Aktif -->
        <div class="bg-white border border-black rounded-none p-6 flex flex-col justify-between hover:bg-[#fafafa] transition-colors duration-150">
            <div class="flex items-start justify-between gap-3">
                <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider font-medium">
                    TOTAL SESI AKTIF
                </span>
                <span class="badge-mint text-[10px] font-semibold uppercase tracking-wider py-0.5 px-2.5">
                    LIVE
                </span>
            </div>
            <div class="my-4">
                <div class="text-3xl sm:text-4xl font-normal tracking-tight text-black font-sans leading-none">
                    {{ $metrics['total_sessions'] ?? 0 }}
                </div>
                <div class="text-xs text-neutral-500 font-sans font-light mt-2.5">
                    Sesi saat ini terhubung ke sistem
                </div>
            </div>
        </div>

        <!-- 2. Pengguna Unik -->
        <div class="bg-white border border-black rounded-none p-6 flex flex-col justify-between hover:bg-[#fafafa] transition-colors duration-150">
            <div class="flex items-start justify-between gap-3">
                <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider font-medium">
                    PENGGUNA UNIK
                </span>
                <span class="badge-mint text-[10px] font-semibold uppercase tracking-wider py-0.5 px-2.5 flex items-center gap-1">
                    +12%
                </span>
            </div>
            <div class="my-4">
                <div class="text-3xl sm:text-4xl font-normal tracking-tight text-black font-sans leading-none">
                    {{ $metrics['unique_users'] ?? 0 }}
                </div>
                <div class="text-xs text-neutral-500 font-sans font-light mt-2.5">
                    Dari total sesi aktif
                </div>
            </div>
        </div>

        <!-- 3. Perangkat Unik -->
        <div class="bg-white border border-black rounded-none p-6 flex flex-col justify-between hover:bg-[#fafafa] transition-colors duration-150">
            <div class="flex items-start justify-between gap-3">
                <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider font-medium">
                    PERANGKAT UNIK
                </span>
                <div class="w-7 h-7 rounded border border-neutral-300 flex items-center justify-center text-neutral-600 bg-white">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                        <line x1="8" y1="21" x2="16" y2="21"></line>
                        <line x1="12" y1="17" x2="12" y2="21"></line>
                    </svg>
                </div>
            </div>
            <div class="my-4">
                <div class="text-3xl sm:text-4xl font-normal tracking-tight text-black font-sans leading-none">
                    {{ $metrics['unique_devices'] ?? 0 }}
                </div>
                <div class="text-xs text-neutral-500 font-sans font-light mt-2.5">
                    Browser &amp; perangkat berbeda
                </div>
            </div>
        </div>

        <!-- 4. Rata-Rata Durasi -->
        <div class="bg-white border border-black rounded-none p-6 flex flex-col justify-between hover:bg-[#fafafa] transition-colors duration-150">
            <div class="flex items-start justify-between gap-3">
                <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider font-medium">
                    RATA-RATA DURASI
                </span>
                <div class="w-7 h-7 rounded-full border border-neutral-300 flex items-center justify-center text-neutral-600 bg-white">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                </div>
            </div>
            <div class="my-4">
                <div class="text-3xl sm:text-4xl font-normal tracking-tight text-black font-sans leading-none">
                    {{ $metrics['average_duration_formatted'] ?? '0m' }}
                </div>
                <div class="text-xs text-neutral-500 font-sans font-light mt-2.5">
                    Durasi sesi aktif saat ini
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
window.SessionRevoker = {
    csrfToken: '{{ csrf_token() }}',
    currentSessionId: '{{ $currentSessionId ?? session()->getId() }}',

    /**
     * Cabut 1 sesi dengan modal konfirmasi dan proteksi sesi aktif sendiri.
     */
    async revokeSingle(sessionId, userName = 'Pengguna', deviceInfo = 'Perangkat', isCurrent = false) {
        let confirmOptions = {
            title: 'Cabut Akses Sesi?',
            message: `Apakah Anda yakin ingin mencabut sesi untuk ${userName} (${deviceInfo})?\n\nPerangkat tersebut akan segera diputus dari sistem.`,
            isDanger: true,
            confirmText: 'Cabut Sesi',
            cancelText: 'Batal'
        };

        let confirmSelf = false;

        if (isCurrent || sessionId === this.currentSessionId) {
            confirmOptions = {
                title: 'Peringatan: Sesi Aktif Anda Sendiri',
                message: 'Sesi ini adalah sesi yang sedang Anda gunakan saat ini di perangkat ini.\n\nJika dicabut, Anda akan otomatis keluar (logout) dari sistem. Lanjutkan?',
                isDanger: true,
                confirmText: 'Keluar & Cabut Sesi',
                cancelText: 'Batal'
            };
            confirmSelf = true;
        }

        const confirmed = typeof window.modalConfirm === 'function'
            ? await window.modalConfirm(confirmOptions)
            : confirm(confirmOptions.message);

        if (!confirmed) {
            return;
        }

        try {
            const response = await fetch(`/admin/sessions/${sessionId}`, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken
                },
                body: JSON.stringify({ confirm_self: confirmSelf })
            });

            const data = await response.json();

            if (response.ok && data.success) {
                if (data.redirect) {
                    window.location.href = data.redirect;
                    return;
                }
                if (typeof window.showToast === 'function') {
                    window.showToast(data.message || 'Sesi berhasil dicabut.', 'success');
                }
                setTimeout(() => window.location.reload(), 600);
            } else {
                const errorMsg = data.message || 'Gagal mencabut sesi.';
                if (typeof window.modalAlert === 'function') {
                    await window.modalAlert({ title: 'Pemberitahuan', message: errorMsg, type: 'warning' });
                } else {
                    alert(errorMsg);
                }
            }
        } catch (err) {
            console.error(err);
            if (typeof window.showToast === 'function') {
                window.showToast('Terjadi kesalahan jaringan.', 'error');
            }
        }
    },

    /**
     * Cabut kumpulan sesi (Bulk Revoke) dengan pop-up konfirmasi dan proteksi sesi sendiri.
     */
    async revokeBatch(sessionIds = []) {
        if (!sessionIds.length) {
            if (typeof window.showToast === 'function') {
                window.showToast('Pilih minimal satu sesi untuk dicabut.', 'warning');
            }
            return;
        }

        const includesCurrent = sessionIds.includes(this.currentSessionId);
        let note = '';
        if (includesCurrent) {
            note = '\n\nCatatan: Sesi aktif Anda saat ini akan otomatis dilewati demi keamanan.';
        }

        const confirmed = typeof window.modalConfirm === 'function'
            ? await window.modalConfirm({
                title: 'Konfirmasi Cabut Banyak Sesi',
                message: `Apakah Anda yakin ingin mencabut ${sessionIds.length} sesi terpilih?${note}`,
                isDanger: true,
                confirmText: `Cabut ${sessionIds.length} Sesi`,
                cancelText: 'Batal'
            })
            : confirm(`Cabut ${sessionIds.length} sesi?`);

        if (!confirmed) {
            return;
        }

        try {
            const response = await fetch('/admin/sessions', {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken
                },
                body: JSON.stringify({ session_ids: sessionIds })
            });

            const data = await response.json();

            if (response.ok && data.success) {
                if (data.redirect) {
                    window.location.href = data.redirect;
                    return;
                }
                if (typeof window.showToast === 'function') {
                    window.showToast(data.message || 'Sesi terpilih berhasil dicabut.', 'success');
                }
                setTimeout(() => window.location.reload(), 600);
            } else {
                const errorMsg = data.message || 'Gagal mencabut sesi terpilih.';
                if (typeof window.modalAlert === 'function') {
                    await window.modalAlert({ title: 'Pemberitahuan', message: errorMsg, type: 'warning' });
                } else {
                    alert(errorMsg);
                }
            }
        } catch (err) {
            console.error(err);
            if (typeof window.showToast === 'function') {
                window.showToast('Terjadi kesalahan jaringan.', 'error');
            }
        }
    }
};
</script>
@endpush
@endsection
