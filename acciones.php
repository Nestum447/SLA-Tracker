<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'subir_csv' && isset($_FILES['archivo_csv']) && $_FILES['archivo_csv']['error'] === UPLOAD_ERR_OK) {
        $tmpName = $_FILES['archivo_csv']['tmp_name'];
        
        if (($handle = fopen($tmpName, 'r')) !== false) {
            $primeraLinea = fgets($handle);
            $delimitador = (substr_count($primeraLinea, ';') > substr_count($primeraLinea, ',')) ? ';' : ',';
            rewind($handle);

            fgetcsv($handle, 1000, $delimitador);

            $stmt = $pdo->prepare("INSERT INTO procesos_sla (ticket_id, proceso, etapa, responsable, horas_objetivo, horas_reales) VALUES (?, ?, ?, ?, ?, ?)");
            $pdo->beginTransaction();

            while (($data = fgetcsv($handle, 1000, $delimitador)) !== false) {
                if (count($data) >= 6 && !empty(trim($data[0]))) {
                    $ticketId = trim($data[0]);
                    $proceso = trim($data[1]);
                    $etapa = trim($data[2]);
                    $responsable = trim($data[3]);
                    $horasObj = floatval(str_replace(',', '.', $data[4]));
                    $horasReal = floatval(str_replace(',', '.', $data[5]));

                    $stmt->execute([$ticketId, $proceso, $etapa, $responsable, $horasObj, $horasReal]);
                }
            }
            $pdo->commit();
            fclose($handle);
        }
    }

    if ($accion === 'agregar_manual') {
        $ticketId = trim($_POST['ticket_id'] ?? '');
        $proceso = trim($_POST['proceso'] ?? '');
        $etapa = trim($_POST['etapa'] ?? '');
        $responsable = trim($_POST['responsable'] ?? '');
        $horasObj = floatval($_POST['horas_objetivo'] ?? 0);
        $horasReal = floatval($_POST['horas_reales'] ?? 0);

        if ($ticketId && $proceso && $etapa && $responsable) {
            $stmt = $pdo->prepare("INSERT INTO procesos_sla (ticket_id, proceso, etapa, responsable, horas_objetivo, horas_reales) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$ticketId, $proceso, $etapa, $responsable, $horasObj, $horasReal]);
        }
    }

    if ($accion === 'limpiar') {
        $pdo->exec("DELETE FROM procesos_sla");
    }

    if ($accion === 'restaurar_ejemplo') {
        $pdo->exec("DELETE FROM procesos_sla");
        @unlink(__DIR__ . '/sla_tracker.sqlite');
    }
}

header("Location: index.php");
exit;
