<?php

require_once __DIR__ . '/../../inc/config.php';
$cookieDomain = str_replace(['https://','http://'], '', $url);

// Si el usuario ya está logueado, opcionalmente se puede redirigir a dashboard
if(isset($_SESSION['user'])) {
header("Location: /admin");
exit();
}

session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Credenciales de la base de datos
   //include('../../inc/config.php');
// Conexión a la base de datos mediante PDO
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $dbuser, $dbpass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error de conexión: " . $e->getMessage();
        header("Location: $url/admin/login/");
        exit();
    }

    // Recuperar y sanitizar los datos del formulario
    $username = strtolower(trim($_POST["username"] ?? ""));
    $password = $_POST["password"] ?? "";

    // Buscar el usuario por nombre de usuario (único)
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE username = :username LIMIT 1");
    $stmt->execute(["username" => $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Si no se encontró el usuario o está marcado como borrado, mostramos mensaje genérico
    if (!$user || $user["borrado"] == 1) {
        $_SESSION["error"] = "Usuario o contraseña incorrectos.";
        header("Location: $url/admin/login/");
        exit();
    }

    // Si el usuario está inactivo, se muestra el mensaje específico
    if ($user["estado"] == 1) {
        $_SESSION["error"] = "Usuario inactivo, comuníquese con el administrador.";
        header("Location: $url/admin/login/");
        exit();
    }

    // Verificar la contraseña
    if (!password_verify($password, $user["password"])) {
        // La contraseña es incorrecta, incrementar el contador de intentos
        $intentos = $user["intentos"] + 1;
        if ($intentos >= 5) {
            // Se alcanzó el máximo de intentos, se marca al usuario como inactivo
            $stmt = $pdo->prepare("UPDATE usuarios SET intentos = :intentos, estado = 1 WHERE id = :id");
            $stmt->execute(["intentos" => $intentos, "id" => $user["id"]]);
            $_SESSION["error"] = "Usuario inactivo, comuníquese con el administrador.";
        } else {
            // Actualizar el número de intentos y mostrar los intentos restantes
            $stmt = $pdo->prepare("UPDATE usuarios SET intentos = :intentos WHERE id = :id");
            $stmt->execute(["intentos" => $intentos, "id" => $user["id"]]);
            $restantes = 5 - $intentos;
            $_SESSION["error"] = "Nombre de usuario o contraseña incorrectos. Tienes $restantes intento(s) más.";
        }
        header("Location: $url/admin/login/");
        exit();
    }

    // La contraseña es correcta: reiniciamos el contador de intentos
$stmt = $pdo->prepare("UPDATE usuarios SET intentos = 0 WHERE id = :id");
$stmt->execute(["id" => $user["id"]]);

// Iniciar sesión: almacenar los datos del usuario en sesión
$_SESSION["user"] = $user;

// IMPLEMENTAR REMEMBER ME: 
// Si el usuario marcó la opción "remember me" en el formulario, generamos el token
if (isset($_POST['remember_me']) && $_POST['remember_me'] == 1) {
    // Genera un token seguro (32 caracteres hexadecimales)
    $token = bin2hex(random_bytes(16));
    // Define el tiempo de expiración (por ejemplo, 30 días)
    $expiry = time() + (30 * 24 * 60 * 60);

    // Inserta el token en la base de datos (asegúrate de tener la tabla user_tokens)
    $stmtToken = $pdo->prepare("INSERT INTO user_tokens (user_id, token, expires_at) VALUES (:user_id, :token, :expires_at)");
    $stmtToken->execute([
         ':user_id'    => $user["id"],
         ':token'      => $token,
         ':expires_at' => $expiry
    ]);

    // Guarda el token en una cookie persistente
    // Asegúrate de que el dominio y demás parámetros coincidan con tu configuración
    setcookie('remember_me', $token, $expiry, '/', $cookieDomain, true, true);
}

header("Location: $url/admin/");
exit();
}
?>


<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Iniciar sesi&oacute;n | Capell B5</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>/admin/assets/css/login.css?v=<?= filemtime(__DIR__ . '/../assets/css/login.css') ?>">
</head>
<body class="admin-login">
  <main class="login-shell">
    <section class="login-panel" aria-labelledby="login-title">
      <div class="login-brand">
        <img src="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>/admin/assets/images/logo.png" alt="Capell B5" width="104" height="79">
      </div>

      <div class="login-content">
        <p class="login-context">Panel de administraci&oacute;n</p>
        <h1 id="login-title">Iniciar sesi&oacute;n</h1>

        <?php if (isset($_SESSION['error'])): ?>
          <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Cerrar">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['success'])): ?>
          <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            <button type="button" class="close" data-dismiss="alert" aria-label="Cerrar">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        <?php endif; ?>

        <form method="post" action="" class="needs-validation" novalidate>
          <div class="form-group">
            <label for="username">Nombre de usuario</label>
            <div class="login-field">
              <i class="fa fa-user login-field-icon" aria-hidden="true"></i>
              <input type="text" class="form-control" id="username" name="username" autocomplete="username" required oninput="this.value = this.value.toLowerCase()">
              <div class="invalid-feedback">Ingrese su nombre de usuario.</div>
            </div>
          </div>

          <div class="form-group">
            <label for="password">Contrase&ntilde;a</label>
            <div class="login-field">
              <i class="fa fa-lock login-field-icon" aria-hidden="true"></i>
              <input type="password" class="form-control" id="password" name="password" autocomplete="current-password" required>
              <button class="btn toggle-password" type="button" data-target="#password" aria-label="Mostrar u ocultar contrase&ntilde;a" aria-controls="password">
                <i class="fa fa-eye" aria-hidden="true"></i>
              </button>
              <div class="invalid-feedback">Ingrese su contrase&ntilde;a.</div>
            </div>
          </div>

          <div class="login-options">
            <div class="form-check">
              <input type="checkbox" class="form-check-input" id="remember_me" name="remember_me" value="1">
              <label class="form-check-label" for="remember_me">Mantener la sesi&oacute;n iniciada</label>
            </div>
            <a href="forgot_password.php">&iquest;Olvidaste tu contrase&ntilde;a?</a>
          </div>

          <button type="submit" class="btn btn-block login-submit">Iniciar sesi&oacute;n</button>
        </form>
      </div>
    </section>

    <div class="login-photo">
      <img src="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>/admin/images/background.jpg" alt="" width="960" height="1280">
    </div>
  </main>

  <!-- jQuery y Bootstrap JS -->
  <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Alternar visibilidad de la contraseña
    document.querySelectorAll('.toggle-password').forEach(function(button) {
      button.addEventListener('click', function() {
         var targetSelector = this.getAttribute('data-target');
         var targetInput = document.querySelector(targetSelector);
         if (targetInput.getAttribute('type') === 'password') {
            targetInput.setAttribute('type', 'text');
            this.innerHTML = '<i class="fa fa-eye-slash"></i>';
         } else {
            targetInput.setAttribute('type', 'password');
            this.innerHTML = '<i class="fa fa-eye"></i>';
         }
      });
    });

    // Validación de formulario con Bootstrap (opcional)
    (function () {
      'use strict';
      window.addEventListener('load', function () {
         var forms = document.getElementsByClassName('needs-validation');
         Array.prototype.filter.call(forms, function (form) {
            form.addEventListener('submit', function (event) {
               if (form.checkValidity() === false) {
                  event.preventDefault();
                  event.stopPropagation();
               }
               form.classList.add('was-validated');
            }, false);
         });
      }, false);
    })();
  </script>
</body>
</html>


