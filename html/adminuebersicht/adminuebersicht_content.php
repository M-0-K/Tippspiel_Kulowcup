<div class="admin-ansichten">
    <a href="#spiele" class="admin-ansicht">Spiele</a>
    <a href="#uebersicht" class="admin-ansicht">Turnier-Übersicht</a>
</div>
<div id="turnier" data-turnier-id="<?= $turnierId ?>">
    <section id="aktuell" class="aktuell" hidden>
        <h2>Aktuell</h2>
        <div id="aktuell-spiele"></div>
    </section>
    <?php include __DIR__ . '/../default/turnierbaum.php'; ?>
</div>
<div id="uebersicht-inhalt" class="uebersicht" hidden></div>
