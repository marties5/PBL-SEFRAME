@extends('layouts.app')
@section('title', 'Session Management - Super Admin')

@section('content')
<div class="space-y-8">
    <div class="border border-black bg-white p-6 sm:p-8">
        <div class="flex items-center gap-2 mb-2">
            <x-badge variant="mint">SESSION</x-badge>
            <span class="font-mono text-xs text-neutral-500 uppercase tracking-wider">SYSTEM ADMINISTRATION</span>
        </div>
        <h1 class="text-3xl text-black tracking-tight">
            <span class="font-sans font-light">Session</span>
            <span class="font-serif italic font-normal ml-1">Management.</span>
        </h1>
        <p class="font-sans font-light text-neutral-600 text-sm mt-1">
            Pantau sesi aktif pengguna, kelola akses perangkat, dan jaga keamanan sistem.
        </p>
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

        // Validasi jika sesi yang akan dicabut adalah sesi aktif Super Admin saat ini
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
