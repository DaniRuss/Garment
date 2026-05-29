<?php if (strpos($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') !== false): ?>
    </main>
  </div>
</div>
<?php endif; ?>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="<?php echo $assetPrefix ?? '../'; ?>assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>
