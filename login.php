<?php
session_start();
require_once __DIR__ . DIRECTORY_SEPARATOR . 'conexion.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = $_POST['nombre'] ?? '';
    $codigosharp = $_POST['codigosharp'] ?? '';

    if (!empty($nombre) && !empty($codigosharp)) {
        $stmt = $pdo->prepare("SELECT * FROM personal WHERE persona = ? AND codsharp = ?");
        $stmt->execute([$nombre, $codigosharp]);
        $user = $stmt->fetch();

        if ($user) {
            $_SESSION['user_id'] = $user['codsharp'];
            $_SESSION['username'] = $user['persona'];
            header("Location: Herramienta.php");
            exit();
        } else {
            $error = "Nombre o código Sharp incorrectos";
        }
    } else {
        $error = "Por favor, ingrese nombre y código Sharp";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <title>Inicio de Sesión - Gestión de Herramientas</title>
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center mt-5">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-body">
                        <h2 class="card-title text-center mb-4">Inicio de Sesión</h2>
                        <?php if ($error): ?>
                            <div class="alert alert-danger" role="alert">
                                <?php echo $error; ?>
                            </div>
                        <?php endif; ?>
                        <form id="loginForm" method="POST">
                            <div class="mb-3">
                                <label for="nombre" class="form-label">Nombre:</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" required>
                            </div>
                            <div class="mb-3">
                                <label for="codigosharp" class="form-label">Código Sharp:</label>
                                <input type="text" class="form-control" id="codigosharp" name="codigosharp" required>
                            </div>
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">Iniciar Sesión</button>
                                <a href="registro_personal.php" class="btn btn-outline-secondary">Registrarse</a>
                            </div>
                        </form>
                        <hr class="my-4">
                        <div class="text-center">
                            <p>O inicia sesión con tu huella dactilar:</p>
                            <div class="d-grid gap-2">
                                <button id="fingerprintButton" class="btn btn-secondary">
                                    <i class="bi bi-fingerprint"></i> Usar Huella Dactilar
                                </button>
                                <a href="registro_huella.php" class="btn btn-outline-secondary">Registrar Huella</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Agregamos el JS de Bootstrap y el ícono de huella dactilar -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#fingerprintButton').click(function(e) {
                e.preventDefault();
                $.ajax({
                    url: 'autenticar_huella.php',
                    method: 'POST',
                    success: function(response) {
                        if (response.success) {
                            window.location.href = 'Herramienta.php';
                        } else {
                            alert('Autenticación fallida: ' + response.message);
                        }
                    },
                    error: function() {
                        alert('Error al intentar autenticar con huella dactilar.');
                    }
                });
            });
        });
    </script>
</body>
</html>