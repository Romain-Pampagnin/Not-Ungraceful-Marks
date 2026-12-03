<!DOCTYPE html>
<html lang="fr">
<body style="margin:0;padding:24px;background:#f5f6f8;font-family:Arial,Helvetica,sans-serif;color:#1f2328">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;margin:0 auto;background:#ffffff;border-radius:10px;overflow:hidden">
    <tr><td style="background:#1e2a3f;color:#ffffff;padding:20px 24px;font-size:20px;font-weight:bold;border-bottom:4px solid #f14e28">Notes pas disgracieuses</td></tr>
    <tr><td style="padding:24px;font-size:15px;line-height:1.5">
        <p style="margin:0 0 12px">Bonjour,</p>
        <p style="margin:0 0 12px">{{ count($notes) === 1 ? 'Une nouvelle note vient' : 'De nouvelles notes viennent' }} d'être publiée{{ count($notes) === 1 ? '' : 's' }} pour la promo :</p>
        <ul style="margin:0 0 20px;padding-left:20px">
            @foreach ($notes as $note)
                <li style="margin:0 0 4px">{{ $note }}</li>
            @endforeach
        </ul>
        <p style="margin:0 0 24px"><a href="{{ $url }}" style="display:inline-block;background:#1e2a3f;color:#ffffff;text-decoration:none;font-weight:bold;padding:12px 22px;border-radius:999px">Voir mon relevé</a></p>
        <p style="margin:0;font-size:13px;color:#5f6570">Vous recevez ce message car vous avez activé les alertes dans l'onglet « Mon relevé ». Décochez la case pour ne plus les recevoir.</p>
    </td></tr>
</table>
</body>
</html>
