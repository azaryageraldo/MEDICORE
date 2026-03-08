<!DOCTYPE html>
<html>

<head>
    <title>Kode Autentikasi MEDICORE</title>
</head>

<body
    style="font-family: 'Helvetica Neue', Arial, sans-serif; background-color: #f8fafc; margin: 0; padding: 40px 20px; text-align: center;">
    <div
        style="max-width: 500px; margin: 0 auto; background: #ffffff; padding: 40px 30px; border-radius: 16px; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05); text-align: center;">

        <!-- Logo Header -->
        <div style="margin-bottom: 30px;">
            <img src="{{ $message->embed(public_path('asset/logo.png')) }}" alt="MEDICORE"
                style="max-height: 75px; width: auto;">
        </div>

        <h2 style="color: #0f172a; margin-bottom: 16px; font-size: 24px; font-weight: 800;">Verifikasi Akun Anda</h2>

        <p style="color: #475569; font-size: 16px; line-height: 1.6; margin-bottom: 32px;">
            Halo! Terima kasih telah bergabung dengan MEDICORE. Silakan gunakan sandi sekali pakai (OTP) di bawah ini
            untuk mengaktifkan akun fasilitas Anda:
        </p>

        <div
            style="background: linear-gradient(145deg, #f0fdfa, #ccfbf1); border: 1px solid #99f6e4; padding: 24px; border-radius: 12px; margin-bottom: 32px;">
            <div
                style="letter-spacing: 12px; font-size: 36px; font-weight: 900; color: #0f766e; font-family: monospace;">
                {{ $otp }}</div>
        </div>

        <p style="color: #94a3b8; font-size: 13px; margin-bottom: 0; line-height: 1.5;">
            Kode OTP ini otomatis kedaluwarsa dalam waktu <strong>10 Menit</strong>.<br>Jika Anda merasa tidak pernah
            mendaftar di MEDICORE, silakan abaikan surel ini dengan aman.
        </p>

        <div
            style="margin-top: 40px; padding-top: 20px; border-top: 1px solid #f1f5f9; color: #cbd5e1; font-size: 12px;">
            &copy; {{ date('Y') }} MEDICORE Health Systems.<br>Hak cipta dilindungi undang-undang.
        </div>
    </div>
</body>

</html>
