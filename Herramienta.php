<?php
session_start();
require_once __DIR__ . DIRECTORY_SEPARATOR . 'conexion.php';

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Obtener el nombre del usuario
$nombreUsuario = $_SESSION['username'];

// Inicializar variables
$busqueda = '';
$herramientas = [];
$mensaje = '';

// Manejar la búsqueda
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['busqueda'])) {
    $busqueda = trim($_POST['busqueda']);
    if (!empty($busqueda)) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM herramientas WHERE codigo LIKE :busqueda_codigo OR herramienta LIKE :busqueda_herramienta");
            $busquedaParam = "%$busqueda%";
            $stmt->bindParam(':busqueda_codigo', $busquedaParam, PDO::PARAM_STR);
            $stmt->bindParam(':busqueda_herramienta', $busquedaParam, PDO::PARAM_STR);
            $stmt->execute();
            $herramientas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($herramientas)) {
                $mensaje = "No se encontraron herramientas que coincidan con '$busqueda'.";
            }
        } catch (PDOException $e) {
            $mensaje = "Error en la búsqueda: " . $e->getMessage();
        }
    } else {
        $mensaje = "Por favor, ingrese un término de búsqueda.";
    }
} else {
    // Si no hay búsqueda, obtener todas las herramientas
    try {
        $stmt = $pdo->query("SELECT * FROM herramientas");
        $herramientas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $mensaje = "Error al obtener las herramientas: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Herramientas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">Sistema de Gestión de Herramientas</a>
            <div class="navbar-nav me-auto">
                <a class="nav-link" href="gestion_prestamos.php">
                    <i class="fas fa-exchange-alt me-2"></i>Gestión de Préstamos
                </a>
            </div>
            <div class="navbar-text d-flex align-items-center">
                Bienvenido, <?php echo htmlspecialchars($nombreUsuario); ?>
                <a href="logout.php" class="btn btn-outline-light ms-3">
                    <i class="fas fa-sign-out-alt me-2"></i>Cerrar sesión
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
    <div class="card shadow">
        <div class="card-header bg-secondary text-white">
            <h2 class="mb-0">Lista de Herramientas</h2>
        </div>
        <div class="card-body">
            <form method="POST" class="mb-4">
                <div class="input-group">
                    <input type="text" class="form-control" placeholder="Buscar por código o nombre..." name="busqueda" value="<?php echo htmlspecialchars($busqueda); ?>">
                    <button class="btn btn-outline-secondary" type="submit">Buscar</button>
                </div>
            </form>
            <?php if (!empty($mensaje)): ?>
                <div class="alert alert-info" role="alert">
                    <?php echo $mensaje; ?>
                </div>
            <?php endif; ?>
            <table class="table table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>CODIGO</th>
                        <th>NOMBRE</th>
                        <th>ACCIONES</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($herramientas) > 0): ?>
                        <?php foreach ($herramientas as $herramienta): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($herramienta['codigo']); ?></td>
                                <td><?php echo htmlspecialchars($herramienta['herramienta']); ?></td>
                                <td>
                                    <?php if ($herramienta['estado'] == 'prestado'): ?>
                                        <button class="btn btn-secondary btn-sm" disabled>Prestado</button>
                                    <?php else: ?>
                                        <button class="btn btn-primary btn-sm btn-prestamo" data-id="<?php echo $herramienta['codigo']; ?>">Préstamo</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center">No se encontraron herramientas.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

    <footer class="bg-dark text-white text-center py-3 mt-5">
        <p class="mb-0">&copy; 2024 Sistema de Gestión de Herramientas</p>
        <p class="mb-0">Hecho por Jean Franco Sanchez Sobrino</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    $(document).ready(function() {
        $('.btn-prestamo').click(function() {
            var herramienta_id = $(this).data('id');
            window.location.href = 'gestion_prestamos.php?accion=prestamo&herramienta_id=' + herramienta_id;
        });

        $('.btn-devolucion').click(function() {
            var herramienta_id = $(this).data('id');
            $.ajax({
                url: 'gestion_prestamos.php',
                method: 'POST',
                data: {
                    accion: 'devolucion',
                    herramienta_id: herramienta_id
                },
                dataType: 'json',
                success: function(response) {
                    mostrarMensaje(response.mensaje, 'alert-success');
                    // Actualizar la interfaz después de la devolución
                    location.reload();
                },
                error: function() {
                    mostrarMensaje('Error en la operación', 'alert-danger');
                }
            });
        });

        function mostrarMensaje(mensaje, tipo) {
            var alertaHtml = '<div class="alert ' + tipo + ' alert-dismissible fade show" role="alert">' +
                             mensaje +
                             '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>' +
                             '</div>';
            $('#mensajes').html(alertaHtml);
        }
    });
    </script>
</body>
</html>