<?php
/**
 * ============================================================
 * PHP/README.php — GUÍA PARA CONFIGURAR EL BACKEND PHP
 * ============================================================
 * 
 * Este archivo es SOLO de documentación. No ejecutes este archivo.
 * Es una guía paso a paso para configurar el backend PHP
 * con una base de datos MySQL.
 * 
 * REQUISITOS:
 * - PHP 8.0+
 * - MySQL 8.0+ o MariaDB 10.6+
 * - Servidor web: Apache (con .htaccess) o Nginx
 * - Hosting que soporte PHP (hostinger, siteground, servidor propio...)
 * ============================================================
 */

/*
 * ============================================================
 * PASO 1: CREAR LA BASE DE DATOS
 * ============================================================
 * 
 * Ejecuta este SQL en tu base de datos MySQL/MariaDB:
 * 
 * -----------------------------------------------------------
 * 
 * CREATE DATABASE autoprep_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
 * USE autoprep_db;
 * 
 * -- Tabla de usuarios
 * CREATE TABLE users (
 *   id INT AUTO_INCREMENT PRIMARY KEY,
 *   name VARCHAR(100) NOT NULL,
 *   email VARCHAR(255) NOT NULL UNIQUE,
 *   password_hash VARCHAR(255),           -- NULL si usa OAuth (Google/GitHub)
 *   avatar_url VARCHAR(500),
 *   provider ENUM('email','google','github') DEFAULT 'email',
 *   provider_id VARCHAR(255),             -- ID del usuario en Google/GitHub
 *   created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 *   updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 * );
 * 
 * -- Tabla del garaje (qué vehículos tiene cada usuario)
 * CREATE TABLE garage (
 *   id INT AUTO_INCREMENT PRIMARY KEY,
 *   user_id INT NOT NULL,
 *   vehicle_id VARCHAR(100) NOT NULL,     -- El ID del vehículo de vehicles-data.js
 *   notes TEXT,                           -- Notas personales del usuario sobre su coche
 *   saved_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 *   FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 *   UNIQUE KEY unique_garage (user_id, vehicle_id)
 * );
 * 
 * -----------------------------------------------------------
 */


/*
 * ============================================================
 * PASO 2: ARCHIVO DE CONFIGURACIÓN DE BASE DE DATOS
 * ============================================================
 * 
 * Crea el archivo auth/config.php con TUS credenciales:
 * 
 * -----------------------------------------------------------
 * <?php
 * // auth/config.php — NUNCA subas este archivo a GitHub público
 * 
 * define('DB_HOST', 'localhost');          // Cambia si tu BD está en otro servidor
 * define('DB_NAME', 'autoprep_db');        // El nombre de tu base de datos
 * define('DB_USER', 'tu_usuario_mysql');   // Tu usuario MySQL
 * define('DB_PASS', 'tu_contraseña_mysql');// Tu contraseña MySQL
 * define('DB_CHARSET', 'utf8mb4');
 * 
 * // Para el login con Google OAuth2
 * define('GOOGLE_CLIENT_ID', 'tu_google_client_id');
 * define('GOOGLE_CLIENT_SECRET', 'tu_google_client_secret');
 * define('GOOGLE_REDIRECT_URI', 'https://tudominio.com/auth/google-callback.php');
 * 
 * // Para el login con GitHub OAuth
 * define('GITHUB_CLIENT_ID', 'tu_github_client_id');
 * define('GITHUB_CLIENT_SECRET', 'tu_github_client_secret');
 * define('GITHUB_REDIRECT_URI', 'https://tudominio.com/auth/github-callback.php');
 * 
 * // Función de conexión a la base de datos usando PDO
 * // PDO es la forma moderna y segura de conectar PHP con MySQL
 * function getDB() {
 *   try {
 *     $pdo = new PDO(
 *       "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
 *       DB_USER,
 *       DB_PASS,
 *       [
 *         PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,      // Lanza excepciones en errores
 *         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Devuelve arrays asociativos
 *         PDO::ATTR_EMULATE_PREPARES => false,               // Usar prepared statements reales
 *       ]
 *     );
 *     return $pdo;
 *   } catch (PDOException $e) {
 *     // En producción NO mostrar el error, solo loguearlo
 *     error_log("Error de BD: " . $e->getMessage());
 *     http_response_code(500);
 *     die(json_encode(['success' => false, 'message' => 'Error del servidor']));
 *   }
 * }
 * ?>
 * -----------------------------------------------------------
 */


/*
 * ============================================================
 * PASO 3: ARCHIVO DE LOGIN
 * ============================================================
 * 
 * Crea el archivo auth/login.php:
 * 
 * -----------------------------------------------------------
 * <?php
 * // auth/login.php
 * 
 * header('Content-Type: application/json');
 * header('Access-Control-Allow-Origin: *');
 * header('Access-Control-Allow-Methods: POST');
 * header('Access-Control-Allow-Headers: Content-Type');
 * 
 * require_once 'config.php';
 * 
 * // Solo aceptar peticiones POST
 * if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
 *   http_response_code(405);
 *   die(json_encode(['success' => false, 'message' => 'Método no permitido']));
 * }
 * 
 * // Obtener los datos del cuerpo de la petición (vienen como JSON)
 * $data = json_decode(file_get_contents('php://input'), true);
 * 
 * // Validar que vienen los campos necesarios
 * if (empty($data['email']) || empty($data['password'])) {
 *   die(json_encode(['success' => false, 'message' => 'Faltan campos requeridos']));
 * }
 * 
 * $email = filter_var($data['email'], FILTER_VALIDATE_EMAIL);
 * $password = $data['password'];
 * 
 * if (!$email) {
 *   die(json_encode(['success' => false, 'message' => 'Email inválido']));
 * }
 * 
 * // Buscar el usuario en la base de datos
 * $pdo = getDB();
 * $stmt = $pdo->prepare("SELECT id, name, email, password_hash, avatar_url FROM users WHERE email = ? AND provider = 'email'");
 * $stmt->execute([$email]);
 * $user = $stmt->fetch();
 * 
 * if (!$user) {
 *   die(json_encode(['success' => false, 'message' => 'Email o contraseña incorrectos']));
 * }
 * 
 * // password_verify() compara la contraseña con el hash guardado
 * // Es la forma segura de hacerlo (NUNCA guardes contraseñas en texto plano)
 * if (!password_verify($password, $user['password_hash'])) {
 *   die(json_encode(['success' => false, 'message' => 'Email o contraseña incorrectos']));
 * }
 * 
 * // Éxito: devolver los datos del usuario (sin el hash de la contraseña)
 * unset($user['password_hash']);
 * echo json_encode(['success' => true, 'user' => $user]);
 * -----------------------------------------------------------
 */


/*
 * ============================================================
 * PASO 4: ARCHIVO DE REGISTRO
 * ============================================================
 * 
 * Crea el archivo auth/register.php:
 * 
 * -----------------------------------------------------------
 * <?php
 * // auth/register.php
 * 
 * header('Content-Type: application/json');
 * require_once 'config.php';
 * 
 * if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
 *   http_response_code(405);
 *   die(json_encode(['success' => false, 'message' => 'Método no permitido']));
 * }
 * 
 * $data = json_decode(file_get_contents('php://input'), true);
 * 
 * if (empty($data['name']) || empty($data['email']) || empty($data['password'])) {
 *   die(json_encode(['success' => false, 'message' => 'Faltan campos requeridos']));
 * }
 * 
 * $name = htmlspecialchars(trim($data['name']));
 * $email = filter_var($data['email'], FILTER_VALIDATE_EMAIL);
 * $password = $data['password'];
 * 
 * if (!$email) {
 *   die(json_encode(['success' => false, 'message' => 'Email inválido']));
 * }
 * 
 * if (strlen($password) < 8) {
 *   die(json_encode(['success' => false, 'message' => 'La contraseña debe tener al menos 8 caracteres']));
 * }
 * 
 * $pdo = getDB();
 * 
 * // Verificar que el email no está ya registrado
 * $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
 * $stmt->execute([$email]);
 * if ($stmt->fetch()) {
 *   die(json_encode(['success' => false, 'message' => 'Este email ya está registrado']));
 * }
 * 
 * // Crear el hash de la contraseña (bcrypt, muy seguro)
 * $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
 * 
 * // Insertar el nuevo usuario
 * $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)");
 * $stmt->execute([$name, $email, $passwordHash]);
 * 
 * $newUserId = $pdo->lastInsertId();
 * 
 * $newUser = [
 *   'id' => (int)$newUserId,
 *   'name' => $name,
 *   'email' => $email,
 *   'avatar_url' => null
 * ];
 * 
 * echo json_encode(['success' => true, 'user' => $newUser]);
 * -----------------------------------------------------------
 */


/*
 * ============================================================
 * RESUMEN DE ARCHIVOS PHP A CREAR
 * ============================================================
 * 
 * auth/
 *   config.php        ← Configuración de BD y credenciales OAuth
 *   login.php         ← POST /auth/login.php
 *   register.php      ← POST /auth/register.php
 *   logout.php        ← POST /auth/logout.php (opcional, borra sesión PHP)
 *   google-oauth.php  ← Redirige a Google para login social
 *   google-callback.php ← Google redirige aquí tras autorizar
 *   github-oauth.php  ← Redirige a GitHub
 *   github-callback.php ← GitHub redirige aquí
 *   garage.php        ← GET/POST para gestionar el garaje del usuario
 * 
 * ============================================================
 * PARA LA DEMO SIN SERVIDOR
 * ============================================================
 * Puedes probar la web abriendo index.html directamente en el
 * navegador. El sistema de auth.js tiene funciones de simulación
 * que funcionan sin PHP.
 * 
 * Usuario de demo:
 *   Email: demo@autoprep.es
 *   Contraseña: demo1234
 * ============================================================
 */
