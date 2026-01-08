<aside class="sidebar">
  <nav class="nav">
    <a class="nav__item <?= (($_GET["p"] ?? "dashboard") === "dashboard") ? "active" : "" ?>" href="/Dentista/index.php?p=dashboard">Dashboard</a>
    <a class="nav__item <?= (($_GET["p"] ?? "") === "pacientes") ? "active" : "" ?>" href="/Dentista/index.php?p=pacientes">Pacientes</a>
    <a class="nav__item <?= (($_GET["p"] ?? "") === "citas") ? "active" : "" ?>" href="/Dentista/index.php?p=citas">Citas</a>
  </nav>

  <div class="sidebar__footer">
    <div class="small">Hecho para consultorio dental 🦷</div>
  </div>
</aside>