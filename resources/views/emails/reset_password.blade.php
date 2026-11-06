<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Reset Password - {{ config('app.name') }}</title>
</head>
<body style="margin:0; padding:0; background:#f1f5f9; font-family: 'Segoe UI', Arial, sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9; padding: 40px 0;">
    <tr>
      <td align="center">
        <table width="520" cellpadding="0" cellspacing="0" style="background:#ffffff; border-radius:16px; overflow:hidden; box-shadow: 0 4px 24px rgba(0,0,0,0.07); max-width:92%;">

          <!-- Header -->
          <tr>
            <td style="background: linear-gradient(135deg, #0f1b35, #1a56db); padding: 36px 40px; text-align:center;">
              <h1 style="margin:0; color:#ffffff; font-size:24px; font-weight:800; letter-spacing:-0.3px;">
                {{ config('app.name') }}
              </h1>
              <p style="margin:8px 0 0; color:rgba(255,255,255,0.85); font-size:14px;">
                Permintaan Reset Password
              </p>
            </td>
          </tr>

          <!-- Body -->
          <tr>
            <td style="padding: 36px 36px 28px;">
              <p style="margin:0 0 8px; color:#1e293b; font-size:16px; font-weight:700;">
                Halo, {{ $userName }} 👋
              </p>
              <p style="margin:0 0 24px; color:#64748b; font-size:14px; line-height:1.6;">
                Kami menerima permintaan untuk mereset password akun kamu. Gunakan kode verifikasi (OTP) berikut untuk melanjutkan proses di aplikasi:
              </p>

              <!-- OTP Code Display -->
              <table width="100%" cellpadding="0" cellspacing="0" style="margin: 20px 0 28px;">
                <tr>
                  <td align="center">
                    <div style="background:#f0f9ff; border: 2px dashed #0284c7; border-radius:14px; padding:22px 28px; text-align:center; display:inline-block; min-width:280px;">
                      <div style="font-size:12px; color:#0369a1; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; margin-bottom:8px;">
                        Kode OTP Verifikasi
                      </div>
                      <div style="font-size:36px; font-weight:900; letter-spacing:10px; color:#0c4a6e; font-family: 'Consolas', 'Courier New', Courier, monospace;">
                        {{ $otpCode }}
                      </div>
                      <div style="margin-top:10px; font-size:12px; color:#64748b;">
                        ⏱️ Berlaku selama <strong>15 menit</strong>
                      </div>
                    </div>
                  </td>
                </tr>
              </table>

              <!-- Warning -->
              <div style="background:#fffbeb; border:1px solid #fde68a; border-radius:10px; padding:12px 16px; margin-bottom:24px;">
                <p style="margin:0; color:#92400e; font-size:12px; line-height:1.5;">
                  ⚠️ Jangan berikan kode ini kepada siapa pun, termasuk pihak yang mengatasnamakan {{ config('app.name') }}.
                </p>
              </div>

              <!-- Web Link Fallback -->
              <div style="border-top: 1px solid #e2e8f0; padding-top: 20px; text-align:center;">
                <p style="margin:0 0 12px; color:#64748b; font-size:13px;">
                  Membuka di komputer atau browser web?
                </p>
                <a href="{{ $resetUrl }}"
                   style="display:inline-block; background: #0f1b35; color:#ffffff; text-decoration:none; font-size:13px; font-weight:600; padding:10px 24px; border-radius:8px;">
                  Reset Password di Web Browser
                </a>
              </div>

            </td>
          </tr>

          <!-- Footer -->
          <tr>
            <td style="background:#f8fafc; border-top:1px solid #e2e8f0; padding:20px 36px; text-align:center;">
              <p style="margin:0; color:#94a3b8; font-size:12px; line-height:1.5;">
                Jika kamu tidak pernah meminta reset password, silakan abaikan email ini.<br/>
                Email ini dikirim otomatis oleh sistem <strong>{{ config('app.name') }}</strong>.
              </p>
            </td>
          </tr>

        </table>
      </td>
    </tr>
  </table>
</body>
</html>