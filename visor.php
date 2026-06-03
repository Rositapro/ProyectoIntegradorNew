<?php
// Visor de Documentos - SGD

require_once __DIR__ . '/includes/header.php';

// El $pdo y las variables de sesión ($empresa_id, etc.) se heredan de header.php

$id_documento = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id_documento <= 0) {
    echo "<div class='alert alert-danger font-sans'><i class='bi bi-exclamation-octagon-fill me-2'></i>ID de documento no especificado.</div>";
    require_once __DIR__ . '/includes/footer.php';
    exit();
}

try {
    // Consultar el documento validando estrictamente que pertenezca a la empresa del usuario
    $stmt = $pdo->prepare("
        SELECT * 
        FROM documento 
        WHERE iddocumento = :id AND empresaid = :empresa
    ");
    $stmt->execute([
        'id' => $id_documento,
        'empresa' => $empresa_id
    ]);
    $doc = $stmt->fetch();

    if (!$doc) {
        // Documento no encontrado o no pertenece a esta empresa
        echo "
        <div class='alert alert-danger font-sans py-4'>
            <h4 class='alert-heading'><i class='bi bi-shield-slash-fill me-2'></i>Acceso Denegado</h4>
            <p>El documento solicitado no existe o no tiene los permisos suficientes para visualizarlo dentro del entorno de su empresa (Multi-Tenant).</p>
            <hr>
            <a href='documentos.php' class='btn btn-elegant-primary btn-sm'><i class='bi bi-arrow-left me-1'></i>Volver al Panel</a>
        </div>";
        require_once __DIR__ . '/includes/footer.php';
        exit();
    }

    // Registrar la acción de visualización en la tabla logsconsultas
    $stmtLog = $pdo->prepare("
        INSERT INTO logsconsultas (idusuario, iddocumento, accion, empresaid) 
        VALUES (:usuario, :documento, 'visualizacion', :empresa)
    ");
    $stmtLog->execute([
        'usuario' => $_SESSION['idusuario'],
        'documento' => $id_documento,
        'empresa' => $empresa_id
    ]);

} catch (PDOException $e) {
    echo "<div class='alert alert-danger font-sans'>Error de base de datos: " . htmlspecialchars($e->getMessage()) . "</div>";
    require_once __DIR__ . '/includes/footer.php';
    exit();
}
?>

<div class="row font-sans">
    <!-- Panel Izquierdo: Información y Metadatos -->
    <div class="col-12 col-lg-4 mb-4">
        <div class="card-elegant h-100">
            <div class="card-elegant-header">
                <h5 class="m-0"><i class="bi bi-info-circle-fill me-2 text-accent"></i>Ficha de Control</h5>
            </div>
            <div class="card-elegant-body">
                <ul class="list-group list-group-flush" style="font-size: 0.95rem;">
                    <li class="list-group-item d-flex justify-content-between align-items-center py-3 bg-transparent">
                        <span class="text-muted">Código:</span>
                        <span class="badge bg-secondary font-sans"><?php echo htmlspecialchars($doc['codigo']); ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center py-3 bg-transparent">
                        <span class="text-muted">Versión actual:</span>
                        <span class="fw-bold text-dark"><?php echo htmlspecialchars($doc['version']); ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center py-3 bg-transparent">
                        <span class="text-muted">Norma Reguladora:</span>
                        <span class="badge badge-status badge-iso"><?php echo htmlspecialchars($doc['idiso']); ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center py-3 bg-transparent">
                        <span class="text-muted">Estado del Documento:</span>
                        <?php if ($doc['estado'] === 'vigente'): ?>
                            <span class="badge badge-status badge-vigente">Vigente</span>
                        <?php else: ?>
                            <span class="badge badge-status badge-obsoleto">Obsoleto</span>
                        <?php endif; ?>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center py-3 bg-transparent">
                        <span class="text-muted">Tenant / ID Empresa:</span>
                        <span class="badge bg-dark font-sans"><?php echo htmlspecialchars($doc['empresaid']); ?></span>
                    </li>
                </ul>

                <div class="mt-4 pt-3 border-top border-light d-flex flex-column gap-2">
                    <a href="descargar.php?id=<?php echo $doc['iddocumento']; ?>" class="btn btn-elegant-accent w-100 d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-download"></i> Descargar Documento
                    </a>
                    <a href="sugerencia.php?id=<?php echo $doc['iddocumento']; ?>" class="btn btn-elegant-outline w-100 d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-chat-left-text"></i> Enviar Sugerencia
                    </a>
                    <a href="documentos.php" class="btn btn-sm btn-link text-center text-muted mt-2">
                        <i class="bi bi-arrow-left me-1"></i> Volver a Documentos
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Panel Derecho: Visor de Contenido -->
    <div class="col-12 col-lg-8 mb-4">
        <div class="card-elegant position-relative overflow-hidden h-100">
            <div class="card-elegant-header d-flex justify-content-between align-items-center bg-white border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-file-text-fill text-warning fs-4"></i>
                    <div>
                        <h5 class="m-0" style="font-size: 1.1rem;"><?php echo htmlspecialchars($doc['titulodocumento']); ?></h5>
                        <small class="text-muted font-sans" style="font-size: 0.75rem;">Visor Oficial de Calidad y Procesos</small>
                    </div>
                </div>
                <div>
                    <span class="badge bg-light text-dark border font-sans" style="font-size: 0.8rem;">Modo de Visualización Segura</span>
                </div>
            </div>
            
            <div class="card-elegant-body p-4 position-relative" style="background-color: #faf9f6; min-height: 450px;">
                <!-- Marca de agua dinámica de seguridad multi-tenant -->
                <div class="visor-watermark">
                    CONFIDENCIAL - EMPRESA <?php echo htmlspecialchars($empresa_id); ?><br>
                    USUARIO: <?php echo htmlspecialchars($_SESSION['idusuario']); ?>
                </div>

                <div class="visor-container position-relative z-1 shadow-sm d-flex flex-column justify-content-between">
                    <div>
                        <!-- Encabezado de Documento Académico -->
                        <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom border-secondary-subtle font-sans" style="font-size: 0.8rem;">
                            <div>
                                <strong>SGD - CORPORATIVO</strong><br>
                                Sistema de Gestión de la Calidad
                            </div>
                            <div class="text-end">
                                <strong>Código:</strong> <?php echo htmlspecialchars($doc['codigo']); ?><br>
                                <strong>Versión:</strong> <?php echo htmlspecialchars($doc['version']); ?>
                            </div>
                        </div>

                        <!-- Título principal -->
                        <div class="text-center my-4">
                            <h3 class="font-title mb-2"><?php echo htmlspecialchars($doc['titulodocumento']); ?></h3>
                            <span class="badge badge-status badge-iso mb-3"><?php echo htmlspecialchars($doc['idiso']); ?></span>
                        </div>

                        <!-- Texto Simulado del documento o contenido dinámico -->
                        <div class="document-content my-4 text-justify" style="font-size: 1rem; color: #4a3e3d;">
                            <p><strong>1. OBJETO Y ALCANCE</strong><br>
                            Este documento establece los lineamientos generales y específicos relacionados con el cumplimiento de la norma 
                            <strong><?php echo htmlspecialchars($doc['idiso']); ?></strong> dentro de la organización. Su aplicación es obligatoria para todo el personal autorizado y colaboradores asociados.</p>

                            <p><strong>2. RESPONSABILIDADES</strong><br>
                            La implementación y control de este procedimiento es responsabilidad del Oficial de Cumplimiento asignado al departamento correspondiente de la <strong>Empresa con ID <?php echo htmlspecialchars($doc['empresaid']); ?></strong>.</p>

                            <p><strong>3. DESARROLLO DEL PROCESO</strong><br>
                            Los procesos descritos en este manual técnico deben ser revisados anualmente o en su defecto cuando surja una actualización de versión enviada por el módulo de integración correspondiente.</p>
                        </div>
                    </div>

                    <!-- Pie de página de Control de Calidad -->
                    <div class="pt-3 mt-4 border-top border-secondary-subtle d-flex justify-content-between align-items-center font-sans text-muted" style="font-size: 0.75rem;">
                        <span>DOCUMENTO EMITIDO POR LA DIRECCIÓN DE CALIDAD</span>
                        <span>Página 1 de 1</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
