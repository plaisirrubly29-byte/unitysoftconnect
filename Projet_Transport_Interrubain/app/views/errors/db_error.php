<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Erreur système</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
            margin: 0;
        }
        .error-box {
            background: white;
            padding: 30px;
            border-radius: 8px;
            max-width: 420px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .error-box h1 {
            color: #e74c3c;
            margin-bottom: 10px;
        }
        .error-box p {
            color: #555;
            margin-bottom: 20px;
        }
        .error-box a {
            text-decoration: none;
            background: #3498db;
            color: white;
            padding: 10px 16px;
            border-radius: 5px;
            font-size: 14px;
        }
    </style>
</head>
<body>

<div class="error-box">
    <h1>⚠️ Erreur système</h1>
    <p><?= htmlspecialchars($errorMessage) ?></p>
    <a href="javascript:location.reload()">Réessayer</a>
</div>

</body>
</html>