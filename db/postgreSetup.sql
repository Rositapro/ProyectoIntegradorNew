-- Base de Datos: sgd_db (PostgreSQL)
-- Script de inicialización y estructura

-- Eliminar tablas si existen para garantizar una recreación limpia
DROP TABLE IF EXISTS sugerencias CASCADE;
DROP TABLE IF EXISTS logsconsultas CASCADE;
DROP TABLE IF EXISTS documento CASCADE;
DROP TABLE IF EXISTS usuarios CASCADE;

-- 1. Tabla: usuarios
CREATE TABLE usuarios (
    idusuario VARCHAR(50) PRIMARY KEY,
    nombreusuario VARCHAR(100) NOT NULL,
    rol VARCHAR(50) NOT NULL, -- e.g. admin, colaborador, auditor
    empresaid INT NOT NULL
);

-- 2. Tabla: documento
CREATE TABLE documento (
    iddocumento SERIAL PRIMARY KEY,
    titulodocumento VARCHAR(255) NOT NULL,
    codigo VARCHAR(50) NOT NULL,
    version VARCHAR(20) NOT NULL,
    idiso VARCHAR(50) NOT NULL, -- e.g. ISO 9001, ISO 27001
    estado VARCHAR(20) NOT NULL CHECK (estado IN ('vigente', 'obsoleto')),
    empresaid INT NOT NULL,
    rutaarchivo VARCHAR(255) NULL
);

-- 3. Tabla: logsconsultas
CREATE TABLE logsconsultas (
    idlog SERIAL PRIMARY KEY,
    idusuario VARCHAR(50) NOT NULL,
    iddocumento INT NOT NULL,
    accion VARCHAR(50) NOT NULL CHECK (accion IN ('visualizacion', 'descarga', 'sugerencia')),
    empresaid INT NOT NULL,
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_logs_usuario FOREIGN KEY (idusuario) REFERENCES usuarios(idusuario) ON DELETE CASCADE,
    CONSTRAINT fk_logs_documento FOREIGN KEY (iddocumento) REFERENCES documento(iddocumento) ON DELETE CASCADE
);

-- 4. Tabla: sugerencias
CREATE TABLE sugerencias (
    idsugerencia SERIAL PRIMARY KEY,
    iddocumento INT NOT NULL,
    idusuario VARCHAR(50) NOT NULL,
    comentario TEXT NOT NULL,
    empresaid INT NOT NULL,
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_sugerencias_usuario FOREIGN KEY (idusuario) REFERENCES usuarios(idusuario) ON DELETE CASCADE,
    CONSTRAINT fk_sugerencias_documento FOREIGN KEY (iddocumento) REFERENCES documento(iddocumento) ON DELETE CASCADE
);

-- Indices para optimizar el filtrado multi-tenencia
CREATE INDEX idx_usuarios_empresa ON usuarios(empresaid);
CREATE INDEX idx_documento_empresa ON documento(empresaid);
CREATE INDEX idx_logs_empresa ON logsconsultas(empresaid);
CREATE INDEX idx_sugerencias_empresa ON sugerencias(empresaid);

-- ==========================================
-- DATOS SEMILLA (Seed Data)
-- ==========================================

-- Usuarios de Prueba (Sincronizados)
-- Empresa 1:
INSERT INTO usuarios (idusuario, nombreusuario, rol, empresaid) VALUES
('juan', 'Juan Pérez (Administrador)', 'admin', 1),
('ana', 'Ana Gómez (Colaborador)', 'colaborador', 1);

-- Empresa 2:
INSERT INTO usuarios (idusuario, nombreusuario, rol, empresaid) VALUES
('carlos', 'Carlos Ruíz (Administrador)', 'admin', 2),
('maria', 'María López (Colaborador)', 'colaborador', 2);

-- Documentos de Prueba
-- Empresa 1:
INSERT INTO documento (titulodocumento, codigo, version, idiso, estado, empresaid, rutaarchivo) VALUES
('Manual de Sistema de Gestión de Calidad', 'MC-001', '1.0', 'ISO 9001', 'vigente', 1, 'MC-001_v1.0.pdf'),
('Plan de Gestión de Seguridad de la Información', 'PSI-27', '2.0', 'ISO 27001', 'vigente', 1, 'PSI-27_v2.0.pdf'),
('Procedimiento de Auditorías Internas v1', 'PAI-09', '1.0', 'ISO 9001', 'obsoleto', 1, 'PAI-09_v1.0.pdf'),
('Procedimiento de Auditorías Internas v2', 'PAI-09', '2.0', 'ISO 9001', 'vigente', 1, 'PAI-09_v2.0.pdf');

-- Empresa 2:
INSERT INTO documento (titulodocumento, codigo, version, idiso, estado, empresaid, rutaarchivo) VALUES
('Manual de Gestión Ambiental Integrado', 'MGA-002', '1.0', 'ISO 14001', 'vigente', 2, 'MGA-002_v1.0.pdf'),
('Protocolo de Seguridad y Salud en el Trabajo', 'SST-45', '1.2', 'ISO 45001', 'vigente', 2, 'SST-45_v1.2.pdf');

-- Logs de Consultas Iniciales
INSERT INTO logsconsultas (idusuario, iddocumento, accion, empresaid, fecha) VALUES
('juan', 1, 'visualizacion', 1, NOW() - INTERVAL '2 days'),
('ana', 2, 'visualizacion', 1, NOW() - INTERVAL '1 day'),
('carlos', 5, 'visualizacion', 2, NOW() - INTERVAL '3 days');

-- Sugerencias Iniciales
INSERT INTO sugerencias (iddocumento, idusuario, comentario, empresaid, fecha) VALUES
(2, 'ana', 'Se propone revisar la sección 4.2 debido a cambios en la normativa local.', 1, NOW() - INTERVAL '12 hours'),
(5, 'maria', 'El plan ambiental debe ser adaptado para la nueva sucursal de logística.', 2, NOW() - INTERVAL '1 day');
