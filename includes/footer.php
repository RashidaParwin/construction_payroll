            <?php if (strpos($_SERVER['PHP_SELF'], 'login.php') === false): ?>
            </div> <!-- close container-fluid p-4 -->
            <?php endif; ?>
        </div> <!-- close #content -->
    </div> <!-- close #wrapper -->

    <!-- Local JS -->
    <script src="<?php echo $base_path; ?>/assets/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo $base_path; ?>/assets/js/main.js"></script>
</body>
</html>
<?php ob_end_flush(); ?>
