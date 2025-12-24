<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once '../includes/auth.php';
require_once '../includes/header.php';
require_once '../includes/config.php';

// Query jumlah guru dan hasil evaluasi
$guru = mysqli_query($conn, "SELECT * FROM teachers");
$label = [];
$dataTopsis = [];
$dataSaw = [];
while($g = mysqli_fetch_assoc($guru)) {
  $label[] = $g['nama'];
  $gid = intval($g['id']);
  $rt = mysqli_query($conn, "SELECT nilai_akhir FROM results WHERE teacher_id=$gid AND metode='topsis' ORDER BY tanggal DESC LIMIT 1");
  $rs = mysqli_query($conn, "SELECT nilai_akhir FROM results WHERE teacher_id=$gid AND metode='saw' ORDER BY tanggal DESC LIMIT 1");
  $dataTopsis[] = ($rt && mysqli_num_rows($rt)) ? floatval(mysqli_fetch_row($rt)[0]) : 0;
  $dataSaw[] = ($rs && mysqli_num_rows($rs)) ? floatval(mysqli_fetch_row($rs)[0]) : 0;
}
?>
<div class="container-fluid px-0">
  <h2 class="text-center mb-3 mt-3">Selamat datang di Penilaian Kinerja Guru</h2>
  <h4 class="mb-2 text-center">SDN Kalapian 2</h4>
  <?php if(count($label) == 0): ?>
    <div class="alert alert-warning mx-3">Belum ada data guru atau hasil evaluasi.</div>
  <?php else: ?>
    <div class="w-100">
      <div class="card shadow mb-4 border-0 rounded-0" style="min-height:60vh;">
        <div class="card-body p-0" style="height:79.5vh;">
          <canvas id="chart" style="width:100%;height:100%;display:block;"></canvas>
        </div>
      </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    // Helper gradient bar
    function createBarGradient(ctx, color1, color2) {
      const gradient = ctx.createLinearGradient(0, 0, 0, ctx.canvas.height);
      gradient.addColorStop(0, color1);
      gradient.addColorStop(1, color2);
      return gradient;
    }

    const ctx = document.getElementById('chart').getContext('2d');

    // Gradient untuk bar chart
    const gradTopsis = createBarGradient(ctx, "#43e97b", "#38f9d7"); // Hijau ke toska
    const gradSaw = createBarGradient(ctx, "#fa709a", "#fee140");    // Merah ke kuning

    // Gradient untuk legend
    const legendGradTopsis = ctx.createLinearGradient(0, 0, 100, 0);
    legendGradTopsis.addColorStop(0, "#43e97b");
    legendGradTopsis.addColorStop(1, "#38f9d7");

    const legendGradSaw = ctx.createLinearGradient(0, 0, 100, 0);
    legendGradSaw.addColorStop(0, "#fa709a");
    legendGradSaw.addColorStop(1, "#fee140");

    const data = {
      labels: <?= json_encode($label) ?>,
      datasets: [
        {
          label: 'TOPSIS',
          backgroundColor: gradTopsis,
          borderRadius: 14,
          borderSkipped: false,
          borderWidth: 0,
          data: <?= json_encode($dataTopsis) ?>,
          barPercentage: 1.2,
          categoryPercentage: 0.8,
          hoverBackgroundColor: "#38f9d7"
        },
        {
          label: 'SAW',
          backgroundColor: gradSaw,
          borderRadius: 14,
          borderSkipped: false,
          borderWidth: 0,
          data: <?= json_encode($dataSaw) ?>,
          barPercentage: 1.2,
          categoryPercentage: 0.8,
          hoverBackgroundColor: "#fa709a"
        }
      ]
    };

    new Chart(ctx, {
      type: 'bar',
      data: data,
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            display: true,
            position: 'top',
            align: 'center',
            labels: {
              font: { size: 16, family: 'Inter,Segoe UI,sans-serif' },
              color: '#222',
              padding: 24,
              boxWidth: 32,
              generateLabels: function(chart) {
                const datasets = chart.data.datasets;
                return datasets.map((dataset, i) => {
                  let fillStyle = dataset.label === "TOPSIS" ? legendGradTopsis : legendGradSaw;
                  return {
                    text: dataset.label,
                    fillStyle: fillStyle,
                    hidden: !chart.isDatasetVisible(i),
                    datasetIndex: i
                  };
                });
              }
            }
          },
          tooltip: {
            backgroundColor: '#fff',
            borderColor: '#ccc',
            borderWidth: 1,
            titleColor: '#333',
            bodyColor: '#222',
            bodyFont: { size: 14, family: 'Inter,Segoe UI,sans-serif', weight: 'bold' },
            titleFont: { size: 14, family: 'Inter,Segoe UI,sans-serif' },
            padding: 10,
            cornerRadius: 10,
            boxPadding: 6,
          }
        },
        layout: { padding: { top: 20, bottom: 20, left: 20, right: 20 } },
        animation: {
          duration: 1200,
          easing: 'easeOutBounce'
        },
        scales: {
          x: {
            grid: { display: false },
            ticks: { font: { size: 10.5, family: 'Inter,Segoe UI,sans-serif' }, color: '#222' }
          },
          y: {
            beginAtZero: true,
            grid: { color: "#e0e0e0", borderDash: [4,4] },
            ticks: { font: { size: 15, family: 'Inter,Segoe UI,sans-serif' }, color: '#444' }
          }
        }
      },
      plugins: [{
        beforeDatasetsDraw(chart) {
          const ctx = chart.ctx;
          chart.getSortedVisibleDatasetMetas().forEach(meta => {
            meta.data.forEach(bar => {
              ctx.save();
              ctx.shadowColor = "rgba(80,220,150,0.10)";
              ctx.shadowBlur = 14;
              ctx.shadowOffsetX = 0;
              ctx.shadowOffsetY = 6;
              ctx.fillRect(bar.x - bar.width/2, bar.y, bar.width, bar.base - bar.y);
              ctx.restore();
            });
          });
        }
      }]
    });
    </script>
    <style>
    #chart {
      background: linear-gradient(120deg, #f8fffc 70%, #e5f7ff 100%);
      border-radius: 18px;
      box-shadow: 0 4px 32px rgba(44,197,143,0.07);
    }
    .card {
      background: #f8fffa !important;
    }
    </style>
  <?php endif; ?>
</div>

<!-- SweetAlert2 -->
<?php if (isset($_SESSION['login_success'])): ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
Swal.fire({
  icon: 'success',
  title: 'Berhasil Login',
  text: 'Selamat datang, <?= htmlspecialchars($_SESSION['username']) ?>!',
  showConfirmButton: false,
  timer: 1500
});
</script>
<?php unset($_SESSION['login_success']); endif; ?>

<?php if (isset($_SESSION['logout_success'])): ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
Swal.fire({
  icon: 'success',
  title: 'Berhasil Logout',
  text: 'Sampai jumpa!',
  showConfirmButton: false,
  timer: 1500
});
</script>
<?php unset($_SESSION['logout_success']); endif; ?>

<?php require_once '../includes/footer.php'; ?>
