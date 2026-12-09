<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= SITENAME ?> - Iniciar sesión</title>
<link rel="icon" type="image/svg+xml" href="<?= URLROOT ?>/assets/img/logo.png">
<script src="https://cdn.tailwindcss.com"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="<?= URLROOT ?>/assets/css/app.css?v=<?= @filemtime(__DIR__ . '/../../../assets/css/app.css') ?>">
</head>
<body class="sv-login bg-slate-900 min-h-screen flex items-center justify-center px-4">

  <div class="w-full max-w-sm bg-white rounded-2xl shadow-xl p-8">
    <div class="text-center mb-6">
      <img src="<?= URLROOT ?>/assets/img/logo.png" alt="<?= SITENAME ?>" class="w-20 h-20 mx-auto ">
      <h1 class="text-2xl font-bold text-slate-800"><?= SITENAME ?></h1>
      <p class="text-sm text-slate-500 mt-1">Inicia sesión para continuar</p>
    </div>

    <?php if (!empty($aviso)): ?>
      <div class="mb-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-sm px-4 py-2">
        <?= htmlspecialchars($aviso) ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
      <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-2">
        <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="<?= url('auth/login') ?>" class="space-y-4">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Correo</label>
        <input type="text" name="correo" required
               value="<?= htmlspecialchars($correo) ?>"
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                      focus:outline-none focus:ring-2 focus:ring-indigo-500"
               placeholder="Usuario">
      </div>

      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Contraseña</label>
        <input type="password" name="contrasena" required
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                      focus:outline-none focus:ring-2 focus:ring-indigo-500"
               placeholder="••••••••">
      </div>

      <button type="submit"
              class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-medium
                     rounded-lg py-2.5 text-sm transition">
        Entrar
      </button>
    </form>
  </div>

</body>
</html>
