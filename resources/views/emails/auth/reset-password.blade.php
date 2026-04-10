<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redefinição de senha</title>
</head>

<body
    style="margin:0; padding:0; background-color:#f9fafb; font-family:'Poppins', 'Segoe UI', Arial, sans-serif; color:#1e2939;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0"
        style="background-color:#f9fafb; margin:0; padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;">
                    <tr>
                        <td style="padding-bottom:16px;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0"
                                style="border-collapse:separate;">
                                <tr>
                                    <td style="height:6px; background-color:#0d699a; border-top-left-radius:12px;"></td>
                                    <td
                                        style="width:78px; height:6px; background-color:#fa7d28; border-top-right-radius:12px;">
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td
                            style="background-color:#ffffff; border:1px solid #e2e8f0; border-radius:12px; padding:40px 36px; box-shadow:0 8px 24px rgba(30, 41, 57, 0.08);">
                            @php
                                $logoPath = public_path('aproms-logo.png');
                                $logoSrc = isset($message) && file_exists($logoPath)
                                    ? $message->embed($logoPath)
                                    : asset('aproms-logo.png');
                            @endphp

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0"
                                style="margin:0 0 24px;">
                                <tr>
                                    <td align="left">
                                        <img src="{{ $logoSrc }}" alt="{{ $appName }}"
                                            style="display:block; max-width:190px; width:100%; height:auto;">
                                    </td>
                                    <td align="right">
                                        <div
                                            style="display:inline-block; background-color:#fff2e8; color:#fa7d28; border:1px solid #ffd8bf; border-radius:999px; padding:9px 14px; font-size:12px; line-height:12px; font-weight:600;">
                                            Acesso seguro
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 12px; font-size:14px; line-height:22px; color:#4a5565;">
                                @if ($userName !== '')
                                    Olá, {{ $userName }}.
                                @else
                                    Olá.
                                @endif
                            </p>

                            <h1
                                style="margin:0 0 12px; font-size:32px; line-height:38px; font-weight:700; color:#1e2939;">
                                Redefina sua senha com segurança
                            </h1>

                            <div
                                style="width:64px; height:4px; background-color:#3c8caa; border-radius:999px; margin:0 0 22px;">
                            </div>

                            <p style="margin:0 0 14px; font-size:16px; line-height:27px; color:#4a5565;">
                                Recebemos uma solicitação para criar uma nova senha de acesso na plataforma
                                {{ $appName }}.
                            </p>

                            <p style="margin:0 0 28px; font-size:16px; line-height:27px; color:#4a5565;">
                                Para continuar, clique no botão abaixo. Na próxima tela você poderá informar a nova
                                senha e confirmar novamente.
                            </p>

                            <table role="presentation" cellspacing="0" cellpadding="0" style="margin:0 0 30px;">
                                <tr>
                                    <td align="center"
                                        style="border-radius:10px; background-color:#0d699a; box-shadow:0 4px 14px rgba(13, 105, 154, 0.22);">
                                        <a href="{{ $resetUrl }}"
                                            style="display:inline-block; padding:16px 28px; color:#ffffff; text-decoration:none; font-size:15px; font-weight:700;">
                                            Redefinir senha
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <div
                                style="background-color:#f3f4f6; border:1px solid #e2e8f0; border-radius:12px; padding:20px; margin-bottom:26px;">
                                <p
                                    style="margin:0 0 8px; font-size:14px; line-height:22px; color:#1e2939; font-weight:700;">
                                    Informações importantes
                                </p>
                                <p style="margin:0 0 6px; font-size:14px; line-height:22px; color:#4a5565;">
                                    Este link expira em {{ $expireInMinutes }} minutos.
                                </p>
                                <p style="margin:0; font-size:14px; line-height:22px; color:#4a5565;">
                                    Se você não solicitou essa alteração, pode ignorar este e-mail com segurança.
                                </p>
                            </div>

                            <p style="margin:0 0 10px; font-size:13px; line-height:21px; color:#707070;">
                                Se o botão não funcionar, copie e cole este link no navegador:
                            </p>
                            <p style="margin:0; word-break:break-all; font-size:13px; line-height:21px; color:#0d699a;">
                                <a href="{{ $resetUrl }}"
                                    style="color:#0d699a; text-decoration:none;">{{ $resetUrl }}</a>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td
                            style="padding:18px 10px 0; text-align:center; font-size:12px; line-height:20px; color:#707070; font-family:'Poppins', 'Segoe UI', Arial, sans-serif;">
                            {{ $appName }}<br>
                            E-mail automático de segurança. Não é necessário responder.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>
