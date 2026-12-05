<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subjectLine }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 16px; line-height: 1.6; color: #333; margin: 0; padding: 20px; background-color: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 8px; padding: 30px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); }
        .header { text-align: center; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 1px solid #eee; }
        .logo { width: 75%; max-width: 300px; height: auto; }
        .content p { margin: 0 0 15px 0; }
        a { color: #2196F3; text-decoration: none; }
        .signature { margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee; }
        .signature p { margin: 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <img src="{{ $message->embed(public_path('images/logo-email.png')) }}" alt="Les Vélos d'Armor" class="logo">
        </div>

        <div class="content">
            @foreach (preg_split("/\n\s*\n/", trim($body)) as $paragraphe)
                <p>{!! nl2br(e($paragraphe)) !!}</p>
            @endforeach

            <p>
                Pour toute question : <a href="tel:+33636196175">06 36 19 61 75</a>
                ou <a href="mailto:contact@lesvelosdarmor.bzh">contact@lesvelosdarmor.bzh</a>.
            </p>
        </div>

        <div class="signature">
            <p>Bien cordialement,</p>
            <p><strong>Jonathan Marois</strong></p>
            <p>Les Vélos d'Armor, 23 avenue Châteaubriand, 22500 Paimpol</p>
        </div>
    </div>
</body>
</html>
