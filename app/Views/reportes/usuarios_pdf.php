<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de Usuarios – Tlajtoli</title>
    <style>
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10px;
            color: #1e293b;
            margin: 16px;
        }
        .header {
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .brand {
            font-size: 19px;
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
            padding: 7px 6px;
            font-size: 9.5px;
        }
        td {
            padding: 6px;
            border-bottom: 1px solid #e2e8f0;
        }
        tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        .num {
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <p class="brand">tlajtoli – Reporte de Usuarios y Progreso</p>
        <div class="meta">
            Generado el <?= esc($fecha ?? '') ?> &middot; Total de usuarios: <?= esc((string) count($usuarios ?? [])) ?>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Correo electrónico</th>
                <th>Rol</th>
                <th class="num">Lecciones</th>
                <th class="num">XP</th>
                <th class="num">Racha</th>
                <th>Registro</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($usuarios)): ?>
                <tr>
                    <td colspan="8" style="text-align: center; color: #64748b;">No hay usuarios registrados.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($usuarios as $u): ?>
                    <tr>
                        <td><?= esc((string) $u['id_usuario']) ?></td>
                        <td><strong><?= esc((string) $u['nombre']) ?></strong></td>
                        <td><?= esc((string) $u['correo']) ?></td>
                        <td><?= esc((string) $u['rol']) ?></td>
                        <td class="num"><?= esc((string) $u['lecciones_completadas']) ?></td>
                        <td class="num"><?= esc((string) $u['xp_total']) ?></td>
                        <td class="num"><?= esc((string) $u['dias_consecutivos']) ?> d</td>
                        <td><?= esc((string) $u['fecha_registro']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
