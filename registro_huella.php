<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'conexion.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'zkteco-sdk-php-master' . DIRECTORY_SEPARATOR . 'zklib' . DIRECTORY_SEPARATOR . 'zklib.php';

$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $codsharp = $_POST['codsharp'] ?? '';

    if (!empty($codsharp)) {
        // Inicializar la conexión con el dispositivo ZKTeco
        $zk = new ZKLib("192.168.1.201", 4370);
        $ret = $zk->connect();
        
        if ($ret) {
            // Verificar si el usuario existe en la base de datos
            $stmt = $pdo->prepare("SELECT * FROM personal WHERE codsharp = ?");
            $stmt->execute([$codsharp]);
            $user = $stmt->fetch();

            if ($user) {
                // Iniciar el proceso de registro de huella
                $zk->disableDevice();
                $enrollResult = $zk->enrollUser($codsharp);
                $zk->enableDevice();

                if ($enrollResult) {
                    $mensaje = "Huella registrada con éxito para el usuario " . $user['persona'];
                } else {
                    $mensaje = "Error al registrar la huella. Por favor, inténtelo de nuevo.";
                }
            } else {
                $mensaje = "No se encontró un usuario con ese código Sharp.";
            }
            
            $zk->disconnect();
        } else {
            $mensaje = "No se pudo conectar con el dispositivo ZKTeco.";
        }
    } else {
        $mensaje = "Por favor, ingrese el código Sharp.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Huella Dactilar - Gestión de Herramientas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center mt-5">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-body">
                        <h2 class="card-title text-center mb-4">Registro de Huella Dactilar</h2>
                        <?php if ($mensaje): ?>
                            <div class="alert alert-info" role="alert">
                                <?php echo $mensaje; ?>
                            </div>
                        <?php endif; ?>
                        <form method="POST">
                            <div class="mb-3">
                                <label for="codsharp" class="form-label">Código Sharp:</label>
                                <input type="number" class="form-control" id="codsharp" name="codsharp" required>
                            </div>
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">Registrar Huella</button>
                                <a href="login.php" class="btn btn-outline-secondary">Volver al Inicio de Sesión</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>