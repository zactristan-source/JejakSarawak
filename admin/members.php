<?php
require_once __DIR__ . '/../includes/bootstrap.php';
no_cache();
$admin = require_admin();                       // server-side role check (403 for members, redirect for guests)

/* ---- POST: suspend / reactivate a member (BR05) ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCSRF();
    $target = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';
    if ($target && in_array($status, ['active', 'suspended'], true) && $target !== (int) $admin['user_id']) {
        // role='member' in the WHERE clause: administrators can never be suspended through this page
        $st = db()->prepare("UPDATE users SET status = ? WHERE user_id = ? AND role = 'member'");
        $st->execute([$status, $target]);
        flash_set($st->rowCount() ? 'success' : 'error',
            $st->rowCount() ? 'Member status updated.' : 'No change made (member not found, already in that state, or protected account).');
    } else {
        flash_set('error', 'Invalid request.');
    }
    $qs = is_string($_POST['return_qs'] ?? null) ? preg_replace('/[^A-Za-z0-9_=&%.\-+]/', '', $_POST['return_qs']) : '';
    redirect(url('/admin/members.php') . ($qs !== '' ? '?' . $qs : ''));
}

/* ---- GET: filter / sort / paginate ---- */
$q      = v_str($_GET, 'q');
$role   = in_array($_GET['role'] ?? '', ['member', 'admin'], true) ? $_GET['role'] : '';
$status = in_array($_GET['status'] ?? '', ['active', 'suspended'], true) ? $_GET['status'] : '';
$state  = in_array($_GET['state'] ?? '', MY_STATES, true) ? $_GET['state'] : '';
$sortMap = ['joined' => 'u.created_at', 'name' => 'u.full_name', 'orders' => 'order_count', 'spent' => 'total_spent'];
$sort = array_key_exists($_GET['sort'] ?? '', $sortMap) ? $_GET['sort'] : 'joined';
$dir  = ($_GET['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where = []; $args = [];
if ($q !== '') {
    $like = '%' . str_replace(['|', '%', '_'], ['||', '|%', '|_'], $q) . '%';   // escape LIKE wildcards
    $where[] = "(u.full_name LIKE ? ESCAPE '|' OR u.email LIKE ? ESCAPE '|')";
    array_push($args, $like, $like);
}
if ($role !== '')   { $where[] = 'u.role = ?';   $args[] = $role; }
if ($status !== '') { $where[] = 'u.status = ?'; $args[] = $status; }
if ($state !== '')  { $where[] = 'u.state = ?';  $args[] = $state; }
$w = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$cnt = db()->prepare("SELECT COUNT(*) FROM users u $w");
$cnt->execute($args);
$total = (int) $cnt->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$page = min($page, $pages);

// JOIN + aggregate + GROUP BY + calculated value on live data
$sql = "SELECT u.user_id, u.full_name, u.email, u.phone, u.city, u.state, u.role, u.status, u.created_at,
               COUNT(o.order_id) AS order_count,
               COALESCE(SUM(CASE WHEN o.status IN ('confirmed','processing','completed') THEN o.total_amount END), 0) AS total_spent
          FROM users u LEFT JOIN orders o ON o.user_id = u.user_id
          $w
         GROUP BY u.user_id, u.full_name, u.email, u.phone, u.city, u.state, u.role, u.status, u.created_at
         ORDER BY {$sortMap[$sort]} $dir, u.user_id DESC
         LIMIT ? OFFSET ?";
$st = db()->prepare($sql);
$i = 1;
foreach ($args as $a) $st->bindValue($i++, $a);
$st->bindValue($i++, $perPage, PDO::PARAM_INT);
$st->bindValue($i,   ($page - 1) * $perPage, PDO::PARAM_INT);
$st->execute();
$rows = $st->fetchAll();

$stats = db()->query("SELECT COUNT(*) total, SUM(status='active') active, SUM(status='suspended') suspended FROM users WHERE role='member'")->fetch();
$filters = array_filter(['q' => $q, 'role' => $role, 'status' => $status, 'state' => $state, 'sort' => $sort, 'dir' => strtolower($dir)]);

$adminBaseUrl = url('/');
$adminPageTitle = 'Manage Members';
$adminActivePage = 'members';
$adminDisplayName = $admin['full_name'];
$adminExtraStylesheet = url('/assets/css/m2-auth.css');

require __DIR__ . '/../includes/admin-header.php';
?>
<div class="container wide-page">
  <h1>Members</h1>
  <p class="lead"><?= (int) $stats['total'] ?> members · <?= (int) $stats['active'] ?> active · <?= (int) $stats['suspended'] ?> suspended</p>

  <form class="card filter-bar" method="get" action="">
    <label>Search<input type="search" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Name or email"></label>
    <label>Role<select name="role"><option value="">All</option>
      <?php foreach (['member', 'admin'] as $r): ?><option value="<?= $r ?>"<?= $role === $r ? ' selected' : '' ?>><?= ucfirst($r) ?></option><?php endforeach; ?></select></label>
    <label>Status<select name="status"><option value="">All</option>
      <?php foreach (['active', 'suspended'] as $s): ?><option value="<?= $s ?>"<?= $status === $s ? ' selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></label>
    <label>State<select name="state"><option value="">All</option>
      <?php foreach (MY_STATES as $s): ?><option value="<?= e($s) ?>"<?= $state === $s ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></label>
    <label>Sort<select name="sort">
      <?php foreach (['joined' => 'Date joined', 'name' => 'Name', 'orders' => 'Orders', 'spent' => 'Total spent'] as $k => $l): ?><option value="<?= $k ?>"<?= $sort === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
    <label>Order<select name="dir"><option value="desc"<?= $dir === 'DESC' ? ' selected' : '' ?>>Descending</option><option value="asc"<?= $dir === 'ASC' ? ' selected' : '' ?>>Ascending</option></select></label>
    <button class="btn" type="submit">Apply</button>
    <a class="btn btn-outline" href="<?= e(url('/admin/members.php')) ?>">Clear</a>
  </form>

  <p class="small">Showing <?= count($rows) ?> of <?= $total ?> accounts.</p>
  <div class="table-wrap"><table class="data-table">
    <thead><tr><th>Name</th><th>Email</th><th>Contact</th><th>Location</th><th>Role</th><th>Status</th><th>Orders</th><th>Spent (RM)</th><th>Joined</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['full_name']) ?></td><td><?= e($r['email']) ?></td><td><?= e($r['phone']) ?></td>
        <td><?= e($r['city'] . ', ' . $r['state']) ?></td><td><?= e($r['role']) ?></td>
        <td><span class="badge badge-<?= e($r['status']) ?>"><?= e($r['status']) ?></span></td>
        <td><?= (int) $r['order_count'] ?></td><td><?= number_format((float) $r['total_spent'], 2) ?></td>
        <td><?= e(substr($r['created_at'], 0, 10)) ?></td>
        <td>
          <?php if ($r['role'] === 'member'): $to = $r['status'] === 'active' ? 'suspended' : 'active'; ?>
          <form method="post" action="" class="inline-form">
            <?= csrfField() ?>
            <input type="hidden" name="user_id" value="<?= (int) $r['user_id'] ?>">
            <input type="hidden" name="status" value="<?= $to ?>">
            <input type="hidden" name="return_qs" value="<?= e(http_build_query($filters + ['page' => $page])) ?>">
            <button class="btn btn-small <?= $to === 'suspended' ? 'btn-danger' : '' ?>" type="submit"><?= $to === 'suspended' ? 'Suspend' : 'Reactivate' ?></button>
          </form>
          <?php else: ?><span class="small">Protected</span><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="10">No accounts match these filters.</td></tr><?php endif; ?>
    </tbody></table></div>

  <nav class="pager" aria-label="Pagination">
    <?php for ($p = 1; $p <= $pages; $p++): ?>
      <a class="<?= $p === $page ? 'current' : '' ?>" href="?<?= e(http_build_query($filters + ['page' => $p])) ?>"><?= $p ?></a>
    <?php endfor; ?>
  </nav>
  <p class="small">Suspended members cannot sign in or buy; an open session is ended on their next request.</p>
</div>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
