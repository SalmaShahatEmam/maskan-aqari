<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>دعوة للانضمام إلى فريق العمل</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f4f6f8; margin: 0; padding: 24px; color: #1f2937;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.06);">
        <tr>
            <td style="background-color: #1d4ed8; color: #ffffff; padding: 20px 24px; text-align: right;">
                <h2 style="margin: 0; font-size: 20px;">دعوة للانضمام إلى {{ $companyName }}</h2>
                <p style="margin: 6px 0 0; font-size: 13px; opacity: 0.9;">بيانات حسابك للدخول إلى المنصة</p>
            </td>
        </tr>
        <tr>
            <td style="padding: 24px; text-align: right;">
                <p style="margin: 0 0 12px; font-size: 15px;">مرحباً <strong>{{ $name }}</strong>،</p>
                <p style="margin: 0 0 20px; font-size: 14px; line-height: 1.7;">
                    تمت إضافتك إلى فريق عمل شركة <strong>{{ $companyName }}</strong> بصلاحية <strong>{{ $roleName }}</strong>.
                </p>

                <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 16px;">
                    <tr>
                        <td style="padding: 6px 0; font-size: 14px;"><strong>البريد الإلكتروني:</strong> {{ $email }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; font-size: 14px;"><strong>رقم الهاتف:</strong> {{ $phone }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; font-size: 14px;"><strong>كلمة المرور:</strong> <code style="background: #ffffff; padding: 2px 8px; border-radius: 4px; font-size: 14px;">{{ $plainPassword }}</code></td>
                    </tr>
                </table>

                <p style="margin: 20px 0 0; font-size: 13px; color: #6b7280; line-height: 1.6;">
                    يرجى الاحتفاظ بهذه البيانات في مكان آمن وتغيير كلمة المرور بعد أول تسجيل دخول.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
