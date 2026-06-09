<?php
// pages/kriteria/ranking.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas']);

require_once __DIR__ . '/../../classes/Kriteria.php';
require_once __DIR__ . '/../../classes/ROC.php';

$kriteriaModel = new Kriteria();
$rocModel = new ROC();

// Block if Arsip
$isReadOnly = ($role === 'pimpinan' || $isArsip);
if ($isReadOnly) {
    die("Akses ditolak. Periode ini berstatus arsip atau Anda tidak memiliki akses.");
}

// Handle ranking update via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order'])) {
    $order = $_POST['order']; // Array of IDs in new order
    if (is_array($order)) {
        $kriteriaModel->updateRankingOrder($globalPeriodeId, $order);
        $auth->logActivity($_SESSION['user_id'], 'Perbarui Ranking', 'Mengubah urutan prioritas ranking kriteria ROC');
        header("Location: index.php?msg=ranking_updated");
        exit;
    }
}

$criteria = $kriteriaModel->getActive($globalPeriodeId);
$rocData = $rocModel->getStepByStep($globalPeriodeId);
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-sort-amount-up"></i> Atur Ranking ROC</h2>
        <p class="page-subtitle">Seret dan lepas untuk mengubah urutan ranking. Bobot ROC dihitung otomatis.</p>
    </div>
    <div class="page-actions">
        <a href="index.php" class="btn btn-sm btn-primary"><i class="fas fa-arrow-left"></i> Kembali</a>
    </div>
</div>

<div class="row">
    <!-- Drag & Drop Ranking -->
    <div class="col-md-7">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-grip-vertical"></i> Urutan Ranking (Seret untuk mengubah)</h3>
            </div>
            <div class="card-body">
                <form method="POST" id="rankingForm">
                    <div id="sortableList" class="ranking-list">
                        <?php foreach ($criteria as $k): ?>
                        <div class="ranking-item" data-id="<?= $k['id'] ?>">
                            <input type="hidden" name="order[]" value="<?= $k['id'] ?>">
                            <div class="ranking-drag-handle">
                                <i class="fas fa-grip-vertical"></i>
                            </div>
                            <div class="ranking-number">
                                <span class="rank-num"><?= $k['ranking'] ?></span>
                            </div>
                            <div class="ranking-info">
                                <strong><?= htmlspecialchars($k['kode']) ?></strong> — <?= htmlspecialchars($k['nama']) ?>
                                <br>
                                <small class="text-muted">
                                    <span class="badge badge-tipe-<?= $k['tipe'] ?> badge-xs"><?= $k['tipe'] === 'benefit' ? '↑ Benefit' : '↓ Cost' ?></span>
                                </small>
                            </div>
                            <div class="ranking-weight">
                                <span class="weight-display"><?= number_format($k['bobot'] * 100, 2) ?>%</span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="form-actions" style="margin-top: 20px;">
                        <button type="submit" class="btn btn-success" id="saveRankingBtn">
                            <i class="fas fa-save"></i> Simpan Urutan Ranking
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ROC Step-by-Step -->
    <div class="col-md-5">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-calculator"></i> Formula ROC</h3>
            </div>
            <div class="card-body">
                <div class="formula-box">
                    <p class="formula-title">Rank Order Centroid (n = <?= $rocData['n'] ?>)</p>
                    <code class="formula-code">W<sub>k</sub> = (1/n) × Σ(1/i), i = k..n</code>
                </div>

                <div class="roc-steps">
                    <?php foreach ($rocData['steps'] as $step): ?>
                    <div class="roc-step-item">
                        <div class="roc-step-header">
                            <strong><?= htmlspecialchars($step['kriteria']['kode']) ?></strong> — Rank <?= $step['rank'] ?>
                        </div>
                        <div class="roc-step-formula">
                            <code><?= $step['formula'] ?></code>
                        </div>
                        <div class="roc-step-result">
                            = <strong><?= number_format($step['weight'], 6) ?></strong>
                            <span class="text-muted">(<?= $step['weight_pct'] ?>%)</span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="roc-total">
                    <strong>Total Bobot: <?= $rocData['total'] ?></strong>
                    <?php if (abs($rocData['total'] - 1.0) < 0.001): ?>
                        <span class="badge badge-status-aktif">✓ Valid</span>
                    <?php else: ?>
                        <span class="badge badge-status-nonaktif">✗ Invalid</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Drag and Drop Script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const sortableList = document.getElementById('sortableList');
    let dragItem = null;

    // Add drag events to all items
    sortableList.querySelectorAll('.ranking-item').forEach(item => {
        item.setAttribute('draggable', true);

        item.addEventListener('dragstart', function(e) {
            dragItem = this;
            setTimeout(() => this.classList.add('dragging'), 0);
            e.dataTransfer.effectAllowed = 'move';
        });

        item.addEventListener('dragend', function() {
            this.classList.remove('dragging');
            dragItem = null;
            updateRankNumbers();
        });

        item.addEventListener('dragover', function(e) {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            const rect = this.getBoundingClientRect();
            const mid = rect.top + rect.height / 2;
            if (e.clientY < mid) {
                sortableList.insertBefore(dragItem, this);
            } else {
                sortableList.insertBefore(dragItem, this.nextSibling);
            }
        });
    });

    function updateRankNumbers() {
        sortableList.querySelectorAll('.ranking-item').forEach((item, index) => {
            item.querySelector('.rank-num').textContent = index + 1;
        });
    }
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
