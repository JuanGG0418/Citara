<?php

session_start();
include('conexion.php');
if (isset($_SESSION["login"])) {
    header("Location: admin.php");
    exit;
}

$sql= "SELECT *
        FROM usuarios
        WHERE Activo = 'S'
        ORDER BY id";

$usuarios = $conexion->query("$sql");

if (isset($_POST['password'])) {
    $user = trim($_POST['user']);
    $password = $_POST['password'];

    // Se valida si los datos son correctos para todos los usuarios activos
    while($usuario = $usuarios->fetch_assoc()){
            if ($user == $usuario['user']) {
                if (password_verify($password, $usuario['password'])) {
                    //Aqui inicia sesion
                    $_SESSION["login"] = true;
                    $_SESSION["id"] = $usuario['id'];
                    $_SESSION["usuario"] = $usuario['user'];
                    header("Location: admin.php");
                    exit;
                    break;   
                }else{
                    $error = "Contraseña incorrecta."; 
                }
            }else{
                $error = "Usuario incorrecto.";
            }
    }


}
?>
<!DOCTYPE html>

<html class="light" lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>CocoMusa Admin | Login</title>
    <link rel="icon" href="/favicon.ico" type="image/x-icon">
    <!-- Material Symbols -->
    <link
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap"
        rel="stylesheet" />
    <!-- Google Fonts -->
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..900;1,400..900&amp;family=Inter:wght@300;400;500;600;700&amp;display=swap"
        rel="stylesheet" />
    <link
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap"
        rel="stylesheet" />
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "surface-container": "#f1ede9",
                        "secondary": "#4c6454",
                        "on-primary-fixed": "#1d1638",
                        "on-tertiary-container": "#393121",
                        "background": "#fdf9f5",
                        "surface-container-highest": "#e5e2de",
                        "inverse-primary": "#cbc1ed",
                        "tertiary-container": "#a59883",
                        "primary-fixed-dim": "#cbc1ed",
                        "primary-fixed": "#e7deff",
                        "on-primary": "#ffffff",
                        "on-tertiary-fixed-variant": "#4f4634",
                        "secondary-fixed": "#cfe9d4",
                        "tertiary-fixed": "#efe1c9",
                        "surface-container-high": "#ebe7e4",
                        "on-surface": "#1c1c19",
                        "error-container": "#ffdad6",
                        "inverse-on-surface": "#f4f0ec",
                        "on-secondary": "#ffffff",
                        "surface-container-low": "#f7f3ef",
                        "on-secondary-fixed-variant": "#354c3d",
                        "on-error-container": "#93000a",
                        "surface-dim": "#ddd9d6",
                        "secondary-fixed-dim": "#b3cdb9",
                        "surface-bright": "#fdf9f5",
                        "on-surface-variant": "#48454e",
                        "surface-tint": "#615980",
                        "error": "#ba1a1a",
                        "tertiary-fixed-dim": "#d3c5ae",
                        "tertiary": "#675d4a",
                        "inverse-surface": "#31302e",
                        "on-primary-container": "#332d50",
                        "on-tertiary": "#ffffff",
                        "on-secondary-fixed": "#092013",
                        "primary-container": "#9d94be",
                        "on-error": "#ffffff",
                        "primary": "#615980",
                        "surface-variant": "#e5e2de",
                        "on-background": "#1c1c19",
                        "on-primary-fixed-variant": "#494267",
                        "surface-container-lowest": "#ffffff",
                        "secondary-container": "#cce6d2",
                        "outline-variant": "#c9c5ce",
                        "surface": "#fdf9f5",
                        "on-secondary-container": "#506858",
                        "outline": "#79767e",
                        "on-tertiary-fixed": "#221b0c"
                    },
                    "borderRadius": {
                        "DEFAULT": "1rem",
                        "lg": "2rem",
                        "xl": "3rem",
                        "full": "9999px"
                    },
                    "spacing": {
                        "margin-desktop": "48px",
                        "container-max": "1280px",
                        "margin-mobile": "16px",
                        "unit": "8px",
                        "gutter": "24px"
                    },
                    "fontFamily": {
                        "headline-md": ["Playfair Display"],
                        "display-lg": ["Playfair Display"],
                        "display-lg-mobile": ["Playfair Display"],
                        "label-caps": ["Inter"],
                        "headline-sm": ["Playfair Display"],
                        "body-md": ["Inter"],
                        "body-lg": ["Inter"]
                    },
                    "fontSize": {
                        "headline-md": ["32px", {"lineHeight": "1.3", "fontWeight": "600"}],
                        "display-lg": ["48px", {"lineHeight": "1.1", "letterSpacing": "-0.02em", "fontWeight": "700"}],
                        "display-lg-mobile": ["32px", {"lineHeight": "1.2", "fontWeight": "700"}],
                        "label-caps": ["12px", {"lineHeight": "1", "letterSpacing": "0.1em", "fontWeight": "600"}],
                        "headline-sm": ["24px", {"lineHeight": "1.4", "fontWeight": "600"}],
                        "body-md": ["16px", {"lineHeight": "1.6", "fontWeight": "400"}],
                        "body-lg": ["18px", {"lineHeight": "1.6", "fontWeight": "400"}]
                    }
                },
            },
        }
    </script>
    <style>
        body {
            background-color: #fdf9f5;
            overflow-x: hidden;
            font-family: 'Inter', sans-serif;
        }

        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 300, 'GRAD' 0, 'opsz' 24;
            vertical-align: middle;
        }

        .ambient-glow {
            filter: blur(80px);
            opacity: 0.4;
            z-index: 0;
            pointer-events: none;
        }

        .login-card {
            box-shadow: 0 4px 12px rgba(97, 89, 128, 0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .login-card:focus-within {
            box-shadow: 0 8px 24px rgba(97, 89, 128, 0.08);
        }

        .input-group:focus-within label {
            color: #615980;
        }

        /* Spring Animation for entry */
        @keyframes springIn {
            0% {
                transform: translateY(20px);
                opacity: 0;
            }

            100% {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .animate-spring {
            animation: springIn 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
        }
    </style>
</head>

<body class="min-h-screen flex items-center justify-center p-gutter relative">
    <!-- Atmospheric Background Elements -->
    <div class="absolute top-0 left-0 w-full h-full overflow-hidden pointer-events-none">
        <div class="absolute top-[-10%] right-[-5%] w-[40%] h-[40%] rounded-full bg-primary-fixed-dim ambient-glow">
        </div>
        <div class="absolute bottom-[-5%] left-[-10%] w-[50%] h-[50%] rounded-full bg-secondary-fixed ambient-glow">
        </div>
        <div class="absolute top-[20%] left-[15%] w-[30%] h-[30%] rounded-full bg-tertiary-fixed ambient-glow"></div>
    </div>
    <!-- Main Content Container -->
    <main class="w-full max-w-md relative z-10 animate-spring">
        <!-- Header / Identity -->
        <header class="text-center mb-12">
            <h1 class="font-display-lg text-display-lg text-primary tracking-tight mb-2">CocoMusa</h1>
            <p class="font-label-caps text-label-caps text-on-surface-variant uppercase tracking-widest opacity-60">
                Admin Portal</p>
        </header>
        <!-- Login Form Card -->
        <section class="bg-surface-container-lowest p-10 rounded-lg login-card border border-surface-variant/20">
            <form action="" class="space-y-8" method="POST">

                <?php if ($error != "") { ?>

                    <div class="bg-red-900/30 border border-red-700 rounded-lg p-3 text-red-200 text-center">

                        <?php echo $error; ?>

                    </div>

                <?php } ?>
                <!-- Email Field -->
                <div class="input-group">
                    <label class="block font-label-caps text-label-caps text-on-surface-variant mb-3 px-2"
                        for="user">Usuario</label>
                    <div class="relative">
                        <span
                            class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline">person</span>
                        <input
                            class="w-full pl-12 pr-4 py-4 bg-surface-container-low border-none rounded-DEFAULT text-body-md focus:ring-1 focus:ring-primary-container transition-all placeholder:text-outline-variant outline-none"
                            id="user" name="user" placeholder="admin@cocomusa.com" required="" type="text" />
                    </div>
                </div>
                <!-- Password Field -->
                <div class="input-group">
                    <label class="block font-label-caps text-label-caps text-on-surface-variant mb-3 px-2"
                        for="password">Contraseña</label>
                    <div class="relative">
                        <span
                            class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline">lock</span>
                        <input
                            class="w-full pl-12 pr-12 py-4 bg-surface-container-low border-none rounded-DEFAULT text-body-md focus:ring-1 focus:ring-primary-container transition-all placeholder:text-outline-variant outline-none"
                            id="password" name="password" placeholder="••••••••" required="" type="password" />
                        <button
                            class="absolute right-4 top-1/2 -translate-y-1/2 text-outline hover:text-primary transition-colors"
                            type="button">
                            <span class="material-symbols-outlined">visibility</span>
                        </button>
                    </div>
                </div>
                <!-- Submit Button -->
                <div class="pt-2">
                    <button
                        class="w-full bg-primary text-white font-body-md py-4 rounded-full shadow-lg hover:shadow-xl hover:bg-on-primary-fixed-variant transform hover:-translate-y-0.5 transition-all duration-300"
                        type="submit">
                        Iniciar Sesión
                    </button>
                </div>
            </form>
            <!-- Footer Links within Card -->
            <footer class="mt-8 text-center">

            </footer>
        </section>
        <!-- Secondary Navigation/Help -->
        <div class="mt-12 flex justify-between items-center px-4">
            <button
                class="flex items-center gap-2 text-on-surface-variant font-label-caps text-[11px] opacity-60 hover:opacity-100 transition-opacity">
                <span class="material-symbols-outlined text-[18px]">language</span>
                Español (ES)
            </button>
            <div class="flex gap-6">
                <a class="text-on-surface-variant font-label-caps text-[11px] opacity-60 hover:opacity-100 transition-opacity"
                    href="#">Soporte</a>
                <a class="text-on-surface-variant font-label-caps text-[11px] opacity-60 hover:opacity-100 transition-opacity"
                    href="#">Seguridad</a>
            </div>
        </div>
    </main>
    <!-- Visual Anchor - Decorative Image/Element -->
    <div class="fixed bottom-0 right-0 w-1/4 h-1/4 opacity-10 pointer-events-none hidden lg:block">
        <div class="w-full h-full relative">
            <div class="absolute inset-0 bg-primary/20 rounded-full blur-3xl"></div>
        </div>
    </div>
    <script>
        // Simple micro-interaction for password visibility toggle
        document.querySelector('button[type="button"]').addEventListener('click', function () {
            const input = document.getElementById('password');
            const icon = this.querySelector('.material-symbols-outlined');

            if (input.type === 'password') {
                input.type = 'text';
                icon.innerText = 'visibility_off';
            } else {
                input.type = 'password';
                icon.innerText = 'visibility';
            }
        });

        // Subtle parallax effect on background glow
        document.addEventListener('mousemove', (e) => {
            const glows = document.querySelectorAll('.ambient-glow');
            const x = (e.clientX / window.innerWidth) * 20;
            const y = (e.clientY / window.innerHeight) * 20;

            glows.forEach((glow, index) => {
                const speed = (index + 1) * 0.5;
                glow.style.transform = `translate(${x * speed}px, ${y * speed}px)`;
            });
        });
    </script>
</body>

</html>