<?php if ($ergebnis !== null): ?>
<style>input.formulare { background-color: <?= $ergebnis['erfolg'] ? 'green' : 'red' ?>; }</style>
<?php endif; ?>
<?php if ($ergebnis !== null && $ergebnis['erfolg']): ?>
<script>
    setTimeout(function () {
        window.location.href = '../login/login.php';
    }, 8000);
</script>
<?php endif; ?>
<main>
    <div class="container">
        <div class="heading">
            <h2 style="text-align: center;">Registrierung</h2>
        </div>

        <form action='?register=1' method='POST' style="text-align: center;">
            <input type='text' class='formulare' name='uname' placeholder='Benutzername' autocomplete='off' value="<?= e($username) ?>" pattern="[a-zA-Z0-9 ]{4,25}" title="Der Benutzername darf nur Buchstaben und Zahlen beinhalten" required> <br>
            <p><?= e($ergebnis['fehlerName'] ?? '') ?></p>
            <input type='password' class='formulare' name='pw' placeholder='Passwort' autocomplete='off' pattern=".{4,}" required> <br>
            <input type='password' class='formulare' name='pw2' placeholder='Passwort wiederholen' autocomplete='off' pattern=".{4,}" required> <br>
            <p><?= e($ergebnis['meldung'] ?? '') ?></p>

            <input class="register" type="submit" id="registerButton" name="registrieren" value="Registrieren">
        </form>
    </div>
</main>
