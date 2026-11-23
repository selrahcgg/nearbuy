<?php
declare(strict_types=1);
require __DIR__ . '/php/bootstrap.php';
nb_require_admin();

nb_log('ADMIN_VIEWED_DASHBOARD', [
    'username' => $_SESSION['username'] ?? null,
    'user_id' => $_SESSION['user_id'] ?? null,
    'details' => json_encode(['filters' => nb_dashboard_filters($_GET)], JSON_UNESCAPED_SLASHES),
]);

$filters = nb_dashboard_filters($_GET);
$summary = nb_dashboard_summary();
$topIps = nb_top_ips(5);
$flags = nb_security_flags(20);
$events = nb_recent_events($filters);
$eventTypes = nb_event_type_list();
nb_render_header('dashboard', ['title' => 'Monitoring dashboard']);
?>
<section class="page-head split-head">
    <div>
        <p class="eyebrow">Administrator only · read-only</p>
        <h1>Security monitoring dashboard</h1>
        <p class="lede">
            Every value below comes from the append-only activity log. The page has no edit or
            delete action, and the live data endpoint refuses anyone without an admin session.
        </p>
    </div>
    <div class="head-actions">
        <span class="live-dot" aria-hidden="true"></span>
        <span id="live-status" class="muted">Auto-refresh every 60 seconds</span>
    </div>
</section>

<section class="stat-grid" aria-label="Today’s summary">
    <article class="stat-card"><span class="stat-label">Successful log-ins today</span><strong class="stat-value" data-stat="logins_success"><?= (int) $summary['logins_success'] ?></strong></article>
    <article class="stat-card"><span class="stat-label">Failed log-ins today</span><strong class="stat-value" data-stat="logins_failed"><?= (int) $summary['logins_failed'] ?></strong></article>
    <article class="stat-card"><span class="stat-label">Accounts locked now</span><strong class="stat-value" data-stat="accounts_locked"><?= (int) $summary['accounts_locked'] ?></strong></article>
    <article class="stat-card"><span class="stat-label">IPs blocked now</span><strong class="stat-value" data-stat="ips_blocked"><?= (int) $summary['ips_blocked'] ?></strong></article>
    <article class="stat-card"><span class="stat-label">OTPs sent today</span><strong class="stat-value" data-stat="otp_sent"><?= (int) $summary['otp_sent'] ?></strong></article>
    <article class="stat-card"><span class="stat-label">OTP failures today</span><strong class="stat-value" data-stat="otp_failed"><?= (int) $summary['otp_failed'] ?></strong></article>
    <article class="stat-card"><span class="stat-label">Alert e-mails sent today</span><strong class="stat-value" data-stat="alerts_sent"><?= (int) $summary['alerts_sent'] ?></strong></article>
</section>

<div class="dashboard-grid">
    <section class="card chart-card">
        <div class="card-head">
            <h2>Failed log-ins per hour</h2>
            <p class="muted">Last 24 hours, Philippine time</p>
        </div>
        <div class="chart-wrap">
            <canvas id="failed-chart" width="720" height="280" aria-label="Bar chart of failed log-ins per hour" role="img"></canvas>
        </div>
        <p class="muted" id="chart-fallback">The chart loads from the protected JSON endpoint. If JavaScript is off, the recent-events table below still works.</p>
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Top IP addresses</h2>
            <p class="muted">Five IPs with the most failures in 24 hours</p>
        </div>
        <div class="table-scroll">
            <table class="data-table compact-table">
                <thead><tr><th>IP address</th><th>Failures</th><th>Usernames</th><th>Status</th></tr></thead>
                <tbody id="top-ips-body">
                    <?php if (!$topIps): ?>
                        <tr><td colspan="4" class="muted">No failed log-ins in the last 24 hours.</td></tr>
                    <?php else: ?>
                        <?php foreach ($topIps as $ip): ?>
                            <tr>
                                <td><code><?= e($ip['ip_address']) ?></code></td>
                                <td><?= (int) $ip['failures'] ?></td>
                                <td><?= (int) $ip['usernames'] ?></td>
                                <td>
                                    <?php if ($ip['blocked']): ?>
                                        <span class="badge badge-danger">Blocked</span>
                                    <?php else: ?>
                                        <span class="badge">Not blocked</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<section class="card">
    <div class="card-head">
        <h2>Flags</h2>
        <p class="muted">Findings written by <code>php scripts/monitor.php</code></p>
    </div>
    <div class="table-scroll">
        <table class="data-table compact-table">
            <thead><tr><th>Severity</th><th>Pattern</th><th>Target</th><th>Details</th><th>Flagged</th></tr></thead>
            <tbody id="flags-body">
                <?php if (!$flags): ?>
                    <tr><td colspan="5" class="muted">No flags yet. Run the monitoring script to scan the last 24 hours.</td></tr>
                <?php else: ?>
                    <?php foreach ($flags as $flag): ?>
                        <tr>
                            <td><span class="badge badge-<?= e(strtolower((string) $flag['severity'])) ?>"><?= e($flag['severity']) ?></span></td>
                            <td><?= e(nb_flag_label((string) $flag['pattern'])) ?></td>
                            <td><code><?= e($flag['target']) ?></code></td>
                            <td><?= e(nb_short($flag['details'], 220)) ?></td>
                            <td><?= e(date('M j, g:i A', strtotime((string) $flag['created_at']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card">
    <div class="card-head">
        <h2>Recent events</h2>
        <p class="muted">Latest 50 matching events. Usernames and details are attacker-controlled and are escaped.</p>
    </div>
    <form method="get" action="<?= e(nb_url('dashboard.php')) ?>" class="filter-form" id="filter-form">
        <div class="field">
            <label for="filter-from">From</label>
            <input type="date" id="filter-from" name="date_from" value="<?= e($filters['date_from']) ?>">
        </div>
        <div class="field">
            <label for="filter-to">To</label>
            <input type="date" id="filter-to" name="date_to" value="<?= e($filters['date_to']) ?>">
        </div>
        <div class="field">
            <label for="filter-event">Event type</label>
            <select id="filter-event" name="event_type">
                <option value="">All events</option>
                <?php foreach ($eventTypes as $type): ?>
                    <option value="<?= e($type) ?>"<?= $filters['event_type'] === $type ? ' selected' : '' ?>><?= e($type) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="filter-username">Username</label>
            <input type="text" id="filter-username" name="username" value="<?= e($filters['username']) ?>" maxlength="150" autocomplete="off">
        </div>
        <div class="field">
            <label for="filter-ip">IP address</label>
            <input type="text" id="filter-ip" name="ip" value="<?= e($filters['ip']) ?>" maxlength="45" autocomplete="off">
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn">Apply filters</button>
            <a class="btn btn-secondary" href="<?= e(nb_url('dashboard.php')) ?>">Clear</a>
        </div>
    </form>

    <div class="table-scroll">
        <table class="data-table event-table">
            <thead>
                <tr>
                    <th>Time</th><th>Event</th><th>Username typed</th><th>User ID</th>
                    <th>IP address</th><th>Details / browser</th>
                </tr>
            </thead>
            <tbody id="events-body">
                <?php if (!$events): ?>
                    <tr><td colspan="6" class="muted">No events match these filters.</td></tr>
                <?php else: ?>
                    <?php foreach ($events as $event): ?>
                        <tr>
                            <td class="nowrap"><?= e(date('M j, g:i:s A', strtotime((string) $event['created_at']))) ?></td>
                            <td><span class="event-type"><?= e($event['event_type']) ?></span></td>
                            <td><code><?= e($event['username_typed'] ?? '—') ?></code></td>
                            <td><?= e($event['user_id'] ?? '—') ?></td>
                            <td><code><?= e($event['ip_address']) ?></code></td>
                            <td>
                                <?= e(nb_short($event['details'] ?? '', 220)) ?>
                                <span class="muted small"><?= e(nb_short($event['user_agent'], 120)) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <p class="muted" id="events-note">Showing up to 50 rows. Auto-refresh does not change the filters.</p>
</section>
<?php
nb_render_footer(['scripts' => ['main.js', 'chart.umd.js', 'dashboard.js']]);