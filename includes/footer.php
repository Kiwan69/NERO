</div>

          <style>
  .logo-footer.logo-gelap { display: none; }
  [data-theme-mode="dark"] .logo-footer.logo-terang { display: none; }
  [data-theme-mode="dark"] .logo-footer.logo-gelap { display: block; }
</style>
          <footer class="content-footer footer bg-footer-theme">
            <div class="container-xxl py-3">
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center gap-3">
                  <img src="assets/img/logo-manajemen-logistik.png?v=2" alt="Logo Logistics Management - Universitas Logistik dan Bisnis Internasional"
                    style="height:52px;width:auto" class="flex-shrink-0 logo-footer logo-terang" />
                  <img src="assets/img/logo-manajemen-logistik-gelap.png?v=2" alt="" aria-hidden="true"
                    style="height:52px;width:auto" class="flex-shrink-0 logo-footer logo-gelap" />
                  <div class="small">
                    <div class="fw-semibold">
                      Tugas Besar Basis Data dan Pemrograman (Kelas E)
                    </div>
                    <div class="text-muted">
                      Aidhil Hamdani Hasibuan &middot; Ichwan Abiyu Daffa &middot;
                      Muhammad Reza Ghani Anshari &middot; Syifa Atiqa Salsabilla
                    </div>
                  </div>
                </div>

                <div class="small text-md-end">
                  <div>&copy; <?= date('Y') ?> <span class="fw-semibold">NERO</span> &middot; Koperasi ULBI</div>
                  <div class="text-muted">Sistem Informasi Koperasi</div>
                </div>
              </div>
            </div>
          </footer>

          <div class="content-backdrop fade"></div>
        </div>
      </div>
    </div>

    <div class="layout-overlay layout-menu-toggle"></div>
  </div>

  <?php tema_widget(); ?>

  <script src="assets/vendor/libs/jquery/jquery.js"></script>
  <script src="assets/vendor/libs/popper/popper.js"></script>
  <script src="assets/vendor/js/bootstrap.js"></script>
  <script src="assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
  <script src="assets/vendor/js/menu.js"></script>
  <script src="assets/js/main.js"></script>
  <script src="assets/js/theme.js"></script>
  <script src="assets/js/tema-event.js?v=6"></script>
  <script src="assets/js/nero-motion.js?v=1"></script>
  <?= $extra_js ?? '' ?>
</body>

</html>