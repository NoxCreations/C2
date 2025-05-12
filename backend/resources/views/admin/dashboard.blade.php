<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="shortcut icon" href="./images/favicon.png" type="image/x-icon">

    <style>
        /* Estilos generales (adaptados del login) */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: black;
            margin: 0;
            padding: 0;
            color: #dcdcdc;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .container {
            text-align: center;
            background-color: #5c2c5f;
            padding: 40px 30px;
            border-radius: 15px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
            max-width: 400px;
            width: 100%;
        }

        h2 {
            font-size: 2rem;
            margin-bottom: 15px;
            font-weight: 700;
            color: #dcdcdc;
        }

        .card {
            background: #3c1f3f;
            padding: 20px;
            border-radius: 10px;
            margin: 10px 0;
        }

        .card a {
            text-decoration: none;
            color: #c2ffc2;
            font-weight: bold;
            font-size: 1.2rem;
        }

        button {
            margin-top: 15px;
            padding: 12px 20px;
            background-color: #4a7c59;
            color: #210e22;
            font-size: 1rem;
            font-weight: bold;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        button:hover {
            background-color: #331734;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Dashboard d'administrador</h2>

        <div class="card">
            <a href="/telescope">📊 Accedir a Telescope</a>
        </div>
        <div class="card">
            <a href="/">🏡 Tornar a la home</a>
        </div>

        <form method="GET" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit">Cerrar Sesión</button>
        </form>
    </div>
</body>
</html>
