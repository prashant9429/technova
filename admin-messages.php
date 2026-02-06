<?php
/**
 * Admin Dashboard - Contact Messages Viewer
 * Redirects to the enhanced messages view with WhatsApp support
 */

// Redirect to admin-messages-view.php which has WhatsApp integration
header('Location: admin-messages-view.php');
exit;

/**
 * OLD CODE BELOW - NOT USED ANYMORE
 * See admin-messages-view.php for current implementation
 */

if (!$conn) {
    die('Database connection failed');
}

// Handle actions
$action = $_GET['action'] ?? null;
$message_id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$response_data = [];

if ($action === 'mark_read' && $message_id) {
    $stmt = $conn->prepare("UPDATE contacts SET status = 'read' WHERE id = ?");
    $stmt->bind_param('i', $message_id);
    $stmt->execute();
    $stmt->close();
    $response_data['success'] = true;
}

if ($action === 'mark_replied' && $message_id) {
    $stmt = $conn->prepare("UPDATE contacts SET status = 'replied' WHERE id = ?");
    $stmt->bind_param('i', $message_id);
    $stmt->execute();
    $stmt->close();
    $response_data['success'] = true;
}

if ($action === 'delete' && $message_id) {
    $stmt = $conn->prepare("DELETE FROM contacts WHERE id = ?");
    $stmt->bind_param('i', $message_id);
    $stmt->execute();
    $stmt->close();
    $response_data['success'] = true;
}

if ($action === 'get_message' && $message_id) {
    header('Content-Type: application/json');
    $stmt = $conn->prepare("SELECT * FROM contacts WHERE id = ?");
    $stmt->bind_param('i', $message_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        echo json_encode([
            'success' => true,
            'data' => $row
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Message not found']);
    }
    $stmt->close();
    exit;
}

// Fetch statistics
$stats = [];
$statuses = ['new', 'read', 'replied', 'closed'];

foreach ($statuses as $status) {
    $result = $conn->query("SELECT COUNT(*) as count FROM contacts WHERE status = '$status'");
    $row = $result->fetch_assoc();
    $stats[$status] = $row['count'];
}

// Fetch all messages
$filter = $_GET['filter'] ?? 'all';
$page = $_GET['page'] ?? 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

if ($filter === 'all') {
    $result = $conn->query("SELECT * FROM contacts ORDER BY created_at DESC LIMIT $offset, $per_page");
    $total_result = $conn->query("SELECT COUNT(*) as count FROM contacts");
} else {
    $result = $conn->query("SELECT * FROM contacts WHERE status = '$filter' ORDER BY created_at DESC LIMIT $offset, $per_page");
    $total_result = $conn->query("SELECT COUNT(*) as count FROM contacts WHERE status = '$filter'");
}

$total_row = $total_result->fetch_assoc();
$total_messages = $total_row['count'];
$total_pages = ceil($total_messages / $per_page);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Contact Messages</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            color: #333;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        header {
            background: linear-gradient(135deg, #6366f1, #00d4ff);
            color: white;
            padding: 40px 20px;
            border-radius: 12px;
            margin-bottom: 30px;
        }

        header h1 {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        header p {
            opacity: 0.9;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border-left: 4px solid #6366f1;
        }

        .stat-card.new { border-left-color: #ef4444; }
        .stat-card.read { border-left-color: #fbbf24; }
        .stat-card.replied { border-left-color: #10b981; }
        .stat-card.closed { border-left-color: #6b7280; }

        .stat-card h3 {
            font-size: 2rem;
            color: #6366f1;
            margin-bottom: 8px;
        }

        .stat-card p {
            color: #999;
            font-size: 0.9rem;
        }

        .controls {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 10px 20px;
            border: 1px solid #ddd;
            background: white;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .filter-btn:hover,
        .filter-btn.active {
            background: #6366f1;
            color: white;
            border-color: #6366f1;
        }

        table {
            width: 100%;
            background: white;
            border-collapse: collapse;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        thead {
            background: #f9fafb;
            border-bottom: 1px solid #e5e7eb;
        }

        th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #374151;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #e5e7eb;
        }

        tbody tr:hover {
            background: #f9fafb;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .status-new { background: #fee2e2; color: #991b1b; }
        .status-read { background: #fef3c7; color: #92400e; }
        .status-replied { background: #dcfce7; color: #166534; }
        .status-closed { background: #f3f4f6; color: #374151; }

        .action-btn {
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            margin-right: 5px;
            font-size: 0.85rem;
            transition: all 0.3s;
        }

        .view-btn {
            background: #3b82f6;
            color: white;
        }

        .view-btn:hover {
            background: #1d4ed8;
        }

        .delete-btn {
            background: #ef4444;
            color: white;
        }

        .delete-btn:hover {
            background: #dc2626;
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 5px;
            margin-top: 20px;
        }

        .pagination a,
        .pagination span {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            text-decoration: none;
            color: #333;
            transition: all 0.3s;
        }

        .pagination a:hover {
            background: #6366f1;
            color: white;
            border-color: #6366f1;
        }

        .pagination .active {
            background: #6366f1;
            color: white;
            border-color: #6366f1;
        }

        .empty {
            text-align: center;
            padding: 40px;
            color: #999;
        }

        .empty i {
            font-size: 3rem;
            color: #ddd;
            margin-bottom: 15px;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.4);
        }

        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background-color: white;
            margin: auto;
            padding: 30px;
            border-radius: 12px;
            width: 90%;
            max-width: 700px;
            max-height: 85vh;
            overflow-y: auto;
            box-shadow: 0 5px 40px rgba(0, 0, 0, 0.2);
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-30px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s;
        }

        .close:hover,
        .close:focus {
            color: #000;
        }

        .modal-header {
            border-bottom: 1px solid #e5e7eb;
            margin-bottom: 20px;
            padding-bottom: 15px;
        }

        .modal-header h2 {
            margin: 0;
            color: #1f2937;
        }

        .detail-row {
            display: grid;
            grid-template-columns: 150px 1fr;
            gap: 20px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #f3f4f6;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            font-weight: 600;
            color: #6366f1;
            font-size: 0.9rem;
            text-transform: uppercase;
        }

        .detail-value {
            color: #333;
            line-height: 1.6;
            word-break: break-word;
        }

        .modal-actions {
            display: flex;
            gap: 10px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
        }

        .modal-btn {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .modal-btn-primary {
            background: #10b981;
            color: white;
        }

        .modal-btn-primary:hover {
            background: #059669;
        }

        .modal-btn-danger {
            background: #ef4444;
            color: white;
        }

        .modal-btn-danger:hover {
            background: #dc2626;
        }

        .modal-btn-secondary {
            background: #e5e7eb;
            color: #333;
        }

        .modal-btn-secondary:hover {
            background: #d1d5db;
        }

        .search-box {
            margin-bottom: 20px;
        }

        .search-box input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 1rem;
            transition: all 0.3s;
        }

        .search-box input:focus {
            outline: none;
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .export-btn {
            padding: 10px 20px;
            background: #6366f1;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s;
            margin-left: 10px;
        }

        .export-btn:hover {
            background: #4f46e5;
        }

        .info-badge {
            display: inline-block;
            background: #f0f9ff;
            color: #0369a1;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            margin: 2px;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1><i class="fas fa-envelope"></i> Contact Messages Dashboard</h1>
            <p>Manage and track all contact form submissions</p>
        </header>

        <div class="stats">
            <div class="stat-card new">
                <h3><?php echo $stats['new']; ?></h3>
                <p>New Messages</p>
            </div>
            <div class="stat-card read">
                <h3><?php echo $stats['read']; ?></h3>
                <p>Read Messages</p>
            </div>
            <div class="stat-card replied">
                <h3><?php echo $stats['replied']; ?></h3>
                <p>Replied Messages</p>
            </div>
            <div class="stat-card closed">
                <h3><?php echo $stats['closed']; ?></h3>
                <p>Closed Messages</p>
            </div>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <div class="controls">
                <a href="?filter=all" class="filter-btn <?php echo $filter === 'all' ? 'active' : ''; ?>">
                    All Messages
                </a>
                <a href="?filter=new" class="filter-btn <?php echo $filter === 'new' ? 'active' : ''; ?>">
                    New
                </a>
                <a href="?filter=read" class="filter-btn <?php echo $filter === 'read' ? 'active' : ''; ?>">
                    Read
                </a>
                <a href="?filter=replied" class="filter-btn <?php echo $filter === 'replied' ? 'active' : ''; ?>">
                    Replied
                </a>
                <a href="?filter=closed" class="filter-btn <?php echo $filter === 'closed' ? 'active' : ''; ?>">
                    Closed
                </a>
            </div>
        </div>

        <?php if ($result->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Subject</th>
                        <th>Service</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                            <td><?php echo htmlspecialchars($row['subject']); ?></td>
                            <td><?php echo $row['service'] ? htmlspecialchars($row['service']) : '-'; ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $row['status']; ?>">
                                    <?php echo ucfirst($row['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="#" class="action-btn view-btn" onclick="viewMessage(<?php echo $row['id']; ?>); return false;">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <a href="?action=delete&id=<?php echo $row['id']; ?>&filter=<?php echo $filter; ?>" class="action-btn delete-btn" onclick="return confirm('Are you sure you want to delete this message?')">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?filter=<?php echo $filter; ?>&page=<?php echo $i; ?>" class="<?php echo $i === (int)$page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty">
                <i class="fas fa-inbox"></i>
                <h3>No messages found</h3>
                <p>There are no <?php echo $filter !== 'all' ? $filter : ''; ?> messages yet.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Message Detail Modal -->
    <div id="messageModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <div class="modal-header">
                <h2>Message Details</h2>
            </div>
            <div id="modalBody" class="modal-body">
                <!-- Content will be loaded here -->
            </div>
            <div class="modal-actions">
                <button class="modal-btn modal-btn-primary" onclick="markAsReplied()">
                    <i class="fas fa-check"></i> Mark as Replied
                </button>
                <button class="modal-btn modal-btn-secondary" onclick="closeModal()">
                    Close
                </button>
                <button class="modal-btn modal-btn-danger" id="deleteBtn" onclick="deleteCurrentMessage()">
                    <i class="fas fa-trash"></i> Delete
                </button>
            </div>
        </div>
    </div>

    <script>
        let currentMessageId = null;

        function viewMessage(id) {
            currentMessageId = id;
            
            fetch('?action=get_message&id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const msg = data.data;
                        const html = `
                            <div class="detail-row">
                                <div class="detail-label">Name</div>
                                <div class="detail-value">${escapeHtml(msg.name)}</div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Email</div>
                                <div class="detail-value">
                                    <a href="mailto:${escapeHtml(msg.email)}" style="color: #6366f1; text-decoration: none;">
                                        ${escapeHtml(msg.email)}
                                    </a>
                                </div>
                            </div>
                            ${msg.phone ? `
                            <div class="detail-row">
                                <div class="detail-label">Phone</div>
                                <div class="detail-value">
                                    <a href="tel:${escapeHtml(msg.phone)}" style="color: #6366f1; text-decoration: none;">
                                        ${escapeHtml(msg.phone)}
                                    </a>
                                </div>
                            </div>
                            ` : ''}
                            <div class="detail-row">
                                <div class="detail-label">Subject</div>
                                <div class="detail-value">${escapeHtml(msg.subject)}</div>
                            </div>
                            ${msg.service ? `
                            <div class="detail-row">
                                <div class="detail-label">Service</div>
                                <div class="detail-value">
                                    <span class="info-badge">${escapeHtml(msg.service)}</span>
                                </div>
                            </div>
                            ` : ''}
                            <div class="detail-row">
                                <div class="detail-label">Message</div>
                                <div class="detail-value">${escapeHtml(msg.message).replace(/\n/g, '<br>')}</div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Status</div>
                                <div class="detail-value">
                                    <span class="status-badge status-${msg.status}">
                                        ${msg.status.charAt(0).toUpperCase() + msg.status.slice(1)}
                                    </span>
                                </div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">Date</div>
                                <div class="detail-value">${new Date(msg.created_at).toLocaleString()}</div>
                            </div>
                            <div class="detail-row">
                                <div class="detail-label">IP Address</div>
                                <div class="detail-value"><code style="background: #f3f4f6; padding: 4px 8px; border-radius: 4px;">${escapeHtml(msg.ip_address)}</code></div>
                            </div>
                        `;
                        document.getElementById('modalBody').innerHTML = html;
                        
                        // Mark message as read
                        fetch('?action=mark_read&id=' + id);
                        
                        // Show modal
                        document.getElementById('messageModal').classList.add('show');
                    }
                })
                .catch(error => {
                    alert('Error loading message');
                    console.error(error);
                });
        }

        function closeModal() {
            document.getElementById('messageModal').classList.remove('show');
            currentMessageId = null;
        }

        function markAsReplied() {
            if (!currentMessageId) return;
            
            fetch('?action=mark_replied&id=' + currentMessageId)
                .then(() => {
                    alert('Message marked as replied');
                    closeModal();
                    location.reload();
                })
                .catch(error => console.error(error));
        }

        function deleteCurrentMessage() {
            if (!currentMessageId) return;
            if (!confirm('Are you sure you want to delete this message? This action cannot be undone.')) return;
            
            fetch('?action=delete&id=' + currentMessageId)
                .then(() => {
                    alert('Message deleted successfully');
                    closeModal();
                    location.reload();
                })
                .catch(error => console.error(error));
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Close modal when clicking outside of it
        window.onclick = function(event) {
            const modal = document.getElementById('messageModal');
            if (event.target === modal) {
                closeModal();
            }
        }

        // Keyboard shortcut to close modal (Esc key)
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeModal();
            }
        });
    </script>
</body>
</html>

<?php $conn->close(); ?>
