@php $session = $enrollment->session; $course = $session->course; @endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Certificat {{ $certificate->number }}</title>
    <style>
        @page { margin: 28px; }
        body { font-family: "DejaVu Sans", sans-serif; color: #14181f; margin: 0; }
        .frame { border: 3px solid #14181f; padding: 48px 56px; height: 600px; position: relative; }
        .entity { font-size: 14px; letter-spacing: 3px; text-transform: uppercase; color: #555; }
        h1 { font-size: 40px; margin: 18px 0 6px; }
        .lead { font-size: 15px; color: #555; margin: 0; }
        .name { font-size: 30px; font-weight: bold; margin: 28px 0 8px; }
        .course { font-size: 20px; margin: 0; }
        .meta { position: absolute; left: 56px; bottom: 48px; font-size: 12px; color: #555; line-height: 1.6; }
        .qr { position: absolute; right: 56px; bottom: 40px; text-align: center; font-size: 10px; color: #555; }
        .qr img { width: 120px; height: 120px; display: block; margin-bottom: 4px; }
    </style>
</head>
<body>
    <div class="frame">
        <p class="entity">{{ $course->entity->name }}</p>
        <h1>Certificat de participation</h1>
        <p class="lead">Ce certificat atteste que</p>
        <p class="name">{{ $enrollment->participant->name }}</p>
        <p class="lead">a suivi la formation</p>
        <p class="course"><strong>{{ $course->title }}</strong>@if ($course->duration_label) ({{ $course->duration_label }})@endif</p>
        <div class="meta">
            Session du {{ $session->starts_at->copy()->setTimezone($session->timezone)->locale('fr')->translatedFormat('j F Y') }}@if ($session->trainer) · Formateur : {{ $session->trainer->name }}@endif<br>
            Certificat n° {{ $certificate->number }} · délivré le {{ $certificate->issued_at->format('d/m/Y') }}<br>
            Vérification : {{ $certificate->verificationUrl() }}
        </div>
        <div class="qr"><img src="{{ $qr }}" alt="">Scannez pour vérifier</div>
    </div>
</body>
</html>
