<?php

declare(strict_types=1);

use App\Models\Ticket;
?>
<form method="post" action="<?= e($formAction) ?>" class="form-stack" novalidate>
    <?= csrf_field() ?>

    <div class="field<?= invalid_class($errors, 'titulo') ?>">
        <label for="titulo">Título</label>
        <input
            type="text"
            id="titulo"
            name="titulo"
            value="<?= e($form['titulo']) ?>"
            minlength="5"
            maxlength="120"
            placeholder="Resuma o problema em poucas palavras"
            required
            autofocus
            <?= isset($errors['titulo']) ? 'aria-invalid="true" aria-describedby="error-titulo"' : '' ?>
        >
        <?= field_error($errors, 'titulo') ?>
    </div>

    <div class="field<?= invalid_class($errors, 'descricao') ?>">
        <label for="descricao">Descrição do problema</label>
        <textarea
            id="descricao"
            name="descricao"
            rows="7"
            minlength="10"
            maxlength="5000"
            placeholder="Descreva o ocorrido, o impacto e o que já foi tentado."
            required
            <?= isset($errors['descricao']) ? 'aria-invalid="true" aria-describedby="error-descricao"' : '' ?>
        ><?= e($form['descricao']) ?></textarea>
        <small class="field-hint">Entre 10 e 5.000 caracteres. O conteúdo é exibido de forma segura, sem interpretar HTML.</small>
        <?= field_error($errors, 'descricao') ?>
    </div>

    <div class="form-grid">
        <div class="field<?= invalid_class($errors, 'categoria') ?>">
            <label for="categoria">Categoria</label>
            <select
                id="categoria"
                name="categoria"
                required
                <?= isset($errors['categoria']) ? 'aria-invalid="true" aria-describedby="error-categoria"' : '' ?>
            >
                <?php foreach (Ticket::CATEGORIES as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $form['categoria'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'categoria') ?>
        </div>

        <div class="field<?= invalid_class($errors, 'prioridade') ?>">
            <label for="prioridade">Prioridade</label>
            <select
                id="prioridade"
                name="prioridade"
                required
                <?= isset($errors['prioridade']) ? 'aria-invalid="true" aria-describedby="error-prioridade"' : '' ?>
            >
                <?php foreach (Ticket::PRIORITIES as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $form['prioridade'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'prioridade') ?>
        </div>
    </div>

    <div class="form-actions">
        <button type="submit" class="button button-primary"><?= e($submitLabel) ?></button>
        <a class="button button-ghost" href="<?= e($cancelUrl) ?>">Cancelar</a>
    </div>
</form>
