<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"></head>
<body style="font-family: Inter, Arial, sans-serif; background:#EDF2F7; color:#111827; padding:24px;">
    <div style="max-width:520px; margin:0 auto; background:#FFFFFF; border:2px solid #171F4D; border-radius:16px; overflow:hidden;">
        <div style="background:#171F4D; color:#FFFFFF; padding:20px 24px;">
            <div style="font-size:11px; letter-spacing:2px; color:#38BDF8; font-weight:700;">MONSI LAB SKRIPSI</div>
            <h1 style="margin:6px 0 0; font-size:20px;">Pendaftaran Anda Disetujui</h1>
        </div>
        <div style="padding:24px; font-size:14px; line-height:1.6;">
            <p style="margin:0 0 12px;">Halo <strong>{{ $student->user->name }}</strong> ({{ $student->nim }}),</p>
            <p style="margin:0 0 16px;">Pengajuan pendaftaran Anda telah disetujui oleh <strong>{{ $approverName }}</strong>. Masukkan kode verifikasi 6 digit berikut untuk mengaktifkan akun portal dan akses Wi-Fi lab:</p>
            <div style="background:#DCEBFA; border:2px solid #171F4D; border-radius:12px; padding:16px; text-align:center; margin:16px 0;">
                <div style="font-family: monospace; font-size:32px; font-weight:800; letter-spacing:8px; color:#111827;">{{ $code }}</div>
                <div style="font-size:12px; color:#171F4D; margin-top:6px;">Kode berlaku 24 jam dan hanya untuk satu kali aktivasi.</div>
            </div>
            <p style="margin:16px 0;">
                <a href="{{ $verifyUrl }}" style="display:inline-block; background:#38BDF8; color:#111827; border:2px solid #171F4D; border-radius:8px; padding:10px 18px; font-weight:700; text-decoration:none;">Buka Halaman Aktivasi</a>
            </p>
            <p style="margin:16px 0 0; font-size:12px; color:#4B5563;">Jangan bagikan kode ini kepada siapa pun. Jika Anda tidak merasa mendaftar di MonSI, abaikan email ini.</p>
        </div>
    </div>
</body>
</html>
