<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Carnet UNEFA - Error</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f1f5f9;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .card {
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 10px 40px rgba(10, 36, 99, 0.15);
            max-width: 400px;
            width: 100%;
            padding: 40px 24px;
            text-align: center;
            border: 2px solid #dc2626;
        }
        .icon {
            font-size: 48px;
            margin-bottom: 16px;
        }
        h1 {
            color: #dc2626;
            font-size: 20px;
            font-weight: 900;
            margin-bottom: 8px;
        }
        p {
            color: #64748b;
            font-size: 13px;
            font-weight: 700;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon">✕</div>
        <h1>Carnet no válido</h1>
        <p>{{ $message ?? 'El código QR escaneado no corresponde a un carnet UNEFA válido.' }}</p>
    </div>
</body>
</html>