{{ strtoupper($appName) }}

Olá@if ($userName !== ''), {{ $userName }}@endif.

Recebemos uma solicitação para redefinir a sua senha de acesso.

Use o link abaixo para continuar. Na próxima tela você poderá informar a nova senha e confirmar novamente:
{{ $resetUrl }}

Este link expira em {{ $expireInMinutes }} minutos.

Se você não solicitou essa alteração, ignore este e-mail.
