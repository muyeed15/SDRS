<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'Dashboard'; ?> - Smart Disaster Response System</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        /* GLOBAL LAYOUT VARIABLES */
        :root {
            --header-height: 70px;
        }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background-color: #f8f9fa;
            padding-top: var(--header-height); /* Pushes content down so it's not hidden behind fixed header */
        }

        /* FIXED HEADER */
        .navbar-fixed {
            height: var(--header-height);
            z-index: 1040; /* High z-index to stay on top of everything including sidebar */
        }

        /* FIXED SIDEBAR */
        .sidebar {
            position: fixed;
            top: var(--header-height); /* Start exactly below the header */
            bottom: 0;
            left: 0;
            z-index: 100;
            padding: 20px 0 0;
            box-shadow: 1px 0 0 rgba(0, 0, 0, .1);
            overflow-y: auto; /* Scrollable sidebar independently */
            background-color: #fff;
        }

        /* Main Content Adjustment */
        main {
            padding-top: 20px;
        }

        /* Custom Scrollbar for Sidebar */
        .sidebar::-webkit-scrollbar {
            width: 6px;
        }
        .sidebar::-webkit-scrollbar-thumb {
            background-color: rgba(0,0,0,0.2);
            border-radius: 3px;
        }
    </style>
</head>
<body>
    <header class="navbar navbar-dark fixed-top bg-dark flex-md-nowrap navbar-fixed px-4 shadow">
        
        <a class="navbar-brand col-md-3 col-lg-2 me-0 fs-6 text-white fw-bold d-flex align-items-center" href="dashboard.php">
            <span class="bg-success rounded p-1 me-2 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                <i class="fas fa-shield-alt fa-sm"></i>
            </span>
            <span>SDRS Admin</span>
        </a>

        <button class="navbar-toggler position-absolute d-md-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" style="right: 15px;">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="w-100"></div> 
        
        <div class="navbar-nav flex-row gap-3 align-items-center">
            
            <div class="nav-item dropdown">
                <a class="nav-link text-white position-relative" href="#" data-bs-toggle="dropdown">
                    <i class="fas fa-bell fa-lg"></i>
                    <?php
                    if (isset($pdo)) {
                        $alertCount = $pdo->query("SELECT COUNT(*) FROM alerts WHERE status = 'active' AND severity IN ('warning', 'emergency')")->fetchColumn();
                        if ($alertCount > 0) {
                            echo '<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-dark" style="font-size: 0.6rem;">' . $alertCount . '</span>';
                        }
                    }
                    ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-3" style="width: 300px;">
                    <li><h6 class="dropdown-header text-uppercase small fw-bold">Active Alerts</h6></li>
                    <?php
                    if (isset($pdo) && function_exists('getRecentAlerts')) {
                        $recentAlerts = getRecentAlerts($pdo, 3);
                        if(empty($recentAlerts)) {
                            echo '<li><span class="dropdown-item text-muted small">No active alerts</span></li>';
                        } else {
                            foreach ($recentAlerts as $alert):
                    ?>
                    <li>
                        <a class="dropdown-item py-2 border-bottom" href="alerts.php?id=<?php echo $alert['id']; ?>">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="badge bg-danger small" style="font-size: 0.6rem"><?php echo ucfirst($alert['severity']); ?></span>
                                <small class="text-muted" style="font-size: 0.7rem"><?php echo timeAgo($alert['issued_at']); ?></small>
                            </div>
                            <div class="text-truncate small fw-bold"><?php echo htmlspecialchars($alert['title']); ?></div>
                        </a>
                    </li>
                    <?php endforeach; 
                        }
                    } ?>
                    <li><a class="dropdown-item text-center small text-primary fw-bold py-2" href="alerts.php">View All Alerts</a></li>
                </ul>
            </div>

            <div class="nav-item dropdown">
                <a class="nav-link dropdown-toggle text-white d-flex align-items-center gap-2" href="#" data-bs-toggle="dropdown">
                    <div class="bg-secondary bg-opacity-50 rounded-circle d-flex align-items-center justify-content-center text-white border border-secondary" style="width: 38px; height: 38px;">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="d-none d-sm-block text-start" style="line-height: 1.2;">
                        <div class="small fw-bold"><?php echo isset($currentUser) ? htmlspecialchars($currentUser['full_name']) : 'Administrator'; ?></div>
                        <div style="font-size: 0.7rem;" class="text-white-50">System Admin</div>
                    </div>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-3">
                    <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user fa-fw me-2 text-secondary"></i>Profile</a></li>
                    <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog fa-fw me-2 text-secondary"></i>Settings</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt fa-fw me-2"></i>Sign out</a></li>
                </ul>
            </div>
        </div>
    </header>

    <div class="container-fluid">
        <div class="row">