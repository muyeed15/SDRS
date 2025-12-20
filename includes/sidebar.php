<nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-white sidebar collapse">
                <div class="d-flex flex-column h-100">
                    
                    <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-1 mb-2 text-muted text-uppercase small fw-bold">
                        <span>Core Module</span>
                    </h6>
                    <ul class="nav flex-column mb-3">
                        <li class="nav-item">
                            <a class="nav-link d-flex align-items-center px-3 py-2 mx-2 rounded-2 <?php echo ($currentPage ?? '') === 'dashboard' ? 'bg-success text-white shadow-sm' : 'text-dark'; ?>" href="<?php echo BASE_URL; ?>pages/dashboard.php">
                                <i class="fas fa-tachometer-alt fa-fw me-3"></i>
                                Dashboard
                            </a>
                        </li>
                    </ul>

                    <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-3 mb-2 text-muted text-uppercase small fw-bold">
                        <span>Surveillance</span>
                    </h6>
                    <ul class="nav flex-column mb-3">

                        <li class="nav-item">
                            <a class="nav-link d-flex justify-content-between align-items-center px-3 py-2 mx-2 rounded-2 <?php echo ($currentPage ?? '') === 'sensors' ? 'bg-success text-white shadow-sm' : 'text-dark'; ?>" href="<?php echo BASE_URL; ?>pages/sensors.php">
                                <span><i class="fas fa-microchip fa-fw me-3"></i>Sensors</span>
                                <?php if(isset($pdo)): 
                                    $onlineSensors = $pdo->query("SELECT COUNT(*) FROM sensors WHERE status = 'online'")->fetchColumn(); 
                                ?>
                                <span class="badge bg-success border border-white rounded-pill small"><?php echo $onlineSensors; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link d-flex align-items-center px-3 py-2 mx-2 rounded-2 <?php echo ($currentPage ?? '') === 'zones' ? 'bg-success text-white shadow-sm' : 'text-dark'; ?>" href="<?php echo BASE_URL; ?>pages/zones.php">
                                <i class="fas fa-map-marked-alt fa-fw me-3"></i>
                                Zones
                            </a>
                        </li>
                    </ul>

                    <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-3 mb-2 text-muted text-uppercase small fw-bold">
                        <span>Response</span>
                    </h6>
                    <ul class="nav flex-column mb-3">
                        <li class="nav-item">
                            <a class="nav-link d-flex justify-content-between align-items-center px-3 py-2 mx-2 rounded-2 <?php echo ($currentPage ?? '') === 'alerts' ? 'bg-success text-white shadow-sm' : 'text-dark'; ?>" href="<?php echo BASE_URL; ?>pages/alerts.php">
                                <span><i class="fas fa-exclamation-triangle fa-fw me-3"></i>Alerts</span>
                                <?php if(isset($pdo)): 
                                    $activeAlerts = $pdo->query("SELECT COUNT(*) FROM alerts WHERE status = 'active'")->fetchColumn(); 
                                    if($activeAlerts > 0):
                                ?>
                                <span class="badge bg-danger rounded-pill"><?php echo $activeAlerts; ?></span>
                                <?php endif; endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link d-flex align-items-center px-3 py-2 mx-2 rounded-2 <?php echo ($currentPage ?? '') === 'alert-create' ? 'bg-success text-white shadow-sm' : 'text-dark'; ?>" href="<?php echo BASE_URL; ?>pages/alert-create.php">
                                <i class="fas fa-plus-circle fa-fw me-3"></i>
                                Issue Alert
                            </a>
                        </li>
                    </ul>

                    <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-3 mb-2 text-muted text-uppercase small fw-bold">
                        <span>Admin</span>
                    </h6>
                    <ul class="nav flex-column mb-auto">
                        <li class="nav-item">
                            <a class="nav-link d-flex align-items-center px-3 py-2 mx-2 rounded-2 <?php echo ($currentPage ?? '') === 'contacts' ? 'bg-success text-white shadow-sm' : 'text-dark'; ?>" href="<?php echo BASE_URL; ?>pages/contacts.php">
                                <i class="fas fa-phone-alt fa-fw me-3"></i>
                                Contacts
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link d-flex align-items-center px-3 py-2 mx-2 rounded-2 <?php echo ($currentPage ?? '') === 'reports' ? 'bg-success text-white shadow-sm' : 'text-dark'; ?>" href="<?php echo BASE_URL; ?>pages/reports.php">
                                <i class="fas fa-chart-bar fa-fw me-3"></i>
                                Reports
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link d-flex align-items-center px-3 py-2 mx-2 rounded-2 <?php echo ($currentPage ?? '') === 'settings' ? 'bg-success text-white shadow-sm' : 'text-dark'; ?>" href="<?php echo BASE_URL; ?>pages/settings.php">
                                <i class="fas fa-cog fa-fw me-3"></i>
                                Settings
                            </a>
                        </li>
                    </ul>
                    
                </div>
            </nav>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">