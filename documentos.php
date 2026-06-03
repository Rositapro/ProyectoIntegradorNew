<?php
// Dashboard Principal: Gestión Documental Multi-tenencia (Listado y Filtros)

require_once __DIR__ . '/includes/header.php';

// El $pdo y las variables de sesión ($empresa_id, etc.) se heredan de header.php

// 1. Obtener estadísticas de la empresa actual
try {
    // Total de documentos
    $stmt = $pdo->prepare("SELECT COUNT(*) AS total FROM documento WHERE empresaid = :empresa");
    $stmt->execute(['empresa' => $empresa_id]);
    $stat_total = $stmt->fetch()['total'];

    // Documentos vigentes
    $stmt = $pdo->prepare("SELECT COUNT(*) AS total FROM documento WHERE empresaid = :empresa AND estado = 'vigente'");
    $stmt->execute(['empresa' => $empresa_id]);
    $stat_vigentes = $stmt->fetch()['total'];

    // Documentos obsoletos
    $stmt = $pdo->prepare("SELECT COUNT(*) AS total FROM documento WHERE empresaid = :empresa AND estado = 'obsoleto'");
    $stmt->execute(['empresa' => $empresa_id]);
    $stat_obsoletos = $stmt->fetch()['total'];

    // Total sugerencias
    $stmt = $pdo->prepare("SELECT COUNT(*) AS total FROM sugerencias WHERE empresaid = :empresa");
    $stmt->execute(['empresa' => $empresa_id]);
    $stat_sugerencias = $stmt->fetch()['total'];

    // Obtener normas ISO distintas de los documentos de la empresa actual para el filtro
    $stmt = $pdo->prepare("SELECT DISTINCT idiso FROM documento WHERE empresaid = :empresa ORDER BY idiso ASC");
    $stmt->execute(['empresa' => $empresa_id]);
    $lista_isos = $stmt->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    echo "<div class='alert alert-danger font-sans'>Error al cargar estadísticas: " . htmlspecialchars($e->getMessage()) . "</div>";
    $stat_total = $stat_vigentes = $stat_obsoletos = $stat_sugerencias = 0;
    $lista_isos = [];
}

// 2. Procesar filtros
$filtro_iso = isset($_GET['filtro_iso']) ? trim($_GET['filtro_iso']) : '';
$filtro_estado = isset($_GET['filtro_estado']) ? trim($_GET['filtro_estado']) : '';

// 3. Consultar documentos filtrados (Estricto por empresaid)
try {
    $sql = "SELECT * FROM documento WHERE empresaid = :empresa";
    $params = ['empresa' => $empresa_id];

    if (!empty($filtro_iso)) {
        $sql .= " AND idiso = :iso";
        $params['iso'] = $filtro_iso;
    }

    if (!empty($filtro_estado)) {
        $sql .= " AND estado = :estado";
        $params['estado'] = $filtro_estado;
    }

    // Ordenar por código y versión de forma descendente para ver la última versión primero
    $sql .= " ORDER BY codigo ASC, version DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $documentos = $stmt->fetchAll();

} catch (PDOException $e) {
    echo "<div class='alert alert-danger font-sans'>Error al cargar documentos: " . htmlspecialchars($e->getMessage()) . "</div>";
    $documentos = [];
}
?>

<div class="row mb-4 font-sans">
    <div class="col-12 col-md-6 col-lg-3">
        <div class="card-elegant stat-card p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-muted mb-1 text-uppercase fw-semibold" style="font-size: 0.8rem;">Total Documentos</h6>
                    <div class="stat-val"><?php echo $stat_total; ?></div>
                </div>
                <div class="fs-1 text-muted opacity-50"><i class="bi bi-file-earmark-text"></i></div>
            </div>
        </div>
    </div>
    
    <div class="col-12 col-md-6 col-lg-3">
        <div class="card-elegant stat-card p-3" style="border-left-color: var(--color-vigente-text) !important;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-muted mb-1 text-uppercase fw-semibold" style="font-size: 0.8rem;">Vigentes</h6>
                    <div class="stat-val text-success"><?php echo $stat_vigentes; ?></div>
                </div>
                <div class="fs-1 text-success opacity-50"><i class="bi bi-check-circle-fill"></i></div>
            </div>
        </div>
    </div>
    
    <div class="col-12 col-md-6 col-lg-3">
        <div class="card-elegant stat-card p-3" style="border-left-color: var(--color-obsoleto-text) !important;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-muted mb-1 text-uppercase fw-semibold" style="font-size: 0.8rem;">Obsoletos</h6>
                    <div class="stat-val text-danger"><?php echo $stat_obsoletos; ?></div>
                </div>
                <div class="fs-1 text-danger opacity-50"><i class="bi bi-x-circle-fill"></i></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-6 col-lg-3">
        <div class="card-elegant stat-card p-3" style="border-left-color: #805ad5 !important;">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-muted mb-1 text-uppercase fw-semibold" style="font-size: 0.8rem;">Sugerencias</h6>
                    <div class="stat-val" style="color: #805ad5;"><?php echo $stat_sugerencias; ?></div>
                </div>
                <div class="fs-1 text-primary opacity-50" style="color: #805ad5 !important;"><i class="bi bi-chat-right-quote-fill"></i></div>
            </div>
        </div>
    </div>
</div>

<!-- Panel de Filtros -->
<div class="card-elegant mb-4 font-sans">
    <div class="card-elegant-header">
        <h5 class="m-0" style="font-size: 1.1rem; font-weight: 600;"><i class="bi bi-funnel-fill me-2 text-warning"></i>Filtros de Búsqueda</h5>
    </div>
    <div class="card-elegant-body">
        <form method="GET" action="documentos.php" class="row g-3">
            <div class="col-12 col-md-4">
                <label for="filtro_iso" class="form-label form-label-elegant">Norma ISO</label>
                <select name="filtro_iso" id="filtro_iso" class="form-select form-control-elegant">
                    <option value="">-- Todas las Normas --</option>
                    <?php foreach ($lista_isos as $iso): ?>
                        <option value="<?php echo htmlspecialchars($iso); ?>" <?php echo ($filtro_iso === $iso) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($iso); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-12 col-md-4">
                <label for="filtro_estado" class="form-label form-label-elegant">Estado</label>
                <select name="filtro_estado" id="filtro_estado" class="form-select form-control-elegant">
                    <option value="">-- Todos los Estados --</option>
                    <option value="vigente" <?php echo ($filtro_estado === 'vigente') ? 'selected' : ''; ?>>Vigente</option>
                    <option value="obsoleto" <?php echo ($filtro_estado === 'obsoleto') ? 'selected' : ''; ?>>Obsoleto</option>
                </select>
            </div>
            
            <div class="col-12 col-md-4 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-elegant-primary flex-grow-1">
                    <i class="bi bi-search me-1"></i> Filtrar
                </button>
                <a href="documentos.php" class="btn btn-elegant-outline">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Listado de Documentos -->
<div class="card-elegant">
    <div class="card-elegant-header d-flex justify-content-between align-items-center">
        <h5 class="m-0"><i class="bi bi-file-earmark-pdf-fill me-2 text-primary"></i>Documentos Registrados</h5>
        <span class="badge badge-iso">Total Filtrados: <?php echo count($documentos); ?></span>
    </div>
    
    <div class="table-responsive">
        <table class="table-elegant">
            <thead>
                <tr>
                    <th style="width: 80px;">ID</th>
                    <th>Título del Documento</th>
                    <th style="width: 120px;">Código</th>
                    <th style="width: 100px;">Versión</th>
                    <th style="width: 140px;">Norma ISO</th>
                    <th style="width: 120px;">Estado</th>
                    <th style="width: 150px;" class="text-center">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($documentos) > 0): ?>
                    <?php foreach ($documentos as $doc): ?>
                        <tr>
                            <td class="font-sans text-muted">#<?php echo $doc['iddocumento']; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($doc['titulodocumento']); ?></strong>
                            </td>
                            <td class="font-sans"><code><?php echo htmlspecialchars($doc['codigo']); ?></code></td>
                            <td class="font-sans text-center"><?php echo htmlspecialchars($doc['version']); ?></td>
                            <td>
                                <span class="badge badge-status badge-iso"><?php echo htmlspecialchars($doc['idiso']); ?></span>
                            </td>
                            <td>
                                <?php if ($doc['estado'] === 'vigente'): ?>
                                    <span class="badge badge-status badge-vigente">
                                        <i class="bi bi-patch-check-fill me-1"></i> Vigente
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-status badge-obsoleto">
                                        <i class="bi bi-slash-circle me-1"></i> Obsoleto
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex justify-content-center gap-2">
                                    <!-- Ojito para Visualizar -->
                                    <a href="visor.php?id=<?php echo $doc['iddocumento']; ?>" 
                                       class="btn-action-table" 
                                       title="Visualizar documento"
                                       id="btn-ver-<?php echo $doc['iddocumento']; ?>">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    
                                    <!-- Descargar -->
                                    <a href="descargar.php?id=<?php echo $doc['iddocumento']; ?>" 
                                       class="btn-action-table download-btn" 
                                       title="Descargar archivo"
                                       id="btn-descarga-<?php echo $doc['iddocumento']; ?>">
                                        <i class="bi bi-download"></i>
                                    </a>
                                    
                                    <!-- Sugerencia -->
                                    <a href="sugerencia.php?id=<?php echo $doc['iddocumento']; ?>" 
                                       class="btn-action-table" 
                                       title="Emitir sugerencia"
                                       id="btn-sugerencia-<?php echo $doc['iddocumento']; ?>"
                                       style="border-color: #805ad5; color: #805ad5;">
                                        <i class="bi bi-chat-left-text"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 font-sans text-muted">
                            <i class="bi bi-folder-x fs-1 d-block mb-3"></i>
                            No se encontraron documentos registrados para esta empresa o con los filtros seleccionados.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
