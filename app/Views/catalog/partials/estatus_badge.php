<?php $on = ! empty($active); ?>
<?php if ($on) : ?>
    <span class="badge text-bg-success">Activo</span>
<?php else : ?>
    <span class="badge text-bg-secondary">Inactivo</span>
<?php endif; ?>
