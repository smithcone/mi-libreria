<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Código de Acceso - MIS Library</title>
    <style>
        /* Importar fuente moderna tipo Inter/Segoe UI */
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap');

        body {
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #020617; /* Fondo ultra oscuro */
            color: #f8fafc;
            margin: 0;
            padding: 40px 20px;
            -webkit-font-smoothing: antialiased;
        }
        .container {
            max-width: 580px;
            margin: 0 auto;
            background-color: #0f172a; /* Slate 900 - Color del panel */
            border: 1px solid #1e293b;
            border-radius: 12px;
            padding: 40px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.5);
        }
        .header {
            text-align: center;
            margin-bottom: 35px;
            padding-bottom: 25px;
            border-bottom: 1px solid #1e293b;
        }
        .logo {
            height: 75px; /* Altura del logo, ajústala si lo ves muy grande o pequeño */
            width: auto;
            display: block;
            margin: 0 auto;
        }
        .title {
            color: #ffffff;
            font-size: 22px;
            font-weight: 600;
            margin-top: 0;
            margin-bottom: 16px;
            text-align: center;
        }
        .content p {
            color: #94a3b8; /* Texto gris claro para lectura suave */
            font-size: 15px;
            line-height: 1.6;
            margin-bottom: 20px;
            text-align: center;
        }
      .code-box {
            background-color: #020617;
            border: 1px solid #3b82f6;
            border-radius: 8px;
            padding: 20px 10px; /* Padding lateral reducido para móviles */
            text-align: center;
            margin: 35px 0;
            box-shadow: 0 0 20px rgba(59, 130, 246, 0.15);
            word-break: break-all; /* Evita que el texto rompa la caja */
        }
        .code {
            font-family: 'Courier New', Courier, monospace;
            font-size: 28px; /* Tamaño optimizado para pantallas pequeñas */
            font-weight: 700;
            color: #60a5fa;
            letter-spacing: 8px; /* Separación segura para móviles */
            margin: 0;
        }
        .warning-box {
            background-color: rgba(239, 68, 68, 0.1);
            border-radius: 6px;
            padding: 12px;
            text-align: center;
            margin-bottom: 30px;
        }
        .warning-text {
            color: #fca5a5;
            font-size: 13px;
            margin: 0;
            font-weight: 600;
        }
        .footer {
            margin-top: 40px;
            padding-top: 25px;
            border-top: 1px solid #1e293b;
            text-align: center;
        }
        .footer p {
            font-size: 12px;
            color: #64748b;
            margin: 5px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Encabezado con Logo en Imagen -->
        <div class="header">
            <img src="{{ $message->embed(public_path('images/logos/transparente-dark.png')) }}" alt="Logo MIS Library" class="logo">
        </div>
        
        <h2 class="title">Verificación de identidad</h2>
        
        <div class="content">
            <p>Hemos recibido una solicitud para acceder a la plataforma académica con tu cuenta institucional. Utiliza el siguiente código para completar tu inicio de sesión.</p>
        </div>
        
        <!-- Caja del Código OTP -->
        <div class="code-box">
            <div class="code">{{ $code }}</div>
        </div>
        
        <!-- Advertencia de seguridad -->
        <div class="warning-box">
            <p class="warning-text">Este código es confidencial y caducará en 5 minutos.</p>
        </div>
        
        <div class="content">
            <p style="font-size: 13px;">Si tú no solicitaste este acceso, por favor ignora este correo. Ninguna acción adicional es requerida.</p>
        </div>
        
        <!-- Pie de página -->
        <div class="footer">
            <p>&copy; {{ date('Y') }} MIS Library. Todos los derechos reservados.</p>
            <p>Plataforma Académica &bull; San Vicente de Cañete, Perú</p>
        </div>
    </div>
</body>
</html>