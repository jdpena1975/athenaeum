<!DOCTYPE html>
<html lang="en" data-theme="caramelatte">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Athenaeum Installer</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.10.2/dist/full.min.css" rel="stylesheet" type="text/css" />
</head>
<body class="min-h-screen bg-base-200">
<div class="max-w-5xl mx-auto p-6 lg:p-10">
    <div class="mb-6">
        <h1 class="text-3xl font-black tracking-tight">Athenaeum Installer</h1>
        <p class="opacity-70 mt-2">Select your database engine and save the initial connection settings.</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-error mb-4"><span><?= htmlspecialchars($error) ?></span></div>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
        <div class="alert alert-success mb-4"><span><?= htmlspecialchars($success) ?></span></div>
    <?php endif; ?>

    <div class="card bg-base-100 border border-base-300 shadow-xl">
        <div class="card-body">
            <form method="POST" action="/install" class="space-y-6">
                <?= Auth::csrfField() ?>

                <div class="form-control">
                    <label class="label"><span class="label-text font-semibold">Database Engine</span></label>
                    <select name="driver" id="driver" class="select select-bordered" onchange="toggleDriverFields()">
                        <?php $driver = $form['driver'] ?? 'sqlite'; ?>
                        <option value="sqlite" <?= $driver === 'sqlite' ? 'selected' : '' ?>>SQLite</option>
                        <option value="mysql" <?= $driver === 'mysql' ? 'selected' : '' ?>>MySQL / MariaDB</option>
                        <option value="pgsql" <?= $driver === 'pgsql' ? 'selected' : '' ?>>PostgreSQL</option>
                    </select>
                </div>

                <div id="sqlite-fields" class="space-y-3">
                    <div class="form-control">
                        <label class="label"><span class="label-text">SQLite File Path</span></label>
                        <input type="text" name="path" class="input input-bordered" value="<?= htmlspecialchars($form['path'] ?? '') ?>" />
                    </div>
                </div>

                <div id="rdbms-fields" class="space-y-3 hidden">
                    <div class="grid md:grid-cols-2 gap-3">
                        <div class="form-control">
                            <label class="label"><span class="label-text">Host</span></label>
                            <input type="text" name="host" class="input input-bordered" value="<?= htmlspecialchars($form['host'] ?? '127.0.0.1') ?>" />
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Port</span></label>
                            <input type="number" name="port" class="input input-bordered" value="<?= htmlspecialchars((string)($form['port'] ?? '')) ?>" />
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Database</span></label>
                            <input type="text" name="database" class="input input-bordered" value="<?= htmlspecialchars($form['database'] ?? '') ?>" />
                        </div>
                        <div class="form-control">
                            <label class="label"><span class="label-text">Username</span></label>
                            <input type="text" name="username" class="input input-bordered" value="<?= htmlspecialchars($form['username'] ?? '') ?>" />
                        </div>
                        <div class="form-control md:col-span-2">
                            <label class="label"><span class="label-text">Password</span></label>
                            <input type="password" name="password" class="input input-bordered" value="<?= htmlspecialchars($form['password'] ?? '') ?>" />
                        </div>
                    </div>
                </div>

                <div class="flex gap-3">
                    <button type="submit" name="install_action" value="test" class="btn btn-outline">Test Connection</button>
                    <button type="submit" name="install_action" value="install" class="btn btn-primary">Save and Initialize</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function toggleDriverFields() {
    const driver = document.getElementById('driver').value;
    const sqliteFields = document.getElementById('sqlite-fields');
    const rdbmsFields = document.getElementById('rdbms-fields');
    const isSqlite = driver === 'sqlite';
    sqliteFields.classList.toggle('hidden', !isSqlite);
    rdbmsFields.classList.toggle('hidden', isSqlite);
}
document.addEventListener('DOMContentLoaded', toggleDriverFields);
</script>
</body>
</html>
