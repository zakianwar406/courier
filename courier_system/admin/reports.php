<?php
$page_title = "Reports";
require_once __DIR__ . '/../includes/admin_header.php';
?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4"><i class="fas fa-chart-bar"></i> Download Reports</h2>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-calendar"></i> Date-wise Report</h5>
            </div>
            <div class="card-body">
                <form action="download_report.php" method="GET">
                    <input type="hidden" name="type" value="date">
                    <div class="mb-3">
                        <label for="start_date" class="form-label">Start Date</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" required>
                    </div>
                    <div class="mb-3">
                        <label for="end_date" class="form-label">End Date</label>
                        <input type="date" class="form-control" id="end_date" name="end_date" required>
                    </div>
                    <button type="submit" name="format" value="xlsx" class="btn btn-success w-100">
                        <i class="fas fa-download"></i> Download Excel Report
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-city"></i> City-wise Report</h5>
            </div>
            <div class="card-body">
                <form action="download_report.php" method="GET">
                    <input type="hidden" name="type" value="city">
                    <div class="mb-3">
                        <label for="city" class="form-label">Select City</label>
                        <select class="form-select" id="city" name="city" required>
                            <option value="">-- Select City --</option>
                            <?php
                            $city_query = "SELECT DISTINCT sender_city FROM shipments WHERE is_deleted = 0 
                                         UNION 
                                         SELECT DISTINCT receiver_city FROM shipments WHERE is_deleted = 0 
                                         ORDER BY sender_city";
                            $city_result = mysqli_query($conn, $city_query);
                            while ($city_row = mysqli_fetch_assoc($city_result)) {
                                echo '<option value="' . $city_row['sender_city'] . '">' . $city_row['sender_city'] . '</option>';
                            }
                            ?>
                        </select>
                    </div>
                    <button type="submit" name="format" value="xlsx" class="btn btn-info w-100">
                        <i class="fas fa-download"></i> Download Excel Report
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="fas fa-list"></i> All Shipments Report</h5>
            </div>
            <div class="card-body">
                <p>Download complete report of all shipments in the system.</p>
                <a href="download_report.php?type=all&format=xlsx" class="btn btn-success">
                    <i class="fas fa-file-excel"></i> Download All Shipments (Excel)
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
