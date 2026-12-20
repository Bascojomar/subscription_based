
<aside class="sidebar" id="sidebar">

    <div class="brand">
        <i class="bi bi-book-half"></i>
        <span>Subscription Based</span>
    </div>

    <div class="sidebar-content">

        <div class="menu-label">MAIN MENU</div>

        <nav class="nav flex-column">

            <a href="dashboard.php"
               class="nav-link <?= ($currentPage ?? '') === 'dashboard' ? 'active' : '' ?>">
                <i class="bi bi-grid"></i>
                Dashboard
            </a>

            <?php if ($isAdmin): ?>

                <div class="menu-label">ADMINISTRATION</div>

                <a href="teachers.php" class="nav-link">
                    <i class="bi bi-people"></i>
                    Teachers
                </a>

                <a href="subscriptions.php" class="nav-link">
                    <i class="bi bi-credit-card"></i>
                    Subscriptions
                </a>

                <a href="levels.php" class="nav-link">
                    <i class="bi bi-layers"></i>
                    Levels
                </a>

                <a href="categories.php" class="nav-link">
                    <i class="bi bi-folder"></i>
                    Categories
                </a>

                <a href="materials.php" class="nav-link">
                    <i class="bi bi-journal-bookmark"></i>
                    Teaching Materials
                </a>

                <a href="material_pages.php"
                class="nav-link <?= ($currentPage ?? '') === 'material_pages' ? 'active' : '' ?>">
                    <i class="bi bi-file-earmark-image"></i>
                    Material Pages
                </a>

                <a href="rewards.php" class="nav-link">
                    <i class="bi bi-trophy"></i>
                    Rewards Management
                </a>

                <div class="menu-label">SYSTEM</div>

                <a href="settings.php" class="nav-link">
                    <i class="bi bi-gear"></i>
                    Settings
                </a>

            <?php elseif ($isTeacher): ?>

                <div class="menu-label">MY LEARNING</div>

                <a href="library.php" class="nav-link">
                    <i class="bi bi-book"></i>
                    Teaching Library
                </a>

                <a href="rewards.php" class="nav-link">
                    <i class="bi bi-trophy"></i>
                    Student Rewards
                </a>

                <a href="subscriptions.php" class="nav-link">
                    <i class="bi bi-credit-card"></i>
                    My Subscription
                </a>

                <div class="menu-label">ACCOUNT</div>

                <a href="profile.php"
                class="nav-link <?= ($currentPage ?? '') === 'profile' ? 'active' : '' ?>">
                    <i class="bi bi-person"></i>
                    My Profile
                </a>

            <?php endif; ?>

        </nav>

    </div>

    <div class="sidebar-bottom">

        <a href="../backend/auth/logout.php"
           class="nav-link"
           onclick="return confirm('Are you sure you want to logout?');">

            <i class="bi bi-box-arrow-right"></i>
            Logout

        </a>

    </div>

</aside>

<div class="sidebar-overlay"
     id="sidebarOverlay"
     onclick="toggleSidebar()"></div>
