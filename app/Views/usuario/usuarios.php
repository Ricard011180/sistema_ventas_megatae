<?php require __DIR__ . '/../layout/header.php'; ?>

<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-2xl font-bold text-slate-800">Usuarios</h2>
        <p class="text-sm text-slate-500 mt-1">Gestiona los usuarios del sistema y sus roles.</p>
    </div>

    <button type="button" onclick="abrirModalUsuario()"
        class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg transition inline-flex items-center justify-center px-4 py-2.5 text-sm gap-2" title="Nuevo usuario" aria-label="Nuevo usuario"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg><span>Nuevo usuario</span></button>
</div>

<?php if (!empty($exito)): ?>
    <div class="mb-4 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-2">
        <?= htmlspecialchars($exito) ?>
    </div>
<?php endif; ?>

<?php if (!empty($errorGeneral)): ?>
    <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-2">
        <?= htmlspecialchars($errorGeneral) ?>
    </div>
<?php endif; ?>

<!-- Buscador (servidor, se conserva al paginar) -->
<form method="GET" action="<?= url('usuario/index') ?>" class="flex gap-2 mb-4" data-sin-carga data-busqueda-vivo="resultadosUsuarios">
    <input type="hidden" name="url" value="usuario/index">
    <div class="relative flex-1 max-w-md">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3" stroke-linecap="round"/></svg>
        <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Buscar por nombre, usuario o rol" autocomplete="off"
            class="w-full rounded-lg border border-slate-300 bg-white pl-9 pr-9 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        <a href="<?= url('usuario/index') ?>" data-vivo-limpiar
           class="<?= $q === '' ? 'hidden ' : '' ?>absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-lg leading-none px-1"
           title="Limpiar búsqueda" aria-label="Limpiar búsqueda">&times;</a>
    </div>
    <noscript><button type="submit" class="bg-slate-800 hover:bg-slate-700 text-white text-sm font-medium rounded-lg px-4 py-2 transition">Buscar</button></noscript>
</form>

<div id="resultadosUsuarios">
<!-- Tabla de usuarios -->
<div class="bg-white rounded-2xl shadow overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead class="bg-slate-800 text-slate-200 text-left">
            <tr>
                <th class="px-4 py-3">#</th>
                <th class="px-4 py-3">Nombre</th>
                <th class="px-4 py-3">Usuario</th>
                <th class="px-4 py-3">Rol</th>
                <th class="px-4 py-3">Fecha de creación</th>
                <th class="px-4 py-3">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php foreach ($usuarios as $u): ?>
                <tr class="hover:bg-slate-50">
                    <td class="px-4 py-3 text-slate-500"><?= $u['usuario_id'] ?></td>
                    <td class="px-4 py-3 font-medium text-slate-800"><?= htmlspecialchars($u['nombre'] . ' ' . $u['apellido']) ?></td>
                    <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($u['correo']) ?></td>
                    <td class="px-4 py-3">
                        <span class="inline-block px-2 py-1 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-700">
                            <?= htmlspecialchars($u['rol']) ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 text-slate-500"><?= htmlspecialchars($u['fecha_creacion']) ?></td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-2">
                            <button type="button" title="Editar" aria-label="Editar usuario"
                                data-id="<?= (int) $u['usuario_id'] ?>"
                                data-nombre="<?= htmlspecialchars($u['nombre'], ENT_QUOTES) ?>"
                                data-apellido="<?= htmlspecialchars($u['apellido'], ENT_QUOTES) ?>"
                                data-correo="<?= htmlspecialchars($u['correo'], ENT_QUOTES) ?>"
                                data-rol="<?= (int) $u['rol_id'] ?>"
                                onclick="abrirEditarUsuario(this)"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-medium px-3 py-1.5 transition">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M4 20h4l10-10-4-4L4 16v4zM13.5 6.5l4 4" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Editar</span>
                            </button>
                            <?php if ((int) $u['usuario_id'] !== $miId): ?>
                                <form method="POST" action="<?= url('usuario/eliminar') ?>"
                                    data-confirmar="¿Eliminar al usuario <?= htmlspecialchars($u['correo'], ENT_QUOTES) ?>? Esta acción no se puede deshacer." >
                                    <input type="hidden" name="usuario_id" value="<?= (int) $u['usuario_id'] ?>">
                                    <input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>">
                                    <input type="hidden" name="pagina" value="<?= (int) $pg['pagina'] ?>">
                                    <button type="submit" title="Eliminar" aria-label="Eliminar usuario"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 text-red-600 hover:bg-red-50 text-xs font-medium px-3 py-1.5 transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 002 2h6a2 2 0 002-2l1-12M9 7V4h6v3" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Eliminar</span>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (empty($usuarios)): ?>
                <tr>
                    <td colspan="6" class="px-4 py-6 text-center text-slate-400">
                        <?= $q !== '' ? 'Sin resultados para "' . htmlspecialchars($q) . '".' : 'No hay usuarios registrados.' ?>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../layout/_paginacion.php'; ?>
</div>

<!-- ===================== Modal: Nuevo usuario ===================== -->
<div id="modalUsuario"
    class="<?= !empty($abrirModal) ? 'flex' : 'hidden' ?> fixed inset-0 z-50 items-center justify-center bg-black/50 px-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6 relative">

        <button type="button" onclick="cerrarModalUsuario()"
            class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 text-xl leading-none">
            &times;
        </button>

        <h3 class="text-xl font-bold text-slate-800 mb-1">Nuevo usuario</h3>

        <?php if (!empty($error)): ?>
            <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-2">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= url('usuario/index') ?>" class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nombre</label>
                    <input type="text" name="nombre" required value="<?= htmlspecialchars($nombre) ?>"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                        focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Apellido</label>
                    <input type="text" name="apellido" required value="<?= htmlspecialchars($apellido) ?>"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                        focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Usuario</label>
                <input type="text" name="correo" required value="<?= htmlspecialchars($correo) ?>"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                      focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Contraseña</label>
                <input type="password" name="contrasena" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                      focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Rol</label>
                <select name="rol_id" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm
                       focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="">Selecciona un rol</option>
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= $r['rol_id'] ?>" <?= ($rol_id == $r['rol_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($r['rol']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="cerrarModalUsuario()"
                    class="px-4 py-2.5 text-sm font-medium text-slate-600 hover:text-slate-800 transition">
                    Cancelar
                </button>
                <button type="submit"
                    class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg px-5 py-2.5 text-sm transition">
                    Crear usuario
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ===================== Modal: Editar usuario ===================== -->
<div id="modalEditarUsuario" class="hidden fixed inset-0 z-50 items-center justify-center bg-black/50 px-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6 relative max-h-[90vh] overflow-y-auto">
        <button type="button" onclick="cerrarEditarUsuario()" aria-label="Cerrar"
            class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
        <h3 class="text-xl font-bold text-slate-800 mb-4">Editar usuario</h3>

        <form method="POST" action="<?= url('usuario/editar') ?>" class="space-y-4" id="formEditarUsuario" data-vivo-sync>
            <input type="hidden" name="usuario_id" id="euId">
            <input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>">
            <input type="hidden" name="pagina" value="<?= (int) $pg['pagina'] ?>">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nombre</label>
                    <input type="text" name="nombre" id="euNombre" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Apellido</label>
                    <input type="text" name="apellido" id="euApellido" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Usuario</label>
                <input type="text" name="correo" id="euCorreo" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nueva contraseña <span class="text-slate-400 font-normal">(opcional)</span></label>
                <input type="password" name="contrasena" autocomplete="new-password" placeholder="Déjala vacía para no cambiarla"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Rol</label>
                <select name="rol_id" id="euRol" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= $r['rol_id'] ?>"><?= htmlspecialchars($r['rol']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="cerrarEditarUsuario()" class="px-4 py-2.5 text-sm font-medium text-slate-600 hover:text-slate-800 transition">Cancelar</button>
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-lg px-5 py-2.5 text-sm transition">Guardar cambios</button>
            </div>
        </form>
    </div>
</div>

<script>
    function abrirModalUsuario() {
        document.getElementById('modalUsuario').classList.remove('hidden');
        document.getElementById('modalUsuario').classList.add('flex');
    }

    function cerrarModalUsuario() {
        document.getElementById('modalUsuario').classList.add('hidden');
        document.getElementById('modalUsuario').classList.remove('flex');
    }
    // Cerrar el modal si se hace click fuera del cuadro blanco
    document.getElementById('modalUsuario').addEventListener('click', function(e) {
        if (e.target === this) cerrarModalUsuario();
    });
    function abrirEditarUsuario(btn) {
        document.getElementById('euId').value = btn.dataset.id;
        document.getElementById('euNombre').value = btn.dataset.nombre;
        document.getElementById('euApellido').value = btn.dataset.apellido;
        document.getElementById('euCorreo').value = btn.dataset.correo;
        document.getElementById('euRol').value = btn.dataset.rol;
        var m = document.getElementById('modalEditarUsuario');
        m.classList.remove('hidden'); m.classList.add('flex');
    }
    function cerrarEditarUsuario() {
        var m = document.getElementById('modalEditarUsuario');
        m.classList.add('hidden'); m.classList.remove('flex');
    }
    document.getElementById('modalEditarUsuario').addEventListener('click', function(e) {
        if (e.target === this) cerrarEditarUsuario();
    });
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>