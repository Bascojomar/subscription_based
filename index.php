
<?php

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/database.php';

// Load branding and system name from admin Settings.
$brandingSettings = [];
try {
    $stmt = $pdo->prepare("
        SELECT setting_key, setting_value
        FROM system_settings
        WHERE setting_key IN ('system_name', 'system_logo', 'system_favicon')
    ");
    $stmt->execute();
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $brandingSettings[$row['setting_key']] = $row['setting_value'];
    }
} catch (Throwable $e) {
    error_log('Unable to load branding settings: ' . $e->getMessage());
}

$systemName = trim($brandingSettings['system_name'] ?? '') ?: 'Subscription Based';
$systemLogo = trim($brandingSettings['system_logo'] ?? '');
$systemFavicon = trim($brandingSettings['system_favicon'] ?? '');

$logoUrl = $systemLogo !== '' ? $systemLogo : '';
$faviconUrl = $systemFavicon !== '' ? $systemFavicon : '';

if (isLoggedIn()) {
    header("Location: frontend/dashboard.php");
    exit;
}

// Error handling
$error = $_GET['error'] ?? '';

$errorMessage = '';

switch ($error) {
    case 'invalid':
        $errorMessage = 'Invalid email address or password.';
        break;

    case 'inactive':
        $errorMessage = 'Your account is inactive. Please contact the administrator.';
        break;

    case 'empty':
        $errorMessage = 'Please enter your email and password.';
        break;

    default:
        $errorMessage = '';
        break;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | <?= htmlspecialchars($systemName, ENT_QUOTES, 'UTF-8') ?></title>
    <?php if ($faviconUrl !== ''): ?>
        <link rel="icon" href="<?= htmlspecialchars($faviconUrl, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            background: #f4f6fb;
            font-family: 'Segoe UI', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-wrapper {
            width: 100%;
            max-width: 1000px;
            min-height: 580px;
            background: #ffffff;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.08);
        }

        .login-banner {
            background: linear-gradient(145deg, #1e3a8a, #2563eb);
            color: white;
            padding: 55px 45px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .brand-icon {
            width: 55px;
            height: 55px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 27px;
        }

        .banner-content h1 {
            font-size: 35px;
            font-weight: 700;
            line-height: 1.3;
        }

        .banner-content p {
            color: rgba(255, 255, 255, 0.8);
            line-height: 1.8;
        }

        .login-form-section {
            padding: 55px 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-title {
            font-size: 28px;
            font-weight: 700;
            color: #1e293b;
        }

        .form-subtitle {
            color: #64748b;
            font-size: 14px;
        }

        .form-label {
            font-size: 14px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 8px;
        }

        .form-control {
            height: 50px;
            border-radius: 9px;
            border: 1px solid #e2e8f0;
            padding: 12px 15px;
            font-size: 14px;
        }

        .form-control:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        .input-group-text {
            background: #fff;
            border: 1px solid #e2e8f0;
            color: #64748b;
        }

        .password-toggle {
            cursor: pointer;
        }

        .btn-login {
            height: 50px;
            background: #2563eb;
            border: none;
            border-radius: 9px;
            color: white;
            font-weight: 600;
            transition: 0.2s;
        }

        .btn-login:hover {
            background: #1d4ed8;
            color: white;
            transform: translateY(-1px);
        }

        .login-footer {
            font-size: 12px;
            color: #94a3b8;
            text-align: center;
            margin-top: 35px;
        }

        @media (max-width: 767px) {
            .login-wrapper {
                max-width: 450px;
                min-height: auto;
            }

            .login-banner {
                padding: 25px;
                min-height: 180px;
            }

            .banner-content h1 {
                font-size: 24px;
                margin-top: 20px;
            }

            .banner-content p {
                font-size: 13px;
                margin-bottom: 0;
            }

            .banner-footer {
                display: none;
            }

            .login-form-section {
                padding: 35px 25px;
            }

            .form-title {
                font-size: 24px;
            }
        }
    </style>

</head>

<body>

    <div class="login-wrapper">

        <div class="row g-0 h-100">

            <!-- LEFT SIDE -->
            <div class="col-md-5 login-banner">

                <div>
                    <div class="brand-icon">
                        <?php if ($logoUrl !== ''): ?>
                            <img src="<?= htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8') ?>"
                                 alt="<?= htmlspecialchars($systemName, ENT_QUOTES, 'UTF-8') ?> logo"
                                 style="width:100%;height:100%;object-fit:contain;border-radius:15px;">
                        <?php else: ?>
                            <i class="bi bi-book-half"></i>
                        <?php endif; ?>
                    </div>

                    <div class="banner-content mt-5">
                        <h1>Teaching made smarter.</h1>

                        <p>
                            Your digital teaching library,
                            learning resources, and interactive
                            classroom tools in one platform.
                        </p>
                    </div>
                </div>

                <div class="banner-footer small">
                    <i class="bi bi-shield-check me-2"></i>
                    Secure Digital Learning Platform
                </div>

            </div>


            <!-- RIGHT SIDE -->
            <div class="col-md-7 login-form-section">

                <div class="mb-4">

                    <span class="text-primary fw-semibold small">
                        <?= htmlspecialchars(strtoupper($systemName), ENT_QUOTES, 'UTF-8') ?>
                    </span>

                    <h2 class="form-title mt-2">
                        Welcome back!
                    </h2>

                    <p class="form-subtitle">
                        Please enter your account details to continue.
                    </p>

                </div>


                <!-- ERROR MESSAGE -->
                <?php if (!empty($errorMessage)): ?>

                    <div class="alert alert-danger alert-dismissible fade show small" role="alert">
                        <i class="bi bi-exclamation-circle me-2"></i>

                        <?= htmlspecialchars($errorMessage) ?>

                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>

                <?php endif; ?>


                <!-- LOGIN FORM -->
                <form action="backend/auth/login.php" method="POST">

                    <div class="mb-3">

                        <label class="form-label">Email Address</label>

                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-envelope"></i>
                            </span>

                            <input
                                type="email"
                                name="email"
                                class="form-control"
                                placeholder="Enter your email address"
                                autocomplete="username"
                                required
                            >
                        </div>

                    </div>


                    <div class="mb-4">

                        <label class="form-label">Password</label>

                        <div class="input-group">

                            <span class="input-group-text">
                                <i class="bi bi-lock"></i>
                            </span>

                            <input
                                type="password"
                                name="password"
                                id="password"
                                class="form-control"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                required
                            >

                            <span class="input-group-text password-toggle"
                                  onclick="togglePassword()">
                                <i class="bi bi-eye" id="eyeIcon"></i>
                            </span>

                        </div>

                    </div>


                    <button type="submit" class="btn btn-login w-100">

                        Sign In
                        <i class="bi bi-arrow-right ms-2"></i>

                    </button>

                </form>


                <div class="login-footer">
                    &copy; <?= date('Y') ?> <?= htmlspecialchars($systemName, ENT_QUOTES, 'UTF-8') ?>.
                    All rights reserved.
                </div>

            </div>

        </div>

    </div>


    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function togglePassword() {

            const password = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');

            if (password.type === 'password') {
                password.type = 'text';
                eyeIcon.classList.replace('bi-eye', 'bi-eye-slash');
            } else {
                password.type = 'password';
                eyeIcon.classList.replace('bi-eye-slash', 'bi-eye');
            }

        }
    </script>

</body>
</html>
