<?php
session_start();
require_once __DIR__ . DIRECTORY_SEPARATOR . 'conexion.php';

// Verificar si el usuario ha iniciado sesión
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

$nombreUsuario = $_SESSION['username'];
$mensaje = '';
$herramienta = null;
$prestamos = [];
$mostrarTodos = false;

// Procesar el préstamo si se recibe una solicitud
if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET['accion']) && $_GET['accion'] == 'prestamo' && isset($_GET['herramienta_id'])) {
    $herramienta_id = $_GET['herramienta_id'];
    
    try {
        $pdo->beginTransaction();

        // Verificar si la herramienta está disponible
        $stmt = $pdo->prepare("SELECT * FROM herramientas WHERE codigo = :codigo AND estado = 'disponible'");
        $stmt->execute(['codigo' => $herramienta_id]);
        $herramienta = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($herramienta) {
            // Realizar el préstamo
            $stmt = $pdo->prepare("UPDATE herramientas SET estado = 'prestado', usuario_prestamo = :usuario WHERE codigo = :codigo");
            $stmt->execute([
                'usuario' => $nombreUsuario,
                'codigo' => $herramienta_id
            ]);

            // Registrar el préstamo
            $stmt = $pdo->prepare("INSERT INTO prestamos (herramienta_id, personal_id, fecha_prestamo, hora_prestamo) VALUES (:herramienta_id, :personal_id, CURDATE(), CURTIME())");
            $stmt->execute([
                'herramienta_id' => $herramienta_id,
                'personal_id' => $_SESSION['user_id']
            ]);

            $pdo->commit();
        }
    } catch (PDOException $e) {
        $pdo->rollBack();
        $mensaje = "Error al procesar el préstamo: " . $e->getMessage();
    }
}

// Obtener la herramienta actualmente prestada al usuario
try {
    $stmt = $pdo->prepare("SELECT * FROM herramientas WHERE usuario_prestamo = :usuario AND estado = 'prestado'");
    $stmt->execute(['usuario' => $nombreUsuario]);
    $herramienta = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $mensaje = "Error al obtener la herramienta prestada: " . $e->getMessage();
}

// Obtener préstamos
if (isset($_GET['mostrar']) && $_GET['mostrar'] == 'todos') {
    $mostrarTodos = true;
    try {
        $stmt = $pdo->prepare("SELECT p.*, h.herramienta, pe.persona FROM prestamos p JOIN herramientas h ON p.herramienta_id = h.codigo JOIN personal pe ON p.personal_id = pe.codsharp ORDER BY p.fecha_prestamo DESC, p.hora_prestamo DESC");
        $stmt->execute();
        $prestamos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $mensaje = "Error al obtener los préstamos: " . $e->getMessage();
    }
} else {
    try {
        $stmt = $pdo->prepare("SELECT p.*, h.herramienta FROM prestamos p JOIN herramientas h ON p.herramienta_id = h.codigo WHERE p.personal_id = :personal_id AND p.fecha_devolucion IS NULL ORDER BY p.fecha_prestamo DESC, p.hora_prestamo DESC");
        $stmt->execute(['personal_id' => $_SESSION['user_id']]);
        $prestamos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $mensaje = "Error al obtener los préstamos: " . $e->getMessage();
    }
}

// Manejar la devolución
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion']) && $_POST['accion'] == 'devolucion') {
    $herramienta_id = $_POST['herramienta_id'];
    
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("UPDATE herramientas SET estado = 'disponible', usuario_prestamo = NULL WHERE codigo = :codigo");
        $stmt->execute(['codigo' => $herramienta_id]);

        $stmt = $pdo->prepare("UPDATE prestamos SET fecha_devolucion = CURDATE(), hora_devolucion = CURTIME() WHERE herramienta_id = :herramienta_id AND fecha_devolucion IS NULL");
        $stmt->execute(['herramienta_id' => $herramienta_id]);

        $pdo->commit();
        $mensaje = "La herramienta ha sido devuelta correctamente.";
        $herramienta = null;
    } catch (PDOException $e) {
        $pdo->rollBack();
        $mensaje = "Error al procesar la devolución: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Préstamos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#"><i class="fas fa-tools me-2"></i>Sistema de Gestión de Herramientas</a>
            <div class="navbar-text d-flex align-items-center">
                <i class="fas fa-user me-2"></i>Bienvenido, <?php echo htmlspecialchars($nombreUsuario); ?>
                <a href="logout.php" class="btn btn-outline-light ms-3">
                    <i class="fas fa-sign-out-alt me-2"></i>Cerrar sesión
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="card shadow">
            <div class="card-header bg-secondary text-white">
                <h2 class="mb-0"><i class="fas fa-exchange-alt me-2"></i>Gestión de Préstamos</h2>
            </div>
            <div class="card-body">
                <?php if (!empty($mensaje)): ?>
                    <div class="alert alert-info" role="alert">
                        <?php echo $mensaje; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($herramienta): ?>
                    <div class="alert alert-warning" role="alert">
                        <h4 class="alert-heading">Estás usando esta herramienta:</h4>
                        <p><strong>Código:</strong> <?php echo htmlspecialchars($herramienta['codigo']); ?></p>
                        <p><strong>Nombre:</strong> <?php echo htmlspecialchars($herramienta['herramienta']); ?></p>
                        <hr>
                        <form method="POST" class="mt-3">
                            <input type="hidden" name="accion" value="devolucion">
                            <input type="hidden" name="herramienta_id" value="<?php echo $herramienta['codigo']; ?>">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-undo-alt me-2"></i>Devolver Herramienta
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
                
                <h3 class="mt-4">Préstamos</h3>
                <div class="mb-3">
                    <a href="?mostrar=mios" class="btn btn-primary <?php echo !$mostrarTodos ? 'active' : ''; ?>">Mis Préstamos</a>
                    <a href="?mostrar=todos" class="btn btn-secondary <?php echo $mostrarTodos ? 'active' : ''; ?>">Todos los Préstamos</a>
                </div>
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Herramienta</th>
                            <th>Fecha de Préstamo</th>
                            <th>Hora de Préstamo</th>
                            <th>Fecha de Devolucion</th>
                            <th>Hora de Devolución</th>
                            <?php if ($mostrarTodos): ?>
                                <th>Usuario</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($prestamos as $prestamo): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($prestamo['herramienta']); ?></td>
                                <td><?php echo htmlspecialchars($prestamo['fecha_prestamo']); ?></td>
                                <td><?php echo htmlspecialchars($prestamo['hora_prestamo']); ?></td>
                                <td><?php echo htmlspecialchars($prestamo['fecha_devolucion']); ?></td>
                                <td><?php echo htmlspecialchars($prestamo['hora_devolucion']); ?></td>
                                <?php if ($mostrarTodos): ?>
                                    <td><?php echo htmlspecialchars($prestamo['persona']); ?></td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($prestamos)): ?>
                            <tr>
                                <td colspan="<?php echo $mostrarTodos ? '4' : '3'; ?>" class="text-center">No hay préstamos para mostrar.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                
                <a href="Herramienta.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Volver a la lista de herramientas
                </a>
            </div>
        </div>
    </div>

    <footer class="bg-dark text-white text-center py-3 mt-5">
        <p class="mb-0">&copy; 2024 Sistema de Gestión de Herramientas</p>
        <p class="mb-0">Hecho por Jean Franco Sanchez Sobrino</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>