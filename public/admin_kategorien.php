<?php
declare(strict_types=1);

/*
 * Ticko – Adm-02 Kategorienverwaltung (F15)
 * Löschen nur, wenn keine Tickets an der Kategorie hängen.
 */

require_once __DIR__ . '/../src/demo_daten.php';

$benutzer = demo_benutzer('admin');
$seitenTitel = 'Kategorienverwaltung';
$aktuelleSeite = 'admin_kategorien.php';

// Anzahl Tickets je Kategorie
$anzahl = array_count_values(array_column($demoTickets, 'category_id'));

require __DIR__ . '/../includes/header.php';
?>
<div class="container">
	<div class="page-head"><h1>Kategorienverwaltung</h1></div>

	<div class="grid-detail">
		<div class="card card-table table-wrap">
			<table class="data">
				<caption class="sr-only">Alle Kategorien</caption>
				<thead><tr><th scope="col">Name</th><th scope="col">Beschreibung</th><th scope="col">Tickets</th><th scope="col"><span class="sr-only">Aktionen</span></th></tr></thead>
				<tbody>
				<?php foreach ($demoKategorien as $k): $n = $anzahl[$k['id']] ?? 0; ?>
					<tr>
						<td><strong><?= e($k['name']) ?></strong></td>
						<td class="muted"><?= e($k['beschreibung']) ?></td>
						<td><?= (int) $n ?></td>
						<td style="white-space:nowrap">
							<a class="btn btn-secondary btn-small" href="?bearbeiten=<?= (int) $k['id'] ?>">Bearbeiten</a>
							<?php if ($n === 0): ?>
								<form action="admin_kategorien.php" method="post" style="display:inline" data-bestaetigen="Kategorie <?= e($k['name']) ?> wirklich löschen?">
									<input type="hidden" name="csrf_token" value="">
									<input type="hidden" name="kategorie_id" value="<?= (int) $k['id'] ?>">
									<button type="submit" class="btn btn-danger btn-small">Löschen</button>
								</form>
							<?php else: ?>
								<span class="muted" style="font-size:.75rem">nicht löschbar</span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<form class="card" action="admin_kategorien.php" method="post" novalidate>
			<h2 style="margin-bottom:16px">Kategorie anlegen</h2>
			<input type="hidden" name="csrf_token" value="">
			<div class="field">
				<label for="kname">Name *</label>
				<input type="text" id="kname" name="name" maxlength="100" required>
			</div>
			<div class="field">
				<label for="kbeschreibung">Beschreibung</label>
				<input type="text" id="kbeschreibung" name="beschreibung" maxlength="255">
			</div>
			<button type="submit" class="btn btn-primary btn-block">Kategorie speichern</button>
			<p class="muted" style="font-size:.75rem;margin:12px 0 0">Kategorien mit Tickets können nicht gelöscht werden.</p>
		</form>
	</div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
