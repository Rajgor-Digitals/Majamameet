<?php
include '../includes/header.php';
?>
<head>
    <title>MajamaMeet | Created Events</title>
</head>
<?php
require '../DataBaseConn/db.php';

if (!isset($_SESSION['email'])) {
    header("Location: ../auth/login.php");
    exit();
}

$host_email = $_SESSION['email'];

// Fetch Events
$sql = "SELECT * FROM events WHERE host_email = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $host_email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<style>
.main-content {
    flex: 1;
    padding: 40px;
    overflow-x: auto;
}
h2 {
    font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
    font-size: 2.5rem;
    color: #0B462B;
    text-align: center;
    margin-bottom: 30px;
}
.table-container {
    background: var(--card-bg, #fff);
    padding: 30px;
    border-radius: 20px;
    box-shadow: 0px 8px 30px rgba(0,0,0,0.1);
    overflow-x: auto;
}
table {
    width: 100%;
    border-collapse: collapse;
    font-size: 1rem;
    border-radius: 12px;
    overflow: hidden;
}
th, td {
    padding: 14px;
    text-align: center;
    border-bottom: 1px solid #ddd;
}
th {
    background: linear-gradient(to right, #ff9a9e, #fad0c4);
    color: #333;
    font-size: 1.1rem;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 1px;
}
tr:hover {
    background-color: #ffecec;
}
.btn-edit{
    padding: 10px 20px;
    border: none;
    border-radius: 8px;
    font-size: 1rem;
    cursor: pointer;
    margin: 5px;
    width: 90px;
}
.btn-edit {
    background-color: #0B462B;
    color: white;
}
.btn-edit:hover {
    background-color: #083621;
}
.no-events {
    text-align: center;
    font-size: 1.2rem;
    margin-top: 40px;
    color: var(--text-color, #555);
}
@keyframes fadeIn {
    from {opacity: 0; transform: translateY(20px);}
    to {opacity: 1; transform: translateY(0);}
}

/* ✅ Responsive Design for Mobile */
@media screen and (max-width: 768px) {
    .main-content {
        padding: 20px 10px;
    }

    h2 {
        font-size: 1.8rem;
    }

    .table-container {
        padding: 15px;
    }

    table, thead, tbody, th, td, tr {
        display: block;
    }

    thead {
        display: none;
    }

    tr {
        margin-bottom: 20px;
        background: #fff0f0;
        padding: 15px;
        border-radius: 10px;
        box-shadow: 0 0 8px rgba(0,0,0,0.05);
    }

    td {
        text-align: left;
        padding: 8px 10px;
        font-size: 0.95rem;
        border: none;
        position: relative;
    }

    td::before {
        content: attr(data-label);
        font-weight: bold;
        display: block;
        margin-bottom: 4px;
        color: #0B462B;
        text-transform: uppercase;
        font-size: 0.85rem;
    }

    .btn-edit{
        width: 100%;
        margin: 6px 0;
        font-size: 0.9rem;
    }
}

/* 🌙 DARK MODE SUPPORT */
body.dark-mode .main-content {
    background-color: #121212;
    color: #f0f0f0;
}

body.dark-mode .table-container {
    background: #14221B;
    box-shadow: 0px 8px 30px rgba(255, 255, 255, 0.05);
}

body.dark-mode table {
    color: #fff;
    background-color: #14221B;
}

body.dark-mode th {
    background: linear-gradient(to right, #0B462B, #B8FF9E);
    color: #fff;
}

body.dark-mode td {
    border-color: #333;
}

body.dark-mode tr:hover {
    background-color: #2a2a2a;
}

body.dark-mode .no-events {
    color: #ccc;
}

@media screen and (max-width: 768px) {
    body.dark-mode tr {
        background-color: #14221B;
    }

    body.dark-mode td {
        background-color: #14221B;
        color: #f0f0f0;
    }

    body.dark-mode td::before {
        color: #0B462B;
    }
}
</style>

<div class="main-content">
    <h2>📋 My Created Events</h2>

    <?php if (mysqli_num_rows($result) > 0): ?>
    <div class="table-container" style="animation: fadeIn 1s ease;">
        <div>
            <table>
                <thead>
                    <tr>
                        <th>Event Name</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Location</th>
                        <th>Description</th>
                        <th>Event Code</th>
                        <th>Tickets</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td data-label="Event Name"><?php echo htmlspecialchars($row['event_name']); ?></td>
                        <td data-label="Date"><?php echo date("d/m/Y", strtotime($row['event_date'])); ?></td>
                        <td data-label="Time"><?php echo htmlspecialchars(date('h:i A', strtotime($row['event_time']))); ?></td>
                        <td data-label="Location"><?php echo htmlspecialchars($row['location']); ?></td>
                        <td data-label="Description"><?php echo htmlspecialchars($row['description']); ?></td>
                        <td data-label="Event Code"><b><?php echo htmlspecialchars($row['event_code']); ?></b></td>
                        <td data-label="Tickets"><b><?php echo htmlspecialchars($row['total_tickets']); ?></b></td>
                        <td data-label="Action">
                            <a href="../events/edit_event.php?id=<?php echo $row['event_id']; ?>">
                                <button class="btn-edit">Edit</button>
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php else: ?>
        <div class="no-events">😔 You have not created any events yet!</div>
    <?php endif; ?>
</div>

<?php include'../includes/footer.php'?>
