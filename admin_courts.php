<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

$message = '';
$error = '';

// Handle Add/Edit Court
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_court'])) {
        $court_name = $conn->real_escape_string($_POST['court_name']);
        $description = $conn->real_escape_string($_POST['description']);
        $weekday_price = floatval($_POST['weekday_price']);
        $saturday_price = floatval($_POST['saturday_price']);
        
        $insert_query = "INSERT INTO courts (court_name, description, weekday_price, saturday_price) 
                        VALUES ('$court_name', '$description', $weekday_price, $saturday_price)";
        
        if ($conn->query($insert_query)) {
            $message = 'Court added successfully';
            logAdminAction($_SESSION['user_id'], 'add_court', "Added court: $court_name");
        } else {
            $error = 'Failed to add court';
        }
    } elseif (isset($_POST['edit_court'])) {
        $court_id = intval($_POST['court_id']);
        $court_name = $conn->real_escape_string($_POST['court_name']);
        $description = $conn->real_escape_string($_POST['description']);
        $weekday_price = floatval($_POST['weekday_price']);
        $saturday_price = floatval($_POST['saturday_price']);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        $update_query = "UPDATE courts SET 
                        court_name = '$court_name',
                        description = '$description',
                        weekday_price = $weekday_price,
                        saturday_price = $saturday_price,
                        is_active = $is_active
                        WHERE id = $court_id";
        
        if ($conn->query($update_query)) {
            $message = 'Court updated successfully';
            logAdminAction($_SESSION['user_id'], 'edit_court', "Updated court: $court_name");
        } else {
            $error = 'Failed to update court';
        }
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $court_id = intval($_GET['delete']);
    
    // Check if court has any bookings
    $check_query = "SELECT COUNT(*) as count FROM bookings WHERE court_id = $court_id";
    $check_result = $conn->query($check_query)->fetch_assoc();
    
    if ($check_result['count'] > 0) {
        $error = 'Cannot delete court with existing bookings. Deactivate instead.';
    } else {
        $delete_query = "DELETE FROM courts WHERE id = $court_id";
        if ($conn->query($delete_query)) {
            $message = 'Court deleted successfully';
            logAdminAction($_SESSION['user_id'], 'delete_court', "Deleted court ID: $court_id");
        } else {
            $error = 'Failed to delete court';
        }
    }
}

// Fetch all courts
$courts_query = "SELECT * FROM courts ORDER BY court_name";
$courts = $conn->query($courts_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Courts - Admin</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>
    <?php include 'admin_navbar.php'; ?>

    <div class="admin-layout">
        <?php include 'admin_sidebar.php'; ?>

        <div class="admin-content">
            <div class="admin-header">
                <h2>Manage Courts</h2>
                <button onclick="openModal('addCourtModal')" class="btn-primary">Add New Court</button>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Courts Table -->
            <div class="admin-section">
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Court Name</th>
                                <th>Description</th>
                                <th>Weekday Price</th>
                                <th>Saturday Price</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($court = $courts->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($court['court_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($court['description']); ?></td>
                                    <td>Rs. <?php echo number_format($court['weekday_price'], 2); ?></td>
                                    <td>Rs. <?php echo number_format($court['saturday_price'], 2); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $court['is_active'] ? 'confirmed' : 'pending'; ?>">
                                            <?php echo $court['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons-inline">
                                            <button onclick='editCourt(<?php echo json_encode($court); ?>)' 
                                                    class="btn-sm btn-edit">Edit</button>
                                            <a href="?delete=<?php echo $court['id']; ?>" 
                                               class="btn-sm btn-delete" 
                                               onclick="return confirm('Are you sure you want to delete this court?')">Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Court Modal -->
    <div id="addCourtModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('addCourtModal')">&times;</span>
            <h3>Add New Court</h3>
            <form method="POST" action="">
                <div class="form-group">
                    <label>Court Name</label>
                    <input type="text" name="court_name" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="3" required></textarea>
                </div>
                <div class="form-group">
                    <label>Weekday Price (Rs.)</label>
                    <input type="number" name="weekday_price" step="0.01" required>
                </div>
                <div class="form-group">
                    <label>Saturday Price (Rs.)</label>
                    <input type="number" name="saturday_price" step="0.01" required>
                </div>
                <button type="submit" name="add_court" class="btn-submit">Add Court</button>
            </form>
        </div>
    </div>

    <!-- Edit Court Modal -->
    <div id="editCourtModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('editCourtModal')">&times;</span>
            <h3>Edit Court</h3>
            <form method="POST" action="" id="editCourtForm">
                <input type="hidden" name="court_id" id="edit_court_id">
                <div class="form-group">
                    <label>Court Name</label>
                    <input type="text" name="court_name" id="edit_court_name" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="edit_description" rows="3" required></textarea>
                </div>
                <div class="form-group">
                    <label>Weekday Price (Rs.)</label>
                    <input type="number" name="weekday_price" id="edit_weekday_price" step="0.01" required>
                </div>
                <div class="form-group">
                    <label>Saturday Price (Rs.)</label>
                    <input type="number" name="saturday_price" id="edit_saturday_price" step="0.01" required>
                </div>
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="is_active" id="edit_is_active">
                        <span>Active</span>
                    </label>
                </div>
                <button type="submit" name="edit_court" class="btn-submit">Update Court</button>
            </form>
        </div>
    </div>

    <script>
        function editCourt(court) {
            document.getElementById('edit_court_id').value = court.id;
            document.getElementById('edit_court_name').value = court.court_name;
            document.getElementById('edit_description').value = court.description;
            document.getElementById('edit_weekday_price').value = court.weekday_price;
            document.getElementById('edit_saturday_price').value = court.saturday_price;
            document.getElementById('edit_is_active').checked = court.is_active == 1;
            openModal('editCourtModal');
        }

        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        window.onclick = function(event) {
            if (event.target.className === 'modal') {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>