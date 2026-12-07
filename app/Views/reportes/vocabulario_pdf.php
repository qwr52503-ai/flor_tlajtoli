<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de Vocabulario – Tlajtoli</title>
    <style>
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 11px;
            color: #1e293b;
            margin: 18px;
        }
        .header {
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .brand {
            font-size: 20px;
            font-weight: bold;
            color: #1e3a8a;
            margin: 0;
        }
        .meta {
            font-size: 10px;
            color: #64748b;
            margin-top: 4px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background-color: #1e3a8a;
            color: #ffffff;
            text-align: left;
            padding: 7px 8px;
            font-size: 10px;
        }
        td {
            padding: 6px 8px;
            border-bottom: 1px solid #e2e8f0;
        }
        tr:nth-child(even) td {
            background-color: #f8fafc;
        }
    </style>
</head>
<body>
    <div class="header">
        <p class="brand">tlajtoli – Reporte de Vocabulario</p>
        <div class="meta">
            Generado el <?= esc($fecha ?? '') ?> &middot; Total de términos: <?= esc((string) count($registros ?? [])) ?>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 10%;">ID</th>
                <th style="width: 32%;">Término en náhuatl</th>
                <th style="width: 35%;">Traducción al español</th>
                <th style="width: 23%;">Categoría</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($registros)): ?>
                <tr>
                    <td colspan="4" style="text-align: center; color: #64748b;">No hay términos registrados.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($registros as $item): ?>
                    <tr>
                        <td><?= esc((string) $item['id_vocabulario']) ?></td>
                        <td><strong><?= esc((string) $item['termino_nahuatl']) ?></strong></td>
                        <td><?= esc((string) $item['traduccion_espanol']) ?></td>
                        <td><?= esc((string) ($item['categoria_gramatical'] ?: 'Sin categoría')) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
