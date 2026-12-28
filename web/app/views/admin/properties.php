<?php /** @var array $properties */ ?>
<header class="top">
<div><h1 class="disp">Properties</h1><p class="sub">Projects and homes for sale. Drag a row to change the order they appear in on the site.</p></div>
<a class="btn p" href="<?= e(url('admin/properties/new')) ?>">+ New property</a>
</header>

<div class="card">
<table>
<thead><tr><th></th><th>Property</th><th>Shown in</th><th>Status</th><th>Photos</th><th></th></tr></thead>
<tbody data-sortable="<?= e(url('admin/properties/order')) ?>">
<?php foreach ($properties as $p): $count = (int) row('SELECT COUNT(*) AS n FROM photos WHERE property_id = ?', [$p['id']])['n']; ?>
<tr data-id="<?= $p['id'] ?>" draggable="true">
<td class="handle" title="Drag to reorder">⋮⋮</td>
<td><a class="prop" href="<?= e(url('admin/properties/' . $p['id'])) ?>">
<?php if ($p['cover']): ?><img src="<?= e(image_url('p/' . $p['id'], $p['cover']['file'], 's')) ?>" alt="" loading="lazy"><?php else: ?><span class="prop__none"></span><?php endif ?>
<span><b><?= e($p['name']) ?></b><small><?= e(implode(' · ', array_filter([short_location($p), $p['year']]))) ?></small></span></a></td>
<td><?= e(implode(', ', array_filter([$p['in_projects'] ? 'Projects' : '', $p['for_sale'] ? 'Homes for sale' : '', $p['featured'] || ($p['for_sale'] && $p['sale_status'] === 'soon' && $p['soon_home']) ? 'Home' : '']))) ?: '—' ?></td>
<td><span class="pill <?= $p['published'] ? 'live' : 'draft' ?>"><?= $p['published'] ? 'Published' : 'Draft' ?></span><?php if ($p['for_sale']): ?> <span class="pill sale"><?= e(SALE_STATUS[$p['sale_status']]) ?></span><?php endif ?></td>
<td><?= $count ?></td>
<td class="actions"><a class="btn g" href="<?= e(url('admin/properties/' . $p['id'])) ?>">Edit</a></td>
</tr>
<?php endforeach ?>
<?php if (!$properties): ?><tr><td colspan="6" class="empty">No properties yet. Add the first one.</td></tr><?php endif ?>
</tbody>
</table>
</div>
