<?php
/**
 * Admin Console Section 5: Campus Venue Registry.
 * @var callable(mixed): string $e
 * @var callable(): string $csrf
 * @var list<\App\Entity\Proposal\Venue> $venues
 * @var int $activeVenueCount
 */
?>
<section class="card admin-section" id="admin-venues" data-admin-section="venues">
    <div class="admin-section-heading">
        <div>
            <h2>Campus Venues</h2>
            <p class="muted"><?= $activeVenueCount ?> active of <?= count($venues) ?> registered campus venues</p>
        </div>
    </div>
    <form action="/admin/venues" method="POST" class="admin-venue-form">
        <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
        <label>Venue Name<input name="name" class="input" maxlength="120" required placeholder="e.g. Dewan Tunku Abdul Rahman"></label>
        <label>Building<input name="building" class="input" maxlength="120" required placeholder="e.g. Block K"></label>
        <label>Capacity<input name="capacity" type="number" class="input mono" min="1" value="120" required></label>
        <label class="admin-venue-location">Campus Location
            <select name="location" class="select" required>
                <option value="<?= $e(\App\Entity\Auth\Society::DEFAULT_LOCATION) ?>" selected>TARUMT, Setapak, Kuala Lumpur (Default campus)</option>
                <option value="Penang">TARUMT Penang Branch</option>
                <option value="Perak">TARUMT Perak Branch</option>
                <option value="Johor">TARUMT Johor Branch</option>
                <option value="Pahang">TARUMT Pahang Branch</option>
                <option value="Sabah">TARUMT Sabah Branch</option>
                <option value="Online Events">Online / Virtual</option>
            </select>
        </label>
        <div class="admin-venue-submit">
            <button class="btn btn-dark btn-sm btn-pill">+ Add Campus Venue</button>
        </div>
    </form>
    <div class="admin-table-wrap">
        <table class="data-table admin-table">
            <thead><tr><th>Venue &amp; Building</th><th>Capacity</th><th>Status</th><th style="text-align:right;">Action</th></tr></thead>
            <tbody>
            <?php foreach ($venues as $venue): ?>
                <tr>
                    <td>
                        <strong><?= $e($venue->getName()) ?></strong>
                        <div class="muted" style="font-size:0.78rem;"><?= $e($venue->getBuilding()) ?> · <?= $e($venue->getLocation()) ?></div>
                    </td>
                    <td><span class="badge mono"><?= $venue->getCapacity() ?> seats</span></td>
                    <td><span class="kpi-pill <?= $venue->isActive() ? 'green' : 'red' ?>"><?= $venue->isActive() ? 'Active' : 'Inactive' ?></span></td>
                    <td style="text-align:right;">
                        <form action="/admin/venues/<?= (int) $venue->getId() ?>/status" method="POST" style="display:inline;">
                            <input type="hidden" name="_csrf" value="<?= $e($csrf()) ?>">
                            <button name="status" value="<?= $venue->isActive() ? 'inactive' : 'active' ?>" class="btn btn-outline btn-sm btn-pill">
                                <?= $venue->isActive() ? 'Deactivate' : 'Reactivate' ?>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
