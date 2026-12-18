
<?php
// Footer partial
?>

<footer class="footer py-3">
    <div class="container-fluid">
        <div class="text-center">
            <small class="text-secondary">
                &copy; <?= date('Y') ?> Subscription Based.
                All rights reserved.
            </small>
        </div>
    </div>
</footer>


<!-- BOOTSTRAP 5 JAVASCRIPT BUNDLE -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


<!-- GLOBAL SCRIPT -->

<script>
document.addEventListener('DOMContentLoaded', function () {

    // Enable Bootstrap tooltips if present
    const tooltipElements = document.querySelectorAll('[data-bs-toggle="tooltip"]');

    tooltipElements.forEach(function (element) {
        new bootstrap.Tooltip(element);
    });

});
</script>

</body>
</html>
