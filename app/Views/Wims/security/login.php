<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?= esc($title ?? 'WIMS Sign In') ?></title>
    <link href="<?= base_url('assets/plugins/global/plugins.bundle.css') ?>" rel="stylesheet" type="text/css" />
    <link href="<?= base_url('assets/css/style.bundle.css') ?>" rel="stylesheet" type="text/css" />
    <style>
        body {
            min-height: 100vh;
            margin: 0;
            font-family: Inter, system-ui, -apple-system, sans-serif;
            background: #070b19;
            background-image:
                radial-gradient(circle at 15% 20%, rgba(56, 189, 248, 0.25) 0%, transparent 42%),
                radial-gradient(circle at 85% 25%, rgba(168, 85, 247, 0.26) 0%, transparent 45%),
                radial-gradient(circle at 50% 85%, rgba(16, 185, 129, 0.20) 0%, transparent 45%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.25rem;
            overflow-x: hidden;
        }
        .wims-login-shell {
            width: 100%;
            max-width: 980px;
            border-radius: 24px;
            overflow: hidden;
            display: grid;
            grid-template-columns: 1.05fr 1fr;
            background: rgba(15, 23, 42, 0.72);
            backdrop-filter: blur(22px);
            -webkit-backdrop-filter: blur(22px);
            border: 1px solid rgba(255, 255, 255, 0.14);
            box-shadow: 0 30px 70px rgba(0, 0, 0, 0.55), inset 0 1px 1px rgba(255, 255, 255, 0.12);
        }
        .wims-login-hero {
            padding: 3rem 2.75rem;
            background: linear-gradient(145deg, rgba(37, 99, 235, 0.32), rgba(124, 58, 237, 0.28), rgba(16, 185, 129, 0.18));
            color: #f8fafc;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
        }
        .wims-hero-cube {
            width: 64px;
            height: 64px;
            border-radius: 18px;
            background: linear-gradient(135deg, #38bdf8, #6366f1, #ec4899);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.75rem;
            color: #fff;
            box-shadow: 0 14px 30px rgba(99, 102, 241, 0.5), inset 0 2px 3px rgba(255, 255, 255, 0.4);
            transform: perspective(300px) rotateX(8deg) rotateY(-12deg);
            margin-bottom: 1.5rem;
        }
        .wims-feature-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.42rem 0.85rem;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.16);
            color: #e2e8f0;
        }
        .wims-login-form-pane {
            background: #ffffff;
            padding: 3rem 2.75rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .wims-signin-btn {
            background: linear-gradient(135deg, #3b82f6 0%, #6366f1 55%, #8b5cf6 100%);
            border: none;
            color: #fff;
            font-weight: 700;
            padding: 0.85rem 1.25rem;
            border-radius: 12px;
            box-shadow: 0 10px 22px rgba(99, 102, 241, 0.35);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .wims-signin-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 14px 28px rgba(99, 102, 241, 0.45);
            color: #fff;
        }
        @media (max-width: 767.98px) {
            .wims-login-shell {
                grid-template-columns: 1fr;
            }
            .wims-login-hero {
                padding: 2rem 1.5rem;
            }
            .wims-login-form-pane {
                padding: 2rem 1.5rem;
            }
        }
    </style>
</head>
<body>
<div class="wims-login-shell">
    <div class="wims-login-hero">
        <div>
            <div class="wims-hero-cube"><i class="fas fa-cubes"></i></div>
            <h1 class="fw-bolder text-white mb-2" style="font-size:2rem;letter-spacing:-0.02em;">WIMS Enterprise</h1>
            <p class="text-white text-opacity-75 fs-6 mb-4">
                Multi-Company Warehouse Inventory, 2D/3D Rack Visualization, FEFO Dispatch, GS1 Handling Units &amp; Billing.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <span class="wims-feature-pill"><i class="fas fa-cube text-info"></i> Live 2D &amp; 3D Maps</span>
                <span class="wims-feature-pill"><i class="fas fa-boxes text-success"></i> Atomic Stock Ledger</span>
                <span class="wims-feature-pill"><i class="fas fa-shield-alt text-warning"></i> Offline Rack Safety</span>
                <span class="wims-feature-pill"><i class="fas fa-barcode text-danger"></i> GS1 SSCC-18</span>
            </div>
        </div>
        <div class="mt-5 pt-4 border-top border-white border-opacity-10 d-flex justify-content-between align-items-center fs-8 text-white text-opacity-50">
            <span>Unitglo Solutions</span>
            <span>Role-Based &amp; Tenant Isolated</span>
        </div>
    </div>

    <div class="wims-login-form-pane">
        <div class="mb-5">
            <div class="text-primary fw-bold text-uppercase fs-8 mb-1">Welcome Back</div>
            <h2 class="fw-bolder text-dark mb-1">Sign in to WIMS</h2>
            <div class="text-muted fs-7">Enter your workspace credentials to continue</div>
        </div>

        <?= view('Wims/_alerts') ?>

        <form method="post" action="<?= base_url('wims/login') ?>">
            <?= csrf_field() ?>
            <div class="mb-4">
                <label class="form-label fs-7 fw-semibold text-dark">Email or Username</label>
                <div class="input-group input-group-lg">
                    <span class="input-group-text bg-light border-end-0"><i class="fas fa-user text-muted"></i></span>
                    <input type="text" name="identity" class="form-control bg-light border-start-0" placeholder="wimsadmin or email" required autofocus />
                </div>
            </div>
            <div class="mb-5">
                <label class="form-label fs-7 fw-semibold text-dark">Password</label>
                <div class="input-group input-group-lg">
                    <span class="input-group-text bg-light border-end-0"><i class="fas fa-lock text-muted"></i></span>
                    <input type="password" id="wimsLoginPwd" name="password" class="form-control bg-light border-start-0 border-end-0" placeholder="••••••••" required />
                    <button type="button" class="btn btn-light border border-start-0" onclick="const p=document.getElementById('wimsLoginPwd');p.type=p.type==='password'?'text':'password';">
                        <i class="fas fa-eye text-muted"></i>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn wims-signin-btn w-100 fs-6">
                Sign In to Workspace <i class="fas fa-arrow-right ms-2"></i>
            </button>
        </form>
    </div>
</div>
</body>
</html>
