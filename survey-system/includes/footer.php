<!-- includes/footer.php -->

<!-- Logout Confirmation Modal -->
<div id="logoutModal" class="modal-overlay" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3 style="margin: 0;">Confirm Logout</h3>
            <button type="button" class="modal-close" onclick="closeLogoutModal()">&times;</button>
        </div>
        <p style="color: var(--text-muted); margin-top: 0; margin-bottom: 20px;">
            Are you sure you want to log out of your session?
        </p>
        <div style="display: flex; gap: 10px; justify-content: flex-end;">
            <button type="button" class="btn btn-secondary" onclick="closeLogoutModal()">Cancel</button>
            <a href="logout.php" class="btn btn-danger">Log Out</a>
        </div>
    </div>
</div>

<footer class="site-footer">
    <p>&copy; Survey Management System</p>
</footer>

</body>
</html>