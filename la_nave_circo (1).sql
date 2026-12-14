-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 14-12-2026 a las 02:31:40
-- Versión del servidor: 10.11.19-MariaDB
-- Versión de PHP: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `la_nave_circo`
--
create database if not exists `la_nave_circo`;
use `la_nave_circo`;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `asistencias`
--

CREATE TABLE `asistencias` (
  `id_asistencia` int(11) NOT NULL,
  `id_taller` int(11) NOT NULL,
  `id_alumno` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `estado` enum('Presente','Ausente','Justificado') NOT NULL DEFAULT 'Presente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `entradas`
--

CREATE TABLE `entradas` (
  `id_entrada` int(11) NOT NULL,
  `id_evento` int(11) NOT NULL,
  `id_comprador` int(11) NOT NULL,
  `codigo_qr` varchar(100) NOT NULL,
  `cantidad` int(11) NOT NULL DEFAULT 1,
  `importe` decimal(10,2) NOT NULL DEFAULT 0.00,
  `estado` enum('Reservada','Pagada','Ingresado','Cancelada') NOT NULL DEFAULT 'Reservada',
  `fecha_reserva` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `equipamiento`
--

CREATE TABLE `equipamiento` (
  `id_equipo` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `categoria` varchar(60) NOT NULL,
  `fecha_adquisicion` date NOT NULL,
  `vida_util_horas` int(11) NOT NULL DEFAULT 500,
  `horas_uso_acumuladas` decimal(8,2) NOT NULL DEFAULT 0.00,
  `estado` enum('Optimo','Requiere Revision','Fuera de Servicio') NOT NULL DEFAULT 'Optimo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `equipamiento`
--

INSERT INTO `equipamiento` (`id_equipo`, `nombre`, `categoria`, `fecha_adquisicion`, `vida_util_horas`, `horas_uso_acumuladas`, `estado`) VALUES
(1, 'Tela Acrobática Roja 12m', 'Aéreo', '2025-03-10', 400, 145.00, 'Optimo'),
(2, 'Trapecio Fijo Acero + Cuerdas', 'Aéreo', '2024-08-15', 300, 275.00, 'Requiere Revision'),
(3, 'Colchoneta Caída Alta 20cm', 'Seguridad', '2025-01-20', 800, 210.00, 'Optimo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `eventos`
--

CREATE TABLE `eventos` (
  `id_evento` int(11) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `id_profesor` int(11) DEFAULT NULL,
  `ubicacion` varchar(120) NOT NULL DEFAULT 'Sala Principal - Galpón La Nave',
  `fecha_hora` datetime NOT NULL,
  `capacidad_maxima` int(11) NOT NULL DEFAULT 100,
  `precio` decimal(10,2) NOT NULL DEFAULT 0.00,
  `tipo_entrada` enum('Fija','Bono contribucion','A la gorra digital') NOT NULL DEFAULT 'Fija'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `eventos`
--

INSERT INTO `eventos` (`id_evento`, `nombre`, `descripcion`, `id_profesor`, `ubicacion`, `fecha_hora`, `capacidad_maxima`, `precio`, `tipo_entrada`) VALUES
(1, 'Varieté de Primavera en La Nave', 'Números aéreos, humor y música en vivo para toda la familia.', 1, 'Galpón Principal', '2026-12-12 21:00:00', 80, 5000.00, 'Fija'),
(2, 'Muestra Abierta de Talleres', 'Cierre de año a la gorra digital con participación de todos los grupos.', 2, 'Patio Cultural La Nave', '2026-12-19 19:30:00', 120, 0.00, 'A la gorra digital');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `inscripciones_talleres`
--

CREATE TABLE `inscripciones_talleres` (
  `id_inscripcion` int(11) NOT NULL,
  `id_alumno` int(11) NOT NULL,
  `id_taller` int(11) NOT NULL,
  `fecha_inscripcion` date NOT NULL,
  `estado` enum('Activo','Inactivo','Suspendido') NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `inscripciones_talleres`
--

INSERT INTO `inscripciones_talleres` (`id_inscripcion`, `id_alumno`, `id_taller`, `fecha_inscripcion`, `estado`) VALUES
(1, 4, 1, '2026-11-01', 'Activo'),
(2, 5, 2, '2026-11-02', 'Activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `mantenimientos`
--

CREATE TABLE `mantenimientos` (
  `id_mantenimiento` int(11) NOT NULL,
  `id_equipo` int(11) NOT NULL,
  `fecha_revision` date NOT NULL,
  `proxima_revision` date NOT NULL,
  `descripcion` text NOT NULL,
  `estado` enum('Realizado','Pendiente','Urgente') NOT NULL DEFAULT 'Realizado'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `mantenimientos`
--

INSERT INTO `mantenimientos` (`id_mantenimiento`, `id_equipo`, `fecha_revision`, `proxima_revision`, `descripcion`, `estado`) VALUES
(1, 2, '2026-10-01', '2026-12-05', 'Control de costuras y mosquetones de acero.', 'Pendiente');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pagos`
--

CREATE TABLE `pagos` (
  `id_pago` int(11) NOT NULL,
  `id_persona` int(11) NOT NULL,
  `id_taller` int(11) DEFAULT NULL,
  `id_entrada` int(11) DEFAULT NULL,
  `periodo` varchar(7) DEFAULT NULL COMMENT 'Formato YYYY-MM para cuotas mensuales',
  `monto` decimal(10,2) NOT NULL,
  `fecha_pago` datetime NOT NULL,
  `concepto` varchar(120) NOT NULL,
  `metodo_pago` enum('Efectivo','Mercado Pago','Transferencia') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `pagos`
--

INSERT INTO `pagos` (`id_pago`, `id_persona`, `id_taller`, `id_entrada`, `periodo`, `monto`, `fecha_pago`, `concepto`, `metodo_pago`) VALUES
(1, 4, 1, NULL, '2026-11', 14400.00, '2026-11-30 14:06:06', 'Cuota 2026-11 - Acrobacia en Telas (Desc. Socio 20%)', 'Efectivo'),
(2, 5, 2, NULL, '2026-11', 15000.00, '2026-11-30 14:06:08', 'Cuota 2026-11 - Malabares y Equilibrio', 'Efectivo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `participaciones_eventos`
--

CREATE TABLE `participaciones_eventos` (
  `id_participacion` int(11) NOT NULL,
  `id_evento` int(11) NOT NULL,
  `id_persona` int(11) NOT NULL,
  `rol_escena` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `personas`
--

CREATE TABLE `personas` (
  `id_persona` int(11) NOT NULL,
  `nombre` varchar(80) NOT NULL,
  `apellido` varchar(80) NOT NULL,
  `dni` varchar(20) DEFAULT NULL,
  `email` varchar(120) NOT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `contacto_emergencia` varchar(120) DEFAULT NULL,
  `obra_social` varchar(100) DEFAULT NULL,
  `es_socio` tinyint(1) NOT NULL DEFAULT 0,
  `fecha_alta` date NOT NULL DEFAULT curdate()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `personas`
--

INSERT INTO `personas` (`id_persona`, `nombre`, `apellido`, `dni`, `email`, `telefono`, `contacto_emergencia`, `obra_social`, `es_socio`, `fecha_alta`) VALUES
(1, 'Laura', 'Gómez', '30111222', 'laura.profe@lanave.com', '2914111222', 'Carlos Gómez - 2914000111', 'OSDE', 1, '2026-11-30'),
(2, 'Martín', 'Pérez', '32333444', 'martin.profe@lanave.com', '2914333444', 'Ana Pérez - 2914222333', 'IOMA', 1, '2026-11-30'),
(3, 'Sofía', 'Rodríguez', '35555666', 'boleteria@lanave.com', '2914555666', 'Luis Rodríguez - 2914999888', 'Swiss Medical', 1, '2026-11-30'),
(4, 'Mateo', 'Fernández', '48123456', 'mateo.alumno@gmail.com', '2915123456', 'Mamá Paula - 2915654321', 'IOMA', 1, '2026-11-30'),
(5, 'Valentina', 'Sosa', '49789123', 'valen.sosa@gmail.com', '2915789123', 'Papá Diego - 2915321987', 'OSDE', 0, '2026-11-30');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `talleres`
--

CREATE TABLE `talleres` (
  `id_taller` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `id_profesor` int(11) NOT NULL,
  `dias_horarios` varchar(120) DEFAULT NULL,
  `cupo_maximo` int(11) NOT NULL DEFAULT 20,
  `costo_mensual` decimal(10,2) NOT NULL DEFAULT 0.00,
  `estado` enum('Activo','Inactivo') NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `talleres`
--

INSERT INTO `talleres` (`id_taller`, `nombre`, `descripcion`, `id_profesor`, `dias_horarios`, `cupo_maximo`, `costo_mensual`, `estado`) VALUES
(1, 'Acrobacia en Telas', 'Iniciación y nivel intermedio en telas aéreas y seguridad en altura.', 1, 'Martes y Jueves 18:00 hs', 15, 18000.00, 'Activo'),
(2, 'Malabares y Equilibrio', 'Clavas, pelotas, monociclo y juegos de coordinación grupal.', 2, 'Lunes y Miércoles 17:30 hs', 20, 15000.00, 'Activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `uso_equipamiento`
--

CREATE TABLE `uso_equipamiento` (
  `id_uso` int(11) NOT NULL,
  `id_equipo` int(11) NOT NULL,
  `id_taller` int(11) DEFAULT NULL,
  `id_evento` int(11) DEFAULT NULL,
  `fecha` date NOT NULL,
  `horas_usadas` decimal(5,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` int(11) NOT NULL,
  `id_persona` int(11) DEFAULT NULL,
  `email` varchar(120) NOT NULL,
  `password` varchar(255) NOT NULL,
  `rol` enum('admin','profesor','boletero') NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `id_persona`, `email`, `password`, `rol`, `activo`) VALUES
(2, 1, 'laura.profe@lanave.com', '$2y$12$N1ty3d0FVfeVWfaThLx3ZulXe0CQ5wBwAHg9WVNUL.zcJ3N6vLwjS', 'profesor', 1),
(3, 2, 'martin.profe@lanave.com', '$2y$12$N1ty3d0FVfeVWfaThLx3ZulXe0CQ5wBwAHg9WVNUL.zcJ3N6vLwjS', 'profesor', 1),
(4, 3, 'boleteria@lanave.com', '$2y$12$N1ty3d0FVfeVWfaThLx3ZulXe0CQ5wBwAHg9WVNUL.zcJ3N6vLwjS', 'boletero', 1),
(5, 1, 'admin@lanave.com', '$2y$12$N1ty3d0FVfeVWfaThLx3ZulXe0CQ5wBwAHg9WVNUL.zcJ3N6vLwjS', 'admin', 1);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `asistencias`
--
ALTER TABLE `asistencias`
  ADD PRIMARY KEY (`id_asistencia`),
  ADD KEY `fk_asist_taller` (`id_taller`),
  ADD KEY `fk_asist_alumno` (`id_alumno`);

--
-- Indices de la tabla `entradas`
--
ALTER TABLE `entradas`
  ADD PRIMARY KEY (`id_entrada`),
  ADD UNIQUE KEY `codigo_qr` (`codigo_qr`),
  ADD KEY `fk_entrada_evento` (`id_evento`),
  ADD KEY `fk_entrada_comprador` (`id_comprador`);

--
-- Indices de la tabla `equipamiento`
--
ALTER TABLE `equipamiento`
  ADD PRIMARY KEY (`id_equipo`);

--
-- Indices de la tabla `eventos`
--
ALTER TABLE `eventos`
  ADD PRIMARY KEY (`id_evento`),
  ADD KEY `fk_evento_profesor` (`id_profesor`);

--
-- Indices de la tabla `inscripciones_talleres`
--
ALTER TABLE `inscripciones_talleres`
  ADD PRIMARY KEY (`id_inscripcion`),
  ADD KEY `fk_insc_alumno` (`id_alumno`),
  ADD KEY `fk_insc_taller` (`id_taller`);

--
-- Indices de la tabla `mantenimientos`
--
ALTER TABLE `mantenimientos`
  ADD PRIMARY KEY (`id_mantenimiento`),
  ADD KEY `fk_mant_equipo` (`id_equipo`);

--
-- Indices de la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD PRIMARY KEY (`id_pago`),
  ADD KEY `fk_pago_persona` (`id_persona`),
  ADD KEY `fk_pago_taller` (`id_taller`),
  ADD KEY `fk_pago_entrada` (`id_entrada`);

--
-- Indices de la tabla `participaciones_eventos`
--
ALTER TABLE `participaciones_eventos`
  ADD PRIMARY KEY (`id_participacion`),
  ADD KEY `fk_part_evento` (`id_evento`),
  ADD KEY `fk_part_persona` (`id_persona`);

--
-- Indices de la tabla `personas`
--
ALTER TABLE `personas`
  ADD PRIMARY KEY (`id_persona`),
  ADD UNIQUE KEY `dni` (`dni`);

--
-- Indices de la tabla `talleres`
--
ALTER TABLE `talleres`
  ADD PRIMARY KEY (`id_taller`),
  ADD KEY `fk_taller_profesor` (`id_profesor`);

--
-- Indices de la tabla `uso_equipamiento`
--
ALTER TABLE `uso_equipamiento`
  ADD PRIMARY KEY (`id_uso`),
  ADD KEY `fk_uso_equipo` (`id_equipo`),
  ADD KEY `fk_uso_taller` (`id_taller`),
  ADD KEY `fk_uso_evento` (`id_evento`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_usuario_persona` (`id_persona`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `asistencias`
--
ALTER TABLE `asistencias`
  MODIFY `id_asistencia` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `entradas`
--
ALTER TABLE `entradas`
  MODIFY `id_entrada` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `equipamiento`
--
ALTER TABLE `equipamiento`
  MODIFY `id_equipo` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `eventos`
--
ALTER TABLE `eventos`
  MODIFY `id_evento` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `inscripciones_talleres`
--
ALTER TABLE `inscripciones_talleres`
  MODIFY `id_inscripcion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `mantenimientos`
--
ALTER TABLE `mantenimientos`
  MODIFY `id_mantenimiento` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `pagos`
--
ALTER TABLE `pagos`
  MODIFY `id_pago` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `participaciones_eventos`
--
ALTER TABLE `participaciones_eventos`
  MODIFY `id_participacion` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `personas`
--
ALTER TABLE `personas`
  MODIFY `id_persona` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `talleres`
--
ALTER TABLE `talleres`
  MODIFY `id_taller` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `uso_equipamiento`
--
ALTER TABLE `uso_equipamiento`
  MODIFY `id_uso` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `asistencias`
--
ALTER TABLE `asistencias`
  ADD CONSTRAINT `fk_asist_alumno` FOREIGN KEY (`id_alumno`) REFERENCES `personas` (`id_persona`),
  ADD CONSTRAINT `fk_asist_taller` FOREIGN KEY (`id_taller`) REFERENCES `talleres` (`id_taller`);

--
-- Filtros para la tabla `entradas`
--
ALTER TABLE `entradas`
  ADD CONSTRAINT `fk_entrada_comprador` FOREIGN KEY (`id_comprador`) REFERENCES `personas` (`id_persona`),
  ADD CONSTRAINT `fk_entrada_evento` FOREIGN KEY (`id_evento`) REFERENCES `eventos` (`id_evento`);

--
-- Filtros para la tabla `eventos`
--
ALTER TABLE `eventos`
  ADD CONSTRAINT `fk_evento_profesor` FOREIGN KEY (`id_profesor`) REFERENCES `personas` (`id_persona`);

--
-- Filtros para la tabla `inscripciones_talleres`
--
ALTER TABLE `inscripciones_talleres`
  ADD CONSTRAINT `fk_insc_alumno` FOREIGN KEY (`id_alumno`) REFERENCES `personas` (`id_persona`),
  ADD CONSTRAINT `fk_insc_taller` FOREIGN KEY (`id_taller`) REFERENCES `talleres` (`id_taller`);

--
-- Filtros para la tabla `mantenimientos`
--
ALTER TABLE `mantenimientos`
  ADD CONSTRAINT `fk_mant_equipo` FOREIGN KEY (`id_equipo`) REFERENCES `equipamiento` (`id_equipo`);

--
-- Filtros para la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD CONSTRAINT `fk_pago_entrada` FOREIGN KEY (`id_entrada`) REFERENCES `entradas` (`id_entrada`),
  ADD CONSTRAINT `fk_pago_persona` FOREIGN KEY (`id_persona`) REFERENCES `personas` (`id_persona`),
  ADD CONSTRAINT `fk_pago_taller` FOREIGN KEY (`id_taller`) REFERENCES `talleres` (`id_taller`);

--
-- Filtros para la tabla `participaciones_eventos`
--
ALTER TABLE `participaciones_eventos`
  ADD CONSTRAINT `fk_part_evento` FOREIGN KEY (`id_evento`) REFERENCES `eventos` (`id_evento`),
  ADD CONSTRAINT `fk_part_persona` FOREIGN KEY (`id_persona`) REFERENCES `personas` (`id_persona`);

--
-- Filtros para la tabla `talleres`
--
ALTER TABLE `talleres`
  ADD CONSTRAINT `fk_taller_profesor` FOREIGN KEY (`id_profesor`) REFERENCES `personas` (`id_persona`);

--
-- Filtros para la tabla `uso_equipamiento`
--
ALTER TABLE `uso_equipamiento`
  ADD CONSTRAINT `fk_uso_equipo` FOREIGN KEY (`id_equipo`) REFERENCES `equipamiento` (`id_equipo`),
  ADD CONSTRAINT `fk_uso_evento` FOREIGN KEY (`id_evento`) REFERENCES `eventos` (`id_evento`),
  ADD CONSTRAINT `fk_uso_taller` FOREIGN KEY (`id_taller`) REFERENCES `talleres` (`id_taller`);

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `fk_usuario_persona` FOREIGN KEY (`id_persona`) REFERENCES `personas` (`id_persona`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
