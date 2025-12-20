</main> </div> </div> <footer class="mt-auto py-3 bg-white border-top">
        <div class="container-fluid text-center">
            <span class="text-muted small">
                &copy; <?php echo date('Y'); ?> <strong>Smart Disaster Response System</strong>. All rights reserved. 
                <span class="mx-2 text-black-50">|</span> 
                <i class="fas fa-server me-1"></i> Server Time: <span class="font-monospace"><?php echo date('H:i:s T'); ?></span>
            </span>
        </div>
    </footer>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
    <?php if (isset($extraJS)): ?>
        <?php echo $extraJS; ?>
    <?php endif; ?>
</body>
</html>