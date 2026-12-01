<?php
// Live reference of every component in the ParcelTrack design system.
// Open it, then use your browser's "View page source" to copy the markup you need.
// Developer page: delete before going live if you prefer.
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/layout.php';

$statuses = ['Registered', 'Assigned', 'Picked Up', 'Out for Delivery', 'Delivered', 'Failed Delivery', 'Returned to Seller'];

renderHeader('Style Guide');
?>
<div class="page-header">
    <div>
        <h1>Style Guide</h1>
        <p class="subtitle">Every shared component. Copy the markup with “View page source”. How-to: <span class="mono">docs/DESIGN.md</span></p>
    </div>
</div>

<div class="grid-2">
    <div class="stack">
        <section class="card">
            <div class="card-header"><h2>Status badges</h2></div>
            <div class="card-body actions">
                <?php foreach ($statuses as $s): ?><?= statusBadge($s) ?><?php endforeach; ?>
                <span class="badge badge-role">admin</span>
            </div>
            <div class="card-footer small muted">PHP: <span class="mono">&lt;?= statusBadge($status) ?&gt;</span></div>
        </section>

        <section class="card">
            <div class="card-header"><h2>Buttons</h2></div>
            <div class="card-body stack">
                <div class="actions">
                    <button class="btn btn-primary" type="button">Primary</button>
                    <button class="btn" type="button">Default</button>
                    <button class="btn btn-danger" type="button">Danger</button>
                    <button class="btn btn-ghost" type="button">Ghost</button>
                    <button class="btn btn-sm" type="button"><?= icon('plus') ?> Small</button>
                    <button class="btn" type="button" disabled>Disabled</button>
                    <button class="btn btn-primary is-loading" type="button">Loading</button>
                </div>
                <button class="btn btn-primary btn-block" type="button"><?= icon('check') ?> Full width</button>
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h2>Alerts</h2></div>
            <div class="card-body">
                <?php renderAlerts(['Something needs fixing.'], 'Saved! (fades after 5 seconds)'); ?>
                <div class="alert alert-warning"><?= icon('alert') ?><div class="alert-body">Warning message.</div></div>
                <div class="alert alert-info"><?= icon('alert') ?><div class="alert-body">Information message.</div></div>
            </div>
            <div class="card-footer small muted">PHP: <span class="mono">renderAlerts($errors, $success)</span></div>
        </section>

        <section class="card">
            <div class="card-header"><h2>Stats</h2></div>
            <div class="card-body">
                <div class="stats">
                    <div class="stat"><span class="stat-icon"><?= icon('inbox') ?></span><div><div class="stat-value">12</div><div class="stat-label">Need a rider</div></div></div>
                    <div class="stat"><span class="stat-icon"><?= icon('truck') ?></span><div><div class="stat-value">5</div><div class="stat-label">With riders</div></div></div>
                </div>
            </div>
        </section>
    </div>

    <div class="stack">
        <section class="card">
            <div class="card-header"><h2>Form</h2></div>
            <div class="card-body">
                <form action="style_guide.php" method="get">
                    <div class="field">
                        <label class="label" for="sg-name">Recipient name <span class="req always">*</span></label>
                        <input class="input" id="sg-name" placeholder="e.g. Aisha Rahman">
                        <p class="hint">Hint text goes here.</p>
                    </div>
                    <div class="field">
                        <label class="label" for="sg-select">Rider</label>
                        <select class="select" id="sg-select"><option>Choose rider</option></select>
                    </div>
                    <fieldset class="choices">
                        <legend class="label">Choice cards (try “Failed”)</legend>
                        <label class="choice"><input type="radio" name="sg" value="ok" checked>
                            <span class="choice-text"><span class="choice-title">Delivered</span><span class="choice-desc">Short description.</span></span></label>
                        <label class="choice"><input type="radio" name="sg" value="failed">
                            <span class="choice-text"><span class="choice-title">Failed</span><span class="choice-desc">Makes the note required.</span></span></label>
                    </fieldset>
                    <div class="field" data-required-when="sg=failed">
                        <label class="label" for="sg-note">Note <span class="req">*</span></label>
                        <textarea class="textarea" id="sg-note"></textarea>
                        <p class="field-error">Example error message.</p>
                    </div>
                    <div class="field">
                        <label class="label" for="sg-file">Photo with preview</label>
                        <input class="input" type="file" id="sg-file" accept="image/jpeg,image/png"
                               data-preview="#sg-preview" data-error="#sg-file-error" data-max-bytes="5242880">
                        <p class="field-error" id="sg-file-error" hidden></p>
                        <div class="preview" id="sg-preview" hidden><img src="" alt="Preview"></div>
                    </div>
                </form>
            </div>
        </section>
    </div>
</div>

<section class="card">
    <div class="card-header">
        <h2>Table <span class="count">3</span></h2>
        <label class="search js-only">
            <span class="sr-only">Search</span><?= icon('search') ?>
            <input class="input" type="search" placeholder="Live search" data-filter="#sg-table">
        </label>
    </div>
    <div class="table-wrap">
        <table class="table" id="sg-table">
            <thead><tr><th>Tracking no.</th><th>Status</th><th>Updated</th></tr></thead>
            <tbody>
                <tr><td data-label="Tracking no."><span class="mono">RX3F9A1C7B20</span></td><td data-label="Status"><?= statusBadge('Assigned') ?></td><td data-label="Updated"><?= formatDateTime('2026-12-01 09:30') ?></td></tr>
                <tr><td data-label="Tracking no."><span class="mono">RX88C0D2E411</span></td><td data-label="Status"><?= statusBadge('Out for Delivery') ?></td><td data-label="Updated"><?= formatDateTime('2026-12-01 11:05') ?></td></tr>
                <tr><td data-label="Tracking no."><span class="mono">RX0A6B7C8D9E</span></td><td data-label="Status"><?= statusBadge('Delivered') ?></td><td data-label="Updated"><?= formatDateTime('2026-11-30 16:40') ?></td></tr>
            </tbody>
        </table>
        <p class="empty" data-filter-empty="#sg-table" hidden>No matches.</p>
    </div>
    <div class="card-footer small muted">On phones, each row becomes a card. Give every &lt;td&gt; a data-label.</div>
</section>

<div class="grid-2">
    <section class="card">
        <div class="card-header"><h2>List</h2></div>
        <ul class="list">
            <li><a class="list-item" href="#">
                <span class="list-icon"><?= icon('package') ?></span>
                <span class="list-main"><span class="list-title">Aisha Rahman</span><span class="list-sub"><?= icon('map-pin') ?><span class="truncate">12 Jalan Melati, Shah Alam</span></span></span>
                <span class="list-end"><?= statusBadge('Picked Up') ?><?= icon('chevron-right', 'icon chevron') ?></span>
            </a></li>
            <li><a class="list-item" href="#">
                <span class="list-icon"><?= icon('package') ?></span>
                <span class="list-main"><span class="list-title">Daniel Lee</span><span class="list-sub"><?= icon('map-pin') ?><span class="truncate">8 Lorong Bunga, Petaling Jaya</span></span></span>
                <span class="list-end"><?= statusBadge('Assigned') ?><?= icon('chevron-right', 'icon chevron') ?></span>
            </a></li>
        </ul>
    </section>

    <section class="card">
        <div class="card-header"><h2>Timeline</h2></div>
        <div class="card-body">
            <ol class="timeline">
                <li><div class="timeline-head"><?= statusBadge('Registered') ?><?= formatDateTime('2026-12-01 08:00') ?></div></li>
                <li><div class="timeline-head"><?= statusBadge('Failed Delivery') ?><?= formatDateTime('2026-12-01 14:00') ?></div><p class="timeline-note">Nobody home</p></li>
                <li><div class="timeline-head"><?= statusBadge('Delivered') ?><?= formatDateTime('2026-12-02 10:15') ?></div><a class="timeline-link" href="#"><?= icon('image') ?> View proof photo</a></li>
            </ol>
        </div>
    </section>
</div>

<section class="card">
    <div class="card-header"><h2>Empty state</h2></div>
    <div class="empty"><?= icon('inbox') ?><p class="empty-title">Nothing here yet</p><p>Explain what will appear here.</p></div>
</section>
<?php renderFooter(); ?>
