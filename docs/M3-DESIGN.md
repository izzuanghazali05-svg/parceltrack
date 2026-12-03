# ParcelTrack design system

One look for every module (M1, M2, M3). Please use these instead of writing your own CSS, so the whole system looks the same.

- **See every component live:** `http://localhost/parceltrack/style_guide.php` (copy markup with *View page source*)
- **Styles:** `public/assets/css/app.css`. Colours are defined once at the top, as variables.
- **Behaviour:** `public/assets/js/app.js`. Everything is optional: pages must still work with JavaScript off.
- **Page layout and helpers:** `includes/layout.php`

## 1. Turn a page into the new design

```php
<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/delivery_auth.php';   // or M1's auth file once merged
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/layout.php';

$db = getDB();
$user = requireRole($db, 'seller');                    // logged-in pages

// ... your logic, collect $errors[] and $success ...

renderHeader('My Parcels', $user);                      // public page: renderHeader('Track Parcel')
?>
<div class="page-header">
    <div>
        <h1>My Parcels</h1>
        <p class="subtitle">One sentence explaining the page.</p>
    </div>
</div>

<?php renderAlerts($errors, $success); ?>

<section class="card">
    <div class="card-header"><h2>Title</h2></div>
    <div class="card-body"> ... </div>
</section>
<?php renderFooter(); ?>
```

Delete your old `<!DOCTYPE>`, `<head>` and `<body>` tags: `renderHeader()` and `renderFooter()` print them.

**Add your pages to the menu** in `navLinksFor()` in `includes/layout.php`. Seller links for `my_parcels.php` and `register_parcel.php` are already there. They appear automatically once those files exist.

## 2. PHP helpers

| Helper | Output |
|---|---|
| `renderHeader($title, $user = null, $active = null, ['narrow' => true])` | Page start, top bar, menu. `narrow` gives a slim centred page (good for forms and login) |
| `renderFooter()` | Page end |
| `renderAlerts($errors, $success)` | Red error box and green success box (fades out) |
| `statusBadge($status)` | Coloured pill for any parcel status |
| `formatDateTime($dbValue)` | `1 Dec 2026, 4:05 pm` |
| `renderStatusTimeline($history, $showNotes = true)` | Status history with proof-photo thumbnails. Rows need `status_event_id, status, changed_at` and optionally `note, proof_photo_key`. Use `$showNotes = false` for sellers and public pages |
| `icon('truck')` | Line icon. Names are listed in `icon()` in `layout.php` |

## 3. CSS classes

| Need | Classes |
|---|---|
| Page title row | `page-header`, `subtitle`, `back-link` |
| Box | `card` > `card-header` / `card-body` / `card-footer` |
| Button | `btn` + `btn-primary` / `btn-danger` / `btn-ghost`, sizes `btn-sm`, `btn-block` |
| Form field | `field` > `label.label` + `input.input` / `select.select` / `textarea.textarea` + `p.hint` / `p.field-error` |
| Required star | `<span class="req always">*</span>` |
| Big radio options | `fieldset.choices` > `label.choice` > `input` + `span.choice-text` |
| Table | `div.table-wrap` > `table.table`, and **`data-label="Column"` on every `<td>`** so it becomes a card on phones |
| Tappable list | `ul.list` > `li` > `a.list-item` (`list-icon`, `list-main`, `list-title`, `list-sub`, `list-end`) |
| Numbers summary | `stats` > `stat` (`stat-icon`, `stat-value`, `stat-label`) |
| Nothing to show | `empty` > icon + `p.empty-title` + `p` |
| Status history | `ol.timeline` > `li` (`timeline-head`, `timeline-note`, `timeline-link`) |
| Two columns on desktop | `grid-2` (one column on phones) |
| Misc | `mono` (tracking numbers), `muted`, `small`, `truncate`, `sr-only`, `hide-sm` |

## 4. Interactive features (add an attribute, no JavaScript to write)

| Attribute | Effect |
|---|---|
| `<form data-confirm="Are you sure?">` | Asks before submitting |
| `<input type="radio" data-confirm="...">` | Asks only when that option is chosen |
| `<button data-loading-text="Saving…">` | Spinner + text while submitting. All forms are protected from double submits |
| `<div class="field" data-show-when="status=Delivered">` | Only shown when the `status` field has that value (`A\|B` for several) |
| `<div class="field" data-required-when="status=Failed Delivery">` | Inputs inside become required and the `*` appears |
| `<input type="file" data-preview="#box" data-error="#msg" data-max-bytes="5242880">` | Photo preview + size/type check before upload |
| `<input data-filter="#table-id">` | Live search over a table's rows or a list. Wrap it in `label.search.js-only` |
| `<div class="alert ..." data-autohide>` | Fades out after 5 seconds |

The server must still check everything. These features only help the user.

## 5. Rules of thumb

- **Phones first:** riders use phones. Buttons are at least 44px tall. Check your page at 375px wide in the browser's device mode.
- Escape all output with `e()`. Show statuses with `statusBadge()`, never as plain text.
- Use the colour variables (`var(--primary)` and so on). Never hard-code colours, or dark mode breaks.
- Avoid inline `style=""` and inline `<script>`.
