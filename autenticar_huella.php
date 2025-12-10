<?php
session_start();
require_once __DIR__ . DIRECTORY_SEPARATOR . 'conexion.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'zkteco-sdk-php-master' . DIRECTORY_SEPARATOR . 'zklib' . DIRECTORY_SEPARATOR . 'zklib.php';

header('Content-Type: application/json');

$zk = new ZKLib("192.168.1.201", 4370);
$ret = $zk->connect();

if ($ret) {
    // Intentamos obtener la huella dactilar
    $fp = $zk->getFP();
    
    if ($fp) {
        // Si se obtuvo la huella, buscamos el usuario correspondiente
        $users = $zk->getUser();
        $user_found = false;
        
        foreach ($users as $uid => $user) {
            if ($user[3] == $fp) {  // Asumimos que el índice 3 contiene la huella
                $user_found = true;
                $_SESSION['user_id'] = $user[0];  // Asumimos que el índice 0 es el ID del usuario
                $_SESSION['username'] = $user[1];  // Asumimos que el índice 1 es el nombre del usuario
                break;
            }
        }
        
        if ($user_found) {
            $zk->disconnect();
            echo json_encode(['success' => true]);
            exit;
        } else {
            $zk->disconnect();
            echo json_encode(['success' => false, 'message' => 'Huella no reconocida']);
            exit;
        }
    } else {
        $zk->disconnect();
        echo json_encode(['success' => false, 'message' => 'No se detectó ninguna huella']);
        exit;
    }
} else {
    echo json_encode(['success' => false, 'message' => 'No se pudo conectar con el dispositivo ZKTeco']);
    exit;
}