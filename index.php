<?php
require 'db.php';

$etapas = $pdo->query("SELECT DISTINCT etapa FROM procesos_sla ORDER BY etapa")->fetchAll(PDO::FETCH_COLUMN);
$etapaSeleccionada = $_GET['etapa'] ?? 'Todas';

if ($etapaSeleccionada !== 'Todas') {
    $stmt = $pdo->prepare("SELECT * FROM procesos_sla WHERE etapa = ? ORDER BY id DESC");
    $stmt->execute([$etapaSeleccionada]);
    $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $registros = $pdo->query("SELECT * FROM procesos_sla ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
}

$totalRegistros = count($registros);
$cumplidos = 0;
$sumaHorasObj = 0;
$sumaHorasReal = 0;

foreach ($registros as $r) {
    $sumaHorasObj += $r['horas_objetivo'];
    $sumaHorasReal += $r['horas_reales'];
    if ($r['horas_reales'] <= $r['horas_objetivo']) {
        $cumplidos++;
    }
}

$tasaCumplimiento = $totalRegistros > 0 ? ($cumplidos / $totalRegistros) * 100 : 0;
$tiempoPromedioReal = $totalRegistros > 0 ? ($sumaHorasReal / $totalRegistros) : 0;

$resumenEtapa = $pdo->query("
    SELECT etapa, AVG(horas_objetivo) as prom_obj, AVG(horas_reales) as prom_real 
    FROM procesos_sla 
    GROUP BY etapa 
    ORDER BY etapa ASC
")->fetchAll(PDO::FETCH_ASSOC);

$cuelloBotella = 'N/A';
$maxExceso = 0;
$maxHoras = 1;

foreach ($resumenEtapa as $re) {
    $maxHoras = max($maxHoras, floatval($re['prom_obj']), floatval($re['prom_real']));
    $exceso = floatval($re['prom_real']) - floatval($re['prom_obj']);
    if ($exceso > $maxExceso) {
        $maxExceso = $exceso;
        $cuelloBotella = $re['etapa'];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rastreador de Tiempos de Ciclo y Cuellos de Botella (SLA)</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f4f6f9; color: #1e293b; margin: 0; padding: 20px; }
        .container { max-width: 1180px; margin: 0 auto; }
        h1 { margin-bottom: 5px; color: #0f172a; }
        .subtitle { color: #64748b; margin-bottom: 25px; }
        .grid-kpi { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 15px; margin-bottom: 25px; }
        .card { background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 6px rgba(0,0,0,0.05); }
        .kpi-title { font-size: 0.82rem; color: #64748b; text-transform: uppercase; font-weight: 600; }
        .kpi-value { font-size: 1.55rem; font-weight: 700; margin-top: 8px; }
        .text-danger { color: #dc2626; }
        .text-success { color: #16a34a; }
        .grid-main { display: grid; grid-template-columns: 1fr 2fr; gap: 20px; margin-bottom: 25px; }
        @media (max-width: 850px) { .grid-main { grid-template-columns: 1fr; } }
        label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 4px; margin-top: 10px; }
        input, select, button { width: 100%; padding: 9px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; font-size: 0.9rem; }
        button { background: #2563eb; color: #fff; border: none; font-weight: 600; cursor: pointer; margin-top: 12px; }
        button:hover { background: #1d4ed8; }
        .btn-outline { background: #fff; color: #475569; border: 1px solid #cbd5e1; }
        .btn-outline:hover { background: #f1f5f9; }
        .btn-danger { background: #fee2e2; color: #b91c1c; }
        .btn-danger:hover { background: #fecaca; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 0.9rem; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        th { background: #f8fafc; font-weight: 600; color: #475569; }
        .num { text-align: right; font-variant-numeric: tabular-nums; }
        .badge { padding: 4px 8px; border-radius: 999px; font-size: 0.78rem; font-weight: 600; }
        .badge-late { background: #fee2e2; color: #b91c1c; }
        .badge-ok { background: #dcfce7; color: #15803d; }
        .toolbar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 15px; }
        .bar-group { margin-bottom: 18px; }
        .bar-label { display: flex; justify-content: space-between; font-size: 0.88rem; font-weight: 600; margin-bottom: 6px; }
        .bar-track { background: #f1f5f9; border-radius: 6px; height: 14px; overflow: hidden; margin-bottom: 4px; }
        .bar-fill-obj { background: #94a3b8; height: 100%; }
        .bar-fill-real { background: #2563eb; height: 100%; }
        .bar-fill-bottleneck { background: #dc2626; height: 100%; }
        .legend { display: flex; gap: 16px; font-size: 0.82rem; color: #475569; margin-bottom: 15px; flex-wrap: wrap; }
        .legend span::before { content: ''; display: inline-block; width: 12px; height: 12px; border-radius: 3px; margin-right: 6px; vertical-align: middle; }
        .leg-obj::before { background: #94a3b8; }
        .leg-real::before { background: #2563eb; }
        .leg-late::before { background: #dc2626; }
    </style>
</head>
<body>
<div class="container">
    <h1>Rastreador de Tiempos de Ciclo y Cuellos de Botella</h1>
    <p class="subtitle">Control operativo de Acuerdos de Nivel de Servicio (SLA Tracker)</p>

    <div class="grid-kpi">
        <div class="card">
            <div class="kpi-title">Cumplimiento SLA</div>
            <div class="kpi-value <?= $tasaCumplimiento < 80 ? 'text-danger' : 'text-success' ?>">
                <?= number_format($tasaCumplimiento, 1) ?>%
            </div>
        </div>
        <div class="card">
            <div class="kpi-title">Tiempo Ciclo Promedio</div>
            <div class="kpi-value"><?= number_format($tiempoPromedioReal, 1) ?> hrs</div>
        </div>
        <div class="card">
            <div class="kpi-title">Cuello de Botella Principal</div>
            <div class="kpi-value text-danger" style="font-size: 1.15rem; margin-top: 12px;">
                <?= htmlspecialchars($cuelloBotella) ?>
            </div>
        </div>
        <div class="card">
            <div class="kpi-title">Etapas Evaluadas</div>
            <div class="kpi-value"><?= $totalRegistros ?></div>
        </div>
    </div>

    <div class="grid-main">
        <div class="card">
            <h3 style="margin-top:0;">Cargar Registros</h3>
            <form action="acciones.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="accion" value="subir_csv">
                <label>Importar historial CSV</label>
                <input type="file" name="archivo_csv" accept=".csv" required>
                <button type="submit">Subir CSV</button>
            </form>
            <p style="font-size:0.8rem; color:#64748b; margin-top:8px;">
                Columnas: <code>Ticket_ID, Proceso, Etapa, Responsable, Horas_Objetivo, Horas_Reales</code><br>
                <a href="ejemplo_sla.csv" download>Descargar CSV de ejemplo</a>
            </p>

            <hr style="border:0; border-top:1px solid #e2e8f0; margin:18px 0;">

            <form action="acciones.php" method="POST">
                <input type="hidden" name="accion" value="agregar_manual">
                <label>Registrar etapa manual</label>
                <input type="text" name="ticket_id" placeholder="Ticket ID (ej. REQ-1003)" required style="margin-bottom:6px;">
                <input type="text" name="proceso" placeholder="Proceso (ej. Despacho Local)" required style="margin-bottom:6px;">
                <input type="text" name="etapa" placeholder="Etapa (ej. 2. Revisión Aduanal)" required style="margin-bottom:6px;">
                <input type="text" name="responsable" placeholder="Responsable" required style="margin-bottom:6px;">
                <input type="number" step="0.1" name="horas_objetivo" placeholder="SLA Objetivo (horas)" required style="margin-bottom:6px;">
                <input type="number" step="0.1" name="horas_reales" placeholder="Tiempo Real (horas)" required>
                <button type="submit" class="btn-outline">Guardar Registro</button>
            </form>
        </div>

        <div class="card">
            <h3 style="margin-top:0;">Tiempo Promedio por Etapa (Objetivo vs. Real)</h3>
            <div class="legend">
                <span class="leg-obj">SLA Objetivo (hrs)</span>
                <span class="leg-real">Tiempo Real En Meta</span>
                <span class="leg-late">Cuello de Botella (Excede SLA)</span>
            </div>
            <?php if (empty($resumenEtapa)): ?>
                <p style="color:#64748b; font-size:0.9rem;">No hay datos para analizar.</p>
            <?php else: ?>
                <?php foreach ($resumenEtapa as $re): 
                    $pctObj = ($re['prom_obj'] / $maxHoras) * 100;
                    $pctReal = ($re['prom_real'] / $maxHoras) * 100;
                    $excede = $re['prom_real'] > $re['prom_obj'];
                ?>
                <div class="bar-group">
                    <div class="bar-label">
                        <span><?= htmlspecialchars($re['etapa']) ?></span>
                        <span>Meta: <?= number_format($re['prom_obj'], 1) ?>h | Real: <?= number_format($re['prom_real'], 1) ?>h</span>
                    </div>
                    <div class="bar-track" title="Objetivo: <?= number_format($re['prom_obj'], 1) ?> hrs">
                        <div class="bar-fill-obj" style="width: <?= $pctObj ?>%;"></div>
                    </div>
                    <div class="bar-track" title="Real: <?= number_format($re['prom_real'], 1) ?> hrs">
                        <div class="<?= $excede ? 'bar-fill-bottleneck' : 'bar-fill-real' ?>" style="width: <?= $pctReal ?>%;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="toolbar">
            <form method="GET" style="display:flex; gap:10px; align-items:center;">
                <label style="margin:0;">Filtrar Etapa:</label>
                <select name="etapa" onchange="this.form.submit()" style="width:auto;">
                    <option value="Todas">Todas las etapas</option>
                    <?php foreach ($etapas as $e): ?>
                        <option value="<?= htmlspecialchars($e) ?>" <?= $etapaSeleccionada === $e ? 'selected' : '' ?>>
                            <?= htmlspecialchars($e) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>

            <div style="display:flex; gap:8px;">
                <form action="acciones.php" method="POST" style="margin:0;">
                    <input type="hidden" name="accion" value="restaurar_ejemplo">
                    <button type="submit" class="btn-outline" style="margin:0; width:auto;">Restaurar Ejemplo</button>
                </form>
                <form action="acciones.php" method="POST" style="margin:0;">
                    <input type="hidden" name="accion" value="limpiar">
                    <button type="submit" class="btn-danger" style="margin:0; width:auto;">Vaciar Tabla</button>
                </form>
            </div>
        </div>

        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>Ticket ID</th>
                        <th>Proceso</th>
                        <th>Etapa</th>
                        <th>Responsable</th>
                        <th class="num">SLA Objetivo</th>
                        <th class="num">Tiempo Real</th>
                        <th class="num">Desviación (hrs)</th>
                        <th>Estado SLA</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($registros)): ?>
                        <tr><td colspan="8" style="text-align:center; color:#64748b;">No hay registros cargados. Sube un CSV o restaura los ejemplos.</td></tr>
                    <?php else: ?>
                        <?php foreach ($registros as $r): 
                            $diff = $r['horas_reales'] - $r['horas_objetivo'];
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($r['ticket_id']) ?></strong></td>
                            <td><?= htmlspecialchars($r['proceso']) ?></td>
                            <td><?= htmlspecialchars($r['etapa']) ?></td>
                            <td><?= htmlspecialchars($r['responsable']) ?></td>
                            <td class="num"><?= number_format($r['horas_objetivo'], 1) ?> h</td>
                            <td class="num"><?= number_format($r['horas_reales'], 1) ?> h</td>
                            <td class="num <?= $diff > 0 ? 'text-danger' : 'text-success' ?>">
                                <?= ($diff > 0 ? '+' : '') . number_format($diff, 1) ?> h
                            </td>
                            <td>
                                <?php if ($diff > 0): ?>
                                    <span class="badge badge-late">Fuera de SLA</span>
                                <?php else: ?>
                                    <span class="badge badge-ok">En Tiempo</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
