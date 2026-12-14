<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?= esc($title ?? 'WIMS Sign In') ?></title>
    <link href="<?= base_url('assets/plugins/global/plugins.bundle.css') ?>" rel="stylesheet" type="text/css" />
    <link href="<?= base_url('assets/css/style.bundle.css') ?>" rel="stylesheet" type="text/css" />
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card shadow-sm border-0">
                <div class="card-body p-8">
                    <div class="text-center mb-6">
                        <div class="fw-bolder fs-2 text-dark">WIMS</div>
                        <div class="text-muted fs-7">Multi-Company Warehouse Inventory Management</div>
                    </div>
                    <?= view('Wims/_alerts') ?>
                    <form method="post" action="<?= base_url('wims/login') ?>
    <?= csrf_field() ?>">
                        <?= csrf_field() ?>
                        <div class="mb-4">
                            <label class="form-label fs-8 fw-semibold">Email or Username</label>
                            <input type="text" name="identity" class="form-control" required autofocus>
                        </div>
                        <div class="mb-5">
                            <label class="form-label fs-8 fw-semibold">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Sign In</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>

