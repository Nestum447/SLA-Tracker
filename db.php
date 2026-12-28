<?php
$dbFile = __DIR__ . '/sla_tracker.sqlite';
$esNueva = !file_exists($dbFile);

try {
    $pdo = new PDO('sqlite:' . $dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $pdo->exec("CREATE TABLE IF NOT EXISTS procesos_sla (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ticket_id TEXT NOT NULL,
        proceso TEXT NOT NULL,
        etapa TEXT NOT NULL,
        responsable TEXT NOT NULL,
        horas_objetivo REAL NOT NULL,
        horas_reales REAL NOT NULL
    )");

    if ($esNueva) {
        $datosEjemplo = [
            ['REQ-1001', 'Importación Insumos', '1. Recepción Documental', 'Ana Gómez', 4.0, 3.5],
            ['REQ-1001', 'Importación Insumos', '2. Revisión Aduanal', 'Carlos Ruiz', 12.0, 16.5],
            ['REQ-1001', 'Importación Insumos', '3. Aprobación Financiera', 'Luis Méndez', 6.0, 5.0],
            ['REQ-1001', 'Importación Insumos', '4. Despacho a Bodega', 'Marta Díaz', 8.0, 7.5],
            ['REQ-1002', 'Orden de Compra Urgente', '1. Recepción Documental', 'Ana Gómez', 2.0, 1.5],
            ['REQ-1002', 'Orden de Compra Urgente', '2. Revisión Aduanal', 'Carlos Ruiz', 8.0, 11.0],
            ['REQ-1002', 'Orden de Compra Urgente', '3. Aprobación Financiera', 'Luis Méndez', 4.0, 4.0],
            ['REQ-1002', 'Orden de Compra Urgente', '4. Despacho a Bodega', 'Marta Díaz', 6.0, 8.2]
        ];

        $stmt = $pdo->prepare("INSERT INTO procesos_sla (ticket_id, proceso, etapa, responsable, horas_objetivo, horas_reales) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($datosEjemplo as $fila) {
            $stmt->execute($fila);
        }
    }
} catch (PDOException $e) {
    die("Error de conexión SQLite: " . $e->getMessage());
}
