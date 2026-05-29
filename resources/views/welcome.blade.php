<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>EzSupport — Support Ticket System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #e2e8f0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .container {
            text-align: center;
            padding: 2rem;
            max-width: 640px;
        }
        h1 {
            font-size: 3rem;
            font-weight: 700;
            color: #f8fafc;
            margin-bottom: 0.75rem;
        }
        .subtitle {
            font-size: 1.125rem;
            color: #94a3b8;
            margin-bottom: 2.5rem;
            line-height: 1.6;
        }
        .cards {
            display: flex;
            gap: 1.25rem;
            justify-content: center;
            flex-wrap: wrap;
        }
        .card {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 0.75rem;
            padding: 2rem 2.5rem;
            text-decoration: none;
            color: #e2e8f0;
            transition: all 0.2s ease;
            min-width: 240px;
        }
        .card:hover {
            background: rgba(255,255,255,0.1);
            border-color: rgba(255,255,255,0.2);
            transform: translateY(-2px);
        }
        .card-icon {
            font-size: 2rem;
            margin-bottom: 0.75rem;
        }
        .card h2 {
            font-size: 1.25rem;
            font-weight: 600;
            color: #f8fafc;
            margin-bottom: 0.5rem;
        }
        .card p {
            font-size: 0.875rem;
            color: #94a3b8;
        }
        .footer {
            margin-top: 3rem;
            font-size: 0.75rem;
            color: #475569;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>EzSupport</h1>
        <p class="subtitle">
            A simple, role-based support ticket system.<br>
            Staff manage tickets by department. Customers track their requests.
        </p>
        <div class="cards">
            <a href="/support" class="card">
                <div class="card-icon">&#x1F464;</div>
                <h2>Staff Panel</h2>
                <p>Manage tickets, departments &amp; users</p>
            </a>
            <a href="/ticket" class="card">
                <div class="card-icon">&#x1F3AB;</div>
                <h2>Ticket Portal</h2>
                <p>Create &amp; track your support tickets</p>
            </a>
        </div>
        <p class="footer">Laravel 13 &bull; Filament v5 &bull; Spatie Permissions</p>
    </div>
</body>
</html>
