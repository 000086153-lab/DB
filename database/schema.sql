CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    rol ENUM('administrador', 'vendedor') NOT NULL DEFAULT 'vendedor',
    activo TINYINT(1) NOT NULL DEFAULT 1,
    ultimo_acceso DATETIME NULL,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuarios_email (email),
    KEY idx_usuarios_rol_activo (rol, activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS Registro_Usuarios (
    ID_Cliente INT UNSIGNED NOT NULL AUTO_INCREMENT,
    Nombre VARCHAR(100) NOT NULL,
    Nombre_Empresa VARCHAR(150) NULL,
    Tipo_Cliente VARCHAR(60) NOT NULL,
    Correo_Contacto VARCHAR(190) NOT NULL,
    Red_Social_Principal VARCHAR(60) NOT NULL DEFAULT 'No especificada',
    Telefono VARCHAR(20) NOT NULL,
    Servicio_Interes VARCHAR(120) NOT NULL,
    Estado ENUM('nuevo', 'contactado', 'calificado', 'convertido', 'descartado') NOT NULL DEFAULT 'nuevo',
    Asignado_A INT UNSIGNED NULL,
    Notas TEXT NULL,
    Fecha_Registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    Actualizado_En TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (ID_Cliente),
    KEY idx_prospectos_fecha (Fecha_Registro),
    KEY idx_prospectos_estado (Estado),
    KEY idx_prospectos_correo (Correo_Contacto),
    KEY idx_prospectos_asignado (Asignado_A),
    CONSTRAINT fk_prospectos_usuario FOREIGN KEY (Asignado_A) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ventas (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    prospecto_id INT UNSIGNED NULL,
    cliente_nombre VARCHAR(150) NOT NULL,
    concepto VARCHAR(180) NOT NULL,
    monto DECIMAL(12,2) NOT NULL DEFAULT 0,
    estado ENUM('prospecto', 'cotizada', 'cerrada', 'cancelada') NOT NULL DEFAULT 'prospecto',
    fecha_venta DATE NOT NULL,
    vendedor_id INT UNSIGNED NOT NULL,
    notas TEXT NULL,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_ventas_fecha_estado (fecha_venta, estado),
    KEY idx_ventas_vendedor (vendedor_id),
    KEY idx_ventas_prospecto (prospecto_id),
    CONSTRAINT fk_ventas_vendedor FOREIGN KEY (vendedor_id) REFERENCES usuarios(id) ON DELETE RESTRICT,
    CONSTRAINT fk_ventas_prospecto FOREIGN KEY (prospecto_id) REFERENCES Registro_Usuarios(ID_Cliente) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auditoria (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id INT UNSIGNED NULL,
    accion VARCHAR(80) NOT NULL,
    entidad VARCHAR(60) NOT NULL,
    entidad_id VARCHAR(60) NULL,
    detalles JSON NULL,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_auditoria_usuario_fecha (usuario_id, creado_en),
    CONSTRAINT fk_auditoria_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
