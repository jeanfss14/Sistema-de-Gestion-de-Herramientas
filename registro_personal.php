<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'conexion.php';

$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $pais = $_POST['pais'] ?? '';
    $operacion = $_POST['operacion'] ?? '';
    $codsharp = $_POST['codsharp'] ?? '';
    $persona = $_POST['persona'] ?? '';
    $area = $_POST['area'] ?? '';
    $equipo = $_POST['equipo'] ?? '';
    $puesto = $_POST['puesto'] ?? '';

    if (!empty($pais) && !empty($operacion) && !empty($codsharp) && !empty($persona) && !empty($area) && !empty($equipo) && !empty($puesto)) {
        $stmt = $pdo->prepare("INSERT INTO personal (pais, operacion, codsharp, persona, area, equipo, puesto) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$pais, $operacion, $codsharp, $persona, $area, $equipo, $puesto])) {
            $mensaje = "Personal registrado exitosamente.";
        } else {
            $mensaje = "Error al registrar el personal.";
        }
    } else {
        $mensaje = "Por favor, complete todos los campos.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Personal - Gestión de Herramientas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center mt-5">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-body">
                        <h2 class="card-title text-center mb-4">Registro de Personal</h2>
                        <?php if ($mensaje): ?>
                            <div class="alert alert-info" role="alert">
                                <?php echo $mensaje; ?>
                            </div>
                        <?php endif; ?>
                        <form method="POST">
                            <div class="mb-3">
                                <label for="pais" class="form-label">País:</label>
                                <input type="text" class="form-control" id="pais" name="pais" required>
                            </div>
                            <div class="mb-3">
                                <label for="operacion" class="form-label">Operación:</label>
                                <input type="text" class="form-control" id="operacion" name="operacion" required>
                            </div>
                            <div class="mb-3">
                                <label for="codsharp" class="form-label">Código Sharp:</label>
                                <input type="number" class="form-control" id="codsharp" name="codsharp" required>
                            </div>
                            <div class="mb-3">
                                <label for="persona" class="form-label">Nombre:</label>
                                <input type="text" class="form-control" id="persona" name="persona" required>
                            </div>
                            <div class="mb-3">
                                <label for="area" class="form-label">Área:</label>
                                <input type="text" class="form-control" id="area" name="area" required>
                            </div>
                            <div class="mb-3">
                                <label for="equipo" class="form-label">Equipo:</label>
                                <input type="text" class="form-control" id="equipo" name="equipo" required>
                            </div>
                            <div class="mb-3">
                                <label for="puesto" class="form-label">Puesto:</label>
                                <input type="text" class="form-control" id="puesto" name="puesto" required>
                            </div>
                            <div class="d-grid gap-2 mt-3">
                                <button type="submit" class="btn btn-primary">Registrar Personal</button>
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