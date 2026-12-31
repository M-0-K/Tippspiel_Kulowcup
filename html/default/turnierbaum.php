<?php
// Spalten des Turnierbaums. Die id ist die Phase, JavaScript hängt die Spiele dort ein.
$gruppen = ['A' => 'Gruppe A', 'B' => 'Gruppe B', 'C' => 'Gruppe C', 'D' => 'Gruppe D', 'VF' => 'Viertelfinale'];
$platzierung = [
    'U9' => 'Spiel um Platz 9',
    'U7' => 'Spiel um Platz 7',
    'U5' => 'Spiel um Platz 5',
    'U3' => 'Spiel um Platz 3',
];
?>
<div class="flex-container" style="justify-content: space-between;">
    <?php foreach ($gruppen as $phase => $name): ?>
    <div class="flex-item" id="<?= $phase ?>">
        <h3><?= $name ?></h3>
    </div>
    <?php endforeach; ?>
    <div style="flex:1">
        <div class="flex-item" id="HF">
            <h3>Halbfinale</h3>
        </div>
        <?php foreach ($platzierung as $phase => $name): ?>
        <div class="flex-item" id="<?= $phase ?>" style="margin-top: 1em">
            <h3><?= $name ?></h3>
        </div>
        <?php endforeach; ?>
    </div>
    <div style="flex:1">
        <div class="flex-item" id="TF" style="background-color: gold;">
            <h3>Finale</h3>
        </div>
    </div>
</div>
