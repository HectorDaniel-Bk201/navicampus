<?php
session_start();

if (isset($_SESSION['id_administrador'])) {
    header("Location: inicio.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NAVICAMPUS | Login</title>
    <style>
        :root{
            --azul-1:#07135f;
            --azul-2:#0c1f8f;
            --azul-3:#0f38c9;
            --azul-4:#0aa7ff;
            --azul-5:#00d4ff;
            --texto:#ffffff;
            --texto-sec:#b9c8ff;
            --borde:rgba(78, 155, 255, 0.30);
            --sombra:0 10px 35px rgba(0,0,0,.30);
        }

        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family:"Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
        }

        body{
            min-height:100vh;
            display:flex;
            align-items:center;
            justify-content:center;
            color:var(--texto);
            background:
                radial-gradient(circle at top left, rgba(18,66,255,.35), transparent 28%),
                radial-gradient(circle at right center, rgba(0,212,255,.18), transparent 25%),
                linear-gradient(135deg, #060b2f 0%, #07135f 35%, #0834a3 70%, #0598df 100%);
        }

        .login-box{
            width:min(420px, 92%);
            border:1px solid var(--borde);
            background:rgba(9, 22, 85, 0.78);
            backdrop-filter:blur(12px);
            border-radius:22px;
            padding:34px 28px;
            box-shadow:var(--sombra);
        }

        .logo{
            width:64px;
            height:64px;
            margin:0 auto 18px;
            border-radius:16px;
            background:linear-gradient(135deg, var(--azul-5), var(--azul-3));
            display:flex;
            align-items:center;
            justify-content:center;
            font-weight:800;
            font-size:22px;
            box-shadow:0 0 18px rgba(0,212,255,.35);
        }

        h1{
            text-align:center;
            margin-bottom:8px;
            font-size:30px;
        }

        .sub{
            text-align:center;
            color:var(--texto-sec);
            margin-bottom:26px;
            font-size:14px;
        }

        .campo{
            margin-bottom:16px;
        }

        .campo label{
            display:block;
            margin-bottom:7px;
            font-size:13px;
            color:var(--texto-sec);
        }

        .campo input{
            width:100%;
            padding:13px 14px;
            border-radius:12px;
            border:1px solid rgba(255,255,255,.12);
            outline:none;
            background:rgba(255,255,255,.07);
            color:#fff;
            font-size:14px;
        }

        .campo input::placeholder{
            color:#cdd8ff;
        }

        .btn{
            width:100%;
            padding:14px;
            border:none;
            border-radius:12px;
            cursor:pointer;
            color:#fff;
            font-weight:700;
            font-size:15px;
            background:linear-gradient(135deg, var(--azul-4), var(--azul-3));
        }

        .mensaje{
            margin-bottom:16px;
            padding:12px 14px;
            border-radius:12px;
            font-size:14px;
            background:rgba(255,77,109,.14);
            color:#ffb2bf;
            border:1px solid rgba(255,77,109,.25);
        }
    </style>
</head>
<body>
    <div class="login-box">
        <div class="logo">NC</div>
        <h1>NAVICAMPUS</h1>
        <div class="sub">Acceso al panel administrativo</div>

        <?php if (isset($_GET['error'])): ?>
            <div class="mensaje">
                <?php echo htmlspecialchars($_GET['error']); ?>
            </div>
        <?php endif; ?>

        <form action="validar_login.php" method="POST">
            <div class="campo">
                <label>Correo</label>
                <input type="email" name="correo" placeholder="admin@navicampus.com" required>
            </div>

            <div class="campo">
                <label>Contraseña</label>
                <input type="password" name="contrasena" placeholder="Ingresa tu contraseña" required>
            </div>

            <button type="submit" class="btn">Iniciar sesión</button>
        </form>
    </div>
</body>
</html>