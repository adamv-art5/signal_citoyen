<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Changement de statut</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #1f2937; line-height: 1.5;">
    <p>Bonjour {{ $signalement->user->name }},</p>

    <p>
        Le statut de votre signalement
        <strong>#{{ $signalement->id }} — {{ $signalement->titre }}</strong>
        a changé.
    </p>

    <ul>
        <li>Ancien statut : <strong>{{ $ancienLibelle }}</strong></li>
        <li>Nouveau statut : <strong>{{ $nouveauLibelle }}</strong></li>
    </ul>

    <p>
        <a href="{{ $url }}">Consulter mon signalement</a>
    </p>

    <p>Cordialement,<br>{{ config('app.name') }}</p>
</body>
</html>
