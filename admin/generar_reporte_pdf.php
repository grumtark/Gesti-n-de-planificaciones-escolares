<?php
require_once '../funcionalidades/db.php';
require_once '../funcionalidades/fpdf.php';
require_once '../funcionalidades/auth.php';

require_role('admin');

$carrera_id = $_GET['carrera_id'] ?? '';
$estado = $_GET['estado'] ?? '';

$data = [];
$isMissingPlanning = ($estado === 'sin_planificacion');
$title = "Reporte de Planificaciones";
$subtitle = "";

if ($isMissingPlanning) {
    $title = "Reporte de Materias Sin Planificación";
    $sql = "
        SELECT 
            d.nombre as docente_nombre, 
            d.apellido as docente_apellido,
            a.nombre as asignatura_nombre,
            c.nombre as carrera_nombre
        FROM asignaturas a
        JOIN carreras c ON a.carrera_id = c.id AND c.deleted_at IS NULL
        LEFT JOIN docente_asignatura da ON a.id = da.asignatura_id
        LEFT JOIN docentes d ON da.docente_id = d.id AND d.deleted_at IS NULL
        LEFT JOIN planificaciones p ON a.id = p.asignatura_id
        WHERE p.id IS NULL AND a.deleted_at IS NULL
    ";

    $params = [];
    if (!empty($carrera_id)) {
        $sql .= " AND c.id = :carrera_id";
        $params['carrera_id'] = $carrera_id;
    }
    
    $sql .= " ORDER BY c.nombre, a.nombre";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $data = $stmt->fetchAll();

} else {
    $subtitleState = empty($estado) ? "Todas" : ucfirst($estado);
    $subtitle = "Estado: $subtitleState";

    $sql = "
        SELECT 
            p.estado, 
            p.fecha_subida, 
            d.nombre as docente_nombre, 
            d.apellido as docente_apellido,
            a.nombre as asignatura_nombre,
            c.nombre as carrera_nombre
        FROM planificaciones p
        JOIN docentes d ON p.docente_id = d.id AND d.deleted_at IS NULL
        JOIN asignaturas a ON p.asignatura_id = a.id AND a.deleted_at IS NULL
        JOIN carreras c ON a.carrera_id = c.id AND c.deleted_at IS NULL
        WHERE 1=1
    ";

    $params = [];

    if (!empty($carrera_id)) {
        $sql .= " AND c.id = :carrera_id";
        $params['carrera_id'] = $carrera_id;
    }

    if (!empty($estado)) {
        $sql .= " AND p.estado = :estado";
        $params['estado'] = $estado;
    }

    $sql .= " ORDER BY p.fecha_subida DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $data = $stmt->fetchAll();
}

class PDF extends FPDF {
    function Header() {
        global $title, $subtitle;
        $this->SetFont('Arial', 'B', 15);
        $this->Cell(0, 10, mb_convert_encoding($title, 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');
        if($subtitle) {
            $this->SetFont('Arial', 'I', 10);
            $this->Cell(0, 10, mb_convert_encoding($subtitle, 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');
        }
        $this->Ln(5);
        
        $this->SetFillColor(200, 220, 255);
        $this->SetFont('Arial', 'B', 10);
        
        global $isMissingPlanning;
        if ($isMissingPlanning) {
            $this->Cell(60, 7, 'Docente', 1, 0, 'C', true);
            $this->Cell(60, 7, 'Carrera', 1, 0, 'C', true);
            $this->Cell(70, 7, 'Asignatura', 1, 1, 'C', true);
        } else {
            $this->Cell(30, 7, 'Fecha', 1, 0, 'C', true);
            $this->Cell(40, 7, 'Docente', 1, 0, 'C', true);
            $this->Cell(50, 7, 'Carrera', 1, 0, 'C', true);
            $this->Cell(50, 7, 'Asignatura', 1, 0, 'C', true);
            $this->Cell(20, 7, 'Estado', 1, 1, 'C', true);
        }
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Pagina ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }
}

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial', '', 9);

foreach ($data as $row) {
    if ($isMissingPlanning) {
        $docente = "Sin docente asignado";
        if (!empty($row['docente_apellido']) || !empty($row['docente_nombre'])) {
            $docente = $row['docente_apellido'] . ', ' . $row['docente_nombre'];
        }
        
        $pdf->Cell(60, 6, mb_convert_encoding($docente, 'ISO-8859-1', 'UTF-8'), 1);
        $pdf->Cell(60, 6, mb_convert_encoding(substr($row['carrera_nombre'], 0, 35), 'ISO-8859-1', 'UTF-8'), 1);
        $pdf->Cell(70, 6, mb_convert_encoding(substr($row['asignatura_nombre'], 0, 40), 'ISO-8859-1', 'UTF-8'), 1);
        $pdf->Ln();
    } else {
        $pdf->Cell(30, 6, date('d/m/Y', strtotime($row['fecha_subida'])), 1);
        $pdf->Cell(40, 6, mb_convert_encoding(substr($row['docente_apellido'] . ', ' . $row['docente_nombre'], 0, 20), 'ISO-8859-1', 'UTF-8'), 1);
        $pdf->Cell(50, 6, mb_convert_encoding(substr($row['carrera_nombre'], 0, 25), 'ISO-8859-1', 'UTF-8'), 1);
        $pdf->Cell(50, 6, mb_convert_encoding(substr($row['asignatura_nombre'], 0, 25), 'ISO-8859-1', 'UTF-8'), 1);
        $pdf->Cell(20, 6, mb_convert_encoding(ucfirst($row['estado']), 'ISO-8859-1', 'UTF-8'), 1);
        $pdf->Ln();
    }
}

$pdf->Output('D', 'reporte_planificaciones.pdf');
?>
