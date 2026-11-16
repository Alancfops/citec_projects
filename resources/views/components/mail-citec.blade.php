{{-- Moldura dos emails: simples, com estilo inline (programas de email ignoram CSS externo). --}}
<!doctype html>
<html lang="pt-BR">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:24px 12px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px;margin:0 auto;">
    <tr><td style="background:#1D4ED8;color:#ffffff;padding:18px 24px;border-radius:12px 12px 0 0;font-size:18px;font-weight:bold;">
      CITEC <span style="font-weight:normal;font-size:14px;opacity:.85;">· Gerenciador de Projetos</span>
    </td></tr>
    <tr><td style="background:#ffffff;padding:24px;border-radius:0 0 12px 12px;font-size:15px;line-height:1.5;">
      {{ $slot }}
    </td></tr>
    <tr><td style="padding:16px 8px;text-align:center;font-size:12px;color:#64748b;">
      Este email foi enviado automaticamente. Se você não esperava por ele, pode ignorar.
    </td></tr>
  </table>
</body>
</html>
