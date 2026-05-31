<?php
$uri               = uri_string();
$flashSuccessQuiet = (bool) preg_match('#^projects/\d+/(plano|barras|ducteria-cableado|cableado|rack)(/|$)#', $uri);
$flashMessage      = session()->getFlashdata('message');
?>
<?php if (is_string($flashMessage) && $flashMessage !== '') : ?>
    <?php if ($flashSuccessQuiet) : ?>
        <span class="visually-hidden" role="status"><?= esc($flashMessage) ?></span>
    <?php else : ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= esc($flashMessage) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    </div>
    <?php endif; ?>
<?php endif; ?>
<?php if (session()->getFlashdata('error')) : ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= esc(session()->getFlashdata('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    </div>
<?php endif; ?>
<?php
$errs = session()->getFlashdata('errors');
if (is_array($errs) && $errs !== []) :
    ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <ul class="mb-0 ps-3">
            <?php foreach ($errs as $field => $msg) : ?>
                <li><?= esc(is_string($field) && ! is_numeric($field) ? $field . ': ' : '') ?><?= esc(is_array($msg) ? implode(' ', $msg) : (string) $msg) ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    </div>
<?php endif; ?>
