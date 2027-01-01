<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"></head>
<body style="font-family: Inter, Arial, sans-serif; background:#F7F7F8; color:#1A1A1D; padding:24px;">
    <div style="max-width:520px; margin:0 auto; background:#FFFFFF; border:2px solid #171F4D; border-radius:16px; overflow:hidden;">
        <div style="background:#171F4D; color:#FFFFFF; padding:20px 24px;">
            <div style="font-size:11px; letter-spacing:2px; color:#FDA4AF; font-weight:700;">MONSI LAB SKRIPSI</div>
            <h1 style="margin:6px 0 0; font-size:20px;">Pendaftaran Akun Ditolak</h1>
        </div>
        <div style="padding:24px; font-size:14px; line-height:1.6;">
            <p style="margin:0 0 12px;">Halo <strong>{{ $student->user->name }}</strong> ({{ $student->nim }}),</p>
            <p style="margin:0 0 14px;">Mohon maaf, pendaftaran akun MonSI Anda belum dapat disetujui oleh <strong>{{ $reviewerName }}</strong>.</p>
            <div style="background:#FEE2E2; border:2px solid #DC2626; border-radius:12px; padding:14px 16px; margin:14px 0;">
                <div style="font-size:12px; font-weight:700; color:#DC2626; margin-bottom:4px;">Alasan Penolakan:</div>
                <div style="font-size:14px; color:#1A1A1D;">{{ $reason }}</div>
            </div>
            <p style="margin:14px 0 0; font-size:13px; color:#71717A;">Silakan perbaiki data sesuai catatan di atas, lalu lakukan pendaftaran ulang di portal MonSI atau hubungi dosen pembimbing Anda.</p>
        </div>
    </div>
</body>
</html>
