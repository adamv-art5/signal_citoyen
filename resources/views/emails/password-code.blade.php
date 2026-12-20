<!DOCTYPE html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Votre code de vérification</title></head>
<body style="margin:0;padding:0;background:#f6f1e6;font-family:Arial,Helvetica,sans-serif;color:#10262b;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6f1e6;padding:32px 12px;">
    <tr><td align="center">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:20px;overflow:hidden;border:1px solid #e6dfcc;">
        <tr><td style="background:#0b3b43;padding:26px 32px;color:#ffffff;font-size:20px;font-weight:bold;">
          Signal<span style="color:#f0b95a;">Citoyen</span>
        </td></tr>
        <tr><td style="padding:34px 32px 8px;">
          <h1 style="margin:0 0 12px;font-size:22px;color:#072a30;">Bonjour {{ $nom }},</h1>
          <p style="margin:0;font-size:16px;line-height:1.6;color:#53686d;">
            Vous avez demandé à réinitialiser votre mot de passe. Saisissez ce code sur le site pour continuer :
          </p>
        </td></tr>
        <tr><td align="center" style="padding:20px 32px;">
          <div style="display:inline-block;background:#eef8f9;border:2px dashed #1a7f8e;border-radius:16px;padding:18px 28px;font-size:38px;letter-spacing:10px;font-weight:bold;color:#0b3b43;font-family:'Courier New',monospace;">{{ $code }}</div>
        </td></tr>
        <tr><td style="padding:0 32px 30px;">
          <p style="margin:0 0 10px;font-size:15px;line-height:1.6;color:#53686d;">
            Ce code est valable <strong>{{ $minutes }} minutes</strong> et ne fonctionne qu'une seule fois.
          </p>
          <p style="margin:0;font-size:14px;line-height:1.6;color:#8a9a9d;">
            Vous n'êtes pas à l'origine de cette demande ? Ignorez simplement ce message : votre mot de passe ne sera pas modifié.
            Ne communiquez jamais ce code à personne.
          </p>
        </td></tr>
      </table>
      <p style="font-size:12px;color:#8a9a9d;margin:18px 0 0;">© {{ date('Y') }} SignalCitoyen</p>
    </td></tr>
  </table>
</body>
</html>
