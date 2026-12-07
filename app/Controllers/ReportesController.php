<?php

namespace App\Controllers;

use App\Models\VocabularioModel;
use CodeIgniter\HTTP\ResponseInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportesController extends BaseController
{
    public function vocabularioPdf(): ResponseInterface
    {
        $registros = (new VocabularioModel())
            ->orderBy('termino_nahuatl', 'ASC')
            ->findAll();

        $html = view('reportes/vocabulario_pdf', [
            'registros' => $registros,
            'fecha'     => date('d/m/Y H:i'),
        ]);

        return $this->generarRespuestaPdf($html, 'reporte_vocabulario_tlajtoli.pdf');
    }

    public function vocabularioExcel(): ResponseInterface
    {
        $registros = (new VocabularioModel())
            ->orderBy('termino_nahuatl', 'ASC')
            ->findAll();

        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Vocabulario');

        $sheet->setCellValue('A1', 'Reporte de Vocabulario – Tlajtoli');
        $sheet->mergeCells('A1:D1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $sheet->setCellValue('A2', 'Generado: ' . date('d/m/Y H:i') . ' | Total de términos: ' . count($registros));
        $sheet->mergeCells('A2:D2');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10);

        $encabezados = ['ID', 'Término en náhuatl', 'Traducción al español', 'Categoría gramatical'];
        $sheet->fromArray($encabezados, null, 'A4');
        $this->estilizarEncabezadosExcel($sheet, 'A4:D4');

        $fila = 5;
        foreach ($registros as $item) {
            $sheet->setCellValue('A' . $fila, (int) $item['id_vocabulario']);
            $sheet->setCellValue('B' . $fila, (string) $item['termino_nahuatl']);
            $sheet->setCellValue('C' . $fila, (string) $item['traduccion_espanol']);
            $sheet->setCellValue('D' . $fila, (string) ($item['categoria_gramatical'] ?: 'Sin categoría'));
            $fila++;
        }

        if ($fila > 5) {
            $this->aplicarBordesExcel($sheet, 'A4:D' . ($fila - 1));
        }

        foreach (range('A', 'D') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return $this->generarRespuestaExcel($spreadsheet, 'reporte_vocabulario_tlajtoli.xlsx');
    }

    public function usuariosPdf(): ResponseInterface
    {
        $usuarios = $this->obtenerResumenUsuarios();

        $html = view('reportes/usuarios_pdf', [
            'usuarios' => $usuarios,
            'fecha'    => date('d/m/Y H:i'),
        ]);

        return $this->generarRespuestaPdf($html, 'reporte_usuarios_tlajtoli.pdf');
    }

    public function usuariosExcel(): ResponseInterface
    {
        $usuarios = $this->obtenerResumenUsuarios();

        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Usuarios y Progreso');

        $sheet->setCellValue('A1', 'Reporte de Usuarios y Progreso – Tlajtoli');
        $sheet->mergeCells('A1:H1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $sheet->setCellValue('A2', 'Generado: ' . date('d/m/Y H:i') . ' | Total de usuarios: ' . count($usuarios));
        $sheet->mergeCells('A2:H2');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10);

        $encabezados = [
            'ID',
            'Nombre',
            'Correo electrónico',
            'Rol',
            'Lecciones completadas',
            'XP acumulado',
            'Racha actual (días)',
            'Fecha de registro',
        ];
        $sheet->fromArray($encabezados, null, 'A4');
        $this->estilizarEncabezadosExcel($sheet, 'A4:H4');

        $fila = 5;
        foreach ($usuarios as $u) {
            $sheet->setCellValue('A' . $fila, (int) $u['id_usuario']);
            $sheet->setCellValue('B' . $fila, (string) $u['nombre']);
            $sheet->setCellValue('C' . $fila, (string) $u['correo']);
            $sheet->setCellValue('D' . $fila, (string) $u['rol']);
            $sheet->setCellValue('E' . $fila, (int) $u['lecciones_completadas']);
            $sheet->setCellValue('F' . $fila, (int) $u['xp_total']);
            $sheet->setCellValue('G' . $fila, (int) $u['dias_consecutivos']);
            $sheet->setCellValue('H' . $fila, (string) $u['fecha_registro']);
            $fila++;
        }

        if ($fila > 5) {
            $this->aplicarBordesExcel($sheet, 'A4:H' . ($fila - 1));
        }

        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return $this->generarRespuestaExcel($spreadsheet, 'reporte_usuarios_tlajtoli.xlsx');
    }

    private function obtenerResumenUsuarios(): array
    {
        $db = db_connect();

        return $db->table('usuarios u')
            ->select(
                'u.id_usuario, u.nombre, u.correo, u.rol, u.fecha_registro, '
                . "COALESCE((SELECT COUNT(*) FROM progreso_usuario p WHERE p.usuario_id = u.id_usuario AND p.estado = 'completada'), 0) AS lecciones_completadas, "
                . 'COALESCE((SELECT SUM(px.cantidad) FROM puntos_experiencia px WHERE px.usuario_id = u.id_usuario), 0) AS xp_total, '
                . 'COALESCE(r.dias_consecutivos, 0) AS dias_consecutivos',
                false
            )
            ->join('rachas r', 'r.usuario_id = u.id_usuario', 'left')
            ->orderBy('u.id_usuario', 'ASC')
            ->get()
            ->getResultArray();
    }

    private function generarRespuestaPdf(string $html, string $nombreArchivo): ResponseInterface
    {
        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('letter', 'portrait');
        $dompdf->render();

        return $this->response
            ->setStatusCode(ResponseInterface::HTTP_OK)
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $nombreArchivo . '"')
            ->setBody($dompdf->output());
    }

    private function generarRespuestaExcel(Spreadsheet $spreadsheet, string $nombreArchivo): ResponseInterface
    {
        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $contenido = (string) ob_get_clean();

        return $this->response
            ->setStatusCode(ResponseInterface::HTTP_OK)
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $nombreArchivo . '"')
            ->setHeader('Cache-Control', 'max-age=0')
            ->setBody($contenido);
    }

    private function estilizarEncabezadosExcel($sheet, string $rango): void
    {
        $sheet->getStyle($rango)->applyFromArray([
            'font' => [
                'bold'  => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E3A8A'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ]);
    }

    private function aplicarBordesExcel($sheet, string $rango): void
    {
        $sheet->getStyle($rango)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => 'CBD5E1'],
                ],
            ],
        ]);
    }
}
