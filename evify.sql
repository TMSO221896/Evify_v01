-- ===================================================================
-- BASE DE DATOS EVIFY_DB (Versión con Roles Flexibles)
-- ===================================================================

DROP DATABASE IF EXISTS evify_db;
CREATE DATABASE evify_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE evify_db;

-- =====================================
-- 1. TABLAS DE CATÁLOGO (INDEPENDIENTES)
-- =====================================

CREATE TABLE configuracion_general (
    id_configuracion INT AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único de la configuración',
    nombre_sitio TEXT NOT NULL COMMENT 'Nombre del sitio',
    logo TEXT COMMENT 'URL del logo del sitio',
    comision_plataforma DECIMAL(5,2) NOT NULL COMMENT 'Comisión de la plataforma en porcentaje',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de actualización'
);

CREATE TABLE catalogo_politicas_pago (
    id_politica_pago INT AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único de la política de pago',
    nombre VARCHAR(150) NOT NULL COMMENT 'Nombre de la política de pago',
    descripcion TEXT COMMENT 'Descripción de la política de pago',
    estado ENUM('activo', 'inactivo') DEFAULT 'activo' COMMENT 'Estado de la política de pago',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de actualización'
);

CREATE TABLE catalogo_politicas_cancelacion (
    id_politica_cancelacion INT AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único de la política de cancelación',
    nombre VARCHAR(150) NOT NULL COMMENT 'Nombre de la política de cancelación',
    dias_anticipacion_minimos INT NOT NULL COMMENT 'Días de anticipación mínimos para la cancelación',
    porcentaje_reembolso INT NOT NULL COMMENT 'Porcentaje de reembolso en caso de cancelación',
    descripcion TEXT COMMENT 'Descripción de la política de cancelación',
    estado ENUM('activo', 'inactivo') DEFAULT 'activo' COMMENT 'Estado de la política de cancelación',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de actualización'
);

CREATE TABLE categorias (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único de la categoría',
    nombre VARCHAR(100) NOT NULL UNIQUE COMMENT 'Nombre de la categoría',
    descripcion TEXT COMMENT 'Descripción de la categoría',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de actualización'
);

CREATE TABLE idiomas (
    id_idioma INT AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único del idioma',
    nombre VARCHAR(100) NOT NULL UNIQUE COMMENT 'Nombre del idioma',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de actualización'
);

CREATE TABLE caracteristicas (
    id_caracteristica INT AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único de la característica',
    nombre VARCHAR(100) NOT NULL UNIQUE COMMENT 'Nombre de la característica',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de actualización'
);

-- =====================================
-- 2. TABLAS DE USUARIOS Y ROLES
-- =====================================

-- TABLA `users` REESCRITA Y LIMPIA
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único del usuario',
    name VARCHAR(150) NOT NULL COMMENT 'Nombre completo del usuario',
    email VARCHAR(150) UNIQUE NOT NULL COMMENT 'Correo electrónico (debe ser único)',
    password VARCHAR(255) NOT NULL COMMENT 'Contraseña encriptada (hash)',
    email_verified_at TIMESTAMP NULL,
    remember_token VARCHAR(100) NULL,
    telefono VARCHAR(20),
    edad INT,
    sexo ENUM('masculino', 'femenino', 'otro'),
    biografia TEXT,
    latitud DECIMAL(10, 8),
    longitud DECIMAL(11, 8),
    direccion VARCHAR(255),
    redes_sociales TEXT,
    foto_perfil VARCHAR(255),
    estado ENUM('activo', 'suspendido') DEFAULT 'activo',
    -- Campos para 2FA
    two_factor_enabled TINYINT(1) DEFAULT 0,
    two_factor_confirmed_at TIMESTAMP NULL,
    two_factor_secret VARCHAR(255) NULL,
    two_factor_recovery_codes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- NUEVA TABLA `roles`
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE COMMENT 'Ej: anfitrion, proveedor, administrador',
    descripcion TEXT NULL COMMENT 'Explicación del propósito del rol',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de actualización' 
);

-- NUEVA TABLA PIVOTE `role_user`
CREATE TABLE role_user (
    id INT AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único de la asignación',
    user_id INT NOT NULL COMMENT 'ID del usuario',
    role_id INT NOT NULL COMMENT 'ID del rol',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de actualización',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
);

-- NUEVA TABLA `perfiles_proveedor`
CREATE TABLE perfiles_proveedor (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE COMMENT 'ID del usuario al que pertenece este perfil',
    empresa VARCHAR(150) COMMENT 'Nombre de la empresa a la que pertenece (opcional)',
    anios_experiencia INT COMMENT 'Años de experiencia del proveedor',
    contacto_telefono VARCHAR(20) COMMENT 'Número de teléfono de contacto del proveedor',
    descripcion TEXT COMMENT 'Descripción del proveedor',
    estado_verificacion ENUM('no_verificado', 'en_proceso', 'verificado') DEFAULT 'no_verificado',
    fecha_verificacion TIMESTAMP NULL COMMENT 'Fecha de verificación',
    foto_empresa VARCHAR(255) NULL COMMENT 'URL de la imagen de la empresa',
    sitio_web VARCHAR(255) NULL COMMENT 'URL del sitio web del proveedor',
    latitud DECIMAL(10, 8) NULL COMMENT 'Latitud de la ubicación del proveedor',
    longitud DECIMAL(11, 8) NULL COMMENT 'Longitud de la ubicación del proveedor',
    direccion VARCHAR(255) NULL COMMENT 'Dirección física del proveedor',
    fk_id_politica_pago INT NULL COMMENT 'ID de la política de pago',
    fk_id_politica_cancelacion INT NULL COMMENT 'ID de la política de cancelación',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de actualización',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (fk_id_politica_pago) REFERENCES catalogo_politicas_pago(id_politica_pago),
    FOREIGN KEY (fk_id_politica_cancelacion) REFERENCES catalogo_politicas_cancelacion(id_politica_cancelacion)
);


-- =====================================
-- 3. TABLA PRINCIPAL `servicios`
-- =====================================

CREATE TABLE servicios (
    id_servicio INT AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único del servicio',
    fk_id_categoria INT NOT NULL COMMENT 'ID de la categoría del servicio',
    fk_id_user INT NOT NULL COMMENT 'ID del usuario proveedor que ofrece el servicio',
    nombre VARCHAR(150) NOT NULL COMMENT 'Nombre del servicio',
    descripcion TEXT NOT NULL COMMENT 'Descripción del servicio',
    estado ENUM('activo', 'inactivo', 'en_revision') NOT NULL DEFAULT 'en_revision',
    tipo_cotizacion ENUM('por_invitados', 'por_horas') NOT NULL,
    precio DECIMAL(10,2) NOT NULL COMMENT 'Precio del servicio',
    anticipacion_valor INT NOT NULL COMMENT 'Valor de anticipación requerido para reservas',
    anticipacion_unidad ENUM('dias', 'semanas', 'meses') NOT NULL,
    recuperacion_valor INT NULL COMMENT 'Valor de tiempo para recuperación entre eventos',
    recuperacion_unidad ENUM('dias', 'semanas', 'meses') NULL,
    eventos_simultaneos INT NOT NULL DEFAULT 1 COMMENT 'Número de eventos que puede manejar al mismo tiempo',
    incluye_transporte BOOLEAN NOT NULL DEFAULT false,
    invitados_min INT NULL COMMENT 'Número mínimo de invitados',
    invitados_max INT NULL COMMENT 'Número máximo de invitados',
    duracion_fija_horas INT NULL COMMENT 'Duración fija en horas',
    duracion_min_horas INT NULL COMMENT 'Duración mínima en horas',
    duracion_max_horas INT NULL COMMENT 'Duración máxima en horas',
    calificacion DECIMAL(2,1) NOT NULL DEFAULT 0 COMMENT 'Calificación del servicio',
    total_reservas INT NOT NULL DEFAULT 0 COMMENT 'Total de reservas realizadas',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de actualización',
    FOREIGN KEY (fk_id_categoria) REFERENCES categorias(id_categoria),
    FOREIGN KEY (fk_id_user) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================================
-- 4. TABLAS DEPENDIENTES Y COMPLEMENTARIAS
-- =====================================

CREATE TABLE zonas_cobertura_servicio (
    id_zona INT AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único de la zona de cobertura',
    fk_id_servicio INT NOT NULL COMMENT 'ID del servicio asociado',
    latitud_centro DECIMAL(10, 8) NOT NULL COMMENT 'Latitud del centro de la zona',
    longitud_centro DECIMAL(11, 8) NOT NULL COMMENT 'Longitud del centro de la zona',
    radio_km DECIMAL(5, 2) NOT NULL COMMENT 'Radio de cobertura en kilómetros',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de actualización',
    FOREIGN KEY (fk_id_servicio) REFERENCES servicios(id_servicio) ON DELETE CASCADE
);

CREATE TABLE imagenes_servicios (
    id_imagen INT AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único de la imagen',
    fk_id_servicio INT NOT NULL COMMENT 'ID del servicio asociado',
    url_imagen VARCHAR(255) NOT NULL COMMENT 'URL de la imagen',
    descripcion TEXT COMMENT 'Descripción de la imagen',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de actualización',
    FOREIGN KEY (fk_id_servicio) REFERENCES servicios(id_servicio) ON DELETE CASCADE
);

CREATE TABLE portafolio (
    id_portafolio INT AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único del portafolio',
    fk_id_user INT NOT NULL COMMENT 'ID del usuario propietario',
    url_imagen VARCHAR(255) NOT NULL COMMENT 'URL de la imagen',
    descripcion TEXT COMMENT 'Descripción de la imagen',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de actualización',
    FOREIGN KEY (fk_id_user) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE certificaciones (
    id_certificacion INT AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único de la certificación',
    fk_id_user INT NOT NULL COMMENT 'ID del usuario propietario',
    titulo VARCHAR(150) NOT NULL COMMENT 'Título de la certificación',
    descripcion TEXT COMMENT 'Descripción de la certificación',
    archivo_url VARCHAR(255) COMMENT 'URL del archivo de la certificación',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de actualización',
    FOREIGN KEY (fk_id_user) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE user_idiomas (
    id_user_idioma INT AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único del registro de idioma del usuario',
    fk_id_user INT NOT NULL COMMENT 'ID del usuario',
    fk_id_idioma INT NOT NULL COMMENT 'ID del idioma',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de actualización',
    FOREIGN KEY (fk_id_user) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (fk_id_idioma) REFERENCES idiomas(id_idioma) ON DELETE CASCADE
);

CREATE TABLE user_caracteristicas (
    id_user_caracteristica INT AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único del registro de característica del usuario',
    fk_id_user INT NOT NULL COMMENT 'ID del usuario',
    fk_id_caracteristica INT NOT NULL COMMENT 'ID de la característica',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de actualización',
    FOREIGN KEY (fk_id_user) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (fk_id_caracteristica) REFERENCES caracteristicas(id_caracteristica) ON DELETE CASCADE
);

CREATE TABLE favoritos (
    id_favorito INT AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único del favorito',
    fk_id_user INT NOT NULL COMMENT 'ID del usuario',
    fk_id_servicio INT NOT NULL COMMENT 'ID del servicio',
    nombre_coleccion VARCHAR(150) DEFAULT 'Mis favoritos' COMMENT 'Nombre de la colección',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de actualización',
    FOREIGN KEY (fk_id_user) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (fk_id_servicio) REFERENCES servicios(id_servicio) ON DELETE CASCADE
);

CREATE TABLE metodos_pago (
    id_metodo_pago INT AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único del método de pago',
    fk_id_user INT NOT NULL COMMENT 'ID del usuario',
    tipo_pago ENUM('tarjeta_credito','tarjeta_debito','paypal','transferencia') NOT NULL COMMENT 'Tipo de pago',
    estado_pago ENUM('activo','inactivo') DEFAULT 'activo' COMMENT 'Estado del pago',
    titular VARCHAR(150) COMMENT 'Nombre del titular',
    numero_cuenta VARCHAR(50) COMMENT 'Número de cuenta',
    banco VARCHAR(100) COMMENT 'Nombre del banco',
    fecha_vencimiento DATE NULL COMMENT 'Fecha de vencimiento',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de actualización',
    FOREIGN KEY (fk_id_user) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE metodos_cobro (
    id_metodo_cobro INT AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único del método de cobro',
    fk_id_user INT NOT NULL COMMENT 'ID del usuario',
    banco VARCHAR(100) NOT NULL COMMENT 'Nombre del banco',
    clabe VARCHAR(18) NOT NULL UNIQUE COMMENT 'CLABE del banco',
    titular VARCHAR(150) NOT NULL COMMENT 'Nombre del titular',
    es_predeterminado TINYINT(1) DEFAULT 0 COMMENT '¿Es el método de cobro predeterminado?',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de actualización',
    FOREIGN KEY (fk_id_user) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE posts (
    id_post INT AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único del post',
    fk_id_user_admin INT NOT NULL COMMENT 'ID del usuario administrador',
    titulo VARCHAR(255) NOT NULL COMMENT 'Título del post',
    contenido MEDIUMTEXT NOT NULL COMMENT 'Contenido del post',
    url_imagen_portada VARCHAR(255) NULL COMMENT 'URL de la imagen de portada',
    estado ENUM('borrador', 'publicado', 'archivado') DEFAULT 'borrador' COMMENT 'Estado del post',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de actualización',
    FOREIGN KEY (fk_id_user_admin) REFERENCES users(id)
);

CREATE TABLE notificaciones (
    id_notificacion INT AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único de la notificación',
    fk_id_user INT NOT NULL COMMENT 'ID del usuario',
    tipo ENUM('nueva_solicitud', 'estado_solicitud', 'nuevo_mensaje', 'pago_confirmado', 'nueva_calificacion') NOT NULL COMMENT 'Tipo de notificación',
    mensaje VARCHAR(255) NOT NULL COMMENT 'Mensaje de la notificación',
    url_destino VARCHAR(255) NULL COMMENT 'URL de destino de la notificación',
    leido TINYINT(1) DEFAULT 0 COMMENT '¿La notificación ha sido leída?',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de actualización',
    FOREIGN KEY (fk_id_user) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================================
-- 5. TABLA DE TRANSACCIONES `solicitud_servicio`
-- =====================================
CREATE TABLE evento (
    id_evento INT AUTO_INCREMENT PRIMARY KEY,
    fk_id_user INT NOT NULL COMMENT 'Cliente dueño del evento',
    nombre_evento VARCHAR(150) NOT NULL,
    descripcion TEXT NULL,
    fecha_evento DATE NOT NULL,
    hora_evento TIME NOT NULL,
    latitud_evento DECIMAL(10,8) NOT NULL,
    longitud_evento DECIMAL(11,8) NOT NULL,
    direccion VARCHAR(255) NULL,
    estado ENUM('borrador','enviado','confirmado','cancelado') DEFAULT 'borrador',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (fk_id_user) REFERENCES users(id)
);

CREATE TABLE solicitud_servicio (
    id_solicitud INT AUTO_INCREMENT PRIMARY KEY,
    fk_id_evento INT NOT NULL,
    fk_id_servicio INT NOT NULL,
    cantidad INT NOT NULL DEFAULT 1,
    precio_unitario DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    tipo_cotizacion ENUM('reservacion','cotizacion') NOT NULL,
    estado ENUM('cotizando','aceptada','rechazada','en_progreso','finalizado','cancelado') DEFAULT 'cotizando',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (fk_id_evento) REFERENCES evento(id_evento) ON DELETE CASCADE,
    FOREIGN KEY (fk_id_servicio) REFERENCES servicios(id_servicio)
);


-- =====================================
-- 6. TABLAS FINALES (DEPENDIENTES DE `solicitud_servicio`)
-- =====================================

CREATE TABLE mensajes (
    id_mensaje INT AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único del mensaje',
    fk_id_solicitud INT NOT NULL COMMENT 'ID de la solicitud',
    fk_id_emisor INT NOT NULL COMMENT 'ID del emisor',
    fk_id_receptor INT NOT NULL COMMENT 'ID del receptor',
    contenido TEXT NOT NULL COMMENT 'Contenido del mensaje',
    leido TINYINT(1) DEFAULT 0 COMMENT '¿El mensaje ha sido leído?',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de actualización',
    FOREIGN KEY (fk_id_solicitud) REFERENCES solicitud_servicio(id_solicitud) ON DELETE CASCADE,
    FOREIGN KEY (fk_id_emisor) REFERENCES users(id),
    FOREIGN KEY (fk_id_receptor) REFERENCES users(id)
);

CREATE TABLE pagos (
    id_pago INT AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único del pago',
    fk_id_solicitud INT NOT NULL COMMENT 'ID de la solicitud',
    fk_id_user INT NOT NULL COMMENT 'ID del usuario',
    fk_id_metodo_pago INT NOT NULL COMMENT 'ID del método de pago',
    monto DECIMAL(10,2) NOT NULL COMMENT 'Monto del pago',
    fecha_pago DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha del pago',
    estado_pago ENUM('pendiente','completado','fallido','reembolsado') DEFAULT 'pendiente' COMMENT 'Estado del pago',
    referencia_pago VARCHAR(100) COMMENT 'Referencia del pago',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de actualización',
    FOREIGN KEY (fk_id_solicitud) REFERENCES solicitud_servicio(id_solicitud),
    FOREIGN KEY (fk_id_user) REFERENCES users(id),
    FOREIGN KEY (fk_id_metodo_pago) REFERENCES metodos_pago(id_metodo_pago)
);

CREATE TABLE opiniones_servicio (
    id_opinion_servicio INT AUTO_INCREMENT PRIMARY KEY COMMENT 'ID único de la opinión del servicio',
    fk_id_solicitud INT NOT NULL COMMENT 'ID de la solicitud',
    fk_id_user INT NOT NULL COMMENT 'ID del usuario',
    calificacion INT CHECK (calificacion BETWEEN 1 AND 5) COMMENT 'Calificación del servicio',
    comentario TEXT COMMENT 'Comentario sobre el servicio',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de actualización',
    FOREIGN KEY (fk_id_solicitud) REFERENCES solicitud_servicio(id_solicitud),
    FOREIGN KEY (fk_id_user) REFERENCES users(id)
);

CREATE TABLE two_factor_codes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    code VARCHAR(6) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- TABLA `trusted_devices`
CREATE TABLE trusted_devices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(255) NOT NULL,
    device VARCHAR(255) NULL,
    last_used_at TIMESTAMP NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);