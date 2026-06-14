<!DOCTYPE html>
<html lang="PT-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" type="text/css" href="../public/css/style.css">
    <style>
    .navbar-rede {
        background-color: #f8f9fa;
        border-bottom: 1px solid #dee2e6;
        padding: 15px 0;
    }

    .navbar-container {
        max-width: 650px;
        margin: 0 auto;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .navbar-logo {
        font-weight: bold;
        font-size: 20px;
        color: #212529;
        text-decoration: none;
    }

    .navbar-links {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .navbar-link {
        color: #212529;
        text-decoration: none;
        border: 1px solid #ced4da;
        padding: 6px 12px;
        border-radius: 10px;
        background-color: white;
        font-size: 14px;
    }

    .navbar-link:hover {
        background-color: #e9ecef;
        color: #212529;
    }

    .navbar-search {
        font-size: 16px;
    }
    </style>
    <title>Navbar</title>
</head>
<body>
    <nav class="navbar-rede">
    <div class="navbar-container">

        <a href="../feed/feed.php" class="navbar-logo">
            Rede Social
        </a>

        <div class="navbar-links">
            <a href="../feed/feed.php" class="navbar-link">
                Home
            </a>

            <a href="../auth/perfil.php" class="navbar-link">
                Perfil
            </a>

            <a href="../search/busca.php" class="navbar-link navbar-search">
                🔍
            </a>

            <a href="../auth/logout.php" class="navbar-link">
                Sair
            </a>
        </div>
        

    </div>
</nav>
    
</body>
</html>