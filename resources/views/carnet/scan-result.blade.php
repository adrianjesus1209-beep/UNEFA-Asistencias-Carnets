<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Carnet UNEFA - {{ $data['full_name'] }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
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
            max-width: 420px;
            width: 100%;
            overflow: hidden;
            border: 2px solid #0a2463;
        }
        .header {
            background: #0a2463;
            padding: 20px;
            text-align: center;
        }
        .header h1 {
            color: #f59e0b;
            font-size: 18px;
            font-weight: 900;
            letter-spacing: 1px;
        }
        .header p {
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            margin-top: 4px;
            opacity: 0.9;
        }
        .body {
            padding: 24px;
        }
        .role-badge {
            display: inline-block;
            background: #f59e0b;
            color: #0a2463;
            font-size: 12px;
            font-weight: 900;
            padding: 6px 16px;
            border-radius: 20px;
            margin-bottom: 16px;
        }
        .name {
            font-size: 22px;
            font-weight: 900;
            color: #0f172a;
            margin-bottom: 4px;
        }
        .cedula {
            font-size: 14px;
            font-weight: 700;
            color: #475569;
            margin-bottom: 20px;
        }
        .divider {
            height: 1px;
            background: #e2e8f0;
            margin: 16px 0;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            font-size: 13px;
        }
        .info-label {
            color: #64748b;
            font-weight: 700;
        }
        .info-value {
            color: #0f172a;
            font-weight: 900;
            text-align: right;
        }
        .footer {
            background: #f8fafc;
            padding: 16px;
            text-align: center;
            font-size: 10px;
            color: #94a3b8;
            font-weight: 700;
            border-top: 1px solid #e2e8f0;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="header">
            <h1>UNEFA</h1>
            <p>CARNET INSTITUCIONAL</p>
        </div>
        <div class="body">
            @if($data['active_role'])
                <div class="role-badge">{{ $data['active_role']['label'] }}</div>
            @endif

            <div class="name">{{ strtoupper($data['full_name']) }}</div>
            <div class="cedula">{{ $data['cedula'] }}</div>

            <div class="divider"></div>

            <div class="info-row">
                <span class="info-label">Rol principal</span>
                <span class="info-value">{{ $data['primary_role']['label'] ?? 'N/A' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Rol activo</span>
                <span class="info-value">{{ $data['active_role']['label'] ?? 'N/A' }}</span>
            </div>
            @if(!empty($data['roles']) && count($data['roles']) > 1)
                <div class="info-row">
                    <span class="info-label">Roles registrados</span>
                    <span class="info-value">
                        {{ implode(', ', array_column($data['roles'], 'label')) }}
                    </span>
                </div>
            @endif
            @if($data['issued_at'])
                <div class="info-row">
                    <span class="info-label">Emitido</span>
                    <span class="info-value">{{ \Carbon\Carbon::parse($data['issued_at'])->format('d/m/Y') }}</span>
                </div>
            @endif
        </div>
        <div class="footer">
            Verificado el {{ now()->format('d/m/Y H:i') }} · UNEFA
        </div>
    </div>
</body>
</html>