    </div>
  </main>

  <footer class="footer">
    <div class="container footer-inner">
      <div>
        <div class="brand-title" style="font-size:18px;">SHADIX <span>ESPORTS</span></div>
        <div class="text-xs text-muted mt-1">
          Free Fire India Community Tournaments • Mobile-Only Fair Play • © <?= date('Y') ?> SHADIX ESPORTS
        </div>
      </div>
      <div class="footer-links">
        <a href="index.php">Tournaments</a>
        <a href="leaderboard.php">Leaderboard</a>
        <a href="my_matches.php">My Matches</a>
        <a href="wallet.php">Wallet</a>
        <a href="notifications.php#rules">Fair Play &amp; Privacy</a>
        <a href="notifications.php#support">Support</a>
      </div>
    </div>
  </footer>

  <script>
    if (window.innerWidth >= 640) {
      var lbl = document.getElementById('acc-name-label');
      if (lbl) lbl.style.display = 'inline';
    }
  </script>
  <script src="assets/js/app.js"></script>
</body>
</html>
